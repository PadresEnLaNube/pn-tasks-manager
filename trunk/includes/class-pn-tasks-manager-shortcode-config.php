<?php
/**
 * Shortcode Configuration Manager
 *
 * Handles custom configuration for shortcode instances (title, description, image)
 *
 * @link       padresenlanube.com/
 * @since      1.0.62
 * @package    PN_TASKS_MANAGER
 * @subpackage pn-tasks-manager/includes
 * @author     Padres en la Nube
 */
class PN_TASKS_MANAGER_Shortcode_Config
{
  /**
   * Get configuration for a shortcode instance
   *
   * @param string $shortcode_id Unique ID for the shortcode instance
   * @return array Configuration array
   */
  public static function get_config($shortcode_id)
  {
    $configs = get_option('pn_tasks_manager_shortcode_configs', []);

    if (isset($configs[$shortcode_id])) {
      return wp_parse_args($configs[$shortcode_id], [
        'title' => '',
        'description' => '',
        'image_id' => 0,
        'image_url' => '',
        'welcome_message' => '',
        'success_message' => '',
        'timezone' => '',
        'show_timezone_selector' => '1',
        'require_approval' => '',
        'notify_admin_email' => '',
        'admin_email' => '',
        'custom_slots_enabled' => '',
        'custom_duration' => '',
        'custom_breaks_enabled' => '',
        'custom_break_duration' => '',
        'custom_timeslots' => '',
      ]);
    }

    return [
      'title' => '',
      'description' => '',
      'image_id' => 0,
      'image_url' => '',
      'welcome_message' => '',
      'success_message' => '',
      'timezone' => '',
      'show_timezone_selector' => '1',
      'require_approval' => '',
      'notify_admin_email' => '',
      'admin_email' => '',
      'custom_slots_enabled' => '',
      'custom_duration' => '',
      'custom_breaks_enabled' => '',
      'custom_break_duration' => '',
      'custom_timeslots' => '',
    ];
  }

  /**
   * Save configuration for a shortcode instance
   *
   * @param string $shortcode_id Unique ID for the shortcode instance
   * @param array $config Configuration data
   * @return bool Success status
   */
  public static function save_config($shortcode_id, $config)
  {
    if (!current_user_can('manage_options')) {
      return false;
    }

    $configs = get_option('pn_tasks_manager_shortcode_configs', []);

    $configs[$shortcode_id] = [
      'title' => sanitize_text_field($config['title'] ?? ''),
      'description' => wp_kses_post($config['description'] ?? ''),
      'image_id' => absint($config['image_id'] ?? 0),
      'image_url' => esc_url($config['image_url'] ?? ''),
      'welcome_message' => wp_kses_post($config['welcome_message'] ?? ''),
      'success_message' => wp_kses_post($config['success_message'] ?? ''),
      'timezone' => sanitize_text_field($config['timezone'] ?? ''),
      'show_timezone_selector' => sanitize_text_field($config['show_timezone_selector'] ?? '1'),
      'require_approval' => sanitize_text_field($config['require_approval'] ?? ''),
      'notify_admin_email' => sanitize_text_field($config['notify_admin_email'] ?? ''),
      'admin_email' => sanitize_email($config['admin_email'] ?? ''),
      'custom_slots_enabled' => sanitize_text_field($config['custom_slots_enabled'] ?? ''),
      'custom_duration' => absint($config['custom_duration'] ?? 0),
      'custom_break_duration' => absint($config['custom_break_duration'] ?? 0),
      'custom_breaks_enabled' => sanitize_text_field($config['custom_breaks_enabled'] ?? ''),
      'custom_timeslots' => sanitize_text_field($config['custom_timeslots'] ?? ''),
    ];

    return update_option('pn_tasks_manager_shortcode_configs', $configs);
  }

  /**
   * Delete configuration for a shortcode instance
   *
   * @param string $shortcode_id Unique ID for the shortcode instance
   * @return bool Success status
   */
  public static function delete_config($shortcode_id)
  {
    if (!current_user_can('manage_options')) {
      return false;
    }

    $configs = get_option('pn_tasks_manager_shortcode_configs', []);

    if (isset($configs[$shortcode_id])) {
      unset($configs[$shortcode_id]);
      return update_option('pn_tasks_manager_shortcode_configs', $configs);
    }

    return false;
  }

