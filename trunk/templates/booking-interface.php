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
		<!-- Admin actions: configuration + custom fields, icon only -->
		<div class="pn-tasks-manager-booking-admin-buttons">
			<?php echo wp_kses_post(PN_TASKS_MANAGER_Shortcode_Config::render_edit_button($shortcode_id, 'booking')); ?>
			<button type="button" id="pn-tasks-manager-config-fields-btn" class="pn-tasks-manager-booking-admin-icon-btn pn-tasks-manager-tooltip" title="<?php esc_attr_e('Configure Custom Fields', 'pn-tasks-manager'); ?>" aria-label="<?php esc_attr_e('Configure Custom Fields', 'pn-tasks-manager'); ?>">
				<i class="material-icons-outlined" aria-hidden="true">dynamic_form</i>
			</button>
		</div>
	<?php endif; ?>

	<?php if (current_user_can('manage_options') || (!empty($pn_tasks_manager_shortcode_config['owner_user_id']) && get_current_user_id() === (int) $pn_tasks_manager_shortcode_config['owner_user_id'])): ?>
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
						<tr><td colspan="6" class="pn-tasks-manager-text-align-center"><?php PN_TASKS_MANAGER_Data::pn_tasks_manager_loader(true); ?></td></tr>
					</tbody>
				</table>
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

			<?php $pn_payment_options = class_exists('PN_TASKS_MANAGER_WooCommerce') ? PN_TASKS_MANAGER_WooCommerce::payment_options($shortcode_id) : null; ?>
			<?php if ($pn_payment_options): ?>
				<p class="pn-tasks-manager-booking-price">
					<strong><?php echo esc_html($pn_payment_options['product_name']); ?>:</strong>
					<?php echo esc_html($pn_payment_options['price_html']); ?>
					<?php if ($pn_payment_options['credits_balance'] > 0): ?>
						<br><?php echo esc_html(sprintf(
							/* translators: %d: session credits */
							_n('You have %d session credit.', 'You have %d session credits.', $pn_payment_options['credits_balance'], 'pn-tasks-manager'),
							$pn_payment_options['credits_balance']
						)); ?>
					<?php endif; ?>
				</p>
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
			<?php // Approval/notification config is resolved server-side from the saved shortcode config; it is not sent by the browser. ?>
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

			<!-- Waitlist offer notice (filled by JS when arriving from an offer email) -->
			<div id="pn-tasks-manager-waitlist-offer-notice" class="pn-tasks-manager-booking-hidden" role="status"></div>

			<form id="pn-tasks-manager-booking-form" class="pn-tasks-manager-booking-form">
				<?php // Honeypot: hidden from humans, bots that fill it are silently dropped server-side. ?>
				<div style="position:absolute;left:-9999px;" aria-hidden="true">
					<label><?php esc_html_e('Leave this field empty', 'pn-tasks-manager'); ?>
					<input type="text" id="pn-tasks-manager-booking-website" name="pn_tasks_website" value="" tabindex="-1" autocomplete="off">
					</label>
				</div>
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
						<?php esc_html_e('Phone (WhatsApp)', 'pn-tasks-manager'); ?>
					</label>
					<input type="tel" id="pn-tasks-manager-booking-phone" class="pn-tasks-manager-booking-form-input" autocomplete="tel" placeholder="+34 612 345 678">
					<p class="pn-tasks-manager-booking-form-note">
						<?php esc_html_e('Optional. Use international format with country code (for example +34 612 345 678) if you want a WhatsApp reminder.', 'pn-tasks-manager'); ?>
					</p>
					<label class="pn-tasks-manager-booking-form-checkbox">
						<input type="checkbox" id="pn-tasks-manager-booking-whatsapp-opt-in" value="yes">
						<?php esc_html_e('Send me a WhatsApp reminder about this appointment.', 'pn-tasks-manager'); ?>
					</label>
				</div>

				<?php if (!empty($pn_tasks_manager_shortcode_config['intake_enabled'])): ?>
				<fieldset class="pn-tasks-manager-booking-intake" style="border:1px solid #e5e7eb;border-radius:8px;padding:16px;margin:16px 0;">
					<legend><?php esc_html_e('Before your session', 'pn-tasks-manager'); ?></legend>
					<p class="pn-tasks-manager-booking-form-note"><?php esc_html_e('These answers help your therapist prepare your session. They are private, are only shared with your therapist and are never used for marketing.', 'pn-tasks-manager'); ?></p>
					<div class="pn-tasks-manager-booking-form-group">
						<label for="pn-tasks-manager-intake-age-range" class="pn-tasks-manager-booking-form-label"><?php esc_html_e('Age range', 'pn-tasks-manager'); ?> <span class="pn-tasks-manager-booking-form-required">*</span></label>
						<select id="pn-tasks-manager-intake-age-range" class="pn-tasks-manager-booking-form-input" required>
							<option value=""><?php esc_html_e('Select your age range', 'pn-tasks-manager'); ?></option>
							<?php foreach (['20-30','30-40','40-50','50-60','60-70','70-80','80+'] as $pn_age_range): ?>
							<option value="<?php echo esc_attr($pn_age_range); ?>"><?php echo esc_html($pn_age_range === '80+' ? __('Over 80', 'pn-tasks-manager') : $pn_age_range); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="pn-tasks-manager-booking-form-group">
						<label for="pn-tasks-manager-intake-occupation" class="pn-tasks-manager-booking-form-label"><?php esc_html_e('Occupation', 'pn-tasks-manager'); ?> <span class="pn-tasks-manager-booking-form-required">*</span></label>
						<input type="text" id="pn-tasks-manager-intake-occupation" class="pn-tasks-manager-booking-form-input" maxlength="120" required>
					</div>
					<div class="pn-tasks-manager-booking-form-group">
						<label for="pn-tasks-manager-intake-reason" class="pn-tasks-manager-booking-form-label"><?php esc_html_e('What brings you to Reset & Grow?', 'pn-tasks-manager'); ?> <span class="pn-tasks-manager-booking-form-required">*</span></label>
						<textarea id="pn-tasks-manager-intake-reason" class="pn-tasks-manager-booking-form-textarea" maxlength="2000" required></textarea>
					</div>
					<div class="pn-tasks-manager-booking-form-group">
						<label for="pn-tasks-manager-intake-goal" class="pn-tasks-manager-booking-form-label"><?php esc_html_e('What would you like to take away from the session?', 'pn-tasks-manager'); ?> <span class="pn-tasks-manager-booking-form-required">*</span></label>
						<textarea id="pn-tasks-manager-intake-goal" class="pn-tasks-manager-booking-form-textarea" maxlength="2000" required></textarea>
					</div>
					<label class="pn-tasks-manager-booking-form-checkbox">
						<input type="checkbox" id="pn-tasks-manager-intake-consent" value="yes" required>
						<?php esc_html_e('I agree that my therapist may read these answers to prepare my session. I understand this does not replace medical care.', 'pn-tasks-manager'); ?>
					</label>
				</fieldset>
				<?php endif; ?>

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
				<div class="pn-tasks-manager-booking-summary-item" id="pn-tasks-manager-booking-summary-phone-container" style="display: none;">
					<span class="pn-tasks-manager-booking-summary-label"><?php esc_html_e('Phone', 'pn-tasks-manager'); ?></span>
					<span class="pn-tasks-manager-booking-summary-value" id="pn-tasks-manager-booking-summary-phone"></span>
				</div>
				<div class="pn-tasks-manager-booking-summary-item" id="pn-tasks-manager-booking-summary-notes-container">
					<span class="pn-tasks-manager-booking-summary-label"><?php esc_html_e('Notes', 'pn-tasks-manager'); ?></span>
					<span class="pn-tasks-manager-booking-summary-value" id="pn-tasks-manager-booking-summary-notes"></span>
				</div>
			</div>

			<!-- Payment choice (WooCommerce): filled by JS from server data -->
			<div id="pn-tasks-manager-booking-payment" class="pn-tasks-manager-booking-payment" style="display: none;">
				<h3><?php esc_html_e('Payment', 'pn-tasks-manager'); ?></h3>
				<div id="pn-tasks-manager-booking-payment-options"></div>
				<p class="pn-tasks-manager-booking-form-note"><?php esc_html_e('Your slot is held while you pay. You will be taken to the cart to complete the payment; the appointment is confirmed once the order is paid.', 'pn-tasks-manager'); ?></p>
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
