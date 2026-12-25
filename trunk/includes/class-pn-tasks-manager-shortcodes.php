<?php
/**
 * Platform shortcodes.
 *
 * This class defines all shortcodes of the platform.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    PN_TASKS_MANAGER
 * @subpackage pn-tasks-manager/includes
 * @author     Padres en la Nube
 */
class PN_TASKS_MANAGER_Shortcodes {
	/**
	 * Manage the shortcodes in the platform.
	 *
	 * @since    1.0.0
	 */
	public function pn_tasks_manager_test($atts) {
    $a = shortcode_atts([
      'user_id' => 0,
      'post_id' => 0,
    ], $atts);
    $user_id = $a['user_id'];
    $post_id = $a['post_id'];

    ob_start();
    ?>
      <div class="pn-tasks-manager-shortcode-example">
      	Shortcode example
      	<p>User id: <?php echo intval($user_id); ?></p>
      	<p>Post id: <?php echo intval($post_id); ?></p>
      </div>
    <?php
    $pn_tasks_manager_return_string = ob_get_contents(); 
    ob_end_clean(); 
    return $pn_tasks_manager_return_string;
	}

  public function pn_tasks_manager_call_to_action($atts) {
    // echo do_shortcode('[pn-tasks-manager-call-to-action pn_tasks_manager_call_to_action_icon="error_outline" pn_tasks_manager_call_to_action_title="' . esc_html(__('Default title', 'pn-tasks-manager')) . '" pn_tasks_manager_call_to_action_content="' . esc_html(__('Default content', 'pn-tasks-manager')) . '" pn_tasks_manager_call_to_action_button_link="#" pn_tasks_manager_call_to_action_button_text="' . esc_html(__('Button text', 'pn-tasks-manager')) . '" pn_tasks_manager_call_to_action_button_class="pn-tasks-manager-class"]');
    $a = shortcode_atts(array(
      'pn_tasks_manager_call_to_action_class' => '',
      'pn_tasks_manager_call_to_action_icon' => '',
      'pn_tasks_manager_call_to_action_title' => '',
      'pn_tasks_manager_call_to_action_content' => '',
      'pn_tasks_manager_call_to_action_button_link' => '#',
      'pn_tasks_manager_call_to_action_button_text' => '',
      'pn_tasks_manager_call_to_action_button_class' => '',
      'pn_tasks_manager_call_to_action_button_data_key' => '',
      'pn_tasks_manager_call_to_action_button_data_value' => '',
      'pn_tasks_manager_call_to_action_button_blank' => 0,
    ), $atts);
    $pn_tasks_manager_call_to_action_class = $a['pn_tasks_manager_call_to_action_class'];
    $pn_tasks_manager_call_to_action_icon = $a['pn_tasks_manager_call_to_action_icon'];
    $pn_tasks_manager_call_to_action_title = $a['pn_tasks_manager_call_to_action_title'];
    $pn_tasks_manager_call_to_action_content = $a['pn_tasks_manager_call_to_action_content'];
    $pn_tasks_manager_call_to_action_button_link = $a['pn_tasks_manager_call_to_action_button_link'];
    $pn_tasks_manager_call_to_action_button_text = $a['pn_tasks_manager_call_to_action_button_text'];
    $pn_tasks_manager_call_to_action_button_class = $a['pn_tasks_manager_call_to_action_button_class'];
    $pn_tasks_manager_call_to_action_button_data_key = $a['pn_tasks_manager_call_to_action_button_data_key'];
    $pn_tasks_manager_call_to_action_button_data_value = $a['pn_tasks_manager_call_to_action_button_data_value'];
    $pn_tasks_manager_call_to_action_button_blank = $a['pn_tasks_manager_call_to_action_button_blank'];

    ob_start();
    ?>
      <div class="pn-tasks-manager-call-to-action pn-tasks-manager-text-align-center pn-tasks-manager-pt-30 pn-tasks-manager-pb-50 <?php echo esc_attr($pn_tasks_manager_call_to_action_class); ?>">
        <div class="pn-tasks-manager-call-to-action-icon">
          <i class="material-icons-outlined pn-tasks-manager-font-size-75 pn-tasks-manager-color-main-0"><?php echo esc_html($pn_tasks_manager_call_to_action_icon); ?></i>
        </div>

        <h4 class="pn-tasks-manager-call-to-action-title pn-tasks-manager-text-align-center pn-tasks-manager-mt-10 pn-tasks-manager-mb-20"><?php echo esc_html($pn_tasks_manager_call_to_action_title); ?></h4>
        
        <?php if (!empty($pn_tasks_manager_call_to_action_content)): ?>
          <p class="pn-tasks-manager-text-align-center"><?php echo wp_kses_post($pn_tasks_manager_call_to_action_content); ?></p>
        <?php endif ?>

        <?php if (!empty($pn_tasks_manager_call_to_action_button_text)): ?>
          <div class="pn-tasks-manager-text-align-center pn-tasks-manager-mt-20">
            <a class="pn-tasks-manager-btn pn-tasks-manager-btn-transparent pn-tasks-manager-margin-auto <?php echo esc_attr($pn_tasks_manager_call_to_action_button_class); ?>" <?php echo ($pn_tasks_manager_call_to_action_button_blank) ? 'target="_blank"' : ''; ?> href="<?php echo esc_url($pn_tasks_manager_call_to_action_button_link); ?>" <?php echo (!empty($pn_tasks_manager_call_to_action_button_data_key) && !empty($pn_tasks_manager_call_to_action_button_data_value)) ? esc_attr($pn_tasks_manager_call_to_action_button_data_key) . '="' . esc_attr($pn_tasks_manager_call_to_action_button_data_value) . '"' : ''; ?>><?php echo esc_html($pn_tasks_manager_call_to_action_button_text); ?></a>
          </div>
        <?php endif ?>
      </div>
    <?php 
    $pn_tasks_manager_return_string = ob_get_contents(); 
    ob_end_clean(); 
      return $pn_tasks_manager_return_string;
  }

