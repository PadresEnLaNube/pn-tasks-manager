/**
 * PN Tasks Manager - Booking Settings Interface
 *
 * Visual interface for managing availability schedules and holidays
 *
 * @package    PN_TASKS_MANAGER
 * @since      1.0.20
 */

(function ($) {
	'use strict';

	// Initialize when document is ready
	$(document).ready(function () {
		initAvailabilitySchedule();
		initHolidaysManager();
	});

	/**
	 * Initialize Availability Schedule Interface
	 */
	function initAvailabilitySchedule() {
		const container = $('#pn-tasks-manager-availability-schedule');
		if (!container.length) return;

		// Get current schedule from hidden field
		const hiddenField = $('#pn_tasks_manager_booking_timeslots');
		let schedule = {};

		try {
			schedule = hiddenField.val() ? JSON.parse(hiddenField.val()) : getDefaultSchedule();
		} catch (e) {
			schedule = getDefaultSchedule();
		}

		// Build the interface
		renderAvailabilitySchedule(container, schedule);

		// Save to hidden field when changes occur
		container.on('change', 'input, select', function () {
			const newSchedule = collectScheduleData(container);
			hiddenField.val(JSON.stringify(newSchedule));
		});
	}

	/**
	 * Get default schedule
	 */
	function getDefaultSchedule() {
		return {
			monday: { enabled: true, time_slots: [{ start: '09:00', end: '17:00' }] },
			tuesday: { enabled: true, time_slots: [{ start: '09:00', end: '17:00' }] },
			wednesday: { enabled: true, time_slots: [{ start: '09:00', end: '17:00' }] },
			thursday: { enabled: true, time_slots: [{ start: '09:00', end: '17:00' }] },
			friday: { enabled: true, time_slots: [{ start: '09:00', end: '17:00' }] },
			saturday: { enabled: false, time_slots: [] },
			sunday: { enabled: false, time_slots: [] }
		};
	}

	/**
	 * Render availability schedule interface
	 */
	function renderAvailabilitySchedule(container, schedule) {
		const days = {
			monday: pnTasksManagerBookingSettings.i18n.monday,
			tuesday: pnTasksManagerBookingSettings.i18n.tuesday,
			wednesday: pnTasksManagerBookingSettings.i18n.wednesday,
			thursday: pnTasksManagerBookingSettings.i18n.thursday,
			friday: pnTasksManagerBookingSettings.i18n.friday,
			saturday: pnTasksManagerBookingSettings.i18n.saturday,
			sunday: pnTasksManagerBookingSettings.i18n.sunday
		};

		let html = '<div class="pn-tasks-manager-schedule-table">';
		html += '<div class="pn-tasks-manager-schedule-header">';
		html += '<div class="pn-tasks-manager-schedule-col-day">' + pnTasksManagerBookingSettings.i18n.day + '</div>';
		html += '<div class="pn-tasks-manager-schedule-col-enabled">' + pnTasksManagerBookingSettings.i18n.enabled + '</div>';
		html += '<div class="pn-tasks-manager-schedule-col-timeslots">' + pnTasksManagerBookingSettings.i18n.timeSlots + '</div>';
		html += '</div>';

		Object.keys(days).forEach(function (dayKey) {
			const dayData = schedule[dayKey] || { enabled: false, time_slots: [] };
			const isEnabled = dayData.enabled;
			const timeSlots = dayData.time_slots || [];

			html += '<div class="pn-tasks-manager-schedule-row" data-day="' + dayKey + '">';

			// Day name
			html += '<div class="pn-tasks-manager-schedule-col-day">';
			html += '<strong>' + days[dayKey] + '</strong>';
			html += '</div>';

			// Enabled checkbox
			html += '<div class="pn-tasks-manager-schedule-col-enabled">';
			html += '<label class="pn-tasks-manager-switch">';
			html += '<input type="checkbox" class="day-enabled" ' + (isEnabled ? 'checked' : '') + '>';
			html += '<span class="pn-tasks-manager-slider"></span>';
			html += '</label>';
			html += '</div>';

			// Time slots
			html += '<div class="pn-tasks-manager-schedule-col-timeslots">';
			html += '<div class="pn-tasks-manager-timeslots-container" data-day="' + dayKey + '">';

			if (timeSlots.length > 0) {
				timeSlots.forEach(function (timeSlot, index) {
					html += renderTimeSlot(timeSlot, index, !isEnabled);
				});
			} else if (isEnabled) {
				html += renderTimeSlot({ start: '09:00', end: '17:00' }, 0, false);
			}

			html += '</div>';
			html += '<button type="button" class="pn-tasks-manager-btn pn-tasks-manager-btn-mini pn-tasks-manager-btn-transparent add-timeslot" data-day="' + dayKey + '" ' + (!isEnabled ? 'disabled' : '') + '>';
			html += ' ' + pnTasksManagerBookingSettings.i18n.addTimeSlot;
			html += '</button>';
			html += '</div>';

			html += '</div>';
		});

		html += '</div>';

		container.html(html);

		// Bind events
		bindScheduleEvents(container);
	}

	/**
	 * Render a time slot
	 */
	function renderTimeSlot(timeSlot, index, disabled) {
		let html = '<div class="pn-tasks-manager-time-slot">';
		html += '<input type="time" aria-label="Start time" class="timeslot-start" value="' + (timeSlot.start || '09:00') + '" ' + (disabled ? 'disabled' : '') + '>';
		html += '<span class="pn-tasks-manager-schedule-separator">—</span>';
		html += '<input type="time" aria-label="End time" class="timeslot-end" value="' + (timeSlot.end || '17:00') + '" ' + (disabled ? 'disabled' : '') + '>';
		html += '<button type="button" class="pn-tasks-manager-delete-btn remove-timeslot" ' + (disabled ? 'disabled' : '') + '>';
		html += '';
		html += '</button>';
		html += '</div>';
		return html;
	}

	/**
	 * Bind schedule events
	 */
	function bindScheduleEvents(container) {
		// Toggle day enabled
		container.on('change', '.day-enabled', function () {
			const row = $(this).closest('.pn-tasks-manager-schedule-row');
			const isEnabled = $(this).is(':checked');

			row.find('.timeslot-start, .timeslot-end').prop('disabled', !isEnabled);
			row.find('.add-timeslot, .remove-timeslot').prop('disabled', !isEnabled);

			// If enabled and no time slots, add a default one
			if (isEnabled && row.find('.pn-tasks-manager-time-slot').length === 0) {
				const dayKey = row.data('day');
				const timeslotsContainer = row.find('.pn-tasks-manager-timeslots-container');
				const newSlot = renderTimeSlot({ start: '09:00', end: '17:00' }, 0, false);
				timeslotsContainer.append(newSlot);
			}
		});

		// Add time slot
		container.on('click', '.add-timeslot', function () {
			const dayKey = $(this).data('day');
			const timeslotsContainer = container.find('.pn-tasks-manager-timeslots-container[data-day="' + dayKey + '"]');
			const newSlot = renderTimeSlot({ start: '09:00', end: '17:00' }, timeslotsContainer.children().length, false);
			timeslotsContainer.append(newSlot);

			// Trigger change to save
			container.trigger('change');
		});

		// Remove time slot
		container.on('click', '.remove-timeslot', function () {
			$(this).closest('.pn-tasks-manager-time-slot').remove();
			container.trigger('change');
		});
	}

	/**
	 * Collect schedule data from interface
	 */
	function collectScheduleData(container) {
		const schedule = {};

		container.find('.pn-tasks-manager-schedule-row').each(function () {
			const dayKey = $(this).data('day');
			const isEnabled = $(this).find('.day-enabled').is(':checked');

			const timeSlots = [];
			$(this).find('.pn-tasks-manager-time-slot').each(function () {
				timeSlots.push({
					start: $(this).find('.timeslot-start').val(),
					end: $(this).find('.timeslot-end').val()
				});
			});

			schedule[dayKey] = {
				enabled: isEnabled,
				time_slots: timeSlots
			};
		});

		return schedule;
	}

	/**
	 * Initialize Holidays Manager Interface
	 */
	function initHolidaysManager() {
		const container = $('#pn-tasks-manager-holidays-manager');
		if (!container.length) return;

		// Get current holidays from hidden field
		const hiddenField = $('#pn_tasks_manager_booking_holidays');
		let holidays = {};

		try {
			holidays = hiddenField.val() ? JSON.parse(hiddenField.val()) : {};
		} catch (e) {
			holidays = {};
		}

		// Build the interface
		renderHolidaysManager(container, holidays);

		// Save to hidden field when changes occur
		container.on('change', function () {
			const newHolidays = collectHolidaysData(container);
			hiddenField.val(JSON.stringify(newHolidays));
		});

		// Import holidays button
		$('#pn-tasks-manager-import-holidays-btn').on('click', function (e) {
			e.preventDefault();
			importHolidaysFromAPI();
		});
	}

	/**
	 * Render holidays manager interface
	 */
	function renderHolidaysManager(container, holidays) {
		let html = '<div class="pn-tasks-manager-holidays-list">';

		const sortedDates = Object.keys(holidays).sort();

		if (sortedDates.length === 0) {
			html += '<p class="pn-tasks-manager-no-holidays">' + pnTasksManagerBookingSettings.i18n.noHolidays + '</p>';
		} else {
			sortedDates.forEach(function (date) {
				const holiday = holidays[date];
				html += renderHolidayRow(date, holiday);
			});
		}

		html += '</div>';

		html += '<div class="pn-tasks-manager-add-holiday">';
		html += '<button type="button" class="pn-tasks-manager-btn pn-tasks-manager-btn-mini pn-tasks-manager-btn-transparent" id="add-holiday-btn">';
		html += pnTasksManagerBookingSettings.i18n.addHoliday;
		html += '</button>';
		html += '</div>';

		container.html(html);

		// Bind events
		bindHolidaysEvents(container);
	}

	/**
	 * Render a holiday row
	 */
	function renderHolidayRow(date, holiday) {
		const isRecurring = holiday.recurring || false;
		let monthVal = '';
		let dayVal = '';
		let fullDate = date;

		if (isRecurring && date.match(/^\d{2}-\d{2}$/)) {
			monthVal = date.split('-')[0];
			dayVal = date.split('-')[1];
			fullDate = '';
		} else if (date.match(/^\d{4}-\d{2}-\d{2}$/)) {
			monthVal = date.split('-')[1];
			dayVal = date.split('-')[2];
		}

		let html = '<div class="pn-tasks-manager-holiday-row" data-date="' + date + '">';

		// Recurring toggle
		html += '<div class="pn-tasks-manager-holiday-recurring">';
		html += '<label class="pn-tasks-manager-holiday-recurring-label" title="' + pnTasksManagerBookingSettings.i18n.everyYear + '">';
		html += '<input type="checkbox" class="holiday-recurring" ' + (isRecurring ? 'checked' : '') + '>';
		html += '<span class="pn-tasks-manager-holiday-recurring-text">' + pnTasksManagerBookingSettings.i18n.everyYear + '</span>';
		html += '</label>';
		html += '</div>';

		// Date input (full date) - shown when NOT recurring
		html += '<div class="pn-tasks-manager-holiday-date pn-tasks-manager-holiday-date-full" style="' + (isRecurring ? 'display:none' : '') + '">';
		html += '<input type="date" aria-label="Holiday date" class="holiday-date-full" value="' + (isRecurring ? '' : fullDate) + '">';
		html += '</div>';

		// Month + Day selectors - shown when recurring
		html += '<div class="pn-tasks-manager-holiday-date pn-tasks-manager-holiday-date-recurring" style="' + (isRecurring ? '' : 'display:none') + '">';
		html += '<select aria-label="Holiday month" class="holiday-month">';
		for (let m = 1; m <= 12; m++) {
			const mStr = String(m).padStart(2, '0');
			html += '<option value="' + mStr + '" ' + (mStr === monthVal ? 'selected' : '') + '>' + pnTasksManagerBookingSettings.i18n.monthNames[m - 1] + '</option>';
		}
		html += '</select>';
		html += '<select aria-label="Holiday day" class="holiday-day">';
		for (let d = 1; d <= 31; d++) {
			const dStr = String(d).padStart(2, '0');
			html += '<option value="' + dStr + '" ' + (dStr === dayVal ? 'selected' : '') + '>' + d + '</option>';
		}
		html += '</select>';
		html += '</div>';

		html += '<div class="pn-tasks-manager-holiday-name">';
		html += '<input type="text" aria-label="Holiday name" class="holiday-name" value="' + (holiday.name || '') + '" placeholder="' + pnTasksManagerBookingSettings.i18n.holidayName + '">';
		html += '</div>';
		html += '<div class="pn-tasks-manager-holiday-type">';
		if (!holiday.custom) {
			html += '<span class="pn-tasks-manager-holiday-badge">' + pnTasksManagerBookingSettings.i18n.imported + '</span>';
		}
		html += '</div>';
		html += '<div class="pn-tasks-manager-holiday-actions">';
		html += '<button type="button" class="pn-tasks-manager-delete-btn remove-holiday">';
		html += '';
		html += '</button>';
		html += '</div>';
		html += '</div>';
		return html;
	}

	/**
	 * Bind holidays events
	 */
	function bindHolidaysEvents(container) {
		// Add new holiday
		container.on('click', '#add-holiday-btn', function () {
			const today = new Date().toISOString().split('T')[0];
			const newRow = renderHolidayRow(today, { name: '', all_day: true, custom: true, recurring: false });
			container.find('.pn-tasks-manager-holidays-list').append(newRow);
			container.find('.pn-tasks-manager-no-holidays').remove();
			container.trigger('change');
		});

		// Remove holiday
		container.on('click', '.remove-holiday', function () {
			$(this).closest('.pn-tasks-manager-holiday-row').remove();

			if (container.find('.pn-tasks-manager-holiday-row').length === 0) {
				container.find('.pn-tasks-manager-holidays-list').html(
					'<p class="pn-tasks-manager-no-holidays">' + pnTasksManagerBookingSettings.i18n.noHolidays + '</p>'
				);
			}

			container.trigger('change');
		});

		// Toggle recurring mode
		container.on('change', '.holiday-recurring', function () {
			const row = $(this).closest('.pn-tasks-manager-holiday-row');
			const isRecurring = $(this).is(':checked');

			if (isRecurring) {
				// Copy month/day from full date to selectors
				const fullDate = row.find('.holiday-date-full').val();
				if (fullDate) {
					const parts = fullDate.split('-');
					row.find('.holiday-month').val(parts[1]);
					row.find('.holiday-day').val(parts[2]);
				}
				row.find('.pn-tasks-manager-holiday-date-full').hide();
				row.find('.pn-tasks-manager-holiday-date-recurring').show();
			} else {
				// Build a full date from month/day selectors
				const month = row.find('.holiday-month').val();
				const day = row.find('.holiday-day').val();
				const year = new Date().getFullYear();
				row.find('.holiday-date-full').val(year + '-' + month + '-' + day);
				row.find('.pn-tasks-manager-holiday-date-recurring').hide();
				row.find('.pn-tasks-manager-holiday-date-full').show();
			}

			container.trigger('change');
		});

		// Update holiday date or name
		container.on('change', '.holiday-date-full, .holiday-month, .holiday-day, .holiday-name', function () {
			container.trigger('change');
		});
	}

	/**
	 * Collect holidays data from interface
	 */
	function collectHolidaysData(container) {
		const holidays = {};

		container.find('.pn-tasks-manager-holiday-row').each(function () {
			const isRecurring = $(this).find('.holiday-recurring').is(':checked');
			const name = $(this).find('.holiday-name').val();
			const isCustom = !$(this).find('.pn-tasks-manager-holiday-badge').length;
			let dateKey;

			if (isRecurring) {
				const month = $(this).find('.holiday-month').val();
				const day = $(this).find('.holiday-day').val();
				dateKey = month + '-' + day;
			} else {
				dateKey = $(this).find('.holiday-date-full').val();
			}

			if (dateKey) {
				holidays[dateKey] = {
					name: name,
					all_day: true,
					custom: isCustom,
					recurring: isRecurring
				};
			}
		});

		return holidays;
	}

	/**
	 * Import holidays from API
	 */
	function importHolidaysFromAPI() {
		const button = $('#pn-tasks-manager-import-holidays-btn');
		const country = $('#pn_tasks_manager_booking_holiday_country').val();
		const year = new Date().getFullYear();

		button.prop('disabled', true).text(pnTasksManagerBookingSettings.i18n.importing);

		$.ajax({
			url: pnTasksManagerBookingSettings.ajaxUrl,
			method: 'POST',
			data: {
				action: 'pn_tasks_manager_ajax',
				pn_tasks_manager_ajax_type: 'pn_tasks_manager_booking_fetch_holidays',
				pn_tasks_manager_ajax_nonce: pnTasksManagerBookingSettings.nonce,
				country: country,
				year: year
			},
			success: function (response) {
				if (response && response.success) {
					// Update hidden field
					$('#pn_tasks_manager_booking_holidays').val(JSON.stringify(response.holidays));

					// Re-render interface
					const container = $('#pn-tasks-manager-holidays-manager');
					renderHolidaysManager(container, response.holidays);

					alert(response.message || pnTasksManagerBookingSettings.i18n.importSuccess);
				} else {
					alert(response.message || pnTasksManagerBookingSettings.i18n.importError);
				}
			},
			error: function (xhr, status, error) {
				alert(pnTasksManagerBookingSettings.i18n.importError + '\n\nDetails: ' + error);
			},
			complete: function () {
				button.prop('disabled', false).html(pnTasksManagerBookingSettings.i18n.importHolidays);
			}
		});
	}

})(jQuery);
