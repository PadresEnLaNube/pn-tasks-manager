/**
 * PN Tasks Manager - Booking Interface
 *
 * Handles the multi-step booking process for appointments
 *
 * @package    PN_TASKS_MANAGER
 * @since      1.0.13
 */

(function($) {
	'use strict';

	// Booking state
	const bookingState = {
		currentStep: 1,
		selectedDate: null,
		selectedTime: null,
		formData: {},
		availableSlots: [],
		dateAvailability: {},
		editMode: false,
		editingAppointmentId: null,
		userTimezone: null,
		businessTimezone: null,
		timezoneOffset: 0,
		adminMode: false
	};

	// List of common timezones for the selector
	const commonTimezones = [
		{ value: 'America/New_York', label: 'Eastern Time (US & Canada)' },
		{ value: 'America/Chicago', label: 'Central Time (US & Canada)' },
		{ value: 'America/Denver', label: 'Mountain Time (US & Canada)' },
		{ value: 'America/Los_Angeles', label: 'Pacific Time (US & Canada)' },
		{ value: 'America/Anchorage', label: 'Alaska' },
		{ value: 'Pacific/Honolulu', label: 'Hawaii' },
		{ value: 'Europe/London', label: 'London' },
		{ value: 'Europe/Paris', label: 'Paris, Madrid, Berlin' },
		{ value: 'Europe/Rome', label: 'Rome, Amsterdam, Brussels' },
		{ value: 'Europe/Athens', label: 'Athens, Istanbul, Helsinki' },
		{ value: 'Europe/Moscow', label: 'Moscow, St. Petersburg' },
		{ value: 'Asia/Dubai', label: 'Dubai, Abu Dhabi' },
		{ value: 'Asia/Karachi', label: 'Islamabad, Karachi' },
		{ value: 'Asia/Kolkata', label: 'Mumbai, Kolkata, New Delhi' },
		{ value: 'Asia/Bangkok', label: 'Bangkok, Hanoi, Jakarta' },
		{ value: 'Asia/Shanghai', label: 'Beijing, Shanghai, Hong Kong' },
		{ value: 'Asia/Tokyo', label: 'Tokyo, Osaka, Sapporo' },
		{ value: 'Australia/Sydney', label: 'Sydney, Melbourne' },
		{ value: 'Pacific/Auckland', label: 'Auckland, Wellington' }
	];

	// Initialize booking interface
	function initBooking() {
		// Initialize timezone functionality
		initTimezone();

		// Check for appointment management parameters in URL
		const urlParams = new URLSearchParams(window.location.search);
		const appointmentId = urlParams.get('appointment_id');
		const action = urlParams.get('action');
		const token = urlParams.get('token');

		if (appointmentId && token) {
			// Load appointment management interface
			loadAppointmentManagement(appointmentId, action, token);
			return;
		}

		// Show first step
		showStep(1);

		// Bind event handlers
		bindEvents();

		// Load initial data
		loadDateAvailability();

		// Check for existing appointments if email is pre-filled
		const emailField = $('#pn-tasks-manager-booking-email');
		if (emailField.length && emailField.val().trim()) {
			handleEmailCheck({ currentTarget: emailField[0] });
		}
	}

	// Bind all event handlers
	function bindEvents() {
		// Step navigation
		$(document).on('click', '[data-step-next]', handleNextStep);
		$(document).on('click', '[data-step-prev]', handlePrevStep);

		// Click on step indicators to navigate back
		$(document).on('click', '.pn-tasks-manager-booking-step', handleStepClick);

		// Calendar date selection (normal mode: only available, admin mode: all non-empty days)
		$(document).on('click', '.pn-tasks-manager-booking-calendar-day.available:not(.disabled)', handleDateSelect);
		$(document).on('click', '.pn-tasks-manager-booking-calendar-day:not(.empty)', handleAdminDateClick);

		// Time slot selection
		$(document).on('click', '.pn-tasks-manager-booking-timeslot.available:not(.disabled)', handleTimeSelect);

		// Form submission
		$(document).on('submit', '#pn-tasks-manager-booking-form', handleFormSubmit);

		// Email field blur - check for existing appointments
		$(document).on('blur', '#pn-tasks-manager-booking-email', handleEmailCheck);

		// Edit appointment button
		$(document).on('click', '.pn-tasks-manager-edit-appointment', handleEditAppointment);

		// Timezone change
		$(document).on('change', '#pn-tasks-manager-booking-user-timezone', handleTimezoneChange);
	}

	// Show specific step
	function showStep(step) {
		// Hide all steps
		$('.pn-tasks-manager-booking-step-content').addClass('pn-tasks-manager-booking-hidden');

		// Show target step
		$('#pn-tasks-manager-booking-step-' + step).removeClass('pn-tasks-manager-booking-hidden');

		// Update step indicators
		updateStepIndicators(step);

		// Update state
		bookingState.currentStep = step;

		// Render step content
		renderStepContent(step);

		// Scroll to top of booking container
		$('html, body').animate({
			scrollTop: $('.pn-tasks-manager-booking-container').offset().top - 50
		}, 400);
	}

	// Update step indicators in navigation
	function updateStepIndicators(currentStep) {
		$('.pn-tasks-manager-booking-step').each(function() {
			const stepNum = $(this).data('step');
			$(this).removeClass('active completed');

			if (stepNum < currentStep) {
				$(this).addClass('completed');
			} else if (stepNum === currentStep) {
				$(this).addClass('active');
			}
		});
	}

	// Render content for specific step
	function renderStepContent(step) {
		switch (step) {
			case 2:
				// Check if we have availability data, if not load it first
				if (Object.keys(bookingState.dateAvailability).length === 0) {
					loadDateAvailability();
				} else {
					renderCalendar();
				}
				break;
			case 3:
				if (bookingState.selectedDate) {
					loadTimeSlots(bookingState.selectedDate);
				}
				break;
			case 5:
				renderSummary();
				break;
		}
	}

	// Load date availability for calendar
	function loadDateAvailability() {
		const startDate = new Date();
		const endDate = new Date();

		const rangeMode = pnTasksManagerBooking.rangeMode || 'months';
		const rangeValue = pnTasksManagerBooking.rangeValue || 3;

		if (rangeMode === 'months') {
			// Show complete months
			endDate.setMonth(endDate.getMonth() + rangeValue);
			endDate.setDate(0); // Last day of the previous month (end of the range)
			endDate.setDate(endDate.getDate() + 1); // Add one day to include it
		} else {
			// Show specific days ahead
			endDate.setDate(endDate.getDate() + rangeValue);
		}

		const data = {
			action: 'pn_tasks_manager_ajax_nopriv',
			pn_tasks_manager_ajax_nopriv_type: 'pn_tasks_manager_booking_get_date_availability',
			start_date: formatDate(startDate),
			end_date: formatDate(endDate),
			shortcode_id: $('#pn-tasks-manager-booking-shortcode-id').val()
		};


		$.ajax({
			url: pnTasksManagerBooking.ajaxUrl,
			method: 'POST',
			data: data,
			success: function(response) {
				if (response && response.success) {
					bookingState.dateAvailability = response.data;
					renderCalendar();
				} else {
				}
			},
			error: function(xhr, status, error) {
			}
		});
	}

	// Render calendar with multiple months
	function renderCalendar() {
		const calendar = $('#pn-tasks-manager-booking-calendar');
		if (!calendar.length) return;

		calendar.empty();

		// Show loading if no availability data yet
		if (Object.keys(bookingState.dateAvailability).length === 0) {
			calendar.html('<div class="pn-tasks-manager-booking-loading">' +
				'<div class="pn-tasks-manager-loader-circle-wrapper">' +
				'<div class="pn-tasks-manager-text-align-center">' +
				'<div class="pn-tasks-manager-loader-circle pn-tasks-manager-booking-loader-large">' +
				'<div></div><div></div><div></div><div></div>' +
				'</div>' +
				'</div>' +
				'</div>' +
				'</div>');
			return;
		}

		const today = new Date();
		today.setHours(0, 0, 0, 0);

		const rangeMode = pnTasksManagerBooking.rangeMode || 'months';
		const rangeValue = pnTasksManagerBooking.rangeValue || 3;

		let monthsToRender;

		if (rangeMode === 'months') {
			// Show exact number of complete months
			monthsToRender = rangeValue;
		} else {
			// Calculate months needed to cover the days
			monthsToRender = Math.ceil(rangeValue / 30);
		}

		// Render calculated months
		for (let monthOffset = 0; monthOffset < monthsToRender; monthOffset++) {
			const monthDate = new Date(today.getFullYear(), today.getMonth() + monthOffset, 1);
			renderMonth(calendar, monthDate, today);
		}
	}

	// Render a single month
	function renderMonth(container, monthDate, today) {
		const monthContainer = $('<div class="pn-tasks-manager-booking-month">');

		// Month title
		const monthNames = pnTasksManagerBooking.i18n.months || [
			'January', 'February', 'March', 'April', 'May', 'June',
			'July', 'August', 'September', 'October', 'November', 'December'
		];
		const monthTitle = $('<h3 class="pn-tasks-manager-booking-month-title">');
		monthTitle.text(monthNames[monthDate.getMonth()] + ' ' + monthDate.getFullYear());
		monthContainer.append(monthTitle);

		// Calendar grid
		const monthGrid = $('<div class="pn-tasks-manager-booking-calendar-grid">');

		// Determine if week starts on Monday (European style) or Sunday (US style)
		const locale = (pnTasksManagerBooking.locale || 'en-US').replace('_', '-');
		const weekStartsOnMonday = !locale.startsWith('en-US');

		// Weekday headers - reorder if week starts on Monday
		let weekdays = pnTasksManagerBooking.i18n.weekdays || ['SUN', 'MON', 'TUE', 'WED', 'THU', 'FRI', 'SAT'];
		if (weekStartsOnMonday) {
			// Move Sunday to the end: [MON, TUE, WED, THU, FRI, SAT, SUN]
			weekdays = [...weekdays.slice(1), weekdays[0]];
		}
		weekdays.forEach(day => {
			monthGrid.append($('<div class="pn-tasks-manager-booking-calendar-header">').text(day));
		});

		// Get first and last day of month
		const firstDay = new Date(monthDate.getFullYear(), monthDate.getMonth(), 1);
		const lastDay = new Date(monthDate.getFullYear(), monthDate.getMonth() + 1, 0);

		// Add empty cells for days before month start
		let firstDayOfWeek = firstDay.getDay();
		if (weekStartsOnMonday) {
			// Convert Sunday=0 to Sunday=6, and shift others down by 1
			firstDayOfWeek = firstDayOfWeek === 0 ? 6 : firstDayOfWeek - 1;
		}
		for (let i = 0; i < firstDayOfWeek; i++) {
			monthGrid.append($('<div class="pn-tasks-manager-booking-calendar-day empty">'));
		}

		// Render actual days of the month
		const currentDate = new Date(firstDay);
		while (currentDate <= lastDay) {
			const dateStr = formatDate(currentDate);
			const dayElement = $('<div class="pn-tasks-manager-booking-calendar-day">');
			dayElement.text(currentDate.getDate());
			dayElement.attr('data-date', dateStr);

			// Check if past date
			const currentDateMidnight = new Date(currentDate);
			currentDateMidnight.setHours(0, 0, 0, 0);

			if (currentDateMidnight < today) {
				dayElement.addClass('disabled past');
			} else {
				// Check availability
				const availability = bookingState.dateAvailability[dateStr];
				if (availability === 'available') {
					dayElement.addClass('available');
				} else if (availability === 'fully_booked') {
					dayElement.addClass('unavailable fully-booked');
				} else if (availability === 'unavailable') {
					dayElement.addClass('unavailable holiday');

					// Add tooltip for holidays
					if (pnTasksManagerBooking.holidays && pnTasksManagerBooking.holidays[dateStr]) {
						const holidayName = pnTasksManagerBooking.holidays[dateStr].name || '';
						if (holidayName) {
							dayElement.addClass('pn-tasks-manager-tooltip');
							dayElement.attr('title', holidayName);
						}
					}
				} else {
					dayElement.addClass('unavailable');
				}
			}

			// Check if selected
			if (bookingState.selectedDate === dateStr) {
				dayElement.addClass('selected');
			}

			monthGrid.append(dayElement);
			currentDate.setDate(currentDate.getDate() + 1);
		}

		// Add empty cells to complete the grid
		let lastDayOfWeek = lastDay.getDay();
		if (weekStartsOnMonday) {
			// Convert Sunday=0 to Sunday=6, and shift others down by 1
			lastDayOfWeek = lastDayOfWeek === 0 ? 6 : lastDayOfWeek - 1;
		}
		const emptyCellsAfter = lastDayOfWeek === 6 ? 0 : 6 - lastDayOfWeek;
		for (let i = 0; i < emptyCellsAfter; i++) {
			monthGrid.append($('<div class="pn-tasks-manager-booking-calendar-day empty">'));
		}

		monthContainer.append(monthGrid);
		container.append(monthContainer);
	}

	// Handle date selection
	function handleDateSelect(e) {
		const date = $(e.currentTarget).data('date');

		// Admin mode: show date details popup instead of selecting
		if (bookingState.adminMode && pnTasksManagerBooking.isAdmin) {
			e.preventDefault();
			e.stopPropagation();
			showAdminDatePopup(date);
			return;
		}

		bookingState.selectedDate = date;

		// Update calendar UI
		$('.pn-tasks-manager-booking-calendar-day').removeClass('selected');
		$(e.currentTarget).addClass('selected');

		// Enable next button
		$('[data-step-next]').prop('disabled', false);
	}

	// Handle admin-only date click (for unavailable/past days in admin mode)
	function handleAdminDateClick(e) {
		// Only handle in admin mode for non-available days (available days are handled by handleDateSelect)
		if (!bookingState.adminMode || !pnTasksManagerBooking.isAdmin) {
			return;
		}
		var $day = $(e.currentTarget);
		if ($day.hasClass('available') && !$day.hasClass('disabled')) {
			return; // Already handled by handleDateSelect
		}
		var date = $day.data('date');
		if (date) {
			e.preventDefault();
			e.stopPropagation();
			showAdminDatePopup(date);
		}
	}

	// Load time slots for selected date
	function loadTimeSlots(date) {
		showLoading('#pn-tasks-manager-booking-timeslots-container');

		const data = {
			action: 'pn_tasks_manager_ajax_nopriv',
			pn_tasks_manager_ajax_nopriv_type: 'pn_tasks_manager_booking_get_slots',
			date: date,
			shortcode_id: $('#pn-tasks-manager-booking-shortcode-id').val()
		};


		$.ajax({
			url: pnTasksManagerBooking.ajaxUrl,
			method: 'POST',
			data: data,
			success: function(response) {
				if (response && response.success) {
					bookingState.availableSlots = response.data;
					renderTimeSlots();
				} else {
					showError('#pn-tasks-manager-booking-timeslots-container', pnTasksManagerBooking.i18n.noSlotsAvailable);
				}
			},
			error: function(xhr, status, error) {
				showError('#pn-tasks-manager-booking-timeslots-container', pnTasksManagerBooking.i18n.errorLoadingSlots);
			}
		});
	}

	// Render time slots
	function renderTimeSlots() {
		const containerWrapper = $('#pn-tasks-manager-booking-timeslots-container');
		if (!containerWrapper.length) return;

		// Recreate the inner container (it may have been removed by showLoading)
		let html = '<div id="pn-tasks-manager-booking-timeslots" class="pn-tasks-manager-booking-timeslots"></div>';

		// Add timezone info if offset exists
		if (bookingState.timezoneOffset !== 0) {
			const offsetHours = Math.abs(bookingState.timezoneOffset / 60);
			const offsetDisplay = bookingState.timezoneOffset > 0 ? `ahead` : `behind`;
			html = `<p class="pn-tasks-manager-booking-timezone-info">Times shown in your timezone (${bookingState.userTimezone})</p>` + html;
		}

		containerWrapper.html(html);
		const container = $('#pn-tasks-manager-booking-timeslots');

		if (!bookingState.availableSlots || bookingState.availableSlots.length === 0) {
			container.append($('<p>').text(pnTasksManagerBooking.i18n.noSlotsAvailable));
			return;
		}

		bookingState.availableSlots.forEach(slot => {
			// Convert time to user's timezone
			const convertedTime = convertTimeToUserTimezone(slot.time, bookingState.selectedDate);

			const slotElement = $('<div class="pn-tasks-manager-booking-timeslot">');
			slotElement.text(convertedTime.displayTime);
			slotElement.attr('data-time', slot.time); // Store original business time
			slotElement.attr('data-user-time', convertedTime.time); // Store converted user time
			slotElement.attr('data-display-time', convertedTime.displayTime);

			if (slot.available) {
				slotElement.addClass('available');
			} else {
				slotElement.addClass('booked');
			}

			if (bookingState.selectedTime === slot.time) {
				slotElement.addClass('selected');
			}

			container.append(slotElement);
		});
	}

	// Handle time selection
	function handleTimeSelect(e) {
		const time = $(e.currentTarget).data('time');
		bookingState.selectedTime = time;

		// Update UI
		$('.pn-tasks-manager-booking-timeslot').removeClass('selected');
		$(e.currentTarget).addClass('selected');

		// Enable next button
		$('[data-step-next]').prop('disabled', false);
	}

	// Handle next step
	function handleNextStep(e) {
		e.preventDefault();

		if (!validateCurrentStep()) {
			return;
		}

		if (bookingState.currentStep < 6) {
			showStep(bookingState.currentStep + 1);
		}
	}

	// Handle previous step
	function handlePrevStep(e) {
		e.preventDefault();

		if (bookingState.currentStep > 1) {
			showStep(bookingState.currentStep - 1);
		}
	}

	// Handle step indicator click
	function handleStepClick(e) {
		e.preventDefault();

		const clickedStep = parseInt($(e.currentTarget).data('step'));
		const currentStep = bookingState.currentStep;

		// Only allow clicking on completed steps (previous steps) and current step
		if (clickedStep < currentStep) {
			showStep(clickedStep);
		}
		// If clicking on current step, do nothing (already there)
		// If clicking on future step, do nothing (not allowed)
	}

	// Validate current step
	function validateCurrentStep() {
		switch (bookingState.currentStep) {
			case 2:
				if (!bookingState.selectedDate) {
					showMessage(pnTasksManagerBooking.i18n.selectDate, 'error');
					return false;
				}
				break;
			case 3:
				if (!bookingState.selectedTime) {
					showMessage(pnTasksManagerBooking.i18n.selectTime, 'error');
					return false;
				}
				break;
		}
		return true;
	}

	// Handle form submission
	function handleFormSubmit(e) {
		e.preventDefault();


		// Collect form data
		bookingState.formData = {
			name: $('#pn-tasks-manager-booking-name').val(),
			email: $('#pn-tasks-manager-booking-email').val(),
			notes: $('#pn-tasks-manager-booking-notes').val()
		};


		// Show confirmation step
		showStep(5);
	}

	// Render summary
	function renderSummary() {

		$('#pn-tasks-manager-booking-summary-date').text(formatDisplayDate(bookingState.selectedDate));

		// Show time in user's timezone
		const convertedTime = convertTimeToUserTimezone(bookingState.selectedTime, bookingState.selectedDate);
		let timeDisplay = convertedTime.displayTime;
		if (bookingState.timezoneOffset !== 0) {
			timeDisplay += ` (${bookingState.userTimezone})`;
		}
		$('#pn-tasks-manager-booking-summary-time').text(timeDisplay);

		$('#pn-tasks-manager-booking-summary-name').text(bookingState.formData.name);
		$('#pn-tasks-manager-booking-summary-email').text(bookingState.formData.email);

		if (bookingState.formData.notes) {
			$('#pn-tasks-manager-booking-summary-notes').text(bookingState.formData.notes);
			$('#pn-tasks-manager-booking-summary-notes-container').show();
		} else {
			$('#pn-tasks-manager-booking-summary-notes-container').hide();
		}
	}

	// Confirm and create/update appointment
	window.confirmBooking = function() {
		const button = $('#pn-tasks-manager-booking-confirm-btn');
		button.prop('disabled', true).text(pnTasksManagerBooking.i18n.processing);

		const data = {
			action: 'pn_tasks_manager_ajax_nopriv',
			pn_tasks_manager_ajax_nopriv_type: bookingState.editMode ? 'pn_tasks_manager_booking_update' : 'pn_tasks_manager_booking_create',
			pn_tasks_manager_ajax_nopriv_nonce: pnTasksManagerBooking.nonce,
			date: bookingState.selectedDate,
			time: bookingState.selectedTime,
			name: bookingState.formData.name,
			email: bookingState.formData.email,
			notes: bookingState.formData.notes,
			user_timezone: bookingState.userTimezone,
			business_timezone: bookingState.businessTimezone,
			shortcode_id: $('#pn-tasks-manager-booking-shortcode-id').val(),
			require_approval: $('#pn-tasks-manager-booking-require-approval').val(),
			notify_admin_email: $('#pn-tasks-manager-booking-notify-admin-email').val(),
			admin_email_override: $('#pn-tasks-manager-booking-admin-email').val(),
			page_url: window.location.href
		};

		// Collect custom field values
		const customFields = {};
		$('#pn-tasks-manager-booking-custom-fields').find('input, select, textarea').each(function() {
			const field = $(this);
			const name = field.attr('name');

			if (name && name.startsWith('custom_fields[')) {
				const fieldId = name.replace('custom_fields[', '').replace(']', '');

				if (field.attr('type') === 'checkbox') {
					customFields[fieldId] = field.is(':checked') ? field.val() : '';
				} else {
					customFields[fieldId] = field.val();
				}
			}
		});

		// Add custom fields to data if any exist
		if (Object.keys(customFields).length > 0) {
			data.custom_fields = JSON.stringify(customFields);
		}

		// Add appointment ID if in edit mode
		if (bookingState.editMode) {
			data.appointment_id = bookingState.editingAppointmentId;
		}

		const errorMessage = bookingState.editMode ? pnTasksManagerBooking.i18n.errorUpdating : pnTasksManagerBooking.i18n.errorCreating;

		$.ajax({
			url: pnTasksManagerBooking.ajaxUrl,
			method: 'POST',
			data: data,
			success: function(response) {
				if (response && response.success) {
					// Update success message for edit mode
					if (bookingState.editMode) {
						$('#pn-tasks-manager-booking-step-6 h2').text(pnTasksManagerBooking.i18n.appointmentUpdated);
						$('#pn-tasks-manager-booking-step-6 p').text(pnTasksManagerBooking.i18n.appointmentUpdatedMessage);
					}
					showStep(6);
				} else {
					showMessage(response.message || errorMessage, 'error');
					button.prop('disabled', false).text(pnTasksManagerBooking.i18n.confirm);
				}
			},
			error: function() {
				showMessage(errorMessage, 'error');
				button.prop('disabled', false).text(pnTasksManagerBooking.i18n.confirm);
			}
		});
	};

	// Check for existing appointments
	function handleEmailCheck(e) {
		const email = $(e.currentTarget).val().trim();

		// Validate email format
		if (!email || !isValidEmail(email)) {
			return;
		}

		// Clear previous notifications
		$('#pn-tasks-manager-existing-appointments').addClass('pn-tasks-manager-booking-hidden').html('');

		const data = {
			action: 'pn_tasks_manager_ajax_nopriv',
			pn_tasks_manager_ajax_nopriv_type: 'pn_tasks_manager_booking_check_existing',
			email: email
		};

		$.ajax({
			url: pnTasksManagerBooking.ajaxUrl,
			method: 'POST',
			data: data,
			success: function(response) {
				if (response && response.success && response.has_appointments) {
					showExistingAppointments(response.appointments);
				}
			},
			error: function(xhr, status, error) {
			}
		});
	}

	// Show existing appointments notification
	function showExistingAppointments(appointments) {
		const container = $('#pn-tasks-manager-existing-appointments');
		let html = '<div class="pn-tasks-manager-booking-message info">';
		html += '<h4>' + pnTasksManagerBooking.i18n.existingAppointmentsTitle + '</h4>';
		html += '<p>' + pnTasksManagerBooking.i18n.existingAppointmentsMessage + '</p>';

		appointments.forEach(function(appointment, index) {
			html += '<div class="pn-tasks-manager-existing-appointment" data-appointment-id="' + appointment.id + '">';
			html += '<strong>' + pnTasksManagerBooking.i18n.date + ':</strong> ' + formatDisplayDate(appointment.date) + '<br>';
			html += '<strong>' + pnTasksManagerBooking.i18n.time + ':</strong> ' + appointment.start_time + ' - ' + appointment.end_time + '<br>';
			if (appointment.notes) {
				html += '<strong>' + pnTasksManagerBooking.i18n.notes + ':</strong> ' + appointment.notes + '<br>';
			}
			html += '<div class="pn-tasks-manager-existing-appointment-actions" style="margin-top: 10px;">';
			html += '<button type="button" class="pn-tasks-manager-booking-btn pn-tasks-manager-booking-btn-primary pn-tasks-manager-booking-btn-small pn-tasks-manager-edit-appointment" data-appointment-id="' + appointment.id + '">';
			html += pnTasksManagerBooking.i18n.editAppointment;
			html += '</button>';
			html += '</div>';
			html += '</div>';
		});

		html += '</div>';

		container.html(html).removeClass('pn-tasks-manager-booking-hidden');

		// Disable form submission if there are active appointments and not in edit mode
		if (!bookingState.editMode) {
			$('#pn-tasks-manager-booking-form button[type="submit"]').prop('disabled', true);
		}
	}

	// Handle edit appointment
	function handleEditAppointment(e) {
		e.preventDefault();
		const appointmentId = $(e.currentTarget).data('appointment-id');

		// Get appointment data from the displayed info
		const appointmentDiv = $(e.currentTarget).closest('.pn-tasks-manager-existing-appointment');

		// Load appointment data via AJAX to get full details
		const data = {
			action: 'pn_tasks_manager_ajax_nopriv',
			pn_tasks_manager_ajax_nopriv_type: 'pn_tasks_manager_booking_get_appointment',
			appointment_id: appointmentId
		};

		$.ajax({
			url: pnTasksManagerBooking.ajaxUrl,
			method: 'POST',
			data: data,
			success: function(response) {
				if (response && response.success && response.appointment) {
					const appointment = response.appointment;

					// Set edit mode
					bookingState.editMode = true;
					bookingState.editingAppointmentId = appointmentId;
					bookingState.selectedDate = appointment.date;
					bookingState.selectedTime = appointment.start_time;

					// Pre-fill form data
					bookingState.formData = {
						name: appointment.user_name,
						email: appointment.user_email,
						phone: appointment.user_phone || '',
						notes: appointment.notes || ''
					};

					// Hide existing appointments message
					$('#pn-tasks-manager-existing-appointments').addClass('pn-tasks-manager-booking-hidden');

					// Enable form submission
					$('#pn-tasks-manager-booking-form button[type="submit"]').prop('disabled', false);

					// Update form title to indicate edit mode
					$('#pn-tasks-manager-booking-step-4 h2').text(pnTasksManagerBooking.i18n.editYourAppointment);
					$('#pn-tasks-manager-booking-step-4 .subtitle').text(pnTasksManagerBooking.i18n.editAppointmentSubtitle);

					// Change button text
					$('#pn-tasks-manager-booking-form button[type="submit"]').text(pnTasksManagerBooking.i18n.updateBooking);

					// Scroll to top
					$('html, body').animate({
						scrollTop: $('.pn-tasks-manager-booking-container').offset().top - 50
					}, 400);

					showMessage(pnTasksManagerBooking.i18n.editModeEnabled, 'info');
				} else {
					showMessage(pnTasksManagerBooking.i18n.errorLoadingAppointment, 'error');
				}
			},
			error: function(xhr, status, error) {
				showMessage(pnTasksManagerBooking.i18n.errorLoadingAppointment, 'error');
			}
		});
	}

	// Validate email format
	function isValidEmail(email) {
		const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
		return re.test(email);
	}

	// Utility functions
	function formatDate(date) {
		const year = date.getFullYear();
		const month = String(date.getMonth() + 1).padStart(2, '0');
		const day = String(date.getDate()).padStart(2, '0');
		return `${year}-${month}-${day}`;
	}

	function formatDisplayDate(dateStr) {
		const date = new Date(dateStr + 'T00:00:00');
		// Convert WordPress locale format (es_ES) to JavaScript format (es-ES)
		const locale = (pnTasksManagerBooking.locale || 'en-US').replace('_', '-');
		return date.toLocaleDateString(locale, {
			weekday: 'long',
			year: 'numeric',
			month: 'long',
			day: 'numeric'
		});
	}

	function showLoading(container) {
		$(container).html('<div class="pn-tasks-manager-booking-loading">' +
			'<div class="pn-tasks-manager-loader-circle-wrapper">' +
			'<div class="pn-tasks-manager-text-align-center">' +
			'<div class="pn-tasks-manager-loader-circle pn-tasks-manager-booking-loader-large">' +
			'<div></div><div></div><div></div><div></div>' +
			'</div>' +
			'</div>' +
			'</div>' +
			'</div>');
	}

	function hideLoading(container) {
		$(container).find('.pn-tasks-manager-booking-loading').remove();
	}

	function showMessage(message, type) {
		const messageEl = $('<div class="pn-tasks-manager-booking-message ' + type + '">').text(message);
		$('.pn-tasks-manager-booking-content').prepend(messageEl);

		setTimeout(function() {
			messageEl.fadeOut(function() {
				$(this).remove();
			});
		}, 5000);
	}

	function showError(container, message) {
		$(container).html('<div class="pn-tasks-manager-booking-message error">' + message + '</div>');
	}

	// ========================================
	// APPOINTMENT MANAGEMENT INTERFACE
	// ========================================

	/**
	 * Load appointment management interface from email link
	 */
	function loadAppointmentManagement(appointmentId, action, token) {
		// Hide all booking steps
		$('.pn-tasks-manager-booking-step-content').addClass('pn-tasks-manager-booking-hidden');
		$('.pn-tasks-manager-booking-steps').addClass('pn-tasks-manager-booking-hidden');

		// Show loading
		const container = $('.pn-tasks-manager-booking-container');
		container.prepend('<div class="pn-tasks-manager-booking-loading"><div class="pn-tasks-manager-spinner"></div></div>');

		// Load appointment data
		$.ajax({
			url: pnTasksManagerBooking.ajaxUrl,
			method: 'POST',
			dataType: 'json',
			data: {
				action: 'pn_tasks_manager_ajax_nopriv',
				pn_tasks_manager_ajax_nopriv_type: 'pn_tasks_manager_booking_get_appointment',
				appointment_id: appointmentId,
				token: token
			},
			success: function(response) {
				$('.pn-tasks-manager-booking-loading').remove();

				if (response && response.success && response.appointment) {
					if (action === 'cancel') {
						showCancelInterface(response.appointment, token);
					} else {
						showManageInterface(response.appointment, token);
					}
				} else {
					const errorMsg = response && response.message ? response.message : pnTasksManagerBooking.i18n.errorLoadingAppointment;
				showManagementError(errorMsg);
				}
			},
			error: function(xhr, status, error) {
				$('.pn-tasks-manager-booking-loading').remove();
				showManagementError(pnTasksManagerBooking.i18n.errorLoadingAppointment);
			}
		});
	}

	/**
	 * Show appointment management interface
	 */
	function showManageInterface(appointment, token) {
		const html = `
			<div class="pn-tasks-manager-appointment-management">
				<h2>${pnTasksManagerBooking.i18n.manageAppointment || 'Manage Your Appointment'}</h2>

				<div class="pn-tasks-manager-appointment-details">
					<div class="pn-tasks-manager-appointment-detail-item">
						<strong>${pnTasksManagerBooking.i18n.date}:</strong>
						<span>${formatDisplayDate(appointment.date)}</span>
					</div>
					<div class="pn-tasks-manager-appointment-detail-item">
						<strong>${pnTasksManagerBooking.i18n.time}:</strong>
						<span>${appointment.start_time} - ${appointment.end_time}</span>
					</div>
					<div class="pn-tasks-manager-appointment-detail-item">
						<strong>${pnTasksManagerBooking.i18n.name}:</strong>
						<span>${appointment.user_name}</span>
					</div>
					<div class="pn-tasks-manager-appointment-detail-item">
						<strong>${pnTasksManagerBooking.i18n.email}:</strong>
						<span>${appointment.user_email}</span>
					</div>
					${appointment.user_phone ? `
						<div class="pn-tasks-manager-appointment-detail-item">
							<strong>${pnTasksManagerBooking.i18n.phone}:</strong>
							<span>${appointment.user_phone}</span>
						</div>
					` : ''}
					${appointment.notes ? `
						<div class="pn-tasks-manager-appointment-detail-item">
							<strong>${pnTasksManagerBooking.i18n.notes}:</strong>
							<span>${appointment.notes}</span>
						</div>
					` : ''}
				</div>

				<div class="pn-tasks-manager-appointment-actions">
					<button type="button" class="pn-tasks-manager-booking-btn pn-tasks-manager-booking-btn-primary" id="pn-tasks-manager-edit-appointment-btn">
						${pnTasksManagerBooking.i18n.modifyAppointment || 'Modify Appointment'}
					</button>
					<button type="button" class="pn-tasks-manager-booking-btn pn-tasks-manager-booking-btn-danger" id="pn-tasks-manager-cancel-appointment-btn">
						${pnTasksManagerBooking.i18n.cancelAppointment || 'Cancel Appointment'}
					</button>
					<button type="button" class="pn-tasks-manager-booking-btn pn-tasks-manager-booking-btn-secondary" id="pn-tasks-manager-new-appointment-btn">
						${pnTasksManagerBooking.i18n.bookNewAppointment || 'Book New Appointment'}
					</button>
				</div>

				<div id="pn-tasks-manager-management-message"></div>
			</div>
		`;

		$('.pn-tasks-manager-booking-container').html(html);

		// Bind action buttons
		$('#pn-tasks-manager-edit-appointment-btn').on('click', function() {
			startEditingAppointment(appointment, token);
		});

		$('#pn-tasks-manager-cancel-appointment-btn').on('click', function() {
			showCancelInterface(appointment, token);
		});

		$('#pn-tasks-manager-new-appointment-btn').on('click', function() {
			bookNewAppointment();
		});
	}

	/**
	 * Show cancel appointment interface
	 */
	function showCancelInterface(appointment, token) {
		const html = `
			<div class="pn-tasks-manager-appointment-management">
				<h2>${pnTasksManagerBooking.i18n.cancelAppointment || 'Cancel Appointment'}</h2>

				<div class="pn-tasks-manager-booking-message warning">
					<p>${pnTasksManagerBooking.i18n.cancelWarning || 'Are you sure you want to cancel this appointment?'}</p>
				</div>

				<div class="pn-tasks-manager-appointment-details">
					<div class="pn-tasks-manager-appointment-detail-item">
						<strong>${pnTasksManagerBooking.i18n.date}:</strong>
						<span>${formatDisplayDate(appointment.date)}</span>
					</div>
					<div class="pn-tasks-manager-appointment-detail-item">
						<strong>${pnTasksManagerBooking.i18n.time}:</strong>
						<span>${appointment.start_time} - ${appointment.end_time}</span>
					</div>
				</div>

				<div class="pn-tasks-manager-booking-form-group">
					<label for="pn-tasks-manager-cancel-reason">${pnTasksManagerBooking.i18n.cancelReason || 'Reason for cancellation (optional)'}:</label>
					<textarea id="pn-tasks-manager-cancel-reason" class="pn-tasks-manager-booking-input" rows="3"></textarea>
				</div>

				<div class="pn-tasks-manager-appointment-actions">
					<button type="button" class="pn-tasks-manager-booking-btn pn-tasks-manager-booking-btn-danger" id="pn-tasks-manager-confirm-cancel-btn">
						${pnTasksManagerBooking.i18n.confirmCancel || 'Confirm Cancellation'}
					</button>
					<button type="button" class="pn-tasks-manager-booking-btn pn-tasks-manager-booking-btn-secondary" id="pn-tasks-manager-back-to-manage-btn">
						${pnTasksManagerBooking.i18n.back || 'Back'}
					</button>
				</div>

				<div id="pn-tasks-manager-management-message"></div>
			</div>
		`;

		$('.pn-tasks-manager-booking-container').html(html);

		// Bind buttons
		$('#pn-tasks-manager-confirm-cancel-btn').on('click', function() {
			confirmCancelAppointment(appointment.id, token);
		});

		$('#pn-tasks-manager-back-to-manage-btn').on('click', function() {
			showManageInterface(appointment, token);
		});
	}

	/**
	 * Start editing appointment
	 */
	function startEditingAppointment(appointment, token) {
		// Set edit mode
		bookingState.editMode = true;
		bookingState.editingAppointmentId = appointment.id;
		bookingState.editingAppointmentToken = token;

		// Pre-fill form data
		bookingState.formData = {
			name: appointment.user_name,
			email: appointment.user_email,
			phone: appointment.user_phone || '',
			notes: appointment.notes || ''
		};

		// Pre-select date and time
		bookingState.selectedDate = appointment.date;
		bookingState.selectedTime = appointment.start_time;

		// Reload booking interface
		location.href = location.pathname;
	}

	/**
	 * Confirm appointment cancellation
	 */
	function confirmCancelAppointment(appointmentId, token) {
		const button = $('#pn-tasks-manager-confirm-cancel-btn');
		const originalText = button.text();
		button.prop('disabled', true).text(pnTasksManagerBooking.i18n.processing || 'Processing...');

		const reason = $('#pn-tasks-manager-cancel-reason').val();

		$.ajax({
			url: pnTasksManagerBooking.ajaxUrl,
			method: 'POST',
			data: {
				action: 'pn_tasks_manager_ajax_nopriv',
				pn_tasks_manager_ajax_nopriv_type: 'pn_tasks_manager_booking_cancel',
				appointment_id: appointmentId,
				token: token,
				reason: reason
			},
			success: function(response) {
				if (response && response.success) {
					$('.pn-tasks-manager-appointment-management').html(`
						<div class="pn-tasks-manager-booking-message success">
							<h2>${pnTasksManagerBooking.i18n.appointmentCancelled || 'Appointment Cancelled'}</h2>
							<p>${pnTasksManagerBooking.i18n.appointmentCancelledMessage || 'Your appointment has been successfully cancelled.'}</p>
							<button type="button" class="pn-tasks-manager-booking-btn pn-tasks-manager-booking-btn-primary" id="pn-tasks-manager-new-appointment-btn">
								${pnTasksManagerBooking.i18n.bookNewAppointment || 'Book New Appointment'}
							</button>
						</div>
					`);

					$('#pn-tasks-manager-new-appointment-btn').on('click', bookNewAppointment);
				} else {
					showMessage(response.message || pnTasksManagerBooking.i18n.errorCancellingAppointment, 'error');
					button.prop('disabled', false).text(originalText);
				}
			},
			error: function() {
				showMessage(pnTasksManagerBooking.i18n.errorCancellingAppointment || 'Error cancelling appointment', 'error');
				button.prop('disabled', false).text(originalText);
			}
		});
	}

	/**
	 * Book new appointment (clear URL params and reload)
	 */
	function bookNewAppointment() {
		// Clear URL parameters and reload
		window.location.href = window.location.pathname;
	}

	/**
	 * Show management error
	 */
	function showManagementError(message) {
		const html = `
			<div class="pn-tasks-manager-appointment-management">
				<div class="pn-tasks-manager-booking-message error">
					<h2>${pnTasksManagerBooking.i18n.error || 'Error'}</h2>
					<p>${message}</p>
					<button type="button" class="pn-tasks-manager-booking-btn pn-tasks-manager-booking-btn-primary" id="pn-tasks-manager-new-appointment-btn">
						${pnTasksManagerBooking.i18n.bookNewAppointment || 'Book New Appointment'}
					</button>
				</div>
			</div>
		`;

		$('.pn-tasks-manager-booking-container').html(html);
		$('#pn-tasks-manager-new-appointment-btn').on('click', bookNewAppointment);
	}

	/**
	 * Initialize timezone functionality
	 */
	function initTimezone() {
		// Get business timezone from hidden field
		const businessTimezone = $('#pn-tasks-manager-booking-business-timezone').val();
		bookingState.businessTimezone = businessTimezone || 'UTC';

		// Check if timezone selector is visible
		const showTimezoneSelector = $('#pn-tasks-manager-booking-show-timezone').val();

		if (showTimezoneSelector === '1' || showTimezoneSelector === '') {
			// Detect user's timezone from browser
			const detectedTimezone = Intl.DateTimeFormat().resolvedOptions().timeZone;
			bookingState.userTimezone = detectedTimezone;

			// Populate timezone selector
			populateTimezoneSelector(detectedTimezone);

			// Calculate initial timezone offset
			calculateTimezoneOffset();
		} else {
			// Use business timezone as user timezone (no conversion)
			bookingState.userTimezone = bookingState.businessTimezone;
			bookingState.timezoneOffset = 0;
		}
	}

	/**
	 * Populate timezone selector with common timezones
	 */
	function populateTimezoneSelector(selectedTimezone) {
		const $select = $('#pn-tasks-manager-booking-user-timezone');
		if (!$select.length) return;

		// Clear existing options
		$select.empty();

		// Add detected timezone first if not in common list
		const isInCommonList = commonTimezones.some(tz => tz.value === selectedTimezone);
		if (!isInCommonList && selectedTimezone) {
			$select.append(`<option value="${selectedTimezone}" selected>${selectedTimezone} (Detected)</option>`);
			$select.append('<option disabled>───────────</option>');
		}

		// Add common timezones
		commonTimezones.forEach(function(tz) {
			const isSelected = tz.value === selectedTimezone;
			$select.append(`<option value="${tz.value}" ${isSelected ? 'selected' : ''}>${tz.label}</option>`);
		});
	}

	/**
	 * Handle timezone change
	 */
	function handleTimezoneChange(e) {
		const newTimezone = $(e.currentTarget).val();
		bookingState.userTimezone = newTimezone;

		// Recalculate timezone offset
		calculateTimezoneOffset();

		// Reload calendar if on step 2 or later
		if (bookingState.currentStep >= 2) {
			loadDateAvailability();
		}

		// Reload time slots if date is selected
		if (bookingState.selectedDate && bookingState.currentStep >= 3) {
			loadTimeSlots(bookingState.selectedDate);
		}
	}

	/**
	 * Calculate timezone offset between user and business timezone
	 */
	function calculateTimezoneOffset() {
		try {
			// Create a reference date
			const now = new Date();

			// Get offset for business timezone
			const businessDate = new Date(now.toLocaleString('en-US', { timeZone: bookingState.businessTimezone }));
			const utcDate = new Date(now.toLocaleString('en-US', { timeZone: 'UTC' }));
			const businessOffset = (businessDate - utcDate) / (1000 * 60); // in minutes

			// Get offset for user timezone
			const userDate = new Date(now.toLocaleString('en-US', { timeZone: bookingState.userTimezone }));
			const userOffset = (userDate - utcDate) / (1000 * 60); // in minutes

			// Calculate difference (positive means user is ahead of business)
			bookingState.timezoneOffset = userOffset - businessOffset;
		} catch (error) {
			bookingState.timezoneOffset = 0;
		}
	}

	/**
	 * Convert time from business timezone to user timezone
	 * @param {string} timeString - Time in format "HH:MM"
	 * @param {string} dateString - Date in format "YYYY-MM-DD"
	 * @returns {object} - {time: "HH:MM", date: "YYYY-MM-DD", displayTime: "HH:MM AM/PM"}
	 */
	function convertTimeToUserTimezone(timeString, dateString) {
		try {
			// Parse time components
			const [hours, minutes] = timeString.split(':').map(Number);

			// Create date in business timezone
			const businessDate = new Date(`${dateString}T${timeString}:00`);

			// Apply timezone offset
			const userDate = new Date(businessDate.getTime() + (bookingState.timezoneOffset * 60 * 1000));

			// Format time
			const userHours = userDate.getHours();
			const userMinutes = userDate.getMinutes();
			const userTime = `${String(userHours).padStart(2, '0')}:${String(userMinutes).padStart(2, '0')}`;

			// Format display time (12-hour format)
			const displayHours = userHours % 12 || 12;
			const ampm = userHours < 12 ? 'AM' : 'PM';
			const displayTime = `${displayHours}:${String(userMinutes).padStart(2, '0')} ${ampm}`;

			// Format date
			const userDateString = userDate.toISOString().split('T')[0];

			return {
				time: userTime,
				date: userDateString,
				displayTime: displayTime,
				originalTime: timeString,
				originalDate: dateString
			};
		} catch (error) {
			return {
				time: timeString,
				date: dateString,
				displayTime: timeString,
				originalTime: timeString,
				originalDate: dateString
			};
		}
	}

	// ===== Admin Appointment Management Panel =====
	if ($('#pn-tasks-manager-booking-admin-toggle').length) {
		// Toggle panel
		$(document).on('click', '#pn-tasks-manager-booking-admin-toggle', function() {
			var $panel = $(this).closest('.pn-tasks-manager-booking-admin-panel-listing');
			var $body = $panel.find('.pn-tasks-manager-booking-admin-panel-body');
			$panel.toggleClass('open');
			$body.slideToggle(300);

			// Load appointments on first open
			if (!$panel.data('loaded')) {
				$panel.data('loaded', true);
				loadAdminAppointments('all');
			}
		});

		// Filter tabs
		$(document).on('click', '.pn-tasks-manager-booking-admin-filter', function() {
			var filter = $(this).data('filter');
			$('.pn-tasks-manager-booking-admin-filter').removeClass('active').addClass('pn-tasks-manager-btn-transparent');
			$(this).addClass('active').removeClass('pn-tasks-manager-btn-transparent');
			loadAdminAppointments(filter);
		});

		// Approve appointment
		$(document).on('click', '.pn-tasks-manager-booking-admin-approve', function() {
			var appointmentId = $(this).data('appointment-id');
			var $btn = $(this);
			$btn.prop('disabled', true).text(pnTasksManagerBooking.i18n.processing || 'Processing...');

			$.ajax({
				url: pnTasksManagerBooking.ajaxUrl,
				type: 'POST',
				data: {
					action: 'pn_tasks_manager_ajax',
					pn_tasks_manager_ajax_type: 'approve_appointment',
					pn_tasks_manager_ajax_nonce: pnTasksManagerBooking.nonce,
					appointment_id: appointmentId
				},
				dataType: 'json',
				success: function(response) {
					if (response && response.success) {
						// Reload current filter
						var activeFilter = $('.pn-tasks-manager-booking-admin-filter.active').data('filter');
						loadAdminAppointments(activeFilter);
					} else {
						alert(response.message || pnTasksManagerBooking.i18n.error);
						$btn.prop('disabled', false).text(pnTasksManagerBooking.i18n.confirm || 'Approve');
					}
				},
				error: function() {
					alert(pnTasksManagerBooking.i18n.error);
					$btn.prop('disabled', false).text(pnTasksManagerBooking.i18n.confirm || 'Approve');
				}
			});
		});

		// Reject appointment
		$(document).on('click', '.pn-tasks-manager-booking-admin-reject', function() {
			if (!confirm(pnTasksManagerBooking.i18n.cancelWarning || 'Are you sure?')) {
				return;
			}
			var appointmentId = $(this).data('appointment-id');
			var $btn = $(this);
			$btn.prop('disabled', true).text(pnTasksManagerBooking.i18n.processing || 'Processing...');

			$.ajax({
				url: pnTasksManagerBooking.ajaxUrl,
				type: 'POST',
				data: {
					action: 'pn_tasks_manager_ajax',
					pn_tasks_manager_ajax_type: 'reject_appointment',
					pn_tasks_manager_ajax_nonce: pnTasksManagerBooking.nonce,
					appointment_id: appointmentId
				},
				dataType: 'json',
				success: function(response) {
					if (response && response.success) {
						var activeFilter = $('.pn-tasks-manager-booking-admin-filter.active').data('filter');
						loadAdminAppointments(activeFilter);
					} else {
						alert(response.message || pnTasksManagerBooking.i18n.error);
						$btn.prop('disabled', false).text(pnTasksManagerBooking.i18n.cancelAppointment || 'Reject');
					}
				},
				error: function() {
					alert(pnTasksManagerBooking.i18n.error);
					$btn.prop('disabled', false).text(pnTasksManagerBooking.i18n.cancelAppointment || 'Reject');
				}
			});
		});

		// Set appointment to pending
		$(document).on('click', '.pn-tasks-manager-booking-admin-set-pending', function() {
			var appointmentId = $(this).data('appointment-id');
			var $btn = $(this);
			$btn.prop('disabled', true).text(pnTasksManagerBooking.i18n.processing || 'Processing...');

			$.ajax({
				url: pnTasksManagerBooking.ajaxUrl,
				type: 'POST',
				data: {
					action: 'pn_tasks_manager_ajax',
					pn_tasks_manager_ajax_type: 'set_appointment_pending',
					pn_tasks_manager_ajax_nonce: pnTasksManagerBooking.nonce,
					appointment_id: appointmentId
				},
				dataType: 'json',
				success: function(response) {
					if (response && response.success) {
						var activeFilter = $('.pn-tasks-manager-booking-admin-filter.active').data('filter');
						loadAdminAppointments(activeFilter);
					} else {
						alert(response.message || pnTasksManagerBooking.i18n.error);
						$btn.prop('disabled', false).text(pnTasksManagerBooking.i18n.setPending || 'Set Pending');
					}
				},
				error: function() {
					alert(pnTasksManagerBooking.i18n.error);
					$btn.prop('disabled', false).text(pnTasksManagerBooking.i18n.setPending || 'Set Pending');
				}
			});
		});
	}

	function loadAdminAppointments(filter) {
		var $wrapper = $('.pn-tasks-manager-booking-admin-table-wrapper');
		var $tbody = $('#pn-tasks-manager-booking-admin-appointments');
		if ($tbody.length) {
			$tbody.html('<tr><td colspan="6" class="pn-tasks-manager-text-align-center">' + (pnTasksManagerBooking.i18n.loading || 'Loading...') + '</td></tr>');
		}

		$.ajax({
			url: pnTasksManagerBooking.ajaxUrl,
			type: 'POST',
			data: {
				action: 'pn_tasks_manager_ajax',
				pn_tasks_manager_ajax_type: 'get_appointments_list',
				pn_tasks_manager_ajax_nonce: pnTasksManagerBooking.nonce,
				shortcode_id: $('#pn-tasks-manager-booking-shortcode-id').val(),
				status_filter: filter
			},
			dataType: 'json',
			success: function(response) {
				if (response && response.success && response.appointments) {
					renderAdminAppointments(response.appointments);
				} else {
					$('#pn-tasks-manager-booking-admin-appointments').html('<tr><td colspan="6" class="pn-tasks-manager-text-align-center">' + (pnTasksManagerBooking.i18n.error || 'Error loading appointments.') + '</td></tr>');
				}
			},
			error: function() {
				$('#pn-tasks-manager-booking-admin-appointments').html('<tr><td colspan="6" class="pn-tasks-manager-text-align-center">' + (pnTasksManagerBooking.i18n.error || 'Error loading appointments.') + '</td></tr>');
			}
		});
	}

	function renderAdminAppointments(appointments) {
		var $tableWrapper = $('#pn-tasks-manager-booking-admin-appointments').closest('.pn-tasks-manager-booking-admin-table-wrapper');

		if (!appointments.length) {
			$tableWrapper.html(
				'<table class="pn-tasks-manager-booking-admin-table"><thead><tr>' +
				'<th>' + (pnTasksManagerBooking.i18n.date || 'Date') + '</th>' +
				'<th>' + (pnTasksManagerBooking.i18n.time || 'Time') + '</th>' +
				'<th>' + (pnTasksManagerBooking.i18n.name || 'Client') + '</th>' +
				'<th>' + (pnTasksManagerBooking.i18n.email || 'Email') + '</th>' +
				'<th>' + (pnTasksManagerBooking.i18n.statusLabel || 'Status') + '</th>' +
				'<th>' + (pnTasksManagerBooking.i18n.actionsLabel || 'Actions') + '</th>' +
				'</tr></thead><tbody id="pn-tasks-manager-booking-admin-appointments">' +
				'<tr><td colspan="6" class="pn-tasks-manager-text-align-center">' + (pnTasksManagerBooking.i18n.noAppointments || 'No appointments found.') + '</td></tr>' +
				'</tbody></table>'
			);
			return;
		}

		// Separate into upcoming and past
		var today = new Date();
		today.setHours(0, 0, 0, 0);
		var todayStr = today.getFullYear() + '-' + String(today.getMonth() + 1).padStart(2, '0') + '-' + String(today.getDate()).padStart(2, '0');

		var upcoming = [];
		var past = [];
		for (var i = 0; i < appointments.length; i++) {
			if (appointments[i].date < todayStr) {
				past.push(appointments[i]);
			} else {
				upcoming.push(appointments[i]);
			}
		}

		var theadHtml = '<thead><tr>' +
			'<th>' + (pnTasksManagerBooking.i18n.date || 'Date') + '</th>' +
			'<th>' + (pnTasksManagerBooking.i18n.time || 'Time') + '</th>' +
			'<th>' + (pnTasksManagerBooking.i18n.name || 'Client') + '</th>' +
			'<th>' + (pnTasksManagerBooking.i18n.email || 'Email') + '</th>' +
			'<th>' + (pnTasksManagerBooking.i18n.statusLabel || 'Status') + '</th>' +
			'<th>' + (pnTasksManagerBooking.i18n.actionsLabel || 'Actions') + '</th>' +
			'</tr></thead>';

		var fullHtml = '';

		// Upcoming appointments table
		if (upcoming.length) {
			fullHtml += '<table class="pn-tasks-manager-booking-admin-table">' + theadHtml + '<tbody id="pn-tasks-manager-booking-admin-appointments">';
			fullHtml += buildAppointmentRows(upcoming, false);
			fullHtml += '</tbody></table>';
		} else {
			fullHtml += '<table class="pn-tasks-manager-booking-admin-table">' + theadHtml + '<tbody id="pn-tasks-manager-booking-admin-appointments">';
			fullHtml += '<tr><td colspan="6" class="pn-tasks-manager-text-align-center">' + (pnTasksManagerBooking.i18n.noUpcomingAppointments || 'No upcoming appointments.') + '</td></tr>';
			fullHtml += '</tbody></table>';
		}

		// Past appointments in collapsible toggle
		if (past.length) {
			fullHtml += '<div class="pn-tasks-manager-booking-admin-past-section">';
			fullHtml += '<div class="pn-tasks-manager-booking-admin-past-toggle" id="pn-tasks-manager-booking-admin-past-toggle">';
			fullHtml += '<i class="material-icons-outlined pn-tasks-manager-booking-admin-past-toggle-icon">expand_more</i>';
			fullHtml += '<span>' + (pnTasksManagerBooking.i18n.pastAppointments || 'Past Appointments') + ' (' + past.length + ')</span>';
			fullHtml += '</div>';
			fullHtml += '<div class="pn-tasks-manager-booking-admin-past-body" style="display: none;">';
			fullHtml += '<table class="pn-tasks-manager-booking-admin-table pn-tasks-manager-booking-admin-table-past">' + theadHtml + '<tbody>';
			fullHtml += buildAppointmentRows(past, true);
			fullHtml += '</tbody></table>';
			fullHtml += '</div>';
			fullHtml += '</div>';
		}

		$tableWrapper.html(fullHtml);
	}

	function buildAppointmentRows(appointments, isPast) {
		var html = '';
		for (var i = 0; i < appointments.length; i++) {
			var apt = appointments[i];
			var statusClass = 'pn-tasks-manager-booking-admin-status-' + apt.status;
			var statusLabel = apt.status.charAt(0).toUpperCase() + apt.status.slice(1);
			var rowClass = isPast ? ' class="pn-tasks-manager-booking-admin-row-past"' : '';

			html += '<tr' + rowClass + '>';
			html += '<td>' + escapeHtml(apt.date);
			if (isPast) {
				html += ' <span class="pn-tasks-manager-booking-admin-badge-past">' + (pnTasksManagerBooking.i18n.pastBadge || 'Past') + '</span>';
			}
			html += '</td>';
			html += '<td>' + escapeHtml(apt.start_time) + ' - ' + escapeHtml(apt.end_time) + '</td>';
			html += '<td>' + escapeHtml(apt.user_name) + '</td>';
			html += '<td>' + escapeHtml(apt.user_email) + '</td>';
			html += '<td><span class="pn-tasks-manager-booking-admin-status ' + statusClass + '">' + statusLabel + '</span></td>';
			html += '<td class="pn-tasks-manager-booking-admin-actions">';

			// View details button (all statuses)
			html += '<button type="button" class="pn-tasks-manager-booking-admin-icon-btn pn-tasks-manager-booking-admin-view-details" data-appointment-id="' + apt.id + '" title="' + (pnTasksManagerBooking.i18n.viewDetails || 'View Details') + '"><i class="material-icons-outlined">visibility</i></button>';

			// Admin notes button (all statuses)
			html += '<button type="button" class="pn-tasks-manager-booking-admin-icon-btn pn-tasks-manager-booking-admin-notes-btn" data-appointment-id="' + apt.id + '" title="' + (pnTasksManagerBooking.i18n.adminNotes || 'Admin Notes') + '"><i class="material-icons-outlined">note_add</i></button>';

			if (!isPast) {
				if (apt.status === 'pending') {
					html += '<button type="button" class="pn-tasks-manager-booking-admin-icon-btn pn-tasks-manager-booking-admin-approve" data-appointment-id="' + apt.id + '" title="' + (pnTasksManagerBooking.i18n.approve || 'Approve') + '"><i class="material-icons-outlined">check_circle</i></button>';
					html += '<button type="button" class="pn-tasks-manager-booking-admin-icon-btn pn-tasks-manager-booking-admin-icon-btn-danger pn-tasks-manager-booking-admin-reject" data-appointment-id="' + apt.id + '" title="' + (pnTasksManagerBooking.i18n.reject || 'Reject') + '"><i class="material-icons-outlined">cancel</i></button>';
				} else if (apt.status === 'confirmed') {
					html += '<button type="button" class="pn-tasks-manager-booking-admin-icon-btn pn-tasks-manager-booking-admin-set-pending" data-appointment-id="' + apt.id + '" title="' + (pnTasksManagerBooking.i18n.setPending || 'Set Pending') + '"><i class="material-icons-outlined">hourglass_top</i></button>';
					html += '<button type="button" class="pn-tasks-manager-booking-admin-icon-btn pn-tasks-manager-booking-admin-icon-btn-danger pn-tasks-manager-booking-admin-reject" data-appointment-id="' + apt.id + '" title="' + (pnTasksManagerBooking.i18n.cancel || 'Cancel') + '"><i class="material-icons-outlined">cancel</i></button>';
				} else if (apt.status === 'cancelled') {
					html += '<button type="button" class="pn-tasks-manager-booking-admin-icon-btn pn-tasks-manager-booking-admin-approve" data-appointment-id="' + apt.id + '" title="' + (pnTasksManagerBooking.i18n.approve || 'Approve') + '"><i class="material-icons-outlined">check_circle</i></button>';
					html += '<button type="button" class="pn-tasks-manager-booking-admin-icon-btn pn-tasks-manager-booking-admin-set-pending" data-appointment-id="' + apt.id + '" title="' + (pnTasksManagerBooking.i18n.setPending || 'Set Pending') + '"><i class="material-icons-outlined">hourglass_top</i></button>';
				}
			}

			html += '</td>';
			html += '</tr>';
		}
		return html;
	}

	// ===== View Appointment Details =====
	$(document).on('click', '.pn-tasks-manager-booking-admin-view-details', function() {
		var appointmentId = $(this).data('appointment-id');
		var $btn = $(this);
		$btn.prop('disabled', true);

		$.ajax({
			url: pnTasksManagerBooking.ajaxUrl,
			type: 'POST',
			data: {
				action: 'pn_tasks_manager_ajax',
				pn_tasks_manager_ajax_type: 'pn_tasks_manager_appointment_view',
				pn_tasks_manager_ajax_nonce: pnTasksManagerBooking.nonce,
				appointment_id: appointmentId
			},
			dataType: 'json',
			success: function(response) {
				$btn.prop('disabled', false);
				if (response && response.error_key === '' && response.html) {
					showAppointmentDetailsPopup(response.html);
				} else {
					alert(response.error_content || pnTasksManagerBooking.i18n.error || 'Error loading appointment details.');
				}
			},
			error: function() {
				$btn.prop('disabled', false);
				alert(pnTasksManagerBooking.i18n.error || 'Error loading appointment details.');
			}
		});
	});

	function showAppointmentDetailsPopup(html) {
		var $popup = $('#pn-tasks-manager-booking-details-popup');
		var $overlay = $('#pn-tasks-manager-booking-details-overlay');

		if (!$popup.length) {
			// Create popup dynamically if template markup not present
			$('body').append(
				'<div id="pn-tasks-manager-booking-details-overlay" class="pn-tasks-manager-popup-overlay"></div>' +
				'<div id="pn-tasks-manager-booking-details-popup" class="pn-tasks-manager-popup pn-tasks-manager-popup-size-medium">' +
				'<div class="pn-tasks-manager-popup-content" id="pn-tasks-manager-booking-details-popup-content"></div>' +
				'</div>'
			);
			$popup = $('#pn-tasks-manager-booking-details-popup');
			$overlay = $('#pn-tasks-manager-booking-details-overlay');
		}

		$('#pn-tasks-manager-booking-details-popup-content').html(html);
		$popup.addClass('pn-tasks-manager-popup-active');
		$overlay.addClass('pn-tasks-manager-popup-overlay-active');

		// Close handlers
		$overlay.off('click.detailsPopup').on('click.detailsPopup', function() {
			closeAppointmentDetailsPopup();
		});
		$popup.find('.pn-tasks-manager-popup-close-wrapper').off('click.detailsPopup').on('click.detailsPopup', function() {
			closeAppointmentDetailsPopup();
		});
	}

	function closeAppointmentDetailsPopup() {
		$('#pn-tasks-manager-booking-details-popup').removeClass('pn-tasks-manager-popup-active');
		$('#pn-tasks-manager-booking-details-overlay').removeClass('pn-tasks-manager-popup-overlay-active');
	}

	// ===== Past Appointments Toggle =====
	$(document).on('click', '#pn-tasks-manager-booking-admin-past-toggle', function() {
		var $section = $(this).closest('.pn-tasks-manager-booking-admin-past-section');
		var $body = $section.find('.pn-tasks-manager-booking-admin-past-body');
		$section.toggleClass('open');
		$body.slideToggle(300);
	});

	// ===== Admin Notes =====
	$(document).on('click', '.pn-tasks-manager-booking-admin-notes-btn', function() {
		var appointmentId = $(this).data('appointment-id');
		showAdminNotesPopup(appointmentId);
	});

	function showAdminNotesPopup(appointmentId) {
		var $popup = $('#pn-tasks-manager-booking-details-popup');
		var $overlay = $('#pn-tasks-manager-booking-details-overlay');

		if (!$popup.length) {
			$('body').append(
				'<div id="pn-tasks-manager-booking-details-overlay" class="pn-tasks-manager-popup-overlay"></div>' +
				'<div id="pn-tasks-manager-booking-details-popup" class="pn-tasks-manager-popup pn-tasks-manager-popup-size-medium">' +
				'<div class="pn-tasks-manager-popup-content" id="pn-tasks-manager-booking-details-popup-content"></div>' +
				'</div>'
			);
			$popup = $('#pn-tasks-manager-booking-details-popup');
			$overlay = $('#pn-tasks-manager-booking-details-overlay');
		}

		// Show loading
		$('#pn-tasks-manager-booking-details-popup-content').html(
			'<div class="pn-tasks-manager-p-30"><div class="pn-tasks-manager-booking-loading" style="min-height: 100px;">' +
			'<div class="pn-tasks-manager-spinner"></div></div></div>'
		);
		$popup.addClass('pn-tasks-manager-popup-active');
		$overlay.addClass('pn-tasks-manager-popup-overlay-active');

		$overlay.off('click.detailsPopup').on('click.detailsPopup', function() {
			closeAppointmentDetailsPopup();
		});

		// Load existing note
		$.ajax({
			url: pnTasksManagerBooking.ajaxUrl,
			type: 'POST',
			data: {
				action: 'pn_tasks_manager_ajax',
				pn_tasks_manager_ajax_type: 'get_admin_appointment_note',
				pn_tasks_manager_ajax_nonce: pnTasksManagerBooking.nonce,
				appointment_id: appointmentId
			},
			dataType: 'json',
			success: function(response) {
				var existingNote = (response && response.success) ? (response.note || '') : '';
				renderAdminNotesForm(appointmentId, existingNote);
			},
			error: function() {
				renderAdminNotesForm(appointmentId, '');
			}
		});
	}

	function renderAdminNotesForm(appointmentId, existingNote) {
		var html = '<div class="pn-tasks-manager-p-30">';
		html += '<button class="pn-tasks-manager-popup-close-wrapper"><i class="material-icons-outlined">close</i></button>';
		html += '<h3 style="margin: 0 0 6px;"><i class="material-icons-outlined" style="vertical-align: middle; font-size: 22px; margin-right: 6px;">note_add</i>' + (pnTasksManagerBooking.i18n.adminNotes || 'Admin Notes') + '</h3>';
		html += '<p style="margin: 0 0 16px; color: #6b7280; font-size: 13px;">' + (pnTasksManagerBooking.i18n.adminNotesDescription || 'Private notes visible only to administrators.') + '</p>';
		html += '<textarea id="pn-tasks-manager-admin-note-textarea" class="pn-tasks-manager-booking-form-textarea" rows="6" style="width: 100%; box-sizing: border-box;">' + escapeHtml(existingNote) + '</textarea>';
		html += '<div style="margin-top: 14px; display: flex; gap: 10px; justify-content: flex-end;">';
		html += '<button type="button" class="pn-tasks-manager-booking-btn pn-tasks-manager-booking-btn-secondary" onclick="jQuery(\'#pn-tasks-manager-booking-details-popup\').removeClass(\'pn-tasks-manager-popup-active\'); jQuery(\'#pn-tasks-manager-booking-details-overlay\').removeClass(\'pn-tasks-manager-popup-overlay-active\');">' + (pnTasksManagerBooking.i18n.cancel || 'Cancel') + '</button>';
		html += '<button type="button" class="pn-tasks-manager-booking-btn pn-tasks-manager-booking-btn-primary" id="pn-tasks-manager-admin-note-save-btn" data-appointment-id="' + appointmentId + '">' + (pnTasksManagerBooking.i18n.saveNote || 'Save Note') + '</button>';
		html += '</div>';
		html += '<div id="pn-tasks-manager-admin-note-message" style="margin-top: 10px;"></div>';
		html += '</div>';

		$('#pn-tasks-manager-booking-details-popup-content').html(html);

		// Bind close button
		$('#pn-tasks-manager-booking-details-popup').find('.pn-tasks-manager-popup-close-wrapper').off('click.detailsPopup').on('click.detailsPopup', function() {
			closeAppointmentDetailsPopup();
		});
	}

	$(document).on('click', '#pn-tasks-manager-admin-note-save-btn', function() {
		var $btn = $(this);
		var appointmentId = $btn.data('appointment-id');
		var note = $('#pn-tasks-manager-admin-note-textarea').val();

		$btn.prop('disabled', true).text(pnTasksManagerBooking.i18n.processing || 'Processing...');

		$.ajax({
			url: pnTasksManagerBooking.ajaxUrl,
			type: 'POST',
			data: {
				action: 'pn_tasks_manager_ajax',
				pn_tasks_manager_ajax_type: 'save_admin_appointment_note',
				pn_tasks_manager_ajax_nonce: pnTasksManagerBooking.nonce,
				appointment_id: appointmentId,
				note: note
			},
			dataType: 'json',
			success: function(response) {
				$btn.prop('disabled', false).text(pnTasksManagerBooking.i18n.saveNote || 'Save Note');
				if (response && response.success) {
					$('#pn-tasks-manager-admin-note-message').html(
						'<div class="pn-tasks-manager-booking-message success" style="margin-bottom: 0;">' + (pnTasksManagerBooking.i18n.noteSaved || 'Note saved successfully.') + '</div>'
					);
					setTimeout(function() {
						closeAppointmentDetailsPopup();
					}, 1200);
				} else {
					$('#pn-tasks-manager-admin-note-message').html(
						'<div class="pn-tasks-manager-booking-message error" style="margin-bottom: 0;">' + (response.message || pnTasksManagerBooking.i18n.error || 'Error') + '</div>'
					);
				}
			},
			error: function() {
				$btn.prop('disabled', false).text(pnTasksManagerBooking.i18n.saveNote || 'Save Note');
				$('#pn-tasks-manager-admin-note-message').html(
					'<div class="pn-tasks-manager-booking-message error" style="margin-bottom: 0;">' + (pnTasksManagerBooking.i18n.error || 'Error') + '</div>'
				);
			}
		});
	});

	// ===== Admin Mode for Calendar =====
	$(document).on('click', '#pn-tasks-manager-booking-admin-mode-toggle', function() {
		bookingState.adminMode = !bookingState.adminMode;
		$(this).toggleClass('active', bookingState.adminMode);
		$('#pn-tasks-manager-booking-calendar').toggleClass('pn-tasks-manager-booking-calendar-admin-mode', bookingState.adminMode);

		if (bookingState.adminMode) {
			$(this).find('.pn-tasks-manager-booking-admin-mode-label').text(pnTasksManagerBooking.i18n.adminModeOn || 'Admin Mode: ON');
		} else {
			$(this).find('.pn-tasks-manager-booking-admin-mode-label').text(pnTasksManagerBooking.i18n.adminModeOff || 'Admin Mode: OFF');
		}
	});

	function showAdminDatePopup(date) {
		var $popup = $('#pn-tasks-manager-booking-admin-date-popup');
		var $overlay = $('#pn-tasks-manager-booking-admin-date-overlay');

		if (!$popup.length) {
			$('body').append(
				'<div id="pn-tasks-manager-booking-admin-date-overlay" class="pn-tasks-manager-popup-overlay"></div>' +
				'<div id="pn-tasks-manager-booking-admin-date-popup" class="pn-tasks-manager-popup pn-tasks-manager-popup-size-medium">' +
				'<div class="pn-tasks-manager-popup-content" id="pn-tasks-manager-booking-admin-date-popup-content"></div>' +
				'</div>'
			);
			$popup = $('#pn-tasks-manager-booking-admin-date-popup');
			$overlay = $('#pn-tasks-manager-booking-admin-date-overlay');
		}

		// Show loading
		$('#pn-tasks-manager-booking-admin-date-popup-content').html(
			'<div class="pn-tasks-manager-p-30"><div class="pn-tasks-manager-booking-loading" style="min-height: 200px;">' +
			'<div class="pn-tasks-manager-spinner"></div></div></div>'
		);
		$popup.addClass('pn-tasks-manager-popup-active');
		$overlay.addClass('pn-tasks-manager-popup-overlay-active');

		// Close handlers
		$overlay.off('click.adminDatePopup').on('click.adminDatePopup', function() {
			closeAdminDatePopup();
		});

		$.ajax({
			url: pnTasksManagerBooking.ajaxUrl,
			type: 'POST',
			data: {
				action: 'pn_tasks_manager_ajax',
				pn_tasks_manager_ajax_type: 'get_admin_date_details',
				pn_tasks_manager_ajax_nonce: pnTasksManagerBooking.nonce,
				date: date,
				shortcode_id: $('#pn-tasks-manager-booking-shortcode-id').val()
			},
			dataType: 'json',
			success: function(response) {
				if (response && response.error_key === '' && response.html) {
					$('#pn-tasks-manager-booking-admin-date-popup-content').html(response.html);
					// Bind close button
					$popup.find('.pn-tasks-manager-popup-close-wrapper').off('click.adminDatePopup').on('click.adminDatePopup', function() {
						closeAdminDatePopup();
					});
				} else {
					$('#pn-tasks-manager-booking-admin-date-popup-content').html(
						'<div class="pn-tasks-manager-p-30"><p>' + (response.error_content || pnTasksManagerBooking.i18n.error || 'Error') + '</p></div>'
					);
				}
			},
			error: function() {
				$('#pn-tasks-manager-booking-admin-date-popup-content').html(
					'<div class="pn-tasks-manager-p-30"><p>' + (pnTasksManagerBooking.i18n.error || 'Error loading date details.') + '</p></div>'
				);
			}
		});
	}

	function closeAdminDatePopup() {
		$('#pn-tasks-manager-booking-admin-date-popup').removeClass('pn-tasks-manager-popup-active');
		$('#pn-tasks-manager-booking-admin-date-overlay').removeClass('pn-tasks-manager-popup-overlay-active');
	}

	// ===== Calendar Sync / ICS Download =====
	$(document).on('click', '.pn-tasks-manager-booking-admin-export-ics', function() {
		var $btn = $(this);
		$btn.prop('disabled', true);

		$.ajax({
			url: pnTasksManagerBooking.ajaxUrl,
			type: 'POST',
			data: {
				action: 'pn_tasks_manager_ajax',
				pn_tasks_manager_ajax_type: 'export_appointments_ics',
				pn_tasks_manager_ajax_nonce: pnTasksManagerBooking.nonce,
				shortcode_id: $('#pn-tasks-manager-booking-shortcode-id').val()
			},
			dataType: 'json',
			success: function(response) {
				$btn.prop('disabled', false);
				if (response && response.success && response.ics_content) {
					var blob = new Blob([response.ics_content], { type: 'text/calendar;charset=utf-8' });
					var url = URL.createObjectURL(blob);
					var a = document.createElement('a');
					a.href = url;
					a.download = 'appointments.ics';
					document.body.appendChild(a);
					a.click();
					document.body.removeChild(a);
					URL.revokeObjectURL(url);
				} else {
					alert(response.message || pnTasksManagerBooking.i18n.error || 'Error exporting appointments.');
				}
			},
			error: function() {
				$btn.prop('disabled', false);
				alert(pnTasksManagerBooking.i18n.error || 'Error exporting appointments.');
			}
		});
	});

	$(document).on('click', '.pn-tasks-manager-booking-admin-sync-google', function() {
		var $btn = $(this);
		$btn.prop('disabled', true);

		$.ajax({
			url: pnTasksManagerBooking.ajaxUrl,
			type: 'POST',
			data: {
				action: 'pn_tasks_manager_ajax',
				pn_tasks_manager_ajax_type: 'get_calendar_sync_urls',
				pn_tasks_manager_ajax_nonce: pnTasksManagerBooking.nonce,
				shortcode_id: $('#pn-tasks-manager-booking-shortcode-id').val(),
				provider: 'google'
			},
			dataType: 'json',
			success: function(response) {
				$btn.prop('disabled', false);
				if (response && response.success && response.urls) {
					showCalendarSyncPopup(response.urls, 'google');
				} else {
					alert(response.message || pnTasksManagerBooking.i18n.noAppointments || 'No appointments to sync.');
				}
			},
			error: function() {
				$btn.prop('disabled', false);
				alert(pnTasksManagerBooking.i18n.error || 'Error.');
			}
		});
	});

	$(document).on('click', '.pn-tasks-manager-booking-admin-sync-outlook', function() {
		var $btn = $(this);
		$btn.prop('disabled', true);

		$.ajax({
			url: pnTasksManagerBooking.ajaxUrl,
			type: 'POST',
			data: {
				action: 'pn_tasks_manager_ajax',
				pn_tasks_manager_ajax_type: 'get_calendar_sync_urls',
				pn_tasks_manager_ajax_nonce: pnTasksManagerBooking.nonce,
				shortcode_id: $('#pn-tasks-manager-booking-shortcode-id').val(),
				provider: 'outlook'
			},
			dataType: 'json',
			success: function(response) {
				$btn.prop('disabled', false);
				if (response && response.success && response.urls) {
					showCalendarSyncPopup(response.urls, 'outlook');
				} else {
					alert(response.message || pnTasksManagerBooking.i18n.noAppointments || 'No appointments to sync.');
				}
			},
			error: function() {
				$btn.prop('disabled', false);
				alert(pnTasksManagerBooking.i18n.error || 'Error.');
			}
		});
	});

	function showCalendarSyncPopup(urls, provider) {
		var $popup = $('#pn-tasks-manager-booking-details-popup');
		var $overlay = $('#pn-tasks-manager-booking-details-overlay');

		if (!$popup.length) {
			$('body').append(
				'<div id="pn-tasks-manager-booking-details-overlay" class="pn-tasks-manager-popup-overlay"></div>' +
				'<div id="pn-tasks-manager-booking-details-popup" class="pn-tasks-manager-popup pn-tasks-manager-popup-size-medium">' +
				'<div class="pn-tasks-manager-popup-content" id="pn-tasks-manager-booking-details-popup-content"></div>' +
				'</div>'
			);
			$popup = $('#pn-tasks-manager-booking-details-popup');
			$overlay = $('#pn-tasks-manager-booking-details-overlay');
		}

		var providerLabel = provider === 'google' ? 'Google Calendar' : 'Outlook / Microsoft Calendar';
		var html = '<div class="pn-tasks-manager-p-30">';
		html += '<button class="pn-tasks-manager-popup-close-wrapper"><i class="material-icons-outlined">close</i></button>';
		html += '<h3>' + (pnTasksManagerBooking.i18n.addToCalendar || 'Add to Calendar') + ' - ' + providerLabel + '</h3>';
		html += '<p class="pn-tasks-manager-mb-20">' + (pnTasksManagerBooking.i18n.calendarSyncInstructions || 'Click on each appointment to add it to your calendar:') + '</p>';
		html += '<div class="pn-tasks-manager-booking-sync-list">';

		for (var i = 0; i < urls.length; i++) {
			var item = urls[i];
			html += '<a href="' + item.url + '" target="_blank" class="pn-tasks-manager-booking-sync-item">';
			html += '<i class="material-icons-outlined">event</i>';
			html += '<span>' + escapeHtml(item.title) + ' - ' + escapeHtml(item.date) + ' ' + escapeHtml(item.time) + '</span>';
			html += '</a>';
		}

		html += '</div></div>';

		$('#pn-tasks-manager-booking-details-popup-content').html(html);
		$popup.addClass('pn-tasks-manager-popup-active');
		$overlay.addClass('pn-tasks-manager-popup-overlay-active');

		$overlay.off('click.detailsPopup').on('click.detailsPopup', function() {
			closeAppointmentDetailsPopup();
		});
		$popup.find('.pn-tasks-manager-popup-close-wrapper').off('click.detailsPopup').on('click.detailsPopup', function() {
			closeAppointmentDetailsPopup();
		});
	}

	function escapeHtml(str) {
		if (!str) return '';
		var div = document.createElement('div');
		div.appendChild(document.createTextNode(str));
		return div.innerHTML;
	}

	// Initialize on document ready
	$(document).ready(function() {
		if ($('.pn-tasks-manager-booking-container').length) {
			initBooking();
		}
	});

})(jQuery);
