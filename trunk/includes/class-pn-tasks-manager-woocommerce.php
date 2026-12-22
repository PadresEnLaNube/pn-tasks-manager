<?php
/**
 * WooCommerce paid bookings: single sessions and session packs.
 *
 * Flow: the visitor picks date/time and details in the normal
 * booking calendar. On the review step they choose to pay for this
 * session, buy a pack of sessions, or spend one credit they already
 * own. Paying creates the appointment as "payment_pending" (the
 * slot is held for a configurable number of minutes), adds the
 * WooCommerce product to the cart with the appointment in the cart
 * item data and sends the visitor to the cart/checkout as the last
 * step. When the order is paid the appointment is confirmed (or
 * moved to pending approval); if the order fails, is cancelled or
 * the hold expires, the appointment is released.
 *
 * Packs grant session credits to the buyer. Credits are stored as
 * batches with optional expiry on the user, consumed FIFO when a
 * booking is made with a credit, and restored if that appointment
 * is cancelled. Buying a pack inside the booking flow grants the
 * credits on payment and immediately spends one on that booking.
 *
 * Prices always come from WooCommerce on the server; nothing about
 * price, product or credits is trusted from the request. Without
 * WooCommerce (or with the feature off) bookings work exactly as
 * before.
 *
 * @link       padresenlanube.com/
 * @since      1.0.94
 * @package    PN_TASKS_MANAGER
 * @subpackage pn-tasks-manager/includes
 * @author     Padres en la Nube
 */
if (!defined('ABSPATH')) {
	exit;
}

class PN_TASKS_MANAGER_WooCommerce
{
	/**
	 * WooCommerce price as plain text for labels and JS strings.
	 *
	 * get_price_html() returns markup such as
	 * <span class="woocommerce-Price-amount amount"><bdi>95,00&nbsp;<span
	 * class="woocommerce-Price-currencySymbol">&euro;</span></bdi></span>.
	 * wp_strip_all_tags() alone leaves "&nbsp;&euro;" as literal text,
	 * which the booking UI then shows verbatim (it inserts prices with
	 * text()/esc_html()). Decode the entities and normalise whitespace
	 * so the result reads "95,00 €".
	 *
	 * @since 1.0.122
	 */
	public static function price_text($product)
	{
		if (!$product) {
			return '';
		}
		$text = html_entity_decode(wp_strip_all_tags($product->get_price_html()), ENT_QUOTES, 'UTF-8');
		$text = str_replace("\xc2\xa0", ' ', $text);
		return trim((string) preg_replace('/\s+/u', ' ', $text));
	}

	const META_PREFIX = 'pn_tasks_manager_appointment_payment_';
	const CREDITS_META = 'pn_tasks_manager_session_credit_batches';
	const LEDGER_META = 'pn_tasks_manager_session_credit_ledger';

	public static function register()
	{
		add_shortcode('pn-tasks-manager-session-credits', [__CLASS__, 'credits_shortcode']);
		add_action('rest_api_init', [__CLASS__, 'register_rest_settings']);

		if (!self::woo_active()) {
			return;
		}

		// Product fields: session credits granted by a pack product.
		add_action('woocommerce_product_options_general_product_data', [__CLASS__, 'product_fields']);
		add_action('woocommerce_process_product_meta', [__CLASS__, 'save_product_fields']);

		// Cart / order plumbing.
		add_filter('woocommerce_get_item_data', [__CLASS__, 'cart_item_data'], 10, 2);
		add_action('woocommerce_checkout_create_order_line_item', [__CLASS__, 'order_line_item_meta'], 10, 4);
		add_filter('woocommerce_cart_item_name', [__CLASS__, 'cart_item_name'], 10, 3);

		// Order lifecycle -> appointment lifecycle (idempotent).
		add_action('woocommerce_payment_complete', [__CLASS__, 'on_order_paid']);
		add_action('woocommerce_order_status_processing', [__CLASS__, 'on_order_paid']);
		add_action('woocommerce_order_status_completed', [__CLASS__, 'on_order_paid']);
		add_action('woocommerce_order_status_failed', [__CLASS__, 'on_order_failed']);
		add_action('woocommerce_order_status_cancelled', [__CLASS__, 'on_order_failed']);
		add_action('woocommerce_order_status_refunded', [__CLASS__, 'on_order_refunded']);

		// Hold expiry.
		add_action('pn_tasks_manager_release_expired_payment_holds', [__CLASS__, 'release_expired_holds']);
		if (!wp_next_scheduled('pn_tasks_manager_release_expired_payment_holds')) {
			wp_schedule_event(time() + 300, 'hourly', 'pn_tasks_manager_release_expired_payment_holds');
		}

		// Restore a spent credit when its appointment is cancelled.
		add_action('pn_tasks_manager_appointment_cancelled', [__CLASS__, 'on_appointment_cancelled']);

		// Claim credits bought as a guest once the buyer has an account.
		add_action('wp_login', [__CLASS__, 'claim_guest_credits'], 10, 2);
		add_action('user_register', [__CLASS__, 'claim_guest_credits_by_id']);
	}

