<?php
/**
 * Email templates renderer.
 *
 * This class handles rendering of email templates for appointments.
 *
 * @link       padresenlanube.com/
 * @since      1.0.13
 * @package    PN_TASKS_MANAGER
 * @subpackage pn-tasks-manager/includes
 * @author     Padres en la Nube
 */
class PN_TASKS_MANAGER_Email_Templates {
	/**
	 * Render email template.
	 *
	 * @param string $template_name Template name ('appointment-request', 'reminder-24h', 'cancellation').
	 * @param array $context Context data for template variables.
	 * @return string Rendered HTML email content.
	 */
	public static function pn_tasks_manager_render_template($template_name, $context) {
		$template_path = PN_TASKS_MANAGER_DIR . 'templates/emails/' . $template_name . '.php';

		// Fallback if template file doesn't exist
		if (!file_exists($template_path)) {
			return self::pn_tasks_manager_get_fallback_template($template_name, $context);
		}

		// Start output buffering
		ob_start();

		// Make context variables available to template without extract()
		$appointment_id = isset($context['id']) ? $context['id'] : 0;
		$date = isset($context['date']) ? $context['date'] : '';
		$start_time = isset($context['start_time']) ? $context['start_time'] : '';
		$end_time = isset($context['end_time']) ? $context['end_time'] : '';
		$duration = isset($context['duration']) ? $context['duration'] : '';
		$user_name = isset($context['user_name']) ? $context['user_name'] : '';
		$user_email = isset($context['user_email']) ? $context['user_email'] : '';
		$user_phone = isset($context['user_phone']) ? $context['user_phone'] : '';
		$description = isset($context['description']) ? $context['description'] : '';
		$status = isset($context['status']) ? $context['status'] : '';
		$cancel_url = isset($context['cancel_url']) ? $context['cancel_url'] : '';
		$reschedule_url = isset($context['reschedule_url']) ? $context['reschedule_url'] : '';
		$site_name = get_bloginfo('name');
		$site_url = home_url('/');

		// Include template
		include $template_path;

		// Get rendered content
		$content = ob_get_clean();

		// Wrap in base template
		return self::pn_tasks_manager_wrap_in_base_template($content);
	}

	/**
	 * Wrap content in base email template.
	 *
	 * @param string $content Email content.
	 * @return string Complete HTML email.
	 */
	private static function pn_tasks_manager_wrap_in_base_template($content) {
		$site_name = get_bloginfo('name');
		$site_url = home_url('/');
		$primary_color = get_option('pn_tasks_manager_color_main', '#b84a00');

		$html = '<!DOCTYPE html>
<html>
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>' . esc_html($site_name) . '</title>
	<style>
		body {
			font-family: Arial, sans-serif;
			line-height: 1.6;
			color: #333;
			background-color: #f5f5f5;
			margin: 0;
			padding: 0;
		}
		.email-container {
			max-width: 600px;
			margin: 20px auto;
			background-color: #ffffff;
			border-radius: 8px;
			overflow: hidden;
			box-shadow: 0 2px 4px rgba(0,0,0,0.1);
		}
		.email-header {
			background-color: ' . esc_attr($primary_color) . ';
			color: #ffffff;
			padding: 30px 20px;
			text-align: center;
		}
		.email-header h1 {
			margin: 0;
			font-size: 24px;
		}
		.email-body {
			padding: 30px 20px;
		}
		.email-body h2 {
			color: ' . esc_attr($primary_color) . ';
			font-size: 20px;
			margin-top: 0;
		}
		.appointment-details {
			background-color: #f9f9f9;
			border-left: 4px solid ' . esc_attr($primary_color) . ';
			padding: 15px;
			margin: 20px 0;
		}
		.appointment-details p {
			margin: 8px 0;
		}
		.appointment-details strong {
			color: #333;
		}
		.button {
			display: inline-block;
			padding: 12px 24px;
			background-color: ' . esc_attr($primary_color) . ';
			color: #ffffff !important;
			text-decoration: none;
			border-radius: 5px;
			margin: 15px 0;
		}
		.email-footer {
			background-color: #f9f9f9;
			padding: 20px;
			text-align: center;
			font-size: 12px;
			color: #666;
			border-top: 1px solid #e5e5e5;
		}
		.email-footer p {
			margin: 5px 0;
		}
	</style>
</head>
<body>
	<div class="email-container">
		<div class="email-header">
			<h1>' . esc_html($site_name) . '</h1>
		</div>
		<div class="email-body">
			' . $content . '
		</div>
		<div class="email-footer">
			<p>&copy; ' . wp_date('Y') . ' ' . esc_html($site_name) . '</p>
			<p><a href="' . esc_url($site_url) . '">' . esc_html__('Visit our website', 'pn-tasks-manager') . '</a></p>
		</div>
	</div>
</body>
</html>';

		return $html;
	}

