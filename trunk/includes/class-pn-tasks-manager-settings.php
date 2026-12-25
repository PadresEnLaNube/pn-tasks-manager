<?php
/**
 * Settings manager.
 *
 * This class defines plugin settings, both in dashboard or in front-end.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    PN_TASKS_MANAGER
 * @subpackage pn-tasks-manager/includes
 * @author     Padres en la Nube
 */
class PN_TASKS_MANAGER_Settings
{
  /**
   * Enqueue the lazy settings-sections script (settings page only).
   */
  public function pn_tasks_manager_enqueue_settings_lazy() {
    wp_enqueue_script('pn-tasks-manager-settings-lazy', PN_TASKS_MANAGER_URL . 'assets/js/pn-tasks-manager-settings-lazy.js', ['jquery'], PN_TASKS_MANAGER_VERSION, true);
    wp_localize_script('pn-tasks-manager-settings-lazy', 'pn_tasks_managerSettingsLazy', [
      'ajaxUrl' => admin_url('admin-ajax.php'),
      'nonce' => wp_create_nonce('pn-tasks-manager-nonce'),
      'mode' => 'dispatcher',
      'prefix' => 'pn_tasks_manager',
      'slug' => 'pn-tasks-manager',
      'errorMessage' => __('An error has occurred. Please try again in a few minutes.', 'pn-tasks-manager'),
    ]);
  }