	/**
	 * Expose the payment settings in the REST settings endpoint so
	 * they can be configured by agents/tools with an application
	 * password, not only in wp-admin. Admin-only by default.
	 */
	public static function register_rest_settings()
	{
		$options = [
			'pn_tasks_manager_woo_payments_enabled' => 'string',
			'pn_tasks_manager_woo_product_id' => 'integer',
			'pn_tasks_manager_woo_service_products' => 'string',
			'pn_tasks_manager_woo_pack_products' => 'string',
			'pn_tasks_manager_woo_allow_credit_booking' => 'string',
			'pn_tasks_manager_woo_hold_minutes' => 'integer',
			'pn_tasks_manager_woo_checkout_redirect' => 'string',
			'pn_tasks_manager_booking_enabled' => 'string',
			'pn_tasks_manager_booking_timeslots' => 'string',
			'pn_tasks_manager_booking_duration' => 'integer',
		];
		foreach ($options as $option => $type) {
			register_setting('options', $option, [
				'type' => $type,
				'show_in_rest' => true,
				'default' => $type === 'integer' ? 0 : '',
			]);
		}
	}

	public static function woo_active()
	{
		return class_exists('WooCommerce') && function_exists('wc_get_product');
	}

	public static function enabled()
	{
		return self::woo_active()
			&& get_option('pn_tasks_manager_woo_payments_enabled', 'off') === 'on'
			&& get_option('pn_tasks_manager_booking_enabled', '') === 'on';
	}

	public static function hold_minutes()
	{
		$minutes = (int) get_option('pn_tasks_manager_woo_hold_minutes', 30);
		return max(5, min(1440, $minutes > 0 ? $minutes : 30));
	}

	/**
	 * Product that pays for one session of this booking instance:
	 * per-instance map first, then the generic session product.
	 */
	// pn-booking-popup-forms-woo-selector-20261220: product selector for the booking popup and settings.
	// Options carry the price in data attributes so the UI can show
	// it without asking anyone to type an ID or a price by hand.
	public static function product_options_for_select()
	{
		$options = [];
		if (!self::woo_active()) {
			return $options;
		}
		$products = get_posts([
			'post_type' => 'product',
			'post_status' => 'publish',
			'posts_per_page' => 500,
			'orderby' => 'title',
			'order' => 'ASC',
			'fields' => 'ids',
		]);
		foreach ($products as $product_id) {
			$product = wc_get_product($product_id);
			if (!$product) {
				continue;
			}
			if ($product->is_type('variable')) {
				foreach ($product->get_children() as $variation_id) {
					$variation = wc_get_product($variation_id);
					if ($variation && $variation->is_purchasable()) {
						$options[$variation_id] = self::product_option($variation);
					}
				}
			} elseif ($product->is_purchasable()) {
				$options[$product_id] = self::product_option($product);
			}
		}
		return $options;
	}

	private static function product_option($product)
	{
		$price_html = self::price_text($product);
		$label = $product->get_name();
		if ($price_html !== '') {
			$label .= ' — ' . $price_html;
		}
		return [
			'label' => $label,
			'data' => [
				'price' => $product->get_price(),
				'price-html' => $price_html,
			],
		];
	}

	/** Price straight from WooCommerce, or null when not a product. */
	public static function product_price($product_id)
	{
		if (!self::woo_active() || (int) $product_id <= 0) {
			return null;
		}
		$product = wc_get_product((int) $product_id);
		return $product ? (string) $product->get_price() : null;
	}

	/** Per-instance popup config, or [] when there is none. */
	private static function instance_config($shortcode_id)
	{
		if ($shortcode_id === '' || !class_exists('PN_TASKS_MANAGER_Shortcode_Config')) {
			return [];
		}
		$config = PN_TASKS_MANAGER_Shortcode_Config::get_config($shortcode_id);
		return is_array($config) ? $config : [];
	}

	public static function session_product_id($shortcode_id = '')
	{
		// Product picked in this calendar's own configuration popup
		// wins; '' inherits, 0 means no product for this calendar.
		$config = self::instance_config($shortcode_id);
		if (array_key_exists('payment_product_id', $config) && $config['payment_product_id'] !== '' && $config['payment_product_id'] !== null) {
			return (int) $config['payment_product_id'];
		}
		$map = self::parse_id_map(get_option('pn_tasks_manager_woo_service_products', ''));
		if ($shortcode_id !== '' && isset($map[$shortcode_id])) {
			return (int) $map[$shortcode_id];
		}
		return (int) get_option('pn_tasks_manager_woo_product_id', 0);
	}

