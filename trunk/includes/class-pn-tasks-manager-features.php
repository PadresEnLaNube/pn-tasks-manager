<?php
/**
 * Booking features (phase 1): WhatsApp reminders, video-call links
 * and booking rules (buffers / minimum notice / maximum advance).
 *
 * Additive layer on top of the existing appointment system:
 *
 * - WhatsApp reminders use the official WhatsApp Cloud API with an
 *   approved template message. They are off by default and only work
 *   once the site owner saves a phone number ID, an access token
 *   (stored encrypted, enc:v1:) and an approved template name.
 *   Without those credentials nothing can be sent automatically:
 *   the fallback is a pre-filled wa.me link to the business number
 *   in the reminder email and on the appointment management page,
 *   which the client taps to message the business. A message is
 *   only sent to numbers in explicit international format
 *   (+<country code><number> or 00...) and only when the client
 *   opted in on the booking form. Results are recorded in post
 *   meta without personal data.
 * - Video-call links are generated when an appointment is
 *   confirmed. Jitsi is the default provider and needs no keys:
 *   each appointment gets a unique room with a random token.
 *   Zoom / Google Meet / custom providers use one manual link
 *   configured by the admin (shared by all appointments); creating
 *   unique Zoom/Meet meetings would need OAuth credentials per
 *   site, which this plugin deliberately does not collect.
 * - Booking rules (buffer before/after in minutes, minimum notice
 *   in hours, maximum advance in days) are global settings that a
 *   booking instance (shortcode config, the per-service equivalent
 *   in this plugin) can override. Configuration is always resolved
 *   server-side from saved options/config, never from the request.
 *
 * @link       padresenlanube.com/
 * @since      1.0.84
 * @package    PN_TASKS_MANAGER
 * @subpackage pn-tasks-manager/includes
 * @author     Padres en la Nube
 */
class PN_TASKS_MANAGER_Features
{
	const CRON_HOOK = 'pn_tasks_manager_send_whatsapp_reminder';

	const OPTION_BUFFER_BEFORE = 'pn_tasks_manager_booking_buffer_before';
	const OPTION_BUFFER_AFTER = 'pn_tasks_manager_booking_buffer_after';
	const OPTION_MIN_NOTICE_HOURS = 'pn_tasks_manager_booking_min_notice_hours';
	const OPTION_MAX_ADVANCE_DAYS = 'pn_tasks_manager_booking_max_advance_days';

	const OPTION_WHATSAPP_ENABLED = 'pn_tasks_manager_whatsapp_enabled';
	const OPTION_WHATSAPP_PHONE_NUMBER_ID = 'pn_tasks_manager_whatsapp_phone_number_id';
	const OPTION_WHATSAPP_ACCESS_TOKEN = 'pn_tasks_manager_whatsapp_access_token';
	const OPTION_WHATSAPP_TEMPLATE_NAME = 'pn_tasks_manager_whatsapp_template_name';
	const OPTION_WHATSAPP_TEMPLATE_LANGUAGE = 'pn_tasks_manager_whatsapp_template_language';
	const OPTION_WHATSAPP_API_VERSION = 'pn_tasks_manager_whatsapp_api_version';
	const OPTION_WHATSAPP_REMINDER_HOURS = 'pn_tasks_manager_whatsapp_reminder_hours';
	const OPTION_WHATSAPP_BUSINESS_NUMBER = 'pn_tasks_manager_whatsapp_business_number';

	const OPTION_VIDEO_PROVIDER = 'pn_tasks_manager_video_provider';
	const OPTION_VIDEO_JITSI_DOMAIN = 'pn_tasks_manager_video_jitsi_domain';
	const OPTION_VIDEO_MANUAL_URL = 'pn_tasks_manager_video_manual_url';

	const META_VIDEO_URL = 'pn_tasks_manager_appointment_video_url';
	const META_VIDEO_PROVIDER = 'pn_tasks_manager_appointment_video_provider';
	const META_WHATSAPP_OPT_IN = 'pn_tasks_manager_appointment_whatsapp_opt_in';
	const META_WHATSAPP_SCHEDULED = 'pn_tasks_manager_appointment_whatsapp_scheduled';
	const META_WHATSAPP_STATUS = 'pn_tasks_manager_appointment_whatsapp_status';
	const META_WHATSAPP_SENT_AT = 'pn_tasks_manager_appointment_whatsapp_sent_at';
	const META_WHATSAPP_SENT_FOR = 'pn_tasks_manager_appointment_whatsapp_sent_for';
	const META_WHATSAPP_MESSAGE_ID = 'pn_tasks_manager_appointment_whatsapp_message_id';
	const META_WHATSAPP_ERROR_CODE = 'pn_tasks_manager_appointment_whatsapp_error_code';
	const META_WHATSAPP_ATTEMPTS = 'pn_tasks_manager_appointment_whatsapp_attempts';

	const SECRET_PREFIX = 'enc:v1:';
	const SECRET_MASK = '••••••••';

	private static $rescheduling = false;

	/**
	 * Register hooks. Called once from the core plugin class.
	 */
	public static function register()
	{
		// The WhatsApp access token stays encrypted/masked and every
		// feature option is sanitized on save, whichever code path
		// writes it (settings form, settings import, ...).
		add_filter('pre_update_option_' . self::OPTION_WHATSAPP_ACCESS_TOKEN, [__CLASS__, 'filter_secret_update'], 10, 3);
		add_filter('pre_add_option_' . self::OPTION_WHATSAPP_ACCESS_TOKEN, [__CLASS__, 'filter_secret_add'], 10, 2);
		add_filter('option_' . self::OPTION_WHATSAPP_ACCESS_TOKEN, [__CLASS__, 'filter_secret_read']);

		foreach (self::sanitized_options() as $option) {
			add_filter('pre_update_option_' . $option, [__CLASS__, 'filter_option_value'], 10, 3);
			add_filter('pre_add_option_' . $option, [__CLASS__, 'filter_option_value'], 10, 2);
		}

		// WhatsApp reminder cron (same pattern as the email reminder
		// cron in PN_TASKS_MANAGER_Appointment_Reminders, but with its
		// own event/hours so it also works when email reminders are
		// switched off).
		add_action(self::CRON_HOOK, [__CLASS__, 'execute_whatsapp_reminder'], 10, 1);
		add_action('pn_tasks_manager_daily_cleanup', [__CLASS__, 'cleanup_orphaned_whatsapp_crons']);

		// Appointment lifecycle.
		add_action('pn_tasks_manager_appointment_created', [__CLASS__, 'on_appointment_confirmed'], 10, 1);
		add_action('pn_tasks_manager_appointment_approved', [__CLASS__, 'on_appointment_confirmed'], 10, 1);
		add_action('pn_tasks_manager_appointment_updated', [__CLASS__, 'on_appointment_updated'], 10, 1);
		add_action('pn_tasks_manager_appointment_cancelled', [__CLASS__, 'unschedule_whatsapp_reminder'], 10, 1);
		add_action('pn_tasks_manager_appointment_rejected', [__CLASS__, 'unschedule_whatsapp_reminder'], 10, 1);
		add_action('pn_tasks_manager_appointment_set_pending', [__CLASS__, 'unschedule_whatsapp_reminder'], 10, 1);
		add_action('pn_tasks_manager_appointment_deleted', [__CLASS__, 'unschedule_whatsapp_reminder'], 10, 1);
		// Approvals/cancellations done in the wp-admin meta box do not
		// fire the actions above; sync from the stored status instead.
		add_action('save_post_pn_tasks_appointment', [__CLASS__, 'on_appointment_saved'], 20, 1);

		// Configuring WhatsApp after appointments already exist must
		// schedule their reminders (and disabling must cancel them).
		add_action('updated_option', [__CLASS__, 'maybe_reschedule_whatsapp_reminders'], 10, 1);
		add_action('added_option', [__CLASS__, 'maybe_reschedule_whatsapp_reminders'], 10, 1);

		// Single-appointment ICS download (management token, owner or
		// admin) and the admin "send WhatsApp reminder now" action.
		add_action('wp_ajax_pn_tasks_manager_appointment_ics', [__CLASS__, 'download_appointment_ics']);
		add_action('wp_ajax_nopriv_pn_tasks_manager_appointment_ics', [__CLASS__, 'download_appointment_ics']);
		add_action('wp_ajax_pn_tasks_manager_whatsapp_send_now', [__CLASS__, 'ajax_whatsapp_send_now']);

		add_action('admin_init', [__CLASS__, 'register_meta_box']);
		add_action('admin_enqueue_scripts', [__CLASS__, 'enqueue_admin_assets']);
	}

