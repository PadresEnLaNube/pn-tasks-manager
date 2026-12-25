<?php
/**
 * Phase 2 features: external calendar sync (read-only), booking
 * waitlist, recurring-task next-occurrence generation, subtasks
 * and the PN automation trigger.
 *
 * Additive layer on top of the existing appointment/task systems:
 *
 * - External calendar sync is READ-ONLY and busy-only. The admin
 *   pastes a private iCal URL (Google Calendar "secret address in
 *   iCal format", Outlook "publish calendar" ICS link) and/or a
 *   CalDAV calendar collection URL with a username and an app
 *   password (basic auth). URLs and the password are stored
 *   encrypted (enc:v1:, masked in settings, excluded from settings
 *   export/import). A WP Cron job fetches them hourly with SSRF
 *   guards (HTTPS only, port 443, every resolved IP must be
 *   public, redirects re-validated, response size capped), parses
 *   VEVENTs (DTSTART/DTEND/DURATION, simple RRULE
 *   DAILY/WEEKLY/MONTHLY/YEARLY with INTERVAL/COUNT/UNTIL, weekly
 *   BYDAY, EXDATE and RECURRENCE-ID overrides) and caches ONLY the
 *   busy start/end timestamps: event titles and other personal
 *   data from the external calendar are never stored or shown.
 *   Cached busy intervals block booking availability exactly like
 *   booked appointments. CalDAV support is deliberately limited to
 *   a direct calendar collection URL with basic auth (Nextcloud,
 *   ownCloud, Fastmail app passwords, ...): there is no CalDAV
 *   discovery and no OAuth, so Google/Outlook/iCloud calendars
 *   must use their private iCal URL instead.
 * - Booking waitlist: when a slot is full, visitors can join the
 *   waitlist for that exact date/time with an email address and an
 *   explicit consent checkbox (honeypot + rate limit, same as
 *   booking). When a cancellation/rejection/deletion frees the
 *   slot, the first person in line is emailed an offer link and
 *   the slot is held for them until the offer expires (setting,
 *   default 12 hours, never past the slot start); on expiry the
 *   next person is offered. Entries are a private post type
 *   visible to admins only and are deleted 30 days after the slot.
 * - Recurring tasks: completing a repeating task (daily/weekly/
 *   monthly via the existing every-X-days/weeks/months fields)
 *   generates the next occurrence as a new task carrying the same
 *   settings, honouring the repeat-until date and an optional
 *   maximum number of occurrences. The completed occurrence stops
 *   repeating, so the legacy hourly reset cron no longer
 *   resurrects it; that cron now generates the next occurrence
 *   for tasks completed before this version.
 * - Subtasks: a task can have a parent task (validated against
 *   cycles and edit rights, mirrored to post_parent). The task
 *   view shows a checklist with progress and quick-add for users
 *   who can edit the parent.
 * - Every created booking fires the suite automation hook
 *   do_action('pn_automation_trigger', 'booking.created', $context)
 *   so PN Customers Manager / MailPN automations can react.
 *
 * @link       padresenlanube.com/
 * @since      1.0.88
 * @package    PN_TASKS_MANAGER
 * @subpackage pn-tasks-manager/includes
 * @author     Padres en la Nube
 */
class PN_TASKS_MANAGER_Phase2
{
	const CRON_SYNC = 'pn_tasks_manager_external_calendar_sync';
	const CRON_WAITLIST = 'pn_tasks_manager_waitlist_process';

	const OPTION_EXT_ENABLED = 'pn_tasks_manager_external_calendar_enabled';
	const OPTION_EXT_ICAL_URL = 'pn_tasks_manager_external_calendar_ical_url';
	const OPTION_EXT_CALDAV_URL = 'pn_tasks_manager_external_calendar_caldav_url';
	const OPTION_EXT_CALDAV_USER = 'pn_tasks_manager_external_calendar_caldav_username';
	const OPTION_EXT_CALDAV_PASS = 'pn_tasks_manager_external_calendar_caldav_password';
	const OPTION_EXT_CACHE = 'pn_tasks_manager_external_calendar_cache';
	const OPTION_EXT_STATUS = 'pn_tasks_manager_external_calendar_status';
	// Per-booking-calendar personal calendars: shortcode_id =>
	// encrypted sources + busy cache + status. Secrets never live
	// in the shortcode config (that array is embedded in the page).
	const OPTION_EXT_INSTANCES = 'pn_tasks_manager_external_calendar_instances';

	const OPTION_WAITLIST_ENABLED = 'pn_tasks_manager_waitlist_enabled';
	const OPTION_WAITLIST_OFFER_HOURS = 'pn_tasks_manager_waitlist_offer_hours';

	const WAITLIST_POST_TYPE = 'pn_tasks_waitlist';
	const META_WL_DATE = 'pn_tasks_manager_waitlist_date';
	const META_WL_TIME = 'pn_tasks_manager_waitlist_time';
	const META_WL_SHORTCODE = 'pn_tasks_manager_waitlist_shortcode_id';
	const META_WL_EMAIL = 'pn_tasks_manager_waitlist_email';
	const META_WL_NAME = 'pn_tasks_manager_waitlist_name';
	const META_WL_STATUS = 'pn_tasks_manager_waitlist_status';
	const META_WL_CONSENT_AT = 'pn_tasks_manager_waitlist_consent_at';
	const META_WL_OFFER_EXPIRES = 'pn_tasks_manager_waitlist_offer_expires';
	const META_WL_TOKEN_HASH = 'pn_tasks_manager_waitlist_token_hash';

	const META_TASK_PARENT = 'pn_tasks_manager_task_parent';
	const META_TASK_REPEAT_LIMIT = 'pn_tasks_manager_task_repeat_limit';
	const META_TASK_OCCURRENCE = 'pn_tasks_manager_task_repeat_occurrence';
	const META_TASK_RECURRENCE_OF = 'pn_tasks_manager_task_recurrence_of';

	const SECRET_PREFIX = 'enc:v1:';
	const SECRET_MASK = '••••••••';

	private static $generating_next = false;
	private static $pending_delete_slot = null;

	/**
	 * Register hooks. Called once from the core plugin class.
	 */
	public static function register()
	{
		// Secrets stay encrypted/masked on every write path.
		foreach (self::secret_options() as $option) {
			add_filter('pre_update_option_' . $option, [__CLASS__, 'filter_secret_update'], 10, 3);
			add_filter('pre_add_option_' . $option, [__CLASS__, 'filter_secret_add'], 10, 2);
			add_filter('option_' . $option, [__CLASS__, 'filter_secret_read']);
		}
		foreach ([self::OPTION_EXT_ENABLED, self::OPTION_EXT_CALDAV_USER, self::OPTION_WAITLIST_ENABLED, self::OPTION_WAITLIST_OFFER_HOURS] as $option) {
			add_filter('pre_update_option_' . $option, [__CLASS__, 'filter_option_value'], 10, 3);
			add_filter('pre_add_option_' . $option, [__CLASS__, 'filter_option_value'], 10, 2);
		}

		add_action('init', [__CLASS__, 'register_waitlist_post_type']);

		// Cron: hourly external sync + hourly waitlist processing.
		add_action(self::CRON_SYNC, [__CLASS__, 'sync_external_calendars']);
		add_action(self::CRON_WAITLIST, [__CLASS__, 'process_waitlist']);
		add_action('pn_tasks_manager_daily_cleanup', [__CLASS__, 'cleanup_waitlist']);
		self::ensure_crons();
		add_action('updated_option', [__CLASS__, 'on_option_updated'], 10, 1);
		add_action('added_option', [__CLASS__, 'on_option_updated'], 10, 1);

		// Manual sync + status on the settings screen (admins only).
		add_action('admin_post_pn_tasks_manager_external_calendar_sync_now', [__CLASS__, 'handle_sync_now']);
		add_action('admin_notices', [__CLASS__, 'render_sync_status_notice']);

		// Booking lifecycle: automation trigger + waitlist offers.
		add_action('pn_tasks_manager_appointment_created', [__CLASS__, 'on_appointment_created'], 10, 2);
		add_action('pn_tasks_manager_appointment_cancelled', [__CLASS__, 'on_appointment_freed'], 10, 1);
		add_action('pn_tasks_manager_appointment_rejected', [__CLASS__, 'on_appointment_freed'], 10, 1);
		add_action('before_delete_post', [__CLASS__, 'capture_deleted_appointment'], 10, 1);
		add_action('pn_tasks_manager_appointment_deleted', [__CLASS__, 'on_appointment_deleted'], 10, 1);
		// Status changes made in the wp-admin meta box.
		add_action('save_post_pn_tasks_appointment', [__CLASS__, 'on_appointment_saved'], 30, 1);

		// Recurring tasks: generate the next occurrence on completion.
		add_action('updated_post_meta', [__CLASS__, 'on_task_meta_updated'], 10, 4);
		add_action('added_post_meta', [__CLASS__, 'on_task_meta_updated'], 10, 4);

		// Subtask parent validation on the frontend form save and on
		// the wp-admin meta box save (user-driven requests only).
		add_action('pn_tasks_manager_form_save', [__CLASS__, 'on_task_form_save'], 1001, 5);
		add_action('save_post_pn_tasks_task', [__CLASS__, 'on_task_saved'], 30, 1);

		// Subtask checklist AJAX (logged-in users, nonce + edit rights).
		add_action('wp_ajax_pn_tasks_manager_subtask_toggle', [__CLASS__, 'ajax_subtask_toggle']);
		add_action('wp_ajax_pn_tasks_manager_subtask_add', [__CLASS__, 'ajax_subtask_add']);

		// Waitlist admin columns (email visible to admins only; the
		// post type capabilities are all manage_options).
		add_filter('manage_' . self::WAITLIST_POST_TYPE . '_posts_columns', [__CLASS__, 'waitlist_columns']);
		add_action('manage_' . self::WAITLIST_POST_TYPE . '_posts_custom_column', [__CLASS__, 'waitlist_column_content'], 10, 2);
	}

	private static function secret_options()
	{
		return [self::OPTION_EXT_ICAL_URL, self::OPTION_EXT_CALDAV_URL, self::OPTION_EXT_CALDAV_PASS];
	}

	private static function ensure_crons()
	{
		if (self::external_sync_enabled() || !empty(self::personal_instance_ids())) {
			if (!wp_next_scheduled(self::CRON_SYNC)) {
				wp_schedule_event(time() + 300, 'hourly', self::CRON_SYNC);
			}
		} else {
			$timestamp = wp_next_scheduled(self::CRON_SYNC);
			if ($timestamp) {
				wp_unschedule_event($timestamp, self::CRON_SYNC);
			}
		}
		if (!wp_next_scheduled(self::CRON_WAITLIST)) {
			wp_schedule_event(time() + 600, 'hourly', self::CRON_WAITLIST);
		}
	}

	/**
	 * React to settings changes: (re)schedule the sync cron and run
	 * a first sync shortly after the configuration changes, so the
	 * admin sees a result (or an error) without waiting an hour.
	 */
	public static function on_option_updated($option)
	{
		$watched = array_merge(
			[self::OPTION_EXT_ENABLED, self::OPTION_EXT_CALDAV_USER],
			self::secret_options()
		);
		if (!in_array($option, $watched, true)) {
			return;
		}
		self::ensure_crons();
		if (self::external_sync_enabled() && !wp_next_scheduled(self::CRON_SYNC . '_once')) {
			// Single run under the same hook name would clash with
			// the recurring event args check; use a one-off event
			// with a marker argument instead.
			wp_schedule_single_event(time() + 60, self::CRON_SYNC, ['once']);
		}
	}