	/**
	 * Pack products: [product_id => ['credits' => N, 'expiry_days' => D]].
	 * From the settings list and/or the product's own credit meta.
	 */
	public static function pack_products()
	{
		$packs = [];
		$raw = (string) get_option('pn_tasks_manager_woo_pack_products', '');
		foreach (preg_split('/[\r\n,]+/', $raw) as $line) {
			$line = trim($line);
			if ($line === '' || strpos($line, '=') === false) {
				continue;
			}
			list($id, $rest) = array_map('trim', explode('=', $line, 2));
			$parts = array_map('trim', explode(':', $rest));
			$credits = isset($parts[0]) ? (int) $parts[0] : 0;
			$expiry = isset($parts[1]) ? (int) $parts[1] : 0;
			if ((int) $id > 0 && $credits > 0) {
				$packs[(int) $id] = ['credits' => $credits, 'expiry_days' => max(0, $expiry)];
			}
		}
		return $packs;
	}

	public static function product_credits($product_id)
	{
		$packs = self::pack_products();
		if (isset($packs[(int) $product_id])) {
			return $packs[(int) $product_id];
		}
		$credits = (int) get_post_meta((int) $product_id, '_pn_tasks_session_credits', true);
		if ($credits > 0) {
			return [
				'credits' => $credits,
				'expiry_days' => max(0, (int) get_post_meta((int) $product_id, '_pn_tasks_credit_expiry_days', true)),
			];
		}
		return null;
	}

	private static function parse_id_map($raw)
	{
		$map = [];
		foreach (preg_split('/[\r\n,]+/', (string) $raw) as $line) {
			$line = trim($line);
			if ($line === '' || strpos($line, '=') === false) {
				continue;
			}
			list($key, $id) = array_map('trim', explode('=', $line, 2));
			if ($key !== '' && (int) $id > 0) {
				$map[sanitize_key($key)] = (int) $id;
			}
		}
		return $map;
	}

	/**
	 * Payment options for the booking calendar of one instance, or
	 * null when paid booking does not apply (feature off, no valid
	 * product). Prices are read from WooCommerce here, server-side.
	 */
	public static function payment_options($shortcode_id = '')
	{
		// '' inherits the global setting, '1' always requires
		// payment on this calendar, '0' never does.
		$config = self::instance_config($shortcode_id);
		$instance_payment = isset($config['payment_enabled']) ? (string) $config['payment_enabled'] : '';
		if ($instance_payment === '0') {
			return null;
		}
		if ($instance_payment === '1') {
			if (!self::woo_active() || get_option('pn_tasks_manager_booking_enabled', '') !== 'on') {
				return null;
			}
		} elseif (!self::enabled()) {
			return null;
		}
		$product_id = self::session_product_id($shortcode_id);
		$product = $product_id > 0 ? wc_get_product($product_id) : null;
		if (!$product || !$product->is_purchasable()) {
			return null;
		}
		$packs = [];
		foreach (self::pack_products() as $pack_id => $pack) {
			$pack_product = wc_get_product($pack_id);
			if ($pack_product && $pack_product->is_purchasable()) {
				$packs[] = [
					'product_id' => $pack_id,
					'name' => $pack_product->get_name(),
					'price_html' => self::price_text($pack_product),
					'credits' => $pack['credits'],
					'expiry_days' => $pack['expiry_days'],
				];
			}
		}
		$user_id = get_current_user_id();
		return [
			'product_id' => $product_id,
			'product_name' => $product->get_name(),
			'price_html' => self::price_text($product),
			'packs' => $packs,
			'credits_balance' => $user_id > 0 ? self::credit_balance($user_id) : 0,
			'allow_credit' => get_option('pn_tasks_manager_woo_allow_credit_booking', 'on') === 'on',
			'hold_minutes' => self::hold_minutes(),
			'logged_in' => $user_id > 0,
		];
	}

	// ---------------------------------------------------------------
	// Credits
	// ---------------------------------------------------------------

	public static function credit_batches($user_id)
	{
		$batches = get_user_meta((int) $user_id, self::CREDITS_META, true);
		return is_array($batches) ? $batches : [];
	}

	public static function credit_balance($user_id)
	{
		$now = time();
		$total = 0;
		foreach (self::credit_batches($user_id) as $batch) {
			if (!empty($batch['expires']) && (int) $batch['expires'] < $now) {
				continue;
			}
			$total += max(0, (int) ($batch['remaining'] ?? 0));
		}
		return $total;
	}

	public static function next_credit_expiry($user_id)
	{
		$now = time();
		$next = 0;
		foreach (self::credit_batches($user_id) as $batch) {
			if ((int) ($batch['remaining'] ?? 0) > 0 && !empty($batch['expires']) && (int) $batch['expires'] >= $now) {
				$next = $next === 0 ? (int) $batch['expires'] : min($next, (int) $batch['expires']);
			}
		}
		return $next;
	}

