<?php
/**
 * Appointment manager.
 *
 * This class handles CRUD operations for appointments.
 *
 * @link       padresenlanube.com/
 * @since      1.0.13
 * @package    PN_TASKS_MANAGER
 * @subpackage pn-tasks-manager/includes
 * @author     Padres en la Nube
 */
class PN_TASKS_MANAGER_Appointment_Manager {
	/**
	 * Create a new appointment.
	 *
	 * @param array $args Appointment data.
	 * @return int|WP_Error Appointment ID on success, WP_Error on failure.
	 */
	public static function pn_tasks_manager_create_appointment($args) {
		// Validate data
		$validated = PN_TASKS_MANAGER_Appointment_Availability::pn_tasks_manager_validate_appointment($args);

		if (is_wp_error($validated)) {
			return $validated;
		}

		// Create appointment post
		$post_title = sprintf(
			/* translators: 1: User name, 2: Date, 3: Time */
			__('Appointment: %1$s - %2$s at %3$s', 'pn-tasks-manager'),
			$validated['user_name'],
			$validated['date'],
			$validated['start_time']
		);

		$post_data = [
			'post_title'   => $post_title,
			'post_content' => $validated['description'],
			'post_type'    => 'pn_tasks_appointment',
			'post_status'  => 'publish',
		];

		$appointment_id = wp_insert_post($post_data);

		if (is_wp_error($appointment_id)) {
			return $appointment_id;
		}

		// Save metadata
		update_post_meta($appointment_id, 'pn_tasks_manager_appointment_date', $validated['date']);
		update_post_meta($appointment_id, 'pn_tasks_manager_appointment_start_time', $validated['start_time']);
		update_post_meta($appointment_id, 'pn_tasks_manager_appointment_end_time', $validated['end_time']);
		update_post_meta($appointment_id, 'pn_tasks_manager_appointment_duration', $validated['duration']);
		update_post_meta($appointment_id, 'pn_tasks_manager_appointment_user_email', $validated['user_email']);
		update_post_meta($appointment_id, 'pn_tasks_manager_appointment_user_name', $validated['user_name']);
		update_post_meta($appointment_id, 'pn_tasks_manager_appointment_user_phone', $validated['user_phone']);
		// Determine appointment status based on require_approval config
		$status = (!empty($args['require_approval']) && $args['require_approval'] === '1') ? 'pending' : 'confirmed';
		update_post_meta($appointment_id, 'pn_tasks_manager_appointment_status', $status);

		// Save WordPress user ID if logged in
		$current_user_id = get_current_user_id();
		if ($current_user_id > 0) {
			update_post_meta($appointment_id, 'pn_tasks_manager_appointment_user_id', $current_user_id);
		}

		// Store shortcode config metadata
		if (!empty($args['shortcode_id'])) {
			update_post_meta($appointment_id, 'pn_tasks_manager_appointment_shortcode_id', sanitize_text_field($args['shortcode_id']));
		}
		if (!empty($args['admin_email_override'])) {
			update_post_meta($appointment_id, 'pn_tasks_manager_appointment_admin_email_override', sanitize_email($args['admin_email_override']));
		}
		if (!empty($args['page_url'])) {
			update_post_meta($appointment_id, 'pn_tasks_manager_appointment_page_url', esc_url_raw($args['page_url']));
		}

		// Initialize email status tracking
		$email_status = [
			'request_sent' => false,
			'reminder_sent' => false,
			'cancellation_sent' => false,
		];
		update_post_meta($appointment_id, 'pn_tasks_manager_appointment_email_status', json_encode($email_status));

		// Send emails based on appointment status
		if (class_exists('PN_TASKS_MANAGER_Email_Service')) {
			if ($status === 'pending') {
				// Only send admin notification for pending appointments
				PN_TASKS_MANAGER_Email_Service::pn_tasks_manager_send_pending_notification($appointment_id);
			} else {
				// Send both admin and user emails for confirmed appointments
				PN_TASKS_MANAGER_Email_Service::pn_tasks_manager_send_request_email($appointment_id);
			}
		}

		// Schedule reminder email only for confirmed appointments
		if ($status === 'confirmed' && class_exists('PN_TASKS_MANAGER_Appointment_Reminders')) {
			PN_TASKS_MANAGER_Appointment_Reminders::pn_tasks_manager_schedule_reminder_24h($appointment_id);
		}

		do_action('pn_tasks_manager_appointment_created', $appointment_id, $validated);

		return $appointment_id;
	}