  /**
   * Calendar shortcode
   */
  public function pn_tasks_manager_calendar($atts) {
    $plugin_calendar = new PN_TASKS_MANAGER_Calendar();
    return $plugin_calendar->pn_tasks_manager_calendar_render($atts);
  }

  /**
   * Joinable tasks list shortcode
   *
   * Usage: [pn-tasks-manager-joinable-tasks]
   */
  public function pn_tasks_manager_joinable_tasks($atts) {
    $atts = shortcode_atts([
      'public_only' => '1',
    ], $atts);

    // Generate unique shortcode ID
    global $post;
    $shortcode_id = 'joinable_tasks_' . ($post ? $post->ID : 'global') . '_' . md5(serialize($atts));

    // Get shortcode configuration
    $config = PN_TASKS_MANAGER_Shortcode_Config::get_config($shortcode_id);

    $query_args = [
      'fields' => 'ids',
      'numberposts' => -1,
      'post_type' => 'pn_tasks_task',
      'post_status' => 'publish',
      'orderby' => 'menu_order',
      'order' => 'ASC',
      'meta_query' => [
        [
          'key' => 'pn_tasks_manager_repeated_from',
          'compare' => 'NOT EXISTS'
        ]
      ]
    ];

    // For logged-in users show all joinable tasks (not limited to public); guests only see public
    if ($atts['public_only'] === '1' && !is_user_logged_in()) {
      $query_args['meta_query'][] = [
        'key' => 'pn_tasks_manager_task_public',
        'value' => 'on',
        'compare' => '='
      ];
    }

    if (class_exists('Polylang')) {
      $query_args['lang'] = pll_current_language('slug');
    }

    $tasks = get_posts($query_args);

    ob_start();
    ?>
      <div class="pn-tasks-manager-shortcode-wrapper" style="position: relative;">
        <?php echo wp_kses_post(PN_TASKS_MANAGER_Shortcode_Config::render_edit_button($shortcode_id, 'joinable-tasks')); ?>

        <?php if (!empty($config['image_url'])): ?>
          <div class="pn-tasks-manager-shortcode-image pn-tasks-manager-mb-20">
            <img src="<?php echo esc_url($config['image_url']); ?>" alt="<?php echo esc_attr($config['title']); ?>" style="max-width: 100%; height: auto; border-radius: 8px;">
          </div>
        <?php endif; ?>

        <?php if (!empty($config['title'])): ?>
          <h2 class="pn-tasks-manager-shortcode-title pn-tasks-manager-mb-15"><?php echo esc_html($config['title']); ?></h2>
        <?php endif; ?>

        <?php if (!empty($config['description'])): ?>
          <div class="pn-tasks-manager-shortcode-description pn-tasks-manager-mb-20">
            <?php echo wp_kses_post($config['description']); ?>
          </div>
        <?php endif; ?>

        <div class="pn-tasks-manager-joinable-tasks pn-tasks-manager-max-width-700 pn-tasks-manager-margin-auto">
        <ul class="pn-tasks-manager-list-style-none pn-tasks-manager-p-0">
          <?php if (!empty($tasks)): ?>
            <?php foreach ($tasks as $task_id): ?>
              <?php 
                $title = get_the_title($task_id);
                $owners = (new PN_TASKS_MANAGER_Post_Type_Task())->pn_tasks_manager_task_owners($task_id);
                $is_owner = is_user_logged_in() ? in_array(get_current_user_id(), $owners) : false;
              ?>
              <li class="pn-tasks-manager-bordered pn-tasks-manager-border-radius-5 pn-tasks-manager-p-20 pn-tasks-manager-mb-20" data-pn_tasks_manager_task-id="<?php echo esc_attr($task_id); ?>">
                <div class="pn-tasks-manager-display-table pn-tasks-manager-width-100-percent">
                  <div class="pn-tasks-manager-display-inline-table pn-tasks-manager-width-70-percent">
                    <strong><?php echo esc_html($title); ?></strong>
                  </div>
                  <div class="pn-tasks-manager-display-inline-table pn-tasks-manager-width-30-percent pn-tasks-manager-text-align-right">
                    <?php if (!is_user_logged_in()): ?>
                      <span><?php esc_html_e('Log in to join', 'pn-tasks-manager'); ?></span>
                    <?php elseif ($is_owner): ?>
                      <span class="pn-tasks-manager-color-green pn-tasks-manager-font-size-small"><?php esc_html_e('You are an owner', 'pn-tasks-manager'); ?></span>
                    <?php else: ?>
                      <a href="#" class="pn-tasks-manager-btn pn-tasks-manager-btn-mini pn-tasks-manager-join-task-btn" data-task-id="<?php echo esc_attr($task_id); ?>"><?php esc_html_e('Join task', 'pn-tasks-manager'); ?></a>
                    <?php endif; ?>
                  </div>
                </div>
              </li>
            <?php endforeach; ?>
          <?php else: ?>
            <li><?php echo wp_kses_post(do_shortcode('[pn-tasks-manager-call-to-action pn_tasks_manager_call_to_action_icon="error_outline" pn_tasks_manager_call_to_action_title="' . esc_html(__('No tasks found', 'pn-tasks-manager')) . '" pn_tasks_manager_call_to_action_content="' . esc_html(__('No joinable tasks found. Add some tasks to the platform to make them joinable.', 'pn-tasks-manager')) . '"]')); ?></li>
          <?php endif; ?>
        </ul>
      </div>
      </div><!-- .pn-tasks-manager-shortcode-wrapper -->

    <?php
    $pn_tasks_manager_return_string = ob_get_contents();
    ob_end_clean();
    return $pn_tasks_manager_return_string;
  }