	// -----------------------------------------------------------------
	// External calendar sync: configuration
	// -----------------------------------------------------------------

	public static function external_sync_enabled()
	{
		return get_option(self::OPTION_EXT_ENABLED, 'off') === 'on';
	}

	private static function external_sources()
	{
		$sources = [];
		$ical_url = trim((string) get_option(self::OPTION_EXT_ICAL_URL, ''));
		if ($ical_url !== '') {
			$sources[] = ['type' => 'ical', 'url' => $ical_url];
		}
		$caldav_url = trim((string) get_option(self::OPTION_EXT_CALDAV_URL, ''));
		$caldav_user = trim((string) get_option(self::OPTION_EXT_CALDAV_USER, ''));
		$caldav_pass = (string) get_option(self::OPTION_EXT_CALDAV_PASS, '');
		if ($caldav_url !== '' && $caldav_user !== '' && $caldav_pass !== '') {
			$sources[] = [
				'type' => 'caldav',
				'url' => $caldav_url,
				'username' => $caldav_user,
				'password' => $caldav_pass,
			];
		}
		return $sources;
	}

	/** Booking calendars set to sync their own personal calendar. */
	public static function personal_instance_ids()
	{
		$configs = get_option('pn_tasks_manager_shortcode_configs', []);
		$ids = [];
		if (is_array($configs)) {
			foreach ($configs as $id => $config) {
				if (is_array($config) && ($config['external_calendar_mode'] ?? '') === 'personal') {
					$ids[] = (string) $id;
				}
			}
		}
		return $ids;
	}

	private static function instance_entry($shortcode_id)
	{
		$all = get_option(self::OPTION_EXT_INSTANCES, []);
		$entry = (is_array($all) && isset($all[$shortcode_id]) && is_array($all[$shortcode_id]))
			? $all[$shortcode_id] : [];
		return wp_parse_args($entry, [
			'ical_url' => '', 'caldav_url' => '', 'caldav_username' => '',
			'caldav_password' => '', 'cache' => [], 'status' => [],
		]);
	}

	private static function store_instance_entry($shortcode_id, $entry)
	{
		$all = get_option(self::OPTION_EXT_INSTANCES, []);
		if (!is_array($all)) {
			$all = [];
		}
		$all[$shortcode_id] = $entry;
		self::store_option(self::OPTION_EXT_INSTANCES, $all);
	}

	/**
	 * Non-secret summary for the configuration popup: which sources
	 * are configured (masked in the UI) and the last sync result.
	 */
	public static function instance_external_summary($shortcode_id)
	{
		$entry = self::instance_entry($shortcode_id);
		$status = is_array($entry['status']) ? $entry['status'] : [];
		return [
			'external_calendar_ical_configured' => $entry['ical_url'] !== '' ? '1' : '',
			'external_calendar_caldav_configured' => $entry['caldav_url'] !== '' ? '1' : '',
			'external_calendar_caldav_username' => (string) $entry['caldav_username'],
			'external_calendar_password_configured' => $entry['caldav_password'] !== '' ? '1' : '',
			'external_calendar_last_success' => isset($status['last_success']) ? (int) $status['last_success'] : 0,
			'external_calendar_last_error' => isset($status['last_error']) ? (string) $status['last_error'] : '',
			'external_calendar_event_count' => isset($status['event_count']) ? (int) $status['event_count'] : 0,
		];
	}

	/**
	 * Save one calendar's personal sources. Masked value = keep,
	 * empty = remove, anything else replaces (encrypted, HTTPS only
	 * for URLs). Schedules a first sync about a minute later.
	 */
	public static function save_instance_external_calendar($shortcode_id, $values)
	{
		$entry = self::instance_entry($shortcode_id);
		$map = [
			'external_calendar_ical_url' => ['ical_url', self::OPTION_EXT_ICAL_URL],
			'external_calendar_caldav_url' => ['caldav_url', self::OPTION_EXT_CALDAV_URL],
			'external_calendar_caldav_password' => ['caldav_password', self::OPTION_EXT_CALDAV_PASS],
		];
		foreach ($map as $input => $target) {
			if (!array_key_exists($input, $values)) {
				continue;
			}
			$value = is_string($values[$input]) ? trim($values[$input]) : '';
			if ($value === self::SECRET_MASK) {
				continue;
			}
			$entry[$target[0]] = $value === ''
				? '' : self::encrypt_secret(self::sanitize_secret_value($value, $target[1]));
		}
		if (array_key_exists('external_calendar_caldav_username', $values)) {
			$entry['caldav_username'] = substr(sanitize_text_field((string) $values['external_calendar_caldav_username']), 0, 254);
		}
		self::store_instance_entry($shortcode_id, $entry);
		self::ensure_crons();
		if (!wp_next_scheduled(self::CRON_SYNC, ['once'])) {
			wp_schedule_single_event(time() + 60, self::CRON_SYNC, ['once']);
		}
	}

	public static function delete_instance_external_calendar($shortcode_id)
	{
		$all = get_option(self::OPTION_EXT_INSTANCES, []);
		if (is_array($all) && isset($all[$shortcode_id])) {
			unset($all[$shortcode_id]);
			self::store_option(self::OPTION_EXT_INSTANCES, $all);
		}
	}

	private static function instance_sources($shortcode_id)
	{
		$entry = self::instance_entry($shortcode_id);
		$sources = [];
		$ical_url = trim((string) self::decrypt_secret($entry['ical_url']));
		if ($ical_url !== '') {
			$sources[] = ['type' => 'ical', 'url' => $ical_url];
		}
		$caldav_url = trim((string) self::decrypt_secret($entry['caldav_url']));
		$caldav_pass = (string) self::decrypt_secret($entry['caldav_password']);
		if ($caldav_url !== '' && $entry['caldav_username'] !== '' && $caldav_pass !== '') {
			$sources[] = ['type' => 'caldav', 'url' => $caldav_url,
				'username' => $entry['caldav_username'], 'password' => $caldav_pass];
		}
		return $sources;
	}

	/**
	 * Busy intervals from the external calendar cache overlapping a
	 * date, in the shape the availability code expects. Only
	 * timestamps are cached, never event titles or attendees.
	 *
	 * @param string $date YYYY-MM-DD (site timezone).
	 * @param string $shortcode_id Booking calendar instance, if any.
	 * @return array List of ['expanded_start'=>int,'expanded_end'=>int].
	 */
	public static function external_busy_intervals($date, $shortcode_id = '')
	{
		// Per-calendar mode: 'off' never blocks here, 'personal'
		// blocks from that calendar's own sync only, '' inherits
		// the global sync (which blocks every calendar).
		$cache = null;
		if ($shortcode_id !== '') {
			$config = PN_TASKS_MANAGER_Shortcode_Config::get_config($shortcode_id);
			$mode = (string) ($config['external_calendar_mode'] ?? '');
			if ($mode === 'off') {
				return [];
			}
			if ($mode === 'personal') {
				$entry = self::instance_entry($shortcode_id);
				$cache = is_array($entry['cache']) ? $entry['cache'] : [];
			}
		}
		if ($cache === null) {
			if (!self::external_sync_enabled()) {
				return [];
			}
			$cache = get_option(self::OPTION_EXT_CACHE, []);
		}
		if (!is_array($cache) || empty($cache['intervals']) || !is_array($cache['intervals'])) {
			return [];
		}
		// Stale cache: keep blocking with the last known busy times
		// (a double booking is worse than a stale block) and nudge
		// a background re-sync. Public requests never fetch inline.
		if (!empty($cache['expires_at']) && (int) $cache['expires_at'] < time() - HOUR_IN_SECONDS
			&& !get_transient('pn_tasks_ext_sync_nudged')) {
			set_transient('pn_tasks_ext_sync_nudged', 1, HOUR_IN_SECONDS);
			wp_schedule_single_event(time() + 60, self::CRON_SYNC, ['once']);
		}
		$day_start = PN_TASKS_MANAGER_Features::datetime_from_parts($date, '00:00');
		if ($day_start === null) {
			return [];
		}
		$from = $day_start->getTimestamp() - DAY_IN_SECONDS;
		$to = $day_start->getTimestamp() + 2 * DAY_IN_SECONDS;
		$intervals = [];
		foreach ($cache['intervals'] as $interval) {
			if (!is_array($interval) || count($interval) < 2) {
				continue;
			}
			$start = (int) $interval[0];
			$end = (int) $interval[1];
			if ($end > $from && $start < $to) {
				$intervals[] = ['expanded_start' => $start, 'expanded_end' => $end];
			}
		}
		return $intervals;
	}

	/**
	 * Cron/manual entry point: fetch every configured source, merge
	 * busy intervals and refresh the cache + visible status. On
	 * failure the previous cache is kept and the error is recorded
	 * (generic code only: the secret URL is never stored in the
	 * status or shown).
	 */
	public static function sync_external_calendars()
	{
		if (self::external_sync_enabled()) {
			self::sync_global_calendar();
		}
		foreach (self::personal_instance_ids() as $shortcode_id) {
			self::sync_instance_calendar($shortcode_id);
		}
	}

	private static function sync_instance_calendar($shortcode_id)
	{
		$entry = self::instance_entry($shortcode_id);
		$status = is_array($entry['status']) ? $entry['status'] : [];
		$status['last_attempt'] = time();
		$sources = self::instance_sources($shortcode_id);
		if (empty($sources)) {
			$entry['cache'] = [];
			$status['last_error'] = 'not_configured';
			$status['event_count'] = 0;
			$entry['status'] = $status;
			self::store_instance_entry($shortcode_id, $entry);
			return;
		}
		list($unique, $errors) = self::fetch_sources($sources);
		if (!empty($errors) && count($errors) === count($sources)) {
			$status['last_error'] = implode(', ', $errors);
			$entry['status'] = $status;
			self::store_instance_entry($shortcode_id, $entry);
			return;
		}
		$entry['cache'] = [
			'fetched_at' => time(),
			'expires_at' => time() + HOUR_IN_SECONDS,
			'intervals' => $unique,
		];
		$status['last_success'] = time();
		$status['last_error'] = implode(', ', $errors);
		$status['event_count'] = count($unique);
		$entry['status'] = $status;
		self::store_instance_entry($shortcode_id, $entry);
	}

	/** Fetch + merge + dedupe busy intervals from any source list. */
	private static function fetch_sources($sources)
	{
		$window_start = time() - 2 * DAY_IN_SECONDS;
		$window_end = time() + 370 * DAY_IN_SECONDS;
		$intervals = [];
		$errors = [];
		foreach ($sources as $source) {
			$result = ($source['type'] === 'caldav')
				? self::fetch_caldav($source, $window_start, $window_end)
				: self::fetch_ical($source['url'], $window_start, $window_end);
			if (is_wp_error($result)) {
				$errors[] = $source['type'] . ':' . $result->get_error_code();
			} else {
				$intervals = array_merge($intervals, $result);
			}
		}
		$seen = [];
		$unique = [];
		foreach ($intervals as $interval) {
			$key = $interval[0] . '-' . $interval[1];
			if (!isset($seen[$key]) && $interval[1] > $interval[0]) {
				$seen[$key] = true;
				$unique[] = [(int) $interval[0], (int) $interval[1]];
			}
		}
		usort($unique, function ($a, $b) {
			return $a[0] <=> $b[0];
		});
		return [array_slice($unique, 0, 5000), $errors];
	}