	/**
	 * Get fallback template if file doesn't exist.
	 *
	 * @param string $template_name Template name.
	 * @param array $context Context data.
	 * @return string HTML content.
	 */
	private static function pn_tasks_manager_get_fallback_template($template_name, $context) {
		switch ($template_name) {
			case 'appointment-request':
				return self::pn_tasks_manager_appointment_request_template($context);

			case 'appointment-confirmation':
				return self::pn_tasks_manager_appointment_confirmation_template($context);

			case 'reminder-24h':
				return self::pn_tasks_manager_reminder_template($context);

			case 'cancellation':
				return self::pn_tasks_manager_cancellation_template($context);

			case 'appointment-pending':
				return self::pn_tasks_manager_appointment_pending_template($context);

			case 'appointment-approved':
				return self::pn_tasks_manager_appointment_approved_template($context);

			case 'appointment-rejected':
				return self::pn_tasks_manager_appointment_rejected_template($context);

			default:
				return '<p>' . esc_html__('Email template not found.', 'pn-tasks-manager') . '</p>';
		}
	}

	/**
	 * Video-call / WhatsApp fallback / ICS blocks from the features
	 * layer (already escaped there), or '' when unavailable.
	 */
	private static function pn_tasks_manager_features_html($context, $kind) {
		if (!class_exists('PN_TASKS_MANAGER_Features') || empty($context['id'])) {
			return '';
		}
		if ($kind === 'video') {
			return PN_TASKS_MANAGER_Features::email_video_html($context['id']);
		}
		if ($kind === 'whatsapp') {
			return PN_TASKS_MANAGER_Features::email_whatsapp_html($context['id']);
		}
		if ($kind === 'ics') {
			return PN_TASKS_MANAGER_Features::email_ics_html($context['id']);
		}
		return '';
	}

	/**
	 * Appointment request email template.
	 *
	 * @param array $context Appointment data.
	 * @return string HTML content.
	 */
	private static function pn_tasks_manager_appointment_request_template($context) {
		$formatted_date = date_i18n(get_option('date_format'), strtotime($context['date']));

		$content = '<h2>' . esc_html__('New Appointment Request', 'pn-tasks-manager') . '</h2>';
		$content .= '<p>' . esc_html__('You have received a new appointment request with the following details:', 'pn-tasks-manager') . '</p>';

		$content .= '<div class="appointment-details">';
		$content .= '<p><strong>' . esc_html__('Name:', 'pn-tasks-manager') . '</strong> ' . esc_html($context['user_name']) . '</p>';
		$content .= '<p><strong>' . esc_html__('Email:', 'pn-tasks-manager') . '</strong> ' . esc_html($context['user_email']) . '</p>';

		if (!empty($context['user_phone'])) {
			$content .= '<p><strong>' . esc_html__('Phone:', 'pn-tasks-manager') . '</strong> ' . esc_html($context['user_phone']) . '</p>';
		}

		$content .= '<p><strong>' . esc_html__('Date:', 'pn-tasks-manager') . '</strong> ' . esc_html($formatted_date) . '</p>';
		$content .= '<p><strong>' . esc_html__('Time:', 'pn-tasks-manager') . '</strong> ' . esc_html($context['start_time']) . ' - ' . esc_html($context['end_time']) . '</p>';

		if (!empty($context['description'])) {
			$content .= '<p><strong>' . esc_html__('Notes:', 'pn-tasks-manager') . '</strong><br>' . nl2br(esc_html($context['description'])) . '</p>';
		}

		$content .= '</div>';

		$content .= self::pn_tasks_manager_features_html($context, 'video');
		$content .= '<p><a href="' . esc_url(admin_url('post.php?post=' . $context['id'] . '&action=edit')) . '" class="button">' . esc_html__('View Appointment', 'pn-tasks-manager') . '</a></p>';

		return $content;
	}