  /**
   * Booking interface shortcode
   *
   * Usage: [pn-tasks-manager-booking]
   */
  public function pn_tasks_manager_booking($atts) {
    $atts = shortcode_atts(['mode' => 'default', 'calendar' => ''], $atts);

    // Generate unique shortcode ID
    global $post;
    $calendar_slug = sanitize_key($atts['calendar'] ?? '');
    $shortcode_id = $calendar_slug !== '' ? 'booking_calendar_' . $calendar_slug : 'booking_' . ($post ? $post->ID : 'global') . '_' . md5(serialize($atts));

    // Get shortcode configuration
    $pn_tasks_manager_shortcode_config = PN_TASKS_MANAGER_Shortcode_Config::get_config($shortcode_id);

    // Auto-configure booking page if not set
    if (!get_option('pn_tasks_manager_booking_page') && is_singular()) {
      update_option('pn_tasks_manager_booking_page', get_the_ID());
    }

    // Check if booking is enabled
    if (get_option('pn_tasks_manager_booking_enabled') !== 'on') {
      return '<p>' . esc_html__('Appointment booking is currently disabled.', 'pn-tasks-manager') . '</p>';
    }

    // Enqueue styles and scripts
    wp_enqueue_style(
      'pn-tasks-manager-booking',
      PN_TASKS_MANAGER_URL . 'assets/css/pn-tasks-manager-booking.css',
      [],
      (defined('PN_TASKS_MANAGER_DIR') && file_exists(PN_TASKS_MANAGER_DIR . 'assets/css/pn-tasks-manager-booking.css') ? filemtime(PN_TASKS_MANAGER_DIR . 'assets/css/pn-tasks-manager-booking.css') : PN_TASKS_MANAGER_VERSION)
    );

    wp_enqueue_script(
      'pn-tasks-manager-booking',
      PN_TASKS_MANAGER_URL . 'assets/js/pn-tasks-manager-booking.js',
      ['jquery'],
      PN_TASKS_MANAGER_VERSION,
      true
    );

    // Plugin popup system (fixed header/footer) for the fields manager.
    if (!wp_style_is('pn-tasks-manager-popups', 'enqueued')) {
      wp_enqueue_style('pn-tasks-manager-popups', PN_TASKS_MANAGER_URL . 'assets/css/pn-tasks-manager-popups.css', [], (defined('PN_TASKS_MANAGER_DIR') && file_exists(PN_TASKS_MANAGER_DIR . 'assets/css/pn-tasks-manager-popups.css') ? filemtime(PN_TASKS_MANAGER_DIR . 'assets/css/pn-tasks-manager-popups.css') : PN_TASKS_MANAGER_VERSION));
    }
    if (!wp_script_is('pn-tasks-manager-popups', 'enqueued')) {
      wp_enqueue_script('pn-tasks-manager-popups', PN_TASKS_MANAGER_URL . 'assets/js/pn-tasks-manager-popups.js', ['jquery'], (defined('PN_TASKS_MANAGER_DIR') && file_exists(PN_TASKS_MANAGER_DIR . 'assets/js/pn-tasks-manager-popups.js') ? filemtime(PN_TASKS_MANAGER_DIR . 'assets/js/pn-tasks-manager-popups.js') : PN_TASKS_MANAGER_VERSION), true);
      wp_localize_script('pn-tasks-manager-popups', 'pnTasksManagerPopups', ['close' => __('Close', 'pn-tasks-manager')]);
    }

    // Enqueue custom fields script for all users (renders custom fields in the form)
    wp_enqueue_script(
      'pn-tasks-manager-custom-fields',
      PN_TASKS_MANAGER_URL . 'assets/js/admin/pn-tasks-manager-custom-fields.js',
      ['jquery', 'pn-tasks-manager-booking', 'pn-tasks-manager-popups'],
      (defined('PN_TASKS_MANAGER_DIR') && file_exists(PN_TASKS_MANAGER_DIR . 'assets/js/admin/pn-tasks-manager-custom-fields.js') ? filemtime(PN_TASKS_MANAGER_DIR . 'assets/js/admin/pn-tasks-manager-custom-fields.js') : PN_TASKS_MANAGER_VERSION),
      true
    );

    // Localize custom fields script
    wp_localize_script('pn-tasks-manager-custom-fields', 'pnTasksManagerCustomFields', [
      'ajaxUrl' => admin_url('admin-ajax.php'),
      'nonce' => wp_create_nonce('pn-tasks-manager-nonce'),
      'isAdmin' => current_user_can('manage_options'),
      'i18n' => [
        'manageCustomFields' => __('Manage Custom Fields', 'pn-tasks-manager'),
        'addCustomField' => __('Add Custom Field', 'pn-tasks-manager'),
        'noCustomFields' => __('No custom fields configured. Click "Add Custom Field" to get started.', 'pn-tasks-manager'),
        'addField' => __('Add Field', 'pn-tasks-manager'),
        'editField' => __('Edit Field', 'pn-tasks-manager'),
        'fieldLabel' => __('Field Label', 'pn-tasks-manager'),
        'fieldLabelPlaceholder' => __('Enter field label', 'pn-tasks-manager'),
        'fieldLabelDesc' => __('The label displayed to users above the field.', 'pn-tasks-manager'),
        'fieldId' => __('Field ID', 'pn-tasks-manager'),
        'fieldIdPlaceholder' => __('field_id', 'pn-tasks-manager'),
        'fieldIdDesc' => __('Unique identifier for this field (lowercase, numbers, and underscores only).', 'pn-tasks-manager'),
        'fieldType' => __('Field Type', 'pn-tasks-manager'),
        'fieldTypeDesc' => __('The type of input field to display.', 'pn-tasks-manager'),
        'fieldPlaceholder' => __('Placeholder Text', 'pn-tasks-manager'),
        'fieldPlaceholderPlaceholder' => __('Enter placeholder text', 'pn-tasks-manager'),
        'fieldPlaceholderDesc' => __('Optional placeholder text shown inside the field.', 'pn-tasks-manager'),
        'fieldOptions' => __('Options (for select fields)', 'pn-tasks-manager'),
        'fieldOptionsPlaceholder' => __("Option 1\nOption 2\nOption 3", 'pn-tasks-manager'),
        'fieldOptionsDesc' => __('Enter one option per line for select dropdowns.', 'pn-tasks-manager'),
        'addOption' => __('Add Option', 'pn-tasks-manager'),
        'enterOptionLabel' => __('Enter option label:', 'pn-tasks-manager'),
        'fieldRequired' => __('Required Field', 'pn-tasks-manager'),
        'fieldRequiredDesc' => __('Users must fill this field to submit the form.', 'pn-tasks-manager'),
        'typeText' => __('Text', 'pn-tasks-manager'),
        'typeEmail' => __('Email', 'pn-tasks-manager'),
        'typeTel' => __('Phone', 'pn-tasks-manager'),
        'typeNumber' => __('Number', 'pn-tasks-manager'),
        'typeDate' => __('Date', 'pn-tasks-manager'),
        'typeTextarea' => __('Textarea', 'pn-tasks-manager'),
        'typeSelect' => __('Select Dropdown', 'pn-tasks-manager'),
        'typeCheckbox' => __('Checkbox', 'pn-tasks-manager'),
        'edit' => __('Edit', 'pn-tasks-manager'),
        'delete' => __('Delete', 'pn-tasks-manager'),
        'moveUp' => __('Move Up', 'pn-tasks-manager'),
        'moveDown' => __('Move Down', 'pn-tasks-manager'),
        'cancel' => __('Cancel', 'pn-tasks-manager'),
        'add' => __('Add', 'pn-tasks-manager'),
        'update' => __('Update', 'pn-tasks-manager'),
        'close' => __('Close', 'pn-tasks-manager'),
        'saveChanges' => __('Save Changes', 'pn-tasks-manager'),
        'save' => __('Save', 'pn-tasks-manager'),
        'saving' => __('Saving...', 'pn-tasks-manager'),
        'changesSaved' => __('Changes saved successfully!', 'pn-tasks-manager'),
        'errorSaving' => __('Error saving changes. Please try again.', 'pn-tasks-manager'),
        'errorLabelRequired' => __('Field label is required.', 'pn-tasks-manager'),
        'errorIdRequired' => __('Field ID is required.', 'pn-tasks-manager'),
        'errorIdDuplicate' => __('This field ID already exists. Please use a unique ID.', 'pn-tasks-manager'),
        'errorIdInvalid' => __('Field ID can only contain lowercase letters, numbers, and underscores.', 'pn-tasks-manager'),
        'confirmDelete' => __('Are you sure you want to delete this field?', 'pn-tasks-manager'),
      ],
    ]);

    // Enqueue custom fields admin CSS only for admins
    if (current_user_can('manage_options')) {
      wp_enqueue_style(
        'pn-tasks-manager-custom-fields',
        PN_TASKS_MANAGER_URL . 'assets/css/admin/pn-tasks-manager-custom-fields.css',
        ['pn-tasks-manager-popups'],
        (defined('PN_TASKS_MANAGER_DIR') && file_exists(PN_TASKS_MANAGER_DIR . 'assets/css/admin/pn-tasks-manager-custom-fields.css') ? filemtime(PN_TASKS_MANAGER_DIR . 'assets/css/admin/pn-tasks-manager-custom-fields.css') : PN_TASKS_MANAGER_VERSION)
      );
    }

    // Get holidays data
    $holidays_json = get_option('pn_tasks_manager_booking_holidays', '{}');
    $holidays = json_decode($holidays_json, true);
    if (!is_array($holidays)) {
      $holidays = [];
    }

    // Localize script with translations and AJAX URL
    wp_localize_script('pn-tasks-manager-booking', 'pnTasksManagerBooking', [
      'ajaxUrl' => admin_url('admin-ajax.php'),
      'nonce' => wp_create_nonce('pn-tasks-manager-nonce'),
      'locale' => get_locale(),
      'rangeMode' => PN_TASKS_MANAGER_Shortcode_Config::resolve_calendar_range($pn_tasks_manager_shortcode_config)['mode'],
      'rangeValue' => PN_TASKS_MANAGER_Shortcode_Config::resolve_calendar_range($pn_tasks_manager_shortcode_config)['value'],
      'holidays' => $holidays,
      'waitlistEnabled' => class_exists('PN_TASKS_MANAGER_Phase2') && PN_TASKS_MANAGER_Phase2::waitlist_enabled(),
      'payment' => class_exists('PN_TASKS_MANAGER_WooCommerce') ? PN_TASKS_MANAGER_WooCommerce::payment_options($shortcode_id) : null,
      'i18n' => [
        'loading' => __('Loading...', 'pn-tasks-manager'),
        'selectDate' => __('Please select a date.', 'pn-tasks-manager'),
        'selectTime' => __('Please select a time slot.', 'pn-tasks-manager'),
        'noSlotsAvailable' => __('No time slots available for this date.', 'pn-tasks-manager'),
        'waitlistTitle' => __('Join the waitlist', 'pn-tasks-manager'),
        'waitlistIntro' => __('This slot is full. Leave your email and we will let you know if it opens up; the slot will be held for you for a limited time.', 'pn-tasks-manager'),
        'waitlistSelectSlot' => __('Select a full slot above to join its waitlist.', 'pn-tasks-manager'),
        'waitlistName' => __('Name (optional)', 'pn-tasks-manager'),
        'waitlistEmail' => __('Email', 'pn-tasks-manager'),
        'waitlistConsent' => __('Email me if this slot opens up. My email is only used for this waitlist and deleted 30 days after the slot.', 'pn-tasks-manager'),
        'waitlistJoin' => __('Join waitlist', 'pn-tasks-manager'),
        'waitlistJoined' => __('You are on the waitlist. We will email you if this slot opens up.', 'pn-tasks-manager'),
        'waitlistError' => __('Could not join the waitlist. Please check your email and consent, and try again.', 'pn-tasks-manager'),
        'waitlistOfferNotice' => __('A waitlist slot opened up for you and is being held for a limited time. Complete your details to book it:', 'pn-tasks-manager'),
        'errorLoadingSlots' => __('Error loading time slots. Please try again.', 'pn-tasks-manager'),
        'errorCreating' => __('Error creating appointment. Please try again.', 'pn-tasks-manager'),
        'processing' => __('Processing...', 'pn-tasks-manager'),
        'confirm' => __('Confirm Appointment', 'pn-tasks-manager'),
        'payAndBook' => __('Pay and book', 'pn-tasks-manager'),
        'payment' => __('Payment', 'pn-tasks-manager'),
        'paySession' => __('Pay for this session', 'pn-tasks-manager'),
        'useCredit' => __('Use 1 session credit', 'pn-tasks-manager'),
        'creditsLeft' => __('credits left', 'pn-tasks-manager'),
        'buyPack' => __('Buy a session pack', 'pn-tasks-manager'),
        'sessions' => __('sessions', 'pn-tasks-manager'),
        'slotHeld' => __('Your slot is held while you pay. You will be taken to the cart to complete the payment; the appointment is confirmed once the order is paid.', 'pn-tasks-manager'),
        'price' => __('Price', 'pn-tasks-manager'),
        'existingAppointmentsTitle' => __('You have existing appointments', 'pn-tasks-manager'),
        'existingAppointmentsMessage' => __('We found that you already have appointments scheduled with us:', 'pn-tasks-manager'),
        'existingAppointmentsNote' => __('You already have an active appointment. Please contact us if you need to modify or cancel it.', 'pn-tasks-manager'),
        'date' => __('Date', 'pn-tasks-manager'),
        'time' => __('Time', 'pn-tasks-manager'),
        'notes' => __('Notes', 'pn-tasks-manager'),
        'editAppointment' => __('Modify Appointment', 'pn-tasks-manager'),
        'editYourAppointment' => __('Modify Your Appointment', 'pn-tasks-manager'),
        'editAppointmentSubtitle' => __('Update your appointment details below.', 'pn-tasks-manager'),
        'updateBooking' => __('Update Appointment', 'pn-tasks-manager'),
        'editModeEnabled' => __('You can now modify your appointment details.', 'pn-tasks-manager'),
        'errorLoadingAppointment' => __('Error loading appointment details. Please try again.', 'pn-tasks-manager'),
        'errorUpdating' => __('Error updating appointment. Please try again.', 'pn-tasks-manager'),
        'appointmentUpdated' => __('Appointment Updated!', 'pn-tasks-manager'),
        'appointmentUpdatedMessage' => __('Your appointment has been successfully updated. You will receive a confirmation email shortly.', 'pn-tasks-manager'),
        'manageAppointment' => __('Manage Your Appointment', 'pn-tasks-manager'),
        'modifyAppointment' => __('Modify Appointment', 'pn-tasks-manager'),
        'cancelAppointment' => __('Cancel Appointment', 'pn-tasks-manager'),
        'bookNewAppointment' => __('Book New Appointment', 'pn-tasks-manager'),
        'cancelWarning' => __('Are you sure you want to cancel this appointment?', 'pn-tasks-manager'),
        'cancelReason' => __('Reason for cancellation (optional)', 'pn-tasks-manager'),
        'confirmCancel' => __('Confirm Cancellation', 'pn-tasks-manager'),
        'back' => __('Back', 'pn-tasks-manager'),
        'appointmentCancelled' => __('Appointment Cancelled', 'pn-tasks-manager'),
        'appointmentCancelledMessage' => __('Your appointment has been successfully cancelled.', 'pn-tasks-manager'),
        'errorCancellingAppointment' => __('Error cancelling appointment. Please try again.', 'pn-tasks-manager'),
        'error' => __('Error', 'pn-tasks-manager'),
        'name' => __('Name', 'pn-tasks-manager'),
        'email' => __('Email', 'pn-tasks-manager'),
        'phone' => __('Phone', 'pn-tasks-manager'),
        'months' => [
          __('January', 'pn-tasks-manager'),
          __('February', 'pn-tasks-manager'),
          __('March', 'pn-tasks-manager'),
          __('April', 'pn-tasks-manager'),
          __('May', 'pn-tasks-manager'),
          __('June', 'pn-tasks-manager'),
          __('July', 'pn-tasks-manager'),
          __('August', 'pn-tasks-manager'),
          __('September', 'pn-tasks-manager'),
          __('October', 'pn-tasks-manager'),
          __('November', 'pn-tasks-manager'),
          __('December', 'pn-tasks-manager'),
        ],
        'weekdays' => [
          __('SUN', 'pn-tasks-manager'),
          __('MON', 'pn-tasks-manager'),
          __('TUE', 'pn-tasks-manager'),
          __('WED', 'pn-tasks-manager'),
          __('THU', 'pn-tasks-manager'),
          __('FRI', 'pn-tasks-manager'),
          __('SAT', 'pn-tasks-manager'),
        ],
        'approve' => __('Approve appointment', 'pn-tasks-manager'),
        'reject' => __('Reject appointment', 'pn-tasks-manager'),
        'cancel' => __('Cancel Appointment', 'pn-tasks-manager'),
        'setPending' => __('Set appointment as pending', 'pn-tasks-manager'),
        'deleteAppointment' => __('Delete appointment permanently', 'pn-tasks-manager'),
        'deleteAppointmentWarning' => __('Delete this appointment permanently? This cannot be undone.', 'pn-tasks-manager'),
        'appointmentDeleted' => __('Appointment deleted permanently.', 'pn-tasks-manager'),
        'errorDeletingAppointment' => __('Error deleting appointment. Please try again.', 'pn-tasks-manager'),
        'statusPending' => __('Pending', 'pn-tasks-manager'),
        'statusConfirmed' => __('Confirmed', 'pn-tasks-manager'),
        'statusCancelled' => __('Cancelled', 'pn-tasks-manager'),
        'statusPaymentPending' => __('Payment pending', 'pn-tasks-manager'),
        'noAppointments' => __('No appointments yet. Share your booking page to receive your first appointment.', 'pn-tasks-manager'),
        'appointmentApproved' => __('Appointment approved successfully.', 'pn-tasks-manager'),
        'joinVideoCall' => __('Join video call', 'pn-tasks-manager'),
        'messageOnWhatsApp' => __('Message us on WhatsApp', 'pn-tasks-manager'),
        'addToCalendar' => __('Add to calendar (.ics)', 'pn-tasks-manager'),
        'appointmentRejected' => __('Appointment rejected.', 'pn-tasks-manager'),
      ],
    ]);

    // Render template (variables $shortcode_id and $pn_tasks_manager_shortcode_config will be available in template scope)
    ob_start();
    include PN_TASKS_MANAGER_DIR . 'templates/booking-interface.php';
    return ob_get_clean();
  }