	private static function sync_global_calendar()
	{
		$status = get_option(self::OPTION_EXT_STATUS, []);
		if (!is_array($status)) {
			$status = [];
		}
		$status['last_attempt'] = time();

		$sources = self::external_sources();
		if (empty($sources)) {
			delete_option(self::OPTION_EXT_CACHE);
			$status['last_error'] = 'not_configured';
			$status['event_count'] = 0;
			self::store_option(self::OPTION_EXT_STATUS, $status);
			return;
		}

		list($unique, $errors) = self::fetch_sources($sources);

		if (!empty($errors) && count($errors) === count($sources)) {
			// Every source failed: keep the stale cache.
			$status['last_error'] = implode(', ', $errors);
			self::store_option(self::OPTION_EXT_STATUS, $status);
			return;
		}

		self::store_option(self::OPTION_EXT_CACHE, [
			'fetched_at' => time(),
			'expires_at' => time() + HOUR_IN_SECONDS,
			'intervals' => $unique,
		]);
		$status['last_success'] = time();
		$status['last_error'] = implode(', ', $errors);
		$status['event_count'] = count($unique);
		self::store_option(self::OPTION_EXT_STATUS, $status);
	}

	private static function store_option($key, $value)
	{
		if (get_option($key, null) === null) {
			add_option($key, $value, '', false);
		} else {
			update_option($key, $value);
		}
	}

	/**
	 * Manual "Sync now" from the settings screen.
	 */
	public static function handle_sync_now()
	{
		if (!current_user_can('manage_options')) {
			wp_die(esc_html__('You do not have permission to do this.', 'pn-tasks-manager'));
		}
		check_admin_referer('pn_tasks_manager_external_calendar_sync_now');
		self::sync_external_calendars();
		wp_safe_redirect(admin_url('admin.php?page=pn_tasks_manager_options&pn_ext_synced=1'));
		exit;
	}

	/**
	 * Last sync result / error, shown on the settings screen only.
	 */
	public static function render_sync_status_notice()
	{
		if (!current_user_can('manage_options') || !is_admin()) {
			return;
		}
		$page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';
		if ($page !== 'pn_tasks_manager_options') {
			return;
		}
		if (!self::external_sync_enabled() && empty(self::external_sources())) {
			return;
		}
		$status = get_option(self::OPTION_EXT_STATUS, []);
		if (!is_array($status)) {
			$status = [];
		}
		$sync_url = wp_nonce_url(
			admin_url('admin-post.php?action=pn_tasks_manager_external_calendar_sync_now'),
			'pn_tasks_manager_external_calendar_sync_now'
		);
		$class = !empty($status['last_error']) ? 'notice-warning' : 'notice-info';
		echo '<div class="notice ' . esc_attr($class) . '"><p>';
		echo '<strong>' . esc_html__('External calendar sync:', 'pn-tasks-manager') . '</strong> ';
		if (!self::external_sync_enabled()) {
			echo esc_html__('disabled.', 'pn-tasks-manager') . ' ';
		} elseif (!empty($status['last_success'])) {
			echo esc_html(sprintf(
				/* translators: 1: date/time, 2: number of busy periods */
				__('last synced %1$s, %2$d busy periods cached. Only busy times are stored, never event titles.', 'pn-tasks-manager'),
				PN_TASKS_MANAGER_Features::format_timestamp(get_option('date_format') . ' ' . get_option('time_format'), (int) $status['last_success']),
				isset($status['event_count']) ? (int) $status['event_count'] : 0
			)) . ' ';
		} else {
			echo esc_html__('not synced yet (runs hourly by WP Cron).', 'pn-tasks-manager') . ' ';
		}
		if (!empty($status['last_error'])) {
			echo esc_html(sprintf(
				/* translators: %s: error code */
				__('Last error: %s. Check the URL/credentials; the previous busy times keep blocking until a sync succeeds.', 'pn-tasks-manager'),
				sanitize_text_field($status['last_error'])
			)) . ' ';
		}
		echo '<a href="' . esc_url($sync_url) . '">' . esc_html__('Sync now', 'pn-tasks-manager') . '</a>';
		echo '</p></div>';
	}

	// -----------------------------------------------------------------
	// External calendar sync: fetching (SSRF-guarded)
	// -----------------------------------------------------------------

	private static function fetch_ical($url, $window_start, $window_end)
	{
		$body = self::fetch_url($url, 'GET', [], '');
		if (is_wp_error($body)) {
			return $body;
		}
		if (strpos($body, 'BEGIN:VCALENDAR') === false) {
			return new WP_Error('not_ical', 'Response is not an iCalendar feed.');
		}
		return self::parse_ics($body, $window_start, $window_end);
	}

	/**
	 * CalDAV calendar-query REPORT against a direct calendar
	 * collection URL with basic auth (app password). No discovery,
	 * no OAuth: Google/Outlook/iCloud must use the iCal URL.
	 */
	private static function fetch_caldav($source, $window_start, $window_end)
	{
		$body = '<?xml version="1.0" encoding="utf-8" ?>'
			. '<C:calendar-query xmlns:D="DAV:" xmlns:C="urn:ietf:params:xml:ns:caldav">'
			. '<D:prop><D:getetag/><C:calendar-data/></D:prop>'
			. '<C:filter><C:comp-filter name="VCALENDAR"><C:comp-filter name="VEVENT">'
			. '<C:time-range start="' . gmdate('Ymd\THis\Z', $window_start) . '" end="' . gmdate('Ymd\THis\Z', $window_end) . '"/>'
			. '</C:comp-filter></C:comp-filter></C:filter></C:calendar-query>';
		$headers = [
			'Authorization' => 'Basic ' . base64_encode($source['username'] . ':' . $source['password']),
			'Content-Type' => 'application/xml; charset=utf-8',
			'Depth' => '1',
		];
		$response = self::fetch_url($source['url'], 'REPORT', $headers, $body);
		if (is_wp_error($response)) {
			return $response;
		}
		$intervals = [];
		if (preg_match_all('/<[^>]*:?calendar-data[^>]*>(.*?)<\/[^>]*:?calendar-data>/s', $response, $matches)) {
			foreach ($matches[1] as $calendar_data) {
				$ics = html_entity_decode(trim($calendar_data), ENT_QUOTES, 'UTF-8');
				if (strpos($ics, 'BEGIN:VCALENDAR') !== false) {
					$intervals = array_merge($intervals, self::parse_ics($ics, $window_start, $window_end));
				}
			}
		}
		if (empty($intervals) && strpos($response, 'calendar-data') === false) {
			return new WP_Error('caldav_no_data', 'CalDAV response contained no calendar data. Check the collection URL.');
		}
		return $intervals;
	}

	/**
	 * Fetch a URL with SSRF guards. Redirects are followed manually
	 * (max 3) and every hop is re-validated. Returns the body or a
	 * WP_Error with a generic code (never the secret URL).
	 */
	private static function fetch_url($url, $method, $headers, $body)
	{
		for ($hop = 0; $hop <= 3; $hop++) {
			$valid = self::validate_external_url($url);
			if (is_wp_error($valid)) {
				return $valid;
			}
			$response = wp_remote_request($url, [
				'method' => $method,
				'timeout' => 15,
				'redirection' => 0,
				'sslverify' => true,
				'limit_response_size' => 2097152,
				'user-agent' => 'PN Tasks Manager calendar sync',
				'headers' => $headers,
				'body' => $body,
			]);
			if (is_wp_error($response)) {
				return new WP_Error('fetch_failed', 'Calendar fetch failed.');
			}
			$code = (int) wp_remote_retrieve_response_code($response);
			if (in_array($code, [301, 302, 303, 307, 308], true)) {
				$location = wp_remote_retrieve_header($response, 'location');
				if (!is_string($location) || $location === '') {
					return new WP_Error('fetch_failed', 'Calendar fetch failed.');
				}
				// Never forward credentials to a different host.
				$location_host = wp_parse_url($location, PHP_URL_HOST);
				$current_host = wp_parse_url($url, PHP_URL_HOST);
				if ($location_host && $current_host
					&& strcasecmp($location_host, $current_host) !== 0) {
					unset($headers['Authorization']);
				}
				// Resolve relative redirects against the current URL.
				if (preg_match('#^https?://#i', $location)) {
					$url = $location;
				} else {
					$parts = wp_parse_url($url);
					$url = $parts['scheme'] . '://' . $parts['host']
						. (isset($parts['port']) ? ':' . $parts['port'] : '')
						. '/' . ltrim($location, '/');
				}
				if ($code === 303) {
					$method = 'GET';
					$body = '';
					unset($headers['Content-Type'], $headers['Depth']);
				}
				continue;
			}
			if ($code === 401 || $code === 403) {
				return new WP_Error('auth_failed', 'Calendar credentials were rejected.');
			}
			if ($code !== 200 && $code !== 207) {
				return new WP_Error('http_' . $code, 'Calendar fetch failed.');
			}
			return (string) wp_remote_retrieve_body($response);
		}
		return new WP_Error('too_many_redirects', 'Calendar fetch failed.');
	}