	// -----------------------------------------------------------------
	// Booking rules (buffers / minimum notice / maximum advance)
	// -----------------------------------------------------------------

	/**
	 * Resolve the booking rules for a booking instance.
	 *
	 * Global settings are the defaults; a saved shortcode config may
	 * override each rule (empty value = inherit the global setting,
	 * "0" = explicit zero). An unknown shortcode ID never overrides
	 * anything, so request data cannot weaken the rules.
	 *
	 * @param string $shortcode_id Booking instance ID.
	 * @return array{buffer_before:int,buffer_after:int,min_notice_hours:int,max_advance_days:int}
	 */
	public static function resolve_booking_rules($shortcode_id = '')
	{
		$rules = [
			'buffer_before' => self::capped_int(get_option(self::OPTION_BUFFER_BEFORE, 0), 0, 240),
			'buffer_after' => self::capped_int(get_option(self::OPTION_BUFFER_AFTER, 0), 0, 240),
			'min_notice_hours' => self::capped_int(get_option(self::OPTION_MIN_NOTICE_HOURS, 0), 0, 720),
			'max_advance_days' => self::capped_int(get_option(self::OPTION_MAX_ADVANCE_DAYS, 0), 0, 730),
		];

		$shortcode_id = is_string($shortcode_id) ? sanitize_key($shortcode_id) : '';
		if ($shortcode_id !== '') {
			$configs = get_option('pn_tasks_manager_shortcode_configs', []);
			if (is_array($configs) && isset($configs[$shortcode_id]) && is_array($configs[$shortcode_id])) {
				$config = $configs[$shortcode_id];
				$overrides = [
					'buffer_before' => ['custom_buffer_before', 240],
					'buffer_after' => ['custom_buffer_after', 240],
					'min_notice_hours' => ['custom_min_notice_hours', 720],
					'max_advance_days' => ['custom_max_advance_days', 730],
				];
				foreach ($overrides as $rule => $spec) {
					list($key, $max) = $spec;
					if (isset($config[$key]) && $config[$key] !== '' && is_numeric($config[$key])) {
						$rules[$rule] = self::capped_int($config[$key], 0, $max);
					}
				}
			}
		}

		return $rules;
	}

	private static function capped_int($value, $min, $max)
	{
		$value = is_numeric($value) ? (int) $value : $min;
		return max($min, min($max, $value));
	}

	/**
	 * Site timezone as a DateTimeZone (appointment date/times are
	 * stored as naive local values in this timezone).
	 */
	public static function site_timezone()
	{
		if (function_exists('wp_timezone')) {
			return wp_timezone();
		}
		$timezone_string = get_option('timezone_string');
		if ($timezone_string) {
			try {
				return new DateTimeZone($timezone_string);
			} catch (Exception $e) {
				// Fall through to UTC.
			}
		}
		return new DateTimeZone('UTC');
	}

	/**
	 * Appointment start as a DateTimeImmutable in the site timezone,
	 * or null when the stored date/time is not valid.
	 */
	public static function appointment_datetime($appointment_id)
	{
		$date = get_post_meta($appointment_id, 'pn_tasks_manager_appointment_date', true);
		$time = get_post_meta($appointment_id, 'pn_tasks_manager_appointment_start_time', true);
		return self::datetime_from_parts($date, $time);
	}

