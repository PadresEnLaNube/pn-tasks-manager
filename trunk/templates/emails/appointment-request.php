<?php
/**
 * Email template: Appointment Request
 *
 * This template is used when a new appointment is requested.
 * Available variables: $user_name, $user_email, $user_phone, $date, $start_time, $end_time, $description, $id
 *
 * @package    PN_TASKS_MANAGER
 * @since      1.0.13
 */

if (!defined('ABSPATH')) {
	exit;
}

$formatted_date = date_i18n(get_option('date_format'), strtotime($date));
?>

<h2><?php esc_html_e('New Appointment Request', 'pn-tasks-manager'); ?></h2>

<p><?php esc_html_e('You have received a new appointment request with the following details:', 'pn-tasks-manager'); ?></p>

<div class="appointment-details">
	<p><strong><?php esc_html_e('Name:', 'pn-tasks-manager'); ?></strong> <?php echo esc_html($user_name); ?></p>
	<p><strong><?php esc_html_e('Email:', 'pn-tasks-manager'); ?></strong> <?php echo esc_html($user_email); ?></p>

	<?php if (!empty($user_phone)) : ?>
		<p><strong><?php esc_html_e('Phone:', 'pn-tasks-manager'); ?></strong> <?php echo esc_html($user_phone); ?></p>
	<?php endif; ?>

	<p><strong><?php esc_html_e('Date:', 'pn-tasks-manager'); ?></strong> <?php echo esc_html($formatted_date); ?></p>
	<p><strong><?php esc_html_e('Time:', 'pn-tasks-manager'); ?></strong> <?php echo esc_html($start_time); ?> - <?php echo esc_html($end_time); ?></p>

	<?php if (!empty($description)) : ?>
		<p><strong><?php esc_html_e('Notes:', 'pn-tasks-manager'); ?></strong><br>
		<?php echo nl2br(esc_html($description)); ?></p>
	<?php endif; ?>
</div>

<?php if (class_exists('PN_TASKS_MANAGER_Features')) : ?>
	<?php echo PN_TASKS_MANAGER_Features::email_video_html($id); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the builder. ?>
<?php endif; ?>

<p><a href="<?php echo esc_url(admin_url('post.php?post=' . $id . '&action=edit')); ?>" class="button">
	<?php esc_html_e('View Appointment in Admin', 'pn-tasks-manager'); ?>
</a></p>

<p><?php esc_html_e('You can manage this appointment from your WordPress dashboard.', 'pn-tasks-manager'); ?></p>
