<?php
/**
 * Email service with fallback support.
 *
 * This class handles email sending with fallback from MailPN to wp_mail().
 *
 * @link       padresenlanube.com/
 * @since      1.0.13
 * @package    PN_TASKS_MANAGER
 * @subpackage pn-tasks-manager/includes
 * @author     Padres en la Nube
 */
class PN_TASKS_MANAGER_Email_Service {
	/**
	 * Send email with automatic fallback.
	 *
	 * @param string $to Email recipient (email address or user ID).
	 * @param string $subject Email subject.
	 * @param string $html_content HTML email content.
	 * @param string $email_type Type of email for tracking.
	 * @return bool True on success, false on failure.
	 */
	public static function pn_tasks_manager_send_email_with_fallback($to, $subject, $html_content, $email_type = 'general') {
		// Check if emails are globally enabled
		if (get_option('pn_tasks_manager_emails_enabled') !== 'on') {
			return false;
		}

		$sent = false;

		// Try MailPN first
		if (class_exists('MAILPN_Mailing')) {
			$sent = self::pn_tasks_manager_send_via_mailpn($to, $subject, $html_content);
		}

		// Fallback to wp_mail if MailPN failed or is not available
		if (!$sent) {
			$sent = self::pn_tasks_manager_send_via_wp_mail($to, $subject, $html_content);
		}

		return $sent;
	}

	/**
	 * Send email via MailPN.
	 *
	 * @param string $to Email recipient.
	 * @param string $subject Email subject.
	 * @param string $html_content HTML email content.
	 * @return bool True on success, false on failure.
	 */
	private static function pn_tasks_manager_send_via_mailpn($to, $subject, $html_content) {
		try {
			$mailing = new MAILPN_Mailing();
			$mailing->mailpn_sender([
				'mailpn_user_to' => $to,
				'mailpn_type' => 'email_coded',
				'mailpn_subject' => $subject,
			], $html_content);
			return true;
		} catch (Exception $e) {
			return false;
		}
	}

	/**
	 * Send email via wp_mail().
	 *
	 * @param string $to Email recipient.
	 * @param string $subject Email subject.
	 * @param string $html_content HTML email content.
	 * @return bool True on success, false on failure.
	 */
	private static function pn_tasks_manager_send_via_wp_mail($to, $subject, $html_content) {
		// Convert user ID to email if needed
		if (is_numeric($to)) {
			$user = get_user_by('id', $to);
			if ($user) {
				$to = $user->user_email;
			}
		}

		if (!is_email($to)) {
			return false;
		}

		$headers = [
			'Content-Type: text/html; charset=UTF-8',
			'From: ' . get_bloginfo('name') . ' <' . get_option('admin_email') . '>',
		];

		return wp_mail($to, $subject, $html_content, $headers);
	}

	/**
	 * Track email sending status in appointment metadata.
	 *
	 * @param int $appointment_id Appointment ID.
	 * @param string $email_type Type of email ('request', 'reminder', 'cancellation').
	 * @return bool True on success.
	 */
	public static function pn_tasks_manager_track_email($appointment_id, $email_type) {
		$email_status_json = get_post_meta($appointment_id, 'pn_tasks_manager_appointment_email_status', true);
		$email_status = !empty($email_status_json) ? json_decode($email_status_json, true) : [];

		$email_status[$email_type . '_sent'] = true;
		$email_status[$email_type . '_timestamp'] = current_time('timestamp');

		update_post_meta($appointment_id, 'pn_tasks_manager_appointment_email_status', json_encode($email_status));

		return true;
	}

	/**
	 * Check if email has already been sent.
	 *
	 * @param int $appointment_id Appointment ID.
	 * @param string $email_type Type of email to check.
	 * @return bool True if already sent, false otherwise.
	 */
	public static function pn_tasks_manager_email_already_sent($appointment_id, $email_type) {
		$email_status_json = get_post_meta($appointment_id, 'pn_tasks_manager_appointment_email_status', true);
		$email_status = !empty($email_status_json) ? json_decode($email_status_json, true) : [];

		return isset($email_status[$email_type . '_sent']) && $email_status[$email_type . '_sent'] === true;
	}

