<?php
/**
 * Tutorial Onboarding Manager.
 *
 * This class handles the interactive tutorial/onboarding experience for new users.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    PN_TASKS_MANAGER
 * @subpackage pn-tasks-manager/includes
 * @author     Padres en la Nube
 */
class PN_TASKS_MANAGER_Tutorial
{
  /**
   * Check if tutorial should be displayed
   *
   * @return bool
   */
  public static function should_display()
  {
    // Always show when explicitly replayed from the settings footer link,
    // even if the tutorial was already completed or skipped.
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display flag.
    if (isset($_GET['pn_tasks_manager_tutorial']) && sanitize_text_field(wp_unslash($_GET['pn_tasks_manager_tutorial'])) === '1') {
      return true;
    }
    // Migrate legacy installs: if the old completion flag exists but the new
    // setting has never been saved, initialise it so the tutorial stays off.
    if (get_option('pn_tasks_manager_tutorial_completed', false) && get_option('pn_tasks_manager_show_tutorial', null) === null) {
      update_option('pn_tasks_manager_show_tutorial', '');
    }

    return get_option('pn_tasks_manager_show_tutorial', 'on') === 'on';
  }

  /**
   * Enqueue tutorial assets
   */
  public static function enqueue_assets()
  {
    if (!self::should_display()) {
      return;
    }

    wp_enqueue_style(
      'pn-tasks-manager-tutorial',
      PN_TASKS_MANAGER_URL . 'assets/css/admin/pn-tasks-manager-tutorial.css',
      [],
      PN_TASKS_MANAGER_VERSION
    );

    wp_enqueue_script(
      'pn-tasks-manager-tutorial',
      PN_TASKS_MANAGER_URL . 'assets/js/admin/pn-tasks-manager-tutorial.js',
      ['jquery'],
      PN_TASKS_MANAGER_VERSION,
      true
    );

    wp_localize_script('pn-tasks-manager-tutorial', 'pnTasksManagerTutorial', [
      'ajaxUrl' => admin_url('admin-ajax.php'),
      'nonce' => wp_create_nonce('pn-tasks-manager-nonce'),
      'i18n' => [
        'skipConfirm' => __('Are you sure you want to skip the tutorial? You can replay it any time from the settings footer.', 'pn-tasks-manager'),
      ],
    ]);
  }

  /**
   * Render tutorial HTML
   */
  public static function render()
  {
    if (!self::should_display()) {
      return;
    }
    ?>
    <!-- Tutorial Onboarding Overlay -->
    <div id="pn-tasks-manager-tutorial-overlay" class="pn-tasks-manager-tutorial-overlay">
      <div class="pn-tasks-manager-tutorial-spotlight"></div>
      <div class="pn-tasks-manager-tutorial-box">
        <?php self::render_step_welcome(); ?>
        <?php self::render_step_pages(); ?>
        <?php self::render_step_appointments(); ?>
        <?php self::render_step_system(); ?>
        <?php self::render_step_finish(); ?>
      </div>
    </div>
    <?php
  }