	private static function save_batches($user_id, $batches)
	{
		$batches = array_values(array_filter($batches, function ($batch) {
			return (int) ($batch['remaining'] ?? 0) > 0;
		}));
		update_user_meta((int) $user_id, self::CREDITS_META, $batches);
	}

	private static function ledger($user_id, $entry)
	{
		$ledger = get_user_meta((int) $user_id, self::LEDGER_META, true);
		if (!is_array($ledger)) {
			$ledger = [];
		}
		$entry['time'] = time();
		$ledger[] = $entry;
		if (count($ledger) > 200) {
			$ledger = array_slice($ledger, -200);
		}
		update_user_meta((int) $user_id, self::LEDGER_META, $ledger);
	}

	public static function grant_credits($user_id, $credits, $expiry_days, $order_id, $product_id)
	{
		$user_id = (int) $user_id;
		$credits = (int) $credits;
		if ($user_id <= 0 || $credits <= 0) {
			return false;
		}
		$batches = self::credit_batches($user_id);
		$batches[] = [
			'remaining' => $credits,
			'expires' => $expiry_days > 0 ? time() + $expiry_days * DAY_IN_SECONDS : 0,
			'order_id' => (int) $order_id,
			'product_id' => (int) $product_id,
			'granted' => time(),
		];
		self::save_batches($user_id, $batches);
		self::ledger($user_id, ['type' => 'grant', 'credits' => $credits, 'order_id' => (int) $order_id, 'product_id' => (int) $product_id]);
		return true;
	}

	/**
	 * Spend one credit FIFO. Returns true, or WP_Error when the
	 * balance is empty. A short transient lock keeps two parallel
	 * bookings from spending the same last credit.
	 */
	public static function consume_credit($user_id, $appointment_id)
	{
		$user_id = (int) $user_id;
		$lock_key = 'pn_tasks_credit_lock_' . $user_id;
		for ($i = 0; $i < 10 && get_transient($lock_key); $i++) {
			usleep(200000);
		}
		set_transient($lock_key, 1, 30);
		try {
			$now = time();
			$batches = self::credit_batches($user_id);
			// FIFO by expiry (no-expiry batches last), then grant date.
			usort($batches, function ($a, $b) {
				$ea = !empty($a['expires']) ? (int) $a['expires'] : PHP_INT_MAX;
				$eb = !empty($b['expires']) ? (int) $b['expires'] : PHP_INT_MAX;
				if ($ea !== $eb) {
					return $ea < $eb ? -1 : 1;
				}
				return (int) ($a['granted'] ?? 0) - (int) ($b['granted'] ?? 0);
			});
			foreach ($batches as $index => $batch) {
				if ((int) ($batch['remaining'] ?? 0) <= 0) {
					continue;
				}
				if (!empty($batch['expires']) && (int) $batch['expires'] < $now) {
					continue;
				}
				$batches[$index]['remaining'] = (int) $batch['remaining'] - 1;
				self::save_batches($user_id, $batches);
				self::ledger($user_id, ['type' => 'consume', 'credits' => -1, 'appointment_id' => (int) $appointment_id]);
				return true;
			}
			return new WP_Error('no_credits', __('You have no session credits left. Please pay for this session or buy a pack.', 'pn-tasks-manager'));
		} finally {
			delete_transient($lock_key);
		}
	}

	public static function restore_credit($user_id, $appointment_id)
	{
		$user_id = (int) $user_id;
		if ($user_id <= 0) {
			return;
		}
		$batches = self::credit_batches($user_id);
		$batches[] = [
			'remaining' => 1,
			'expires' => 0,
			'order_id' => 0,
			'product_id' => 0,
			'granted' => time(),
			'restored_from_appointment' => (int) $appointment_id,
		];
		self::save_batches($user_id, $batches);
		self::ledger($user_id, ['type' => 'restore', 'credits' => 1, 'appointment_id' => (int) $appointment_id]);
	}

	public static function on_appointment_cancelled($appointment_id)
	{
		if (get_post_meta($appointment_id, self::META_PREFIX . 'method', true) !== 'credit') {
			return;
		}
		if (get_post_meta($appointment_id, self::META_PREFIX . 'credit_restored', true)) {
			return;
		}
		$user_id = (int) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_user_id', true);
		if ($user_id > 0) {
			self::restore_credit($user_id, $appointment_id);
			update_post_meta($appointment_id, self::META_PREFIX . 'credit_restored', 1);
		}
	}

	// ---------------------------------------------------------------
	// Booking flow (called from the public AJAX create handler)
	// ---------------------------------------------------------------