	/**
	 * Get appointment details.
	 *
	 * @param int $appointment_id Appointment ID.
	 * @return array|WP_Error Appointment data or WP_Error if not found.
	 */
	public static function pn_tasks_manager_get_appointment($appointment_id) {
		$appointment = get_post($appointment_id);

		if (!$appointment || $appointment->post_type !== 'pn_tasks_appointment') {
			return new WP_Error('not_found', __('Appointment not found.', 'pn-tasks-manager'));
		}

		$data = [
			'id'          => $appointment->ID,
			'title'       => $appointment->post_title,
			'description' => $appointment->post_content,
			'notes'       => $appointment->post_content, // Alias for description
			'date'        => get_post_meta($appointment_id, 'pn_tasks_manager_appointment_date', true),
			'start_time'  => get_post_meta($appointment_id, 'pn_tasks_manager_appointment_start_time', true),
			'end_time'    => get_post_meta($appointment_id, 'pn_tasks_manager_appointment_end_time', true),
			'duration'    => get_post_meta($appointment_id, 'pn_tasks_manager_appointment_duration', true),
			'user_email'  => get_post_meta($appointment_id, 'pn_tasks_manager_appointment_user_email', true),
			'user_name'   => get_post_meta($appointment_id, 'pn_tasks_manager_appointment_user_name', true),
			'user_phone'  => get_post_meta($appointment_id, 'pn_tasks_manager_appointment_user_phone', true),
			'user_id'     => get_post_meta($appointment_id, 'pn_tasks_manager_appointment_user_id', true),
			'status'      => get_post_meta($appointment_id, 'pn_tasks_manager_appointment_status', true),
		];

		return $data;
	}

	/**
	 * Update an appointment.
	 *
	 * @param int $appointment_id Appointment ID.
	 * @param array $args Data to update.
	 * @return bool|WP_Error True on success, WP_Error on failure.
	 */
	public static function pn_tasks_manager_update_appointment($appointment_id, $args) {
		$appointment = get_post($appointment_id);

		if (!$appointment || $appointment->post_type !== 'pn_tasks_appointment') {
			return new WP_Error('not_found', __('Appointment not found.', 'pn-tasks-manager'));
		}

		// Store old values for email notification
		$old_date = get_post_meta($appointment_id, 'pn_tasks_manager_appointment_date', true);
		$old_start_time = get_post_meta($appointment_id, 'pn_tasks_manager_appointment_start_time', true);
		$date_time_changed = false;

		// Update post if title or description changed
		if (isset($args['title']) || isset($args['description'])) {
			$post_data = ['ID' => $appointment_id];

			if (isset($args['title'])) {
				$post_data['post_title'] = sanitize_text_field($args['title']);
			}

			if (isset($args['description'])) {
				$post_data['post_content'] = sanitize_textarea_field($args['description']);
			}

			wp_update_post($post_data);
		}

		// Update metadata
		$meta_fields = [
			'date',
			'start_time',
			'end_time',
			'duration',
			'user_email',
			'user_name',
			'user_phone',
			'status',
		];

		foreach ($meta_fields as $field) {
			if (isset($args[$field])) {
				update_post_meta($appointment_id, 'pn_tasks_manager_appointment_' . $field, sanitize_text_field($args[$field]));

				// Check if date or time changed
				if ($field === 'date' && $args[$field] !== $old_date) {
					$date_time_changed = true;
				}
				if ($field === 'start_time' && $args[$field] !== $old_start_time) {
					$date_time_changed = true;
				}
			}
		}

		// Send modification notification emails
		if (class_exists('PN_TASKS_MANAGER_Email_Service')) {
			PN_TASKS_MANAGER_Email_Service::pn_tasks_manager_send_modification_email($appointment_id, $old_date, $old_start_time);
		}

		// Reschedule reminder if date/time changed
		if ($date_time_changed && class_exists('PN_TASKS_MANAGER_Appointment_Reminders')) {
			PN_TASKS_MANAGER_Appointment_Reminders::pn_tasks_manager_unschedule_reminder($appointment_id);
			PN_TASKS_MANAGER_Appointment_Reminders::pn_tasks_manager_schedule_reminder($appointment_id);
		}

		do_action('pn_tasks_manager_appointment_updated', $appointment_id, $args);

		return true;
	}

