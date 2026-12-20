<?php
/**
 * Appointment reminders management.
 *
 * This class handles scheduling and execution of appointment reminder emails via WP Cron.
 *
 * @link       padresenlanube.com/
 * @since      1.0.13
 * @package    PN_TASKS_MANAGER
 * @subpackage pn-tasks-manager/includes
 * @author     Padres en la Nube
 */
class PN_TASKS_MANAGER_Appointment_Reminders {
	/**
	 * Schedule reminder email for 24h before appointment.
	 *
	 * @param int $appointment_id Appointment ID.
	 * @return bool|WP_Error True on success, WP_Error on failure.
	 */
	public static function pn_tasks_manager_schedule_reminder_24h($appointment_id) {
		$appointment = PN_TASKS_MANAGER_Appointment_Manager::pn_tasks_manager_get_appointment($appointment_id);

		if (is_wp_error($appointment)) {
			return $appointment;
		}

		// Check if reminders are enabled
		if (get_option('pn_tasks_manager_email_reminder_24h_enabled') !== 'on') {
			return false;
		}

		// Calculate reminder time (get hours from settings, default 24h)
		$reminder_hours = intval(get_option('pn_tasks_manager_booking_reminder_hours', 24));
		$reminder_seconds = $reminder_hours * HOUR_IN_SECONDS;

		// Get appointment datetime in the site timezone, as a true
		// Unix timestamp for WP Cron (strtotime() + current_time()
		// mixed server/site offsets and shifted the reminder).
		$appointment_datetime = class_exists('PN_TASKS_MANAGER_Features')
			? PN_TASKS_MANAGER_Features::datetime_from_parts($appointment['date'], $appointment['start_time'])
			: null;
		if ($appointment_datetime === null) {
			return false;
		}
		$reminder_time = $appointment_datetime->getTimestamp() - $reminder_seconds;

		// Don't schedule if reminder time is in the past
		if ($reminder_time < time()) {
			return false;
		}

		// Unschedule any existing reminder for this appointment
		self::pn_tasks_manager_unschedule_reminder($appointment_id);

		// Schedule new reminder
		$scheduled = wp_schedule_single_event(
			$reminder_time,
			'pn_tasks_manager_send_appointment_reminder',
			[$appointment_id]
		);

		if ($scheduled === false) {
			return new WP_Error('schedule_failed', __('Failed to schedule reminder.', 'pn-tasks-manager'));
		}

		// Save scheduled time in metadata
		update_post_meta($appointment_id, 'pn_tasks_manager_appointment_reminder_scheduled', $reminder_time);

		return true;
	}

	/**
	 * Execute reminder email sending (called by WP Cron).
	 *
	 * @param int $appointment_id Appointment ID.
	 * @return bool True on success, false on failure.
	 */
	public static function pn_tasks_manager_execute_reminder_24h($appointment_id) {
		// Verify appointment exists and is still confirmed
		$appointment = PN_TASKS_MANAGER_Appointment_Manager::pn_tasks_manager_get_appointment($appointment_id);

		if (is_wp_error($appointment)) {
			return false;
		}

		if ($appointment['status'] !== 'confirmed') {
			return false;
		}

		// Send reminder email
		if (class_exists('PN_TASKS_MANAGER_Email_Service')) {
			$sent = PN_TASKS_MANAGER_Email_Service::pn_tasks_manager_send_reminder_email($appointment_id);
			return $sent;
		}

		return false;
	}

	/**
	 * Unschedule reminder for an appointment.
	 *
	 * @param int $appointment_id Appointment ID.
	 * @return bool True on success.
	 */
	public static function pn_tasks_manager_unschedule_reminder($appointment_id) {
		$timestamp = wp_next_scheduled('pn_tasks_manager_send_appointment_reminder', [$appointment_id]);

		if ($timestamp) {
			wp_unschedule_event($timestamp, 'pn_tasks_manager_send_appointment_reminder', [$appointment_id]);
		}

		// Remove metadata
		delete_post_meta($appointment_id, 'pn_tasks_manager_appointment_reminder_scheduled');

		return true;
	}

	/**
	 * Clean up orphaned cron jobs (daily maintenance).
	 *
	 * This removes cron jobs for deleted appointments.
	 *
	 * @return int Number of cleaned up jobs.
	 */
	public static function pn_tasks_manager_cleanup_orphaned_crons() {
		$cleaned = 0;
		$crons = _get_cron_array();

		if (!is_array($crons)) {
			return $cleaned;
		}

		foreach ($crons as $timestamp => $cron) {
			if (isset($cron['pn_tasks_manager_send_appointment_reminder'])) {
				foreach ($cron['pn_tasks_manager_send_appointment_reminder'] as $job) {
					if (isset($job['args'][0])) {
						$appointment_id = $job['args'][0];

						// Check if appointment still exists
						$post = get_post($appointment_id);
						if (!$post || $post->post_type !== 'pn_tasks_appointment') {
							wp_unschedule_event($timestamp, 'pn_tasks_manager_send_appointment_reminder', [$appointment_id]);
							$cleaned++;
						}
					}
				}
			}
		}

		return $cleaned;
	}

	/**
	 * Get all scheduled reminders.
	 *
	 * @return array Array of scheduled reminders with appointment IDs and timestamps.
	 */
	public static function pn_tasks_manager_get_scheduled_reminders() {
		$reminders = [];
		$crons = _get_cron_array();

		if (!is_array($crons)) {
			return $reminders;
		}

		foreach ($crons as $timestamp => $cron) {
			if (isset($cron['pn_tasks_manager_send_appointment_reminder'])) {
				foreach ($cron['pn_tasks_manager_send_appointment_reminder'] as $job) {
					if (isset($job['args'][0])) {
						$reminders[] = [
							'appointment_id' => $job['args'][0],
							'timestamp' => $timestamp,
							'scheduled_time' => date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $timestamp),
						];
					}
				}
			}
		}

		return $reminders;
	}

	/**
	 * Reschedule reminder if appointment date/time changes.
	 *
	 * @param int $appointment_id Appointment ID.
	 * @return bool|WP_Error True on success, WP_Error on failure.
	 */
	public static function pn_tasks_manager_reschedule_reminder($appointment_id) {
		// Unschedule existing reminder
		self::pn_tasks_manager_unschedule_reminder($appointment_id);

		// Schedule new reminder
		return self::pn_tasks_manager_schedule_reminder_24h($appointment_id);
	}
}
