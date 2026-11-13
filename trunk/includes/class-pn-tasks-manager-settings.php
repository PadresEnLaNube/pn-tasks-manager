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
        'days' => __('Days ahead', 'pn-tasks-manager'),
        'months' => __('Complete months', 'pn-tasks-manager'),
      ],
      'label' => __('Calendar display mode', 'pn-tasks-manager'),
      'description' => __('Choose how to display the booking calendar: by specific days ahead or by complete months.', 'pn-tasks-manager'),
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
      'label' => __('Number of days/months to show', 'pn-tasks-manager'),
      'placeholder' => '3',
      'description' => __('If "Days ahead": enter days (1-365). If "Complete months": enter months (1-12). The calendar will show complete months starting from the current month.', 'pn-tasks-manager'),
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

    $pn_tasks_manager_options['pn_tasks_manager_booking_section_end'] = [
      'id' => 'pn_tasks_manager_booking_section_end',
      'section' => 'end',
    ];

    $pn_tasks_manager_options['pn_tasks_manager_system_section_start'] = [
      'id' => 'pn_tasks_manager_system_section_start',
      'section' => 'start',
      'label' => __('System', 'pn-tasks-manager'),
    ];

    $pn_tasks_manager_options['pn_tasks_manager_show_banner'] = [
      'id' => 'pn_tasks_manager_show_banner',
      'class' => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'label' => __('Show settings banner image', 'pn-tasks-manager'),
      'description' => __('Show the banner image at the top of the settings page.', 'pn-tasks-manager'),
      'default' => 'on',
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
    add_menu_page(
      esc_html__('PN Tasks Manager', 'pn-tasks-manager'),
      esc_html__('PN Tasks Manager', 'pn-tasks-manager'),
      'administrator',
      'pn_tasks_manager_options',
      [$this, 'pn_tasks_manager_options'],
      esc_url(PN_TASKS_MANAGER_URL . 'assets/media/pn-tasks-manager-menu-icon.svg')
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

  public function pn_tasks_manager_options()
  {
    ?>
    <div
      class="pn-tasks-manager-options pn-tasks-manager-max-width-1000 pn-tasks-manager-margin-auto pn-tasks-manager-mt-50 pn-tasks-manager-mb-50">
      <?php if (get_option('pn_tasks_manager_show_banner', 'on') === 'on'): ?>
      <div class="pn-tasks-manager-banner-wrapper">
        <img src="<?php echo esc_url(PN_TASKS_MANAGER_URL . 'assets/media/banner-1544x500.png'); ?>"
          alt="<?php esc_html_e('Plugin main Banner', 'pn-tasks-manager'); ?>"
          title="<?php esc_html_e('Plugin main Banner', 'pn-tasks-manager'); ?>"
          class="pn-tasks-manager-width-100-percent pn-tasks-manager-border-radius-20 pn-tasks-manager-mb-30">
        <button type="button" id="pn-tasks-manager-banner-hide-btn" class="pn-tasks-manager-banner-hide-btn pn-tasks-manager-tooltip" title="<?php esc_attr_e('Hide image', 'pn-tasks-manager'); ?>">
          <i class="material-icons-outlined">close</i>
        </button>
      </div>
      <?php endif; ?>
      <h1 class="pn-tasks-manager-mb-30"><?php esc_html_e('PN Tasks Manager Settings', 'pn-tasks-manager'); ?></h1>
      <div class="pn-tasks-manager-options-fields pn-tasks-manager-mb-30 pn-tasks-manager-settings-pb-80">
        <form action="" method="post" id="pn-tasks-manager-form-setting"
          class="pn-tasks-manager-form pn-tasks-manager-p-30">
          <?php
          $options = self::pn_tasks_manager_get_options();

          foreach ($options as $pn_tasks_manager_option) {
            // Use full width for specific fields inside subsections
            $full_width_fields = ['pn_tasks_manager_booking_timeslots', 'pn_tasks_manager_booking_holidays'];
            $width = (isset($pn_tasks_manager_option['id']) && in_array($pn_tasks_manager_option['id'], $full_width_fields)) ? 'full' : 'half';
            PN_TASKS_MANAGER_Forms::pn_tasks_manager_input_wrapper_builder($pn_tasks_manager_option, 'option', 0, 0, $width);
          }
          ?>
          <input type="submit" name="pn_tasks_manager_submit" id="pn_tasks_manager_submit"
            class="pn-tasks-manager-settings-hidden-submit" data-pn-tasks-manager-type="option"
            value="<?php esc_attr_e('Save options', 'pn-tasks-manager'); ?>">
        </form>
      </div>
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
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 840 720"><path d="m558-240-170-170 56-56 114 114 226-226 56 56zM400-680 720-880H80zm0 80-320-200v400h206l80 80H80Q47-320 23.5-343.5 0-367 0-400V-880Q0-913 23.5-936.5 47-960 80-960h640q33 0 56.5 23.5 23.5 23.5 23.5 56.5v174l-80 80v-174zm0 0zm0-80zm0 80z" fill="#ffcc00"/></svg>',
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
      'pn-cookies-manager' => [
        'name' => 'PN Cookies Manager',
        'file' => 'pn-cookies-manager/pn-cookies-manager.php',
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M480-80Q397-80 324-111.5 251-143 197-197 143-251 111.5-324 80-397 80-480q0-75 29-147 29-72 81-128.5 52-56.5 125-91 73-34.5 160-34.5 21 0 43 2 22 2 45 7-9 45 6 85 15 40 45 66.5 30 26.5 71.5 36.5 41.5 10 85.5-5-26 59 7.5 113 33.5 54 99.5 56 1 11 1.5 20.5.5 9.5.5 20.5 0 82-31.5 154.5-31.5 72.5-85.5 127-54 54.5-127 86Q563-80 480-80Zm-60-480q25 0 42.5-17.5Q480-595 480-620q0-25-17.5-42.5T420-680q-25 0-42.5 17.5T360-620q0 25 17.5 42.5T420-560Zm-80 200q25 0 42.5-17.5Q400-395 400-420q0-25-17.5-42.5T340-480q-25 0-42.5 17.5T280-420q0 25 17.5 42.5T340-360Zm260 40q17 0 28.5-11.5Q640-343 640-360q0-17-11.5-28.5T600-400q-17 0-28.5 11.5T560-360q0 17 11.5 28.5T600-320ZM480-160q122 0 216.5-84 94.5-84 103.5-214-50-22-78.5-60-28.5-38-38.5-85-77-11-132-66-55-55-68-132-80-2-140.5 29-60.5 31-101 79.5-40.5 48.5-61 105.5-20.5 57-20.5 107 0 133 93.5 226.5T480-160Zm0-324Z" fill="#803300"/></svg>',
        'settings_page' => 'pn_cookies_manager_options',
        'desc' => __('Cookie consent and GDPR compliance.', 'pn-tasks-manager'),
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
          <span class="pn-tasks-manager-settings-footer-plugin-name">Tasks Manager - PN</span>
          <span class="pn-tasks-manager-settings-footer-version">v<?php echo esc_html(PN_TASKS_MANAGER_VERSION); ?></span>
        </div>
        <div class="pn-tasks-manager-settings-footer-right">
          <button type="button" id="pn-tasks-manager-settings-recommended"
            class="pn-tasks-manager-settings-footer-icon-btn pn-tasks-manager-rp-btn pn-tasks-manager-tooltip"
            title="<?php esc_attr_e('Recommended plugins', 'pn-tasks-manager'); ?>">
            <span class="material-icons-outlined">add</span>
            <?php if ($pn_rp_badge > 0): ?>
              <span class="pn-tasks-manager-rp-badge"><?php echo (int) $pn_rp_badge; ?></span>
            <?php endif; ?>
          </button>
          <input type="file" id="pn-tasks-manager-settings-import-file" class="pn-tasks-manager-settings-hidden-input"
            accept=".json">
          <button type="button" id="pn-tasks-manager-settings-import"
            class="pn-tasks-manager-settings-footer-icon-btn pn-tasks-manager-tooltip"
            title="<?php esc_attr_e('Import settings', 'pn-tasks-manager'); ?>">
            <span class="material-icons-outlined">file_upload</span>
          </button>
          <button type="button" id="pn-tasks-manager-settings-export"
            class="pn-tasks-manager-settings-footer-icon-btn pn-tasks-manager-tooltip"
            title="<?php esc_attr_e('Export settings', 'pn-tasks-manager'); ?>">
            <span class="material-icons-outlined">file_download</span>
          </button>
          <button type="button" id="pn-tasks-manager-settings-save" class="pn-tasks-manager-btn pn-tasks-manager-btn-mini">
            <?php esc_html_e('Save options', 'pn-tasks-manager'); ?>
          </button>
        </div>
      </div>
    </div>

    <!-- Recommended plugins popup -->
    <div class="pn-tasks-manager-popup-overlay pn-tasks-manager-display-none-soft" style="z-index:1000000;"></div>
    <div id="pn-tasks-manager-recommended-plugins"
      class="pn-tasks-manager-popup pn-tasks-manager-popup-size-medium pn-tasks-manager-display-none-soft"
      style="z-index:1000001;">
      <div class="pn-tasks-manager-popup-content" style="padding:30px;">
        <h3 style="margin:0 0 8px;"><?php esc_html_e('Recommended Plugins', 'pn-tasks-manager'); ?></h3>
        <p style="color:#787c82;margin:0 0 20px;">
          <?php esc_html_e('Enhance your workflow with these companion plugins.', 'pn-tasks-manager'); ?>
        </p>
        <div class="pn-tasks-manager-rp-list">
          <?php foreach ($pn_family as $pn_slug => $pn_pl):
            $pn_is_installed = isset($pn_installed[$pn_pl['file']]);
            $pn_is_active = $pn_is_installed && is_plugin_active($pn_pl['file']);
            $pn_is_rec = in_array($pn_slug, $pn_recommended, true);
            ?>
            <div class="pn-tasks-manager-rp-card" data-slug="<?php echo esc_attr($pn_slug); ?>">
              <div class="pn-tasks-manager-rp-icon"><?php echo wp_kses_post($pn_pl['icon']); ?></div>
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

    <?php
    wp_enqueue_style('pn-tasks-manager-popups', PN_TASKS_MANAGER_URL . 'assets/css/pn-tasks-manager-popups.css', [], PN_TASKS_MANAGER_VERSION);
    wp_enqueue_script('pn-tasks-manager-popups', PN_TASKS_MANAGER_URL . 'assets/js/pn-tasks-manager-popups.js', ['jquery'], PN_TASKS_MANAGER_VERSION, true);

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
        'confirmHideBanner' => __('Are you sure you want to hide the banner image? You can re-enable it in System settings.', 'pn-tasks-manager'),
        'confirmImport' => __('This will overwrite your current settings. Continue?', 'pn-tasks-manager'),
        'importSuccess' => __('Settings imported successfully. Reloading...', 'pn-tasks-manager'),
        'importError' => __('Error importing settings.', 'pn-tasks-manager'),
        'invalidFile' => __('Invalid JSON file.', 'pn-tasks-manager'),
        'exportError' => __('Error exporting settings.', 'pn-tasks-manager'),
        'installing' => __('Installing...', 'pn-tasks-manager'),
        'activating' => __('Activating...', 'pn-tasks-manager'),
        'installError' => __('Error installing plugin.', 'pn-tasks-manager'),
        'activateError' => __('Error activating plugin.', 'pn-tasks-manager'),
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
   * Adds the Settings link to the plugin list
   */
  public function pn_tasks_manager_plugin_action_links($links)
  {
    $settings_link = '<a href="admin.php?page=pn_tasks_manager_options">' . esc_html__('Settings', 'pn-tasks-manager') . '</a>';
    array_unshift($links, $settings_link);

    return $links;
  }
}