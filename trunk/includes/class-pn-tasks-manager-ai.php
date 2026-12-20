<?php
/**
 * AI & automation layer.
 *
 * Additive integration surface for AI agents and automation tools:
 * - WordPress Abilities API (when available, WordPress 6.9+).
 * - REST routes under the shared PN namespace `pn/v1`, reusing the
 *   same execute callbacks, plus ability discovery and OpenAPI.
 * - A signed outgoing webhook for `booking.created`.
 * - A virtual `/llms.txt` (registered once across the PN suite) and
 *   schema.org `Service` JSON-LD on the public booking page.
 *
 * Security model: public read (booking availability, discovery,
 * llms.txt) is on by default and never exposes personal data; every
 * write ability requires an authenticated user (WordPress Application
 * Passwords) with the real capability for the action. The whole layer
 * can be switched off with the "AI integrations" setting.
 *
 * @link       padresenlanube.com/
 * @since      1.0.83
 * @package    PN_TASKS_MANAGER
 * @subpackage pn-tasks-manager/includes
 * @author     Padres en la Nube
 */
class PN_TASKS_MANAGER_AI
{
	const OPTION_ENABLED = 'pn_tasks_manager_ai_enabled';
	const OPTION_PUBLIC_READ = 'pn_tasks_manager_ai_public_read';
	const OPTION_WEBHOOK_URL = 'pn_tasks_manager_ai_webhook_url';
	const OPTION_WEBHOOK_SECRET = 'pn_tasks_manager_ai_webhook_secret';
	const SECRET_PREFIX = 'enc:v1:';
	const SECRET_MASK = '••••••••';

	private static $abilities_registered = false;
	private static $hooks_registered = false;
	private static $category_registered = false;
	private static $rest_registered = false;
	private static $llms_txt_owned = false;

	/**
	 * Register hooks. Called once from the core plugin class.
	 */
	public static function register()
	{
		if (self::$hooks_registered) {
			return;
		}
		self::$hooks_registered = true;
		// The webhook secret stays encrypted/masked even if the AI
		// layer is switched off, so toggling the setting can never
		// leak or corrupt a stored secret.
		add_filter('pre_update_option_' . self::OPTION_WEBHOOK_SECRET, [__CLASS__, 'filter_secret_update'], 10, 3);
		add_filter('pre_add_option_' . self::OPTION_WEBHOOK_SECRET, [__CLASS__, 'filter_secret_add'], 10, 2);
		add_filter('option_' . self::OPTION_WEBHOOK_SECRET, [__CLASS__, 'filter_secret_read']);
		add_filter('pre_update_option_' . self::OPTION_WEBHOOK_URL, [__CLASS__, 'filter_webhook_url']);
		add_filter('pre_add_option_' . self::OPTION_WEBHOOK_URL, [__CLASS__, 'filter_webhook_url']);

		// Suite-wide contribution points: whichever PN plugin serves
		// the discovery index / llms.txt, this plugin's abilities and
		// llms.txt section are included through these filters.
		add_filter('pn_ai_abilities', [__CLASS__, 'filter_pn_ai_abilities']);
		add_filter('pn_ai_llms_txt_sections', [__CLASS__, 'filter_llms_txt_sections']);

		if (!self::is_enabled()) {
			return;
		}

		// WordPress Abilities API (6.9+). Registration must happen only
		// on the dedicated hooks: registering on 'init' runs before
		// wp_abilities_api_init and triggers "registered too early"
		// notices (which also dirty REST JSON responses). On WordPress
		// versions without the Abilities API these hooks never fire and
		// the pn/v1 REST discovery/OpenAPI/llms.txt paths keep working.
		add_action('wp_abilities_api_categories_init', [__CLASS__, 'register_ability_category']);
		add_action('wp_abilities_api_init', [__CLASS__, 'register_abilities']);
		add_action('init', [__CLASS__, 'register_llms_txt'], 22);
		add_action('rest_api_init', [__CLASS__, 'register_rest_routes']);
		add_action('template_redirect', [__CLASS__, 'maybe_serve_llms_txt']);
		add_action('wp_head', [__CLASS__, 'maybe_output_booking_schema'], 20);
		add_action('pn_tasks_manager_appointment_created', [__CLASS__, 'send_booking_created_webhook'], 10, 2);
	}

	/**
	 * Master switch ("AI integrations" setting). Defaults to on;
	 * only an explicit "off" disables the layer.
	 */
	public static function is_enabled()
	{
		return get_option(self::OPTION_ENABLED, 'on') !== 'off';
	}

	/**
	 * Public read switch (availability, discovery, llms.txt).
	 * Defaults to on; only an explicit "off" restricts them to
	 * authenticated users.
	 */
	public static function is_public_read_enabled()
	{
		return get_option(self::OPTION_PUBLIC_READ, 'on') !== 'off';
	}

