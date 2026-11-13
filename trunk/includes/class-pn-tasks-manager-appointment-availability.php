<?php
/**
 * Appointment availability logic.
 *
 * This class handles availability calculations for appointment slots.
 *
 * @link       padresenlanube.com/
 * @since      1.0.13
 * @package    PN_TASKS_MANAGER
 * @subpackage pn-tasks-manager/includes
 * @author     Padres en la Nube
 */
class PN_TASKS_MANAGER_Appointment_Availability {
	/**
	 * Get available time slots for a specific date.
	 *
	 * @param string $date Date in YYYY-MM-DD format.
	 * @return array Array of available time slots with their status.
	 */
	public static function pn_tasks_manager_get_available_slots($date, $shortcode_id = '') {
		// Validate date format
		if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
			return [];
		}

		// Check if date is in the past
		if (strtotime($date) < strtotime(gmdate('Y-m-d'))) {
			return [];
		}

		// Check if booking is enabled
		if (get_option('pn_tasks_manager_booking_enabled') !== 'on') {
			return [];
		}

		// Get day of week (lowercase, e.g., 'monday')
		$day_of_week = strtolower(gmdate('l', strtotime($date)));

		// Get timeslots configuration
		$timeslots_json = get_option('pn_tasks_manager_booking_timeslots', '{}');
		$timeslots = json_decode($timeslots_json, true);

		if (!isset($timeslots[$day_of_week])) {
			return [];
		}

		$day_config = $timeslots[$day_of_week];

		// Check if day is enabled
		if (!isset($day_config['enabled']) || !$day_config['enabled']) {
			return [];
		}

		// Check if it's a holiday
		if (self::pn_tasks_manager_is_holiday($date)) {
			return [];
		}

		// Check for per-instance custom slot configuration
		$custom_config = null;
		if (!empty($shortcode_id)) {
			$config = PN_TASKS_MANAGER_Shortcode_Config::get_config($shortcode_id);
			if (!empty($config['custom_slots_enabled']) && $config['custom_slots_enabled'] === '1') {
				$custom_config = $config;
			}
		}

		// Use custom duration or global
		$duration = ($custom_config && !empty($custom_config['custom_duration']))
			? intval($custom_config['custom_duration'])
			: intval(get_option('pn_tasks_manager_booking_duration', 60));

		// Override timeslots if custom config has them
		if ($custom_config && !empty($custom_config['custom_timeslots'])) {
			$custom_timeslots = json_decode($custom_config['custom_timeslots'], true);
			if (is_array($custom_timeslots) && isset($custom_timeslots[$day_of_week])) {
				$day_config = $custom_timeslots[$day_of_week];
				// Re-check if day is enabled in custom config
				if (!isset($day_config['enabled']) || !$day_config['enabled']) {
					return [];
				}
			}
		}

		// Generate time slots from all configured time slots for the day
		$all_slots = [];

		// Support both old format (start/end/breaks) and new format (time_slots)
		if (isset($day_config['time_slots']) && is_array($day_config['time_slots']) && !empty($day_config['time_slots'])) {
			// New format: multiple time slots
			foreach ($day_config['time_slots'] as $time_slot) {
				if (isset($time_slot['start']) && isset($time_slot['end']) && !empty($time_slot['start']) && !empty($time_slot['end'])) {
					$slots = self::pn_tasks_manager_generate_time_slots(
						$time_slot['start'],
						$time_slot['end'],
						$duration,
						[],
						$custom_config
					);
					$all_slots = array_merge($all_slots, $slots);
				}
			}
		} elseif (isset($day_config['start']) && isset($day_config['end'])) {
			// Old format: single range with breaks (for backward compatibility)
			$all_slots = self::pn_tasks_manager_generate_time_slots(
				$day_config['start'],
				$day_config['end'],
				$duration,
				isset($day_config['breaks']) ? $day_config['breaks'] : [],
				$custom_config
			);
		}

		// If no slots were generated, return empty
		if (empty($all_slots)) {
			return [];
		}

		// Sort slots chronologically
		sort($all_slots);

		// Get booked appointments for this date
		$booked_slots = self::pn_tasks_manager_get_booked_slots($date);