	/**
	 * Appointment confirmation email template (to user).
	 *
	 * @param array $context Appointment data.
	 * @return string HTML content.
	 */
	private static function pn_tasks_manager_appointment_confirmation_template($context) {
		$formatted_date = date_i18n(get_option('date_format'), strtotime($context['date']));

		$content = '<h2>' . esc_html__('Appointment Confirmed!', 'pn-tasks-manager') . '</h2>';
		$content .= '<p>' . sprintf(
			/* translators: %s: User name */
			esc_html__('Hello %s,', 'pn-tasks-manager'),
			esc_html($context['user_name'])
		) . '</p>';

		$content .= '<p>' . esc_html__('Thank you for booking an appointment with us. Your appointment has been confirmed with the following details:', 'pn-tasks-manager') . '</p>';

		$content .= '<div class="appointment-details">';
		$content .= '<p><strong>' . esc_html__('Date:', 'pn-tasks-manager') . '</strong> ' . esc_html($formatted_date) . '</p>';
		$content .= '<p><strong>' . esc_html__('Time:', 'pn-tasks-manager') . '</strong> ' . esc_html($context['start_time']) . ' - ' . esc_html($context['end_time']) . '</p>';

		if (!empty($context['description'])) {
			$content .= '<p><strong>' . esc_html__('Notes:', 'pn-tasks-manager') . '</strong><br>' . nl2br(esc_html($context['description'])) . '</p>';
		}

		$content .= '</div>';

		$content .= self::pn_tasks_manager_features_html($context, 'video');
		$content .= self::pn_tasks_manager_features_html($context, 'ics');
		$content .= '<p>' . esc_html__('You will receive a reminder 24 hours before your appointment.', 'pn-tasks-manager') . '</p>';
		$content .= '<p>' . esc_html__('If you need to cancel or reschedule, please contact us as soon as possible.', 'pn-tasks-manager') . '</p>';

		return $content;
	}

	/**
	 * Reminder email template.
	 *
	 * @param array $context Appointment data.
	 * @return string HTML content.
	 */
	private static function pn_tasks_manager_reminder_template($context) {
		$formatted_date = date_i18n(get_option('date_format'), strtotime($context['date']));

		$content = '<h2>' . esc_html__('Appointment Reminder', 'pn-tasks-manager') . '</h2>';
		$content .= '<p>' . sprintf(
			/* translators: %s: User name */
			esc_html__('Hello %s,', 'pn-tasks-manager'),
			esc_html($context['user_name'])
		) . '</p>';

		$content .= '<p>' . esc_html__('This is a friendly reminder about your upcoming appointment:', 'pn-tasks-manager') . '</p>';

		$content .= '<div class="appointment-details">';
		$content .= '<p><strong>' . esc_html__('Date:', 'pn-tasks-manager') . '</strong> ' . esc_html($formatted_date) . '</p>';
		$content .= '<p><strong>' . esc_html__('Time:', 'pn-tasks-manager') . '</strong> ' . esc_html($context['start_time']) . ' - ' . esc_html($context['end_time']) . '</p>';

		if (!empty($context['description'])) {
			$content .= '<p><strong>' . esc_html__('Details:', 'pn-tasks-manager') . '</strong><br>' . nl2br(esc_html($context['description'])) . '</p>';
		}

		$content .= '</div>';

		$content .= self::pn_tasks_manager_features_html($context, 'video');
		$content .= self::pn_tasks_manager_features_html($context, 'whatsapp');
		$content .= self::pn_tasks_manager_features_html($context, 'ics');
		$content .= '<p>' . esc_html__('We look forward to seeing you!', 'pn-tasks-manager') . '</p>';

		return $content;
	}

	/**
	 * Cancellation email template.
	 *
	 * @param array $context Appointment data.
	 * @return string HTML content.
	 */
	private static function pn_tasks_manager_cancellation_template($context) {
		$formatted_date = date_i18n(get_option('date_format'), strtotime($context['date']));

		$content = '<h2>' . esc_html__('Appointment Cancelled', 'pn-tasks-manager') . '</h2>';
		$content .= '<p>' . esc_html__('The following appointment has been cancelled:', 'pn-tasks-manager') . '</p>';

		$content .= '<div class="appointment-details">';
		$content .= '<p><strong>' . esc_html__('Name:', 'pn-tasks-manager') . '</strong> ' . esc_html($context['user_name']) . '</p>';
		$content .= '<p><strong>' . esc_html__('Date:', 'pn-tasks-manager') . '</strong> ' . esc_html($formatted_date) . '</p>';
		$content .= '<p><strong>' . esc_html__('Time:', 'pn-tasks-manager') . '</strong> ' . esc_html($context['start_time']) . ' - ' . esc_html($context['end_time']) . '</p>';
		$content .= '</div>';

		$content .= '<p>' . esc_html__('If you did not request this cancellation or would like to reschedule, please contact us.', 'pn-tasks-manager') . '</p>';

		return $content;
	}