  /**
   * Render edit button for administrators
   *
   * @param string $shortcode_id Unique ID for the shortcode instance
   * @param string $shortcode_type Type of shortcode (calendar, booking, etc.)
   * @return string HTML for edit button
   */
  public static function render_edit_button($shortcode_id, $shortcode_type)
  {
    if (!current_user_can('manage_options')) {
      return '';
    }

    $config = self::get_config($shortcode_id);

    ob_start();
    ?>
    <div class="pn-tasks-manager-shortcode-config-btn-wrapper">
      <button type="button"
              class="pn-tasks-manager-shortcode-config-edit-btn"
              data-shortcode-id="<?php echo esc_attr($shortcode_id); ?>"
              data-shortcode-type="<?php echo esc_attr($shortcode_type); ?>"
              data-config="<?php echo esc_attr(wp_json_encode($config)); ?>"
              title="<?php esc_attr_e('Edit shortcode configuration', 'pn-tasks-manager'); ?>">
        <i class="material-icons-outlined">settings</i>
        <span><?php esc_html_e('Configure', 'pn-tasks-manager'); ?></span>
      </button>
    </div>
    <?php
    return ob_get_clean();
  }

  /**
   * Render the configuration popup
   */
  public static function render_popup()
  {
    if (!current_user_can('manage_options')) {
      return;
    }

    ?>
    <div id="pn-tasks-manager-shortcode-config-popup" class="pn-tasks-manager-popup pn-tasks-manager-popup-size-large">
      <div class="pn-tasks-manager-popup-overlay"></div>
      <div class="pn-tasks-manager-popup-content pn-tasks-manager-shortcode-config-popup-content">
        <button type="button" class="pn-tasks-manager-popup-close-wrapper">
          <i class="material-icons-outlined">close</i>
        </button>

        <div class="pn-tasks-manager-shortcode-config-popup-header">
          <h2><?php esc_html_e('Configure Shortcode', 'pn-tasks-manager'); ?></h2>
          <p class="pn-tasks-manager-shortcode-config-popup-subtitle"><?php esc_html_e('Customize all settings for this shortcode instance.', 'pn-tasks-manager'); ?></p>
        </div>

        <div class="pn-tasks-manager-shortcode-config-popup-body">
          <form id="pn-tasks-manager-shortcode-config-form">
            <input type="hidden" id="pn-tasks-manager-shortcode-config-id" name="shortcode_id" value="">
            <input type="hidden" id="pn-tasks-manager-shortcode-config-type" name="shortcode_type" value="">

            <!-- Title -->
            <div class="pn-tasks-manager-form-group">
              <label for="pn-tasks-manager-shortcode-config-title" class="pn-tasks-manager-form-label">
                <?php esc_html_e('Title', 'pn-tasks-manager'); ?>
              </label>
              <input type="text"
                     id="pn-tasks-manager-shortcode-config-title"
                     name="title"
                     class="pn-tasks-manager-field pn-tasks-manager-width-100-percent"
                     placeholder="<?php esc_attr_e('Enter custom title', 'pn-tasks-manager'); ?>">
            </div>

            <!-- Description -->
            <div class="pn-tasks-manager-form-group">
              <label for="pn-tasks-manager-shortcode-config-description" class="pn-tasks-manager-form-label">
                <?php esc_html_e('Description', 'pn-tasks-manager'); ?>
              </label>
              <textarea id="pn-tasks-manager-shortcode-config-description"
                        name="description"
                        class="pn-tasks-manager-field pn-tasks-manager-width-100-percent pn-tasks-manager-wysiwyg"
                        rows="4"
                        placeholder="<?php esc_attr_e('Enter custom description', 'pn-tasks-manager'); ?>"></textarea>
            </div>

            <!-- Image -->
            <div class="pn-tasks-manager-form-group">
              <label class="pn-tasks-manager-form-label">
                <?php esc_html_e('Image', 'pn-tasks-manager'); ?>
              </label>

              <div class="pn-tasks-manager-shortcode-config-image-wrapper">
                <div id="pn-tasks-manager-shortcode-config-image-preview" class="pn-tasks-manager-shortcode-config-image-preview">
                  <img src="" alt="" style="display: none;">
                  <p class="pn-tasks-manager-shortcode-config-no-image"><?php esc_html_e('No image selected', 'pn-tasks-manager'); ?></p>
                </div>

                <input type="hidden" id="pn-tasks-manager-shortcode-config-image-id" name="image_id" value="0">
                <input type="hidden" id="pn-tasks-manager-shortcode-config-image-url" name="image_url" value="">

                <div class="pn-tasks-manager-shortcode-config-image-actions">
                  <button type="button" class="pn-tasks-manager-btn pn-tasks-manager-btn-mini pn-tasks-manager-btn-transparent pn-tasks-manager-shortcode-config-select-image">
                    <i class="material-icons-outlined">add_photo_alternate</i>
                    <?php esc_html_e('Select Image', 'pn-tasks-manager'); ?>
                  </button>
                  <button type="button" class="pn-tasks-manager-btn pn-tasks-manager-btn-mini pn-tasks-manager-btn-transparent pn-tasks-manager-shortcode-config-remove-image" style="display: none;">
                    <i class="material-icons-outlined">delete</i>
                    <?php esc_html_e('Remove Image', 'pn-tasks-manager'); ?>
                  </button>
                </div>
              </div>
            </div>

            <!-- Welcome Message (for booking shortcode) -->
            <div class="pn-tasks-manager-form-group pn-tasks-manager-shortcode-config-booking-field" style="display: none;">
              <label for="pn-tasks-manager-shortcode-config-welcome-message" class="pn-tasks-manager-form-label">
                <?php esc_html_e('Welcome Message', 'pn-tasks-manager'); ?>
              </label>
              <textarea id="pn-tasks-manager-shortcode-config-welcome-message"
                        name="welcome_message"
                        class="pn-tasks-manager-field pn-tasks-manager-width-100-percent pn-tasks-manager-wysiwyg"
                        rows="6"
                        placeholder="<?php esc_attr_e('Enter welcome message for step 1', 'pn-tasks-manager'); ?>"></textarea>
            </div>

            <!-- Success Message (for booking shortcode) -->
            <div class="pn-tasks-manager-form-group pn-tasks-manager-shortcode-config-booking-field" style="display: none;">
              <label for="pn-tasks-manager-shortcode-config-success-message" class="pn-tasks-manager-form-label">
                <?php esc_html_e('Success Message', 'pn-tasks-manager'); ?>
              </label>
              <textarea id="pn-tasks-manager-shortcode-config-success-message"
                        name="success_message"
                        class="pn-tasks-manager-field pn-tasks-manager-width-100-percent pn-tasks-manager-wysiwyg"
                        rows="6"
                        placeholder="<?php esc_attr_e('Enter success message for final step', 'pn-tasks-manager'); ?>"></textarea>
            </div>

            <!-- Timezone (for booking shortcode) -->
            <div class="pn-tasks-manager-form-group pn-tasks-manager-shortcode-config-booking-field" style="display: none;">
              <label for="pn-tasks-manager-shortcode-config-timezone" class="pn-tasks-manager-form-label">
                <?php esc_html_e('Business Timezone', 'pn-tasks-manager'); ?>
              </label>
              <select id="pn-tasks-manager-shortcode-config-timezone"
                      name="timezone"
                      class="pn-tasks-manager-field pn-tasks-manager-width-100-percent">
                <option value=""><?php esc_html_e('Select timezone', 'pn-tasks-manager'); ?></option>
                <?php
                $timezones = timezone_identifiers_list();
                $timezone_by_continent = [];

                foreach ($timezones as $timezone) {
                  $parts = explode('/', $timezone);
                  if (count($parts) > 1) {
                    $continent = $parts[0];
                    if (!isset($timezone_by_continent[$continent])) {
                      $timezone_by_continent[$continent] = [];
                    }
                    $timezone_by_continent[$continent][] = $timezone;
                  }
                }

                foreach ($timezone_by_continent as $continent => $continent_timezones) {
                  echo '<optgroup label="' . esc_attr($continent) . '">';
                  foreach ($continent_timezones as $tz) {
                    echo '<option value="' . esc_attr($tz) . '">' . esc_html(str_replace('_', ' ', $tz)) . '</option>';
                  }
                  echo '</optgroup>';
                }
                ?>
              </select>
              <p class="description"><?php esc_html_e('Set the timezone where your business operates. All availability times are based on this timezone.', 'pn-tasks-manager'); ?></p>
            </div>

            <!-- Show Timezone Selector (for booking shortcode) -->
            <div class="pn-tasks-manager-form-group pn-tasks-manager-shortcode-config-booking-field" style="display: none;">
              <div class="pn-tasks-manager-form-group-checkbox">
                <label class="pn-tasks-manager-switch">
                  <input type="checkbox"
                         id="pn-tasks-manager-shortcode-config-show-timezone"
                         name="show_timezone_selector"
                         value="1">
                  <span class="pn-tasks-manager-slider pn-tasks-manager-round"></span>
                </label>
                <label for="pn-tasks-manager-shortcode-config-show-timezone" class="pn-tasks-manager-form-label">
                  <?php esc_html_e('Show Timezone Selector', 'pn-tasks-manager'); ?>
                </label>
              </div>
              <p class="description"><?php esc_html_e('Allow visitors to see and change their timezone for appointment times.', 'pn-tasks-manager'); ?></p>
            </div>

            <!-- Require Approval (for booking shortcode) -->
            <div class="pn-tasks-manager-form-group pn-tasks-manager-shortcode-config-booking-field" style="display: none;">
              <div class="pn-tasks-manager-form-group-checkbox">
                <label class="pn-tasks-manager-switch">
                  <input type="checkbox"
                         id="pn-tasks-manager-shortcode-config-require-approval"
                         name="require_approval"
                         value="1">
                  <span class="pn-tasks-manager-slider pn-tasks-manager-round"></span>
                </label>
                <label for="pn-tasks-manager-shortcode-config-require-approval" class="pn-tasks-manager-form-label">
                  <?php esc_html_e('Require Approval', 'pn-tasks-manager'); ?>
                </label>
              </div>
              <p class="description"><?php esc_html_e('Appointments will be set to "Pending" status until an admin approves them.', 'pn-tasks-manager'); ?></p>
            </div>

            <!-- Notify Admin Email (for booking shortcode) -->
            <div class="pn-tasks-manager-form-group pn-tasks-manager-shortcode-config-booking-field" style="display: none;">
              <div class="pn-tasks-manager-form-group-checkbox">
                <label class="pn-tasks-manager-switch">
                  <input type="checkbox"
                         id="pn-tasks-manager-shortcode-config-notify-admin-email"
                         name="notify_admin_email"
                         value="1">
                  <span class="pn-tasks-manager-slider pn-tasks-manager-round"></span>
                </label>
                <label for="pn-tasks-manager-shortcode-config-notify-admin-email" class="pn-tasks-manager-form-label">
                  <?php esc_html_e('Send Notification to Custom Email', 'pn-tasks-manager'); ?>
                </label>
              </div>
              <p class="description"><?php esc_html_e('Send appointment notifications to a custom email address instead of the default admin email.', 'pn-tasks-manager'); ?></p>
            </div>

            <!-- Admin Email (for booking shortcode) -->
            <div class="pn-tasks-manager-form-group pn-tasks-manager-shortcode-config-booking-field pn-tasks-manager-shortcode-config-admin-email-field" style="display: none;">
              <label for="pn-tasks-manager-shortcode-config-admin-email" class="pn-tasks-manager-form-label">
                <?php esc_html_e('Notification Email Address', 'pn-tasks-manager'); ?>
              </label>
              <input type="email"
                     id="pn-tasks-manager-shortcode-config-admin-email"
                     name="admin_email"
                     class="pn-tasks-manager-field pn-tasks-manager-width-100-percent"
                     placeholder="<?php esc_attr_e('admin@example.com', 'pn-tasks-manager'); ?>">
              <p class="description"><?php esc_html_e('Email address to receive appointment notifications.', 'pn-tasks-manager'); ?></p>
            </div>

            <!-- Custom Appointment Slots (for booking shortcode) -->
            <div class="pn-tasks-manager-form-group pn-tasks-manager-shortcode-config-booking-field" style="display: none;">
              <div class="pn-tasks-manager-form-group-checkbox">
                <label class="pn-tasks-manager-switch">
                  <input type="checkbox"
                         id="pn-tasks-manager-shortcode-config-custom-slots"
                         name="custom_slots_enabled"
                         value="1">
                  <span class="pn-tasks-manager-slider pn-tasks-manager-round"></span>
                </label>
                <label for="pn-tasks-manager-shortcode-config-custom-slots" class="pn-tasks-manager-form-label">
                  <?php esc_html_e('Use Custom Appointment Slots', 'pn-tasks-manager'); ?>
                </label>
              </div>
              <p class="description"><?php esc_html_e('Override the default appointment slot settings for this specific booking instance.', 'pn-tasks-manager'); ?></p>
            </div>

            <!-- Custom Slots Configuration Container -->
            <div class="pn-tasks-manager-shortcode-config-booking-field pn-tasks-manager-shortcode-config-custom-slots-fields" style="display: none;">
              <!-- Custom Duration -->
              <div class="pn-tasks-manager-form-group">
                <label for="pn-tasks-manager-shortcode-config-custom-duration" class="pn-tasks-manager-form-label">
                  <?php esc_html_e('Appointment Duration (minutes)', 'pn-tasks-manager'); ?>
                </label>
                <input type="number"
                       id="pn-tasks-manager-shortcode-config-custom-duration"
                       name="custom_duration"
                       class="pn-tasks-manager-field"
                       min="15"
                       max="480"
                       step="5"
                       value="60"
                       style="width: 120px;">
              </div>

              <!-- Custom Breaks -->
              <div class="pn-tasks-manager-form-group">
              <div class="pn-tasks-manager-form-group-checkbox">
                <label class="pn-tasks-manager-switch">
                  <input type="checkbox"
                         id="pn-tasks-manager-shortcode-config-custom-breaks"
                         name="custom_breaks_enabled"
                         value="1">
                  <span class="pn-tasks-manager-slider pn-tasks-manager-round"></span>
                </label>
                <label for="pn-tasks-manager-shortcode-config-custom-breaks" class="pn-tasks-manager-form-label">
                  <?php esc_html_e('Add Break Between Appointments', 'pn-tasks-manager'); ?>
                </label>
              </div>
              </div>

              <!-- Custom Break Duration -->
              <div class="pn-tasks-manager-form-group pn-tasks-manager-shortcode-config-custom-break-duration-field" style="display: none;">
                <label for="pn-tasks-manager-shortcode-config-custom-break-duration" class="pn-tasks-manager-form-label">
                  <?php esc_html_e('Break Duration (minutes)', 'pn-tasks-manager'); ?>
                </label>
                <input type="number"
                       id="pn-tasks-manager-shortcode-config-custom-break-duration"
                       name="custom_break_duration"
                       class="pn-tasks-manager-field"
                       min="5"
                       max="60"
                       step="5"
                       value="15"
                       style="width: 120px;">
              </div>

              <!-- Custom Weekly Schedule -->
              <div class="pn-tasks-manager-form-group">
                <label class="pn-tasks-manager-form-label">
                  <?php esc_html_e('Available Time Slots', 'pn-tasks-manager'); ?>
                </label>
                <div id="pn-tasks-manager-shortcode-config-custom-schedule" class="pn-tasks-manager-custom-schedule">
                  <?php
                  $days = [
                    'monday' => __('Monday', 'pn-tasks-manager'),
                    'tuesday' => __('Tuesday', 'pn-tasks-manager'),
                    'wednesday' => __('Wednesday', 'pn-tasks-manager'),
                    'thursday' => __('Thursday', 'pn-tasks-manager'),
                    'friday' => __('Friday', 'pn-tasks-manager'),
                    'saturday' => __('Saturday', 'pn-tasks-manager'),
                    'sunday' => __('Sunday', 'pn-tasks-manager'),
                  ];
                  foreach ($days as $day_key => $day_label): ?>
                    <div class="pn-tasks-manager-custom-schedule-day" data-day="<?php echo esc_attr($day_key); ?>">
                      <div class="pn-tasks-manager-custom-schedule-day-header">
                        <label class="pn-tasks-manager-form-group-checkbox">
                          <input type="checkbox" class="pn-tasks-manager-custom-schedule-day-enabled" data-day="<?php echo esc_attr($day_key); ?>">
                          <span><?php echo esc_html($day_label); ?></span>
                        </label>
                      </div>
                      <div class="pn-tasks-manager-custom-schedule-day-slots" style="display: none;">
                        <div class="pn-tasks-manager-custom-schedule-slot-list" data-day="<?php echo esc_attr($day_key); ?>">
                          <!-- Slots added dynamically -->
                        </div>
                        <button type="button" class="pn-tasks-manager-btn pn-tasks-manager-btn-mini pn-tasks-manager-btn-transparent pn-tasks-manager-custom-schedule-add-slot" data-day="<?php echo esc_attr($day_key); ?>">
                          <i class="material-icons-outlined" style="font-size: 16px;">add</i>
                          <?php esc_html_e('Add Time Slot', 'pn-tasks-manager'); ?>
                        </button>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
                <input type="hidden" id="pn-tasks-manager-shortcode-config-custom-timeslots" name="custom_timeslots" value="">
              </div>
            </div>
          </form>
        </div>

        <div class="pn-tasks-manager-shortcode-config-popup-footer">
          <button type="button" class="pn-tasks-manager-btn pn-tasks-manager-btn-transparent pn-tasks-manager-popup-close-wrapper">
            <?php esc_html_e('Cancel', 'pn-tasks-manager'); ?>
          </button>
          <button type="button" class="pn-tasks-manager-btn pn-tasks-manager-shortcode-config-save-btn">
            <i class="material-icons-outlined">save</i>
            <?php esc_html_e('Save Configuration', 'pn-tasks-manager'); ?>
          </button>
        </div>

        <div id="pn-tasks-manager-shortcode-config-message" class="pn-tasks-manager-shortcode-config-message" style="display: none;"></div>
      </div>
    </div>
    <?php
  }

