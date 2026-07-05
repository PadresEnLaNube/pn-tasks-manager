<?php
/**
 * Booking interface template
 *
 * Multi-step appointment booking interface (Calendly-style)
 *
 * @package    PN_TASKS_MANAGER
 * @since      1.0.13
 */

if (!defined('ABSPATH')) {
	exit;
}

// Check if user is admin
$is_admin = current_user_can('manage_options');
$booking_instance_id = 'booking_' . get_the_ID(); // Unique ID for this booking form instance
?>

<div class="pn-tasks-manager-booking-container" data-booking-instance="<?php echo esc_attr($booking_instance_id); ?>">

	<?php if ($is_admin): ?>
		<!-- Admin Panel Toggle (Frontend) -->
		<div class="pn-tasks-manager-booking-admin-panel">
			<button type="button" id="pn-tasks-manager-config-fields-btn" class="pn-tasks-manager-btn pn-tasks-manager-btn-mini pn-tasks-manager-btn-transparent">
				<i class="material-icons-outlined" style="vertical-align: middle; font-size: 18px;">settings</i>
				<?php esc_html_e('Configure Custom Fields', 'pn-tasks-manager'); ?>
			</button>
		</div>
	<?php endif; ?>
	<!-- Steps Navigation -->
	<div class="pn-tasks-manager-booking-steps">
		<div class="pn-tasks-manager-booking-step active" data-step="1">
			<span class="pn-tasks-manager-booking-step-number">1</span>
			<span class="pn-tasks-manager-booking-step-label"><?php esc_html_e('Info', 'pn-tasks-manager'); ?></span>
		</div>
		<div class="pn-tasks-manager-booking-step-separator"></div>
		<div class="pn-tasks-manager-booking-step" data-step="2">
			<span class="pn-tasks-manager-booking-step-number">2</span>
			<span class="pn-tasks-manager-booking-step-label"><?php esc_html_e('Date', 'pn-tasks-manager'); ?></span>
		</div>
		<div class="pn-tasks-manager-booking-step-separator"></div>
		<div class="pn-tasks-manager-booking-step" data-step="3">
			<span class="pn-tasks-manager-booking-step-number">3</span>
			<span class="pn-tasks-manager-booking-step-label"><?php esc_html_e('Time', 'pn-tasks-manager'); ?></span>
		</div>
		<div class="pn-tasks-manager-booking-step-separator"></div>
		<div class="pn-tasks-manager-booking-step" data-step="4">
			<span class="pn-tasks-manager-booking-step-number">4</span>
			<span class="pn-tasks-manager-booking-step-label"><?php esc_html_e('Details', 'pn-tasks-manager'); ?></span>
		</div>
		<div class="pn-tasks-manager-booking-step-separator"></div>
		<div class="pn-tasks-manager-booking-step" data-step="5">
			<span class="pn-tasks-manager-booking-step-number">5</span>
			<span class="pn-tasks-manager-booking-step-label"><?php esc_html_e('Confirm', 'pn-tasks-manager'); ?></span>
		</div>
		<div class="pn-tasks-manager-booking-step-separator"></div>
		<div class="pn-tasks-manager-booking-step" data-step="6">
			<span class="pn-tasks-manager-booking-step-number">6</span>
			<span class="pn-tasks-manager-booking-step-label"><?php esc_html_e('Done', 'pn-tasks-manager'); ?></span>
		</div>
	</div>

	<!-- Content Area -->
	<div class="pn-tasks-manager-booking-content">
		<!-- Step 1: Service Info -->
		<div id="pn-tasks-manager-booking-step-1" class="pn-tasks-manager-booking-step-content">
			<?php
			// Get custom welcome screen settings
			$welcome_image = get_option('pn_tasks_manager_booking_welcome_image', '');
			$welcome_title = get_option('pn_tasks_manager_booking_welcome_title', '');
			$welcome_description = get_option('pn_tasks_manager_booking_welcome_description', '');

			// Use defaults if not set
			if (empty($welcome_title)) {
				$welcome_title = __('Schedule an Appointment', 'pn-tasks-manager');
			}
			if (empty($welcome_description)) {
				$welcome_description = __('Choose a convenient time for your appointment. Our team is ready to assist you. The typical appointment duration is 60 minutes.', 'pn-tasks-manager');
			}
			?>

			<?php if (!empty($welcome_image)): ?>
				<div class="pn-tasks-manager-booking-welcome-image">
					<?php echo wp_get_attachment_image($welcome_image, 'medium', false, ['style' => 'border-radius: 50%; width: 150px; height: 150px; object-fit: cover; margin: 0 auto 20px;']); ?>
				</div>
			<?php endif; ?>

			<h2><?php echo esc_html($welcome_title); ?></h2>
			<p class="subtitle"><?php esc_html_e('Choose a convenient time for your appointment.', 'pn-tasks-manager'); ?></p>

			<div class="pn-tasks-manager-booking-welcome-content">
				<?php echo wp_kses_post($welcome_description); ?>
			</div>

			<div class="pn-tasks-manager-booking-actions">
				<button type="button" class="pn-tasks-manager-booking-btn pn-tasks-manager-booking-btn-primary" data-step-next>
					<?php esc_html_e('Get Started', 'pn-tasks-manager'); ?>
				</button>
			</div>
		</div>

		<!-- Step 2: Select Date -->
		<div id="pn-tasks-manager-booking-step-2" class="pn-tasks-manager-booking-step-content pn-tasks-manager-booking-hidden">
			<h2><?php esc_html_e('Select a Date', 'pn-tasks-manager'); ?></h2>
			<p class="subtitle"><?php esc_html_e('Choose a date for your appointment.', 'pn-tasks-manager'); ?></p>

			<div id="pn-tasks-manager-booking-calendar" class="pn-tasks-manager-booking-calendar"></div>

			<div class="pn-tasks-manager-booking-actions">
				<button type="button" class="pn-tasks-manager-booking-btn pn-tasks-manager-booking-btn-secondary" data-step-prev>
					<?php esc_html_e('Back', 'pn-tasks-manager'); ?>
				</button>
				<button type="button" class="pn-tasks-manager-booking-btn pn-tasks-manager-booking-btn-primary" data-step-next disabled>
					<?php esc_html_e('Continue', 'pn-tasks-manager'); ?>
				</button>
			</div>
		</div>

		<!-- Step 3: Select Time -->
		<div id="pn-tasks-manager-booking-step-3" class="pn-tasks-manager-booking-step-content pn-tasks-manager-booking-hidden">
			<h2><?php esc_html_e('Select a Time', 'pn-tasks-manager'); ?></h2>
			<p class="subtitle"><?php esc_html_e('Choose an available time slot.', 'pn-tasks-manager'); ?></p>

			<div id="pn-tasks-manager-booking-timeslots-container">
				<div id="pn-tasks-manager-booking-timeslots" class="pn-tasks-manager-booking-timeslots"></div>
			</div>

			<div class="pn-tasks-manager-booking-actions">
				<button type="button" class="pn-tasks-manager-booking-btn pn-tasks-manager-booking-btn-secondary" data-step-prev>
					<?php esc_html_e('Back', 'pn-tasks-manager'); ?>
				</button>
				<button type="button" class="pn-tasks-manager-booking-btn pn-tasks-manager-booking-btn-primary" data-step-next disabled>
					<?php esc_html_e('Continue', 'pn-tasks-manager'); ?>
				</button>
			</div>
		</div>

		<!-- Step 4: Form Details -->
		<div id="pn-tasks-manager-booking-step-4" class="pn-tasks-manager-booking-step-content pn-tasks-manager-booking-hidden">
			<h2><?php esc_html_e('Your Information', 'pn-tasks-manager'); ?></h2>
			<p class="subtitle"><?php esc_html_e('Please provide your contact details.', 'pn-tasks-manager'); ?></p>

			<!-- Existing appointments notification -->
			<div id="pn-tasks-manager-existing-appointments" class="pn-tasks-manager-booking-hidden"></div>

			<form id="pn-tasks-manager-booking-form" class="pn-tasks-manager-booking-form">
				<div class="pn-tasks-manager-booking-form-group">
					<label for="pn-tasks-manager-booking-name" class="pn-tasks-manager-booking-form-label">
						<?php esc_html_e('Full Name', 'pn-tasks-manager'); ?>
						<span class="pn-tasks-manager-booking-form-required">*</span>
					</label>
					<input type="text" id="pn-tasks-manager-booking-name" class="pn-tasks-manager-booking-form-input" autocomplete="name" required>
				</div>

				<div class="pn-tasks-manager-booking-form-group">
					<label for="pn-tasks-manager-booking-email" class="pn-tasks-manager-booking-form-label">
						<?php esc_html_e('Email', 'pn-tasks-manager'); ?>
						<span class="pn-tasks-manager-booking-form-required">*</span>
					</label>
					<input type="email" id="pn-tasks-manager-booking-email" class="pn-tasks-manager-booking-form-input" autocomplete="email" required>
				</div>

				<div class="pn-tasks-manager-booking-form-group">
					<label for="pn-tasks-manager-booking-phone" class="pn-tasks-manager-booking-form-label">
						<?php esc_html_e('Phone', 'pn-tasks-manager'); ?>
					</label>
					<input type="tel" id="pn-tasks-manager-booking-phone" class="pn-tasks-manager-booking-form-input" autocomplete="tel">
				</div>

				<div class="pn-tasks-manager-booking-form-group">
					<label for="pn-tasks-manager-booking-notes" class="pn-tasks-manager-booking-form-label">
						<?php esc_html_e('Additional Notes', 'pn-tasks-manager'); ?>
					</label>
					<textarea id="pn-tasks-manager-booking-notes" class="pn-tasks-manager-booking-form-textarea"></textarea>
				</div>

				<!-- Custom Fields Container -->
				<div id="pn-tasks-manager-booking-custom-fields"></div>

				<div class="pn-tasks-manager-booking-actions">
					<button type="button" class="pn-tasks-manager-booking-btn pn-tasks-manager-booking-btn-secondary" data-step-prev>
						<?php esc_html_e('Back', 'pn-tasks-manager'); ?>
					</button>
					<button type="submit" class="pn-tasks-manager-booking-btn pn-tasks-manager-booking-btn-primary">
						<?php esc_html_e('Review Booking', 'pn-tasks-manager'); ?>
					</button>
				</div>
			</form>
		</div>

		<!-- Step 5: Confirmation -->
		<div id="pn-tasks-manager-booking-step-5" class="pn-tasks-manager-booking-step-content pn-tasks-manager-booking-hidden">
			<h2><?php esc_html_e('Review Your Appointment', 'pn-tasks-manager'); ?></h2>
			<p class="subtitle"><?php esc_html_e('Please review the details before confirming.', 'pn-tasks-manager'); ?></p>

			<div class="pn-tasks-manager-booking-summary">
				<h3><?php esc_html_e('Appointment Details', 'pn-tasks-manager'); ?></h3>
				<div class="pn-tasks-manager-booking-summary-item">
					<span class="pn-tasks-manager-booking-summary-label"><?php esc_html_e('Date', 'pn-tasks-manager'); ?></span>
					<span class="pn-tasks-manager-booking-summary-value" id="pn-tasks-manager-booking-summary-date"></span>
				</div>
				<div class="pn-tasks-manager-booking-summary-item">
					<span class="pn-tasks-manager-booking-summary-label"><?php esc_html_e('Time', 'pn-tasks-manager'); ?></span>
					<span class="pn-tasks-manager-booking-summary-value" id="pn-tasks-manager-booking-summary-time"></span>
				</div>
				<div class="pn-tasks-manager-booking-summary-item">
					<span class="pn-tasks-manager-booking-summary-label"><?php esc_html_e('Name', 'pn-tasks-manager'); ?></span>
					<span class="pn-tasks-manager-booking-summary-value" id="pn-tasks-manager-booking-summary-name"></span>
				</div>
				<div class="pn-tasks-manager-booking-summary-item">
					<span class="pn-tasks-manager-booking-summary-label"><?php esc_html_e('Email', 'pn-tasks-manager'); ?></span>
					<span class="pn-tasks-manager-booking-summary-value" id="pn-tasks-manager-booking-summary-email"></span>
				</div>
				<div class="pn-tasks-manager-booking-summary-item">
					<span class="pn-tasks-manager-booking-summary-label"><?php esc_html_e('Phone', 'pn-tasks-manager'); ?></span>
					<span class="pn-tasks-manager-booking-summary-value" id="pn-tasks-manager-booking-summary-phone"></span>
				</div>
				<div class="pn-tasks-manager-booking-summary-item" id="pn-tasks-manager-booking-summary-notes-container">
					<span class="pn-tasks-manager-booking-summary-label"><?php esc_html_e('Notes', 'pn-tasks-manager'); ?></span>
					<span class="pn-tasks-manager-booking-summary-value" id="pn-tasks-manager-booking-summary-notes"></span>
				</div>
			</div>

			<div class="pn-tasks-manager-booking-actions">
				<button type="button" class="pn-tasks-manager-booking-btn pn-tasks-manager-booking-btn-secondary" data-step-prev>
					<?php esc_html_e('Back', 'pn-tasks-manager'); ?>
				</button>
				<button type="button" id="pn-tasks-manager-booking-confirm-btn" class="pn-tasks-manager-booking-btn pn-tasks-manager-booking-btn-primary" onclick="confirmBooking()">
					<?php esc_html_e('Confirm Appointment', 'pn-tasks-manager'); ?>
				</button>
			</div>
		</div>

		<!-- Step 6: Success -->
		<div id="pn-tasks-manager-booking-step-6" class="pn-tasks-manager-booking-step-content pn-tasks-manager-booking-hidden">
			<div class="pn-tasks-manager-booking-success">
				<div class="pn-tasks-manager-booking-success-icon">
					<span class="material-icons-outlined">check_circle</span>
				</div>
				<h2><?php esc_html_e('Appointment Confirmed!', 'pn-tasks-manager'); ?></h2>
				<p><?php esc_html_e('Your appointment has been successfully booked. You will receive a confirmation email shortly.', 'pn-tasks-manager'); ?></p>
			</div>
		</div>
	</div>
</div>