	/**
	 * Pending appointment email template (to admin).
	 *
	 * @param array $context Appointment data.
	 * @return string HTML content.
	 */
	private static function pn_tasks_manager_appointment_pending_template($context) {
		$formatted_date = date_i18n(get_option('date_format'), strtotime($context['date']));

		$content = '<h2>' . esc_html__('New Appointment Request (Pending Approval)', 'pn-tasks-manager') . '</h2>';
		$content .= '<p>' . esc_html__('A new appointment request requires your approval:', 'pn-tasks-manager') . '</p>';

		$content .= '<div class="appointment-details">';
		$content .= '<p><strong>' . esc_html__('Name:', 'pn-tasks-manager') . '</strong> ' . esc_html($context['user_name']) . '</p>';
		$content .= '<p><strong>' . esc_html__('Email:', 'pn-tasks-manager') . '</strong> ' . esc_html($context['user_email']) . '</p>';

		if (!empty($context['user_phone'])) {
			$content .= '<p><strong>' . esc_html__('Phone:', 'pn-tasks-manager') . '</strong> ' . esc_html($context['user_phone']) . '</p>';
		}

		$content .= '<p><strong>' . esc_html__('Date:', 'pn-tasks-manager') . '</strong> ' . esc_html($formatted_date) . '</p>';
		$content .= '<p><strong>' . esc_html__('Time:', 'pn-tasks-manager') . '</strong> ' . esc_html($context['start_time']) . ' - ' . esc_html($context['end_time']) . '</p>';

		if (!empty($context['description'])) {
			$content .= '<p><strong>' . esc_html__('Notes:', 'pn-tasks-manager') . '</strong><br>' . nl2br(esc_html($context['description'])) . '</p>';
		}

		$content .= '</div>';

		// Link to the frontend booking page where the admin panel is
		$page_url = get_post_meta($context['id'], 'pn_tasks_manager_appointment_page_url', true);
		if (!empty($page_url)) {
			$review_url = $page_url;
		} else {
			// Fallback to admin dashboard
			$review_url = admin_url('post.php?post=' . $context['id'] . '&action=edit');
		}

		$content .= '<p><a href="' . esc_url($review_url) . '" class="button">' . esc_html__('Review & Approve', 'pn-tasks-manager') . '</a></p>';

		return $content;
	}

	/**
	 * Appointment approved email template (to user).
	 *
	 * @param array $context Appointment data.
	 * @return string HTML content.
	 */
	private static function pn_tasks_manager_appointment_approved_template($context) {
		$formatted_date = date_i18n(get_option('date_format'), strtotime($context['date']));

		$content = '<h2>' . esc_html__('Your Appointment Has Been Approved!', 'pn-tasks-manager') . '</h2>';
		$content .= '<p>' . sprintf(
			/* translators: %s: User name */
			esc_html__('Hello %s,', 'pn-tasks-manager'),
			esc_html($context['user_name'])
		) . '</p>';

		$content .= '<p>' . esc_html__('Great news! Your appointment has been approved and confirmed with the following details:', 'pn-tasks-manager') . '</p>';

		$content .= '<div class="appointment-details">';
		$content .= '<p><strong>' . esc_html__('Date:', 'pn-tasks-manager') . '</strong> ' . esc_html($formatted_date) . '</p>';
		$content .= '<p><strong>' . esc_html__('Time:', 'pn-tasks-manager') . '</strong> ' . esc_html($context['start_time']) . ' - ' . esc_html($context['end_time']) . '</p>';

		if (!empty($context['description'])) {
			$content .= '<p><strong>' . esc_html__('Notes:', 'pn-tasks-manager') . '</strong><br>' . nl2br(esc_html($context['description'])) . '</p>';
		}

		$content .= '</div>';

		$content .= self::pn_tasks_manager_features_html($context, 'video');
		$content .= self::pn_tasks_manager_features_html($context, 'ics');
		$content .= '<p>' . esc_html__('You will receive a reminder 24 hours before your appointment.', 'pn-tasks-manager') . '</p>';
		$content .= '<p>' . esc_html__('If you need to cancel or reschedule, please contact us as soon as possible.', 'pn-tasks-manager') . '</p>';

		return $content;
	}

	/**
	 * Appointment rejected email template (to user).
	 *
	 * @param array $context Appointment data.
	 * @return string HTML content.
	 */
	private static function pn_tasks_manager_appointment_rejected_template($context) {
		$formatted_date = date_i18n(get_option('date_format'), strtotime($context['date']));

		$content = '<h2>' . esc_html__('Appointment Not Approved', 'pn-tasks-manager') . '</h2>';
		$content .= '<p>' . sprintf(
			/* translators: %s: User name */
			esc_html__('Hello %s,', 'pn-tasks-manager'),
			esc_html($context['user_name'])
		) . '</p>';

		$content .= '<p>' . esc_html__('Unfortunately, your appointment request could not be approved at this time:', 'pn-tasks-manager') . '</p>';

		$content .= '<div class="appointment-details">';
		$content .= '<p><strong>' . esc_html__('Date:', 'pn-tasks-manager') . '</strong> ' . esc_html($formatted_date) . '</p>';
		$content .= '<p><strong>' . esc_html__('Time:', 'pn-tasks-manager') . '</strong> ' . esc_html($context['start_time']) . ' - ' . esc_html($context['end_time']) . '</p>';
		$content .= '</div>';

		$content .= '<p>' . esc_html__('Please feel free to book a new appointment at a different time, or contact us for more information.', 'pn-tasks-manager') . '</p>';

		return $content;
	}
}