  /**
   * Enqueue assets for shortcode configuration
   */
  public static function enqueue_assets()
  {
    if (!current_user_can('manage_options')) {
      return;
    }

    // Enqueue popups base CSS (provides display:none for .pn-tasks-manager-popup)
    if (!wp_style_is('pn-tasks-manager-popups', 'enqueued')) {
      wp_enqueue_style('pn-tasks-manager-popups', PN_TASKS_MANAGER_URL . 'assets/css/pn-tasks-manager-popups.css', [], PN_TASKS_MANAGER_VERSION);
    }

    // Enqueue main plugin CSS (provides .pn-tasks-manager-btn and base styles)
    if (!wp_style_is('pn-tasks-manager', 'enqueued')) {
      wp_enqueue_style('pn-tasks-manager', PN_TASKS_MANAGER_URL . 'assets/css/pn-tasks-manager.css', [], PN_TASKS_MANAGER_VERSION);
    }

    wp_enqueue_style(
      'pn-tasks-manager-shortcode-config',
      PN_TASKS_MANAGER_URL . 'assets/css/pn-tasks-manager-shortcode-config.css',
      ['pn-tasks-manager-popups', 'pn-tasks-manager'],
      PN_TASKS_MANAGER_VERSION
    );

    wp_enqueue_script(
      'pn-tasks-manager-shortcode-config',
      PN_TASKS_MANAGER_URL . 'assets/js/pn-tasks-manager-shortcode-config.js',
      ['jquery'],
      PN_TASKS_MANAGER_VERSION,
      true
    );

    wp_localize_script('pn-tasks-manager-shortcode-config', 'pnTasksManagerShortcodeConfig', [
      'ajaxUrl' => admin_url('admin-ajax.php'),
      'nonce' => wp_create_nonce('pn-tasks-manager-nonce'),
      'i18n' => [
        'saved' => __('Configuration saved successfully', 'pn-tasks-manager'),
        'error' => __('Error saving configuration', 'pn-tasks-manager'),
        'selectImage' => __('Select Image', 'pn-tasks-manager'),
        'useImage' => __('Use this image', 'pn-tasks-manager'),
      ],
    ]);
  }
}
