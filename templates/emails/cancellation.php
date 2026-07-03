<?php
/**
 * Email template: Cancellation
 *
 * This template is used when an appointment is cancelled.
 * Available variables: $user_name, $user_email, $date, $start_time, $end_time, $description
 *
 * @package    PN_TASKS_MANAGER
 * @since      1.0.13
 */

if (!defined('ABSPATH')) {
	exit;
}

$formatted_date = date_i18n(get_option('date_format'), strtotime($date));
?>

<h2><?php esc_html_e('Appointment Cancelled', 'pn-tasks-manager'); ?></h2>

<p><?php esc_html_e('The following appointment has been cancelled:', 'pn-tasks-manager'); ?></p>

<div class="appointment-details">
	<p><strong><?php esc_html_e('Name:', 'pn-tasks-manager'); ?></strong> <?php echo esc_html($user_name); ?></p>
	<p><strong><?php esc_html_e('Email:', 'pn-tasks-manager'); ?></strong> <?php echo esc_html($user_email); ?></p>
	<p><strong><?php esc_html_e('Date:', 'pn-tasks-manager'); ?></strong> <?php echo esc_html($formatted_date); ?></p>
	<p><strong><?php esc_html_e('Time:', 'pn-tasks-manager'); ?></strong> <?php echo esc_html($start_time); ?> - <?php echo esc_html($end_time); ?></p>
</div>

<p><?php esc_html_e('If you did not request this cancellation or would like to reschedule, please contact us.', 'pn-tasks-manager'); ?></p>

<p><?php esc_html_e('Thank you for your understanding.', 'pn-tasks-manager'); ?></p>