	/**
	 * Cancel an appointment.
	 *
	 * @param int $appointment_id Appointment ID.
	 * @param string $reason Cancellation reason (optional).
	 * @return bool|WP_Error True on success, WP_Error on failure.
	 */
	public static function pn_tasks_manager_cancel_appointment($appointment_id, $reason = '') {
		$appointment = get_post($appointment_id);

		if (!$appointment || $appointment->post_type !== 'pn_tasks_appointment') {
			return new WP_Error('not_found', __('Appointment not found.', 'pn-tasks-manager'));
		}

		// Update status to cancelled
		update_post_meta($appointment_id, 'pn_tasks_manager_appointment_status', 'cancelled');

		if (!empty($reason)) {
			update_post_meta($appointment_id, 'pn_tasks_manager_appointment_cancel_reason', sanitize_textarea_field($reason));
		}

		// Send cancellation email
		if (class_exists('PN_TASKS_MANAGER_Email_Service')) {
			PN_TASKS_MANAGER_Email_Service::pn_tasks_manager_send_cancellation_email($appointment_id);
		}

		// Unschedule reminder
		if (class_exists('PN_TASKS_MANAGER_Appointment_Reminders')) {
			PN_TASKS_MANAGER_Appointment_Reminders::pn_tasks_manager_unschedule_reminder($appointment_id);
		}

		do_action('pn_tasks_manager_appointment_cancelled', $appointment_id, $reason);

		return true;
	}

	/**
	 * Delete an appointment.
	 *
	 * @param int $appointment_id Appointment ID.
	 * @param bool $force_delete Whether to permanently delete (true) or trash (false).
	 * @return bool|WP_Error True on success, WP_Error on failure.
	 */
	public static function pn_tasks_manager_delete_appointment($appointment_id, $force_delete = false) {
		$appointment = get_post($appointment_id);

		if (!$appointment || $appointment->post_type !== 'pn_tasks_appointment') {
			return new WP_Error('not_found', __('Appointment not found.', 'pn-tasks-manager'));
		}

		// Unschedule reminder before deleting
		if (class_exists('PN_TASKS_MANAGER_Appointment_Reminders')) {
			PN_TASKS_MANAGER_Appointment_Reminders::pn_tasks_manager_unschedule_reminder($appointment_id);
		}

		$result = wp_delete_post($appointment_id, $force_delete);

		if (!$result) {
			return new WP_Error('delete_failed', __('Failed to delete appointment.', 'pn-tasks-manager'));
		}

		do_action('pn_tasks_manager_appointment_deleted', $appointment_id, $force_delete);

		return true;
	}

	/**
	 * Get appointments for a specific date.
	 *
	 * @param string $date Date in YYYY-MM-DD format.
	 * @param string $status Optional. Filter by status ('confirmed', 'cancelled', or 'all').
	 * @return array Array of appointment IDs.
	 */
	public static function pn_tasks_manager_get_appointments_by_date($date, $status = 'all') {
		$meta_query = [
			[
				'key'     => 'pn_tasks_manager_appointment_date',
				'value'   => $date,
				'compare' => '=',
			],
		];

		if ($status !== 'all') {
			$meta_query[] = [
				'key'     => 'pn_tasks_manager_appointment_status',
				'value'   => $status,
				'compare' => '=',
			];
		}

		$args = [
			'post_type'      => 'pn_tasks_appointment',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_query'     => $meta_query,
			'orderby'        => 'meta_value',
			'meta_key'       => 'pn_tasks_manager_appointment_start_time',
			'order'          => 'ASC',
		];

		return get_posts($args);
	}