	/**
	 * Ability definitions for this plugin, keyed by ability id.
	 *
	 * Each entry carries everything the Abilities API, the REST
	 * routes and the discovery/OpenAPI documents need, so all three
	 * surfaces stay in sync. Callbacks are stripped before anything
	 * is exposed in discovery responses.
	 *
	 * @return array
	 */
	public static function get_abilities()
	{
		return [
			'pn/task-create' => [
				'id' => 'pn/task-create',
				'label' => __('Create task', 'pn-tasks-manager'),
				'description' => __('Create a PN Tasks Manager task. Use when the user asks to add a task, to-do or assignment for themselves or their team. Returns the new task id and its stored fields. Side effects: creates the task and emails the assigned users (assignment notification). Requires an authenticated user who can create tasks.', 'pn-tasks-manager'),
				'category' => 'pn-suite',
				'plugin' => 'pn-tasks-manager',
				'public' => false,
				'readonly' => false,
				'rest_method' => 'POST',
				'rest_route' => '/tasks',
				'input_schema' => [
					'type' => 'object',
					'additionalProperties' => false,
					'required' => ['title'],
					'properties' => [
						'title' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 200, 'description' => 'Task title.'],
						'description' => ['type' => 'string', 'maxLength' => 5000, 'description' => 'Task description (plain text or basic HTML).'],
						'date' => ['type' => 'string', 'pattern' => '^\d{4}-\d{2}-\d{2}$', 'description' => 'Scheduled date, YYYY-MM-DD.'],
						'time' => ['type' => 'string', 'pattern' => '^\d{2}:\d{2}$', 'description' => 'Scheduled time, HH:MM (site timezone).'],
						'estimated_hours' => ['type' => 'number', 'minimum' => 0, 'maximum' => 1000, 'description' => 'Estimated effort in hours, e.g. 1.5.'],
						'assignee_ids' => [
							'type' => 'array',
							'items' => ['type' => 'integer', 'minimum' => 1],
							'maxItems' => 50,
							'description' => 'WordPress user IDs to assign the task to. Defaults to the current user. Assigning other users requires the edit-others capability.',
						],
						'category_id' => ['type' => 'integer', 'minimum' => 1, 'description' => 'Existing task category term ID (taxonomy pn_tasks_manager_task_category).'],
						'status' => ['type' => 'string', 'enum' => ['publish', 'draft'], 'default' => 'publish', 'description' => 'Task status. Publishing requires the publish capability.'],
					],
				],
				'output_schema' => [
					'type' => 'object',
					'properties' => [
						'task_id' => ['type' => 'integer'],
						'title' => ['type' => 'string'],
						'status' => ['type' => 'string'],
						'date' => ['type' => 'string'],
						'time' => ['type' => 'string'],
						'assignee_ids' => ['type' => 'array', 'items' => ['type' => 'integer']],
					],
				],
				'execute_callback' => [__CLASS__, 'execute_task_create'],
				'permission_callback' => [__CLASS__, 'permission_task_create'],
			],
			'pn/booking-availability' => [
				'id' => 'pn/booking-availability',
				'label' => __('Booking availability', 'pn-tasks-manager'),
				'description' => __('List free appointment slots that can still be booked. Use before offering or booking a time. Provide either "date" for one day or "start_date" and "end_date" for a range of up to 31 days. Returns only free slots (date, start and end time) in the site timezone; it never returns booked appointments or any personal data. Read-only, no side effects, rate-limited per IP.', 'pn-tasks-manager'),
				'category' => 'pn-suite',
				'plugin' => 'pn-tasks-manager',
				'public' => true,
				'readonly' => true,
				'rest_method' => 'GET',
				'rest_route' => '/booking/availability',
				'input_schema' => [
					'type' => 'object',
					'additionalProperties' => false,
					'properties' => [
						'date' => ['type' => 'string', 'pattern' => '^\d{4}-\d{2}-\d{2}$', 'description' => 'Single day to check, YYYY-MM-DD.'],
						'start_date' => ['type' => 'string', 'pattern' => '^\d{4}-\d{2}-\d{2}$', 'description' => 'First day of a range, YYYY-MM-DD (use with end_date).'],
						'end_date' => ['type' => 'string', 'pattern' => '^\d{4}-\d{2}-\d{2}$', 'description' => 'Last day of a range, YYYY-MM-DD, at most 31 days after start_date.'],
						'shortcode_id' => ['type' => 'string', 'pattern' => '^booking_[a-z0-9_]+$', 'description' => 'Optional booking instance id (per-instance schedule/duration). Unknown ids fall back to the global booking settings.'],
					],
				],
				'output_schema' => [
					'type' => 'object',
					'properties' => [
						'booking_enabled' => ['type' => 'boolean'],
						'timezone' => ['type' => 'string'],
						'duration_minutes' => ['type' => 'integer'],
						'slots' => [
							'type' => 'array',
							'items' => [
								'type' => 'object',
								'properties' => [
									'date' => ['type' => 'string'],
									'time' => ['type' => 'string'],
									'end_time' => ['type' => 'string'],
								],
							],
						],
					],
				],
				'execute_callback' => [__CLASS__, 'execute_booking_availability'],
				'permission_callback' => [__CLASS__, 'permission_booking_availability'],
			],
			'pn/booking-create' => [
				'id' => 'pn/booking-create',
				'label' => __('Create booking', 'pn-tasks-manager'),
				'description' => __('Book an appointment in a free slot (check pn/booking-availability first). Side effects: creates the appointment and sends the confirmation/request emails and reminder configured on the site; if the booking instance requires approval, the appointment is created as pending and only the admin is notified. Approval, notification addresses and schedule are resolved server-side from the saved booking configuration and cannot be set by the caller. Requires an authenticated user who can create appointments. Rate-limited like the public booking form.', 'pn-tasks-manager'),
				'category' => 'pn-suite',
				'plugin' => 'pn-tasks-manager',
				'public' => false,
				'readonly' => false,
				'rest_method' => 'POST',
				'rest_route' => '/booking',
				'input_schema' => [
					'type' => 'object',
					'additionalProperties' => false,
					'required' => ['date', 'start_time', 'name', 'email'],
					'properties' => [
						'date' => ['type' => 'string', 'pattern' => '^\d{4}-\d{2}-\d{2}$', 'description' => 'Appointment date, YYYY-MM-DD (site timezone).'],
						'start_time' => ['type' => 'string', 'pattern' => '^\d{2}:\d{2}$', 'description' => 'Slot start time, HH:MM (site timezone), as returned by pn/booking-availability.'],
						'name' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 200, 'description' => 'Name of the person the appointment is for.'],
						'email' => ['type' => 'string', 'format' => 'email', 'maxLength' => 254, 'description' => 'Email that receives the confirmation and reminder.'],
						'phone' => ['type' => 'string', 'maxLength' => 50, 'description' => 'Optional contact phone.'],
						'notes' => ['type' => 'string', 'maxLength' => 2000, 'description' => 'Optional notes for the appointment.'],
						'shortcode_id' => ['type' => 'string', 'pattern' => '^booking_[a-z0-9_]+$', 'description' => 'Optional booking instance id. Its saved configuration (approval, notifications, schedule) is applied server-side; unknown ids fall back to the global booking settings.'],
						'page_url' => ['type' => 'string', 'format' => 'uri', 'description' => 'Optional URL of the booking page on this site, stored with the appointment.'],
					],
				],
				'output_schema' => [
					'type' => 'object',
					'properties' => [
						'appointment_id' => ['type' => 'integer'],
						'status' => ['type' => 'string', 'enum' => ['confirmed', 'pending']],
						'date' => ['type' => 'string'],
						'start_time' => ['type' => 'string'],
						'end_time' => ['type' => 'string'],
						'duration_minutes' => ['type' => 'integer'],
						'next_step' => ['type' => 'string'],
					],
				],
				'execute_callback' => [__CLASS__, 'execute_booking_create'],
				'permission_callback' => [__CLASS__, 'permission_booking_create'],
			],
		];
	}

	/**
	 * Contribute this plugin's abilities to the suite registry.
	 *
	 * @param array $abilities Abilities keyed by id.
	 * @return array
	 */
	public static function filter_pn_ai_abilities($abilities)
	{
		if (!is_array($abilities)) {
			$abilities = [];
		}
		if (!self::is_enabled()) {
			return $abilities;
		}
		foreach (self::get_abilities() as $id => $ability) {
			if (!isset($abilities[$id])) {
				$abilities[$id] = $ability;
			}
		}
		return $abilities;
	}

	/**
	 * All PN abilities known on this site (this plugin + any other
	 * PN plugin contributing through the pn_ai_abilities filter).
	 *
	 * @return array
	 */
	private static function get_all_abilities()
	{
		$abilities = apply_filters('pn_ai_abilities', []);
		return is_array($abilities) ? $abilities : [];
	}

	/**
	 * Register the shared pn-suite ability category (once).
	 */
	public static function register_ability_category()
	{
		if (self::$category_registered || !function_exists('wp_register_ability_category')) {
			return;
		}
		// Another PN plugin may have registered the category first;
		// that is detected here without triggering notices.
		if ((function_exists('wp_has_ability_category') && wp_has_ability_category('pn-suite'))
			|| (function_exists('wp_get_ability_category') && wp_get_ability_category('pn-suite'))) {
			self::$category_registered = true;
			return;
		}
		$result = wp_register_ability_category('pn-suite', [
			'label' => __('PN Suite', 'pn-tasks-manager'),
			'description' => __('Abilities provided by the PN suite plugins (CRM, MailPN, UsersPN, Tasks, Cookies, Learning).', 'pn-tasks-manager'),
		]);
		if (!is_wp_error($result)) {
			self::$category_registered = true;
		}
	}

	/**
	 * Register this plugin's abilities with the Abilities API.
	 */
	public static function register_abilities()
	{
		if (self::$abilities_registered || !function_exists('wp_register_ability')) {
			return;
		}
		// The pn-suite category is registered only on
		// wp_abilities_api_categories_init (see register()).
		$all_registered = true;
		foreach (self::get_abilities() as $id => $ability) {
			if ((function_exists('wp_has_ability') && wp_has_ability($id))
				|| (function_exists('wp_get_ability') && wp_get_ability($id))) {
				continue;
			}
			$result = wp_register_ability($id, [
				'label' => $ability['label'],
				'description' => $ability['description'],
				'category' => $ability['category'],
				'input_schema' => $ability['input_schema'],
				'output_schema' => $ability['output_schema'],
				'execute_callback' => $ability['execute_callback'],
				'permission_callback' => $ability['permission_callback'],
				'meta' => [
					'show_in_rest' => true,
					'annotations' => [
						'readonly' => !empty($ability['readonly']),
						'destructive' => false,
						'idempotent' => !empty($ability['readonly']),
					],
				],
			]);
			if (is_wp_error($result)) {
				$all_registered = false;
			}
		}
		// Only mark as registered when every ability actually
		// registered, so a WP_Error never blocks a later registration.
		self::$abilities_registered = $all_registered;
	}

	// -----------------------------------------------------------------
	// Permissions
	// -----------------------------------------------------------------

	public static function permission_task_create()
	{
		return current_user_can('edit_pn_tasks_task');
	}

	public static function permission_booking_create()
	{
		return current_user_can('edit_pn_tasks_appointment');
	}

	public static function permission_booking_availability()
	{
		if (self::is_public_read_enabled()) {
			return true;
		}
		return current_user_can('read');
	}

	private static function permission_discovery()
	{
		if (self::is_public_read_enabled()) {
			return true;
		}
		return current_user_can('read');
	}

	// -----------------------------------------------------------------
	// Execute callbacks (shared by Abilities API and REST)
	// -----------------------------------------------------------------

	/**
	 * pn/task-create
	 *
	 * @param array $input Ability input.
	 * @return array|WP_Error
	 */
	public static function execute_task_create($input)
	{
		if (!is_array($input)) {
			$input = [];
		}
		if (!current_user_can('edit_pn_tasks_task')) {
			return new WP_Error('pn_ai_forbidden', __('You do not have permission to create tasks.', 'pn-tasks-manager'), ['status' => 403]);
		}

		$title = isset($input['title']) ? sanitize_text_field($input['title']) : '';
		if ($title === '') {
			return new WP_Error('pn_ai_invalid_title', __('A task title is required.', 'pn-tasks-manager'), ['status' => 400]);
		}

		$status = isset($input['status']) ? sanitize_key($input['status']) : 'publish';
		if (!in_array($status, ['publish', 'draft'], true)) {
			return new WP_Error('pn_ai_invalid_status', __('Status must be "publish" or "draft".', 'pn-tasks-manager'), ['status' => 400]);
		}
		if ($status === 'publish' && !current_user_can('publish_pn_tasks_task')) {
			return new WP_Error('pn_ai_forbidden_publish', __('You do not have permission to publish tasks; create it as a draft instead.', 'pn-tasks-manager'), ['status' => 403]);
		}

		$date = isset($input['date']) ? sanitize_text_field($input['date']) : '';
		if ($date !== '' && !self::is_valid_date($date)) {
			return new WP_Error('pn_ai_invalid_date', __('Date must be a valid YYYY-MM-DD date.', 'pn-tasks-manager'), ['status' => 400]);
		}
		$time = isset($input['time']) ? sanitize_text_field($input['time']) : '';
		if ($time !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) {
			return new WP_Error('pn_ai_invalid_time', __('Time must be HH:MM.', 'pn-tasks-manager'), ['status' => 400]);
		}

		$assignee_ids = [];
		if (!empty($input['assignee_ids']) && is_array($input['assignee_ids'])) {
			foreach ($input['assignee_ids'] as $assignee_id) {
				$assignee_id = absint($assignee_id);
				if ($assignee_id > 0 && get_userdata($assignee_id)) {
					$assignee_ids[] = $assignee_id;
				}
			}
			$assignee_ids = array_values(array_unique($assignee_ids));
			if (count($assignee_ids) !== count(array_unique(array_map('absint', $input['assignee_ids'])))) {
				return new WP_Error('pn_ai_invalid_assignee', __('One or more assignee user IDs do not exist.', 'pn-tasks-manager'), ['status' => 400]);
			}
		}
		if (empty($assignee_ids)) {
			$assignee_ids = [get_current_user_id()];
		}
		$assigns_others = array_diff($assignee_ids, [get_current_user_id()]);
		if (!empty($assigns_others) && !current_user_can('edit_others_pn_tasks_task')) {
			return new WP_Error('pn_ai_forbidden_assign', __('You do not have permission to assign tasks to other users.', 'pn-tasks-manager'), ['status' => 403]);
		}

		$category_id = isset($input['category_id']) ? absint($input['category_id']) : 0;
		if ($category_id > 0) {
			$term = get_term($category_id, 'pn_tasks_manager_task_category');
			if (!$term || is_wp_error($term)) {
				return new WP_Error('pn_ai_invalid_category', __('Task category not found.', 'pn-tasks-manager'), ['status' => 400]);
			}
			if (!current_user_can('assign_pn_tasks_task_category')) {
				return new WP_Error('pn_ai_forbidden_category', __('You do not have permission to assign task categories.', 'pn-tasks-manager'), ['status' => 403]);
			}
		}

		$task_id = wp_insert_post([
			'post_type' => 'pn_tasks_task',
			'post_status' => $status,
			'post_title' => $title,
			'post_content' => isset($input['description']) ? wp_kses_post($input['description']) : '',
			'post_author' => get_current_user_id(),
		], true);
		if (is_wp_error($task_id)) {
			return $task_id;
		}

		if ($date !== '') {
			update_post_meta($task_id, 'pn_tasks_manager_task_date', $date);
		}
		if ($time !== '') {
			update_post_meta($task_id, 'pn_tasks_manager_task_time', $time);
		}
		if (isset($input['estimated_hours']) && is_numeric($input['estimated_hours'])) {
			update_post_meta($task_id, 'pn_tasks_manager_task_estimated_hours', max(0, floatval($input['estimated_hours'])));
		}
		update_post_meta($task_id, 'pn_tasks_manager_task_owners', $assignee_ids);

		// Reuse the plugin's own post_new handling: category
		// assignment, owner default and assignment notifications.
		$key_value = [];
		if ($category_id > 0) {
			$key_value['pn_tasks_manager_task_category'] = $category_id;
		}
		do_action('pn_tasks_manager_form_save', $task_id, $key_value, 'post', 'post_new', 'pn_tasks_task');

		return [
			'task_id' => (int) $task_id,
			'title' => $title,
			'status' => $status,
			'date' => $date,
			'time' => $time,
			'assignee_ids' => array_map('intval', $assignee_ids),
		];
	}

	/**
	 * pn/booking-availability. Public-safe: free slots only.
	 *
	 * @param array $input Ability input.
	 * @return array|WP_Error
	 */
	public static function execute_booking_availability($input)
	{
		if (!is_array($input)) {
			$input = [];
		}
		if (!self::permission_booking_availability()) {
			return new WP_Error('pn_ai_forbidden', __('Booking availability is not public on this site; authenticate first.', 'pn-tasks-manager'), ['status' => 403]);
		}

		$rate_error = self::check_availability_rate_limit();
		if (is_wp_error($rate_error)) {
			return $rate_error;
		}

		$date = isset($input['date']) ? sanitize_text_field($input['date']) : '';
		$start_date = isset($input['start_date']) ? sanitize_text_field($input['start_date']) : '';
		$end_date = isset($input['end_date']) ? sanitize_text_field($input['end_date']) : '';
		$shortcode_id = isset($input['shortcode_id']) ? sanitize_key($input['shortcode_id']) : '';

		if ($date !== '') {
			$start_date = $date;
			$end_date = $date;
		}
		if ($start_date === '' || $end_date === '') {
			return new WP_Error('pn_ai_missing_date', __('Provide "date", or both "start_date" and "end_date".', 'pn-tasks-manager'), ['status' => 400]);
		}
		if (!self::is_valid_date($start_date) || !self::is_valid_date($end_date)) {
			return new WP_Error('pn_ai_invalid_date', __('Dates must be valid YYYY-MM-DD dates.', 'pn-tasks-manager'), ['status' => 400]);
		}
		$start_ts = strtotime($start_date);
		$end_ts = strtotime($end_date);
		if ($end_ts < $start_ts) {
			return new WP_Error('pn_ai_invalid_range', __('end_date must not be before start_date.', 'pn-tasks-manager'), ['status' => 400]);
		}
		if (($end_ts - $start_ts) > 30 * DAY_IN_SECONDS) {
			return new WP_Error('pn_ai_range_too_wide', __('The availability range is limited to 31 days.', 'pn-tasks-manager'), ['status' => 400]);
		}

		$duration = self::get_booking_duration($shortcode_id);
		$slots = [];
		for ($ts = $start_ts; $ts <= $end_ts; $ts = strtotime('+1 day', $ts)) {
			$day = gmdate('Y-m-d', $ts);
			$day_slots = PN_TASKS_MANAGER_Appointment_Availability::pn_tasks_manager_get_available_slots($day, $shortcode_id);
			foreach ((array) $day_slots as $slot) {
				if (empty($slot['available']) || empty($slot['time'])) {
					continue;
				}
				$slots[] = [
					'date' => $day,
					'time' => $slot['time'],
					'end_time' => gmdate('H:i', strtotime($day . ' ' . $slot['time']) + $duration * 60), // Naive local time.
				];
			}
		}

		return [
			'booking_enabled' => get_option('pn_tasks_manager_booking_enabled') === 'on',
			'timezone' => wp_timezone_string(),
			'duration_minutes' => $duration,
			'slots' => $slots,
		];
	}

	/**
	 * pn/booking-create. Booking configuration (approval,
	 * notification addresses, schedule) is resolved server-side by
	 * the appointment manager from the saved shortcode config;
	 * caller-supplied overrides are never accepted.
	 *
	 * @param array $input Ability input.
	 * @return array|WP_Error
	 */
	public static function execute_booking_create($input)
	{
		if (!is_array($input)) {
			$input = [];
		}
		if (!current_user_can('edit_pn_tasks_appointment')) {
			return new WP_Error('pn_ai_forbidden', __('You do not have permission to create bookings.', 'pn-tasks-manager'), ['status' => 403]);
		}

		$appointment_data = [
			'date' => isset($input['date']) ? sanitize_text_field($input['date']) : '',
			'start_time' => isset($input['start_time']) ? sanitize_text_field($input['start_time']) : '',
			'user_name' => isset($input['name']) ? sanitize_text_field($input['name']) : '',
			'user_email' => isset($input['email']) ? sanitize_email($input['email']) : '',
			'user_phone' => isset($input['phone']) ? sanitize_text_field($input['phone']) : '',
			'description' => isset($input['notes']) ? sanitize_textarea_field($input['notes']) : '',
			'shortcode_id' => isset($input['shortcode_id']) ? sanitize_key($input['shortcode_id']) : '',
		];

		// Same anti-abuse budget as the public booking form:
		// 5 attempts per hour per IP + email, shared transient key.
		$remote_ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
		$rate_key = 'pn_tasks_booking_' . hash('sha256', $remote_ip . '|' . strtolower($appointment_data['user_email']));
		$rate_count = (int) get_transient($rate_key);
		if ($rate_count >= 5) {
			return new WP_Error('pn_ai_rate_limited', __('Too many booking attempts. Please try again later.', 'pn-tasks-manager'), ['status' => 429]);
		}
		set_transient($rate_key, $rate_count + 1, HOUR_IN_SECONDS);

		if (!empty($input['page_url'])) {
			$page_url = esc_url_raw($input['page_url']);
			// Only store booking-page URLs from this site.
			if (wp_parse_url($page_url, PHP_URL_HOST) === wp_parse_url(home_url(), PHP_URL_HOST)) {
				$appointment_data['page_url'] = $page_url;
			}
		}

		$appointment_id = PN_TASKS_MANAGER_Appointment_Manager::pn_tasks_manager_create_appointment($appointment_data);
		if (is_wp_error($appointment_id)) {
			$appointment_id->add_data(['status' => 400]);
			return $appointment_id;
		}

		$status = get_post_meta($appointment_id, 'pn_tasks_manager_appointment_status', true);
		return [
			'appointment_id' => (int) $appointment_id,
			'status' => $status === 'pending' ? 'pending' : 'confirmed',
			'date' => get_post_meta($appointment_id, 'pn_tasks_manager_appointment_date', true),
			'start_time' => get_post_meta($appointment_id, 'pn_tasks_manager_appointment_start_time', true),
			'end_time' => get_post_meta($appointment_id, 'pn_tasks_manager_appointment_end_time', true),
			'duration_minutes' => (int) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_duration', true),
			'next_step' => $status === 'pending'
				? __('The appointment is pending approval; the admin has been notified and the visitor will be emailed once it is decided.', 'pn-tasks-manager')
				: __('The appointment is confirmed; confirmation and reminder emails follow the site email settings.', 'pn-tasks-manager'),
		];
	}

	private static function is_valid_date($date)
	{
		if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date)) {
			return false;
		}
		$parts = explode('-', $date);
		return checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0]);
	}

	/**
	 * Effective appointment duration, mirroring the availability
	 * class (per-instance custom duration wins over the global one).
	 */
	private static function get_booking_duration($shortcode_id)
	{
		if (!empty($shortcode_id)) {
			$config = PN_TASKS_MANAGER_Shortcode_Config::get_config($shortcode_id);
			if (!empty($config['custom_slots_enabled']) && $config['custom_slots_enabled'] === '1' && !empty($config['custom_duration'])) {
				return intval($config['custom_duration']);
			}
		}
		return intval(get_option('pn_tasks_manager_booking_duration', 60));
	}

	/**
	 * Rate limit for the public availability surface: transient
	 * counter per hashed IP (the raw IP is never stored).
	 *
	 * @return true|WP_Error
	 */
	private static function check_availability_rate_limit()
	{
		$limit = (int) apply_filters('pn_tasks_manager_ai_availability_rate_limit', 60);
		if ($limit <= 0) {
			return true;
		}
		$remote_ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
		$key = 'pn_ai_avail_' . hash('sha256', $remote_ip);
		$count = (int) get_transient($key);
		if ($count >= $limit) {
			return new WP_Error('pn_ai_rate_limited', __('Too many availability requests. Please try again later.', 'pn-tasks-manager'), ['status' => 429]);
		}
		set_transient($key, $count + 1, HOUR_IN_SECONDS);
		return true;
	}

	// -----------------------------------------------------------------
	// REST routes (pn/v1) + discovery + OpenAPI
	// -----------------------------------------------------------------

	/**
	 * Register REST routes. Idempotent across PN plugins: routes
	 * that already exist in the shared pn/v1 namespace (discovery,
	 * OpenAPI, or another plugin's ability route) are not
	 * registered twice.
	 */
	public static function register_rest_routes()
	{
		if (self::$rest_registered) {
			return;
		}
		self::$rest_registered = true;

		foreach (self::get_abilities() as $ability) {
			if (empty($ability['rest_route']) || self::rest_route_exists($ability['rest_route'])) {
				continue;
			}
			register_rest_route('pn/v1', $ability['rest_route'], [
				'methods' => $ability['rest_method'],
				'callback' => function ($request) use ($ability) {
					return PN_TASKS_MANAGER_AI::rest_execute($ability, $request);
				},
				'permission_callback' => function () use ($ability) {
					return PN_TASKS_MANAGER_AI::rest_permission($ability);
				},
				'args' => self::rest_args_from_schema($ability['input_schema']),
			]);
		}

		if (!self::rest_route_exists('/abilities')) {
			register_rest_route('pn/v1', '/abilities', [
				'methods' => 'GET',
				'callback' => [__CLASS__, 'rest_discovery'],
				'permission_callback' => [__CLASS__, 'rest_discovery_permission'],
			]);
		}
		if (!self::rest_route_exists('/openapi.json')) {
			register_rest_route('pn/v1', '/openapi.json', [
				'methods' => 'GET',
				'callback' => [__CLASS__, 'rest_openapi'],
				'permission_callback' => [__CLASS__, 'rest_discovery_permission'],
			]);
		}
	}

	private static function rest_route_exists($route)
	{
		$server = rest_get_server();
		if (!$server) {
			return false;
		}
		$routes = $server->get_routes('pn/v1');
		return isset($routes['/pn/v1' . $route]);
	}

	/**
	 * Convert a JSON Schema object into REST route args.
	 */
	private static function rest_args_from_schema($schema)
	{
		$args = [];
		$required = isset($schema['required']) && is_array($schema['required']) ? $schema['required'] : [];
		$properties = isset($schema['properties']) && is_array($schema['properties']) ? $schema['properties'] : [];
		foreach ($properties as $name => $property) {
			$args[$name] = array_merge($property, [
				'required' => in_array($name, $required, true),
				'validate_callback' => 'rest_validate_request_arg',
				'sanitize_callback' => 'rest_sanitize_request_arg',
			]);
		}
		return $args;
	}

	public static function rest_permission($ability)
	{
		$allowed = call_user_func($ability['permission_callback']);
		if ($allowed) {
			return true;
		}
		return new WP_Error(
			'pn_ai_forbidden',
			is_user_logged_in()
				? __('You do not have permission to use this ability.', 'pn-tasks-manager')
				: __('Authentication required. Use a WordPress Application Password.', 'pn-tasks-manager'),
			['status' => is_user_logged_in() ? 403 : 401]
		);
	}

	public static function rest_execute($ability, $request)
	{
		$params = $request->get_params();
		if (!is_array($params)) {
			$params = [];
		}
		// Only schema-declared input reaches the execute callback.
		$properties = isset($ability['input_schema']['properties']) ? $ability['input_schema']['properties'] : [];
		$input = array_intersect_key($params, $properties);
		$result = call_user_func($ability['execute_callback'], $input);
		if (is_wp_error($result)) {
			return $result;
		}
		return rest_ensure_response($result);
	}

	public static function rest_discovery_permission()
	{
		if (self::permission_discovery()) {
			return true;
		}
		return new WP_Error('pn_ai_forbidden', __('Authentication required. Use a WordPress Application Password.', 'pn-tasks-manager'), ['status' => 401]);
	}

	/**
	 * GET /wp-json/pn/v1/abilities — index of PN abilities
	 * (schemas only, no personal data).
	 */
	public static function rest_discovery()
	{
		$abilities = [];
		foreach (self::get_all_abilities() as $ability) {
			$abilities[] = self::public_ability_entry($ability);
		}
		return rest_ensure_response([
			'version' => 1,
			'namespace' => 'pn/v1',
			'authentication' => 'WordPress Application Passwords (HTTP Basic) for non-public abilities.',
			'abilities' => $abilities,
		]);
	}


	/** Canonical ability route: /pn/v1/... regardless of how a plugin declared it. */
	private static function normalize_ability_route($route) {
	  $route = '/' . ltrim((string) $route, '/');
	  if (strpos($route, '/wp-json/') === 0) {
	    $route = substr($route, strlen('/wp-json'));
	  }
	  if ($route !== '/pn/v1' && strpos($route, '/pn/v1/') !== 0) {
	    $route = '/pn/v1' . $route;
	  }
	  return $route;
	}

	private static function public_ability_entry($ability)
	{
		$entry = [
			'id' => isset($ability['id']) ? $ability['id'] : '',
			'label' => isset($ability['label']) ? $ability['label'] : '',
			'description' => isset($ability['description']) ? $ability['description'] : '',
			'category' => isset($ability['category']) ? $ability['category'] : 'pn-suite',
			'plugin' => isset($ability['plugin']) ? $ability['plugin'] : '',
			'public' => !empty($ability['public']),
			'input_schema' => isset($ability['input_schema']) ? $ability['input_schema'] : ['type' => 'object'],
			'output_schema' => isset($ability['output_schema']) ? $ability['output_schema'] : ['type' => 'object'],
		];
		if (!empty($ability['rest_route'])) {
			$entry['rest'] = [
				'method' => isset($ability['rest_method']) ? $ability['rest_method'] : 'POST',
				'route' => self::normalize_ability_route($ability['rest_route']),
				'url' => rest_url(ltrim(self::normalize_ability_route($ability['rest_route']), '/')),
			];
		}
		return $entry;
	}

	/**
	 * GET /wp-json/pn/v1/openapi.json — OpenAPI 3.0 generated
	 * from the registered PN abilities.
	 */
	public static function rest_openapi()
	{
		$paths = [];
		foreach (self::get_all_abilities() as $ability) {
			if (empty($ability['rest_route'])) {
				continue;
			}
			$method = strtolower(isset($ability['rest_method']) ? $ability['rest_method'] : 'POST');
			$operation = [
				'operationId' => str_replace(['/', '-'], '_', $ability['id']),
				'summary' => isset($ability['label']) ? $ability['label'] : $ability['id'],
				'description' => isset($ability['description']) ? $ability['description'] : '',
				'responses' => [
					'200' => [
						'description' => 'Success.',
						'content' => [
							'application/json' => [
								'schema' => isset($ability['output_schema']) ? $ability['output_schema'] : ['type' => 'object'],
							],
						],
					],
					'400' => ['description' => 'Invalid input.'],
					'401' => ['description' => 'Authentication required (Application Password).'],
					'403' => ['description' => 'Authenticated user lacks the required capability.'],
					'429' => ['description' => 'Rate limit exceeded.'],
				],
			];
			if (!empty($ability['public']) && self::is_public_read_enabled()) {
				$operation['security'] = [];
			}
			$input_schema = isset($ability['input_schema']) ? $ability['input_schema'] : ['type' => 'object'];
			if ($method === 'get') {
				$operation['parameters'] = self::openapi_parameters($input_schema);
			} else {
				$operation['requestBody'] = [
					'required' => true,
					'content' => [
						'application/json' => ['schema' => $input_schema],
					],
				];
			}
			$paths[substr(self::normalize_ability_route($ability['rest_route']), strlen('/pn/v1'))][$method] = $operation;
		}

		return rest_ensure_response([
			'openapi' => '3.0.3',
			'info' => [
				'title' => get_bloginfo('name') . ' — PN Suite API',
				'description' => 'Abilities exposed by the PN suite plugins. Non-public operations require a WordPress Application Password for a user with the capability named in each operation description.',
				'version' => defined('PN_TASKS_MANAGER_VERSION') ? PN_TASKS_MANAGER_VERSION : '1.0.0',
			],
			'servers' => [
				['url' => rest_url('pn/v1')],
			],
			'components' => [
				'securitySchemes' => [
					'applicationPasswords' => [
						'type' => 'http',
						'scheme' => 'basic',
						'description' => 'WordPress username + Application Password (Users > Profile > Application Passwords).',
					],
				],
			],
			'security' => [['applicationPasswords' => []]],
			'paths' => $paths,
		]);
	}

	private static function openapi_parameters($schema)
	{
		$parameters = [];
		$required = isset($schema['required']) && is_array($schema['required']) ? $schema['required'] : [];
		$properties = isset($schema['properties']) && is_array($schema['properties']) ? $schema['properties'] : [];
		foreach ($properties as $name => $property) {
			$description = isset($property['description']) ? $property['description'] : '';
			unset($property['description']);
			$parameters[] = [
				'name' => $name,
				'in' => 'query',
				'required' => in_array($name, $required, true),
				'description' => $description,
				'schema' => $property,
			];
		}
		return $parameters;
	}

	// -----------------------------------------------------------------
	// Signed outgoing webhook: booking.created
	// -----------------------------------------------------------------

	/**
	 * Send the booking.created webhook, if configured. The payload
	 * carries no personal data (no name, email, phone or notes);
	 * receivers fetch details through authenticated channels.
	 *
	 * @param int   $appointment_id Appointment post ID.
	 * @param array $validated      Validated appointment data (unused
	 *                              on purpose: it contains PII).
	 */
	public static function send_booking_created_webhook($appointment_id, $validated = [])
	{
		if (!self::is_enabled()) {
			return;
		}
		$url = get_option(self::OPTION_WEBHOOK_URL, '');
		$secret = get_option(self::OPTION_WEBHOOK_SECRET, '');
		if (empty($url) || empty($secret) || $secret === self::SECRET_MASK) {
			return;
		}

		$payload = [
			'version' => 1,
			'event' => 'booking.created',
			'site' => home_url(),
			'timestamp' => gmdate('c'),
			'data' => [
				'appointment_id' => (int) $appointment_id,
				'status' => get_post_meta($appointment_id, 'pn_tasks_manager_appointment_status', true),
				'date' => get_post_meta($appointment_id, 'pn_tasks_manager_appointment_date', true),
				'start_time' => get_post_meta($appointment_id, 'pn_tasks_manager_appointment_start_time', true),
				'end_time' => get_post_meta($appointment_id, 'pn_tasks_manager_appointment_end_time', true),
				'duration_minutes' => (int) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_duration', true),
				'shortcode_id' => get_post_meta($appointment_id, 'pn_tasks_manager_appointment_shortcode_id', true),
			],
		];
		/**
		 * Filter the booking.created webhook payload before signing.
		 * Site owners may add fields here; by default it contains
		 * no personal data.
		 */
		$payload = apply_filters('pn_tasks_manager_ai_webhook_payload', $payload, $appointment_id);

		$body = wp_json_encode($payload);
		if ($body === false) {
			return;
		}
		$signature = hash_hmac('sha256', $body, $secret);

		wp_remote_post($url, [
			'timeout' => 5,
			'blocking' => false,
			'headers' => [
				'Content-Type' => 'application/json',
				'X-PN-Event' => 'booking.created',
				'X-PN-Signature' => 'sha256=' . $signature,
				'User-Agent' => 'PN-Tasks-Manager/' . (defined('PN_TASKS_MANAGER_VERSION') ? PN_TASKS_MANAGER_VERSION : '1.0.0') . '; ' . home_url(),
			],
			'body' => $body,
		]);
	}

	// -----------------------------------------------------------------
	// Webhook secret storage (enc:v1: pattern, as in MailPN)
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
		return hash('sha256', wp_salt('auth') . '|' . wp_salt('secure_auth') . '|pn-tasks-manager-ai-secrets-v1', true);
	}

	private static function encrypt_secret($value)
	{
		if (!is_string($value) || $value === '' || strpos($value, self::SECRET_PREFIX) === 0) {
			return $value;
		}
		if (!self::secret_encryption_available()) {
			// Without sodium the secret is stored as entered rather
			// than breaking the settings save; it is still masked
			// in the UI and excluded from export/import.
			return $value;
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
	 * Encrypt on save. Submitting the mask (the settings form was
	 * saved without touching the field) keeps the stored secret;
	 * submitting an empty value clears it.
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
	 * value is masked so the plain secret never reaches the HTML.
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

	/**
	 * Only accept HTTPS webhook URLs (plain HTTP is allowed for
	 * localhost development endpoints).
	 */
	public static function filter_webhook_url($value)
	{
		$value = is_string($value) ? esc_url_raw(trim($value)) : '';
		if ($value === '') {
			return '';
		}
		$scheme = wp_parse_url($value, PHP_URL_SCHEME);
		$host = wp_parse_url($value, PHP_URL_HOST);
		if ($scheme === 'https') {
			return $value;
		}
		if ($scheme === 'http' && in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
			return $value;
		}
		return '';
	}

	// -----------------------------------------------------------------
	// llms.txt (registered once across the PN suite)
	// -----------------------------------------------------------------

	/**
	 * Claim the suite-wide llms.txt endpoint if no other PN plugin
	 * has. Other plugins still contribute sections through the
	 * pn_ai_llms_txt_sections filter.
	 */
	public static function register_llms_txt()
	{
		if (!empty($GLOBALS['pn_ai_llms_txt_registered'])) {
			return;
		}
		$GLOBALS['pn_ai_llms_txt_registered'] = true;
		self::$llms_txt_owned = true;
		add_rewrite_rule('^llms\.txt$', 'index.php?pn_ai_llms_txt=1', 'top');
		add_filter('query_vars', [__CLASS__, 'filter_llms_txt_query_vars']);
	}

	public static function filter_llms_txt_query_vars($query_vars)
	{
		$query_vars[] = 'pn_ai_llms_txt';
		return $query_vars;
	}

	/**
	 * Serve /llms.txt. Works through the rewrite rule and, as a
	 * fallback for sites whose rewrite rules have not been flushed
	 * since activation, by matching the request path directly.
	 */
	public static function maybe_serve_llms_txt()
	{
		$is_llms = (bool) get_query_var('pn_ai_llms_txt');
		if (!$is_llms && isset($_SERVER['REQUEST_URI'])) {
			$path = wp_parse_url(sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])), PHP_URL_PATH);
			$home_path = trim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/');
			$expected = '/' . ($home_path !== '' ? $home_path . '/' : '') . 'llms.txt';
			$is_llms = ($path === $expected);
		}
		if (!$is_llms) {
			return;
		}
		// Only the plugin that claimed the endpoint serves it; if
		// another PN plugin claimed it first, its handler runs and
		// this one stays out of the way (sections still merge).
		if (!self::$llms_txt_owned) {
			return;
		}

		if (!self::is_public_read_enabled() && !current_user_can('read')) {
			status_header(403);
			header('Content-Type: text/plain; charset=utf-8');
			echo "llms.txt is not public on this site.\n";
			exit;
		}

		$sections = apply_filters('pn_ai_llms_txt_sections', []);
		$lines = [];
		$lines[] = '# ' . wp_strip_all_tags(get_bloginfo('name'));
		$tagline = wp_strip_all_tags(get_bloginfo('description'));
		if ($tagline !== '') {
			$lines[] = '';
			$lines[] = '> ' . $tagline;
		}
		$lines[] = '';
		$lines[] = '- [Home](' . home_url('/') . ')';
		$lines[] = '- [PN abilities index](' . rest_url('pn/v1/abilities') . '): machine-readable list of PN suite abilities and their schemas.';
		$lines[] = '- [PN OpenAPI document](' . rest_url('pn/v1/openapi.json') . ')';
		foreach ((array) $sections as $section) {
			if (is_string($section) && trim($section) !== '') {
				$lines[] = '';
				$lines[] = rtrim($section);
			}
		}

		status_header(200);
		header('Content-Type: text/plain; charset=utf-8');
		echo implode("\n", $lines) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain-text llms.txt (text/plain) built from stripped site data, URLs and plugin sections; HTML escaping would corrupt the Markdown.
		exit;
	}

	/**
	 * This plugin's llms.txt section.
	 *
	 * @param array $sections Sections from other PN plugins.
	 * @return array
	 */
	public static function filter_llms_txt_sections($sections)
	{
		if (!is_array($sections)) {
			$sections = [];
		}
		if (!self::is_enabled() || !self::is_public_read_enabled()) {
			return $sections;
		}

		$lines = [];
		$lines[] = '## PN Tasks Manager (bookings, appointments and tasks)';
		$lines[] = '';
		if (get_option('pn_tasks_manager_booking_enabled') === 'on') {
			$booking_page_id = (int) get_option('pn_tasks_manager_booking_page');
			if ($booking_page_id > 0 && get_post_status($booking_page_id) === 'publish') {
				$lines[] = '- [Book an appointment](' . get_permalink($booking_page_id) . ')';
			}
			$lines[] = '- Free appointment slots (JSON, no personal data): ' . rest_url('pn/v1/booking/availability') . '?date=YYYY-MM-DD';
		}
		$lines[] = '- Abilities: pn/task-create, pn/booking-availability, pn/booking-create (see the PN abilities index for schemas).';
		$lines[] = '- Write operations require a WordPress Application Password for a user with the matching capability.';
		$sections[] = implode("\n", $lines);
		return $sections;
	}

	// -----------------------------------------------------------------
	// schema.org Service JSON-LD on the public booking page
	// -----------------------------------------------------------------

	/**
	 * Output Service structured data when the current page is the
	 * public booking page (booking shortcode/block, or the page
	 * configured in settings). Additive wp_head hook; the plugin's
	 * existing noindex setting still governs indexability.
	 */
	public static function maybe_output_booking_schema()
	{
		if (is_admin() || !self::is_enabled() || !self::is_public_read_enabled()) {
			return;
		}
		if (get_option('pn_tasks_manager_booking_enabled') !== 'on' || !is_singular()) {
			return;
		}
		$post = get_queried_object();
		if (!($post instanceof WP_Post)) {
			return;
		}
		$booking_page_id = (int) get_option('pn_tasks_manager_booking_page');
		$is_booking_page = ($booking_page_id > 0 && (int) $post->ID === $booking_page_id)
			|| has_shortcode($post->post_content, 'pn-tasks-manager-booking')
			|| has_block('pn-tasks-manager/booking', $post);
		if (!$is_booking_page) {
			return;
		}

		$url = get_permalink($post);
		$name = get_option('pn_tasks_manager_booking_welcome_title');
		if (empty($name)) {
			$name = get_the_title($post);
		}
		$description = get_option('pn_tasks_manager_booking_welcome_description');
		$description = $description ? wp_strip_all_tags($description) : wp_strip_all_tags(get_the_excerpt($post));

		$schema = [
			'@context' => 'https://schema.org',
			'@type' => 'Service',
			'name' => $name,
			'url' => $url,
			'provider' => [
				'@type' => 'Organization',
				'name' => get_bloginfo('name'),
				'url' => home_url('/'),
			],
			'potentialAction' => [
				'@type' => 'ReserveAction',
				'target' => [
					'@type' => 'EntryPoint',
					'urlTemplate' => $url,
					'actionPlatform' => [
						'http://schema.org/DesktopWebPlatform',
						'http://schema.org/MobileWebPlatform',
					],
				],
				'result' => [
					'@type' => 'Reservation',
					'name' => __('Appointment booking', 'pn-tasks-manager'),
				],
			],
		];
		if ($description !== '') {
			$schema['description'] = $description;
		}

		$opening_hours = self::opening_hours_specification();
		if (!empty($opening_hours)) {
			$schema['provider']['openingHoursSpecification'] = $opening_hours;
		}

		echo '<script type="application/ld+json">'
			. wp_json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP)
			. '</script>' . "\n";
	}

	/**
	 * Weekly booking hours from the saved timeslots config, as
	 * schema.org OpeningHoursSpecification entries.
	 *
	 * @return array
	 */
	private static function opening_hours_specification()
	{
		$timeslots = json_decode((string) get_option('pn_tasks_manager_booking_timeslots', '{}'), true);
		if (!is_array($timeslots)) {
			return [];
		}
		$days = [
			'monday' => 'Monday',
			'tuesday' => 'Tuesday',
			'wednesday' => 'Wednesday',
			'thursday' => 'Thursday',
			'friday' => 'Friday',
			'saturday' => 'Saturday',
			'sunday' => 'Sunday',
		];
		$specification = [];
		foreach ($days as $key => $day_name) {
			if (empty($timeslots[$key]['enabled'])) {
				continue;
			}
			$ranges = [];
			if (!empty($timeslots[$key]['time_slots']) && is_array($timeslots[$key]['time_slots'])) {
				$ranges = $timeslots[$key]['time_slots'];
			} elseif (!empty($timeslots[$key]['start']) && !empty($timeslots[$key]['end'])) {
				$ranges = [['start' => $timeslots[$key]['start'], 'end' => $timeslots[$key]['end']]];
			}
			foreach ($ranges as $range) {
				if (empty($range['start']) || empty($range['end'])) {
					continue;
				}
				$specification[] = [
					'@type' => 'OpeningHoursSpecification',
					'dayOfWeek' => 'https://schema.org/' . $day_name,
					'opens' => $range['start'],
					'closes' => $range['end'],
				];
			}
		}
		return $specification;
	}
}