  /**
   * Render Step 1: Welcome
   */
  private static function render_step_welcome()
  {
    ?>
    <div class="pn-tasks-manager-tutorial-step" data-step="1" data-target=".pn-tasks-manager-options">
      <div class="pn-tasks-manager-tutorial-header">
        <h2><?php esc_html_e('Welcome to PN Tasks Manager', 'pn-tasks-manager'); ?></h2>
        <button type="button" class="pn-tasks-manager-tutorial-skip" title="<?php esc_attr_e('Skip tutorial', 'pn-tasks-manager'); ?>" aria-label="<?php esc_attr_e('Skip tutorial', 'pn-tasks-manager'); ?>">
          <i class="material-icons-outlined">close</i>
        </button>
      </div>
      <div class="pn-tasks-manager-tutorial-content">
        <p><?php esc_html_e('Let us guide you through the main features of this powerful task and appointment management plugin.', 'pn-tasks-manager'); ?></p>
        <ul class="pn-tasks-manager-tutorial-features">
          <li><i class="material-icons-outlined">check_circle</i> <?php esc_html_e('Task management and collaboration', 'pn-tasks-manager'); ?></li>
          <li><i class="material-icons-outlined">check_circle</i> <?php esc_html_e('Appointment booking system with calendar', 'pn-tasks-manager'); ?></li>
          <li><i class="material-icons-outlined">check_circle</i> <?php esc_html_e('Email notifications and reminders', 'pn-tasks-manager'); ?></li>
          <li><i class="material-icons-outlined">check_circle</i> <?php esc_html_e('Customizable colors and pages', 'pn-tasks-manager'); ?></li>
          <li><i class="material-icons-outlined">check_circle</i> <?php esc_html_e('WhatsApp reminders, video calls and booking waitlist', 'pn-tasks-manager'); ?></li>
          <li><i class="material-icons-outlined">check_circle</i> <?php esc_html_e('Multi-calendar support with per-professional owner assignment', 'pn-tasks-manager'); ?></li>
          <li><i class="material-icons-outlined">check_circle</i> <?php esc_html_e('External calendar sync (Google, Outlook, iCloud, CalDAV)', 'pn-tasks-manager'); ?></li>
          <li><i class="material-icons-outlined">check_circle</i> <?php esc_html_e('Pre-session intake forms for therapy/coaching workflows', 'pn-tasks-manager'); ?></li>
          <li><i class="material-icons-outlined">check_circle</i> <?php esc_html_e('WooCommerce session packs with credits', 'pn-tasks-manager'); ?></li>
          <li><i class="material-icons-outlined">check_circle</i> <?php esc_html_e('Subtasks, recurring tasks and WooCommerce paid bookings', 'pn-tasks-manager'); ?></li>
        </ul>
      </div>
      <div class="pn-tasks-manager-tutorial-footer">
        <?php self::render_progress(1, 5); ?>
        <button type="button" class="pn-tasks-manager-btn pn-tasks-manager-btn-mini pn-tasks-manager-tutorial-next">
          <?php esc_html_e('Get Started', 'pn-tasks-manager'); ?> 
        </button>
      </div>
    </div>
    <?php
  }

  /**
   * Render Step 2: Pages Configuration
   */
  private static function render_step_pages()
  {
    ?>
    <div class="pn-tasks-manager-tutorial-step" data-step="2" data-target="#pn_tasks_manager_pages_section_start">
      <div class="pn-tasks-manager-tutorial-header">
        <h2><?php esc_html_e('Configure Your Pages', 'pn-tasks-manager'); ?></h2>
        <button type="button" class="pn-tasks-manager-tutorial-skip" title="<?php esc_attr_e('Skip tutorial', 'pn-tasks-manager'); ?>" aria-label="<?php esc_attr_e('Skip tutorial', 'pn-tasks-manager'); ?>">
          <i class="material-icons-outlined">close</i>
        </button>
      </div>
      <div class="pn-tasks-manager-tutorial-content">
        <p><?php esc_html_e('Create or link pages for your task list, calendar, and booking interface.', 'pn-tasks-manager'); ?></p>
        <p class="pn-tasks-manager-tutorial-tip">
          <i class="material-icons-outlined">lightbulb</i>
          <span>
            <strong><?php esc_html_e('Tip:', 'pn-tasks-manager'); ?></strong>
            <?php esc_html_e('The plugin will automatically detect existing pages with the required shortcodes.', 'pn-tasks-manager'); ?>
          </span>
        </p>
      </div>
      <div class="pn-tasks-manager-tutorial-footer">
        <?php self::render_progress(2, 5); ?>
        <?php self::render_navigation(); ?>
      </div>
    </div>
    <?php
  }

