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

// Get shortcode ID and config (passed from shortcode function)
if (!isset($shortcode_id)) {
	global $post;
	$shortcode_id = 'booking_' . ($post ? $post->ID : 'global') . '_' . md5('');
}
if (!isset($pn_tasks_manager_shortcode_config)) {
	$pn_tasks_manager_shortcode_config = PN_TASKS_MANAGER_Shortcode_Config::get_config($shortcode_id);
}
?>

<div class="pn-tasks-manager-shortcode-wrapper" style="position: relative;">
	<?php echo wp_kses_post(PN_TASKS_MANAGER_Shortcode_Config::render_edit_button($shortcode_id, 'booking')); ?>

	<?php if (!empty($pn_tasks_manager_shortcode_config['image_url'])): ?>
		<div class="pn-tasks-manager-shortcode-image pn-tasks-manager-mb-20">
			<img src="<?php echo esc_url($pn_tasks_manager_shortcode_config['image_url']); ?>" alt="<?php echo esc_attr($pn_tasks_manager_shortcode_config['title']); ?>" style="max-width: 100%; height: auto; border-radius: 8px;">
		</div>
	<?php endif; ?>

	<?php if (!empty($pn_tasks_manager_shortcode_config['title'])): ?>
		<h2 class="pn-tasks-manager-shortcode-title pn-tasks-manager-mb-15"><?php echo esc_html($pn_tasks_manager_shortcode_config['title']); ?></h2>
	<?php endif; ?>

	<?php if (!empty($pn_tasks_manager_shortcode_config['description'])): ?>
		<div class="pn-tasks-manager-shortcode-description pn-tasks-manager-mb-20">
			<?php echo wp_kses_post($pn_tasks_manager_shortcode_config['description']); ?>
		</div>
	<?php endif; ?>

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

	<?php if (current_user_can('manage_options')): ?>
	<!-- Admin Appointment Listing Panel -->
	<div class="pn-tasks-manager-booking-admin-panel-listing">
		<div class="pn-tasks-manager-booking-admin-panel-header" id="pn-tasks-manager-booking-admin-toggle">
			<i class="material-icons-outlined">event_note</i>
			<span><?php esc_html_e('Appointment Management', 'pn-tasks-manager'); ?></span>
			<i class="material-icons-outlined pn-tasks-manager-booking-admin-toggle-icon">expand_more</i>
		</div>
		<div class="pn-tasks-manager-booking-admin-panel-body" style="display: none;">
			<div class="pn-tasks-manager-booking-admin-filters">
				<button type="button" class="pn-tasks-manager-btn pn-tasks-manager-btn-mini pn-tasks-manager-booking-admin-filter active" data-filter="all"><?php esc_html_e('All', 'pn-tasks-manager'); ?></button>
				<button type="button" class="pn-tasks-manager-btn pn-tasks-manager-btn-mini pn-tasks-manager-btn-transparent pn-tasks-manager-booking-admin-filter" data-filter="pending"><?php esc_html_e('Pending', 'pn-tasks-manager'); ?></button>
				<button type="button" class="pn-tasks-manager-btn pn-tasks-manager-btn-mini pn-tasks-manager-btn-transparent pn-tasks-manager-booking-admin-filter" data-filter="confirmed"><?php esc_html_e('Confirmed', 'pn-tasks-manager'); ?></button>
				<button type="button" class="pn-tasks-manager-btn pn-tasks-manager-btn-mini pn-tasks-manager-btn-transparent pn-tasks-manager-booking-admin-filter" data-filter="cancelled"><?php esc_html_e('Cancelled', 'pn-tasks-manager'); ?></button>
			</div>
			<div class="pn-tasks-manager-booking-admin-table-wrapper">
				<table class="pn-tasks-manager-booking-admin-table">
					<thead>
						<tr>
							<th><?php esc_html_e('Date', 'pn-tasks-manager'); ?></th>
							<th><?php esc_html_e('Time', 'pn-tasks-manager'); ?></th>
							<th><?php esc_html_e('Client', 'pn-tasks-manager'); ?></th>
							<th><?php esc_html_e('Email', 'pn-tasks-manager'); ?></th>
							<th><?php esc_html_e('Status', 'pn-tasks-manager'); ?></th>
							<th><?php esc_html_e('Actions', 'pn-tasks-manager'); ?></th>
						</tr>
					</thead>
					<tbody id="pn-tasks-manager-booking-admin-appointments">
						<tr><td colspan="6" class="pn-tasks-manager-text-align-center"><?php esc_html_e('Loading...', 'pn-tasks-manager'); ?></td></tr>
					</tbody>
				</table>
			</div>
			<!-- Calendar Sync Buttons -->
			<div class="pn-tasks-manager-booking-admin-sync-actions">
				<span class="pn-tasks-manager-booking-admin-sync-label"><?php esc_html_e('Export / Sync:', 'pn-tasks-manager'); ?></span>
				<button type="button" class="pn-tasks-manager-btn pn-tasks-manager-btn-mini pn-tasks-manager-btn-transparent pn-tasks-manager-booking-admin-export-ics" title="<?php esc_attr_e('Download ICS (Apple Calendar)', 'pn-tasks-manager'); ?>">
					<i class="material-icons-outlined" style="vertical-align: middle; font-size: 16px;">download</i>
					<?php esc_html_e('ICS / Apple', 'pn-tasks-manager'); ?>
				</button>
				<button type="button" class="pn-tasks-manager-btn pn-tasks-manager-btn-mini pn-tasks-manager-btn-transparent pn-tasks-manager-booking-admin-sync-google" title="<?php esc_attr_e('Add to Google Calendar', 'pn-tasks-manager'); ?>">
					<i class="material-icons-outlined" style="vertical-align: middle; font-size: 16px;">event</i>
					<?php esc_html_e('Google', 'pn-tasks-manager'); ?>
				</button>
				<button type="button" class="pn-tasks-manager-btn pn-tasks-manager-btn-mini pn-tasks-manager-btn-transparent pn-tasks-manager-booking-admin-sync-outlook" title="<?php esc_attr_e('Add to Outlook Calendar', 'pn-tasks-manager'); ?>">
					<i class="material-icons-outlined" style="vertical-align: middle; font-size: 16px;">event</i>
					<?php esc_html_e('Outlook', 'pn-tasks-manager'); ?>
				</button>
			</div>
		</div>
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
			// Get custom welcome message from shortcode config (WYSIWYG)
			$welcome_message = !empty($pn_tasks_manager_shortcode_config['welcome_message'])
				? $pn_tasks_manager_shortcode_config['welcome_message']
				: '';

			// If no custom message, use default
			if (empty($welcome_message)) {
				// Get custom welcome screen settings (legacy support)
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
			<?php } else { ?>
				<!-- Custom WYSIWYG Welcome Message -->
				<div class="pn-tasks-manager-booking-welcome-content">
					<?php echo wp_kses_post($welcome_message); ?>
				</div>
			<?php } ?>

			<?php if (!empty($pn_tasks_manager_shortcode_config['show_timezone_selector']) && $pn_tasks_manager_shortcode_config['show_timezone_selector'] === '1'): ?>
			<!-- Timezone Selector -->
			<div class="pn-tasks-manager-booking-timezone-selector" style="margin-top: 30px;">
				<label for="pn-tasks-manager-booking-user-timezone" class="pn-tasks-manager-booking-form-label">
					<?php esc_html_e('Your Timezone', 'pn-tasks-manager'); ?>
				</label>
				<select id="pn-tasks-manager-booking-user-timezone" class="pn-tasks-manager-booking-form-input">
					<option value=""><?php esc_html_e('Detecting timezone...', 'pn-tasks-manager'); ?></option>
				</select>
				<p class="pn-tasks-manager-booking-timezone-note">
					<?php esc_html_e('All appointment times will be shown in your selected timezone.', 'pn-tasks-manager'); ?>
				</p>
			</div>
			<?php endif; ?>

			<div class="pn-tasks-manager-booking-actions">
				<button type="button" class="pn-tasks-manager-booking-btn pn-tasks-manager-booking-btn-primary" data-step-next>
					<?php esc_html_e('Get Started', 'pn-tasks-manager'); ?>
				</button>
			</div>

			<!-- Hidden field to store business timezone -->
			<input type="hidden" id="pn-tasks-manager-booking-business-timezone" value="<?php echo esc_attr($pn_tasks_manager_shortcode_config['timezone'] ?? ''); ?>">
			<input type="hidden" id="pn-tasks-manager-booking-show-timezone" value="<?php echo esc_attr($pn_tasks_manager_shortcode_config['show_timezone_selector'] ?? '1'); ?>">
			<input type="hidden" id="pn-tasks-manager-booking-shortcode-id" value="<?php echo esc_attr($shortcode_id); ?>">
			<input type="hidden" id="pn-tasks-manager-booking-require-approval" value="<?php echo esc_attr($pn_tasks_manager_shortcode_config['require_approval'] ?? ''); ?>">
			<input type="hidden" id="pn-tasks-manager-booking-notify-admin-email" value="<?php echo esc_attr($pn_tasks_manager_shortcode_config['notify_admin_email'] ?? ''); ?>">
			<input type="hidden" id="pn-tasks-manager-booking-admin-email" value="<?php echo esc_attr($pn_tasks_manager_shortcode_config['admin_email'] ?? ''); ?>">
		</div>

		<!-- Step 2: Select Date -->
		<div id="pn-tasks-manager-booking-step-2" class="pn-tasks-manager-booking-step-content pn-tasks-manager-booking-hidden">
			<h2><?php esc_html_e('Select a Date', 'pn-tasks-manager'); ?></h2>
			<p class="subtitle"><?php esc_html_e('Choose a date for your appointment.', 'pn-tasks-manager'); ?></p>

			<?php if ($is_admin): ?>
			<div class="pn-tasks-manager-booking-admin-mode-wrapper">
				<button type="button" id="pn-tasks-manager-booking-admin-mode-toggle" class="pn-tasks-manager-booking-admin-mode-btn">
					<i class="material-icons-outlined">admin_panel_settings</i>
					<span class="pn-tasks-manager-booking-admin-mode-label"><?php esc_html_e('Admin Mode: OFF', 'pn-tasks-manager'); ?></span>
				</button>
			</div>
			<?php endif; ?>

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

				<!-- Custom Fields Container -->
				<div id="pn-tasks-manager-booking-custom-fields"></div>

				<div class="pn-tasks-manager-booking-form-group">
					<label for="pn-tasks-manager-booking-notes" class="pn-tasks-manager-booking-form-label">
						<?php esc_html_e('Additional Notes', 'pn-tasks-manager'); ?>
					</label>
					<textarea id="pn-tasks-manager-booking-notes" class="pn-tasks-manager-booking-form-textarea"></textarea>
				</div>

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
				<?php
				// Get custom success message from shortcode config (WYSIWYG)
				$success_message = !empty($pn_tasks_manager_shortcode_config['success_message'])
					? $pn_tasks_manager_shortcode_config['success_message']
					: '';

				// If no custom message, use default
				if (empty($success_message)) {
					?>
					<h2><?php esc_html_e('Appointment Confirmed!', 'pn-tasks-manager'); ?></h2>
					<p><?php esc_html_e('Your appointment has been successfully booked. You will receive a confirmation email shortly.', 'pn-tasks-manager'); ?></p>
				<?php } else { ?>
					<!-- Custom WYSIWYG Success Message -->
					<div class="pn-tasks-manager-booking-success-content">
						<?php echo wp_kses_post($success_message); ?>
					</div>
				<?php } ?>
			</div>
		</div>
	</div>
</div>
</div><!-- .pn-tasks-manager-shortcode-wrapper -->