	/**
	 * Get appointments for a date range.
	 *
	 * @param string $start_date Start date in YYYY-MM-DD format.
	 * @param string $end_date End date in YYYY-MM-DD format.
	 * @param string $status Optional. Filter by status.
	 * @return array Array of appointment IDs.
	 */
	public static function pn_tasks_manager_get_appointments_by_range($start_date, $end_date, $status = 'all') {
		$meta_query = [
			[
				'key'     => 'pn_tasks_manager_appointment_date',
				'value'   => [$start_date, $end_date],
				'compare' => 'BETWEEN',
				'type'    => 'DATE',
			],
		];

		if ($status !== 'all') {
			$meta_query[] = [
				'key'     => 'pn_tasks_manager_appointment_status',
				'value'   => $status,
				'compare' => '=',
			];
		}

		$args = [
			'post_type'      => 'pn_tasks_appointment',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_query'     => $meta_query,
			'orderby'        => 'meta_value',
			'meta_key'       => 'pn_tasks_manager_appointment_date',
			'order'          => 'ASC',
		];

		return get_posts($args);
	}

	/**
	 * Get appointments by user email.
	 *
	 * @param string $email User email address.
	 * @return array Array of appointment IDs.
	 */
	public static function pn_tasks_manager_get_appointments_by_email($email) {
		$current_user_id = get_current_user_id();

		// Build meta query - search by email OR user_id if logged in
		$meta_query = ['relation' => 'OR'];

		$meta_query[] = [
			'key'     => 'pn_tasks_manager_appointment_user_email',
			'value'   => sanitize_email($email),
			'compare' => '=',
		];

		// If user is logged in, also search by user_id
		if ($current_user_id > 0) {
			$meta_query[] = [
				'key'     => 'pn_tasks_manager_appointment_user_id',
				'value'   => $current_user_id,
				'compare' => '=',
			];
		}

		$args = [
			'post_type'      => 'pn_tasks_appointment',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_query'     => $meta_query,
			'orderby'        => 'meta_value',
			'meta_key'       => 'pn_tasks_manager_appointment_date',
			'order'          => 'DESC',
		];

		return get_posts($args);
	}

	/**
	 * Generate a secure token for appointment management links.
	 *
	 * @param int $appointment_id Appointment ID.
	 * @return string Secure token.
	 */
	public static function pn_tasks_manager_generate_appointment_token($appointment_id) {
		$secret = wp_salt('auth');
		$appointment = get_post($appointment_id);

		if (!$appointment || $appointment->post_type !== 'pn_tasks_appointment') {
			return '';
		}

		// Create token using appointment ID, email, and date
		$user_email = get_post_meta($appointment_id, 'pn_tasks_manager_appointment_user_email', true);
		$date = get_post_meta($appointment_id, 'pn_tasks_manager_appointment_date', true);

		// Validate required data exists
		if (empty($user_email) || empty($date)) {
			return '';
		}

		return hash_hmac('sha256', $appointment_id . '|' . $user_email . '|' . $date, $secret);
	}

	/**
	 * Verify appointment management token.
	 *
	 * @param int $appointment_id Appointment ID.
	 * @param string $token Token to verify.
	 * @return bool True if valid, false otherwise.
	 */
	public static function pn_tasks_manager_verify_appointment_token($appointment_id, $token) {
		if (empty($token)) {
			return false;
		}

		$expected_token = self::pn_tasks_manager_generate_appointment_token($appointment_id);

		if (empty($expected_token)) {
			return false;
		}

		return hash_equals($expected_token, $token);
	}

	/**
	 * Get appointment management URL.
	 *
	 * @param int $appointment_id Appointment ID.
	 * @param string $action Action (edit or cancel).
	 * @return string Management URL.
	 */
	public static function pn_tasks_manager_get_management_url($appointment_id, $action = 'manage') {
		$booking_page_id = get_option('pn_tasks_manager_booking_page');

		if (!$booking_page_id) {
			return '';
		}

		$token = self::pn_tasks_manager_generate_appointment_token($appointment_id);
		$url = get_permalink($booking_page_id);

		if (!$url) {
			return '';
		}

		return add_query_arg([
			'appointment_id' => $appointment_id,
			'action' => $action,
			'token' => $token
		], $url);
	}
}
