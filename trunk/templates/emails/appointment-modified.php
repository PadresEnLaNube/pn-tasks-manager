<?php
/**
 * Email template: Appointment Modified
 *
 * This template is used when an appointment is modified.
 * Available variables: $user_name, $user_email, $user_phone, $date, $start_time, $end_time, $description, $id
 * Also available: $old_date, $old_start_time (if date/time changed)
 *
 * @package    PN_TASKS_MANAGER
 * @since      1.0.13
 */

if (!defined('ABSPATH')) {
	exit;
}

$formatted_date = date_i18n(get_option('date_format'), strtotime($date));
$formatted_old_date = !empty($old_date) ? date_i18n(get_option('date_format'), strtotime($old_date)) : '';

// Generate management URLs
$manage_url = '';
$cancel_url = '';

if (class_exists('PN_TASKS_MANAGER_Appointment_Manager')) {
	$manage_url = PN_TASKS_MANAGER_Appointment_Manager::pn_tasks_manager_get_management_url($id, 'manage');
	$cancel_url = PN_TASKS_MANAGER_Appointment_Manager::pn_tasks_manager_get_management_url($id, 'cancel');
}
?>

<h2><?php esc_html_e('Appointment Modified', 'pn-tasks-manager'); ?></h2>

<p><?php esc_html_e('An appointment has been modified. Here are the updated details:', 'pn-tasks-manager'); ?></p>

<?php if (!empty($old_date) || !empty($old_start_time)) : ?>
	<div class="appointment-changes">
		<h3><?php esc_html_e('Changes:', 'pn-tasks-manager'); ?></h3>

		<?php if (!empty($old_date) && $old_date !== $date) : ?>
			<p><strong><?php esc_html_e('Date changed:', 'pn-tasks-manager'); ?></strong><br>
			<?php /* translators: %s: Previous date */ echo esc_html(sprintf(__('From: %s', 'pn-tasks-manager'), $formatted_old_date)); ?><br>
			<?php /* translators: %s: New date */ echo esc_html(sprintf(__('To: %s', 'pn-tasks-manager'), $formatted_date)); ?></p>
		<?php endif; ?>

		<?php if (!empty($old_start_time) && $old_start_time !== $start_time) : ?>
			<p><strong><?php esc_html_e('Time changed:', 'pn-tasks-manager'); ?></strong><br>
			<?php /* translators: %s: Previous start time */ echo esc_html(sprintf(__('From: %s', 'pn-tasks-manager'), $old_start_time)); ?><br>
			<?php /* translators: %s: New start time */ echo esc_html(sprintf(__('To: %s', 'pn-tasks-manager'), $start_time)); ?></p>
		<?php endif; ?>
	</div>
<?php endif; ?>
			/* translators: %s: the previous appointment time */
			echo esc_html(sprintf(__('From: %s', 'pn-tasks-manager'), $old_start_time)); ?><br>
			<?php
			/* translators: %s: the new appointment time */
			echo esc_html(sprintf(__('To: %s', 'pn-tasks-manager'), $start_time)); ?></p>
		<?php endif; ?>
	</div>
<?php endif; ?>

<div class="appointment-details">
	<h3><?php esc_html_e('Updated Appointment Details:', 'pn-tasks-manager'); ?></h3>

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

<?php if (!empty($manage_url)) : ?>
<div class="appointment-actions" style="margin: 30px 0; text-align: center;">
	<p style="margin-bottom: 15px;"><?php esc_html_e('Need to make additional changes?', 'pn-tasks-manager'); ?></p>

	<table cellpadding="0" cellspacing="0" border="0" style="margin: 0 auto;">
		<tr>
			<td style="padding: 0 5px;">
				<a href="<?php echo esc_url($manage_url); ?>" class="button" style="display: inline-block; padding: 12px 24px; background-color: #b84a00; color: #ffffff; text-decoration: none; border-radius: 6px; font-weight: 600;">
					<?php esc_html_e('Modify Appointment', 'pn-tasks-manager'); ?>
				</a>
			</td>
			<td style="padding: 0 5px;">
				<a href="<?php echo esc_url($cancel_url); ?>" class="button" style="display: inline-block; padding: 12px 24px; background-color: #dc3232; color: #ffffff; text-decoration: none; border-radius: 6px; font-weight: 600;">
					<?php esc_html_e('Cancel Appointment', 'pn-tasks-manager'); ?>
				</a>
			</td>
		</tr>
	</table>
</div>
<?php endif; ?>

<p><?php esc_html_e('If you did not make this change, please contact us immediately.', 'pn-tasks-manager'); ?></p>