	/**
	 * Decide how this booking is paid. Returns:
	 *  - null: paid booking does not apply, book as before.
	 *  - ['method' => 'credit'] spend a credit, confirm now.
	 *  - ['method' => 'session'|'pack', 'product_id' => N] hold + cart.
	 *  - WP_Error: invalid choice (e.g. credit with empty balance).
	 * The choice comes from the request, but product, price and
	 * balance are all resolved on the server.
	 */
	public static function resolve_payment_choice($shortcode_id, $choice)
	{
		$options = self::payment_options($shortcode_id);
		if ($options === null) {
			return null;
		}
		$choice = sanitize_key((string) $choice);
		if ($choice === 'credit') {
			if (!$options['allow_credit'] || !$options['logged_in']) {
				return new WP_Error('credit_unavailable', __('Session credits are only available when you are logged in. Please pay for this session instead.', 'pn-tasks-manager'));
			}
			if ($options['credits_balance'] < 1) {
				return new WP_Error('no_credits', __('You have no session credits left. Please pay for this session or buy a pack.', 'pn-tasks-manager'));
			}
			return ['method' => 'credit'];
		}
		if (strpos($choice, 'pack_') === 0) {
			$pack_id = (int) substr($choice, 5);
			foreach ($options['packs'] as $pack) {
				if ($pack['product_id'] === $pack_id) {
					return ['method' => 'pack', 'product_id' => $pack_id, 'credits' => $pack['credits']];
				}
			}
			return new WP_Error('invalid_pack', __('That session pack is not available. Please choose another option.', 'pn-tasks-manager'));
		}
		// Default and explicit 'session': pay for this one session.
		return ['method' => 'session', 'product_id' => $options['product_id']];
	}

	/**
	 * After a payment_pending appointment is created: put the product
	 * in the cart with the appointment attached and return where to
	 * send the visitor (cart or checkout, per settings).
	 */
	public static function add_to_cart_and_redirect_url($appointment_id, $product_id, $method)
	{
		if (!self::woo_active() || !WC()->cart) {
			return new WP_Error('woo_unavailable', __('Online payment is not available right now. Please try again later.', 'pn-tasks-manager'));
		}
		$date = get_post_meta($appointment_id, 'pn_tasks_manager_appointment_date', true);
		$time = get_post_meta($appointment_id, 'pn_tasks_manager_appointment_start_time', true);
		$cart_item_data = [
			'pn_tasks_appointment_id' => (int) $appointment_id,
			'pn_tasks_payment_method' => $method,
			'pn_tasks_appointment_label' => sprintf(
				/* translators: 1: date, 2: time */
				__('Appointment on %1$s at %2$s', 'pn-tasks-manager'),
				$date,
				$time
			),
			// Unique per appointment so two bookings never merge.
			'unique_key' => md5('pn_tasks_' . $appointment_id . '_' . wp_generate_password(8, false)),
		];
		$cart_product = wc_get_product((int) $product_id);
		$parent_id = $cart_product && $cart_product->is_type('variation') ? $cart_product->get_parent_id() : (int) $product_id;
		$variation_id = $cart_product && $cart_product->is_type('variation') ? (int) $product_id : 0;
		$added = WC()->cart->add_to_cart($parent_id, 1, $variation_id, [], $cart_item_data);
		if (!$added) {
			return new WP_Error('cart_failed', __('We could not add the session to your cart. Please try again.', 'pn-tasks-manager'));
		}
		update_post_meta($appointment_id, self::META_PREFIX . 'product_id', (int) $product_id);
		update_post_meta($appointment_id, self::META_PREFIX . 'method', $method);
		update_post_meta($appointment_id, self::META_PREFIX . 'status', 'unpaid');
		update_post_meta($appointment_id, self::META_PREFIX . 'hold_expires', time() + self::hold_minutes() * MINUTE_IN_SECONDS);

		self::send_payment_pending_email($appointment_id);

		$target = get_option('pn_tasks_manager_woo_checkout_redirect', 'checkout');
		return $target === 'cart' ? wc_get_cart_url() : wc_get_checkout_url();
	}

	public static function cart_item_data($item_data, $cart_item)
	{
		if (!empty($cart_item['pn_tasks_appointment_label'])) {
			$item_data[] = [
				'key' => __('Booking', 'pn-tasks-manager'),
				'value' => $cart_item['pn_tasks_appointment_label'],
			];
		}
		return $item_data;
	}

	public static function cart_item_name($name, $cart_item, $cart_item_key)
	{
		if (!empty($cart_item['pn_tasks_appointment_label'])) {
			$name .= ' — ' . esc_html($cart_item['pn_tasks_appointment_label']);
		}
		return $name;
	}

	public static function order_line_item_meta($item, $cart_item_key, $values, $order)
	{
		if (!empty($values['pn_tasks_appointment_id'])) {
			$item->add_meta_data('_pn_tasks_appointment_id', (int) $values['pn_tasks_appointment_id'], true);
			$item->add_meta_data(__('Booking', 'pn-tasks-manager'), (string) ($values['pn_tasks_appointment_label'] ?? ''), true);
			$item->add_meta_data('_pn_tasks_payment_method', (string) ($values['pn_tasks_payment_method'] ?? 'session'), true);
		}
	}