  /**
   * Render Step 3: Appointment Booking
   */
  private static function render_step_appointments()
  {
    ?>
    <div class="pn-tasks-manager-tutorial-step" data-step="3" data-target="#pn_tasks_manager_booking_section_start">
      <div class="pn-tasks-manager-tutorial-header">
        <h2><?php esc_html_e('Appointment Booking', 'pn-tasks-manager'); ?></h2>
        <button type="button" class="pn-tasks-manager-tutorial-skip" title="<?php esc_attr_e('Skip tutorial', 'pn-tasks-manager'); ?>" aria-label="<?php esc_attr_e('Skip tutorial', 'pn-tasks-manager'); ?>">
          <i class="material-icons-outlined">close</i>
        </button>
      </div>
      <div class="pn-tasks-manager-tutorial-content">
        <p><?php esc_html_e('Set up your appointment booking system with customizable time slots, duration, breaks, and holidays.', 'pn-tasks-manager'); ?></p>
        <ul class="pn-tasks-manager-tutorial-features">
          <li><i class="material-icons-outlined">schedule</i> <?php esc_html_e('Configure availability hours by day', 'pn-tasks-manager'); ?></li>
          <li><i class="material-icons-outlined">language</i> <?php esc_html_e('Timezone selector with automatic detection', 'pn-tasks-manager'); ?></li>
          <li><i class="material-icons-outlined">admin_panel_settings</i> <?php esc_html_e('Admin mode toggle on the booking calendar', 'pn-tasks-manager'); ?></li>
          <li><i class="material-icons-outlined">event_busy</i> <?php esc_html_e('Import holidays automatically from API', 'pn-tasks-manager'); ?></li>
          <li><i class="material-icons-outlined">email</i> <?php esc_html_e('Send automatic email notifications', 'pn-tasks-manager'); ?></li>
          <li><i class="material-icons-outlined">sync</i> <?php esc_html_e('Per-calendar personal calendar sync', 'pn-tasks-manager'); ?></li>
          <li><i class="material-icons-outlined">rule</i> <?php esc_html_e('Booking rules: buffers, minimum notice, maximum advance', 'pn-tasks-manager'); ?></li>
          <li><i class="material-icons-outlined">videocam</i> <?php esc_html_e('Video-call links and WhatsApp reminders', 'pn-tasks-manager'); ?></li>
          <li><i class="material-icons-outlined">shopping_cart</i> <?php esc_html_e('Paid bookings with WooCommerce product selector', 'pn-tasks-manager'); ?></li>
        </ul>
      </div>
      <div class="pn-tasks-manager-tutorial-footer">
        <?php self::render_progress(3, 5); ?>
        <?php self::render_navigation(); ?>
      </div>
    </div>
    <?php
  }

  /**
   * Render Step 4: System Configuration
   */
  private static function render_step_system()
  {
    ?>
    <div class="pn-tasks-manager-tutorial-step" data-step="4" data-target="#pn_tasks_manager_system_section_start">
      <div class="pn-tasks-manager-tutorial-header">
        <h2><?php esc_html_e('System Configuration', 'pn-tasks-manager'); ?></h2>
        <button type="button" class="pn-tasks-manager-tutorial-skip" title="<?php esc_attr_e('Skip tutorial', 'pn-tasks-manager'); ?>" aria-label="<?php esc_attr_e('Skip tutorial', 'pn-tasks-manager'); ?>">
          <i class="material-icons-outlined">close</i>
        </button>
      </div>
      <div class="pn-tasks-manager-tutorial-content">
        <p><?php esc_html_e('Customize the plugin appearance with colors and configure user roles for task management.', 'pn-tasks-manager'); ?></p>
        <p class="pn-tasks-manager-tutorial-tip">
          <i class="material-icons-outlined">palette</i>
          <span>
            <strong><?php esc_html_e('Color customization:', 'pn-tasks-manager'); ?></strong>
            <?php esc_html_e('Adjust primary and alternate colors to match your brand.', 'pn-tasks-manager'); ?>
          </span>
        </p>
      </div>
      <div class="pn-tasks-manager-tutorial-footer">
        <?php self::render_progress(4, 5); ?>
        <?php self::render_navigation(); ?>
      </div>
    </div>
    <?php
  }