	/**
	 * Send appointment request email to admin and confirmation to user.
	 *
	 * @param int $appointment_id Appointment ID.
	 * @return bool True on success, false on failure.
	 */
	public static function pn_tasks_manager_send_request_email($appointment_id) {
		// Check if this email type is enabled
		if (get_option('pn_tasks_manager_email_appointment_request_enabled') !== 'on') {
			return false;
		}

		// Prevent duplicate emails
		if (self::pn_tasks_manager_email_already_sent($appointment_id, 'request')) {
			return false;
		}

		$appointment = PN_TASKS_MANAGER_Appointment_Manager::pn_tasks_manager_get_appointment($appointment_id);

		if (is_wp_error($appointment)) {
			return false;
		}

		// Get admin email
		$admin_email = get_option('pn_tasks_manager_appointment_admin_email', get_option('admin_email'));

		// Generate email content for admin
		$admin_subject = sprintf(
			/* translators: %s: User name */
			__('New Appointment Request from %s', 'pn-tasks-manager'),
			$appointment['user_name']
		);

		$admin_content = PN_TASKS_MANAGER_Email_Templates::pn_tasks_manager_render_template('appointment-request', $appointment);

		// Send email to admin
		$sent_admin = self::pn_tasks_manager_send_email_with_fallback($admin_email, $admin_subject, $admin_content, 'appointment_request');

		// Generate email content for user (confirmation)
		$user_subject = __('Appointment Confirmation', 'pn-tasks-manager');
		$user_content = PN_TASKS_MANAGER_Email_Templates::pn_tasks_manager_render_template('appointment-confirmation', $appointment);

		// Send confirmation email to user
		$sent_user = self::pn_tasks_manager_send_email_with_fallback($appointment['user_email'], $user_subject, $user_content, 'appointment_confirmation');

		// Track email if at least one was sent
		if ($sent_admin || $sent_user) {
			self::pn_tasks_manager_track_email($appointment_id, 'request');
		}

		return ($sent_admin && $sent_user);
	}

	/**
	 * Send reminder email to user.
	 *
	 * @param int $appointment_id Appointment ID.
	 * @return bool True on success, false on failure.
	 */
	public static function pn_tasks_manager_send_reminder_email($appointment_id) {
		// Check if this email type is enabled
		if (get_option('pn_tasks_manager_email_reminder_24h_enabled') !== 'on') {
			return false;
		}

		// Prevent duplicate emails
		if (self::pn_tasks_manager_email_already_sent($appointment_id, 'reminder')) {
			return false;
		}

		$appointment = PN_TASKS_MANAGER_Appointment_Manager::pn_tasks_manager_get_appointment($appointment_id);

		if (is_wp_error($appointment)) {
			return false;
		}

		// Only send reminder if appointment is confirmed
		if ($appointment['status'] !== 'confirmed') {
			return false;
		}

		$subject = sprintf(
			/* translators: %s: Date and time */
			__('Reminder: Your Appointment Tomorrow at %s', 'pn-tasks-manager'),
			$appointment['start_time']
		);

		$content = PN_TASKS_MANAGER_Email_Templates::pn_tasks_manager_render_template('reminder-24h', $appointment);

		$sent = self::pn_tasks_manager_send_email_with_fallback($appointment['user_email'], $subject, $content, 'appointment_reminder');

		if ($sent) {
			self::pn_tasks_manager_track_email($appointment_id, 'reminder');
			update_post_meta($appointment_id, 'pn_tasks_manager_appointment_reminder_sent', current_time('timestamp'));
		}

		return $sent;
	}

	/**
	 * Send cancellation email to user and admin.
	 *
	 * @param int $appointment_id Appointment ID.
	 * @return bool True on success, false on failure.
	 */
	public static function pn_tasks_manager_send_cancellation_email($appointment_id) {
		// Check if this email type is enabled
		if (get_option('pn_tasks_manager_email_cancellation_enabled') !== 'on') {
			return false;
		}

		// Prevent duplicate emails
		if (self::pn_tasks_manager_email_already_sent($appointment_id, 'cancellation')) {
			return false;
		}

		$appointment = PN_TASKS_MANAGER_Appointment_Manager::pn_tasks_manager_get_appointment($appointment_id);

		if (is_wp_error($appointment)) {
			return false;
		}

		$subject = __('Appointment Cancelled', 'pn-tasks-manager');
		$content = PN_TASKS_MANAGER_Email_Templates::pn_tasks_manager_render_template('cancellation', $appointment);

		// Send to user
		$sent_user = self::pn_tasks_manager_send_email_with_fallback($appointment['user_email'], $subject, $content, 'appointment_cancellation');

		// Send to admin
		$admin_email = get_option('pn_tasks_manager_appointment_admin_email', get_option('admin_email'));
		$sent_admin = self::pn_tasks_manager_send_email_with_fallback($admin_email, $subject, $content, 'appointment_cancellation');

		if ($sent_user || $sent_admin) {
			self::pn_tasks_manager_track_email($appointment_id, 'cancellation');
		}

		return ($sent_user && $sent_admin);
	}

