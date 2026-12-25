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
		// Booking configuration is resolved server-side from the saved
		// shortcode config, never trusted from the caller/request.
		$shortcode_id = !empty($args['shortcode_id']) ? sanitize_key($args['shortcode_id']) : '';
		$configs = get_option('pn_tasks_manager_shortcode_configs', []);
		$config = ($shortcode_id && is_array($configs) && isset($configs[$shortcode_id]))
			? PN_TASKS_MANAGER_Shortcode_Config::get_config($shortcode_id)
			: null;
		$args['shortcode_id'] = $config ? $shortcode_id : '';
		$args['require_approval'] = $config['require_approval'] ?? '';
		$args['notify_admin_email'] = $config['notify_admin_email'] ?? '';
		$args['admin_email_override'] = $config['admin_email'] ?? '';
		$args['owner_user_id'] = absint($config['owner_user_id'] ?? 0);
		$args['intake_enabled'] = !empty($config['intake_enabled']);
		if ($args['owner_user_id'] > 0 && empty($args['admin_email_override'])) {
			$owner = get_userdata($args['owner_user_id']);
			if ($owner) { $args['admin_email_override'] = $owner->user_email; }
		}
		if ($args['intake_enabled']) {
			$intake = is_array($args['intake'] ?? null) ? $args['intake'] : [];
			$age_ranges = ['20-30','30-40','40-50','50-60','60-70','70-80','80+'];
			if (!in_array($intake['age_range'] ?? '', $age_ranges, true)
				|| trim((string) ($intake['occupation'] ?? '')) === ''
				|| trim((string) ($intake['reason'] ?? '')) === ''
				|| trim((string) ($intake['goal'] ?? '')) === ''
				|| ($intake['consent'] ?? '') !== 'yes') {
				return new WP_Error('intake_required', __('Please complete the pre-session form and accept that your therapist may read your answers.', 'pn-tasks-manager'));
			}
		}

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
		update_post_meta($appointment_id, 'pn_tasks_manager_appointment_whatsapp_opt_in', $validated['whatsapp_opt_in']);
		// Determine appointment status based on require_approval config.
		// A paid booking starts as payment_pending: the slot is held
		// while the visitor pays in WooCommerce, and confirmation
		// (emails, reminders, video link) waits for the paid order.
		if (!empty($args['payment_required'])) {
			$status = 'payment_pending';
		} else {
			$status = (!empty($args['require_approval']) && $args['require_approval'] === '1') ? 'pending' : 'confirmed';
		}
		update_post_meta($appointment_id, 'pn_tasks_manager_appointment_status', $status);
		if (!empty($args['owner_user_id'])) {
			update_post_meta($appointment_id, 'pn_tasks_manager_appointment_owner_user_id', absint($args['owner_user_id']));
		}
		if (!empty($args['intake_enabled']) && is_array($args['intake'] ?? null)) {
			$intake = $args['intake'];
			update_post_meta($appointment_id, 'pn_tasks_manager_intake_age_range', sanitize_text_field($intake['age_range']));
			update_post_meta($appointment_id, 'pn_tasks_manager_intake_occupation', substr(sanitize_text_field($intake['occupation']), 0, 120));
			update_post_meta($appointment_id, 'pn_tasks_manager_intake_reason', substr(sanitize_textarea_field($intake['reason']), 0, 2000));
			update_post_meta($appointment_id, 'pn_tasks_manager_intake_goal', substr(sanitize_textarea_field($intake['goal']), 0, 2000));
			update_post_meta($appointment_id, 'pn_tasks_manager_intake_consent_at', current_time('mysql'));
		}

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

		// Generate the video-call link at confirmation time, before
		// the confirmation email goes out.
		if ($status === 'confirmed' && class_exists('PN_TASKS_MANAGER_Features')) {
			PN_TASKS_MANAGER_Features::ensure_video_link($appointment_id);
		}

		// Send emails based on appointment status (payment_pending
		// gets its own payment email from the WooCommerce layer)
		if ($status !== 'payment_pending' && class_exists('PN_TASKS_MANAGER_Email_Service')) {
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

		// Schedule the WhatsApp reminder (no-op unless the Cloud
		// API is configured and the client opted in).
		if ($status === 'confirmed' && class_exists('PN_TASKS_MANAGER_Features')) {
			PN_TASKS_MANAGER_Features::schedule_whatsapp_reminder($appointment_id);
		}

		// If this booking used a waitlist offer, mark it as used.
		if (!empty($args['waitlist_token']) && class_exists('PN_TASKS_MANAGER_Phase2')) {
			PN_TASKS_MANAGER_Phase2::consume_waitlist_offer($appointment_id, sanitize_text_field($args['waitlist_token']));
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
			'whatsapp_opt_in' => get_post_meta($appointment_id, 'pn_tasks_manager_appointment_whatsapp_opt_in', true),
			// Video link, wa.me fallback and token-protected ICS.
			// This array is only returned to authorized callers
			// (management token, owner, admin) and email templates.
			'video_url'   => class_exists('PN_TASKS_MANAGER_Features') ? PN_TASKS_MANAGER_Features::get_video_url($appointment_id) : '',
			'whatsapp_url' => class_exists('PN_TASKS_MANAGER_Features') ? PN_TASKS_MANAGER_Features::get_whatsapp_fallback_url($appointment_id) : '',
			'ics_url'     => class_exists('PN_TASKS_MANAGER_Features') ? PN_TASKS_MANAGER_Features::get_appointment_ics_url($appointment_id) : '',
			'owner_user_id' => (int) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_owner_user_id', true),
		];
		// Intake answers are sensitive: only admins and the calendar
		// owner (therapist) ever receive them, never the client token.
		if (current_user_can('manage_options') || ($data['owner_user_id'] > 0 && get_current_user_id() === $data['owner_user_id'])) {
			$data['intake'] = [
				'age_range' => get_post_meta($appointment_id, 'pn_tasks_manager_intake_age_range', true),
				'occupation' => get_post_meta($appointment_id, 'pn_tasks_manager_intake_occupation', true),
				'reason' => get_post_meta($appointment_id, 'pn_tasks_manager_intake_reason', true),
				'goal' => get_post_meta($appointment_id, 'pn_tasks_manager_intake_goal', true),
				'consent_at' => get_post_meta($appointment_id, 'pn_tasks_manager_intake_consent_at', true),
			];
		}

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

		// A reschedule must land on a bookable slot: same server-side
		// rules as a new booking (buffers, minimum notice, maximum
		// advance), resolved from the instance this appointment was
		// booked through, ignoring the appointment itself. Editing
		// only contact details never re-validates the slot.
		$new_date = isset($args['date']) ? sanitize_text_field($args['date']) : $old_date;
		$new_start_time = isset($args['start_time']) ? sanitize_text_field($args['start_time']) : $old_start_time;
		if ($new_date !== $old_date || $new_start_time !== $old_start_time) {
			$shortcode_id = (string) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_shortcode_id', true);
			$rules = PN_TASKS_MANAGER_Features::resolve_booking_rules($shortcode_id);
			$slot_datetime = PN_TASKS_MANAGER_Features::datetime_from_parts($new_date, $new_start_time);
			if ($slot_datetime === null) {
				return new WP_Error('validation_error', __('Invalid date or time.', 'pn-tasks-manager'));
			}
			if ($rules['min_notice_hours'] > 0
				&& $slot_datetime->getTimestamp() < time() + $rules['min_notice_hours'] * HOUR_IN_SECONDS) {
				return new WP_Error('validation_error', sprintf(
					/* translators: %d: Hours */
					__('Appointments must be booked at least %d hours in advance.', 'pn-tasks-manager'),
					$rules['min_notice_hours']
				));
			}
			if ($rules['max_advance_days'] > 0) {
				$last_bookable = gmdate('Y-m-d', strtotime(current_time('Y-m-d') . ' +' . $rules['max_advance_days'] . ' days'));
				if ($new_date > $last_bookable) {
					return new WP_Error('validation_error', sprintf(
						/* translators: %d: Days */
						__('Appointments can be booked at most %d days in advance.', 'pn-tasks-manager'),
						$rules['max_advance_days']
					));
				}
			}
			if (!PN_TASKS_MANAGER_Appointment_Availability::pn_tasks_manager_is_slot_available($new_date, $new_start_time, $shortcode_id, $appointment_id)) {
				return new WP_Error('validation_error', __('The selected time slot is not available.', 'pn-tasks-manager'));
			}

			// Keep the end time in sync with the new start time.
			if (!isset($args['end_time'])) {
				$duration = (int) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_duration', true);
				if ($duration <= 0) {
					$duration = intval(get_option('pn_tasks_manager_booking_duration', 60));
				}
				$args['end_time'] = $slot_datetime->modify('+' . $duration . ' minutes')->format('H:i');
			}
		}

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
			'whatsapp_opt_in',
			'status',
		];

		foreach ($meta_fields as $field) {
			if (isset($args[$field])) {
				$value = sanitize_text_field($args[$field]);
				if ($field === 'whatsapp_opt_in') {
					$value = $value === 'yes' ? 'yes' : '';
				}
				update_post_meta($appointment_id, 'pn_tasks_manager_appointment_' . $field, $value);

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
			PN_TASKS_MANAGER_Appointment_Reminders::pn_tasks_manager_reschedule_reminder($appointment_id);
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

		// Create token using appointment ID, email, date and start time.
		// The start time joined the signed payload in 1.0.155, so
		// rescheduling only the time now invalidates previously sent
		// management links — and, as a one-off consequence of the
		// payload change, management links sent before 1.0.155 no
		// longer verify; affected clients receive a fresh link with
		// their next appointment email.
		$user_email = get_post_meta($appointment_id, 'pn_tasks_manager_appointment_user_email', true);
		$date = get_post_meta($appointment_id, 'pn_tasks_manager_appointment_date', true);
		$start_time = get_post_meta($appointment_id, 'pn_tasks_manager_appointment_start_time', true);

		// Validate required data exists
		if (empty($user_email) || empty($date) || empty($start_time)) {
			return '';
		}

		return hash_hmac('sha256', $appointment_id . '|' . $user_email . '|' . $date . '|' . $start_time, $secret);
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

		if (empty($expected_token) || !hash_equals($expected_token, $token)) {
			return false;
		}

		// Management links expire 7 days after the appointment date.
		// The date is part of the signed token payload, so the expiry
		// cannot be extended by tampering with the link. Rescheduling
		// sends a fresh link in the modification email.
		$date = get_post_meta($appointment_id, 'pn_tasks_manager_appointment_date', true);
		$expiry = $date ? strtotime($date . ' 23:59:59 +7 days') : false;
		if (!$expiry || time() > $expiry) {
			return false;
		}

		return true;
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
