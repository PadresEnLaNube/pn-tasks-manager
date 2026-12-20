<?php
/**
 * Email template: Appointment Confirmation
 *
 * This template is sent to users when their appointment is confirmed.
 * Available variables: $user_name, $user_email, $user_phone, $date, $start_time, $end_time, $description, $id
 *
 * @package    PN_TASKS_MANAGER
 * @since      1.0.13
 */

if (!defined('ABSPATH')) {
	exit;
}

$formatted_date = date_i18n(get_option('date_format'), strtotime($date));

// Generate management URLs
$manage_url = '';
$cancel_url = '';

if (class_exists('PN_TASKS_MANAGER_Appointment_Manager')) {
	$manage_url = PN_TASKS_MANAGER_Appointment_Manager::pn_tasks_manager_get_management_url($id, 'manage');
	$cancel_url = PN_TASKS_MANAGER_Appointment_Manager::pn_tasks_manager_get_management_url($id, 'cancel');
}
?>

<h2><?php esc_html_e('Appointment Confirmed', 'pn-tasks-manager'); ?></h2>

<p><?php
	/* translators: %s: User name */
	echo sprintf(esc_html__('Hello %s,', 'pn-tasks-manager'), esc_html($user_name));
?></p>

<p><?php esc_html_e('Your appointment has been confirmed with the following details:', 'pn-tasks-manager'); ?></p>

<div class="appointment-details" style="background: #f5f5f5; padding: 20px; border-radius: 8px; margin: 20px 0;">
	<p style="margin: 10px 0;"><strong><?php esc_html_e('Date:', 'pn-tasks-manager'); ?></strong> <?php echo esc_html($formatted_date); ?></p>
	<p style="margin: 10px 0;"><strong><?php esc_html_e('Time:', 'pn-tasks-manager'); ?></strong> <?php echo esc_html($start_time); ?> - <?php echo esc_html($end_time); ?></p>

	<?php if (!empty($description)) : ?>
		<p style="margin: 10px 0;"><strong><?php esc_html_e('Notes:', 'pn-tasks-manager'); ?></strong><br>
		<?php echo nl2br(esc_html($description)); ?></p>
	<?php endif; ?>
</div>

<?php if (class_exists('PN_TASKS_MANAGER_Features')) : ?>
	<?php echo PN_TASKS_MANAGER_Features::email_video_html($id); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the builder. ?>
<?php endif; ?>
<?php if (class_exists('PN_TASKS_MANAGER_Features')) : ?>
	<?php echo PN_TASKS_MANAGER_Features::email_ics_html($id); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the builder. ?>
<?php endif; ?>

<?php if (!empty($manage_url)) : ?>
<div class="appointment-actions" style="margin: 30px 0; text-align: center;">
	<p style="margin-bottom: 15px;"><?php esc_html_e('Need to make changes to your appointment?', 'pn-tasks-manager'); ?></p>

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

<p><?php esc_html_e('We look forward to seeing you!', 'pn-tasks-manager'); ?></p>

<p style="margin-top: 30px; font-size: 12px; color: #666;">
	<?php esc_html_e('This is an automated message. Please do not reply to this email.', 'pn-tasks-manager'); ?>
</p>
