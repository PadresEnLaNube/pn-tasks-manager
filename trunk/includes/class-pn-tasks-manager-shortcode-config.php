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
      $config = wp_parse_args($configs[$shortcode_id], [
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
        'owner_user_id' => 0,
        'intake_enabled' => '',
        'custom_slots_enabled' => '',
        'custom_duration' => '',
        'custom_breaks_enabled' => '',
        'custom_break_duration' => '',
        'custom_timeslots' => '',
        'custom_buffer_before' => '',
        'custom_buffer_after' => '',
        'custom_min_notice_hours' => '',
        'custom_max_advance_days' => '',
        'custom_calendar_range_mode' => '',
        'custom_calendar_range_value' => '',
        'payment_enabled' => '',
        'payment_price' => '',
        'payment_product_id' => '',
        'external_calendar_mode' => '',
      ]);
      if (class_exists('PN_TASKS_MANAGER_Phase2')) {
        $config = array_merge($config, PN_TASKS_MANAGER_Phase2::instance_external_summary($shortcode_id));
      }
      return $config;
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
        'owner_user_id' => 0,
        'intake_enabled' => '',
      'custom_slots_enabled' => '',
      'custom_duration' => '',
      'custom_breaks_enabled' => '',
      'custom_break_duration' => '',
      'custom_timeslots' => '',
      'custom_buffer_before' => '',
      'custom_buffer_after' => '',
      'custom_min_notice_hours' => '',
      'custom_max_advance_days' => '',
      'custom_calendar_range_mode' => '',
      'custom_calendar_range_value' => '',
      'payment_enabled' => '',
      'payment_price' => '',
      'payment_product_id' => '',
      'external_calendar_mode' => '',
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
      'owner_user_id' => absint($config['owner_user_id'] ?? 0),
      'intake_enabled' => !empty($config['intake_enabled']) ? '1' : '',
      'custom_slots_enabled' => sanitize_text_field($config['custom_slots_enabled'] ?? ''),
      'custom_duration' => absint($config['custom_duration'] ?? 0),
      'custom_break_duration' => absint($config['custom_break_duration'] ?? 0),
      'custom_breaks_enabled' => sanitize_text_field($config['custom_breaks_enabled'] ?? ''),
      'custom_timeslots' => sanitize_text_field($config['custom_timeslots'] ?? ''),
      // Booking-rule overrides: '' inherits the global setting,
      // '0' is an explicit zero for this instance.
      'custom_buffer_before' => self::sanitize_rule_override($config['custom_buffer_before'] ?? '', 240),
      'custom_buffer_after' => self::sanitize_rule_override($config['custom_buffer_after'] ?? '', 240),
      'custom_min_notice_hours' => self::sanitize_rule_override($config['custom_min_notice_hours'] ?? '', 720),
      'custom_max_advance_days' => self::sanitize_rule_override($config['custom_max_advance_days'] ?? '', 730),
      // Calendar forecast override: '' inherits the global display
      // mode/value; the value cap depends on the resolved mode.
      'custom_calendar_range_mode' => in_array((string) ($config['custom_calendar_range_mode'] ?? ''), ['days', 'months'], true) ? (string) $config['custom_calendar_range_mode'] : '',
      'custom_calendar_range_value' => isset($config['custom_calendar_range_value']) && $config['custom_calendar_range_value'] !== '' && is_numeric($config['custom_calendar_range_value']) ? (string) max(1, min(365, (int) $config['custom_calendar_range_value'])) : '',
      // pn-booking-popup-forms-woo-selector-20261220: product picked in the selector; '' inherits the
      // global product, 0 means no product. The price is always
      // read from WooCommerce here, never trusted from the request.
      'external_calendar_mode' => in_array((string) ($config['external_calendar_mode'] ?? ''), ['personal', 'off'], true) ? (string) $config['external_calendar_mode'] : '',
      'payment_enabled' => in_array((string) ($config['payment_enabled'] ?? ''), ['1', '0'], true) ? (string) $config['payment_enabled'] : '',
      'payment_product_id' => isset($config['payment_product_id']) && $config['payment_product_id'] !== '' ? absint($config['payment_product_id']) : '',
      'payment_price' => '',
    ];
    if ($configs[$shortcode_id]['payment_product_id'] !== '' && $configs[$shortcode_id]['payment_product_id'] > 0 && class_exists('PN_TASKS_MANAGER_WooCommerce')) {
      $price = PN_TASKS_MANAGER_WooCommerce::product_price($configs[$shortcode_id]['payment_product_id']);
      if ($price === null) {
        $configs[$shortcode_id]['payment_product_id'] = '';
      } else {
        $configs[$shortcode_id]['payment_price'] = $price;
      }
    }

    $saved = update_option('pn_tasks_manager_shortcode_configs', $configs);
    // Personal calendar secrets live outside the config array.
    if (class_exists('PN_TASKS_MANAGER_Phase2')
      && array_key_exists('external_calendar_ical_url', $config)) {
      PN_TASKS_MANAGER_Phase2::save_instance_external_calendar($shortcode_id, $config);
    }
    return $saved;
  }

  /**
   * Sanitize a booking-rule override: empty stays empty (inherit
   * the global setting), anything else is capped to a number.
   */
  private static function sanitize_rule_override($value, $max)
  {
    if ($value === '' || $value === null || !is_numeric($value)) {
      return '';
    }
    return (string) max(0, min($max, (int) $value));
  }

  /**
   * Resolve the calendar forecast range for an instance: the global
   * display mode/value, overridden per instance when set. Values are
   * clamped to 1-365 days or 1-12 complete months.
   *
   * @param array|null $config Instance config, or null for global only.
   * @return array{mode:string,value:int}
   */
  public static function resolve_calendar_range($config = null)
  {
    $mode = get_option('pn_tasks_manager_booking_range_mode', 'months');
    $mode = in_array($mode, ['days', 'months'], true) ? $mode : 'months';
    $value = (int) get_option('pn_tasks_manager_booking_range_value', 3);

    if (is_array($config)) {
      if (in_array((string) ($config['custom_calendar_range_mode'] ?? ''), ['days', 'months'], true)) {
        $mode = (string) $config['custom_calendar_range_mode'];
      }
      if (isset($config['custom_calendar_range_value']) && $config['custom_calendar_range_value'] !== '' && is_numeric($config['custom_calendar_range_value'])) {
        $value = (int) $config['custom_calendar_range_value'];
      }
    }

    return [
      'mode' => $mode,
      'value' => max(1, min($mode === 'months' ? 12 : 365, $value)),
    ];
  }

  /**
   * Delete configuration for a shortcode instance
   *
   * @param string $shortcode_id Unique ID for the shortcode instance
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
      if (class_exists('PN_TASKS_MANAGER_Phase2')) {
        PN_TASKS_MANAGER_Phase2::delete_instance_external_calendar($shortcode_id);
      }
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
    <button type="button"
            class="pn-tasks-manager-shortcode-config-edit-btn pn-tasks-manager-tooltip"
            data-shortcode-id="<?php echo esc_attr($shortcode_id); ?>"
            data-shortcode-type="<?php echo esc_attr($shortcode_type); ?>"
            data-config="<?php echo esc_attr(wp_json_encode($config)); ?>"
            title="<?php esc_attr_e('Configure', 'pn-tasks-manager'); ?>" aria-label="<?php esc_attr_e('Edit shortcode configuration', 'pn-tasks-manager'); ?>">
      <i class="material-icons-outlined">settings</i>
    </button>
    <?php
    return ob_get_clean();
  }

  /**
   * Render one popup field through the Forms class, so the popup gets
   * exactly the same field markup and styles as the settings screens.
   * pn-booking-popup-forms-woo-selector-20261220
   */
  private static function render_field($field, $format = 'full')
  {
    $field = array_merge([
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'description_visible' => true,
    ], $field);
    PN_TASKS_MANAGER_Forms::pn_tasks_manager_input_wrapper_builder($field, 'custom', 0, 0, $format);
  }

  private static function booking_field($field, $format = 'full')
  {
    $field['wrapper_class'] = trim((isset($field['wrapper_class']) ? $field['wrapper_class'] . ' ' : '') . 'pn-tasks-manager-shortcode-config-booking-field');
    $field['wrapper_style'] = 'display: none;';
    self::render_field($field, $format);
  }

  /**
   * Render the configuration popup
   */
  public static function render_popup()
  {
    if (!current_user_can('manage_options')) {
      return;
    }
    if (!PN_TASKS_MANAGER_Common::pn_tasks_manager_should_enqueue()) {
      return;
    }

    $prefix = 'pn-tasks-manager-shortcode-config-';

    // Inherited global values, shown directly in the fields that
    // inherit them (empty = inherit, 0 = explicit zero).
    $global_rules = class_exists('PN_TASKS_MANAGER_Features')
      ? PN_TASKS_MANAGER_Features::resolve_booking_rules('')
      : ['buffer_before' => 0, 'buffer_after' => 0, 'min_notice_hours' => 0, 'max_advance_days' => 0];
    $global_range = self::resolve_calendar_range();
    $global_payment_enabled = get_option('pn_tasks_manager_woo_payments_enabled', 'off') === 'on';
    $global_timezone = get_option('pn_tasks_manager_booking_timezone', '');
    if ($global_timezone === '' && function_exists('wp_timezone_string')) {
      $global_timezone = wp_timezone_string();
    }

    // WooCommerce product selector: name and price in the option,
    // the value is the product ID. Nobody types an ID or a price.
    $global_product_id = (int) get_option('pn_tasks_manager_woo_product_id', 0);
    $global_product = ($global_product_id > 0 && function_exists('wc_get_product')) ? wc_get_product($global_product_id) : null;
    if ($global_product) {
      $global_price_html = class_exists('PN_TASKS_MANAGER_WooCommerce') ? PN_TASKS_MANAGER_WooCommerce::price_text($global_product) : trim((string) preg_replace('/\s+/u', ' ', str_replace("\xc2\xa0", ' ', html_entity_decode(wp_strip_all_tags($global_product->get_price_html()), ENT_QUOTES, 'UTF-8'))));
      /* translators: %s: global product name and price */
      $inherit_label = sprintf(__('Inherit global: %s', 'pn-tasks-manager'), $global_product->get_name() . ($global_price_html !== '' ? ' — ' . $global_price_html : ''));
    } else {
      $inherit_label = __('Inherit global (no product set)', 'pn-tasks-manager');
    }
    $product_options = [
      '' => ['label' => $inherit_label, 'data' => ['price' => $global_product ? $global_product->get_price() : '', 'price-html' => $global_product ? $global_price_html : '']],
      '0' => __('No product for this calendar', 'pn-tasks-manager'),
    ];
    if (class_exists('PN_TASKS_MANAGER_WooCommerce')) {
      $product_options += PN_TASKS_MANAGER_WooCommerce::product_options_for_select();
    }

    $owner_options = ['0' => __('No owner (shared calendar)', 'pn-tasks-manager')];
    foreach (get_users(['orderby' => 'display_name', 'order' => 'ASC', 'number' => 500, 'fields' => ['ID', 'display_name']]) as $owner) {
      $owner_options[$owner->ID] = $owner->display_name;
    }

    $timezone_options = [];
    foreach (timezone_identifiers_list() as $timezone) {
      $parts = explode('/', $timezone);
      if (count($parts) > 1) {
        $timezone_options[$parts[0]]['label'] = $parts[0];
        $timezone_options[$parts[0]]['options'][$timezone] = str_replace('_', ' ', $timezone);
      }
    }

    ?>
    <div id="pn-tasks-manager-shortcode-config-popup" class="pn-tasks-manager-popup pn-tasks-manager-popup-size-large pn-tasks-manager-display-none-soft">
      <div class="pn-tasks-manager-popup-overlay"></div>
      <div class="pn-tasks-manager-popup-content pn-tasks-manager-shortcode-config-popup-content" role="dialog" aria-modal="true" aria-labelledby="pn-tasks-manager-shortcode-config-title">
        <div class="pn-tasks-manager-popup-header">
          <h2 id="pn-tasks-manager-shortcode-config-title"><?php esc_html_e('Configuration', 'pn-tasks-manager'); ?></h2>
          <button type="button" class="pn-tasks-manager-popup-close-wrapper" aria-label="<?php esc_attr_e('Close', 'pn-tasks-manager'); ?>" title="<?php esc_attr_e('Close', 'pn-tasks-manager'); ?>">
            <i class="material-icons-outlined" aria-hidden="true">close</i>
          </button>
        </div>

        <div class="pn-tasks-manager-popup-body">
          <form id="pn-tasks-manager-shortcode-config-form">
            <input type="hidden" id="pn-tasks-manager-shortcode-config-id" name="shortcode_id" value="">
            <input type="hidden" id="pn-tasks-manager-shortcode-config-type" name="shortcode_type" value="">

            <?php
            self::render_field([
              'id' => 'title', 'html_id' => $prefix . 'title', 'name' => 'title',
              'input' => 'input', 'type' => 'text', 'current_value' => '',
              'label' => __('Title', 'pn-tasks-manager'),
              'placeholder' => __('Enter custom title', 'pn-tasks-manager'),
            ]);
            self::render_field([
              'id' => 'description', 'html_id' => $prefix . 'description', 'name' => 'description',
              'input' => 'textarea', 'rows' => 4, 'current_value' => '',
              'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent pn-tasks-manager-wysiwyg',
              'label' => __('Description', 'pn-tasks-manager'),
              'placeholder' => __('Enter custom description', 'pn-tasks-manager'),
            ]);
            ?>

            <?php
            // Image field generated through Forms (html type keeps the
            // custom upload controls and the IDs the JS expects).
            ob_start();
            ?>
              <div class="pn-tasks-manager-shortcode-config-image-wrapper">
                <div id="pn-tasks-manager-shortcode-config-image-preview" class="pn-tasks-manager-shortcode-config-image-preview">
                  <img src="" alt="" style="display: none;">
                  <p class="pn-tasks-manager-shortcode-config-no-image"><?php esc_html_e('No image selected', 'pn-tasks-manager'); ?></p>
                </div>
                <input type="hidden" id="pn-tasks-manager-shortcode-config-image-id" name="image_id" value="0">
                <input type="hidden" id="pn-tasks-manager-shortcode-config-image-url" name="image_url" value="">
                <div class="pn-tasks-manager-shortcode-config-image-actions">
                  <button type="button" class="pn-tasks-manager-btn pn-tasks-manager-btn-mini pn-tasks-manager-btn-transparent pn-tasks-manager-shortcode-config-select-image">
                    <?php esc_html_e('Select Image', 'pn-tasks-manager'); ?>
                  </button>
                  <button type="button" class="pn-tasks-manager-btn pn-tasks-manager-btn-mini pn-tasks-manager-btn-transparent pn-tasks-manager-shortcode-config-remove-image" style="display: none;">
                    <?php esc_html_e('Remove Image', 'pn-tasks-manager'); ?>
                  </button>
                </div>
              </div>
            <?php
            self::render_field([
              'id' => 'image', 'input' => 'html', 'current_value' => '',
              'label' => __('Image', 'pn-tasks-manager'),
              'html_content' => ob_get_clean(),
            ]);
            self::booking_field([
              'id' => 'welcome_message', 'html_id' => $prefix . 'welcome-message', 'name' => 'welcome_message',
              'input' => 'textarea', 'rows' => 6, 'current_value' => '',
              'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent pn-tasks-manager-wysiwyg',
              'label' => __('Welcome Message', 'pn-tasks-manager'),
              'placeholder' => __('Enter welcome message for step 1', 'pn-tasks-manager'),
            ]);
            self::booking_field([
              'id' => 'success_message', 'html_id' => $prefix . 'success-message', 'name' => 'success_message',
              'input' => 'textarea', 'rows' => 6, 'current_value' => '',
              'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent pn-tasks-manager-wysiwyg',
              'label' => __('Success Message', 'pn-tasks-manager'),
              'placeholder' => __('Enter success message for final step', 'pn-tasks-manager'),
            ]);
            self::booking_field([
              'id' => 'timezone', 'html_id' => $prefix . 'timezone', 'name' => 'timezone',
              'input' => 'select', 'current_value' => '', 'options' => $timezone_options,
              'placeholder' => $global_timezone !== '' ? $global_timezone : __('Select timezone', 'pn-tasks-manager'),
              'label' => __('Business Timezone', 'pn-tasks-manager'),
              'description' => __('Set the timezone where your business operates. All availability times are based on this timezone.', 'pn-tasks-manager'),
            ]);
            self::booking_field([
              'id' => 'show_timezone_selector', 'html_id' => $prefix . 'show-timezone', 'name' => 'show_timezone_selector',
              'input' => 'input', 'type' => 'checkbox', 'current_value' => '',
              'wrapper_class' => 'pn-tasks-manager-shortcode-config-switch-field',
              'label' => __('Show Timezone Selector', 'pn-tasks-manager'),
              'description' => __('Allow visitors to see and change their timezone for appointment times.', 'pn-tasks-manager'),
            ], 'half');
            self::booking_field([
              'id' => 'require_approval', 'html_id' => $prefix . 'require-approval', 'name' => 'require_approval',
              'input' => 'input', 'type' => 'checkbox', 'current_value' => '',
              'wrapper_class' => 'pn-tasks-manager-shortcode-config-switch-field',
              'label' => __('Require Approval', 'pn-tasks-manager'),
              'description' => __('Appointments will be set to "Pending" status until an admin approves them.', 'pn-tasks-manager'),
            ], 'half');
            self::booking_field([
              'id' => 'notify_admin_email', 'html_id' => $prefix . 'notify-admin-email', 'name' => 'notify_admin_email',
              'input' => 'input', 'type' => 'checkbox', 'current_value' => '',
              'wrapper_class' => 'pn-tasks-manager-shortcode-config-switch-field',
              'label' => __('Send Notification to Custom Email', 'pn-tasks-manager'),
              'description' => __('Send appointment notifications to a custom email address instead of the default admin email.', 'pn-tasks-manager'),
            ], 'half');
            self::booking_field([
              'id' => 'admin_email', 'html_id' => $prefix . 'admin-email', 'name' => 'admin_email',
              'input' => 'input', 'type' => 'email', 'current_value' => '',
              'wrapper_class' => 'pn-tasks-manager-shortcode-config-admin-email-field',
              'label' => __('Notification Email Address', 'pn-tasks-manager'),
              'placeholder' => __('admin@example.com', 'pn-tasks-manager'),
              'description' => __('Email address to receive appointment notifications.', 'pn-tasks-manager'),
            ]);
            self::booking_field([
              'id' => 'owner_user_id', 'html_id' => $prefix . 'owner', 'name' => 'owner_user_id',
              'input' => 'select', 'current_value' => '0', 'options' => $owner_options,
              'label' => __('Calendar Owner (Therapist)', 'pn-tasks-manager'),
              'description' => __('Appointments booked here belong to this user. Several calendars can run on the same site, each with its own owner, schedule and notifications; the owner only sees their own appointments.', 'pn-tasks-manager'),
            ]);
            self::booking_field([
              'id' => 'intake_enabled', 'html_id' => $prefix . 'intake', 'name' => 'intake_enabled',
              'input' => 'input', 'type' => 'checkbox', 'current_value' => '',
              'wrapper_class' => 'pn-tasks-manager-shortcode-config-switch-field',
              'label' => __('Pre-session Intake Form', 'pn-tasks-manager'),
              'description' => __('Ask age range, occupation, reason for coming and what they would like to take away, with explicit consent. Answers are private and only visible to admins and the calendar owner.', 'pn-tasks-manager'),
            ], 'half');

            // Personal calendar sync for this booking calendar:
            // inherit the global sync, sync its own calendar (busy
            // times block only this calendar), or never block here.
            $global_ext_enabled = get_option('pn_tasks_manager_external_calendar_enabled', 'off') === 'on';
            self::booking_field([
              'id' => 'external_calendar_mode', 'html_id' => $prefix . 'external-calendar-mode', 'name' => 'external_calendar_mode',
              'input' => 'select', 'current_value' => '',
              'options' => [
                '' => sprintf(
                  /* translators: %s: global external sync state (Enabled / Disabled) */
                  __('Inherit global setting: %s', 'pn-tasks-manager'),
                  $global_ext_enabled ? __('Enabled', 'pn-tasks-manager') : __('Disabled', 'pn-tasks-manager')
                ),
                'personal' => __('Personal calendar for this booking calendar', 'pn-tasks-manager'),
                'off' => __('Do not block from an external calendar', 'pn-tasks-manager'),
              ],
              'label' => __('Personal calendar sync', 'pn-tasks-manager'),
              'description' => __('Sync a personal calendar (Google, Outlook, iCloud or CalDAV) with this booking calendar: its busy times block only this calendar, so a collision cannot be booked. Read-only; only busy start/end times are stored, never event titles. Sync runs hourly and shortly after saving.', 'pn-tasks-manager'),
            ]);
            self::booking_field([
              'id' => 'external_calendar_ical_url', 'html_id' => $prefix . 'external-calendar-ical-url', 'name' => 'external_calendar_ical_url',
              'input' => 'input', 'type' => 'password', 'current_value' => '',
              'wrapper_class' => 'pn-tasks-manager-shortcode-config-external-fields',
              'label' => __('Private iCal URL for this calendar (Google / Outlook / iCloud)', 'pn-tasks-manager'),
              'placeholder' => 'https://calendar.google.com/calendar/ical/.../basic.ics',
              'description' => __('Google Calendar: Settings > your calendar > Integrate calendar > "Secret address in iCal format". Outlook: Settings > Calendar > Shared calendars > Publish a calendar > ICS link. Stored encrypted and shown masked; leave the masked value untouched to keep it, clear the field to remove it. HTTPS only.', 'pn-tasks-manager'),
            ]);
            self::booking_field([
              'id' => 'external_calendar_caldav_url', 'html_id' => $prefix . 'external-calendar-caldav-url', 'name' => 'external_calendar_caldav_url',
              'input' => 'input', 'type' => 'password', 'current_value' => '',
              'wrapper_class' => 'pn-tasks-manager-shortcode-config-external-fields',
              'label' => __('CalDAV calendar URL for this calendar (optional)', 'pn-tasks-manager'),
              'placeholder' => 'https://nextcloud.example.com/remote.php/dav/calendars/user/personal/',
              'description' => __('Direct URL of one CalDAV calendar collection, with the username and an app password below (Nextcloud, ownCloud, Fastmail, ...). Google, Outlook and iCloud must use the private iCal URL above. Stored encrypted and masked. HTTPS only, port 443.', 'pn-tasks-manager'),
            ]);
            self::booking_field([
              'id' => 'external_calendar_caldav_username', 'html_id' => $prefix . 'external-calendar-caldav-username', 'name' => 'external_calendar_caldav_username',
              'input' => 'input', 'type' => 'text', 'current_value' => '',
              'wrapper_class' => 'pn-tasks-manager-shortcode-config-external-fields',
              'label' => __('CalDAV username', 'pn-tasks-manager'),
            ]);
            self::booking_field([
              'id' => 'external_calendar_caldav_password', 'html_id' => $prefix . 'external-calendar-caldav-password', 'name' => 'external_calendar_caldav_password',
              'input' => 'input', 'type' => 'password', 'current_value' => '',
              'wrapper_class' => 'pn-tasks-manager-shortcode-config-external-fields',
              'label' => __('CalDAV app password', 'pn-tasks-manager'),
              'description' => __('Use an app password, not your main account password. Stored encrypted, shown masked, and never included in settings export/import.', 'pn-tasks-manager'),
            ]);
            self::booking_field([
              'id' => 'external_calendar_status', 'input' => 'html', 'current_value' => '',
              'wrapper_class' => 'pn-tasks-manager-shortcode-config-external-fields',
              'label' => __('Personal calendar sync status', 'pn-tasks-manager'),
              'html_content' => '<p id="pn-tasks-manager-shortcode-config-external-calendar-status"></p>',
            ]);

              // Calendar forecast for this instance: mode + number of
            // days/months shown. Empty value inherits the global one,
            // shown directly in the field.
            self::booking_field([
              'id' => 'custom_calendar_range_mode', 'html_id' => $prefix . 'calendar-range-mode', 'name' => 'custom_calendar_range_mode',
              'input' => 'select', 'current_value' => '',
              'options' => [
                '' => sprintf(
                  /* translators: %s: global calendar display mode and value, e.g. Complete months: 3 */
                  __('Inherit global setting: %s', 'pn-tasks-manager'),
                  ($global_range['mode'] === 'days' ? __('Days', 'pn-tasks-manager') : __('Months', 'pn-tasks-manager')) . ': ' . $global_range['value']
                ),
                'days' => __('Days', 'pn-tasks-manager'),
                'months' => __('Months', 'pn-tasks-manager'),
              ],
              'label' => __('Calendar unit', 'pn-tasks-manager'),
              'description' => __('Choose days or months first; the number below uses that unit.', 'pn-tasks-manager'),
            ]);
            self::booking_field([
              'id' => 'custom_calendar_range_value', 'html_id' => $prefix . 'calendar-range-value', 'name' => 'custom_calendar_range_value',
              'input' => 'input', 'type' => 'number', 'current_value' => '',
              'min' => 1, 'max' => $global_range['mode'] === 'months' ? 12 : 365, 'step' => 1,
              'label' => $global_range['mode'] === 'days' ? __('Number of days to show', 'pn-tasks-manager') : __('Number of months to show', 'pn-tasks-manager'),
              'placeholder' => (string) $global_range['value'],
              'description' => $global_range['mode'] === 'days'
                ? __('Leave empty to use the global value shown in the field. Enter 1-365 days.', 'pn-tasks-manager')
                : __('Leave empty to use the global value shown in the field. Enter 1-12 months.', 'pn-tasks-manager'),
            ]);

            // Booking rule overrides: empty inherits, 0 disables.
            self::booking_field([
              'id' => 'booking_rules_intro', 'input' => 'html', 'current_value' => '',
              'label' => __('Booking Rules for This Instance', 'pn-tasks-manager'),
              'description' => __('The value shown in each field is the inherited global value. Leave a field empty to use it, or enter 0 to disable that rule for this booking instance only.', 'pn-tasks-manager'),
              'html_content' => '',
            ]);
            foreach ([
              ['custom_buffer_before', 'buffer-before', __('Buffer Before Appointment (minutes)', 'pn-tasks-manager'), 240, 5, $global_rules['buffer_before']],
              ['custom_buffer_after', 'buffer-after', __('Buffer After Appointment (minutes)', 'pn-tasks-manager'), 240, 5, $global_rules['buffer_after']],
              ['custom_min_notice_hours', 'min-notice', __('Minimum Booking Notice (hours)', 'pn-tasks-manager'), 720, 1, $global_rules['min_notice_hours']],
              ['custom_max_advance_days', 'max-advance', __('Maximum Booking Advance (days)', 'pn-tasks-manager'), 730, 1, $global_rules['max_advance_days']],
            ] as $rule) {
              self::booking_field([
                'id' => $rule[0], 'html_id' => $prefix . $rule[1], 'name' => $rule[0],
                'input' => 'input', 'type' => 'number', 'current_value' => '',
                'min' => 0, 'max' => $rule[3], 'step' => $rule[4],
                'label' => $rule[2],
                'placeholder' => (string) $rule[5],
              ]);
            }

            self::booking_field([
              'id' => 'custom_slots_enabled', 'html_id' => $prefix . 'custom-slots', 'name' => 'custom_slots_enabled',
              'input' => 'input', 'type' => 'checkbox', 'current_value' => '',
              'wrapper_class' => 'pn-tasks-manager-shortcode-config-switch-field',
              'label' => __('Use Custom Appointment Slots', 'pn-tasks-manager'),
              'description' => __('Override the default appointment slot settings for this specific booking instance.', 'pn-tasks-manager'),
            ], 'half');
            ?>

            <!-- Custom Slots Configuration Container -->
            <div class="pn-tasks-manager-shortcode-config-booking-field pn-tasks-manager-shortcode-config-custom-slots-fields" style="display: none;">
              <?php
              self::render_field([
                'id' => 'custom_duration', 'html_id' => $prefix . 'custom-duration', 'name' => 'custom_duration',
                'input' => 'input', 'type' => 'number', 'current_value' => '',
                'min' => 15, 'max' => 480, 'step' => 5,
                'label' => __('Appointment Duration (minutes)', 'pn-tasks-manager'),
              ]);
              self::render_field([
                'id' => 'custom_breaks_enabled', 'html_id' => $prefix . 'custom-breaks', 'name' => 'custom_breaks_enabled',
                'input' => 'input', 'type' => 'checkbox', 'current_value' => '',
                'wrapper_class' => 'pn-tasks-manager-shortcode-config-switch-field',
                'label' => __('Add Break Between Appointments', 'pn-tasks-manager'),
              ], 'half');
              self::render_field([
                'id' => 'custom_break_duration', 'html_id' => $prefix . 'custom-break-duration', 'name' => 'custom_break_duration',
                'input' => 'input', 'type' => 'number', 'current_value' => '',
                'min' => 5, 'max' => 60, 'step' => 5,
                'wrapper_class' => 'pn-tasks-manager-shortcode-config-custom-break-duration-field',
                'wrapper_style' => 'display: none;',
                'label' => __('Break Duration (minutes)', 'pn-tasks-manager'),
              ]);
              ?>
              <?php
              // Available slots generated through Forms: the wrapper is
              // an html field and each day toggle is a Forms checkbox
              // (switch), keeping the class/data-day the JS expects.
              ob_start();
              ?>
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
                        <?php
                        self::render_field([
                          'id' => 'custom_schedule_day_' . $day_key,
                          'html_id' => $prefix . 'custom-schedule-day-' . $day_key,
                          'name' => 'custom_schedule_day_' . $day_key,
                          'input' => 'input', 'type' => 'checkbox', 'current_value' => '',
                          'class' => 'pn-tasks-manager-custom-schedule-day-enabled',
                          'data' => ['day' => $day_key],
                          'wrapper_class' => 'pn-tasks-manager-custom-schedule-day-toggle',
                          'label' => $day_label,
                        ], 'half');
                        ?>
                      </div>
                      <div class="pn-tasks-manager-custom-schedule-day-slots" style="display: none;">
                        <div class="pn-tasks-manager-custom-schedule-slot-list" data-day="<?php echo esc_attr($day_key); ?>"></div>
                        <button type="button" class="pn-tasks-manager-btn pn-tasks-manager-btn-mini pn-tasks-manager-btn-transparent pn-tasks-manager-custom-schedule-add-slot" data-day="<?php echo esc_attr($day_key); ?>">
                          <?php esc_html_e('Add Time Slot', 'pn-tasks-manager'); ?>
                        </button>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
                <input type="hidden" id="pn-tasks-manager-shortcode-config-custom-timeslots" name="custom_timeslots" value="">
              <?php
              self::render_field([
                'id' => 'custom_schedule', 'input' => 'html', 'current_value' => '',
                'label' => __('Available Time Slots', 'pn-tasks-manager'),
                'html_content' => ob_get_clean(),
              ]);
              ?>
            </div>

            <?php
            // Payment: inherit / always / never, product picked from a
            // selector, price read from WooCommerce and shown read-only.
            self::booking_field([
              'id' => 'payment_enabled', 'html_id' => $prefix . 'payment-enabled', 'name' => 'payment_enabled',
              'input' => 'select', 'current_value' => '',
              'options' => [
                '' => sprintf(
                  /* translators: %s: global payment state (require / do not require payment) */
                  __('Inherit global setting: %s', 'pn-tasks-manager'),
                  $global_payment_enabled ? __('Require payment', 'pn-tasks-manager') : __('Do not require payment', 'pn-tasks-manager')
                ),
                '1' => __('Require payment', 'pn-tasks-manager'),
                '0' => __('Do not require payment', 'pn-tasks-manager'),
              ],
              'label' => __('Payment for This Calendar', 'pn-tasks-manager'),
              'description' => __('Choose whether this calendar inherits the global payment setting, always requires payment, or never requires payment.', 'pn-tasks-manager'),
            ]);
            self::booking_field([
              'id' => 'payment_product_id', 'html_id' => $prefix . 'payment-product-id', 'name' => 'payment_product_id',
              'input' => 'select', 'current_value' => '', 'options' => $product_options,
              'wrapper_class' => 'pn-tasks-manager-shortcode-config-payment-fields',
              'label' => __('WooCommerce Product', 'pn-tasks-manager'),
              'description' => class_exists('PN_TASKS_MANAGER_WooCommerce') && PN_TASKS_MANAGER_WooCommerce::woo_active()
                ? __('Select a product and its price and ID are taken from WooCommerce automatically. You do not need to enter an ID or a price.', 'pn-tasks-manager')
                : __('WooCommerce is not active, so there are no products to select.', 'pn-tasks-manager'),
            ]);
            self::booking_field([
              'id' => 'payment_price', 'html_id' => $prefix . 'payment-price', 'name' => 'payment_price',
              'input' => 'input', 'type' => 'text', 'current_value' => '', 'readonly' => true,
              'wrapper_class' => 'pn-tasks-manager-shortcode-config-payment-fields',
              'label' => __('Price from WooCommerce', 'pn-tasks-manager'),
              'placeholder' => '0.00',
            ]);
            ?>
          </form>
        </div>

        <div class="pn-tasks-manager-popup-footer">
          <div id="pn-tasks-manager-shortcode-config-message" class="pn-tasks-manager-shortcode-config-message" style="display: none;"></div>
          <button type="button" class="pn-tasks-manager-btn pn-tasks-manager-shortcode-config-save-btn">
            <?php esc_html_e('Save', 'pn-tasks-manager'); ?>
          </button>
        </div>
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
    // Frontend: only where a Tasks shortcode/block can be configured.
    // Admin: only on this plugin's own screens.
    if (!PN_TASKS_MANAGER_Common::pn_tasks_manager_should_enqueue()) {
      return;
    }

    // Plugin popup system: fixed header/footer, scrolling body.
    if (!wp_style_is('pn-tasks-manager-popups', 'enqueued')) {
      wp_enqueue_style('pn-tasks-manager-popups', PN_TASKS_MANAGER_URL . 'assets/css/pn-tasks-manager-popups.css', [], (defined('PN_TASKS_MANAGER_DIR') && file_exists(PN_TASKS_MANAGER_DIR . 'assets/css/pn-tasks-manager-popups.css') ? filemtime(PN_TASKS_MANAGER_DIR . 'assets/css/pn-tasks-manager-popups.css') : PN_TASKS_MANAGER_VERSION));
    }
    if (!wp_script_is('pn-tasks-manager-popups', 'enqueued')) {
      wp_enqueue_script('pn-tasks-manager-popups', PN_TASKS_MANAGER_URL . 'assets/js/pn-tasks-manager-popups.js', ['jquery'], (defined('PN_TASKS_MANAGER_DIR') && file_exists(PN_TASKS_MANAGER_DIR . 'assets/js/pn-tasks-manager-popups.js') ? filemtime(PN_TASKS_MANAGER_DIR . 'assets/js/pn-tasks-manager-popups.js') : PN_TASKS_MANAGER_VERSION), true);
      wp_localize_script('pn-tasks-manager-popups', 'pnTasksManagerPopups', ['close' => __('Close', 'pn-tasks-manager')]);
    }

    // Enqueue main plugin CSS (provides .pn-tasks-manager-btn and base styles)
    if (!wp_style_is('pn-tasks-manager', 'enqueued')) {
      wp_enqueue_style('pn-tasks-manager', PN_TASKS_MANAGER_URL . 'assets/css/pn-tasks-manager.css', [], PN_TASKS_MANAGER_VERSION);
    }

    wp_enqueue_style(
      'pn-tasks-manager-shortcode-config',
      PN_TASKS_MANAGER_URL . 'assets/css/pn-tasks-manager-shortcode-config.css',
      ['pn-tasks-manager-popups', 'pn-tasks-manager'],
      (defined('PN_TASKS_MANAGER_DIR') && file_exists(PN_TASKS_MANAGER_DIR . 'assets/css/pn-tasks-manager-shortcode-config.css') ? filemtime(PN_TASKS_MANAGER_DIR . 'assets/css/pn-tasks-manager-shortcode-config.css') : PN_TASKS_MANAGER_VERSION)
    );

    wp_enqueue_script(
      'pn-tasks-manager-shortcode-config',
      PN_TASKS_MANAGER_URL . 'assets/js/pn-tasks-manager-shortcode-config.js',
      ['jquery', 'pn-tasks-manager-popups'],
      (defined('PN_TASKS_MANAGER_DIR') && file_exists(PN_TASKS_MANAGER_DIR . 'assets/js/pn-tasks-manager-shortcode-config.js') ? filemtime(PN_TASKS_MANAGER_DIR . 'assets/js/pn-tasks-manager-shortcode-config.js') : PN_TASKS_MANAGER_VERSION),
      true
    );

    // Build global defaults for booking fields so the popup can show them as placeholders
    $global_defaults = [
      'timezone' => get_option('pn_tasks_manager_booking_timezone', '') !== '' ? get_option('pn_tasks_manager_booking_timezone', '') : (function_exists('wp_timezone_string') ? wp_timezone_string() : ''),
      'show_timezone_selector' => '1',
      'require_approval' => '',
      'notify_admin_email' => '',
      'admin_email' => get_option('pn_tasks_manager_appointment_admin_email', get_option('admin_email')),
      'custom_duration' => get_option('pn_tasks_manager_booking_duration', 60),
      'custom_breaks_enabled' => get_option('pn_tasks_manager_booking_breaks_enabled', ''),
      'custom_break_duration' => get_option('pn_tasks_manager_booking_break_duration', 15),
      'custom_timeslots' => get_option('pn_tasks_manager_booking_timeslots', ''),
      'custom_buffer_before' => (int) get_option('pn_tasks_manager_booking_buffer_before', 0),
      'custom_buffer_after' => (int) get_option('pn_tasks_manager_booking_buffer_after', 0),
      'custom_min_notice_hours' => (int) get_option('pn_tasks_manager_booking_min_notice_hours', 0),
      'custom_max_advance_days' => (int) get_option('pn_tasks_manager_booking_max_advance_days', 0),
      'custom_calendar_range_mode' => self::resolve_calendar_range()['mode'],
      'custom_calendar_range_value' => self::resolve_calendar_range()['value'],
      'payment_enabled' => get_option('pn_tasks_manager_woo_payments_enabled', 'off') === 'on' ? '1' : '',
      'payment_product_id' => absint(get_option('pn_tasks_manager_woo_product_id', 0)),
    ];

    wp_localize_script('pn-tasks-manager-shortcode-config', 'pnTasksManagerShortcodeConfig', [
      'ajaxUrl' => admin_url('admin-ajax.php'),
      'nonce' => wp_create_nonce('pn-tasks-manager-nonce'),
      'globalDefaults' => $global_defaults,
      'i18n' => [
        'saved' => __('Configuration saved successfully', 'pn-tasks-manager'),
        'error' => __('Error saving configuration', 'pn-tasks-manager'),
        'selectImage' => __('Select Image', 'pn-tasks-manager'),
        'useImage' => __('Use this image', 'pn-tasks-manager'),
        /* translators: %s: global default value */
        'globalDefault' => __('Global: %s', 'pn-tasks-manager'),
        'globalEnabled' => __('Global: enabled', 'pn-tasks-manager'),
        'globalDisabled' => __('Global: disabled', 'pn-tasks-manager'),
        'numberOfDaysToShow' => __('Number of days to show', 'pn-tasks-manager'),
        'numberOfMonthsToShow' => __('Number of months to show', 'pn-tasks-manager'),
        'rangeDaysHelp' => __('Leave empty to use the global value shown in the field. Enter 1-365 days.', 'pn-tasks-manager'),
        'rangeMonthsHelp' => __('Leave empty to use the global value shown in the field. Enter 1-12 months.', 'pn-tasks-manager'),
        /* translators: %s: product ID */
        'productUnavailable' => __('Product #%s (unavailable)', 'pn-tasks-manager'),
        'extNotSynced' => __('Not synced yet. Save and the first sync runs within about a minute.', 'pn-tasks-manager'),
        /* translators: 1: date/time, 2: number of busy periods */
        'extLastSynced' => __('Last synced %1$s, %2$d busy periods cached for this calendar.', 'pn-tasks-manager'),
        /* translators: %s: error code */
        'extLastError' => __('Last error: %s. Check the URL/credentials; the previous busy times keep blocking until a sync succeeds.', 'pn-tasks-manager'),
      ],
    ]);
  }
}