	/**
	 * SSRF validation: HTTPS only, port 443 only, no credentials in
	 * the URL, no local hostnames, and every resolved IP (A and
	 * AAAA) must be a public address. Resolution failure fails
	 * closed. Note: DNS is resolved again by the HTTP client, so a
	 * hostile DNS server could still rebind between check and
	 * fetch; the URL is configured by the site admin, which bounds
	 * the risk to a compromised calendar provider.
	 */
	private static function validate_external_url($url)
	{
		$parts = wp_parse_url($url);
		if (!is_array($parts) || empty($parts['host'])
			|| !isset($parts['scheme']) || strtolower($parts['scheme']) !== 'https'
			|| isset($parts['user']) || isset($parts['pass'])
			|| (isset($parts['port']) && (int) $parts['port'] !== 443)) {
			return new WP_Error('invalid_url', 'Calendar URL must be an HTTPS URL on port 443 without embedded credentials.');
		}
		$host = strtolower(trim($parts['host'], '[]'));
		if ($host === 'localhost' || substr($host, -6) === '.local'
			|| substr($host, -9) === '.internal' || strpos($host, '.') === false && filter_var($host, FILTER_VALIDATE_IP) === false) {
			return new WP_Error('invalid_url', 'Calendar URL host is not allowed.');
		}
		if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
			return self::ip_is_public($host)
				? true
				: new WP_Error('private_ip', 'Calendar URL resolves to a non-public address.');
		}
		$ips = [];
		$ipv4 = gethostbynamel($host);
		if (is_array($ipv4)) {
			$ips = array_merge($ips, $ipv4);
		}
		if (function_exists('dns_get_record')) {
			$aaaa = @dns_get_record($host, DNS_AAAA);
			if (is_array($aaaa)) {
				foreach ($aaaa as $record) {
					if (!empty($record['ipv6'])) {
						$ips[] = $record['ipv6'];
					}
				}
			}
		}
		if (empty($ips)) {
			return new WP_Error('dns_failed', 'Calendar host could not be resolved.');
		}
		foreach ($ips as $ip) {
			if (!self::ip_is_public($ip)) {
				return new WP_Error('private_ip', 'Calendar URL resolves to a non-public address.');
			}
		}
		return true;
	}

	private static function ip_is_public($ip)
	{
		if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
			$long = ip2long($ip);
			$ranges = [
				['0.0.0.0', 8], ['10.0.0.0', 8], ['100.64.0.0', 10],
				['127.0.0.0', 8], ['169.254.0.0', 16], ['172.16.0.0', 12],
				['192.0.0.0', 24], ['192.0.2.0', 24], ['192.88.99.0', 24],
				['192.168.0.0', 16], ['198.18.0.0', 15], ['198.51.100.0', 24],
				['203.0.113.0', 24], ['224.0.0.0', 4], ['240.0.0.0', 4],
			];
			foreach ($ranges as $range) {
				$mask = $range[1] === 0 ? 0 : (~0 << (32 - $range[1]));
				if (($long & $mask) === (ip2long($range[0]) & $mask)) {
					return false;
				}
			}
			return true;
		}
		if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
			$bytes = inet_pton(AF_INET6, $ip);
			if ($bytes === false) {
				return false;
			}
			// IPv4-mapped ::ffff:a.b.c.d: check the embedded IPv4.
			if (substr($bytes, 0, 12) === "\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\xff\xff") {
				return self::ip_is_public(inet_ntop(AF_INET, substr($bytes, 12)));
			}
			$first = ord($bytes[0]);
			$second = ord($bytes[1]);
			if ($bytes === inet_pton(AF_INET6, '::1') || $bytes === inet_pton(AF_INET6, '::')) {
				return false;
			}
			if ($first === 0xfe && ($second & 0xc0) === 0x80) {
				return false; // fe80::/10 link-local
			}
			if (($first & 0xfe) === 0xfc) {
				return false; // fc00::/7 unique local
			}
			if ($first === 0x20 && $second === 0x01 && ord($bytes[2]) === 0x0d && ord($bytes[3]) === 0xb8) {
				return false; // 2001:db8::/32 documentation
			}
			if ($first === 0xff) {
				return false; // multicast
			}
			return true;
		}
		return false;
	}

	// -----------------------------------------------------------------
	// External calendar sync: ICS parsing (busy times only)
	// -----------------------------------------------------------------

	/**
	 * Parse an ICS document into busy [start, end] timestamp pairs
	 * inside the window. Summaries/descriptions/attendees are
	 * ignored and never stored. TRANSP:TRANSPARENT and cancelled
	 * events do not block. Simple RRULE expansion (see class
	 * docblock); BYSETPOS/BYHOUR/etc. are not supported and such
	 * events block only their first occurrence.
	 */
	private static function parse_ics($ics, $window_start, $window_end)
	{
		// Unfold continuation lines (RFC 5545 section 3.1).
		$ics = preg_replace("/\r\n[ \t]|\n[ \t]/", '', $ics);
		$lines = preg_split('/\r\n|\r|\n/', $ics);

		$events = [];
		$current = null;
		foreach ($lines as $line) {
			if ($line === 'BEGIN:VEVENT') {
				$current = [];
				continue;
			}
			if ($line === 'END:VEVENT') {
				if (is_array($current) && isset($current['DTSTART'])) {
					$events[] = $current;
				}
				$current = null;
				continue;
			}
			if (!is_array($current) || strpos($line, ':') === false) {
				continue;
			}
			list($name_params, $value) = explode(':', $line, 2);
			$segments = explode(';', $name_params);
			$name = strtoupper(trim(array_shift($segments)));
			$params = [];
			foreach ($segments as $segment) {
				if (strpos($segment, '=') !== false) {
					list($param_key, $param_value) = explode('=', $segment, 2);
					$params[strtoupper(trim($param_key))] = trim($param_value, '"');
				}
			}
			if (in_array($name, ['UID', 'DTSTART', 'DTEND', 'DURATION', 'RRULE', 'EXDATE', 'RECURRENCE-ID', 'TRANSP', 'STATUS'], true)) {
				if ($name === 'EXDATE') {
					$current['EXDATE'][] = ['value' => trim($value), 'params' => $params];
				} else {
					$current[$name] = ['value' => trim($value), 'params' => $params];
				}
			}
		}

		// RECURRENCE-ID overrides exclude that occurrence of the
		// master event with the same UID.
		$override_exclusions = [];
		foreach ($events as $event) {
			if (isset($event['RECURRENCE-ID'], $event['UID'])) {
				$when = self::parse_ics_datetime($event['RECURRENCE-ID']);
				if ($when !== null) {
					$override_exclusions[$event['UID']['value']][] = $when->getTimestamp();
				}
			}
		}

		$intervals = [];
		foreach ($events as $event) {
			if (isset($event['STATUS']) && strtoupper($event['STATUS']['value']) === 'CANCELLED') {
				continue;
			}
			if (isset($event['TRANSP']) && strtoupper($event['TRANSP']['value']) === 'TRANSPARENT') {
				continue;
			}
			$start = self::parse_ics_datetime($event['DTSTART']);
			if ($start === null) {
				continue;
			}
			$all_day = isset($event['DTSTART']['params']['VALUE'])
				&& strtoupper($event['DTSTART']['params']['VALUE']) === 'DATE';
			if (isset($event['DTEND'])) {
				$end = self::parse_ics_datetime($event['DTEND']);
				if ($end === null) {
					continue;
				}
			} elseif (isset($event['DURATION'])) {
				$seconds = self::parse_ics_duration($event['DURATION']['value']);
				$end = $start->modify('+' . max(0, $seconds) . ' seconds');
			} else {
				$end = $start->modify($all_day ? '+1 day' : '+1 hour');
			}
			$duration = $end->getTimestamp() - $start->getTimestamp();
			if ($duration <= 0) {
				continue;
			}

			$excluded = [];
			if (!empty($event['EXDATE'])) {
				foreach ($event['EXDATE'] as $exdate) {
					foreach (explode(',', $exdate['value']) as $single) {
						$when = self::parse_ics_datetime(['value' => trim($single), 'params' => $exdate['params']]);
						if ($when !== null) {
							$excluded[] = $when->getTimestamp();
						}
					}
				}
			}
			if (isset($event['UID'], $override_exclusions[$event['UID']['value']])
				&& !isset($event['RECURRENCE-ID'])) {
				$excluded = array_merge($excluded, $override_exclusions[$event['UID']['value']]);
			}

			$occurrences = isset($event['RRULE'])
				? self::expand_rrule($start, $event['RRULE']['value'], $window_start, $window_end)
				: [$start->getTimestamp()];

			foreach ($occurrences as $occurrence_start) {
				if (in_array($occurrence_start, $excluded, true)) {
					continue;
				}
				$occurrence_end = $occurrence_start + $duration;
				if ($occurrence_end > $window_start && $occurrence_start < $window_end) {
					$intervals[] = [$occurrence_start, $occurrence_end];
				}
				if (count($intervals) >= 5000) {
					return $intervals;
				}
			}
		}
		return $intervals;
	}

	/**
	 * Parse an ICS DATE / DATE-TIME value. Floating times are read
	 * in the site timezone; TZID is honoured when it is a valid
	 * timezone name; a trailing Z means UTC.
	 */
	private static function parse_ics_datetime($field)
	{
		$value = trim($field['value']);
		$params = isset($field['params']) ? $field['params'] : [];
		$site_tz = PN_TASKS_MANAGER_Features::site_timezone();

		if (preg_match('/^(\d{4})(\d{2})(\d{2})$/', $value, $m)) {
			if (!checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
				return null;
			}
			return new DateTimeImmutable($m[1] . '-' . $m[2] . '-' . $m[3] . ' 00:00:00', $site_tz);
		}
		if (!preg_match('/^(\d{4})(\d{2})(\d{2})T(\d{2})(\d{2})(\d{2})(Z)?$/', $value, $m)) {
			return null;
		}
		if (!checkdate((int) $m[2], (int) $m[3], (int) $m[1])
			|| (int) $m[4] > 23 || (int) $m[5] > 59 || (int) $m[6] > 60) {
			return null;
		}
		$timezone = $site_tz;
		if (!empty($m[7])) {
			$timezone = new DateTimeZone('UTC');
		} elseif (!empty($params['TZID'])) {
			try {
				$timezone = new DateTimeZone($params['TZID']);
			} catch (Exception $e) {
				$timezone = $site_tz;
			}
		}
		return new DateTimeImmutable(
			$m[1] . '-' . $m[2] . '-' . $m[3] . ' ' . $m[4] . ':' . $m[5] . ':' . $m[6],
			$timezone
		);
	}

	private static function parse_ics_duration($value)
	{
		if (!preg_match('/^([+-])?P(?:(\d+)W)?(?:(\d+)D)?(?:T(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?)?$/', trim($value), $m)) {
			return 3600;
		}
		$seconds = (isset($m[2]) ? (int) $m[2] * 7 * DAY_IN_SECONDS : 0)
			+ (isset($m[3]) ? (int) $m[3] * DAY_IN_SECONDS : 0)
			+ (isset($m[4]) ? (int) $m[4] * HOUR_IN_SECONDS : 0)
			+ (isset($m[5]) ? (int) $m[5] * MINUTE_IN_SECONDS : 0)
			+ (isset($m[6]) ? (int) $m[6] : 0);
		return (isset($m[1]) && $m[1] === '-') ? -$seconds : $seconds;
	}

	/**
	 * Expand a simple RRULE into occurrence start timestamps inside
	 * the window. Supports FREQ=DAILY|WEEKLY|MONTHLY|YEARLY,
	 * INTERVAL, COUNT, UNTIL and weekly BYDAY / monthly BYMONTHDAY.
	 * Month/year steps clamp the day (Jan 31 monthly blocks Feb 28)
	 * instead of skipping the month.
	 */
	private static function expand_rrule($start, $rrule, $window_start, $window_end)
	{
		$parts = [];
		foreach (explode(';', $rrule) as $piece) {
			if (strpos($piece, '=') !== false) {
				list($key, $value) = explode('=', $piece, 2);
				$parts[strtoupper(trim($key))] = strtoupper(trim($value));
			}
		}
		$freq = isset($parts['FREQ']) ? $parts['FREQ'] : '';
		if (!in_array($freq, ['DAILY', 'WEEKLY', 'MONTHLY', 'YEARLY'], true)) {
			return [$start->getTimestamp()];
		}
		$interval = isset($parts['INTERVAL']) ? max(1, min(366, (int) $parts['INTERVAL'])) : 1;
		$count = isset($parts['COUNT']) ? max(1, (int) $parts['COUNT']) : 0;
		$until = null;
		if (isset($parts['UNTIL'])) {
			$until_field = self::parse_ics_datetime(['value' => $parts['UNTIL'], 'params' => []]);
			if ($until_field !== null) {
				$until = $until_field->getTimestamp();
				// A DATE UNTIL is inclusive for the whole day.
				if (preg_match('/^\d{8}$/', $parts['UNTIL'])) {
					$until += DAY_IN_SECONDS - 1;
				}
			}
		}
		$byday = [];
		if ($freq === 'WEEKLY' && isset($parts['BYDAY'])) {
			$map = ['MO' => 1, 'TU' => 2, 'WE' => 3, 'TH' => 4, 'FR' => 5, 'SA' => 6, 'SU' => 7];
			foreach (explode(',', $parts['BYDAY']) as $day) {
				$day = preg_replace('/^[+-]?\d+/', '', trim($day));
				if (isset($map[$day])) {
					$byday[] = $map[$day];
				}
			}
			sort($byday);
			$byday = array_values(array_unique($byday));
		}
		$bymonthday = [];
		if ($freq === 'MONTHLY' && isset($parts['BYMONTHDAY'])) {
			foreach (explode(',', $parts['BYMONTHDAY']) as $day) {
				$day = (int) $day;
				if ($day >= 1 && $day <= 31) {
					$bymonthday[] = $day;
				}
			}
			sort($bymonthday);
			$bymonthday = array_values(array_unique($bymonthday));
		}

		$occurrences = [];
		$generated = 0;
		$iterations = 0;
		$cursor = $start;
		while ($iterations < 5000) {
			$iterations++;
			// Candidate starts for this step (BYDAY/BYMONTHDAY can
			// produce several), in chronological order.
			$candidates = [$cursor];
			if ($freq === 'WEEKLY' && !empty($byday)) {
				$monday = $cursor->modify('-' . ((int) $cursor->format('N') - 1) . ' days');
				$candidates = [];
				foreach ($byday as $weekday) {
					$candidates[] = $monday->modify('+' . ($weekday - 1) . ' days');
				}
			} elseif ($freq === 'MONTHLY' && !empty($bymonthday)) {
				$candidates = [];
				foreach ($bymonthday as $monthday) {
					$candidates[] = self::with_clamped_day($cursor, $monthday);
				}
			}

			$stop = false;
			foreach ($candidates as $candidate) {
				$timestamp = $candidate->getTimestamp();
				if ($timestamp < $start->getTimestamp()) {
					continue;
				}
				if ($until !== null && $timestamp > $until) {
					$stop = true;
					break;
				}
				if ($timestamp >= $window_end && $count === 0) {
					$stop = true;
					break;
				}
				$generated++;
				if ($count > 0 && $generated > $count) {
					$stop = true;
					break;
				}
				if ($timestamp >= $window_start - DAY_IN_SECONDS && $timestamp < $window_end) {
					$occurrences[] = $timestamp;
					if (count($occurrences) >= 1000) {
						return $occurrences;
					}
				}
				if ($timestamp >= $window_end) {
					$stop = true;
					break;
				}
			}
			if ($stop) {
				break;
			}

			switch ($freq) {
				case 'DAILY':
					$cursor = $cursor->modify('+' . $interval . ' days');
					break;
				case 'WEEKLY':
					$cursor = $cursor->modify('+' . $interval . ' weeks');
					break;
				case 'MONTHLY':
					$cursor = self::add_months_clamped($cursor, $interval);
					if (empty($bymonthday)) {
						// Keep the original day (Jan 31 -> Feb 28 -> Mar 31).
						$cursor = self::with_clamped_day($cursor, (int) $start->format('d'));
					}
					break;
				case 'YEARLY':
					$cursor = self::add_months_clamped($cursor, $interval * 12);
					$cursor = self::with_clamped_day($cursor, (int) $start->format('d'));
					break;
			}
			if ($cursor->getTimestamp() >= $window_end && $count === 0 && $until === null) {
				// One extra step may still hold BYDAY candidates
				// before the window end; the candidate loop above
				// stops the expansion when they pass it.
				if ($freq !== 'WEEKLY' && $freq !== 'MONTHLY') {
					break;
				}
			}
			if ($until !== null && $cursor->getTimestamp() > $until + 7 * DAY_IN_SECONDS) {
				break;
			}
		}
		sort($occurrences);
		return array_values(array_unique($occurrences));
	}

	private static function with_clamped_day($datetime, $day)
	{
		$days_in_month = (int) $datetime->format('t');
		return $datetime->setDate(
			(int) $datetime->format('Y'),
			(int) $datetime->format('m'),
			min($day, $days_in_month)
		);
	}

	private static function add_months_clamped($datetime, $months)
	{
		$day = (int) $datetime->format('d');
		$first = $datetime->setDate((int) $datetime->format('Y'), (int) $datetime->format('m'), 1);
		$target = $first->modify('+' . $months . ' months');
		return self::with_clamped_day($target, $day);
	}

	// -----------------------------------------------------------------
	// Booking waitlist
	// -----------------------------------------------------------------

	public static function register_waitlist_post_type()
	{
		register_post_type(self::WAITLIST_POST_TYPE, [
			'labels' => [
				'name' => __('Booking Waitlist', 'pn-tasks-manager'),
				'singular_name' => __('Waitlist Entry', 'pn-tasks-manager'),
			],
			'public' => false,
			'publicly_queryable' => false,
			'exclude_from_search' => true,
			'show_ui' => true,
			'show_in_menu' => 'pn_tasks_manager_options',
			'show_in_rest' => false,
			'supports' => ['title'],
			'capability_type' => 'post',
			'capabilities' => [
				'edit_post' => 'manage_options',
				'read_post' => 'manage_options',
				'delete_post' => 'manage_options',
				'edit_posts' => 'manage_options',
				'edit_others_posts' => 'manage_options',
				'publish_posts' => 'manage_options',
				'read_private_posts' => 'manage_options',
				'create_posts' => 'manage_options',
			],
			'map_meta_cap' => false,
		]);
	}

	public static function waitlist_columns($columns)
	{
		return [
			'cb' => isset($columns['cb']) ? $columns['cb'] : '',
			'title' => __('Slot', 'pn-tasks-manager'),
			'pn_waitlist_email' => __('Email', 'pn-tasks-manager'),
			'pn_waitlist_status' => __('Status', 'pn-tasks-manager'),
			'date' => __('Joined', 'pn-tasks-manager'),
		];
	}

	public static function waitlist_column_content($column, $post_id)
	{
		if (!current_user_can('manage_options')) {
			return;
		}
		if ($column === 'pn_waitlist_email') {
			echo esc_html(get_post_meta($post_id, self::META_WL_EMAIL, true));
		} elseif ($column === 'pn_waitlist_status') {
			echo esc_html(get_post_meta($post_id, self::META_WL_STATUS, true));
		}
	}

	public static function waitlist_enabled()
	{
		return get_option('pn_tasks_manager_booking_enabled') === 'on'
			&& get_option(self::OPTION_WAITLIST_ENABLED, 'on') === 'on';
	}

	private static function waitlist_offer_hours()
	{
		$hours = (int) get_option(self::OPTION_WAITLIST_OFFER_HOURS, 12);
		return max(1, min(72, $hours > 0 ? $hours : 12));
	}

	/**
	 * Join the waitlist for a full slot. Called from the public
	 * AJAX handler after honeypot + rate-limit checks.
	 *
	 * @param array $data date, time, name, email, consent, shortcode_id.
	 * @return true|WP_Error
	 */
	public static function join_waitlist($data)
	{
		if (!self::waitlist_enabled()) {
			return new WP_Error('waitlist_disabled', __('The waitlist is not available.', 'pn-tasks-manager'));
		}
		$date = isset($data['date']) ? sanitize_text_field($data['date']) : '';
		$time = isset($data['time']) ? sanitize_text_field($data['time']) : '';
		$email = isset($data['email']) ? sanitize_email($data['email']) : '';
		$name = isset($data['name']) ? substr(sanitize_text_field($data['name']), 0, 120) : '';
		$consent = isset($data['consent']) && $data['consent'] === 'yes';
		$shortcode_id = isset($data['shortcode_id']) ? sanitize_key($data['shortcode_id']) : '';
		$configs = get_option('pn_tasks_manager_shortcode_configs', []);
		if ($shortcode_id !== '' && !(is_array($configs) && isset($configs[$shortcode_id]))) {
			$shortcode_id = '';
		}

		if (!is_email($email)) {
			return new WP_Error('invalid_email', __('Please enter a valid email address.', 'pn-tasks-manager'));
		}
		if (!$consent) {
			return new WP_Error('consent_required', __('Please tick the consent box so we can email you if a slot opens up.', 'pn-tasks-manager'));
		}
		$slot = PN_TASKS_MANAGER_Features::datetime_from_parts($date, $time);
		if ($slot === null || $slot->getTimestamp() <= time()) {
			return new WP_Error('invalid_slot', __('That time slot is not available for the waitlist.', 'pn-tasks-manager'));
		}
		// The slot must exist in the schedule and be full. A free
		// slot should simply be booked; a non-existent slot (closed
		// day, holiday, outside hours) cannot be waitlisted.
		$slots = PN_TASKS_MANAGER_Appointment_Availability::pn_tasks_manager_get_available_slots($date, $shortcode_id);
		$found = null;
		foreach ($slots as $candidate) {
			if ($candidate['time'] === $time) {
				$found = $candidate;
				break;
			}
		}
		if ($found === null) {
			return new WP_Error('invalid_slot', __('That time slot is not available for the waitlist.', 'pn-tasks-manager'));
		}
		if (!empty($found['available'])) {
			return new WP_Error('slot_available', __('That slot is still available: you can book it directly.', 'pn-tasks-manager'));
		}

		// Dedupe: one active entry per email + slot.
		$existing = self::waitlist_entries($date, $time, $shortcode_id, ['waiting', 'offered']);
		foreach ($existing as $entry_id) {
			if (strcasecmp((string) get_post_meta($entry_id, self::META_WL_EMAIL, true), $email) === 0) {
				return true;
			}
		}
		if (count($existing) >= 20) {
			return new WP_Error('waitlist_full', __('The waitlist for that slot is full.', 'pn-tasks-manager'));
		}

		$entry_id = wp_insert_post([
			'post_type' => self::WAITLIST_POST_TYPE,
			'post_status' => 'publish',
			'post_title' => sprintf(
				/* translators: 1: date, 2: time */
				__('Waitlist: %1$s at %2$s', 'pn-tasks-manager'),
				$date,
				$time
			),
		]);
		if (is_wp_error($entry_id) || !$entry_id) {
			return new WP_Error('waitlist_failed', __('Could not join the waitlist. Please try again.', 'pn-tasks-manager'));
		}
		update_post_meta($entry_id, self::META_WL_DATE, $date);
		update_post_meta($entry_id, self::META_WL_TIME, $time);
		update_post_meta($entry_id, self::META_WL_SHORTCODE, $shortcode_id);
		update_post_meta($entry_id, self::META_WL_EMAIL, $email);
		update_post_meta($entry_id, self::META_WL_NAME, $name);
		update_post_meta($entry_id, self::META_WL_STATUS, 'waiting');
		update_post_meta($entry_id, self::META_WL_CONSENT_AT, current_time('mysql'));
		do_action('pn_tasks_manager_waitlist_joined', $entry_id);
		return true;
	}

	/**
	 * Waitlist entry IDs for a slot, oldest first.
	 */
	private static function waitlist_entries($date, $time, $shortcode_id, $statuses)
	{
		$ids = get_posts([
			'post_type' => self::WAITLIST_POST_TYPE,
			'post_status' => 'publish',
			'posts_per_page' => 50,
			'fields' => 'ids',
			'orderby' => 'date',
			'order' => 'ASC',
			'meta_query' => [
				['key' => self::META_WL_DATE, 'value' => $date],
				['key' => self::META_WL_TIME, 'value' => $time],
				['key' => self::META_WL_SHORTCODE, 'value' => $shortcode_id],
				['key' => self::META_WL_STATUS, 'value' => $statuses, 'compare' => 'IN'],
			],
		]);
		return is_array($ids) ? $ids : [];
	}

	/**
	 * Active offer holds overlapping a date, as booked intervals so
	 * the offered slot shows as unavailable to everyone else. The
	 * offer holder's own booking excludes their entry by ID.
	 */
	public static function waitlist_hold_intervals($date, $exclude_entry_id = 0)
	{
		if (!self::waitlist_enabled()) {
			return [];
		}
		$ids = get_posts([
			'post_type' => self::WAITLIST_POST_TYPE,
			'post_status' => 'publish',
			'posts_per_page' => 50,
			'fields' => 'ids',
			'meta_query' => [
				['key' => self::META_WL_DATE, 'value' => $date],
				['key' => self::META_WL_STATUS, 'value' => 'offered'],
			],
		]);
		$intervals = [];
		foreach ((array) $ids as $entry_id) {
			if ((int) $entry_id === (int) $exclude_entry_id) {
				continue;
			}
			if ((int) get_post_meta($entry_id, self::META_WL_OFFER_EXPIRES, true) <= time()) {
				continue;
			}
			$start = PN_TASKS_MANAGER_Features::datetime_from_parts(
				$date,
				(string) get_post_meta($entry_id, self::META_WL_TIME, true)
			);
			if ($start === null) {
				continue;
			}
			$duration = self::slot_duration_minutes((string) get_post_meta($entry_id, self::META_WL_SHORTCODE, true));
			$intervals[] = [
				'expanded_start' => $start->getTimestamp(),
				'expanded_end' => $start->getTimestamp() + $duration * MINUTE_IN_SECONDS,
			];
		}
		return $intervals;
	}

	private static function slot_duration_minutes($shortcode_id)
	{
		$duration = (int) get_option('pn_tasks_manager_booking_duration', 60);
		if ($shortcode_id !== '') {
			$configs = get_option('pn_tasks_manager_shortcode_configs', []);
			if (is_array($configs) && isset($configs[$shortcode_id])) {
				$config = PN_TASKS_MANAGER_Shortcode_Config::get_config($shortcode_id);
				if (!empty($config['custom_slots_enabled']) && $config['custom_slots_enabled'] === '1'
					&& !empty($config['custom_duration'])) {
					$duration = (int) $config['custom_duration'];
				}
			}
		}
		return max(5, min(480, $duration > 0 ? $duration : 60));
	}

	/**
	 * Validate an offer token for a slot. Returns the entry ID or 0.
	 * The token is stored only as a SHA-256 hash.
	 */
	public static function validate_waitlist_token($token, $date, $time, $shortcode_id)
	{
		if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
			return 0;
		}
		$entries = self::waitlist_entries($date, $time, $shortcode_id, ['offered']);
		foreach ($entries as $entry_id) {
			$hash = (string) get_post_meta($entry_id, self::META_WL_TOKEN_HASH, true);
			if ($hash !== '' && hash_equals($hash, hash('sha256', $token))
				&& (int) get_post_meta($entry_id, self::META_WL_OFFER_EXPIRES, true) > time()) {
				return (int) $entry_id;
			}
		}
		return 0;
	}

	/**
	 * Mark the offer as used after a successful booking with it.
	 */
	public static function consume_waitlist_offer($appointment_id, $token)
	{
		$date = (string) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_date', true);
		$time = (string) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_start_time', true);
		$shortcode_id = (string) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_shortcode_id', true);
		$entry_id = self::validate_waitlist_token($token, $date, $time, $shortcode_id);
		if ($entry_id > 0) {
			update_post_meta($entry_id, self::META_WL_STATUS, 'booked');
			delete_post_meta($entry_id, self::META_WL_TOKEN_HASH);
			do_action('pn_tasks_manager_waitlist_booked', $entry_id, $appointment_id);
		}
	}

	public static function on_appointment_freed($appointment_id)
	{
		self::maybe_offer_waitlist(
			(string) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_date', true),
			(string) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_start_time', true),
			(string) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_shortcode_id', true)
		);
	}

	public static function capture_deleted_appointment($post_id)
	{
		if (get_post_type($post_id) === 'pn_tasks_appointment') {
			self::$pending_delete_slot = [
				(string) get_post_meta($post_id, 'pn_tasks_manager_appointment_date', true),
				(string) get_post_meta($post_id, 'pn_tasks_manager_appointment_start_time', true),
				(string) get_post_meta($post_id, 'pn_tasks_manager_appointment_shortcode_id', true),
			];
		}
	}

	public static function on_appointment_deleted($appointment_id)
	{
		if (is_array(self::$pending_delete_slot)) {
			list($date, $time, $shortcode_id) = self::$pending_delete_slot;
			self::$pending_delete_slot = null;
			self::maybe_offer_waitlist($date, $time, $shortcode_id);
		}
	}

	public static function on_appointment_saved($appointment_id)
	{
		if (wp_is_post_revision($appointment_id) || wp_is_post_autosave($appointment_id)) {
			return;
		}
		$status = (string) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_status', true);
		if ($status === 'cancelled' || $status === 'rejected') {
			self::on_appointment_freed($appointment_id);
		}
	}

	/**
	 * Offer a freed slot to the first waiting person, if the slot
	 * is actually bookable now and nobody already holds an offer
	 * for it. The offer holds the slot until it expires.
	 */
	public static function maybe_offer_waitlist($date, $time, $shortcode_id)
	{
		if (!self::waitlist_enabled() || $date === '' || $time === '') {
			return;
		}
		$slot = PN_TASKS_MANAGER_Features::datetime_from_parts($date, $time);
		if ($slot === null || $slot->getTimestamp() <= time()) {
			return;
		}
		if (!empty(self::waitlist_entries($date, $time, $shortcode_id, ['offered']))) {
			return;
		}
		$waiting = self::waitlist_entries($date, $time, $shortcode_id, ['waiting']);
		if (empty($waiting)) {
			return;
		}
		if (!PN_TASKS_MANAGER_Appointment_Availability::pn_tasks_manager_is_slot_available($date, $time, $shortcode_id, 0, (int) $waiting[0])) {
			return;
		}

		$entry_id = (int) $waiting[0];
		$expires = min(
			time() + self::waitlist_offer_hours() * HOUR_IN_SECONDS,
			$slot->getTimestamp()
		);
		if ($expires <= time()) {
			return;
		}
		$token = bin2hex(random_bytes(32));
		update_post_meta($entry_id, self::META_WL_STATUS, 'offered');
		update_post_meta($entry_id, self::META_WL_OFFER_EXPIRES, $expires);
		update_post_meta($entry_id, self::META_WL_TOKEN_HASH, hash('sha256', $token));
		// Wake up at expiry to offer the next person promptly; the
		// hourly process is the backstop.
		wp_schedule_single_event($expires + 60, self::CRON_WAITLIST);
		self::send_waitlist_offer_email($entry_id, $date, $time, $token, $expires);
		do_action('pn_tasks_manager_waitlist_offered', $entry_id);
	}

	private static function send_waitlist_offer_email($entry_id, $date, $time, $token, $expires)
	{
		if (get_option('pn_tasks_manager_emails_enabled') === 'off') {
			return;
		}
		$email = (string) get_post_meta($entry_id, self::META_WL_EMAIL, true);
		if (!is_email($email)) {
			return;
		}
		$name = (string) get_post_meta($entry_id, self::META_WL_NAME, true);
		$booking_page_id = (int) get_option('pn_tasks_manager_booking_page');
		$booking_url = $booking_page_id ? get_permalink($booking_page_id) : home_url('/');
		$offer_url = add_query_arg([
			'waitlist_token' => $token,
			'waitlist_date' => $date,
			'waitlist_time' => $time,
		], $booking_url);

		$subject = sprintf(
			/* translators: 1: date, 2: time */
			__('A slot opened up: %1$s at %2$s', 'pn-tasks-manager'),
			$date,
			$time
		);
		$expires_text = PN_TASKS_MANAGER_Features::format_timestamp(
			get_option('date_format') . ' ' . get_option('time_format'),
			$expires
		);
		$html = '<p>' . esc_html($name !== ''
			? sprintf(/* translators: %s: name */ __('Hello %s,', 'pn-tasks-manager'), $name)
			: __('Hello,', 'pn-tasks-manager')) . '</p>'
			. '<p>' . esc_html(sprintf(
				/* translators: 1: date, 2: time */
				__('Good news: the appointment slot you were waitlisted for, %1$s at %2$s, is now available. We are holding it for you until %3$s.', 'pn-tasks-manager'),
				$date,
				$time,
				$expires_text
			)) . '</p>'
			. '<p><a href="' . esc_url($offer_url) . '">' . esc_html__('Book this slot', 'pn-tasks-manager') . '</a></p>'
			. '<p>' . esc_html__('If you no longer need it, just ignore this email and the slot will be offered to the next person.', 'pn-tasks-manager') . '</p>';

		if (get_option('pn_tasks_manager_emails_enabled') === 'on'
			&& class_exists('PN_TASKS_MANAGER_Email_Service')) {
			PN_TASKS_MANAGER_Email_Service::pn_tasks_manager_send_email_with_fallback($email, $subject, $html, 'waitlist_offer');
		} else {
			// Email notifications were never configured: the offer
			// was explicitly requested by this visitor, so send it
			// directly instead of silently dropping it.
			wp_mail($email, $subject, $html, ['Content-Type: text/html; charset=UTF-8']);
		}
	}

	/**
	 * Hourly + at-offer-expiry: expire stale offers and entries
	 * whose slot has passed, then offer freed slots to the next
	 * person in line.
	 */
	public static function process_waitlist()
	{
		if (!self::waitlist_enabled()) {
			return;
		}
		$active = get_posts([
			'post_type' => self::WAITLIST_POST_TYPE,
			'post_status' => 'publish',
			'posts_per_page' => 200,
			'fields' => 'ids',
			'meta_query' => [
				['key' => self::META_WL_STATUS, 'value' => ['waiting', 'offered'], 'compare' => 'IN'],
			],
		]);
		$slots_to_offer = [];
		foreach ((array) $active as $entry_id) {
			$date = (string) get_post_meta($entry_id, self::META_WL_DATE, true);
			$time = (string) get_post_meta($entry_id, self::META_WL_TIME, true);
			$shortcode_id = (string) get_post_meta($entry_id, self::META_WL_SHORTCODE, true);
			$status = (string) get_post_meta($entry_id, self::META_WL_STATUS, true);
			$slot = PN_TASKS_MANAGER_Features::datetime_from_parts($date, $time);
			if ($slot === null || $slot->getTimestamp() <= time()) {
				update_post_meta($entry_id, self::META_WL_STATUS, 'expired');
				delete_post_meta($entry_id, self::META_WL_TOKEN_HASH);
				continue;
			}
			if ($status === 'offered'
				&& (int) get_post_meta($entry_id, self::META_WL_OFFER_EXPIRES, true) <= time()) {
				update_post_meta($entry_id, self::META_WL_STATUS, 'expired');
				delete_post_meta($entry_id, self::META_WL_TOKEN_HASH);
				$slots_to_offer[$date . '|' . $time . '|' . $shortcode_id] = [$date, $time, $shortcode_id];
			} elseif ($status === 'waiting') {
				// Also retry waiting slots: a neighbouring hold may
				// have expired, or availability changed.
				$slots_to_offer[$date . '|' . $time . '|' . $shortcode_id] = [$date, $time, $shortcode_id];
			}
		}
		foreach (array_slice($slots_to_offer, 0, 50) as $slot) {
			self::maybe_offer_waitlist($slot[0], $slot[1], $slot[2]);
		}
	}

	/**
	 * Retention: delete waitlist entries (they hold an email
	 * address) 30 days after their slot date.
	 */
	public static function cleanup_waitlist()
	{
		$cutoff = gmdate('Y-m-d', time() - 30 * DAY_IN_SECONDS);
		$old = get_posts([
			'post_type' => self::WAITLIST_POST_TYPE,
			'post_status' => 'any',
			'posts_per_page' => 200,
			'fields' => 'ids',
			'meta_query' => [
				['key' => self::META_WL_DATE, 'value' => $cutoff, 'compare' => '<', 'type' => 'DATE'],
			],
		]);
		foreach ((array) $old as $entry_id) {
			wp_delete_post($entry_id, true);
		}
	}

	// -----------------------------------------------------------------
	// PN automation trigger
	// -----------------------------------------------------------------

	/**
	 * Fire the shared PN automation hook for a created booking so
	 * PN Customers Manager / MailPN automations can react (create
	 * the customer, start a follow-up flow, ...). This is an
	 * internal hook for other plugins on the same site, so it
	 * carries the customer contact details they need.
	 */
	public static function on_appointment_created($appointment_id, $validated = [])
	{
		$context = [
			'plugin' => 'pn-tasks-manager',
			'appointment_id' => (int) $appointment_id,
			'status' => (string) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_status', true),
			'date' => (string) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_date', true),
			'start_time' => (string) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_start_time', true),
			'end_time' => (string) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_end_time', true),
			'duration' => (int) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_duration', true),
			'shortcode_id' => (string) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_shortcode_id', true),
			'customer_name' => (string) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_user_name', true),
			'customer_email' => (string) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_user_email', true),
			'customer_phone' => (string) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_user_phone', true),
			'user_id' => (int) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_user_id', true),
		];
		/**
		 * Fires when a PN suite event that automations can react to
		 * happens.
		 *
		 * @param string $event   Event name, e.g. 'booking.created'.
		 * @param array  $context Event data (see above).
		 */
		do_action('pn_automation_trigger', 'booking.created', $context);
	}

	// -----------------------------------------------------------------
	// Recurring tasks: next occurrence on completion
	// -----------------------------------------------------------------

	public static function on_task_meta_updated($meta_id, $object_id, $meta_key, $meta_value)
	{
		if ($meta_key !== 'pn_tasks_manager_task_completed' || $meta_value !== 'on') {
			return;
		}
		if (get_post_type($object_id) !== 'pn_tasks_task') {
			return;
		}
		self::maybe_generate_next_occurrence((int) $object_id);
	}

	/**
	 * Generate the next occurrence of a completed repeating task.
	 *
	 * The completed occurrence stops repeating (so neither this
	 * hook nor the legacy reset cron can resurrect or duplicate
	 * it) and the new occurrence carries the repeat settings,
	 * owners, category, parent and other task meta. Honours the
	 * repeat-until date and the optional occurrence limit
	 * (0 = no limit). Un-completing afterwards does not delete
	 * the generated occurrence.
	 *
	 * @return int New task ID, or 0 when no next occurrence is due.
	 */
	public static function maybe_generate_next_occurrence($task_id)
	{
		if (self::$generating_next) {
			return 0;
		}
		$task = get_post($task_id);
		if (!$task || $task->post_type !== 'pn_tasks_task') {
			return 0;
		}
		if (get_post_meta($task_id, 'pn_tasks_manager_task_repeat', true) !== 'on'
			|| get_post_meta($task_id, 'pn_tasks_manager_task_completed', true) !== 'on') {
			return 0;
		}
		$value = (int) get_post_meta($task_id, 'pn_tasks_manager_task_periodicity_value', true);
		$type = (string) get_post_meta($task_id, 'pn_tasks_manager_task_periodicity_type', true);
		$date = (string) get_post_meta($task_id, 'pn_tasks_manager_task_date', true);
		$time = (string) get_post_meta($task_id, 'pn_tasks_manager_task_time', true);
		if ($value < 1 || !in_array($type, ['days', 'weeks', 'months'], true)) {
			return 0;
		}
		$current = PN_TASKS_MANAGER_Features::datetime_from_parts($date, $time !== '' ? $time : '00:00');
		if ($current === null) {
			return 0;
		}

		// This occurrence is done repeating whatever happens next.
		update_post_meta($task_id, 'pn_tasks_manager_task_repeat', '');

		$occurrence = (int) get_post_meta($task_id, self::META_TASK_OCCURRENCE, true);
		$occurrence = $occurrence > 0 ? $occurrence : 1;
		$limit = (int) get_post_meta($task_id, self::META_TASK_REPEAT_LIMIT, true);
		if ($limit > 0 && $occurrence >= $limit) {
			return 0;
		}

		switch ($type) {
			case 'days':
				$next = $current->modify('+' . $value . ' days');
				break;
			case 'weeks':
				$next = $current->modify('+' . $value . ' weeks');
				break;
			default:
				$next = self::add_months_clamped($current, $value);
				break;
		}
		$until = (string) get_post_meta($task_id, 'pn_tasks_manager_task_repeat_until', true);
		if ($until !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $until)
			&& $next->format('Y-m-d') > $until) {
			return 0;
		}

		self::$generating_next = true;
		$new_id = wp_insert_post([
			'post_type' => 'pn_tasks_task',
			'post_status' => 'publish',
			'post_title' => $task->post_title,
			'post_content' => $task->post_content,
			'post_excerpt' => $task->post_excerpt,
			'post_author' => $task->post_author,
			'post_parent' => (int) $task->post_parent,
		]);
		if (is_wp_error($new_id) || !$new_id) {
			self::$generating_next = false;
			return 0;
		}

		$exclude = [
			'pn_tasks_manager_task_completed',
			'pn_tasks_manager_task_completed_at',
			'pn_tasks_manager_task_completed_by',
			'pn_tasks_manager_task_comments',
			'pn_tasks_manager_task_notified_users',
			'pn_tasks_manager_repeated_from',
			self::META_TASK_OCCURRENCE,
			self::META_TASK_RECURRENCE_OF,
		];
		foreach (get_post_meta($task_id) as $key => $values) {
			if (strpos((string) $key, 'pn_tasks_manager_') !== 0 || in_array($key, $exclude, true)) {
				continue;
			}
			update_post_meta($new_id, $key, maybe_unserialize($values[0]));
		}
		update_post_meta($new_id, 'pn_tasks_manager_task_repeat', 'on');
		update_post_meta($new_id, 'pn_tasks_manager_task_date', $next->format('Y-m-d'));
		update_post_meta($new_id, 'pn_tasks_manager_task_completed', '');
		update_post_meta($new_id, self::META_TASK_OCCURRENCE, $occurrence + 1);
		update_post_meta($new_id, self::META_TASK_RECURRENCE_OF, $task_id);

		$terms = wp_get_post_terms($task_id, 'pn_tasks_manager_task_category', ['fields' => 'ids']);
		if (is_array($terms) && !empty($terms)) {
			wp_set_post_terms($new_id, $terms, 'pn_tasks_manager_task_category', false);
		}
		self::$generating_next = false;

		do_action('pn_tasks_manager_task_recurrence_generated', $new_id, $task_id);
		return (int) $new_id;
	}

	// -----------------------------------------------------------------
	// Subtasks
	// -----------------------------------------------------------------

	public static function can_edit_task($task_id, $user_id = 0)
	{
		$user_id = $user_id > 0 ? $user_id : get_current_user_id();
		if ($user_id <= 0) {
			return false;
		}
		if (user_can($user_id, 'manage_options') || user_can($user_id, 'edit_post', $task_id)) {
			return true;
		}
		$task_class = new PN_TASKS_MANAGER_Post_Type_Task();
		$owners = array_map('intval', (array) $task_class->pn_tasks_manager_task_owners($task_id));
		return in_array($user_id, $owners, true);
	}

	/**
	 * Direct subtasks of a task, oldest first.
	 */
	public static function get_subtasks($task_id)
	{
		$ids = get_posts([
			'post_type' => 'pn_tasks_task',
			'post_status' => 'publish',
			'posts_per_page' => 100,
			'fields' => 'ids',
			'orderby' => 'date',
			'order' => 'ASC',
			'meta_query' => [
				['key' => self::META_TASK_PARENT, 'value' => (int) $task_id],
			],
		]);
		return is_array($ids) ? array_map('intval', $ids) : [];
	}

	/**
	 * @return array{total:int,done:int,percent:int}
	 */
	public static function subtask_progress($task_id)
	{
		$subtasks = self::get_subtasks($task_id);
		$done = 0;
		foreach ($subtasks as $subtask_id) {
			if (get_post_meta($subtask_id, 'pn_tasks_manager_task_completed', true) === 'on') {
				$done++;
			}
		}
		$total = count($subtasks);
		return [
			'total' => $total,
			'done' => $done,
			'percent' => $total > 0 ? (int) round($done * 100 / $total) : 0,
		];
	}

	/**
	 * Options for the parent-task select: tasks the current user
	 * can edit (admins: recent tasks), excluding the task itself
	 * and its descendants so cycles cannot be picked.
	 */
	public static function parent_task_options($task_id = 0)
	{
		static $cache = [];
		$cache_key = (int) $task_id . ':' . get_current_user_id();
		if (isset($cache[$cache_key])) {
			return $cache[$cache_key];
		}
		$options = ['' => __('No parent task', 'pn-tasks-manager')];
		$user_id = get_current_user_id();
		if ($user_id <= 0) {
			return $cache[$cache_key] = $options;
		}
		$ids = get_posts([
			'post_type' => 'pn_tasks_task',
			'post_status' => 'publish',
			'posts_per_page' => 200,
			'fields' => 'ids',
			'orderby' => 'modified',
			'order' => 'DESC',
		]);
		$excluded = $task_id > 0 ? self::descendant_ids($task_id) : [];
		$excluded[] = (int) $task_id;
		foreach ((array) $ids as $candidate_id) {
			$candidate_id = (int) $candidate_id;
			if (in_array($candidate_id, $excluded, true)) {
				continue;
			}
			if (!self::can_edit_task($candidate_id, $user_id)) {
				continue;
			}
			$title = get_the_title($candidate_id);
			$options[(string) $candidate_id] = $title !== '' ? $title : ('#' . $candidate_id);
			if (count($options) >= 101) {
				break;
			}
		}
		return $cache[$cache_key] = $options;
	}

	private static function descendant_ids($task_id, $depth = 0)
	{
		if ($depth > 10) {
			return [];
		}
		$descendants = [];
		foreach (self::get_subtasks($task_id) as $child_id) {
			$descendants[] = $child_id;
			$descendants = array_merge($descendants, self::descendant_ids($child_id, $depth + 1));
		}
		return $descendants;
	}

	/**
	 * Validate + mirror the parent meta to post_parent after a
	 * user-driven save. Invalid parents (self, cycle, not a task,
	 * no edit rights) are cleared instead of stored.
	 */
	private static function validate_task_parent($task_id)
	{
		$parent_id = (int) get_post_meta($task_id, self::META_TASK_PARENT, true);
		if ($parent_id > 0) {
			$valid = $parent_id !== (int) $task_id
				&& get_post_type($parent_id) === 'pn_tasks_task'
				&& self::can_edit_task($parent_id);
			// Cycle check: walk the parent's ancestors.
			$ancestor = $parent_id;
			for ($i = 0; $valid && $i < 10 && $ancestor > 0; $i++) {
				$ancestor = (int) get_post_meta($ancestor, self::META_TASK_PARENT, true);
				if ($ancestor === (int) $task_id) {
					$valid = false;
				}
			}
			if (!$valid) {
				$parent_id = 0;
				update_post_meta($task_id, self::META_TASK_PARENT, '');
			}
		}
		$task = get_post($task_id);
		if ($task && (int) $task->post_parent !== $parent_id) {
			global $wpdb;
			// Direct update avoids re-entering save_post handlers
			// (the meta-box handler re-reads $_POST and would save
			// the whole form again).
			$wpdb->update($wpdb->posts, ['post_parent' => $parent_id], ['ID' => (int) $task_id]);
			clean_post_cache($task_id);
		}
	}

	public static function on_task_form_save($element_id, $key_value, $form_type, $form_subtype, $post_type = '')
	{
		if ($form_type === 'post' && in_array($form_subtype, ['post_new', 'post_edit'], true)
			&& get_post_type($element_id) === 'pn_tasks_task') {
			self::validate_task_parent((int) $element_id);
		}
	}

	public static function on_task_saved($task_id)
	{
		// Only user-driven meta-box saves: cron/AI/recurrence saves
		// must not have their parent cleared for lack of a user.
		if (get_current_user_id() <= 0 || !isset($_POST[self::META_TASK_PARENT])) {
			return;
		}
		if (wp_is_post_revision($task_id) || wp_is_post_autosave($task_id)) {
			return;
		}
		self::validate_task_parent((int) $task_id);
	}

	/**
	 * Checklist with progress for the task view. Rendered only for
	 * users who can edit the parent, so subtask titles never leak
	 * to anonymous visitors of a public task.
	 */
	public static function render_subtask_checklist($task_id)
	{
		if (!self::can_edit_task($task_id)) {
			return '';
		}
		$subtasks = self::get_subtasks($task_id);
		$progress = self::subtask_progress($task_id);
		ob_start();
		?>
		<div class="pn-tasks-manager-subtasks" data-pn-tasks-manager-parent-id="<?php echo esc_attr($task_id); ?>">
			<h5 class="pn-tasks-manager-mb-10">
				<?php esc_html_e('Subtasks', 'pn-tasks-manager'); ?>
				<span class="pn-tasks-manager-subtasks-progress-text">
					<?php echo esc_html(sprintf(
						/* translators: 1: done, 2: total, 3: percent */
						__('%1$d/%2$d done (%3$d%%)', 'pn-tasks-manager'),
						$progress['done'],
						$progress['total'],
						$progress['percent']
					)); ?>
				</span>
			</h5>
			<div class="pn-tasks-manager-subtasks-progress" style="background:#e0e0e0;border-radius:4px;height:8px;margin-bottom:12px;">
				<div class="pn-tasks-manager-subtasks-progress-bar" style="background:var(--pn-tasks-manager-color-main,#b84a00);border-radius:4px;height:8px;width:<?php echo esc_attr($progress['percent']); ?>%;"></div>
			</div>
			<ul class="pn-tasks-manager-subtasks-list" style="list-style:none;padding:0;margin:0 0 12px;">
				<?php foreach ($subtasks as $subtask_id) :
					$done = get_post_meta($subtask_id, 'pn_tasks_manager_task_completed', true) === 'on';
					?>
					<li class="pn-tasks-manager-subtask" data-pn-tasks-manager-subtask-id="<?php echo esc_attr($subtask_id); ?>">
						<label>
							<input type="checkbox" class="pn-tasks-manager-subtask-toggle" <?php checked($done); ?>>
							<span<?php echo $done ? ' style="text-decoration:line-through;"' : ''; ?>><?php echo esc_html(get_the_title($subtask_id)); ?></span>
						</label>
					</li>
				<?php endforeach; ?>
			</ul>
			<div class="pn-tasks-manager-subtasks-add">
				<input type="text" class="pn-tasks-manager-subtask-title pn-tasks-manager-input" maxlength="200" aria-label="<?php esc_attr_e('Subtask title', 'pn-tasks-manager'); ?>"
					placeholder="<?php esc_attr_e('Add a subtask...', 'pn-tasks-manager'); ?>">
				<button type="button" class="pn-tasks-manager-btn pn-tasks-manager-btn-mini pn-tasks-manager-subtask-add-btn">
					<?php esc_html_e('Add', 'pn-tasks-manager'); ?>
				</button>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	private static function check_subtask_ajax()
	{
		if (!is_user_logged_in()) {
			wp_send_json_error(['message' => __('You must be logged in.', 'pn-tasks-manager')], 401);
		}
		$nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
		if (!wp_verify_nonce($nonce, 'pn-tasks-manager-nonce')) {
			wp_send_json_error(['message' => __('Security check failed.', 'pn-tasks-manager')], 403);
		}
	}

	public static function ajax_subtask_toggle()
	{
		self::check_subtask_ajax();
		$subtask_id = isset($_POST['subtask_id']) ? absint($_POST['subtask_id']) : 0;
		if (get_post_type($subtask_id) !== 'pn_tasks_task') {
			wp_send_json_error(['message' => __('Invalid subtask.', 'pn-tasks-manager')], 400);
		}
		$parent_id = (int) get_post_meta($subtask_id, self::META_TASK_PARENT, true);
		if (!self::can_edit_task($subtask_id) && !($parent_id > 0 && self::can_edit_task($parent_id))) {
			wp_send_json_error(['message' => __('You do not have permission to update this subtask.', 'pn-tasks-manager')], 403);
		}
		$done = isset($_POST['done']) && sanitize_text_field(wp_unslash($_POST['done'])) === '1';
		update_post_meta($subtask_id, 'pn_tasks_manager_task_completed', $done ? 'on' : '');
		if ($done) {
			update_post_meta($subtask_id, 'pn_tasks_manager_task_completed_at', current_time('mysql'));
			update_post_meta($subtask_id, 'pn_tasks_manager_task_completed_by', get_current_user_id());
		}
		wp_send_json_success([
			'done' => $done,
			'progress' => $parent_id > 0 ? self::subtask_progress($parent_id) : null,
		]);
	}

	public static function ajax_subtask_add()
	{
		self::check_subtask_ajax();
		$parent_id = isset($_POST['parent_id']) ? absint($_POST['parent_id']) : 0;
		$title = isset($_POST['title']) ? substr(sanitize_text_field(wp_unslash($_POST['title'])), 0, 200) : '';
		if (get_post_type($parent_id) !== 'pn_tasks_task' || $title === '') {
			wp_send_json_error(['message' => __('Invalid subtask.', 'pn-tasks-manager')], 400);
		}
		if (!self::can_edit_task($parent_id)) {
			wp_send_json_error(['message' => __('You do not have permission to add subtasks here.', 'pn-tasks-manager')], 403);
		}
		$subtask_id = wp_insert_post([
			'post_type' => 'pn_tasks_task',
			'post_status' => 'publish',
			'post_title' => $title,
			'post_author' => get_current_user_id(),
			'post_parent' => $parent_id,
		]);
		if (is_wp_error($subtask_id) || !$subtask_id) {
			wp_send_json_error(['message' => __('Could not create the subtask.', 'pn-tasks-manager')], 500);
		}
		update_post_meta($subtask_id, self::META_TASK_PARENT, $parent_id);
		$owners = get_post_meta($parent_id, 'pn_tasks_manager_task_owners', true);
		update_post_meta($subtask_id, 'pn_tasks_manager_task_owners', is_array($owners) && !empty($owners) ? $owners : [get_current_user_id()]);
		$parent_date = get_post_meta($parent_id, 'pn_tasks_manager_task_date', true);
		if ($parent_date) {
			update_post_meta($subtask_id, 'pn_tasks_manager_task_date', $parent_date);
		}
		wp_send_json_success([
			'id' => (int) $subtask_id,
			'title' => $title,
			'progress' => self::subtask_progress($parent_id),
		]);
	}

	// -----------------------------------------------------------------
	// Option sanitization + secret storage (enc:v1:, as in Features)
	// -----------------------------------------------------------------

	public static function filter_option_value($value, $old_value = null, $option = '')
	{
		if ($option === '' && is_string($old_value)) {
			$option = $old_value;
		}
		switch ($option) {
			case self::OPTION_EXT_ENABLED:
			case self::OPTION_WAITLIST_ENABLED:
				return $value === 'on' ? 'on' : 'off';
			case self::OPTION_WAITLIST_OFFER_HOURS:
				$hours = is_numeric($value) ? (int) $value : 12;
				return (string) max(1, min(72, $hours));
			case self::OPTION_EXT_CALDAV_USER:
				return substr(sanitize_text_field(is_string($value) ? $value : ''), 0, 254);
		}
		return $value;
	}

	private static function secret_encryption_available()
	{
		return function_exists('sodium_crypto_secretbox')
			&& function_exists('sodium_crypto_secretbox_open')
			&& defined('SODIUM_CRYPTO_SECRETBOX_NONCEBYTES')
			&& defined('SODIUM_CRYPTO_SECRETBOX_KEYBYTES');
	}

	private static function secret_key()
	{
		return hash('sha256', wp_salt('auth') . '|' . wp_salt('secure_auth') . '|pn-tasks-manager-external-calendar-v1', true);
	}

	private static function encrypt_secret($value)
	{
		if (!is_string($value) || $value === '' || strpos($value, self::SECRET_PREFIX) === 0) {
			return $value;
		}
		if (!self::secret_encryption_available()) {
			// Fail closed: a private calendar URL / app password is
			// never stored in plain text.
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

	public static function filter_secret_update($value, $old_value, $option)
	{
		if ($value === self::SECRET_MASK) {
			$value = $old_value;
		}
		return self::encrypt_secret(self::sanitize_secret_value($value, $option));
	}

	public static function filter_secret_add($value, $option)
	{
		if ($value === self::SECRET_MASK) {
			return '';
		}
		return self::encrypt_secret(self::sanitize_secret_value($value, $option));
	}

	/**
	 * URL secrets must be HTTPS URLs; anything else is dropped
	 * rather than stored (the sync status then reports the source
	 * as not configured).
	 */
	private static function sanitize_secret_value($value, $option)
	{
		$value = is_string($value) ? trim($value) : '';
		if ($value === '' || strpos($value, self::SECRET_PREFIX) === 0) {
			return $value;
		}
		if ($option === self::OPTION_EXT_ICAL_URL || $option === self::OPTION_EXT_CALDAV_URL) {
			// webcal:// is how some providers present the same feed.
			if (stripos($value, 'webcal://') === 0) {
				$value = 'https://' . substr($value, 9);
			}
			$parts = wp_parse_url($value);
			if (!is_array($parts) || empty($parts['host'])
				|| !isset($parts['scheme']) || strtolower($parts['scheme']) !== 'https') {
				return '';
			}
			return esc_url_raw($value);
		}
		return substr($value, 0, 512);
	}

	/**
	 * Decrypt on read, except on the settings screen where the
	 * value is masked so the private URL never reaches the HTML.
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