	public static function datetime_from_parts($date, $time)
	{
		if (!is_string($date) || !is_string($time)
			|| !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
			|| !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $time)) {
			return null;
		}
		$datetime = DateTimeImmutable::createFromFormat(
			'Y-m-d H:i',
			$date . ' ' . substr($time, 0, 5),
			self::site_timezone()
		);
		// createFromFormat() rolls invalid values over (Feb 31
		// becomes Mar 3) instead of failing; reject those.
		if ($datetime === false
			|| $datetime->format('Y-m-d H:i') !== $date . ' ' . substr($time, 0, 5)) {
			return null;
		}
		return $datetime;
	}

	/**
	 * Format a true Unix timestamp in the site timezone.
	 * date_i18n() expects a timestamp already offset to local
	 * time, so passing an epoch would shift the result; wp_date()
	 * takes the epoch plus an explicit timezone.
	 */
	public static function format_timestamp($format, $timestamp)
	{
		if (function_exists('wp_date')) {
			return wp_date($format, $timestamp, self::site_timezone());
		}
		$datetime = new DateTimeImmutable('@' . $timestamp);
		return $datetime->setTimezone(self::site_timezone())->format($format);
	}

	// -----------------------------------------------------------------
	// Phone numbers
	// -----------------------------------------------------------------

	/**
	 * Normalize a client phone number for WhatsApp.
	 *
	 * Only explicit international format is accepted: a leading "+"
	 * or "00" followed by country code and number (E.164 shape,
	 * 8-15 digits, first digit non-zero). National numbers without
	 * a country code are rejected instead of guessed, so reminders
	 * are never sent to the wrong country.
	 *
	 * @param string $phone Raw phone as entered by the client.
	 * @return string Digits only (no "+"), or '' when not valid.
	 */
	public static function normalize_client_phone($phone)
	{
		if (!is_string($phone)) {
			return '';
		}
		$phone = trim($phone);
		$has_prefix = false;
		if (strpos($phone, '+') === 0) {
			$has_prefix = true;
			$phone = substr($phone, 1);
		} elseif (strpos($phone, '00') === 0) {
			$has_prefix = true;
			$phone = substr($phone, 2);
		}
		if (!$has_prefix) {
			return '';
		}
		$digits = preg_replace('/[\s\-\.\(\)]/', '', $phone);
		if (!preg_match('/^[1-9]\d{7,14}$/', $digits)) {
			return '';
		}
		return $digits;
	}

	/**
	 * Normalize the admin-configured business number. The admin
	 * asserts this number includes the country code, so plain digits
	 * are accepted as well as +/00 prefixes.
	 *
	 * @param string $phone Raw setting value.
	 * @return string Digits only, or '' when not valid.
	 */
	public static function normalize_business_phone($phone)
	{
		if (!is_string($phone)) {
			return '';
		}
		$phone = trim($phone);
		if (strpos($phone, '+') === 0) {
			$phone = substr($phone, 1);
		} elseif (strpos($phone, '00') === 0) {
			$phone = substr($phone, 2);
		}
		$digits = preg_replace('/[\s\-\.\(\)]/', '', $phone);
		if (!preg_match('/^[1-9]\d{7,14}$/', $digits)) {
			return '';
		}
		return $digits;
	}

	// -----------------------------------------------------------------
	// Video-call links
	// -----------------------------------------------------------------

	public static function video_provider()
	{
		$provider = get_option(self::OPTION_VIDEO_PROVIDER, 'jitsi');
		return in_array($provider, ['none', 'jitsi', 'zoom', 'meet', 'custom'], true) ? $provider : 'jitsi';
	}

	/**
	 * The appointment's video-call URL, generating it first when the
	 * appointment is confirmed and no link exists yet. Returns ''
	 * for pending/cancelled appointments or when video is disabled,
	 * so a link is never exposed before confirmation.
	 */
	public static function get_video_url($appointment_id)
	{
		if (self::video_provider() === 'none') {
			return '';
		}
		if (get_post_meta($appointment_id, 'pn_tasks_manager_appointment_status', true) !== 'confirmed') {
			return '';
		}
		$url = get_post_meta($appointment_id, self::META_VIDEO_URL, true);
		if (is_string($url) && $url !== '') {
			return $url;
		}
		return self::ensure_video_link($appointment_id);
	}

	/**
	 * Generate and store the video-call link for a confirmed
	 * appointment. Idempotent: an existing link is kept as-is (also
	 * across reschedules and provider changes), so links already
	 * emailed to the client keep working.
	 *
	 * @return string Video URL or '' when none can be generated.
	 */
	public static function ensure_video_link($appointment_id)
	{
		$appointment = get_post($appointment_id);
		if (!$appointment || $appointment->post_type !== 'pn_tasks_appointment') {
			return '';
		}
		if (get_post_meta($appointment_id, 'pn_tasks_manager_appointment_status', true) !== 'confirmed') {
			return '';
		}
		$existing = get_post_meta($appointment_id, self::META_VIDEO_URL, true);
		if (is_string($existing) && $existing !== '') {
			return $existing;
		}

		$provider = self::video_provider();
		$url = '';
		if ($provider === 'jitsi') {
			$domain = self::jitsi_domain();
			for ($attempt = 0; $attempt < 3 && $url === ''; $attempt++) {
				// Unique room per appointment with an unguessable
				// random token; knowing the appointment ID or date
				// is not enough to guess the room.
				$room = 'pn-' . strtolower(wp_generate_password(32, false, false));
				$candidate = 'https://' . $domain . '/' . $room;
				$clash = get_posts([
					'post_type' => 'pn_tasks_appointment',
					'post_status' => 'any',
					'posts_per_page' => 1,
					'fields' => 'ids',
					'meta_key' => self::META_VIDEO_URL,
					'meta_value' => $candidate,
				]);
				if (empty($clash)) {
					$url = $candidate;
				}
			}
		} elseif (in_array($provider, ['zoom', 'meet', 'custom'], true)) {
			// Manual link (e.g. a personal Zoom room or a fixed Meet
			// link) copied onto the appointment at confirmation time.
			// Unique per-appointment Zoom/Meet meetings would require
			// OAuth credentials for the site owner's account, which
			// this plugin does not collect; the shared link is the
			// documented trade-off.
			$manual = get_option(self::OPTION_VIDEO_MANUAL_URL, '');
			if (is_string($manual) && self::manual_video_url_is_valid($provider, $manual)) {
				$url = $manual;
			}
		}

		if ($url === '') {
			return '';
		}
		update_post_meta($appointment_id, self::META_VIDEO_URL, esc_url_raw($url));
		update_post_meta($appointment_id, self::META_VIDEO_PROVIDER, $provider);
		return $url;
	}

	private static function jitsi_domain()
	{
		$domain = get_option(self::OPTION_VIDEO_JITSI_DOMAIN, 'meet.jit.si');
		$domain = is_string($domain) ? strtolower(trim($domain)) : '';
		if (!preg_match('/^[a-z0-9]([a-z0-9\-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9\-]*[a-z0-9])?)+$/', $domain)) {
			return 'meet.jit.si';
		}
		return $domain;
	}

	private static function manual_video_url_is_valid($provider, $url)
	{
		if (wp_parse_url($url, PHP_URL_SCHEME) !== 'https') {
			return false;
		}
		$host = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
		if ($host === '') {
			return false;
		}
		if ($provider === 'zoom') {
			return $host === 'zoom.us' || substr($host, -8) === '.zoom.us';
		}
		if ($provider === 'meet') {
			return $host === 'meet.google.com';
		}
		return true;
	}

	// -----------------------------------------------------------------
	// WhatsApp reminders (Cloud API)
	// -----------------------------------------------------------------

	public static function whatsapp_enabled()
	{
		return get_option(self::OPTION_WHATSAPP_ENABLED, 'off') === 'on';
	}

	/**
	 * Automatic WhatsApp sending needs the Cloud API credentials and
	 * an approved template. Without them only the wa.me fallback
	 * link is available; nothing is sent on its own.
	 */
	public static function whatsapp_configured()
	{
		if (!self::whatsapp_enabled()) {
			return false;
		}
		$phone_number_id = get_option(self::OPTION_WHATSAPP_PHONE_NUMBER_ID, '');
		$token = get_option(self::OPTION_WHATSAPP_ACCESS_TOKEN, '');
		$template = get_option(self::OPTION_WHATSAPP_TEMPLATE_NAME, '');
		return is_string($phone_number_id) && preg_match('/^\d{5,20}$/', $phone_number_id)
			&& is_string($token) && $token !== '' && $token !== self::SECRET_MASK
			&& is_string($template) && $template !== '';
	}

	private static function whatsapp_reminder_hours()
	{
		return self::capped_int(get_option(self::OPTION_WHATSAPP_REMINDER_HOURS, 24), 1, 168);
	}

	/**
	 * Why a WhatsApp reminder cannot be sent for this appointment,
	 * or '' when it can. Codes only, never personal data.
	 */
	private static function whatsapp_block_reason($appointment_id)
	{
		if (!self::whatsapp_configured()) {
			return 'not_configured';
		}
		if (get_post_meta($appointment_id, 'pn_tasks_manager_appointment_status', true) !== 'confirmed') {
			return 'not_confirmed';
		}
		if (get_post_meta($appointment_id, self::META_WHATSAPP_OPT_IN, true) !== 'yes') {
			return 'no_opt_in';
		}
		$phone = get_post_meta($appointment_id, 'pn_tasks_manager_appointment_user_phone', true);
		if (self::normalize_client_phone(is_string($phone) ? $phone : '') === '') {
			return 'invalid_phone';
		}
		$datetime = self::appointment_datetime($appointment_id);
		if ($datetime === null || $datetime->getTimestamp() <= time()) {
			return 'appointment_past';
		}
		return '';
	}

	/**
	 * Schedule the WhatsApp reminder X hours before the appointment
	 * (same approach as the email reminder cron). If that moment is
	 * already past but the appointment is still comfortably ahead
	 * (booked inside the reminder window), send in 5 minutes
	 * instead of not at all.
	 */
	public static function schedule_whatsapp_reminder($appointment_id)
	{
		self::unschedule_whatsapp_reminder($appointment_id);

		if (self::whatsapp_block_reason($appointment_id) !== '') {
			return false;
		}
		$datetime = self::appointment_datetime($appointment_id);
		$appointment_ts = $datetime->getTimestamp();

		// Already reminded for this exact date/time (e.g. settings
		// were saved again): do not send twice. A reschedule changes
		// the date/time and allows a fresh reminder.
		if (get_post_meta($appointment_id, self::META_WHATSAPP_SENT_FOR, true) === $datetime->format('Y-m-d H:i')) {
			return false;
		}

		$reminder_ts = $appointment_ts - self::whatsapp_reminder_hours() * HOUR_IN_SECONDS;
		if ($reminder_ts <= time()) {
			if ($appointment_ts <= time() + 30 * MINUTE_IN_SECONDS) {
				return false;
			}
			$reminder_ts = time() + 5 * MINUTE_IN_SECONDS;
		}

		$scheduled = wp_schedule_single_event($reminder_ts, self::CRON_HOOK, [$appointment_id]);
		if ($scheduled === false) {
			return false;
		}
		update_post_meta($appointment_id, self::META_WHATSAPP_SCHEDULED, $reminder_ts);
		update_post_meta($appointment_id, self::META_WHATSAPP_ATTEMPTS, 0);
		return true;
	}

	public static function unschedule_whatsapp_reminder($appointment_id)
	{
		$timestamp = wp_next_scheduled(self::CRON_HOOK, [$appointment_id]);
		while ($timestamp) {
			wp_unschedule_event($timestamp, self::CRON_HOOK, [$appointment_id]);
			$timestamp = wp_next_scheduled(self::CRON_HOOK, [$appointment_id]);
		}
		delete_post_meta($appointment_id, self::META_WHATSAPP_SCHEDULED);
		return true;
	}

	/**
	 * Cron callback: send the reminder if it is still valid.
	 */
	public static function execute_whatsapp_reminder($appointment_id)
	{
		delete_post_meta($appointment_id, self::META_WHATSAPP_SCHEDULED);
		return self::send_whatsapp_reminder($appointment_id, false);
	}

	/**
	 * Send the WhatsApp template reminder now.
	 *
	 * The approved template must have exactly four body variables:
	 * {{1}} client name, {{2}} appointment date, {{3}} appointment
	 * time, {{4}} video-call link (or the management link when
	 * video is disabled). See the readme for an example template.
	 *
	 * @param int  $appointment_id Appointment ID.
	 * @param bool $force          Manual resend from wp-admin:
	 *                             bypasses the already-sent check,
	 *                             never the opt-in/phone/config
	 *                             checks.
	 * @return bool True when Meta accepted the message.
	 */
	public static function send_whatsapp_reminder($appointment_id, $force = false)
	{
		$reason = self::whatsapp_block_reason($appointment_id);
		if ($reason !== '') {
			self::record_whatsapp_result($appointment_id, 'skipped_' . $reason, '');
			return false;
		}

		$datetime = self::appointment_datetime($appointment_id);
		if (!$force
			&& get_post_meta($appointment_id, self::META_WHATSAPP_SENT_FOR, true) === $datetime->format('Y-m-d H:i')) {
			self::record_whatsapp_result($appointment_id, 'skipped_already_sent', '');
			return false;
		}

		$phone = self::normalize_client_phone(
			(string) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_user_phone', true)
		);
		$name = (string) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_user_name', true);
		$link = self::get_video_url($appointment_id);
		if ($link === '' && class_exists('PN_TASKS_MANAGER_Appointment_Manager')) {
			$link = PN_TASKS_MANAGER_Appointment_Manager::pn_tasks_manager_get_management_url($appointment_id, 'manage');
		}
		if ($link === '') {
			$link = home_url('/');
		}

		$parameters = [
			self::template_parameter($name !== '' ? $name : __('there', 'pn-tasks-manager')),
			self::template_parameter(self::format_timestamp(get_option('date_format'), $datetime->getTimestamp())),
			self::template_parameter(self::format_timestamp(get_option('time_format'), $datetime->getTimestamp())),
			self::template_parameter($link),
		];
		$components = [[
			'type' => 'body',
			'parameters' => array_map(function ($text) {
				return ['type' => 'text', 'text' => $text];
			}, $parameters),
		]];

		/**
		 * Filter the WhatsApp template components before sending.
		 * Site owners whose approved template differs (extra header
		 * or button components, different variables) can adapt the
		 * payload here.
		 */
		$components = apply_filters('pn_tasks_manager_whatsapp_template_components', $components, $appointment_id);

		$api_version = get_option(self::OPTION_WHATSAPP_API_VERSION, 'v21.0');
		if (!is_string($api_version) || !preg_match('/^v\d{1,2}\.\d{1,2}$/', $api_version)) {
			$api_version = 'v21.0';
		}
		$url = 'https://graph.facebook.com/' . $api_version . '/'
			. get_option(self::OPTION_WHATSAPP_PHONE_NUMBER_ID, '') . '/messages';

		$language = get_option(self::OPTION_WHATSAPP_TEMPLATE_LANGUAGE, 'en_US');
		if (!is_string($language) || !preg_match('/^[a-z]{2,3}(_[A-Z]{2})?$/', $language)) {
			$language = 'en_US';
		}

		$response = wp_remote_post($url, [
			'timeout' => 15,
			'headers' => [
				'Authorization' => 'Bearer ' . get_option(self::OPTION_WHATSAPP_ACCESS_TOKEN, ''),
				'Content-Type' => 'application/json',
			],
			'body' => wp_json_encode([
				'messaging_product' => 'whatsapp',
				'recipient_type' => 'individual',
				'to' => $phone,
				'type' => 'template',
				'template' => [
					'name' => get_option(self::OPTION_WHATSAPP_TEMPLATE_NAME, ''),
					'language' => ['code' => $language],
					'components' => $components,
				],
			]),
		]);

		if (is_wp_error($response)) {
			self::record_whatsapp_result($appointment_id, 'failed', 'transport_error');
			self::maybe_retry_whatsapp_reminder($appointment_id, $datetime);
			return false;
		}

		$status_code = (int) wp_remote_retrieve_response_code($response);
		$body = json_decode(wp_remote_retrieve_body($response), true);

		if ($status_code >= 200 && $status_code < 300
			&& isset($body['messages'][0]['id']) && is_string($body['messages'][0]['id'])) {
			update_post_meta($appointment_id, self::META_WHATSAPP_MESSAGE_ID, sanitize_text_field($body['messages'][0]['id']));
			update_post_meta($appointment_id, self::META_WHATSAPP_SENT_AT, time());
			update_post_meta($appointment_id, self::META_WHATSAPP_SENT_FOR, $datetime->format('Y-m-d H:i'));
			self::record_whatsapp_result($appointment_id, 'sent', '');
			return true;
		}

		// Record only Meta's numeric error code / HTTP status: the
		// error message can echo the recipient number.
		$error_code = isset($body['error']['code']) && is_numeric($body['error']['code'])
			? (string) (int) $body['error']['code']
			: 'http_' . $status_code;
		self::record_whatsapp_result($appointment_id, 'failed', $error_code);
		if ($status_code >= 500) {
			self::maybe_retry_whatsapp_reminder($appointment_id, $datetime);
		}
		return false;
	}

	/**
	 * Template parameters cannot contain newlines, tabs or long runs
	 * of spaces; collapse whitespace and cap the length.
	 */
	private static function template_parameter($text)
	{
		$text = preg_replace('/\s+/', ' ', (string) $text);
		$text = trim($text);
		if (function_exists('mb_substr')) {
			$text = mb_substr($text, 0, 200);
		} else {
			$text = substr($text, 0, 200);
		}
		return $text === '' ? '-' : $text;
	}

	private static function maybe_retry_whatsapp_reminder($appointment_id, $datetime)
	{
		$attempts = (int) get_post_meta($appointment_id, self::META_WHATSAPP_ATTEMPTS, true);
		if ($attempts >= 1 || $datetime->getTimestamp() <= time() + HOUR_IN_SECONDS) {
			return;
		}
		update_post_meta($appointment_id, self::META_WHATSAPP_ATTEMPTS, $attempts + 1);
		$retry_ts = time() + 15 * MINUTE_IN_SECONDS;
		if (wp_schedule_single_event($retry_ts, self::CRON_HOOK, [$appointment_id]) !== false) {
			update_post_meta($appointment_id, self::META_WHATSAPP_SCHEDULED, $retry_ts);
		}
	}

	/**
	 * Record the outcome in post meta and, on failure, in the PHP
	 * error log. Appointment ID, status and error code only: no
	 * phone number, name, token or message content.
	 */
	private static function record_whatsapp_result($appointment_id, $status, $error_code)
	{
		update_post_meta($appointment_id, self::META_WHATSAPP_STATUS, $status);
		if ($error_code !== '') {
			update_post_meta($appointment_id, self::META_WHATSAPP_ERROR_CODE, $error_code);
		} else {
			delete_post_meta($appointment_id, self::META_WHATSAPP_ERROR_CODE);
		}
		if ($status === 'failed') {
			error_log(sprintf(
				'[PN Tasks Manager] WhatsApp reminder failed for appointment %d (error: %s).',
				(int) $appointment_id,
				$error_code
			));
		}
	}

	// -----------------------------------------------------------------
	// Appointment lifecycle
	// -----------------------------------------------------------------

	public static function on_appointment_confirmed($appointment_id)
	{
		self::ensure_video_link($appointment_id);
		self::schedule_whatsapp_reminder($appointment_id);
	}

	public static function on_appointment_updated($appointment_id)
	{
		$status = get_post_meta($appointment_id, 'pn_tasks_manager_appointment_status', true);
		if ($status === 'confirmed') {
			self::ensure_video_link($appointment_id);
			// Reschedule for the (possibly new) date/time; the
			// already-sent check is keyed by date/time, so an
			// unchanged appointment is not reminded twice.
			self::schedule_whatsapp_reminder($appointment_id);
		} else {
			self::unschedule_whatsapp_reminder($appointment_id);
		}
	}

	/**
	 * Sync after a wp-admin meta box save (status changes there do
	 * not fire the appointment actions). The stored status is the
	 * source of truth; no request data is trusted here.
	 */
	public static function on_appointment_saved($appointment_id)
	{
		if (wp_is_post_revision($appointment_id) || wp_is_post_autosave($appointment_id)) {
			return;
		}
		$status = get_post_meta($appointment_id, 'pn_tasks_manager_appointment_status', true);
		if ($status === 'confirmed') {
			self::on_appointment_confirmed($appointment_id);
		} elseif ($status === 'cancelled' || $status === 'pending') {
			self::unschedule_whatsapp_reminder($appointment_id);
		}
	}

	/**
	 * When WhatsApp settings change, (re)schedule reminders for
	 * upcoming confirmed appointments, or cancel them all when the
	 * feature was switched off / de-configured.
	 */
	public static function maybe_reschedule_whatsapp_reminders($option)
	{
		$watched = [
			self::OPTION_WHATSAPP_ENABLED,
			self::OPTION_WHATSAPP_PHONE_NUMBER_ID,
			self::OPTION_WHATSAPP_ACCESS_TOKEN,
			self::OPTION_WHATSAPP_TEMPLATE_NAME,
			self::OPTION_WHATSAPP_REMINDER_HOURS,
		];
		if (self::$rescheduling || !in_array($option, $watched, true)) {
			return;
		}
		self::$rescheduling = true;

		$today = current_time('Y-m-d');
		$until = gmdate('Y-m-d', strtotime($today . ' +60 days'));
		$appointment_ids = get_posts([
			'post_type' => 'pn_tasks_appointment',
			'post_status' => 'publish',
			'posts_per_page' => 200,
			'fields' => 'ids',
			'meta_query' => [
				'relation' => 'AND',
				[
					'key' => 'pn_tasks_manager_appointment_date',
					'value' => [$today, $until],
					'compare' => 'BETWEEN',
					'type' => 'DATE',
				],
				[
					'key' => 'pn_tasks_manager_appointment_status',
					'value' => 'confirmed',
					'compare' => '=',
				],
			],
		]);
		foreach ($appointment_ids as $appointment_id) {
			if (self::whatsapp_configured()) {
				self::schedule_whatsapp_reminder($appointment_id);
			} else {
				self::unschedule_whatsapp_reminder($appointment_id);
			}
		}

		self::$rescheduling = false;
	}

	/**
	 * Remove WhatsApp cron jobs for deleted appointments (hooked
	 * into the existing daily cleanup).
	 */
	public static function cleanup_orphaned_whatsapp_crons()
	{
		$crons = _get_cron_array();
		if (!is_array($crons)) {
			return 0;
		}
		$cleaned = 0;
		foreach ($crons as $timestamp => $cron) {
			if (!isset($cron[self::CRON_HOOK])) {
				continue;
			}
			foreach ($cron[self::CRON_HOOK] as $job) {
				if (!isset($job['args'][0])) {
					continue;
				}
				$post = get_post($job['args'][0]);
				if (!$post || $post->post_type !== 'pn_tasks_appointment') {
					wp_unschedule_event($timestamp, self::CRON_HOOK, [$job['args'][0]]);
					$cleaned++;
				}
			}
		}
		return $cleaned;
	}

	// -----------------------------------------------------------------
	// wa.me fallback links
	// -----------------------------------------------------------------

	/**
	 * Pre-filled wa.me link for the client to message the business
	 * about this appointment. This is the no-API fallback: it needs
	 * the business WhatsApp number in settings and a tap from the
	 * client; without Cloud API credentials nothing can be sent
	 * automatically. Returns '' when no business number is set.
	 */
	public static function get_whatsapp_fallback_url($appointment_id)
	{
		$business = self::normalize_business_phone(
			(string) get_option(self::OPTION_WHATSAPP_BUSINESS_NUMBER, '')
		);
		if ($business === '') {
			return '';
		}
		if (get_post_meta($appointment_id, 'pn_tasks_manager_appointment_status', true) === 'cancelled') {
			return '';
		}
		$datetime = self::appointment_datetime($appointment_id);
		$name = (string) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_user_name', true);
		if ($datetime !== null) {
			$text = sprintf(
				/* translators: 1: Client name, 2: Date, 3: Time */
				__('Hello, this is %1$s. I have an appointment on %2$s at %3$s.', 'pn-tasks-manager'),
				$name,
				self::format_timestamp(get_option('date_format'), $datetime->getTimestamp()),
				self::format_timestamp(get_option('time_format'), $datetime->getTimestamp())
			);
		} else {
			$text = sprintf(
				/* translators: %s: Client name */
				__('Hello, this is %s. I have an appointment with you.', 'pn-tasks-manager'),
				$name
			);
		}
		return 'https://wa.me/' . $business . '?text=' . rawurlencode($text);
	}

	/**
	 * Pre-filled wa.me link for the admin to message the client
	 * manually (wp-admin meta box only; the number comes from the
	 * appointment and must be in international format).
	 */
	public static function get_whatsapp_client_url($appointment_id)
	{
		$phone = self::normalize_client_phone(
			(string) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_user_phone', true)
		);
		if ($phone === '') {
			return '';
		}
		$datetime = self::appointment_datetime($appointment_id);
		$name = (string) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_user_name', true);
		if ($datetime !== null) {
			$text = sprintf(
				/* translators: 1: Client name, 2: Site name, 3: Date, 4: Time */
				__('Hello %1$s, this is %2$s. This is a reminder about your appointment on %3$s at %4$s.', 'pn-tasks-manager'),
				$name,
				get_bloginfo('name'),
				self::format_timestamp(get_option('date_format'), $datetime->getTimestamp()),
				self::format_timestamp(get_option('time_format'), $datetime->getTimestamp())
			);
		} else {
			$text = sprintf(
				/* translators: 1: Client name, 2: Site name */
				__('Hello %1$s, this is %2$s.', 'pn-tasks-manager'),
				$name,
				get_bloginfo('name')
			);
		}
		$video_url = self::get_video_url($appointment_id);
		if ($video_url !== '') {
			$text .= ' ' . sprintf(
				/* translators: %s: Video-call link */
				__('Join the video call here: %s', 'pn-tasks-manager'),
				$video_url
			);
		}
		return 'https://wa.me/' . $phone . '?text=' . rawurlencode($text);
	}

	// -----------------------------------------------------------------
	// Email building blocks (values are escaped here)
	// -----------------------------------------------------------------

	public static function email_video_html($appointment_id)
	{
		$url = self::get_video_url($appointment_id);
		if ($url === '') {
			return '';
		}
		return '<div class="appointment-details" style="background: #f5f5f5; padding: 20px; border-radius: 8px; margin: 20px 0;">'
			. '<p style="margin: 10px 0;"><strong>' . esc_html__('Video call:', 'pn-tasks-manager') . '</strong> '
			. '<a href="' . esc_url($url) . '">' . esc_html__('Join video call', 'pn-tasks-manager') . '</a><br>'
			. '<small>' . esc_html($url) . '</small></p></div>';
	}

	public static function email_whatsapp_html($appointment_id)
	{
		$url = self::get_whatsapp_fallback_url($appointment_id);
		if ($url === '') {
			return '';
		}
		return '<p style="margin: 20px 0;"><a href="' . esc_url($url) . '" class="button" '
			. 'style="display: inline-block; padding: 12px 24px; background-color: #25d366; color: #ffffff; '
			. 'text-decoration: none; border-radius: 6px; font-weight: 600;">'
			. esc_html__('Message us on WhatsApp', 'pn-tasks-manager') . '</a></p>';
	}

	public static function email_ics_html($appointment_id)
	{
		$url = self::get_appointment_ics_url($appointment_id);
		if ($url === '') {
			return '';
		}
		return '<p style="margin: 20px 0;"><a href="' . esc_url($url) . '">'
			. esc_html__('Add to calendar (.ics)', 'pn-tasks-manager') . '</a></p>';
	}

	// -----------------------------------------------------------------
	// Single-appointment ICS
	// -----------------------------------------------------------------

	/**
	 * Token-protected ICS download URL for this appointment (same
	 * management token as the email links).
	 */
	public static function get_appointment_ics_url($appointment_id)
	{
		if (!class_exists('PN_TASKS_MANAGER_Appointment_Manager')) {
			return '';
		}
		if (get_post_meta($appointment_id, 'pn_tasks_manager_appointment_status', true) !== 'confirmed') {
			return '';
		}
		$token = PN_TASKS_MANAGER_Appointment_Manager::pn_tasks_manager_generate_appointment_token($appointment_id);
		if ($token === '') {
			return '';
		}
		return add_query_arg([
			'action' => 'pn_tasks_manager_appointment_ics',
			'appointment_id' => (int) $appointment_id,
			'token' => $token,
		], admin_url('admin-ajax.php'));
	}

	/**
	 * Download handler. Authorized with the existing management
	 * token, by the logged-in owner, or by an admin; anonymous
	 * requests without a valid token get nothing.
	 */
	public static function download_appointment_ics()
	{
		$appointment_id = isset($_GET['appointment_id']) ? absint(wp_unslash($_GET['appointment_id'])) : 0;
		$token = isset($_GET['token']) ? sanitize_text_field(wp_unslash($_GET['token'])) : '';

		$appointment = $appointment_id ? get_post($appointment_id) : null;
		if (!$appointment || $appointment->post_type !== 'pn_tasks_appointment') {
			wp_die(esc_html__('Appointment not found.', 'pn-tasks-manager'), '', ['response' => 404]);
		}

		$authorized = $token !== ''
			&& class_exists('PN_TASKS_MANAGER_Appointment_Manager')
			&& PN_TASKS_MANAGER_Appointment_Manager::pn_tasks_manager_verify_appointment_token($appointment_id, $token);
		if (!$authorized) {
			$owner_id = (int) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_user_id', true);
			$authorized = current_user_can('manage_options')
				|| ($owner_id > 0 && get_current_user_id() === $owner_id);
		}
		if (!$authorized) {
			wp_die(esc_html__('You do not have permission to download this appointment.', 'pn-tasks-manager'), '', ['response' => 403]);
		}

		$ics = self::generate_appointment_ics($appointment_id);
		if ($ics === '') {
			wp_die(esc_html__('This appointment cannot be exported.', 'pn-tasks-manager'), '', ['response' => 404]);
		}

		header('Content-Type: text/calendar; charset=utf-8');
		header('Content-Disposition: attachment; filename="appointment-' . (int) $appointment_id . '.ics"');
		header('Content-Length: ' . strlen($ics));
		header('Cache-Control: no-cache, must-revalidate');
		// ICS is plain text built with escaped values; output as-is.
		echo $ics; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	/**
	 * ICS content for one appointment, with the video-call link as
	 * LOCATION and URL.
	 */
	public static function generate_appointment_ics($appointment_id)
	{
		if (get_post_meta($appointment_id, 'pn_tasks_manager_appointment_status', true) !== 'confirmed') {
			return '';
		}
		$start = self::appointment_datetime($appointment_id);
		if ($start === null) {
			return '';
		}
		$end_time = (string) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_end_time', true);
		$date = (string) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_date', true);
		$end = self::datetime_from_parts($date, $end_time);
		if ($end === null || $end <= $start) {
			// Missing end time, or an appointment ending after
			// midnight (end time wraps to the next day).
			$duration = (int) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_duration', true);
			if ($duration > 0) {
				$end = $start->modify('+' . $duration . ' minutes');
			} elseif ($end !== null && $end < $start) {
				$end = $end->modify('+1 day');
			} else {
				$end = $start->modify('+60 minutes');
			}
		}

		$site_name = get_bloginfo('name');
		$video_url = self::get_video_url($appointment_id);
		$manage_url = class_exists('PN_TASKS_MANAGER_Appointment_Manager')
			? PN_TASKS_MANAGER_Appointment_Manager::pn_tasks_manager_get_management_url($appointment_id, 'manage')
			: '';

		$summary = sprintf(
			/* translators: %s: Site name */
			__('Appointment at %s', 'pn-tasks-manager'),
			$site_name
		);
		$description_lines = [];
		if ($video_url !== '') {
			$description_lines[] = sprintf(
				/* translators: %s: Video-call link */
				__('Join the video call: %s', 'pn-tasks-manager'),
				$video_url
			);
		}
		if ($manage_url !== '') {
			$description_lines[] = sprintf(
				/* translators: %s: Management link */
				__('Manage your appointment: %s', 'pn-tasks-manager'),
				$manage_url
			);
		}

		$host = wp_parse_url(home_url(), PHP_URL_HOST);
		$lines = [
			'BEGIN:VCALENDAR',
			'VERSION:2.0',
			'PRODID:-//' . self::ics_escape($site_name) . '//pn-tasks-manager//EN',
			'CALSCALE:GREGORIAN',
			'METHOD:PUBLISH',
			'BEGIN:VEVENT',
			'UID:appointment-' . (int) $appointment_id . '@' . $host,
			'DTSTAMP:' . gmdate('Ymd\THis\Z'),
			'DTSTART:' . gmdate('Ymd\THis\Z', $start->getTimestamp()),
			'DTEND:' . gmdate('Ymd\THis\Z', $end->getTimestamp()),
			'SUMMARY:' . self::ics_escape($summary),
		];
		if (!empty($description_lines)) {
			$lines[] = 'DESCRIPTION:' . self::ics_escape(implode("\n", $description_lines));
		}
		if ($video_url !== '') {
			$lines[] = 'LOCATION:' . self::ics_escape($video_url);
			$lines[] = 'URL:' . self::ics_escape($video_url);
		} elseif ($manage_url !== '') {
			$lines[] = 'URL:' . self::ics_escape($manage_url);
		}
		$lines[] = 'STATUS:CONFIRMED';
		$lines[] = 'END:VEVENT';
		$lines[] = 'END:VCALENDAR';

		$folded = array_map([__CLASS__, 'ics_fold_line'], $lines);
		return implode("\r\n", $folded) . "\r\n";
	}

	public static function ics_escape($text)
	{
		$text = str_replace('\\', '\\\\', (string) $text);
		$text = str_replace(["\r\n", "\r"], "\n", $text);
		$text = str_replace("\n", '\\n', $text);
		$text = str_replace(',', '\\,', $text);
		$text = str_replace(';', '\\;', $text);
		return $text;
	}

	/**
	 * Fold long ICS lines at 75 octets (RFC 5545), without splitting
	 * a UTF-8 sequence.
	 */
	public static function ics_fold_line($line)
	{
		if (strlen($line) <= 75) {
			return $line;
		}
		$folded = '';
		$first = true;
		while (strlen($line) > 0) {
			$limit = $first ? 75 : 74;
			if (strlen($line) <= $limit) {
				$chunk = $line;
				$line = '';
			} else {
				$cut = $limit;
				while ($cut > 0 && (ord($line[$cut]) & 0xC0) === 0x80) {
					$cut--;
				}
				$chunk = substr($line, 0, $cut);
				$line = substr($line, $cut);
			}
			$folded .= ($first ? '' : "\r\n ") . $chunk;
			$first = false;
		}
		return $folded;
	}

	// -----------------------------------------------------------------
	// wp-admin meta box + manual send
	// -----------------------------------------------------------------

	public static function register_meta_box()
	{
		add_meta_box(
			'pn-tasks-manager-appointment-features',
			__('Video call & WhatsApp', 'pn-tasks-manager'),
			[__CLASS__, 'render_meta_box'],
			'pn_tasks_appointment',
			'side',
			'default'
		);
	}

	public static function render_meta_box($post)
	{
		if (!current_user_can('edit_post', $post->ID)) {
			return;
		}
		$appointment_id = $post->ID;
		$status = get_post_meta($appointment_id, 'pn_tasks_manager_appointment_status', true);
		$video_url = self::get_video_url($appointment_id);

		echo '<p><strong>' . esc_html__('Video call', 'pn-tasks-manager') . '</strong><br>';
		if ($video_url !== '') {
			echo '<a href="' . esc_url($video_url) . '" target="_blank" rel="noopener noreferrer">'
				. esc_html__('Join video call', 'pn-tasks-manager') . '</a><br>'
				. '<small>' . esc_html($video_url) . '</small>';
		} elseif (self::video_provider() === 'none') {
			esc_html_e('Video calls are disabled in settings.', 'pn-tasks-manager');
		} elseif ($status !== 'confirmed') {
			esc_html_e('The link is generated when the appointment is confirmed.', 'pn-tasks-manager');
		} else {
			esc_html_e('No link yet. For Zoom/Meet/custom, check the manual link in settings.', 'pn-tasks-manager');
		}
		echo '</p>';

		echo '<p><strong>' . esc_html__('WhatsApp reminder', 'pn-tasks-manager') . '</strong><br>';
		if (!self::whatsapp_configured()) {
			esc_html_e('Automatic sending is off: enable WhatsApp and save the Cloud API credentials and an approved template in settings. Without them, use the manual link below.', 'pn-tasks-manager');
		} else {
			$scheduled = (int) get_post_meta($appointment_id, self::META_WHATSAPP_SCHEDULED, true);
			$sent_at = (int) get_post_meta($appointment_id, self::META_WHATSAPP_SENT_AT, true);
			$wa_status = (string) get_post_meta($appointment_id, self::META_WHATSAPP_STATUS, true);
			$error_code = (string) get_post_meta($appointment_id, self::META_WHATSAPP_ERROR_CODE, true);
			if ($scheduled > 0) {
				echo esc_html(sprintf(
					/* translators: %s: Date and time */
					__('Scheduled for %s.', 'pn-tasks-manager'),
					self::format_timestamp(get_option('date_format') . ' ' . get_option('time_format'), $scheduled)
				)) . '<br>';
			}
			if ($sent_at > 0) {
				echo esc_html(sprintf(
					/* translators: %s: Date and time */
					__('Last sent %s.', 'pn-tasks-manager'),
					self::format_timestamp(get_option('date_format') . ' ' . get_option('time_format'), $sent_at)
				)) . '<br>';
			}
			if ($wa_status !== '') {
				echo esc_html(sprintf(
					/* translators: %s: Status code */
					__('Status: %s', 'pn-tasks-manager'),
					$wa_status
				));
				if ($error_code !== '') {
					echo ' ' . esc_html(sprintf(
						/* translators: %s: Error code */
						__('(error: %s)', 'pn-tasks-manager'),
						$error_code
					));
				}
				echo '<br>';
			}
			$reason = self::whatsapp_block_reason($appointment_id);
			if ($reason === '') {
				echo '<button type="button" class="button" id="pn-tasks-manager-whatsapp-send-now" data-appointment-id="'
					. (int) $appointment_id . '">'
					. esc_html__('Send WhatsApp reminder now', 'pn-tasks-manager') . '</button>'
					. '<span id="pn-tasks-manager-whatsapp-send-result" style="display:block;margin-top:6px;"></span>';
			} elseif ($reason === 'no_opt_in') {
				esc_html_e('The client did not opt in to WhatsApp reminders.', 'pn-tasks-manager');
			} elseif ($reason === 'invalid_phone') {
				esc_html_e('The client phone is not in international format (+country code), so nothing will be sent.', 'pn-tasks-manager');
			} elseif ($reason === 'not_confirmed') {
				esc_html_e('Only confirmed appointments get reminders.', 'pn-tasks-manager');
			}
		}
		echo '</p>';

		$client_url = self::get_whatsapp_client_url($appointment_id);
		if ($client_url !== '') {
			echo '<p><a href="' . esc_url($client_url) . '" target="_blank" rel="noopener noreferrer">'
				. esc_html__('Message the client on WhatsApp (manual)', 'pn-tasks-manager') . '</a></p>';
		}
	}

	public static function enqueue_admin_assets($hook)
	{
		if ($hook !== 'post.php' && $hook !== 'post-new.php') {
			return;
		}
		$post_id = isset($_GET['post']) ? absint(wp_unslash($_GET['post'])) : 0;
		$post_type = isset($_GET['post_type']) ? sanitize_key(wp_unslash($_GET['post_type'])) : '';
		if ($post_id > 0) {
			$post_type = get_post_type($post_id);
		}
		if ($post_type !== 'pn_tasks_appointment') {
			return;
		}
		wp_register_script('pn-tasks-manager-features-admin', false, ['jquery'], PN_TASKS_MANAGER_VERSION, true);
		wp_enqueue_script('pn-tasks-manager-features-admin');
		wp_localize_script('pn-tasks-manager-features-admin', 'pnTasksManagerFeatures', [
			'ajaxUrl' => admin_url('admin-ajax.php'),
			'nonce' => wp_create_nonce('pn-tasks-manager-whatsapp-send-now'),
			'i18n' => [
				'sending' => __('Sending...', 'pn-tasks-manager'),
				'sent' => __('WhatsApp reminder sent.', 'pn-tasks-manager'),
				'failed' => __('Could not send. Check the status and error code, then reload.', 'pn-tasks-manager'),
			],
		]);
		wp_add_inline_script('pn-tasks-manager-features-admin', <<<'JS'
(function ($) {
	'use strict';
	$(document).on('click', '#pn-tasks-manager-whatsapp-send-now', function () {
		var $button = $(this);
		var $result = $('#pn-tasks-manager-whatsapp-send-result');
		$button.prop('disabled', true);
		$result.text(pnTasksManagerFeatures.i18n.sending);
		$.post(pnTasksManagerFeatures.ajaxUrl, {
			action: 'pn_tasks_manager_whatsapp_send_now',
			nonce: pnTasksManagerFeatures.nonce,
			appointment_id: $button.data('appointment-id')
		}).done(function (response) {
			$result.text(response && response.success
				? pnTasksManagerFeatures.i18n.sent
				: pnTasksManagerFeatures.i18n.failed);
		}).fail(function () {
			$result.text(pnTasksManagerFeatures.i18n.failed);
		}).always(function () {
			$button.prop('disabled', false);
		});
	});
})(jQuery);
JS
		);
	}

	/**
	 * Manual resend from the appointment meta box. Capability +
	 * nonce checked; the send itself still enforces opt-in,
	 * international phone format and configuration.
	 */
	public static function ajax_whatsapp_send_now()
	{
		if (!isset($_POST['nonce'])
			|| !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'pn-tasks-manager-whatsapp-send-now')) {
			wp_send_json_error(['message' => 'invalid_nonce'], 403);
		}
		$appointment_id = isset($_POST['appointment_id']) ? absint(wp_unslash($_POST['appointment_id'])) : 0;
		$appointment = $appointment_id ? get_post($appointment_id) : null;
		if (!$appointment || $appointment->post_type !== 'pn_tasks_appointment'
			|| !current_user_can('edit_post', $appointment_id)) {
			wp_send_json_error(['message' => 'permission_denied'], 403);
		}
		$sent = self::send_whatsapp_reminder($appointment_id, true);
		if ($sent) {
			wp_send_json_success();
		}
		wp_send_json_error([
			'message' => 'send_failed',
			'status' => (string) get_post_meta($appointment_id, self::META_WHATSAPP_STATUS, true),
			'error_code' => (string) get_post_meta($appointment_id, self::META_WHATSAPP_ERROR_CODE, true),
		]);
	}

	// -----------------------------------------------------------------
	// Option sanitization
	// -----------------------------------------------------------------

	private static function sanitized_options()
	{
		return [
			self::OPTION_BUFFER_BEFORE,
			self::OPTION_BUFFER_AFTER,
			self::OPTION_MIN_NOTICE_HOURS,
			self::OPTION_MAX_ADVANCE_DAYS,
			self::OPTION_WHATSAPP_ENABLED,
			self::OPTION_WHATSAPP_PHONE_NUMBER_ID,
			self::OPTION_WHATSAPP_TEMPLATE_NAME,
			self::OPTION_WHATSAPP_TEMPLATE_LANGUAGE,
			self::OPTION_WHATSAPP_API_VERSION,
			self::OPTION_WHATSAPP_REMINDER_HOURS,
			self::OPTION_WHATSAPP_BUSINESS_NUMBER,
			self::OPTION_VIDEO_PROVIDER,
			self::OPTION_VIDEO_JITSI_DOMAIN,
			self::OPTION_VIDEO_MANUAL_URL,
		];
	}

	/**
	 * Sanitize feature options on every write path. Handles both
	 * pre_update_option_{option} ($value, $old, $option) and
	 * pre_add_option_{option} ($value, $option).
	 */
	public static function filter_option_value($value, $old_value = null, $option = '')
	{
		if ($option === '' && is_string($old_value)) {
			$option = $old_value;
		}
		$value = is_string($value) ? trim($value) : $value;

		switch ($option) {
			case self::OPTION_BUFFER_BEFORE:
			case self::OPTION_BUFFER_AFTER:
				return (string) self::capped_int($value, 0, 240);
			case self::OPTION_MIN_NOTICE_HOURS:
				return (string) self::capped_int($value, 0, 720);
			case self::OPTION_MAX_ADVANCE_DAYS:
				return (string) self::capped_int($value, 0, 730);
			case self::OPTION_WHATSAPP_REMINDER_HOURS:
				return (string) self::capped_int($value, 1, 168);
			case self::OPTION_WHATSAPP_ENABLED:
				return $value === 'on' ? 'on' : 'off';
			case self::OPTION_VIDEO_PROVIDER:
				return in_array($value, ['none', 'jitsi', 'zoom', 'meet', 'custom'], true) ? $value : 'jitsi';
			case self::OPTION_WHATSAPP_PHONE_NUMBER_ID:
				$digits = is_string($value) ? preg_replace('/\D/', '', $value) : '';
				return substr($digits, 0, 20);
			case self::OPTION_WHATSAPP_TEMPLATE_NAME:
				$name = is_string($value) ? strtolower($value) : '';
				$name = preg_replace('/[^a-z0-9_]/', '_', $name);
				return substr(trim($name, '_'), 0, 100);
			case self::OPTION_WHATSAPP_TEMPLATE_LANGUAGE:
				if (is_string($value) && preg_match('/^[a-z]{2,3}(_[A-Z]{2})?$/', $value)) {
					return $value;
				}
				return $value === '' || $value === null ? '' : 'en_US';
			case self::OPTION_WHATSAPP_API_VERSION:
				if (is_string($value) && preg_match('/^v\d{1,2}\.\d{1,2}$/', $value)) {
					return $value;
				}
				return $value === '' || $value === null ? '' : 'v21.0';
			case self::OPTION_WHATSAPP_BUSINESS_NUMBER:
				$digits = self::normalize_business_phone(is_string($value) ? $value : '');
				return $digits === '' ? '' : '+' . $digits;
			case self::OPTION_VIDEO_JITSI_DOMAIN:
				$domain = is_string($value) ? strtolower($value) : '';
				$domain = preg_replace('#^https?://#', '', $domain);
				$domain = explode('/', $domain)[0];
				if (preg_match('/^[a-z0-9]([a-z0-9\-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9\-]*[a-z0-9])?)+$/', $domain)) {
					return $domain;
				}
				return $domain === '' ? '' : 'meet.jit.si';
			case self::OPTION_VIDEO_MANUAL_URL:
				$url = is_string($value) ? esc_url_raw($value) : '';
				return wp_parse_url($url, PHP_URL_SCHEME) === 'https' ? $url : '';
		}
		return $value;
	}

	// -----------------------------------------------------------------
	// WhatsApp access token storage (enc:v1:, as in the AI layer)
	// -----------------------------------------------------------------

	private static function secret_encryption_available()
	{
		return function_exists('sodium_crypto_secretbox')
			&& function_exists('sodium_crypto_secretbox_open')
			&& defined('SODIUM_CRYPTO_SECRETBOX_NONCEBYTES')
			&& defined('SODIUM_CRYPTO_SECRETBOX_KEYBYTES');
	}

	private static function secret_key()
	{
		return hash('sha256', wp_salt('auth') . '|' . wp_salt('secure_auth') . '|pn-tasks-manager-whatsapp-secrets-v1', true);
	}

	private static function encrypt_secret($value)
	{
		if (!is_string($value) || $value === '' || strpos($value, self::SECRET_PREFIX) === 0) {
			return $value;
		}
		if (!self::secret_encryption_available()) {
			// Fail closed: an access token is never stored in plain
			// text. Sodium is bundled with PHP 7.2+ in practice; the
			// settings description says it is required.
			return '';
		}
		$nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
		$cipher = sodium_crypto_secretbox($value, $nonce, self::secret_key());
		return self::SECRET_PREFIX . base64_encode($nonce . $cipher);
	}

	private static function decrypt_secret($value)
	{
		if (!is_string($value) || strpos($value, self::SECRET_PREFIX) !== 0) {
			return $value;
		}
		if (!self::secret_encryption_available()) {
			return '';
		}
		$raw = base64_decode(substr($value, strlen(self::SECRET_PREFIX)), true);
		if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
			return '';
		}
		$nonce = substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
		$cipher = substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
		$plain = sodium_crypto_secretbox_open($cipher, $nonce, self::secret_key());
		return $plain === false ? '' : $plain;
	}

	/**
	 * Encrypt on save. Submitting the mask (settings saved without
	 * touching the field) keeps the stored token; submitting an
	 * empty value clears it.
	 */
	public static function filter_secret_update($value, $old_value, $option)
	{
		if ($value === self::SECRET_MASK) {
			$value = $old_value;
		}
		return self::encrypt_secret(is_string($value) ? trim($value) : $value);
	}

	public static function filter_secret_add($value, $option)
	{
		if ($value === self::SECRET_MASK) {
			return '';
		}
		return self::encrypt_secret(is_string($value) ? trim($value) : $value);
	}

	/**
	 * Decrypt on read, except on the settings screen where the
	 * value is masked so the plain token never reaches the HTML.
	 */
	public static function filter_secret_read($value)
	{
		$plain = self::decrypt_secret($value);
		if ($plain !== '' && is_admin() && !wp_doing_ajax()
			&& isset($_GET['page']) && sanitize_key(wp_unslash($_GET['page'])) === 'pn_tasks_manager_options') {
			return self::SECRET_MASK;
		}
		return $plain;
	}
}