	/**
	 * Send appointment modification notification email.
	 *
	 * @param int $appointment_id Appointment ID.
	 * @param string $old_date Old date (optional).
	 * @param string $old_start_time Old start time (optional).
	 * @return bool True if emails sent successfully.
	 */
	public static function pn_tasks_manager_send_modification_email($appointment_id, $old_date = '', $old_start_time = '') {
		$appointment = PN_TASKS_MANAGER_Appointment_Manager::pn_tasks_manager_get_appointment($appointment_id);

		if (is_wp_error($appointment)) {
			return false;
		}

		// Add old values to appointment data for template
		$appointment['old_date'] = $old_date;
		$appointment['old_start_time'] = $old_start_time;

		$subject = __('Appointment Modified', 'pn-tasks-manager');
		$content = PN_TASKS_MANAGER_Email_Templates::pn_tasks_manager_render_template('appointment-modified', $appointment);

		// Send to user
		$sent_user = self::pn_tasks_manager_send_email_with_fallback($appointment['user_email'], $subject, $content, 'appointment_modification');

		// Send to admin
		$admin_email = get_option('pn_tasks_manager_appointment_admin_email', get_option('admin_email'));
		$sent_admin = self::pn_tasks_manager_send_email_with_fallback($admin_email, $subject, $content, 'appointment_modification');

		return ($sent_user && $sent_admin);
	}

	/**
	 * Send pending appointment notification to admin only.
	 *
	 * @param int $appointment_id Appointment ID.
	 * @return bool True on success, false on failure.
	 */
	public static function pn_tasks_manager_send_pending_notification($appointment_id) {
		$appointment = PN_TASKS_MANAGER_Appointment_Manager::pn_tasks_manager_get_appointment($appointment_id);

		if (is_wp_error($appointment)) {
			return false;
		}

		// Use custom admin email if set, otherwise default
		$admin_email_override = get_post_meta($appointment_id, 'pn_tasks_manager_appointment_admin_email_override', true);
		$admin_email = !empty($admin_email_override) ? $admin_email_override : get_option('pn_tasks_manager_appointment_admin_email', get_option('admin_email'));

		$admin_subject = sprintf(
			/* translators: %s: User name */
			__('New Appointment Request (Pending Approval) from %s', 'pn-tasks-manager'),
			$appointment['user_name']
		);

		$admin_content = PN_TASKS_MANAGER_Email_Templates::pn_tasks_manager_render_template('appointment-pending', $appointment);

		$sent = self::pn_tasks_manager_send_email_with_fallback($admin_email, $admin_subject, $admin_content, 'appointment_pending');

		if ($sent) {
			self::pn_tasks_manager_track_email($appointment_id, 'pending');
		}

		return $sent;
	}

	/**
	 * Send approval confirmation email to user.
	 *
	 * @param int $appointment_id Appointment ID.
	 * @return bool True on success, false on failure.
	 */
	public static function pn_tasks_manager_send_approval_email($appointment_id) {
		$appointment = PN_TASKS_MANAGER_Appointment_Manager::pn_tasks_manager_get_appointment($appointment_id);

		if (is_wp_error($appointment)) {
			return false;
		}

		$subject = __('Your Appointment Has Been Approved', 'pn-tasks-manager');
		$content = PN_TASKS_MANAGER_Email_Templates::pn_tasks_manager_render_template('appointment-approved', $appointment);

		$sent = self::pn_tasks_manager_send_email_with_fallback($appointment['user_email'], $subject, $content, 'appointment_approved');

		if ($sent) {
			self::pn_tasks_manager_track_email($appointment_id, 'approved');
		}

		return $sent;
	}

	/**
	 * Send rejection notification email to user.
	 *
	 * @param int $appointment_id Appointment ID.
	 * @return bool True on success, false on failure.
	 */
	public static function pn_tasks_manager_send_rejection_email($appointment_id) {
		$appointment = PN_TASKS_MANAGER_Appointment_Manager::pn_tasks_manager_get_appointment($appointment_id);

		if (is_wp_error($appointment)) {
			return false;
		}

		$subject = __('Appointment Not Approved', 'pn-tasks-manager');
		$content = PN_TASKS_MANAGER_Email_Templates::pn_tasks_manager_render_template('appointment-rejected', $appointment);

		$sent = self::pn_tasks_manager_send_email_with_fallback($appointment['user_email'], $subject, $content, 'appointment_rejected');

		if ($sent) {
			self::pn_tasks_manager_track_email($appointment_id, 'rejected');
		}

		return $sent;
	}
}