	// ---------------------------------------------------------------
	// Order lifecycle
	// ---------------------------------------------------------------

	private static function order_appointment_items($order)
	{
		$items = [];
		foreach ($order->get_items() as $item) {
			$appointment_id = (int) $item->get_meta('_pn_tasks_appointment_id');
			if ($appointment_id > 0) {
				$items[] = ['item' => $item, 'appointment_id' => $appointment_id];
			}
		}
		return $items;
	}

	public static function on_order_paid($order_id)
	{
		$order = wc_get_order($order_id);
		if (!$order) {
			return;
		}
		// 1) Grant pack credits for every pack item (with or without
		//    an attached booking). Idempotent per order+item.
		self::grant_pack_credits_for_order($order);

		// 2) Confirm attached appointments.
		foreach (self::order_appointment_items($order) as $entry) {
			$appointment_id = $entry['appointment_id'];
			$status = get_post_meta($appointment_id, 'pn_tasks_manager_appointment_status', true);
			if (!in_array($status, ['payment_pending', 'pending'], true)) {
				continue; // Already confirmed/cancelled: idempotent.
			}
			$method = (string) $entry['item']->get_meta('_pn_tasks_payment_method');
			update_post_meta($appointment_id, self::META_PREFIX . 'order_id', (int) $order_id);
			update_post_meta($appointment_id, self::META_PREFIX . 'status', 'paid');
			delete_post_meta($appointment_id, self::META_PREFIX . 'hold_expires');

			if ($method === 'pack') {
				// The pack just granted credits; spend one on this
				// booking so the balance reflects the session used.
				$user_id = (int) $order->get_customer_id();
				if ($user_id <= 0) {
					$user_id = (int) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_user_id', true);
				}
				if ($user_id > 0) {
					$consumed = self::consume_credit($user_id, $appointment_id);
					if (!is_wp_error($consumed)) {
						update_post_meta($appointment_id, self::META_PREFIX . 'credit_consumed_from_pack', 1);
					}
				}
			}
			self::confirm_appointment($appointment_id);
		}
	}

	private static function grant_pack_credits_for_order($order)
	{
		$done = $order->get_meta('_pn_tasks_credits_granted_items');
		$done = is_array($done) ? $done : [];
		$changed = false;
		foreach ($order->get_items() as $item_id => $item) {
			if (isset($done[$item_id])) {
				continue;
			}
			$product_id = $item->get_variation_id() ? $item->get_variation_id() : $item->get_product_id();
			$pack = self::product_credits($product_id);
			if (!$pack) {
				continue;
			}
			$quantity = max(1, (int) $item->get_quantity());
			$credits = $pack['credits'] * $quantity;
			$user_id = (int) $order->get_customer_id();
			if ($user_id > 0) {
				self::grant_credits($user_id, $credits, $pack['expiry_days'], $order->get_id(), $product_id);
			} else {
				// Guest purchase: park the credits against the billing
				// email; they are claimed when that email registers or
				// logs in. Never shown to anyone else.
				$email = strtolower((string) $order->get_billing_email());
				if ($email !== '') {
					$pending = get_option('pn_tasks_manager_pending_guest_credits', []);
					if (!is_array($pending)) {
						$pending = [];
					}
					$pending[] = [
						'email' => $email,
						'credits' => $credits,
						'expiry_days' => $pack['expiry_days'],
						'order_id' => (int) $order->get_id(),
						'product_id' => (int) $product_id,
						'time' => time(),
					];
					update_option('pn_tasks_manager_pending_guest_credits', $pending, false);
				}
			}
			$done[$item_id] = $credits;
			$changed = true;
		}
		if ($changed) {
			$order->update_meta_data('_pn_tasks_credits_granted_items', $done);
			$order->save();
		}
	}

	public static function claim_guest_credits($user_login, $user)
	{
		if ($user instanceof WP_User) {
			self::claim_guest_credits_by_id($user->ID);
		}
	}

	public static function claim_guest_credits_by_id($user_id)
	{
		$user = get_userdata((int) $user_id);
		if (!$user) {
			return;
		}
		$pending = get_option('pn_tasks_manager_pending_guest_credits', []);
		if (!is_array($pending) || empty($pending)) {
			return;
		}
		$email = strtolower($user->user_email);
		$remaining = [];
		foreach ($pending as $entry) {
			if (isset($entry['email']) && strtolower($entry['email']) === $email) {
				self::grant_credits($user_id, (int) $entry['credits'], (int) $entry['expiry_days'], (int) $entry['order_id'], (int) $entry['product_id']);
			} else {
				$remaining[] = $entry;
			}
		}
		if (count($remaining) !== count($pending)) {
			update_option('pn_tasks_manager_pending_guest_credits', $remaining, false);
		}
	}

