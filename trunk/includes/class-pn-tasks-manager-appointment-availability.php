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
	public static function pn_tasks_manager_get_available_slots($date, $shortcode_id = '', $exclude_appointment_id = 0, $exclude_waitlist_id = 0) {
		// Validate date format
		if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
			return [];
		}
		list($year, $month, $day) = array_map('intval', explode('-', $date));
		if (!checkdate($month, $day, $year)) {
			return [];
		}

		// Check if date is in the past (site timezone)
		$today = current_time('Y-m-d');
		if ($date < $today) {
			return [];
		}

		// Booking rules (buffers / minimum notice / maximum
		// advance), resolved server-side from the saved settings
		// and the saved booking-instance config.
		$rules = PN_TASKS_MANAGER_Features::resolve_booking_rules($shortcode_id);
		if ($rules['max_advance_days'] > 0) {
			$last_bookable = gmdate('Y-m-d', strtotime($today . ' +' . $rules['max_advance_days'] . ' days'));
			if ($date > $last_bookable) {
				return [];
			}
		}

		// Check if booking is enabled
		if (get_option('pn_tasks_manager_booking_enabled') !== 'on') {
			return [];
		}

		// Get day of week (lowercase, e.g., 'monday')
		// gmdate(): English weekday key, must not be localized by wp_date().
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

		// Booked appointment intervals around this date (the day
		// before/after too, so buffers crossing midnight count).
		$owner_user_id = 0;
		if (!empty($shortcode_id)) { $owner_config = PN_TASKS_MANAGER_Shortcode_Config::get_config($shortcode_id); $owner_user_id = absint($owner_config['owner_user_id'] ?? 0); }
		$booked_intervals = self::pn_tasks_manager_get_booked_intervals($date, $exclude_appointment_id, $owner_user_id, $shortcode_id);

		// External calendar busy times (read-only sync, timestamps
		// only) and active waitlist offers block slots exactly
		// like booked appointments. The waitlist offer holder's own
		// entry is excluded when they book with their token.
		if (class_exists('PN_TASKS_MANAGER_Phase2')) {
			$booked_intervals = array_merge(
				$booked_intervals,
				PN_TASKS_MANAGER_Phase2::external_busy_intervals($date, $shortcode_id),
				PN_TASKS_MANAGER_Phase2::waitlist_hold_intervals($date, $exclude_waitlist_id)
			);
		}

		// Earliest bookable start: now + minimum notice. This also
		// covers slots that have already passed today.
		// A waitlist offer holder (exclude_waitlist_id > 0) may book
		// inside the minimum-notice window; past slots stay hidden.
		$earliest_start = time() + ($exclude_waitlist_id > 0 ? 0 : $rules['min_notice_hours'] * HOUR_IN_SECONDS);

		// Mark slots as available or booked. A slot is unavailable
		// when the appointment plus its buffers would overlap an
		// existing appointment plus its buffers, so the gap kept
		// between two appointments is buffer_after of the earlier
		// one plus buffer_before of the later one.
		$result = [];
		foreach ($all_slots as $slot) {
			$slot_start = PN_TASKS_MANAGER_Features::datetime_from_parts($date, $slot);
			if ($slot_start === null) {
				continue;
			}
			$start_ts = $slot_start->getTimestamp();
			if ($start_ts < $earliest_start) {
				continue;
			}
			$expanded_start = $start_ts - $rules['buffer_before'] * MINUTE_IN_SECONDS;
			$expanded_end = $start_ts + $duration * MINUTE_IN_SECONDS + $rules['buffer_after'] * MINUTE_IN_SECONDS;

			$available = true;
			foreach ($booked_intervals as $interval) {
				if ($expanded_start < $interval['expanded_end'] && $interval['expanded_start'] < $expanded_end) {
					$available = false;
					break;
				}
			}

			$result[] = [
				'time'      => $slot,
				'available' => $available,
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
	public static function pn_tasks_manager_is_slot_available($date, $time, $shortcode_id = '', $exclude_appointment_id = 0, $exclude_waitlist_id = 0) {
		$slots = self::pn_tasks_manager_get_available_slots($date, $shortcode_id, $exclude_appointment_id, $exclude_waitlist_id);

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
			$slot_time = gmdate('H:i', $start_time); // Naive local time; wp_date() would shift it.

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
	 * Get booked appointment intervals around a date, expanded by
	 * each appointment's own buffers.
	 *
	 * @param string $date Date in YYYY-MM-DD format.
	 * @param int $exclude_appointment_id Appointment to ignore (when
	 *                                    rescheduling it).
	 * @return array List of ['expanded_start' => int, 'expanded_end' => int].
	 */
	private static function pn_tasks_manager_get_booked_intervals($date, $exclude_appointment_id = 0, $owner_user_id = 0, $shortcode_id = '') {
		$from = gmdate('Y-m-d', strtotime($date . ' -1 day'));
		$to = gmdate('Y-m-d', strtotime($date . ' +1 day'));

		$args = [
			'post_type'      => 'pn_tasks_appointment',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_query'     => [
				[
					'key'     => 'pn_tasks_manager_appointment_date',
					'value'   => [$from, $to],
					'compare' => 'BETWEEN',
					'type'    => 'DATE',
				],
				[
					'key'     => 'pn_tasks_manager_appointment_status',
					'value'   => ['confirmed', 'pending', 'payment_pending'],
					'compare' => 'IN',
				],
			],
		];

		$intervals = [];
		$rules_cache = [];
		foreach (get_posts($args) as $appointment_id) {
			if ((int) $appointment_id === (int) $exclude_appointment_id) {
				continue;
			}
			// Multi-calendar: another therapist's appointments do not
			// block this calendar. Legacy appointments without an
			// owner still block their own instance.
			if ($owner_user_id > 0) {
				$appt_owner = (int) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_owner_user_id', true);
				$appt_instance = (string) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_shortcode_id', true);
				if ($appt_owner > 0 && $appt_owner !== $owner_user_id) { continue; }
				if ($appt_owner === 0 && $appt_instance !== '' && $appt_instance !== $shortcode_id) { continue; }
			}
			// An expired payment hold no longer blocks the slot,
			// even before the hourly release cron runs.
			if (get_post_meta($appointment_id, 'pn_tasks_manager_appointment_status', true) === 'payment_pending') {
				$hold_expires = (int) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_payment_hold_expires', true);
				if ($hold_expires > 0 && $hold_expires < time()) {
					continue;
				}
			}
			$appt_date = get_post_meta($appointment_id, 'pn_tasks_manager_appointment_date', true);
			$start_time = get_post_meta($appointment_id, 'pn_tasks_manager_appointment_start_time', true);
			$start = PN_TASKS_MANAGER_Features::datetime_from_parts($appt_date, $start_time);
			if ($start === null) {
				continue;
			}
			$end_time = get_post_meta($appointment_id, 'pn_tasks_manager_appointment_end_time', true);
			$end = PN_TASKS_MANAGER_Features::datetime_from_parts($appt_date, $end_time);
			if ($end === null) {
				$duration = (int) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_duration', true);
				$end = $start->modify('+' . max(15, $duration) . ' minutes');
			} elseif ($end <= $start) {
				// End time after midnight.
				$end = $end->modify('+1 day');
			}

			// Buffers of the instance this appointment was booked
			// through (global rules when unknown).
			$appt_shortcode_id = (string) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_shortcode_id', true);
			if (!isset($rules_cache[$appt_shortcode_id])) {
				$rules_cache[$appt_shortcode_id] = PN_TASKS_MANAGER_Features::resolve_booking_rules($appt_shortcode_id);
			}
			$appt_rules = $rules_cache[$appt_shortcode_id];

			$intervals[] = [
				'expanded_start' => $start->getTimestamp() - $appt_rules['buffer_before'] * MINUTE_IN_SECONDS,
				'expanded_end'   => $end->getTimestamp() + $appt_rules['buffer_after'] * MINUTE_IN_SECONDS,
			];
		}

		return $intervals;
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
		if (!empty($data['date']) && $data['date'] < current_time('Y-m-d')) {
			$errors[] = __('Cannot book appointments in the past.', 'pn-tasks-manager');
		}

		// Booking rules are resolved server-side from the saved
		// settings / booking-instance config, never from the
		// request: buffers are enforced through slot availability
		// below, minimum notice and maximum advance get explicit
		// messages here.
		$shortcode_id = isset($data['shortcode_id']) ? sanitize_key($data['shortcode_id']) : '';
		$rules = PN_TASKS_MANAGER_Features::resolve_booking_rules($shortcode_id);
		$slot_datetime = (!empty($data['date']) && !empty($data['start_time']))
			? PN_TASKS_MANAGER_Features::datetime_from_parts($data['date'], $data['start_time'])
			: null;

		// A valid waitlist offer token for this exact slot excludes
		// the holder's own hold below and waives the minimum
		// notice (the slot may have freed up at short notice).
		$waitlist_entry_id = 0;
		if (!empty($data['waitlist_token']) && !empty($data['date']) && !empty($data['start_time'])
			&& class_exists('PN_TASKS_MANAGER_Phase2')) {
			$waitlist_entry_id = PN_TASKS_MANAGER_Phase2::validate_waitlist_token(
				sanitize_text_field($data['waitlist_token']),
				sanitize_text_field($data['date']),
				sanitize_text_field($data['start_time']),
				$shortcode_id
			);
		}

		if ($waitlist_entry_id === 0 && $slot_datetime !== null && $rules['min_notice_hours'] > 0
			&& $slot_datetime->getTimestamp() < time() + $rules['min_notice_hours'] * HOUR_IN_SECONDS) {
			$errors[] = sprintf(
				/* translators: %d: Hours */
				__('Appointments must be booked at least %d hours in advance.', 'pn-tasks-manager'),
				$rules['min_notice_hours']
			);
		}

		if (!empty($data['date']) && $rules['max_advance_days'] > 0) {
			$last_bookable = gmdate('Y-m-d', strtotime(current_time('Y-m-d') . ' +' . $rules['max_advance_days'] . ' days'));
			if ($data['date'] > $last_bookable) {
				$errors[] = sprintf(
					/* translators: %d: Days */
					__('Appointments can be booked at most %d days in advance.', 'pn-tasks-manager'),
					$rules['max_advance_days']
				);
			}
		}

		// Check if slot is available (includes buffers)
		if (empty($errors) && !empty($data['date']) && !empty($data['start_time'])) {
			if (!self::pn_tasks_manager_is_slot_available($data['date'], $data['start_time'], $shortcode_id, 0, $waitlist_entry_id)) {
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
			'whatsapp_opt_in' => (isset($data['whatsapp_opt_in']) && $data['whatsapp_opt_in'] === 'yes') ? 'yes' : '',
			'description' => isset($data['description']) ? sanitize_textarea_field($data['description']) : '',
		];

		// Calculate end time based on duration. A booking instance
		// with custom slots uses its own duration (same resolution
		// as slot availability, from the saved config only).
		$duration = intval(get_option('pn_tasks_manager_booking_duration', 60));
		if ($shortcode_id !== '') {
			$configs = get_option('pn_tasks_manager_shortcode_configs', []);
			if (is_array($configs) && isset($configs[$shortcode_id])) {
				$config = PN_TASKS_MANAGER_Shortcode_Config::get_config($shortcode_id);
				if (!empty($config['custom_slots_enabled']) && $config['custom_slots_enabled'] === '1'
					&& !empty($config['custom_duration'])) {
					$duration = intval($config['custom_duration']);
				}
			}
		}
		$start_timestamp = strtotime($data['date'] . ' ' . $data['start_time']);
		$end_timestamp = $start_timestamp + ($duration * 60);
		$validated['end_time'] = gmdate('H:i', $end_timestamp); // Naive local time; wp_date() would shift it.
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

		// Bound the range: this endpoint is public and each day
		// costs an availability calculation.
		if ($current === false || $end === false || $end < $current
			|| $end - $current > 400 * DAY_IN_SECONDS) {
			return [];
		}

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