		// Check if it's today to filter past time slots
		$is_today = ($date === gmdate('Y-m-d'));
		$current_time = $is_today ? current_time('H:i') : null;

		// Mark slots as available or booked
		$result = [];
		foreach ($all_slots as $slot) {
			// Skip slots that have already passed today
			if ($is_today && $current_time && $slot < $current_time) {
				continue;
			}

			$result[] = [
				'time'      => $slot,
				'available' => !in_array($slot, $booked_slots),
			];
		}

		return $result;
	}

	/**
	 * Check if a specific slot is available.
	 *
	 * @param string $date Date in YYYY-MM-DD format.
	 * @param string $time Time in HH:MM format.
	 * @return bool True if slot is available, false otherwise.
	 */
	public static function pn_tasks_manager_is_slot_available($date, $time, $shortcode_id = '') {
		$slots = self::pn_tasks_manager_get_available_slots($date, $shortcode_id);

		foreach ($slots as $slot) {
			if ($slot['time'] === $time && $slot['available']) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Check if a date is a holiday.
	 *
	 * @param string $date Date in YYYY-MM-DD format.
	 * @return bool True if it's a holiday, false otherwise.
	 */
	public static function pn_tasks_manager_is_holiday($date) {
		$holidays_json = get_option('pn_tasks_manager_booking_holidays', '{}');
		$holidays = json_decode($holidays_json, true);

		return isset($holidays[$date]) && $holidays[$date]['all_day'];
	}

	/**
	 * Generate time slots between start and end time.
	 *
	 * @param string $start Start time (HH:MM).
	 * @param string $end End time (HH:MM).
	 * @param int $duration Duration in minutes.
	 * @param array $breaks Array of break periods with 'start' and 'end' times.
	 * @return array Array of time slots (HH:MM format).
	 */
	private static function pn_tasks_manager_generate_time_slots($start, $end, $duration, $breaks = [], $custom_config = null) {
		$slots = [];
		$start_time = strtotime($start);
		$end_time = strtotime($end);
		$duration_seconds = $duration * 60;

		// Check if breaks between appointments are enabled
		if ($custom_config) {
			$breaks_enabled = !empty($custom_config['custom_breaks_enabled']) && $custom_config['custom_breaks_enabled'] === '1';
			$break_duration = $breaks_enabled ? intval($custom_config['custom_break_duration'] ?? 15) : 0;
		} else {
			$breaks_enabled = get_option('pn_tasks_manager_booking_breaks_enabled') === 'on';
			$break_duration = $breaks_enabled ? intval(get_option('pn_tasks_manager_booking_break_duration', 15)) : 0;
		}
		$break_duration_seconds = $break_duration * 60;

		while ($start_time + $duration_seconds <= $end_time) {
			$slot_time = gmdate('H:i', $start_time);

			// Check if slot falls within a break period
			$in_break = false;
			foreach ($breaks as $break) {
				$break_start = strtotime($break['start']);
				$break_end = strtotime($break['end']);

				if ($start_time >= $break_start && $start_time < $break_end) {
					$in_break = true;
					break;
				}
			}

			if (!$in_break) {
				$slots[] = $slot_time;
			}

			// Move to next slot: duration + break time
			$start_time += $duration_seconds + $break_duration_seconds;
		}

		return $slots;
	}

	/**
	 * Get booked time slots for a specific date.
	 *
	 * @param string $date Date in YYYY-MM-DD format.
	 * @return array Array of booked time slots (HH:MM format).
	 */
	private static function pn_tasks_manager_get_booked_slots($date) {
		$args = [
			'post_type'      => 'pn_tasks_appointment',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'meta_query'     => [
				[
					'key'     => 'pn_tasks_manager_appointment_date',
					'value'   => $date,
					'compare' => '=',
				],
				[
					'key'     => 'pn_tasks_manager_appointment_status',
					'value'   => ['confirmed', 'pending'],
					'compare' => 'IN',
				],
			],
		];

		$appointments = get_posts($args);
		$booked_slots = [];

		foreach ($appointments as $appointment) {
			$start_time = get_post_meta($appointment->ID, 'pn_tasks_manager_appointment_start_time', true);
			if ($start_time) {
				$booked_slots[] = $start_time;
			}
		}

		return $booked_slots;
	}

	/**
	 * Validate appointment data before creation.
	 *
	 * @param array $data Appointment data to validate.
	 * @return array|WP_Error Array of validated data or WP_Error on failure.
	 */
	public static function pn_tasks_manager_validate_appointment($data) {
		$errors = [];

		// Validate required fields
		if (empty($data['date'])) {
			$errors[] = __('Date is required.', 'pn-tasks-manager');
		}

		if (empty($data['start_time'])) {
			$errors[] = __('Start time is required.', 'pn-tasks-manager');
		}

		if (empty($data['user_email'])) {
			$errors[] = __('Email is required.', 'pn-tasks-manager');
		} elseif (!is_email($data['user_email'])) {
			$errors[] = __('Invalid email address.', 'pn-tasks-manager');
		}

		if (empty($data['user_name'])) {
			$errors[] = __('Name is required.', 'pn-tasks-manager');
		}

		// Validate date format
		if (!empty($data['date']) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['date'])) {
			$errors[] = __('Invalid date format.', 'pn-tasks-manager');
		}

		// Validate time format
		if (!empty($data['start_time']) && !preg_match('/^\d{2}:\d{2}$/', $data['start_time'])) {
			$errors[] = __('Invalid time format.', 'pn-tasks-manager');
		}

		// Check if date is in the past
		if (!empty($data['date']) && strtotime($data['date']) < strtotime(gmdate('Y-m-d'))) {
			$errors[] = __('Cannot book appointments in the past.', 'pn-tasks-manager');
		}

		// Check if slot is available
		if (!empty($data['date']) && !empty($data['start_time'])) {
			$shortcode_id = isset($data['shortcode_id']) ? $data['shortcode_id'] : '';
			if (!self::pn_tasks_manager_is_slot_available($data['date'], $data['start_time'], $shortcode_id)) {
				$errors[] = __('The selected time slot is not available.', 'pn-tasks-manager');
			}
		}

		if (!empty($errors)) {
			return new WP_Error('validation_error', implode(' ', $errors));
		}

		// Sanitize data
		$validated = [
			'date'        => sanitize_text_field($data['date']),
			'start_time'  => sanitize_text_field($data['start_time']),
			'user_email'  => sanitize_email($data['user_email']),
			'user_name'   => sanitize_text_field($data['user_name']),
			'user_phone'  => isset($data['user_phone']) ? sanitize_text_field($data['user_phone']) : '',
			'description' => isset($data['description']) ? sanitize_textarea_field($data['description']) : '',
		];

		// Calculate end time based on duration
		$duration = intval(get_option('pn_tasks_manager_booking_duration', 60));
		$start_timestamp = strtotime($data['date'] . ' ' . $data['start_time']);
		$end_timestamp = $start_timestamp + ($duration * 60);
		$validated['end_time'] = gmdate('H:i', $end_timestamp);
		$validated['duration'] = $duration;

		return $validated;
	}

	/**
	 * Get availability status for a range of dates (for calendar view).
	 *
	 * @param string $start_date Start date in YYYY-MM-DD format.
	 * @param string $end_date End date in YYYY-MM-DD format.
	 * @return array Associative array with dates as keys and status as values.
	 */
	public static function pn_tasks_manager_get_date_availability($start_date, $end_date, $shortcode_id = '') {
		$availability = [];
		$current = strtotime($start_date);
		$end = strtotime($end_date);

		while ($current <= $end) {
			$date = gmdate('Y-m-d', $current);
			$slots = self::pn_tasks_manager_get_available_slots($date, $shortcode_id);

			if (empty($slots)) {
				$availability[$date] = 'unavailable';
			} else {
				$has_available = false;
				foreach ($slots as $slot) {
					if ($slot['available']) {
						$has_available = true;
						break;
					}
				}
				$availability[$date] = $has_available ? 'available' : 'fully_booked';
			}

			$current = strtotime('+1 day', $current);
		}

		return $availability;
	}
}