	public static function on_order_failed($order_id)
	{
		$order = wc_get_order($order_id);
		if (!$order) {
			return;
		}
		foreach (self::order_appointment_items($order) as $entry) {
			$appointment_id = $entry['appointment_id'];
			if (get_post_meta($appointment_id, 'pn_tasks_manager_appointment_status', true) !== 'payment_pending') {
				continue;
			}
			self::release_appointment($appointment_id, __('Payment was not completed, so the held slot was released.', 'pn-tasks-manager'));
		}
	}

	public static function on_order_refunded($order_id)
	{
		$order = wc_get_order($order_id);
		if (!$order) {
			return;
		}
		foreach (self::order_appointment_items($order) as $entry) {
			$appointment_id = $entry['appointment_id'];
			$status = get_post_meta($appointment_id, 'pn_tasks_manager_appointment_status', true);
			if (in_array($status, ['payment_pending', 'pending', 'confirmed'], true)) {
				update_post_meta($appointment_id, self::META_PREFIX . 'status', 'refunded');
				PN_TASKS_MANAGER_Appointment_Manager::pn_tasks_manager_cancel_appointment(
					$appointment_id,
					__('Order refunded.', 'pn-tasks-manager')
				);
			}
		}
	}

	/**
	 * Move a paid appointment to confirmed (or pending approval when
	 * the booking instance requires it) and run the same follow-ups
	 * as a normal confirmed booking: video link, emails, reminders.
	 */
	public static function confirm_appointment($appointment_id)
	{
		$shortcode_id = (string) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_shortcode_id', true);
		$config = $shortcode_id !== '' ? PN_TASKS_MANAGER_Shortcode_Config::get_config($shortcode_id) : [];
		$require_approval = !empty($config['require_approval']) && $config['require_approval'] === '1';
		$status = $require_approval ? 'pending' : 'confirmed';
		update_post_meta($appointment_id, 'pn_tasks_manager_appointment_status', $status);

		if ($status === 'confirmed') {
			if (class_exists('PN_TASKS_MANAGER_Features')) {
				PN_TASKS_MANAGER_Features::ensure_video_link($appointment_id);
				PN_TASKS_MANAGER_Features::schedule_whatsapp_reminder($appointment_id);
			}
			if (class_exists('PN_TASKS_MANAGER_Email_Service')) {
				PN_TASKS_MANAGER_Email_Service::pn_tasks_manager_send_request_email($appointment_id);
			}
			if (class_exists('PN_TASKS_MANAGER_Appointment_Reminders')) {
				PN_TASKS_MANAGER_Appointment_Reminders::pn_tasks_manager_schedule_reminder_24h($appointment_id);
			}
		} elseif (class_exists('PN_TASKS_MANAGER_Email_Service')) {
			PN_TASKS_MANAGER_Email_Service::pn_tasks_manager_send_pending_notification($appointment_id);
		}
		do_action('pn_tasks_manager_appointment_payment_confirmed', $appointment_id);
	}

	public static function release_appointment($appointment_id, $reason)
	{
		update_post_meta($appointment_id, 'pn_tasks_manager_appointment_status', 'cancelled');
		update_post_meta($appointment_id, self::META_PREFIX . 'status', 'released');
		delete_post_meta($appointment_id, self::META_PREFIX . 'hold_expires');
		self::send_released_email($appointment_id);
		do_action('pn_tasks_manager_appointment_payment_released', $appointment_id, $reason);
	}

	public static function release_expired_holds()
	{
		$ids = get_posts([
			'post_type' => 'pn_tasks_appointment',
			'post_status' => 'publish',
			'posts_per_page' => 100,
			'fields' => 'ids',
			'meta_query' => [
				['key' => 'pn_tasks_manager_appointment_status', 'value' => 'payment_pending'],
				['key' => self::META_PREFIX . 'hold_expires', 'value' => time(), 'compare' => '<', 'type' => 'NUMERIC'],
			],
		]);
		foreach ($ids as $appointment_id) {
			self::release_appointment($appointment_id, __('Payment hold expired.', 'pn-tasks-manager'));
		}
		return count($ids);
	}

	// ---------------------------------------------------------------
	// Emails (plain, through the existing email service fallback)
	// ---------------------------------------------------------------

	private static function appointment_summary_text($appointment_id)
	{
		return sprintf(
			/* translators: 1: date, 2: start time, 3: end time */
			__('%1$s, %2$s–%3$s', 'pn-tasks-manager'),
			get_post_meta($appointment_id, 'pn_tasks_manager_appointment_date', true),
			get_post_meta($appointment_id, 'pn_tasks_manager_appointment_start_time', true),
			get_post_meta($appointment_id, 'pn_tasks_manager_appointment_end_time', true)
		);
	}