  public function pn_tasks_manager_get_options()
  {
    $pn_tasks_manager_options = [];

    // Pages section
    $pn_tasks_manager_options['pn_tasks_manager_pages_section_start'] = [
      'id' => 'pn_tasks_manager_pages_section_start',
      'section' => 'start',
      'label' => __('Pages', 'pn-tasks-manager'),
      'description' => __('Create and manage the pages that display the plugin blocks.', 'pn-tasks-manager'),
    ];

    $pn_tasks_manager_options['pn_tasks_manager_page_task_list'] = [
      'id' => 'pn_tasks_manager_page_task_list',
      'input' => 'page_manager',
      'label' => __('Task List', 'pn-tasks-manager'),
      'block_name' => 'pn-tasks-manager/task-list',
      'page_option' => 'pn_tasks_manager_page_task_list',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_page_calendar'] = [
      'id' => 'pn_tasks_manager_page_calendar',
      'input' => 'page_manager',
      'label' => __('Calendar', 'pn-tasks-manager'),
      'block_name' => 'pn-tasks-manager/calendar',
      'page_option' => 'pn_tasks_manager_page_calendar',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_booking_page'] = [
      'id' => 'pn_tasks_manager_booking_page',
      'input' => 'page_manager',
      'label' => __('Booking Page', 'pn-tasks-manager'),
      'block_name' => 'pn-tasks-manager/booking',
      'page_option' => 'pn_tasks_manager_booking_page',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_pages_section_end'] = [
      'id' => 'pn_tasks_manager_pages_section_end',
      'section' => 'end',
    ];

    // Appointment Scheduling section
    $pn_tasks_manager_options['pn_tasks_manager_booking_section_start'] = [
      'id' => 'pn_tasks_manager_booking_section_start',
      'section' => 'start',
      'label' => __('Appointment Scheduling', 'pn-tasks-manager'),
      'description' => __('Configure appointment booking settings, availability hours, and holidays.', 'pn-tasks-manager'),
    ];

    $pn_tasks_manager_options['pn_tasks_manager_booking_enabled'] = [
      'id' => 'pn_tasks_manager_booking_enabled',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'label' => __('Enable appointment booking', 'pn-tasks-manager'),
      'description' => __('Master switch to enable or disable the appointment booking system.', 'pn-tasks-manager'),
      'parent' => 'this',
    ];

    // Appointment Configuration subsection
    $pn_tasks_manager_options['pn_tasks_manager_appointment_config_section_start'] = [
      'id' => 'pn_tasks_manager_appointment_config_section_start',
      'section' => 'start',
      'label' => __('Appointment Configuration', 'pn-tasks-manager'),
      'description' => __('Configure general appointment settings including duration, breaks, calendar display, and welcome screen.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_booking_duration'] = [
      'id' => 'pn_tasks_manager_booking_duration',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'number',
      'min' => 15,
      'max' => 480,
      'value' => '60',
      'label' => __('Default appointment duration (minutes)', 'pn-tasks-manager'),
      'placeholder' => '60',
      'description' => __('Default duration for appointments in minutes (e.g., 30, 60, 90).', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_booking_breaks_enabled'] = [
      'id' => 'pn_tasks_manager_booking_breaks_enabled',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'label' => __('Enable breaks between appointments', 'pn-tasks-manager'),
      'description' => __('Add a break period between consecutive appointments to allow preparation time.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled this',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_booking_break_duration'] = [
      'id' => 'pn_tasks_manager_booking_break_duration',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'number',
      'min' => 5,
      'max' => 60,
      'value' => '15',
      'label' => __('Break duration (minutes)', 'pn-tasks-manager'),
      'placeholder' => '15',
      'description' => __('Number of minutes to leave between appointments (e.g., 10, 15, 30).', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_breaks_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_booking_range_mode'] = [
      'id' => 'pn_tasks_manager_booking_range_mode',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'select',
      'value' => 'months',
      'options' => [
        'days' => __('Days', 'pn-tasks-manager'),
        'months' => __('Months', 'pn-tasks-manager'),
      ],
      'label' => __('Calendar unit', 'pn-tasks-manager'),
      'description' => __('Choose how to display the booking calendar: by specific days ahead or by complete months.', 'pn-tasks-manager') . ' ' . __('Each booking instance can override this in its own configuration.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_booking_range_value'] = [
      'id' => 'pn_tasks_manager_booking_range_value',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'number',
      'min' => 1,
      'max' => 365,
      'value' => '3',
      'label' => __('Number to show (in the unit above)', 'pn-tasks-manager'),
      'placeholder' => '3',
      'description' => __('If "Days ahead": enter days (1-365). If "Complete months": enter months (1-12). The calendar will show complete months starting from the current month.', 'pn-tasks-manager') . ' ' . __('Each booking instance can override this in its own configuration.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_booking_reminder_hours'] = [
      'id' => 'pn_tasks_manager_booking_reminder_hours',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'number',
      'min' => 1,
      'max' => 168,
      'value' => '24',
      'label' => __('Reminder hours before appointment', 'pn-tasks-manager'),
      'placeholder' => '24',
      'description' => __('Send reminder email this many hours before the appointment (default: 24).', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_booking_buffer_before'] = [
      'id' => 'pn_tasks_manager_booking_buffer_before',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'number',
      'min' => 0,
      'max' => 240,
      'label' => __('Buffer before appointment (minutes)', 'pn-tasks-manager'),
      'placeholder' => '0',
      'description' => __('Preparation time blocked before each appointment. Slots that would eat into this buffer are shown as unavailable and rejected on booking. 0 disables it. Each booking instance can override this in its own configuration.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_booking_buffer_after'] = [
      'id' => 'pn_tasks_manager_booking_buffer_after',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'number',
      'min' => 0,
      'max' => 240,
      'label' => __('Buffer after appointment (minutes)', 'pn-tasks-manager'),
      'placeholder' => '0',
      'description' => __('Wrap-up time blocked after each appointment. Slots that would eat into this buffer are shown as unavailable and rejected on booking. 0 disables it. Each booking instance can override this in its own configuration.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_booking_min_notice_hours'] = [
      'id' => 'pn_tasks_manager_booking_min_notice_hours',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'number',
      'min' => 0,
      'max' => 720,
      'label' => __('Minimum booking notice (hours)', 'pn-tasks-manager'),
      'placeholder' => '0',
      'description' => __('Appointments must start at least this many hours from now. Earlier slots are hidden and rejected on booking. 0 disables it. Each booking instance can override this in its own configuration.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_booking_max_advance_days'] = [
      'id' => 'pn_tasks_manager_booking_max_advance_days',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'number',
      'min' => 0,
      'max' => 730,
      'label' => __('Maximum booking advance (days)', 'pn-tasks-manager'),
      'placeholder' => '0',
      'description' => __('Appointments can be booked at most this many days ahead. Later dates are shown as unavailable and rejected on booking. 0 means no limit. Each booking instance can override this in its own configuration.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_booking_welcome_image'] = [
      'id' => 'pn_tasks_manager_booking_welcome_image',
      'input' => 'image',
      'label' => __('Welcome screen image', 'pn-tasks-manager'),
      'description' => __('Image displayed on the initial booking screen (displayed with circular border).', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_booking_welcome_title'] = [
      'id' => 'pn_tasks_manager_booking_welcome_title',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'text',
      'label' => __('Welcome screen title', 'pn-tasks-manager'),
      'placeholder' => __('Schedule an Appointment', 'pn-tasks-manager'),
      'description' => __('Main title shown on the initial booking screen.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_booking_welcome_description'] = [
      'id' => 'pn_tasks_manager_booking_welcome_description',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'editor',
      'label' => __('Welcome screen description', 'pn-tasks-manager'),
      'description' => __('Description text shown on the initial booking screen.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_appointment_config_section_end'] = [
      'id' => 'pn_tasks_manager_appointment_config_section_end',
      'section' => 'end',
    ];

    // Available Time Slots subsection
    $pn_tasks_manager_options['pn_tasks_manager_timeslots_section_start'] = [
      'id' => 'pn_tasks_manager_timeslots_section_start',
      'section' => 'start',
      'label' => __('Available Time Slots', 'pn-tasks-manager'),
      'description' => __('Configure available days and time slots for appointment scheduling. You can add multiple time slots per day (e.g., morning 9:00-13:00 and afternoon 15:00-19:00).', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_booking_timeslots'] = [
      'id' => 'pn_tasks_manager_booking_timeslots',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'custom_availability_schedule',
      'label' => __('Weekly schedule', 'pn-tasks-manager'),
      'value' => json_encode([
        'monday' => ['enabled' => true, 'time_slots' => [['start' => '09:00', 'end' => '17:00']]],
        'tuesday' => ['enabled' => true, 'time_slots' => [['start' => '09:00', 'end' => '17:00']]],
        'wednesday' => ['enabled' => true, 'time_slots' => [['start' => '09:00', 'end' => '17:00']]],
        'thursday' => ['enabled' => true, 'time_slots' => [['start' => '09:00', 'end' => '17:00']]],
        'friday' => ['enabled' => true, 'time_slots' => [['start' => '09:00', 'end' => '17:00']]],
        'saturday' => ['enabled' => false, 'time_slots' => []],
        'sunday' => ['enabled' => false, 'time_slots' => []],
      ], JSON_PRETTY_PRINT),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_timeslots_section_end'] = [
      'id' => 'pn_tasks_manager_timeslots_section_end',
      'section' => 'end',
    ];

    // Holidays subsection
    $pn_tasks_manager_options['pn_tasks_manager_holidays_section_start'] = [
      'id' => 'pn_tasks_manager_holidays_section_start',
      'section' => 'start',
      'label' => __('Holidays', 'pn-tasks-manager'),
      'description' => __('Define holidays when no appointments are available. You can add holidays manually or import them automatically from the API.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_booking_holidays'] = [
      'id' => 'pn_tasks_manager_booking_holidays',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'custom_holidays_manager',
      'label' => __('Holiday dates', 'pn-tasks-manager'),
      'value' => '{}',
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_booking_holiday_country'] = [
      'id' => 'pn_tasks_manager_booking_holiday_country',
      'class' => 'pn-tasks-manager-select pn-tasks-manager-width-100-percent',
      'input' => 'select',
      'label' => __('Country for holiday import', 'pn-tasks-manager'),
      'value' => 'US',
      'description' => __('Select country to import public holidays from Nager.Date API.', 'pn-tasks-manager'),
      'options' => [
        'ES' => __('Spain', 'pn-tasks-manager'),
        'MX' => __('Mexico', 'pn-tasks-manager'),
        'AR' => __('Argentina', 'pn-tasks-manager'),
        'CO' => __('Colombia', 'pn-tasks-manager'),
        'PE' => __('Peru', 'pn-tasks-manager'),
        'US' => __('United States', 'pn-tasks-manager'),
        'GB' => __('United Kingdom', 'pn-tasks-manager'),
        'FR' => __('France', 'pn-tasks-manager'),
        'DE' => __('Germany', 'pn-tasks-manager'),
        'IT' => __('Italy', 'pn-tasks-manager'),
      ],
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_holidays_section_end'] = [
      'id' => 'pn_tasks_manager_holidays_section_end',
      'section' => 'end',
    ];

    // Email Notifications subsection (within Appointment Scheduling)
    $pn_tasks_manager_options['pn_tasks_manager_email_section_start'] = [
      'id' => 'pn_tasks_manager_email_section_start',
      'section' => 'start',
      'label' => __('Email Notifications', 'pn-tasks-manager'),
      'description' => __('Configure email notifications for appointments. Emails are sent via MailPN if active, otherwise via wp_mail().', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_emails_enabled'] = [
      'id' => 'pn_tasks_manager_emails_enabled',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'value' => 'on',
      'label' => __('Enable email notifications', 'pn-tasks-manager'),
      'description' => __('Master switch for all appointment email notifications.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_email_appointment_request_enabled'] = [
      'id' => 'pn_tasks_manager_email_appointment_request_enabled',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'value' => 'on',
      'label' => __('Send email on new appointment request', 'pn-tasks-manager'),
      'description' => __('Notify admin when a new appointment is booked.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_email_reminder_24h_enabled'] = [
      'id' => 'pn_tasks_manager_email_reminder_24h_enabled',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'value' => 'on',
      'label' => __('Send reminder email 24h before', 'pn-tasks-manager'),
      'description' => __('Send reminder to user 24 hours before the appointment.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_email_cancellation_enabled'] = [
      'id' => 'pn_tasks_manager_email_cancellation_enabled',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'value' => 'on',
      'label' => __('Send email on cancellation', 'pn-tasks-manager'),
      'description' => __('Notify user and admin when appointment is cancelled.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_appointment_admin_email'] = [
      'id' => 'pn_tasks_manager_appointment_admin_email',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'email',
      'label' => __('Admin email for notifications', 'pn-tasks-manager'),
      'placeholder' => get_option('admin_email'),
      'value' => get_option('admin_email'),
      'description' => __('Email address to receive appointment notifications. Defaults to WordPress admin email.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_email_section_end'] = [
      'id' => 'pn_tasks_manager_email_section_end',
      'section' => 'end',
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    // WhatsApp reminders + video calls subsection
    $pn_tasks_manager_options['pn_tasks_manager_features_section_start'] = [
      'id' => 'pn_tasks_manager_features_section_start',
      'section' => 'start',
      'label' => __('WhatsApp Reminders & Video Calls', 'pn-tasks-manager'),
      'description' => __('Automatic WhatsApp reminders use the official WhatsApp Cloud API and an approved template message; they are off until you save your credentials below. Without them nothing can be sent automatically: set your business WhatsApp number and clients get a pre-filled wa.me link in the reminder email and on their appointment management page instead. Video-call links are generated when an appointment is confirmed.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_whatsapp_enabled'] = [
      'id' => 'pn_tasks_manager_whatsapp_enabled',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'select',
      'value' => 'off',
      'options' => [
        'off' => __('Disabled', 'pn-tasks-manager'),
        'on' => __('Enabled', 'pn-tasks-manager'),
      ],
      'label' => __('WhatsApp appointment reminders', 'pn-tasks-manager'),
      'description' => __('Send a WhatsApp template reminder before each confirmed appointment. Requires the Cloud API settings below; clients must opt in on the booking form and give their number in international format (+country code).', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_whatsapp_phone_number_id'] = [
      'id' => 'pn_tasks_manager_whatsapp_phone_number_id',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'text',
      'label' => __('WhatsApp phone number ID', 'pn-tasks-manager'),
      'placeholder' => '123456789012345',
      'description' => __('The phone number ID from your Meta app (WhatsApp > API Setup), not the phone number itself.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_whatsapp_access_token'] = [
      'id' => 'pn_tasks_manager_whatsapp_access_token',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'password',
      'label' => __('WhatsApp access token', 'pn-tasks-manager'),
      'placeholder' => __('Permanent access token', 'pn-tasks-manager'),
      'description' => __('Stored encrypted (requires the PHP sodium extension), shown masked, and never included in settings export/import. Leave the masked value untouched to keep the current token; clear the field to remove it. Use a permanent token from a Meta system user, not the temporary 24-hour token.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_whatsapp_template_name'] = [
      'id' => 'pn_tasks_manager_whatsapp_template_name',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'text',
      'label' => __('WhatsApp template name', 'pn-tasks-manager'),
      'placeholder' => 'appointment_reminder',
      'description' => __('Name of your approved template in Meta Business Manager. The template body must have exactly four variables: {{1}} client name, {{2}} date, {{3}} time, {{4}} video-call or management link. Example: "Hello {{1}}, this is a reminder about your appointment on {{2}} at {{3}}. Join or manage it here: {{4}}"', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_whatsapp_template_language'] = [
      'id' => 'pn_tasks_manager_whatsapp_template_language',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'text',
      'value' => 'en_US',
      'label' => __('WhatsApp template language', 'pn-tasks-manager'),
      'placeholder' => 'en_US',
      'description' => __('Language code of the approved template, exactly as registered in Meta (e.g. en_US, es, es_ES).', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_whatsapp_reminder_hours'] = [
      'id' => 'pn_tasks_manager_whatsapp_reminder_hours',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'number',
      'min' => 1,
      'max' => 168,
      'value' => '24',
      'label' => __('WhatsApp reminder hours before appointment', 'pn-tasks-manager'),
      'placeholder' => '24',
      'description' => __('Send the WhatsApp reminder this many hours before the appointment (default: 24). Appointments booked inside that window are reminded a few minutes after booking.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_whatsapp_api_version'] = [
      'id' => 'pn_tasks_manager_whatsapp_api_version',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'text',
      'value' => 'v21.0',
      'label' => __('WhatsApp Graph API version', 'pn-tasks-manager'),
      'placeholder' => 'v21.0',
      'description' => __('Graph API version used for sending. Leave as is unless Meta tells you to move to a newer version.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_whatsapp_business_number'] = [
      'id' => 'pn_tasks_manager_whatsapp_business_number',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'text',
      'label' => __('Business WhatsApp number (wa.me fallback)', 'pn-tasks-manager'),
      'placeholder' => '+34612345678',
      'description' => __('Your WhatsApp number in international format, including country code. Clients get a pre-filled wa.me link to this number in the reminder email and on their appointment management page. This link works without Cloud API credentials, but the client has to tap it: it cannot send anything by itself.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_video_provider'] = [
      'id' => 'pn_tasks_manager_video_provider',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'select',
      'value' => 'jitsi',
      'options' => [
        'jitsi' => __('Jitsi (automatic unique room, no keys needed)', 'pn-tasks-manager'),
        'zoom' => __('Zoom (manual link below)', 'pn-tasks-manager'),
        'meet' => __('Google Meet (manual link below)', 'pn-tasks-manager'),
        'custom' => __('Custom (manual link below)', 'pn-tasks-manager'),
        'none' => __('Disabled', 'pn-tasks-manager'),
      ],
      'label' => __('Video-call provider', 'pn-tasks-manager'),
      'description' => __('A video-call link is generated when an appointment is confirmed and included in the confirmation and reminder emails, the calendar (.ics) file and the appointment management page. Jitsi creates a unique room per appointment with no account or keys. Zoom and Google Meet use the single manual link below for every appointment: creating unique meetings would need OAuth access to your Zoom/Google account, which this plugin does not collect.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_video_jitsi_domain'] = [
      'id' => 'pn_tasks_manager_video_jitsi_domain',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'text',
      'value' => 'meet.jit.si',
      'label' => __('Jitsi domain', 'pn-tasks-manager'),
      'placeholder' => 'meet.jit.si',
      'description' => __('Public Jitsi server, or your own self-hosted Jitsi domain.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_video_manual_url'] = [
      'id' => 'pn_tasks_manager_video_manual_url',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'url',
      'label' => __('Manual video-call link (Zoom / Meet / custom)', 'pn-tasks-manager'),
      'placeholder' => 'https://zoom.us/j/1234567890',
      'description' => __('HTTPS link used for every appointment when the provider is Zoom, Google Meet or custom (for example your Zoom personal meeting room). It is copied onto each appointment when it is confirmed, so changing it later does not break links already sent.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_features_section_end'] = [
      'id' => 'pn_tasks_manager_features_section_end',
      'section' => 'end',
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    // External calendar sync + waitlist subsection
    $pn_tasks_manager_options['pn_tasks_manager_phase2_section_start'] = [
      'id' => 'pn_tasks_manager_phase2_section_start',
      'section' => 'start',
      'label' => __('External Calendar Sync & Waitlist', 'pn-tasks-manager'),
      'description' => __('Block booking slots with the busy times from your own calendar (read-only: nothing is written back, and only busy start/end times are stored, never event titles or attendees). Sync runs hourly by WP Cron; the last result and any error are shown at the top of this screen. The waitlist lets visitors join a queue for a full slot and emails the first person when a cancellation frees it, holding the slot until the offer expires.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_external_calendar_enabled'] = [
      'id' => 'pn_tasks_manager_external_calendar_enabled',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'select',
      'value' => 'off',
      'options' => [
        'off' => __('Disabled', 'pn-tasks-manager'),
        'on' => __('Enabled', 'pn-tasks-manager'),
      ],
      'label' => __('External calendar sync (read-only)', 'pn-tasks-manager'),
      'description' => __('Busy times from the calendar(s) below block every booking calendar. Each booking calendar can instead sync its own personal calendar, or opt out, in its configuration popup. Requires at least one source below and WP Cron running.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_external_calendar_ical_url'] = [
      'id' => 'pn_tasks_manager_external_calendar_ical_url',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'password',
      'label' => __('Private iCal URL (Google / Outlook)', 'pn-tasks-manager'),
      'placeholder' => 'https://calendar.google.com/calendar/ical/.../basic.ics',
      'description' => __('Google Calendar: Settings > your calendar > Integrate calendar > "Secret address in iCal format". Outlook: Settings > Calendar > Shared calendars > Publish a calendar > ICS link. Anyone with this URL can read that calendar, so it is stored encrypted (requires the PHP sodium extension), shown masked, and never included in settings export/import. Leave the masked value untouched to keep it; clear the field to remove it. HTTPS only.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_external_calendar_caldav_url'] = [
      'id' => 'pn_tasks_manager_external_calendar_caldav_url',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'password',
      'label' => __('CalDAV calendar URL (optional)', 'pn-tasks-manager'),
      'placeholder' => 'https://nextcloud.example.com/remote.php/dav/calendars/user/personal/',
      'description' => __('Direct URL of one CalDAV calendar collection, with the username and an app password below (basic auth: Nextcloud, ownCloud, Fastmail, ...). There is no CalDAV discovery and no OAuth, so Google, Outlook and iCloud calendars must use the private iCal URL above instead. Stored encrypted and masked like the iCal URL. HTTPS only, port 443.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_external_calendar_caldav_username'] = [
      'id' => 'pn_tasks_manager_external_calendar_caldav_username',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'text',
      'label' => __('CalDAV username', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_external_calendar_caldav_password'] = [
      'id' => 'pn_tasks_manager_external_calendar_caldav_password',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'password',
      'label' => __('CalDAV app password', 'pn-tasks-manager'),
      'description' => __('Use an app password, not your main account password. Stored encrypted, shown masked, and never included in settings export/import.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_waitlist_enabled'] = [
      'id' => 'pn_tasks_manager_waitlist_enabled',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'select',
      'value' => 'on',
      'options' => [
        'on' => __('Enabled', 'pn-tasks-manager'),
        'off' => __('Disabled', 'pn-tasks-manager'),
      ],
      'label' => __('Booking waitlist', 'pn-tasks-manager'),
      'description' => __('Visitors can join the waitlist for a full slot with their email and explicit consent. When a cancellation frees the slot, the first person is emailed an offer link and the slot is held for them until the offer expires; then the next person is offered. Entries are visible under Booking Waitlist and deleted 30 days after the slot. Offer emails require email notifications to be enabled.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_waitlist_offer_hours'] = [
      'id' => 'pn_tasks_manager_waitlist_offer_hours',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'number',
      'min' => 1,
      'max' => 72,
      'value' => '12',
      'label' => __('Waitlist offer expiry (hours)', 'pn-tasks-manager'),
      'placeholder' => '12',
      'description' => __('How long an offered slot is held for the first person on the waitlist before it is offered to the next (never past the slot start).', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    // WooCommerce paid bookings subsection
    $pn_tasks_manager_options['pn_tasks_manager_woo_section_start'] = [
      'id' => 'pn_tasks_manager_woo_section_start',
      'section' => 'start',
      'label' => __('Paid Bookings (WooCommerce)', 'pn-tasks-manager'),
      'description' => __('Charge for appointments with WooCommerce: the visitor picks date and time in the calendar, reviews the booking, then pays in the cart/checkout as the last step. The slot is held while they pay and confirmed when the order is paid. Session packs grant credits the client spends on later bookings. Requires WooCommerce; without it bookings stay free as before.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_woo_payments_enabled'] = [
      'id' => 'pn_tasks_manager_woo_payments_enabled',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'select',
      'value' => 'off',
      'options' => [
        'off' => __('Disabled (free bookings)', 'pn-tasks-manager'),
        'on' => __('Enabled (payment required)', 'pn-tasks-manager'),
      ],
      'label' => __('Require WooCommerce payment to book', 'pn-tasks-manager'),
      'description' => __('When enabled and a session product is set below, every booking must be paid (single session, pack or credit) before it is confirmed.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    // pn-booking-popup-forms-woo-selector-20261220: pick the product, price and ID come from WooCommerce.
    $pn_tasks_manager_woo_product_options = ['' => __('Select a WooCommerce product', 'pn-tasks-manager')];
    if (class_exists('PN_TASKS_MANAGER_WooCommerce')) {
      $pn_tasks_manager_woo_product_options += PN_TASKS_MANAGER_WooCommerce::product_options_for_select();
    }
    $pn_tasks_manager_options['pn_tasks_manager_woo_product_id'] = [
      'id' => 'pn_tasks_manager_woo_product_id',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'select',
      'options' => $pn_tasks_manager_woo_product_options,
      'label' => __('Single-session WooCommerce product', 'pn-tasks-manager'),
      'description' => __('Select the WooCommerce product that pays for one session (create it under Products; a virtual product works best). Its price is taken from WooCommerce, shown in the booking calendar and charged in the cart.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_woo_service_products'] = [
      'id' => 'pn_tasks_manager_woo_service_products',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'textarea',
      'label' => __('Product per booking instance (optional)', 'pn-tasks-manager'),
      'placeholder' => 'booking_12_abcd=123',
      'description' => __('One per line: shortcode_id=product_id, to charge a different product (service) per booking calendar. Instances not listed use the single-session product above.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_woo_pack_products'] = [
      'id' => 'pn_tasks_manager_woo_pack_products',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'textarea',
      'label' => __('Session pack products (optional)', 'pn-tasks-manager'),
      'placeholder' => '124=5:90',
      'description' => __('One per line: product_id=credits or product_id=credits:expiry_days (for example 124=5:90 grants 5 credits valid 90 days). Packs are offered in the booking review step and can also be bought in the shop; credits are granted when the order is paid. You can also set credits on the product itself under Products > General > PN session credits.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_woo_allow_credit_booking'] = [
      'id' => 'pn_tasks_manager_woo_allow_credit_booking',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'select',
      'value' => 'on',
      'options' => [
        'on' => __('Enabled', 'pn-tasks-manager'),
        'off' => __('Disabled', 'pn-tasks-manager'),
      ],
      'label' => __('Book with session credits', 'pn-tasks-manager'),
      'description' => __('Logged-in clients with credits can book spending one credit instead of paying. Show the balance anywhere with the [pn-tasks-manager-session-credits] shortcode.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_woo_hold_minutes'] = [
      'id' => 'pn_tasks_manager_woo_hold_minutes',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'number',
      'min' => 5,
      'max' => 1440,
      'value' => '30',
      'label' => __('Payment hold (minutes)', 'pn-tasks-manager'),
      'placeholder' => '30',
      'description' => __('How long the slot is held while the visitor pays. If the order is not paid in time (or fails/is cancelled), the appointment is released and the slot opens again.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_woo_checkout_redirect'] = [
      'id' => 'pn_tasks_manager_woo_checkout_redirect',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'select',
      'value' => 'checkout',
      'options' => [
        'checkout' => __('Straight to checkout', 'pn-tasks-manager'),
        'cart' => __('To the cart first', 'pn-tasks-manager'),
      ],
      'label' => __('After adding the session to the cart', 'pn-tasks-manager'),
      'description' => __('Where the visitor lands as the last step of the booking flow.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_woo_section_end'] = [
      'id' => 'pn_tasks_manager_woo_section_end',
      'section' => 'end',
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_phase2_section_end'] = [
      'id' => 'pn_tasks_manager_phase2_section_end',
      'section' => 'end',
      'parent' => 'pn_tasks_manager_booking_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_booking_section_end'] = [
      'id' => 'pn_tasks_manager_booking_section_end',
      'section' => 'end',
    ];

    // AI integrations section
    $pn_tasks_manager_options['pn_tasks_manager_ai_section_start'] = [
      'id' => 'pn_tasks_manager_ai_section_start',
      'section' => 'start',
      'label' => __('AI integrations', 'pn-tasks-manager'),
      'description' => __('Let AI agents and automation tools discover and safely use bookings and tasks: WordPress Abilities API, REST endpoints under /wp-json/pn/v1 (discovery at /wp-json/pn/v1/abilities, OpenAPI at /wp-json/pn/v1/openapi.json), /llms.txt and a signed booking.created webhook. Write operations always require an authenticated user (Application Password) with the matching capability. AI crawlers are not blocked by default; to opt out, disallow them in your robots.txt and switch public read off here.', 'pn-tasks-manager'),
    ];

    $pn_tasks_manager_options['pn_tasks_manager_ai_enabled'] = [
      'id' => 'pn_tasks_manager_ai_enabled',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'select',
      'value' => 'on',
      'options' => [
        'on' => __('Enabled', 'pn-tasks-manager'),
        'off' => __('Disabled', 'pn-tasks-manager'),
      ],
      'label' => __('AI integrations', 'pn-tasks-manager'),
      'parent' => 'this',
      'description' => __('Master switch for abilities, REST endpoints, llms.txt, booking structured data and the outgoing webhook.', 'pn-tasks-manager'),
    ];

    $pn_tasks_manager_options['pn_tasks_manager_ai_public_read'] = [
      'id' => 'pn_tasks_manager_ai_public_read',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'select',
      'value' => 'on',
      'options' => [
        'on' => __('Public (no login)', 'pn-tasks-manager'),
        'off' => __('Authenticated users only', 'pn-tasks-manager'),
      ],
      'label' => __('Public AI read access', 'pn-tasks-manager'),
      'description' => __('Booking availability (free slots only, never personal data), the abilities index and /llms.txt. Turn off to require authentication for all of them.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_ai_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_ai_webhook_url'] = [
      'id' => 'pn_tasks_manager_ai_webhook_url',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'url',
      'label' => __('Booking webhook URL', 'pn-tasks-manager'),
      'placeholder' => 'https://example.com/webhooks/pn',
      'description' => __('HTTPS endpoint that receives a signed POST when a booking is created (event booking.created, header X-PN-Signature: sha256=<HMAC of the JSON body>). The payload contains no personal data. Requires the secret below; leave empty to disable.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_ai_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_ai_webhook_secret'] = [
      'id' => 'pn_tasks_manager_ai_webhook_secret',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'password',
      'label' => __('Booking webhook secret', 'pn-tasks-manager'),
      'placeholder' => __('Shared secret for signing', 'pn-tasks-manager'),
      'description' => __('Secret used to sign webhook deliveries. Stored encrypted, shown masked, and never included in settings export/import. Leave the masked value untouched to keep the current secret; clear the field to remove it.', 'pn-tasks-manager'),
      'parent' => 'pn_tasks_manager_ai_enabled',
      'parent_option' => 'on',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_ai_section_end'] = [
      'id' => 'pn_tasks_manager_ai_section_end',
      'section' => 'end',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_system_section_start'] = [
      'id' => 'pn_tasks_manager_system_section_start',
      'section' => 'start',
      'label' => __('System', 'pn-tasks-manager'),
    ];

    // Colors subsection
    $pn_tasks_manager_options['pn_tasks_manager_colors_section_start'] = [
      'id' => 'pn_tasks_manager_colors_section_start',
      'section' => 'start',
      'label' => __('Colors', 'pn-tasks-manager'),
      'description' => __('Configure the colors used in the main CSS :root.', 'pn-tasks-manager'),
    ];

    $pn_tasks_manager_options['pn_tasks_manager_color_main'] = [
      'id' => 'pn_tasks_manager_color_main',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'color',
      'label' => __('Primary color', 'pn-tasks-manager'),
      'value' => '#b84a00',
      'description' => __('Maps to --pn-tasks-manager-color-main', 'pn-tasks-manager'),
    ];

    $pn_tasks_manager_options['pn_tasks_manager_bg_color_main'] = [
      'id' => 'pn_tasks_manager_bg_color_main',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'color',
      'label' => __('Primary background', 'pn-tasks-manager'),
      'value' => '#b84a00',
      'description' => __('Maps to --pn-tasks-manager-bg-color-main', 'pn-tasks-manager'),
    ];

    $pn_tasks_manager_options['pn_tasks_manager_border_color_main'] = [
      'id' => 'pn_tasks_manager_border_color_main',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'color',
      'label' => __('Primary border', 'pn-tasks-manager'),
      'value' => '#b84a00',
      'description' => __('Maps to --pn-tasks-manager-border-color-main', 'pn-tasks-manager'),
    ];

    $pn_tasks_manager_options['pn_tasks_manager_color_main_alt'] = [
      'id' => 'pn_tasks_manager_color_main_alt',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'color',
      'label' => __('Alternate color', 'pn-tasks-manager'),
      'value' => '#232323',
      'description' => __('Maps to --pn-tasks-manager-color-main-alt', 'pn-tasks-manager'),
    ];

    $pn_tasks_manager_options['pn_tasks_manager_bg_color_main_alt'] = [
      'id' => 'pn_tasks_manager_bg_color_main_alt',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'color',
      'label' => __('Alternate background', 'pn-tasks-manager'),
      'value' => '#232323',
      'description' => __('Maps to --pn-tasks-manager-bg-color-main-alt', 'pn-tasks-manager'),
    ];

    $pn_tasks_manager_options['pn_tasks_manager_border_color_main_alt'] = [
      'id' => 'pn_tasks_manager_border_color_main_alt',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'color',
      'label' => __('Alternate border', 'pn-tasks-manager'),
      'value' => '#232323',
      'description' => __('Maps to --pn-tasks-manager-border-color-main-alt', 'pn-tasks-manager'),
    ];

    $pn_tasks_manager_options['pn_tasks_manager_color_main_blue'] = [
      'id' => 'pn_tasks_manager_color_main_blue',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'color',
      'label' => __('Primary blue', 'pn-tasks-manager'),
      'value' => '#6e6eff',
      'description' => __('Maps to --pn-tasks-manager-color-main-blue', 'pn-tasks-manager'),
    ];

    $pn_tasks_manager_options['pn_tasks_manager_color_main_grey'] = [
      'id' => 'pn_tasks_manager_color_main_grey',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'color',
      'label' => __('Primary gray', 'pn-tasks-manager'),
      'value' => '#f5f5f5',
      'description' => __('Maps to --pn-tasks-manager-color-main-grey', 'pn-tasks-manager'),
    ];

    $pn_tasks_manager_options['pn_tasks_manager_colors_section_end'] = [
      'id' => 'pn_tasks_manager_colors_section_end',
      'section' => 'end',
    ];

    // User Roles subsection
    $pn_tasks_manager_options['pn_tasks_manager_roles_section_start'] = [
      'id' => 'pn_tasks_manager_roles_section_start',
      'section' => 'start',
      'label' => __('User Roles', 'pn-tasks-manager'),
      'description' => __('Manage user role assignments for this plugin.', 'pn-tasks-manager'),
    ];

    $pn_tasks_manager_options['pn_tasks_manager_role_selector_manager'] = [
      'id' => 'pn_tasks_manager_role_selector_manager',
      'input' => 'user_role_selector',
      'label' => __('PN Tasks Manager', 'pn-tasks-manager'),
      'role' => 'pn_tasks_manager_role_manager',
      'role_label' => __('PN Tasks Manager', 'pn-tasks-manager'),
    ];

    $pn_tasks_manager_options['pn_tasks_manager_roles_section_end'] = [
      'id' => 'pn_tasks_manager_roles_section_end',
      'section' => 'end',
    ];

    // System Configuration subsection
    $pn_tasks_manager_options['pn_tasks_manager_system_config_section_start'] = [
      'id' => 'pn_tasks_manager_system_config_section_start',
      'section' => 'start',
      'label' => __('System Configuration', 'pn-tasks-manager'),
    ];

    $pn_tasks_manager_options['pn-tasks-manager'] = [
      'id' => 'pn-tasks-manager',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'text',
      'label' => __('Task slug', 'pn-tasks-manager'),
      'placeholder' => __('Task slug', 'pn-tasks-manager'),
      'description' => __('This option sets the slug of the main Task archive page, and the Task pages. By default they will be:', 'pn-tasks-manager') . '<br><a href="' . esc_url(home_url('/pn-tasks-manager-task')) . '" target="_blank">' . esc_url(home_url('/pn-tasks-manager-task')) . '</a><br>' . esc_url(home_url('/pn-tasks-manager-task/task-name')),
    ];

    $pn_tasks_manager_options['pn_tasks_manager_allow_indexing'] = [
      'id' => 'pn_tasks_manager_allow_indexing',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'label' => __('Allow search engine indexing on task pages', 'pn-tasks-manager'),
      'description' => __('By default, task management pages include a noindex tag to prevent search engines from indexing them. Enable this option to remove those tags and allow indexing.', 'pn-tasks-manager'),
    ];

    $pn_tasks_manager_options['pn_tasks_manager_options_remove'] = [
      'id' => 'pn_tasks_manager_options_remove',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'label' => __('Remove plugin options on deactivation', 'pn-tasks-manager'),
      'description' => __('If you activate this option the plugin will remove all options on deactivation. Please, be careful. This process cannot be undone.', 'pn-tasks-manager'),
    ];

    $pn_tasks_manager_options['pn_tasks_manager_system_config_section_end'] = [
      'id' => 'pn_tasks_manager_system_config_section_end',
      'section' => 'end',
    ];

    // Seasonal decorations (shared component): master switch and per-period modes.
    $pn_tasks_manager_options = array_merge($pn_tasks_manager_options, PN_TASKS_MANAGER_Seasonal::settings_fields());

    $pn_tasks_manager_options['pn_tasks_manager_system_section_end'] = [
      'id' => 'pn_tasks_manager_system_section_end',
      'section' => 'end',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_nonce'] = [
      'id' => 'pn_tasks_manager_nonce',
      'input' => 'input',
      'type' => 'nonce',
    ];
    return $pn_tasks_manager_options;
  }

  /**
   * Administrator menu.
   *
   * @since    1.0.0
   */
  public function pn_tasks_manager_admin_menu()
  {
    // PN suite menu block (keep consecutive in every PN plugin):
    // 80.1 PN Customers Manager, 80.2 MailPN, 80.3 UsersPN,
    // 80.4 PN Tasks Manager, 80.5 PN Cookies Manager, 80.6 PN Learning Manager.
    add_menu_page(
      esc_html__('Tasks Manager', 'pn-tasks-manager'),
      esc_html__('Tasks Manager', 'pn-tasks-manager'),
      'administrator',
      'pn_tasks_manager_options',
      [$this, 'pn_tasks_manager_options'],
      esc_url(PN_TASKS_MANAGER_URL . 'assets/media/pn-tasks-manager-menu-icon.svg'),
      80.4
    );

    // Add Settings submenu at position 0 to appear first
    add_submenu_page(
      'pn_tasks_manager_options',
      esc_html__('Settings', 'pn-tasks-manager'),
      esc_html__('Settings', 'pn-tasks-manager'),
      'administrator',
      'pn_tasks_manager_options',
      [$this, 'pn_tasks_manager_options'],
      0
    );
  }

  /**
   * Render the "Suite Pro" section at the bottom of the settings screen.
   *
   * Upsell only, on this plugin's own settings screen: no locked or
   * time/quota-limited features, no Pro code, no tracking, and this
   * plugin never downloads, installs or updates Pro (WordPress.org
   * guidelines 5, 8 and 11). When the separate PN Suite Pro add-on is
   * active it defines PN_SUITE_PRO_VERSION / PN_SUITE_PRO_ACTIVE or the
   * PN_Suite_Pro class, and this section just reports "Pro active".
   *
   * @since 1.0.89
   */
  private function pn_tasks_manager_render_suite_pro_section()
  {
    if (!current_user_can('manage_options')) {
      return;
    }
    $pn_tasks_manager_suite_pro_active = (defined('PN_SUITE_PRO_VERSION') && PN_SUITE_PRO_VERSION)
      || (defined('PN_SUITE_PRO_ACTIVE') && PN_SUITE_PRO_ACTIVE)
      || class_exists('PN_Suite_Pro', false);
    ?>
    <section class="pn-tasks-manager-suite-pro" style="background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:20px 24px;margin:0 0 30px;">
      <h2 style="margin:0 0 8px;"><?php esc_html_e('Suite Pro', 'pn-tasks-manager'); ?></h2>
      <?php if ($pn_tasks_manager_suite_pro_active): ?>
        <p><strong><?php esc_html_e('Pro active', 'pn-tasks-manager'); ?></strong></p>
        <p><?php esc_html_e('PN Suite Pro is active on this site, so there is nothing to upgrade here.', 'pn-tasks-manager'); ?></p>
      <?php else: ?>
        <p><?php esc_html_e('PN Suite Pro is a separate add-on for the whole PN suite, sold and installed outside WordPress.org. For PN Tasks Manager it adds:', 'pn-tasks-manager'); ?></p>
        <ul style="list-style:disc;padding-left:20px;">
          <li><?php esc_html_e('Conditional CRM automations (conditions and trigger-wide gates) across the suite', 'pn-tasks-manager'); ?></li>
          <li><?php esc_html_e('Agency reports and white-label branding across the suite', 'pn-tasks-manager'); ?></li>
          <li><?php esc_html_e('One licence for the whole suite (1, 5 or unlimited sites), with signed updates from padresenlanube.com', 'pn-tasks-manager'); ?></li>
          <li><?php esc_html_e('Priority support', 'pn-tasks-manager'); ?></li>
        </ul>
        <p><a class="button button-secondary" href="<?php echo esc_url('https://padresenlanube.com/'); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('See PN Suite Pro at padresenlanube.com', 'pn-tasks-manager'); ?></a></p>
        <p><em><?php esc_html_e('Pricing placeholder: plans and pricing will be published at padresenlanube.com.', 'pn-tasks-manager'); ?></em></p>
      <?php endif; ?>
      <p><?php esc_html_e('PN Tasks Manager free stays complete: every current feature keeps working without Pro, with nothing locked, time-limited or quota-limited.', 'pn-tasks-manager'); ?></p>
    </section>
    <?php
  }

  public function pn_tasks_manager_options()
  {
    ?>
    <div
      class="pn-tasks-manager-options pn-tasks-manager-max-width-1000 pn-tasks-manager-margin-auto pn-tasks-manager-mt-50 pn-tasks-manager-mb-50">
      <img src="<?php echo esc_url(PN_TASKS_MANAGER_URL . 'assets/media/banner-1544x500.png'); ?>"
        alt="<?php esc_html_e('Plugin main Banner', 'pn-tasks-manager'); ?>"
        title="<?php esc_html_e('Plugin main Banner', 'pn-tasks-manager'); ?>"
        class="pn-tasks-manager-width-100-percent pn-tasks-manager-border-radius-20 pn-tasks-manager-mb-30">
      <h1 class="pn-tasks-manager-mb-30"><?php esc_html_e('Tasks Manager Settings', 'pn-tasks-manager'); ?></h1>
      <div class="pn-tasks-manager-options-fields pn-tasks-manager-mb-30 pn-tasks-manager-settings-pb-80">
        <form action="" method="post" id="pn-tasks-manager-form-setting"
          class="pn-tasks-manager-form pn-tasks-manager-p-30">
          <?php
          $options = self::pn_tasks_manager_get_options();

          PN_TASKS_MANAGER_Forms::pn_tasks_manager_set_deferred_sections(true);
                              $this->pn_tasks_manager_enqueue_settings_lazy();
                              foreach ($options as $pn_tasks_manager_option) {
            // Use full width for specific fields inside subsections
            $full_width_fields = ['pn_tasks_manager_booking_timeslots', 'pn_tasks_manager_booking_holidays'];
            $width = (isset($pn_tasks_manager_option['id']) && in_array($pn_tasks_manager_option['id'], $full_width_fields)) ? 'full' : 'half';
            PN_TASKS_MANAGER_Forms::pn_tasks_manager_input_wrapper_builder($pn_tasks_manager_option, 'option', 0, 0, $width);
          }
          ?>
          <?php PN_TASKS_MANAGER_Forms::pn_tasks_manager_set_deferred_sections(false); ?>
                              <input type="submit" name="pn_tasks_manager_submit" id="pn_tasks_manager_submit"
            class="pn-tasks-manager-settings-hidden-submit" data-pn-tasks-manager-type="option"
            value="<?php esc_attr_e('Save options', 'pn-tasks-manager'); ?>">
        </form>
      </div>
      <?php $this->pn_tasks_manager_render_suite_pro_section(); ?>
    </div>

    <?php
    // --- Recommended plugins ---
    $pn_family = [
      'pn-customers-manager' => [
        'name' => 'PN Customers Manager',
        'file' => 'pn-customers-manager/pn-customers-manager.php',
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 800 720"><path d="m 360,-240 v -80 H 680 V -604 Q 680,-721 598.5,-802.5 517,-884 400,-884 283,-884 201.5,-802.5 120,-721 120,-604 v 244 H 80 Q 47,-360 23.5,-383.5 0,-407 0,-440 v -80 Q 0,-541 10.5,-559.5 21,-578 40,-589 l 3,-53 q 8,-68 39.5,-126 31.5,-58 79,-101 47.5,-43 109,-67 61.5,-24 129.5,-24 68,0 129,24 61,24 109,66.5 48,42.5 79,100.5 31,58 40,126 l 3,52 q 19,9 29.5,27 10.5,18 10.5,38 v 92 q 0,20 -10.5,38 -10.5,18 -29.5,27 v 49 q 0,33 -23.5,56.5 Q 713,-240 680,-240 Z m -80,-280 q -17,0 -28.5,-11.5 Q 240,-543 240,-560 q 0,-17 11.5,-28.5 11.5,-11.5 28.5,-11.5 17,0 28.5,11.5 11.5,11.5 11.5,28.5 0,17 -11.5,28.5 Q 297,-520 280,-520 Z m 240,0 q -17,0 -28.5,-11.5 Q 480,-543 480,-560 q 0,-17 11.5,-28.5 11.5,-11.5 28.5,-11.5 17,0 28.5,11.5 11.5,11.5 11.5,28.5 0,17 -11.5,28.5 Q 537,-520 520,-520 Z m -359,-62 q -7,-106 64,-182 71,-76 177,-76 89,0 156.5,56.5 Q 626,-727 640,-639 549,-640 472.5,-688 396,-736 355,-818 339,-738 287.5,-675.5 236,-613 161,-582 Z" fill="#0000aa"/></svg>',
        'settings_page' => 'pn_customers_manager_options',
        'desc' => __('CRM with AI-powered WhatsApp and Instagram chat.', 'pn-tasks-manager'),
      ],
      'mailpn' => [
        'name' => 'MailPN',
        'file' => 'mailpn/mailpn.php',
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 840 720"><path d="m558-240-170-170 56-56 114 114 226-226 56 56zM400-680 720-880H80zm0 80-320-200v400h206l80 80H80Q47-320 23.5-343.5 0-367 0-400V-880Q0-913 23.5-936.5 47-960 80-960h640q33 0 56.5 23.5 23.5 23.5 56.5v174l-80 80v-174zm0 0zm0-80zm0 80z" fill="#ffcc00"/></svg>',
        'settings_page' => 'mailpn_options',
        'desc' => __('Email marketing and newsletter campaigns.', 'pn-tasks-manager'),
      ],
      'userspn' => [
        'name' => 'UsersPN',
        'file' => 'userspn/userspn.php',
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M234-276q51-39 114-61.5T480-360q69 0 132 22.5T726-276q35-41 54.5-93T800-480q0-133-93.5-226.5T480-800q-133 0-226.5 93.5T160-480q0 59 19.5 111t54.5 93Zm246-164q-59 0-99.5-40.5T340-580q0-59 40.5-99.5T480-720q59 0 99.5 40.5T620-580q0 59-40.5 99.5T480-440Zm0 360q-83 0-156-31.5T197-197q-54-54-85.5-127T80-480q0-83 31.5-156T197-763q54-54 127-85.5T480-880q83 0 156 31.5T763-763q54 54 85.5 127T880-480q0 83-31.5 156T763-197q-54 54-127 85.5T480-80Zm0-80q53 0 100-15.5t86-44.5q-39-29-86-44.5T480-280q-53 0-100 15.5T294-220q39 29 86 44.5T480-160Zm0-360q26 0 43-17t17-43q0-26-17-43t-43-17q-26 0-43 17t-17 43q0 26 17 43t43 17Zm0-60Zm0 360Z" fill="#00aa44"/></svg>',
        'settings_page' => 'userspn_options',
        'desc' => __('User management and registration forms.', 'pn-tasks-manager'),
      ],
      'pn-tasks-manager' => [
        'name' => 'PN Tasks Manager',
        'file' => 'pn-tasks-manager/pn-tasks-manager.php',
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="m438-240 226-226-58-58-169 169-84-84-57 57 142 142ZM240-80q-33 0-56.5-23.5T160-160v-640q0-33 23.5-56.5T240-880h320l240 240v480q0 33-23.5 56.5T720-80H240Zm280-520v-200H240v640h480v-440H520ZM240-800v200-200 640-640Z" fill="#552200"/></svg>',
        'settings_page' => 'pn_tasks_manager_options',
        'desc' => __('Bookings, appointments and team tasks.', 'pn-tasks-manager'),
      ],
      'pn-cookies-manager' => [
        'name' => 'PN Cookies Manager',
        'file' => 'pn-cookies-manager/pn-cookies-manager.php',
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M480-80Q397-80 324-111.5 251-143 197-197 143-251 111.5-324 80-397 80-480q0-75 29-147 29-72 81-128.5 52-56.5 125-91 73-34.5 160-34.5 21 0 43 2 22 2 45 7-9 45 6 85 15 40 45 66.5 30 26.5 71.5 36.5 41.5 10 85.5-5-26 59 7.5 113 33.5 54 99.5 56 1 11 1.5 20.5.5 9.5.5 20.5 0 82-31.5 154.5-31.5 72.5-85.5 127-54 54.5-127 86Q563-80 480-80Zm-60-480q25 0 42.5-17.5Q480-595 480-620q0-25-17.5-42.5T420-680q-25 0-42.5 17.5T360-620q0 25 17.5 42.5T420-560Zm-80 200q25 0 42.5-17.5Q400-395 400-420q0-25-17.5-42.5T340-480q-25 0-42.5 17.5T280-420q0 25 17.5 42.5T340-360Zm260 40q17 0 28.5-11.5Q640-343 640-360q0-17-11.5-28.5T600-400q-17 0-28.5 11.5T560-360q0 17 11.5 28.5T600-320ZM480-160q122 0 216.5-84 94.5-84 103.5-214-50-22-78.5-60-28.5-38-38.5-85-77-11-132-66-55-55-68-132-80-2-140.5 29-60.5 31-101 79.5-40.5 48.5-61 105.5-20.5 57-20.5 107 0 133 93.5 226.5T480-160Zm0-324Z" fill="#803300"/></svg>',
        'settings_page' => 'pn_cookies_manager_options',
        'desc' => __('Cookie consent and GDPR compliance.', 'pn-tasks-manager'),
      ],
      'pn-learning-manager' => [
        'name' => 'PN Learning Manager',
        'file' => 'pn-learning-manager/pn-learning-manager.php',
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82zM12 3 1 9l11 6 9-4.91V17h2V9L12 3z" fill="#16ecff"/></svg>',
        'settings_page' => 'pn-learning-manager-options',
        'desc' => __('LMS: online courses, quizzes and certificates.', 'pn-tasks-manager'),
      ],
    ];
    $pn_recommended = ['mailpn', 'userspn'];
    if (!function_exists('get_plugins')) {
      require_once ABSPATH . 'wp-admin/includes/plugin.php';
    }
    $pn_installed = get_plugins();
    $pn_rp_badge = 0;
    foreach ($pn_recommended as $pn_s) {
      if (isset($pn_family[$pn_s]) && !isset($pn_installed[$pn_family[$pn_s]['file']])) {
        $pn_rp_badge++;
      }
    }
    ?>

    <!-- Sticky settings footer bar -->
    <div id="pn-tasks-manager-settings-footer" class="pn-tasks-manager-settings-footer">
      <div class="pn-tasks-manager-settings-footer-inner">
        <div class="pn-tasks-manager-settings-footer-left">
          <span class="pn-tasks-manager-settings-footer-plugin-name">PN Tasks Manager</span>
          <span class="pn-tasks-manager-settings-footer-version">v<?php echo esc_html(PN_TASKS_MANAGER_VERSION); ?></span>
          <a class="pn-tasks-manager-settings-footer-link" href="<?php echo esc_url(admin_url('admin.php?page=pn_tasks_manager_options&pn_tasks_manager_tutorial=1')); ?>"><?php esc_html_e('Replay tutorial', 'pn-tasks-manager'); ?></a>
          <a class="pn-tasks-manager-settings-footer-link pn-tasks-manager-settings-footer-icon-btn pn-tasks-manager-tooltip" href="https://padresenlanube.com/plugins/pn-tasks-manager/" target="_blank" rel="noopener noreferrer" title="<?php esc_attr_e('Documentation', 'pn-tasks-manager'); ?>" aria-label="<?php esc_attr_e('Documentation', 'pn-tasks-manager'); ?>"><span class="material-icons-outlined" aria-hidden="true">menu_book</span></a>
          <a class="pn-tasks-manager-settings-footer-link pn-tasks-manager-settings-footer-icon-btn pn-tasks-manager-tooltip" href="https://wordpress.org/support/plugin/pn-tasks-manager/" target="_blank" rel="noopener noreferrer" title="<?php esc_attr_e('Support', 'pn-tasks-manager'); ?>" aria-label="<?php esc_attr_e('Support', 'pn-tasks-manager'); ?>"><span class="material-icons-outlined" aria-hidden="true">support_agent</span></a>
        </div>
        <div class="pn-tasks-manager-settings-footer-right">
          <button type="button" id="pn-tasks-manager-settings-recommended"
            class="pn-tasks-manager-settings-footer-icon-btn pn-tasks-manager-rp-btn pn-tasks-manager-tooltip"
            title="<?php esc_attr_e('Recommended plugins', 'pn-tasks-manager'); ?>" aria-label="<?php esc_attr_e('Recommended plugins', 'pn-tasks-manager'); ?>">
            <span class="material-icons-outlined">extension</span>
            
            <?php if ($pn_rp_badge > 0): ?>
              <span class="pn-tasks-manager-rp-badge"><?php echo (int) $pn_rp_badge; ?></span>
            <?php endif; ?>
          </button>
          <input type="file" id="pn-tasks-manager-settings-import-file" class="pn-tasks-manager-settings-hidden-input"
            accept=".json" aria-label="<?php esc_attr_e('Import settings file', 'pn-tasks-manager'); ?>">
          <button type="button" id="pn-tasks-manager-settings-import"
            class="pn-tasks-manager-settings-footer-icon-btn pn-tasks-manager-tooltip"
            title="<?php esc_attr_e('Import settings', 'pn-tasks-manager'); ?>" aria-label="<?php esc_attr_e('Import settings', 'pn-tasks-manager'); ?>">
            <span class="material-icons-outlined">file_upload</span>
          </button>
          <button type="button" id="pn-tasks-manager-settings-export"
            class="pn-tasks-manager-settings-footer-icon-btn pn-tasks-manager-tooltip"
            title="<?php esc_attr_e('Export settings', 'pn-tasks-manager'); ?>" aria-label="<?php esc_attr_e('Export settings', 'pn-tasks-manager'); ?>">
            <span class="material-icons-outlined">file_download</span>
          </button>
          <?php PN_TASKS_MANAGER_Data::pn_tasks_manager_loader(); ?>
          <button type="button" id="pn-tasks-manager-settings-save" class="pn-tasks-manager-btn pn-tasks-manager-btn-mini">
            <?php esc_html_e('Save', 'pn-tasks-manager'); ?>
          </button>
        </div>
      </div>
    </div>

    <!-- Recommended plugins popup -->
    <div class="pn-tasks-manager-popup-overlay pn-tasks-manager-display-none-soft"></div>
    <div id="pn-tasks-manager-recommended-plugins"
      class="pn-tasks-manager-popup pn-tasks-manager-popup-size-medium pn-tasks-manager-display-none-soft">
      <div class="pn-tasks-manager-popup-content" role="dialog" aria-modal="true" aria-labelledby="pn-tasks-manager-recommended-plugins-title">
        <div class="pn-tasks-manager-popup-header">
          <div class="pn-tasks-manager-popup-title">
            <h3 id="pn-tasks-manager-recommended-plugins-title"><?php esc_html_e('Recommended Plugins', 'pn-tasks-manager'); ?></h3>
            <p><?php esc_html_e('Enhance your workflow with these companion plugins.', 'pn-tasks-manager'); ?></p>
          </div>
          <button type="button" class="pn-tasks-manager-popup-close-wrapper" aria-label="<?php esc_attr_e('Close', 'pn-tasks-manager'); ?>" title="<?php esc_attr_e('Close', 'pn-tasks-manager'); ?>"><i class="material-icons-outlined" aria-hidden="true">close</i></button>
        </div>
        <div class="pn-tasks-manager-popup-body">
        <div class="pn-tasks-manager-rp-list">
          <?php foreach ($pn_family as $pn_slug => $pn_pl):
            $pn_is_installed = isset($pn_installed[$pn_pl['file']]);
            $pn_is_active = $pn_is_installed && is_plugin_active($pn_pl['file']);
            $pn_is_rec = in_array($pn_slug, $pn_recommended, true);
            ?>
            <div class="pn-tasks-manager-rp-card" data-slug="<?php echo esc_attr($pn_slug); ?>">
              <div class="pn-tasks-manager-rp-icon"><?php echo wp_kses($pn_pl['icon'], ['svg' => ['xmlns' => [], 'viewbox' => [], 'viewBox' => []], 'path' => ['d' => [], 'fill' => []]]); ?></div>
              <div class="pn-tasks-manager-rp-info">
                <div class="pn-tasks-manager-rp-name">
                  <?php echo esc_html($pn_pl['name']); ?>
                  <?php if ($pn_is_rec): ?>
                    <span class="pn-tasks-manager-rp-recommended"><?php esc_html_e('Recommended', 'pn-tasks-manager'); ?></span>
                  <?php endif; ?>
                </div>
                <div class="pn-tasks-manager-rp-desc"><?php echo esc_html($pn_pl['desc']); ?></div>
              </div>
              <div class="pn-tasks-manager-rp-action">
                <?php if ($pn_is_active): ?>
                  <span class="pn-tasks-manager-rp-active-badge"><?php esc_html_e('Active', 'pn-tasks-manager'); ?></span>
                <?php elseif ($pn_is_installed): ?>
                  <button type="button"
                    class="pn-tasks-manager-btn pn-tasks-manager-btn-mini pn-tasks-manager-btn-transparent pn-tasks-manager-rp-activate"
                    data-slug="<?php echo esc_attr($pn_slug); ?>"><?php esc_html_e('Activate', 'pn-tasks-manager'); ?></button>
                <?php else: ?>
                  <button type="button"
                    class="pn-tasks-manager-btn pn-tasks-manager-btn-mini pn-tasks-manager-btn-transparent pn-tasks-manager-rp-install"
                    data-slug="<?php echo esc_attr($pn_slug); ?>"><?php esc_html_e('Install', 'pn-tasks-manager'); ?></button>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
        </div>
      </div>
    </div>

    <?php
    wp_enqueue_style('pn-tasks-manager-popups', PN_TASKS_MANAGER_URL . 'assets/css/pn-tasks-manager-popups.css', [], (defined('PN_TASKS_MANAGER_DIR') && file_exists(PN_TASKS_MANAGER_DIR . 'assets/css/pn-tasks-manager-popups.css') ? filemtime(PN_TASKS_MANAGER_DIR . 'assets/css/pn-tasks-manager-popups.css') : PN_TASKS_MANAGER_VERSION));
    wp_enqueue_script('pn-tasks-manager-popups', PN_TASKS_MANAGER_URL . 'assets/js/pn-tasks-manager-popups.js', ['jquery'], (defined('PN_TASKS_MANAGER_DIR') && file_exists(PN_TASKS_MANAGER_DIR . 'assets/js/pn-tasks-manager-popups.js') ? filemtime(PN_TASKS_MANAGER_DIR . 'assets/js/pn-tasks-manager-popups.js') : PN_TASKS_MANAGER_VERSION), true);
    wp_localize_script('pn-tasks-manager-popups', 'pnTasksManagerPopups', ['close' => __('Close', 'pn-tasks-manager')]);

    wp_enqueue_style('pn-tasks-manager-tooltips', PN_TASKS_MANAGER_URL . 'assets/css/pn-tasks-manager-tooltips.css', [], PN_TASKS_MANAGER_VERSION);
    wp_enqueue_script('pn-tasks-manager-tooltips', PN_TASKS_MANAGER_URL . 'assets/js/pn-tasks-manager-tooltips.js', ['jquery'], PN_TASKS_MANAGER_VERSION, true);

    // Enqueue booking settings visual interface
    wp_enqueue_style('pn-tasks-manager-booking-settings', PN_TASKS_MANAGER_URL . 'assets/css/admin/pn-tasks-manager-booking-settings.css', [], PN_TASKS_MANAGER_VERSION);
    wp_enqueue_script('pn-tasks-manager-booking-settings', PN_TASKS_MANAGER_URL . 'assets/js/admin/pn-tasks-manager-booking-settings.js', ['jquery'], PN_TASKS_MANAGER_VERSION, true);

    wp_enqueue_script(
      'pn-tasks-manager-settings-footer',
      PN_TASKS_MANAGER_URL . 'assets/js/admin/pn-tasks-manager-settings-footer.js',
      [],
      PN_TASKS_MANAGER_VERSION,
      true
    );

    $pn_rp_settings = [];
    foreach ($pn_family as $pn_slug => $pn_pl) {
      $pn_rp_settings[$pn_slug] = admin_url('admin.php?page=' . $pn_pl['settings_page']);
    }

    wp_localize_script('pn-tasks-manager-settings-footer', 'pnTasksManagerSettingsFooter', [
      'ajaxUrl' => admin_url('admin-ajax.php'),
      'nonce' => wp_create_nonce('pn-tasks-manager-nonce'),
      'settingsPages' => $pn_rp_settings,
      'i18n' => [
        'confirmImport' => __('This will overwrite your current settings. Continue?', 'pn-tasks-manager'),
        'importSuccess' => __('Settings imported successfully. Reloading...', 'pn-tasks-manager'),
        'importError' => __('Error importing settings. Please check the file and try again.', 'pn-tasks-manager'),
        'invalidFile' => __('Invalid JSON file.', 'pn-tasks-manager'),
        'exportError' => __('Error exporting settings. Please try again.', 'pn-tasks-manager'),
        'saveError' => __('An error has occurred. Please try again in a few minutes.', 'pn-tasks-manager'),
        'savedSuccessfully' => __('Changes saved successfully!', 'pn-tasks-manager'),
        'installing' => __('Installing...', 'pn-tasks-manager'),
        'activating' => __('Activating...', 'pn-tasks-manager'),
        'installError' => __('Error installing plugin. Please try again.', 'pn-tasks-manager'),
        'activateError' => __('Error activating plugin. Please try again.', 'pn-tasks-manager'),
        'active' => __('Active', 'pn-tasks-manager'),
        'activate' => __('Activate', 'pn-tasks-manager'),
      ],
    ]);

    wp_localize_script('pn-tasks-manager-booking-settings', 'pnTasksManagerBookingSettings', [
      'ajaxUrl' => admin_url('admin-ajax.php'),
      'nonce' => wp_create_nonce('pn-tasks-manager-nonce'),
      'i18n' => [
        'day' => __('Day', 'pn-tasks-manager'),
        'enabled' => __('Enabled', 'pn-tasks-manager'),
        'timeSlots' => __('Time Slots', 'pn-tasks-manager'),
        'addTimeSlot' => __('Add Time Slot', 'pn-tasks-manager'),
        'monday' => __('Monday', 'pn-tasks-manager'),
        'tuesday' => __('Tuesday', 'pn-tasks-manager'),
        'wednesday' => __('Wednesday', 'pn-tasks-manager'),
        'thursday' => __('Thursday', 'pn-tasks-manager'),
        'friday' => __('Friday', 'pn-tasks-manager'),
        'saturday' => __('Saturday', 'pn-tasks-manager'),
        'sunday' => __('Sunday', 'pn-tasks-manager'),
        'noHolidays' => __('No holidays configured. Click "Add Holiday" to create one or use the import button below.', 'pn-tasks-manager'),
        'addHoliday' => __('Add Holiday', 'pn-tasks-manager'),
        'holidayName' => __('Holiday name', 'pn-tasks-manager'),
        'imported' => __('Imported', 'pn-tasks-manager'),
        'importing' => __('Importing...', 'pn-tasks-manager'),
        'importHolidays' => __('Import Holidays from API', 'pn-tasks-manager'),
        'importSuccess' => __('Holidays imported successfully!', 'pn-tasks-manager'),
        'importError' => __('Error importing holidays. Please try again.', 'pn-tasks-manager'),
      ],
    ]);

    // Tutorial Onboarding
    PN_TASKS_MANAGER_Tutorial::enqueue_assets();
    PN_TASKS_MANAGER_Tutorial::render();
  ?>
  <?php
  }

  public function pn_tasks_manager_activated_plugin($plugin)
  {
    if ($plugin == 'pn-tasks-manager/pn-tasks-manager.php') {
      if (get_option('pn_tasks_manager_pages_taskpn') && get_option('pn_tasks_manager_url_main')) {
        if (!get_transient('pn_tasks_manager_just_activated') && !defined('DOING_AJAX')) {
          set_transient('pn_tasks_manager_just_activated', true, 30);
        }
      }
    }
  }

  public function pn_tasks_manager_check_activation()
  {
    // Only run in admin and not during AJAX requests
    if (!is_admin() || defined('DOING_AJAX')) {
      return;
    }

    // Check if we're already in the redirection process
    if (get_option('pn_tasks_manager_redirecting')) {
      delete_option('pn_tasks_manager_redirecting');
      return;
    }

    if (get_transient('pn_tasks_manager_just_activated')) {
      $target_url = admin_url('admin.php?page=pn_tasks_manager_options');

      if ($target_url) {
        // Mark that we're in the redirection process
        update_option('pn_tasks_manager_redirecting', true);

        // Remove the transient
        delete_transient('pn_tasks_manager_just_activated');

        // Redirect and exit
        wp_safe_redirect(esc_url($target_url));
        exit;
      }
    }
  }

  /**
   * Empty-state call to action on the Tasks / Appointments list screens:
   * when there is nothing yet, point straight at creating the first one.
   */
  public function pn_tasks_manager_empty_state_notice()
  {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || !in_array($screen->id, ['edit-pn_tasks_task', 'edit-pn_tasks_appointment'], true)) {
      return;
    }
    $post_type = ($screen->id === 'edit-pn_tasks_task') ? 'pn_tasks_task' : 'pn_tasks_appointment';
    if (!current_user_can('edit_' . $post_type)) {
      return;
    }
    $counts = wp_count_posts($post_type);
    $total = 0;
    foreach ((array) $counts as $status => $count) {
      if (!in_array($status, ['trash', 'auto-draft'], true)) {
        $total += (int) $count;
      }
    }
    if ($total > 0) {
      return;
    }
    $is_task = ($post_type === 'pn_tasks_task');
    ?>
    <div class="notice notice-info">
      <p>
        <strong><?php echo esc_html($is_task ? __('No tasks yet.', 'pn-tasks-manager') : __('No appointments yet.', 'pn-tasks-manager')); ?></strong>
        <?php echo esc_html($is_task
          ? __('Create your first task, assign it to your team and track it on the calendar.', 'pn-tasks-manager')
          : __('Create your first appointment, or share your booking page so visitors can book online.', 'pn-tasks-manager')); ?>
        <a class="button button-primary" href="<?php echo esc_url(admin_url('post-new.php?post_type=' . $post_type)); ?>">
          <?php echo esc_html($is_task ? __('Create your first task', 'pn-tasks-manager') : __('Create your first appointment', 'pn-tasks-manager')); ?>
        </a>
      </p>
    </div>
    <?php
  }

  /**
   * Adds the Settings link to the plugin list
   */
  public function pn_tasks_manager_plugin_action_links($links)
  {
    $settings_link = '<a href="admin.php?page=pn_tasks_manager_options">' . esc_html__('Settings', 'pn-tasks-manager') . '</a>';
    array_unshift($links, $settings_link);

    return $links;
  }
}