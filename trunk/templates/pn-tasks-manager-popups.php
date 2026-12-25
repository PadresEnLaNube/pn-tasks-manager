<?php
/**
 * Provide common popups for the plugin
 *
 * This file is used to markup the common popups of the plugin.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 *
 * @package    PN_TASKS_MANAGER
 * @subpackage pn-tasks-manager/common/templates
 */

  if (!defined('ABSPATH')) exit; // Exit if accessed directly
?>
<div class="pn-tasks-manager-popup-overlay pn-tasks-manager-display-none-soft"></div>
<div class="pn-tasks-manager-menu-more-overlay pn-tasks-manager-display-none-soft"></div>

<?php foreach (PN_TASKS_MANAGER_CPTS as $pn_tasks_manager_cpt => $pn_tasks_manager_cpt_name) : ?>
  <div id="pn-tasks-manager-popup-<?php echo esc_attr($pn_tasks_manager_cpt); ?>-add" class="pn-tasks-manager-popup pn-tasks-manager-popup-size-medium pn-tasks-manager-display-none-soft" role="dialog" aria-modal="true">
    <?php PN_TASKS_MANAGER_Data::pn_tasks_manager_popup_loader(); ?>
  </div>

  <div id="pn-tasks-manager-popup-<?php echo esc_attr($pn_tasks_manager_cpt); ?>-check" class="pn-tasks-manager-popup pn-tasks-manager-popup-size-medium pn-tasks-manager-display-none-soft" role="dialog" aria-modal="true">
    <?php PN_TASKS_MANAGER_Data::pn_tasks_manager_popup_loader(); ?>
  </div>

  <div id="pn-tasks-manager-popup-<?php echo esc_attr($pn_tasks_manager_cpt); ?>-view" class="pn-tasks-manager-popup pn-tasks-manager-popup-size-medium pn-tasks-manager-display-none-soft" role="dialog" aria-modal="true">
    <?php PN_TASKS_MANAGER_Data::pn_tasks_manager_popup_loader(); ?>
  </div>

  <div id="pn-tasks-manager-popup-<?php echo esc_attr($pn_tasks_manager_cpt); ?>-edit" class="pn-tasks-manager-popup pn-tasks-manager-popup-size-medium pn-tasks-manager-display-none-soft" role="dialog" aria-modal="true">
    <?php PN_TASKS_MANAGER_Data::pn_tasks_manager_popup_loader(); ?>
  </div>

  <div id="pn-tasks-manager-popup-<?php echo esc_attr($pn_tasks_manager_cpt); ?>-remove" class="pn-tasks-manager-popup pn-tasks-manager-popup-size-medium pn-tasks-manager-display-none-soft">
    <div class="pn-tasks-manager-popup-content" role="dialog" aria-modal="true" aria-labelledby="pn-tasks-manager-popup-remove-title">
      <div class="pn-tasks-manager-popup-header">
        <div class="pn-tasks-manager-popup-title">
          <h3 id="pn-tasks-manager-popup-remove-title"><?php echo esc_html($pn_tasks_manager_cpt_name); ?> <?php esc_html_e('removal', 'pn-tasks-manager'); ?></h3>
        </div>
        <button type="button" class="pn-tasks-manager-popup-close-wrapper" aria-label="<?php esc_attr_e('Close', 'pn-tasks-manager'); ?>" title="<?php esc_attr_e('Close', 'pn-tasks-manager'); ?>"><i class="material-icons-outlined" aria-hidden="true">close</i></button>
      </div>
      <div class="pn-tasks-manager-popup-body">
        <p class="pn-tasks-manager-text-align-center pn-tasks-manager-mb-0"><?php echo esc_html($pn_tasks_manager_cpt_name); ?> <?php esc_html_e('will be completely deleted. This process cannot be reversed and cannot be recovered.', 'pn-tasks-manager'); ?></p>
      </div>
      <div class="pn-tasks-manager-popup-footer">
        <a href="#" class="pn-tasks-manager-popup-close pn-tasks-manager-popup-close-link"><?php esc_html_e('Cancel', 'pn-tasks-manager'); ?></a>
        <a href="#" class="pn-tasks-manager-btn pn-tasks-manager-btn-mini pn-tasks-manager-<?php echo esc_attr($pn_tasks_manager_cpt); ?>-remove" data-pn-tasks-manager-post-type="<?php echo esc_attr($pn_tasks_manager_cpt); ?>"><?php esc_html_e('Remove', 'pn-tasks-manager'); ?> <?php echo esc_html($pn_tasks_manager_cpt_name); ?></a>
      </div>
    </div>
  </div>
<?php endforeach; ?>