	public static function send_payment_pending_email($appointment_id)
	{
		$email = get_post_meta($appointment_id, 'pn_tasks_manager_appointment_user_email', true);
		if (!$email || !class_exists('PN_TASKS_MANAGER_Email_Service')) {
			return;
		}
		$checkout = self::woo_active() ? wc_get_checkout_url() : home_url('/');
		$subject = __('Complete your payment to confirm your appointment', 'pn-tasks-manager');
		$body = '<p>' . esc_html(sprintf(
			/* translators: 1: appointment date/time, 2: minutes the slot is held */
			__('Your appointment on %1$s is held for %2$d minutes while you complete the payment. If payment is not completed in time, the slot is released.', 'pn-tasks-manager'),
			self::appointment_summary_text($appointment_id),
			self::hold_minutes()
		)) . '</p><p><a href="' . esc_url($checkout) . '">' . esc_html__('Go to checkout', 'pn-tasks-manager') . '</a></p>';
		PN_TASKS_MANAGER_Email_Service::pn_tasks_manager_send_email_with_fallback($email, $subject, $body, 'payment_pending');
	}

	public static function send_released_email($appointment_id)
	{
		$email = get_post_meta($appointment_id, 'pn_tasks_manager_appointment_user_email', true);
		if (!$email || !class_exists('PN_TASKS_MANAGER_Email_Service')) {
			return;
		}
		$subject = __('Your held appointment was released', 'pn-tasks-manager');
		$body = '<p>' . esc_html(sprintf(
			/* translators: %s: appointment date/time */
			__('Payment for your appointment on %s was not completed, so the slot has been released. You can book again whenever you are ready.', 'pn-tasks-manager'),
			self::appointment_summary_text($appointment_id)
		)) . '</p>';
		PN_TASKS_MANAGER_Email_Service::pn_tasks_manager_send_email_with_fallback($email, $subject, $body, 'payment_released');
	}

	// ---------------------------------------------------------------
	// Admin product fields + balance shortcode
	// ---------------------------------------------------------------

	public static function product_fields()
	{
		global $post;
		echo '<div class="options_group">';
		woocommerce_wp_text_input([
			'id' => '_pn_tasks_session_credits',
			'label' => __('PN session credits (pack)', 'pn-tasks-manager'),
			'description' => __('Sessions this product grants as booking credits when bought (for example 5 or 10). Leave empty for a normal product. A single-session product needs no credits: link it in Tasks Manager settings instead.', 'pn-tasks-manager'),
			'desc_tip' => true,
			'type' => 'number',
			'custom_attributes' => ['min' => '0', 'step' => '1'],
			'value' => get_post_meta($post->ID, '_pn_tasks_session_credits', true),
		]);
		woocommerce_wp_text_input([
			'id' => '_pn_tasks_credit_expiry_days',
			'label' => __('PN credit expiry (days)', 'pn-tasks-manager'),
			'description' => __('Days the granted credits stay valid. Empty or 0 means they never expire.', 'pn-tasks-manager'),
			'desc_tip' => true,
			'type' => 'number',
			'custom_attributes' => ['min' => '0', 'step' => '1'],
			'value' => get_post_meta($post->ID, '_pn_tasks_credit_expiry_days', true),
		]);
		echo '</div>';
	}

	public static function save_product_fields($post_id)
	{
		if (!current_user_can('edit_post', $post_id)) {
			return;
		}
		$credits = isset($_POST['_pn_tasks_session_credits']) ? absint(wp_unslash($_POST['_pn_tasks_session_credits'])) : 0; // phpcs:ignore WordPress.Security.NonceVerification -- WooCommerce verifies its own nonce.
		$expiry = isset($_POST['_pn_tasks_credit_expiry_days']) ? absint(wp_unslash($_POST['_pn_tasks_credit_expiry_days'])) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		if ($credits > 0) {
			update_post_meta($post_id, '_pn_tasks_session_credits', $credits);
			update_post_meta($post_id, '_pn_tasks_credit_expiry_days', $expiry);
		} else {
			delete_post_meta($post_id, '_pn_tasks_session_credits');
			delete_post_meta($post_id, '_pn_tasks_credit_expiry_days');
		}
	}

	public static function credits_shortcode()
	{
		if (!is_user_logged_in()) {
			return '<p>' . esc_html__('Log in to see your session credits.', 'pn-tasks-manager') . '</p>';
		}
		$user_id = get_current_user_id();
		$balance = self::credit_balance($user_id);
		$html = '<p class="pn-tasks-manager-session-credits">' . esc_html(sprintf(
			/* translators: %d: number of session credits */
			_n('You have %d session credit.', 'You have %d session credits.', $balance, 'pn-tasks-manager'),
			$balance
		));
		$next = self::next_credit_expiry($user_id);
		if ($next > 0) {
			$html .= ' ' . esc_html(sprintf(
				/* translators: %s: expiry date */
				__('The next credits expire on %s.', 'pn-tasks-manager'),
				wp_date(get_option('date_format'), $next)
			));
		}
		return $html . '</p>';
	}
}