  /**
   * Users ranking by completed task hours (admin-only)
   *
   * Usage: [pn-tasks-manager-users-ranking]
   */
  public function pn_tasks_manager_users_ranking($atts) {
    if (!current_user_can('manage_options')) {
      return '';
    }

    $atts = shortcode_atts([
      'limit' => 20,
    ], $atts);

    $query_args = [
      'fields' => 'ids',
      'numberposts' => -1,
      'post_type' => 'pn_tasks_task',
      'post_status' => 'publish',
      'meta_query' => [
        [ 'key' => 'pn_tasks_manager_task_completed', 'value' => 'on', 'compare' => '=' ],
        [ 'key' => 'pn_tasks_manager_repeated_from', 'compare' => 'NOT EXISTS' ],
      ],
    ];

    if (class_exists('Polylang')) {
      $query_args['lang'] = pll_current_language('slug');
    }

    $tasks = get_posts($query_args);

    $hours_per_user = [];
    $task_class = new PN_TASKS_MANAGER_Post_Type_Task();

    foreach ($tasks as $task_id) {
      $hours = floatval(get_post_meta($task_id, 'pn_tasks_manager_task_estimated_hours', true));
      if ($hours <= 0) { continue; }
      $owners = $task_class->pn_tasks_manager_task_owners($task_id);
      if (empty($owners)) { continue; }
      foreach ($owners as $user_id) {
        if (empty($user_id)) { continue; }
        if (!isset($hours_per_user[$user_id])) { $hours_per_user[$user_id] = 0.0; }
        $hours_per_user[$user_id] += $hours;
      }
    }

    // Sort by hours desc
    arsort($hours_per_user, SORT_NUMERIC);
    $limit = intval($atts['limit']);
    if ($limit > 0) {
      $hours_per_user = array_slice($hours_per_user, 0, $limit, true);
    }

    ob_start();
    ?>
      <div class="pn-tasks-manager-users-ranking pn-tasks-manager-max-width-700 pn-tasks-manager-margin-auto">
        <h4 class="pn-tasks-manager-mb-20"><?php esc_html_e('Users ranking by completed hours', 'pn-tasks-manager'); ?></h4>
        <?php if (empty($hours_per_user)): ?>
          <p><?php esc_html_e('No completed hours found.', 'pn-tasks-manager'); ?></p>
        <?php else: ?>
          <ol class="pn-tasks-manager-list-style-none pn-tasks-manager-p-0">
            <?php foreach ($hours_per_user as $user_id => $total_hours): ?>
              <?php $display_name = PN_TASKS_MANAGER_Functions_User::pn_tasks_manager_user_get_name($user_id); ?>
              <li class="pn-tasks-manager-bordered pn-tasks-manager-border-radius-5 pn-tasks-manager-p-10 pn-tasks-manager-mb-10 pn-tasks-manager-users-ranking-item pn-tasks-manager-cursor-pointer" data-user-id="<?php echo esc_attr($user_id); ?>" title="<?php esc_attr_e('Click to view completed tasks', 'pn-tasks-manager'); ?>">
                <div class="pn-tasks-manager-display-table pn-tasks-manager-width-100-percent">
                  <div class="pn-tasks-manager-display-inline-table pn-tasks-manager-width-70-percent">
                    <strong><?php echo esc_html($display_name); ?></strong>
                  </div>
                  <div class="pn-tasks-manager-display-inline-table pn-tasks-manager-width-30-percent pn-tasks-manager-text-align-right">
                    <span><?php echo esc_html(number_format($total_hours, 2)); ?> h</span>
                  </div>
                </div>
              </li>
            <?php endforeach; ?>
          </ol>
        <?php endif; ?>
      </div>

      <?php echo wp_kses_post( PN_TASKS_MANAGER_Popups::open('<div id="pn-tasks-manager-users-ranking-popup-content"></div>', ['id' => 'pn-tasks-manager-users-ranking-popup']) ); ?>
    <?php
    $pn_tasks_manager_return_string = ob_get_contents();
    ob_end_clean();
    return $pn_tasks_manager_return_string;
  }
}