  /**
   * Render Step 5: Finish
   */
  private static function render_step_finish()
  {
    ?>
    <div class="pn-tasks-manager-tutorial-step" data-step="5" data-target=".pn-tasks-manager-settings-footer">
      <div class="pn-tasks-manager-tutorial-header">
        <h2><?php esc_html_e('You\'re All Set!', 'pn-tasks-manager'); ?></h2>
      </div>
      <div class="pn-tasks-manager-tutorial-content">
        <p><?php esc_html_e('You now know the basics of PN Tasks Manager. Start by creating your first page or configuring your appointment settings.', 'pn-tasks-manager'); ?></p>
        <p class="pn-tasks-manager-tutorial-tip">
          <i class="material-icons-outlined">help_outline</i>
          <span>
            <strong><?php esc_html_e('Need help?', 'pn-tasks-manager'); ?></strong>
            <?php esc_html_e('Check our documentation or use the tooltips throughout the interface for guidance.', 'pn-tasks-manager'); ?>
          </span>
        </p>
        <p>
          <a href="https://padresenlanube.com/plugins/pn-tasks-manager/" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Documentation', 'pn-tasks-manager'); ?></a>
          &middot;
          <a href="https://wordpress.org/support/plugin/pn-tasks-manager/" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Support', 'pn-tasks-manager'); ?></a>
          &middot;
          <?php esc_html_e('You can replay this tutorial any time from the settings footer.', 'pn-tasks-manager'); ?>
        </p>
      </div>
      <div class="pn-tasks-manager-tutorial-footer">
        <?php self::render_progress(5, 5); ?>
        <div class="pn-tasks-manager-tutorial-navigation">
          <button type="button" class="pn-tasks-manager-btn pn-tasks-manager-btn-mini pn-tasks-manager-btn-transparent pn-tasks-manager-tutorial-prev">
             <?php esc_html_e('Back', 'pn-tasks-manager'); ?>
          </button>
          <button type="button" class="pn-tasks-manager-btn pn-tasks-manager-btn-mini pn-tasks-manager-tutorial-finish">
            <?php esc_html_e('Finish Tutorial', 'pn-tasks-manager'); ?> 
          </button>
        </div>
      </div>
    </div>
    <?php
  }

  /**
   * Render progress indicator
   *
   * @param int $current Current step number
   * @param int $total Total number of steps
   */
  private static function render_progress($current, $total)
  {
    $percentage = ($current / $total) * 100;
    ?>
    <div class="pn-tasks-manager-tutorial-progress">
      <span class="pn-tasks-manager-tutorial-progress-text">
        <?php /* translators: 1: Current step, 2: Total steps */ echo esc_html(sprintf(__('Step %1$d of %2$d', 'pn-tasks-manager'), $current, $total)); ?>
      </span>
      <div class="pn-tasks-manager-tutorial-progress-bar">
        <div class="pn-tasks-manager-tutorial-progress-fill" style="width: <?php echo esc_attr($percentage); ?>%;"></div>
      <div class="pn-tasks-manager-tutorial-progress-bar">
        <div class="pn-tasks-manager-tutorial-progress-fill" style="width: <?php echo esc_attr($percentage); ?>%;"></div>
      </div>
    </div>
    <?php
  }

  /**
   * Render navigation buttons (back/next)
   */
  private static function render_navigation()
  {
    ?>
    <div class="pn-tasks-manager-tutorial-navigation">
      <button type="button" class="pn-tasks-manager-btn pn-tasks-manager-btn-mini pn-tasks-manager-btn-transparent pn-tasks-manager-tutorial-prev">
         <?php esc_html_e('Back', 'pn-tasks-manager'); ?>
      </button>
      <button type="button" class="pn-tasks-manager-btn pn-tasks-manager-btn-mini pn-tasks-manager-tutorial-next">
        <?php esc_html_e('Next', 'pn-tasks-manager'); ?> 
      </button>
    </div>
    <?php
  }

  /**
   * Mark tutorial as completed or skipped
   *
   * @param bool $completed Whether tutorial was completed (true) or skipped (false)
   */
  public static function mark_completed($completed = true)
  {
    update_option('pn_tasks_manager_tutorial_completed', $completed ? 'completed' : 'skipped');
  }

  /**
   * Reset tutorial (for testing or re-showing)
   */
  public static function reset()
  {
    delete_option('pn_tasks_manager_tutorial_completed');
  }
}
