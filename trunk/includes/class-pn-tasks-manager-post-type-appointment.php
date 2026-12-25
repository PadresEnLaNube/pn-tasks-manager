<?php
/**
 * Appointment custom post type.
 *
 * This class defines Appointment options, menus and templates.
 *
 * @link       padresenlanube.com/
 * @since      1.0.13
 * @package    PN_TASKS_MANAGER
 * @subpackage pn-tasks-manager/includes
 * @author     Padres en la Nube
 */
class PN_TASKS_MANAGER_Post_Type_Appointment {
	/**
	 * Constructor - Register hooks.
	 */
	public function __construct() {
		// Register hooks for custom columns and filters
		add_filter('manage_pn_tasks_appointment_posts_columns', [$this, 'pn_tasks_manager_appointment_custom_columns']);
		add_action('manage_pn_tasks_appointment_posts_custom_column', [$this, 'pn_tasks_manager_appointment_custom_column_content'], 10, 2);
		add_filter('manage_edit-pn_tasks_appointment_sortable_columns', [$this, 'pn_tasks_manager_appointment_sortable_columns']);
		add_action('pre_get_posts', [$this, 'pn_tasks_manager_appointment_orderby']);
		add_action('restrict_manage_posts', [$this, 'pn_tasks_manager_appointment_filters']);
		add_action('parse_query', [$this, 'pn_tasks_manager_appointment_parse_query']);
	}

	/**
	 * Register the Appointment custom post type.
	 *
	 * @since    1.0.13
	 */
	public function pn_tasks_manager_appointment_register_post_type() {
		$labels = [
			'name'                  => __('Appointments', 'pn-tasks-manager'),
			'singular_name'         => __('Appointment', 'pn-tasks-manager'),
			'menu_name'             => __('Appointments', 'pn-tasks-manager'),
			'name_admin_bar'        => __('Appointment', 'pn-tasks-manager'),
			'add_new'               => __('Add New', 'pn-tasks-manager'),
			'add_new_item'          => __('Add New Appointment', 'pn-tasks-manager'),
			'new_item'              => __('New Appointment', 'pn-tasks-manager'),
			'edit_item'             => __('Edit Appointment', 'pn-tasks-manager'),
			'view_item'             => __('View Appointment', 'pn-tasks-manager'),
			'all_items'             => __('All Appointments', 'pn-tasks-manager'),
			'search_items'          => __('Search Appointments', 'pn-tasks-manager'),
			'not_found'             => __('No appointments found.', 'pn-tasks-manager'),
			'not_found_in_trash'    => __('No appointments found in Trash.', 'pn-tasks-manager'),
		];

		$capabilities = defined('PN_TASKS_MANAGER_ROLE_PN_TASKS_APPOINTMENT_CAPABILITIES')
			? PN_TASKS_MANAGER_ROLE_PN_TASKS_APPOINTMENT_CAPABILITIES
			: [
				'edit_post'             => 'edit_pn_tasks_appointment',
				'edit_posts'            => 'edit_pn_tasks_appointment',
				'edit_private_posts'    => 'edit_private_pn_tasks_appointment',
				'edit_published_posts'  => 'edit_published_pn_tasks_appointment',
				'edit_others_posts'     => 'edit_others_pn_tasks_appointment',
				'publish_posts'         => 'publish_pn_tasks_appointment',
				'read_post'             => 'read_pn_tasks_appointment',
				'read_private_posts'    => 'read_private_pn_tasks_appointment',
				'delete_post'           => 'delete_pn_tasks_appointment',
				'delete_posts'          => 'delete_pn_tasks_appointment',
				'delete_private_posts'  => 'delete_private_pn_tasks_appointment',
				'delete_published_posts'=> 'delete_published_pn_tasks_appointment',
				'delete_others_posts'   => 'delete_others_pn_tasks_appointment',
			];

		$args = [
			'labels'              => $labels,
			'public'              => false,
			'publicly_queryable'  => false,
			'show_ui'             => true,
			'show_in_menu'        => 'pn_tasks_manager_options',
			'query_var'           => false,
			'rewrite'             => false,
			'capability_type'     => 'post',
			'capabilities'        => $capabilities,
			'has_archive'         => false,
			'hierarchical'        => false,
			'menu_position'       => null,
			'menu_icon'           => 'dashicons-calendar',
			'supports'            => ['title', 'editor'],
			'show_in_rest'        => false,
		];

		register_post_type('pn_tasks_appointment', $args);
	}

	/**
	 * Add meta boxes for appointments.
	 *
	 * @since    1.0.13
	 */
	public function pn_tasks_manager_appointment_add_meta_box() {
		add_meta_box(
			'pn_tasks_manager_appointment_details',
			__('Appointment Details', 'pn-tasks-manager'),
			[$this, 'pn_tasks_manager_appointment_meta_box_callback'],
			'pn_tasks_appointment',
			'normal',
			'high'
		);
	}

	/**
	 * Render the appointment meta box.
	 *
	 * @since    1.0.13
	 */
	public function pn_tasks_manager_appointment_meta_box_callback($post) {
		wp_nonce_field('pn_tasks_manager_appointment_save', 'pn_tasks_manager_appointment_nonce');

		$date         = get_post_meta($post->ID, 'pn_tasks_manager_appointment_date', true);
		$start_time   = get_post_meta($post->ID, 'pn_tasks_manager_appointment_start_time', true);
		$end_time     = get_post_meta($post->ID, 'pn_tasks_manager_appointment_end_time', true);
		$duration     = get_post_meta($post->ID, 'pn_tasks_manager_appointment_duration', true);
		$user_email   = get_post_meta($post->ID, 'pn_tasks_manager_appointment_user_email', true);
		$user_name    = get_post_meta($post->ID, 'pn_tasks_manager_appointment_user_name', true);
		$user_phone   = get_post_meta($post->ID, 'pn_tasks_manager_appointment_user_phone', true);
		$status       = get_post_meta($post->ID, 'pn_tasks_manager_appointment_status', true);
		?>
		<div class="pn-tasks-manager-appointment-fields">
			<p>
				<label for="pn_tasks_manager_appointment_date"><strong><?php esc_html_e('Date:', 'pn-tasks-manager'); ?></strong></label><br>
				<input type="date" id="pn_tasks_manager_appointment_date" name="pn_tasks_manager_appointment_date" value="<?php echo esc_attr($date); ?>" class="widefat">
			</p>

			<p>
				<label for="pn_tasks_manager_appointment_start_time"><strong><?php esc_html_e('Start Time:', 'pn-tasks-manager'); ?></strong></label><br>
				<input type="time" id="pn_tasks_manager_appointment_start_time" name="pn_tasks_manager_appointment_start_time" value="<?php echo esc_attr($start_time); ?>" class="widefat">
			</p>

			<p>
				<label for="pn_tasks_manager_appointment_end_time"><strong><?php esc_html_e('End Time:', 'pn-tasks-manager'); ?></strong></label><br>
				<input type="time" id="pn_tasks_manager_appointment_end_time" name="pn_tasks_manager_appointment_end_time" value="<?php echo esc_attr($end_time); ?>" class="widefat">
			</p>

			<p>
				<label for="pn_tasks_manager_appointment_duration"><strong><?php esc_html_e('Duration (minutes):', 'pn-tasks-manager'); ?></strong></label><br>
				<input type="number" id="pn_tasks_manager_appointment_duration" name="pn_tasks_manager_appointment_duration" value="<?php echo esc_attr($duration); ?>" min="0" class="widefat">
			</p>

			<p>
				<label for="pn_tasks_manager_appointment_user_name"><strong><?php esc_html_e('User Name:', 'pn-tasks-manager'); ?></strong></label><br>
				<input type="text" id="pn_tasks_manager_appointment_user_name" name="pn_tasks_manager_appointment_user_name" value="<?php echo esc_attr($user_name); ?>" class="widefat">
			</p>

			<p>
				<label for="pn_tasks_manager_appointment_user_email"><strong><?php esc_html_e('User Email:', 'pn-tasks-manager'); ?></strong></label><br>
				<input type="email" id="pn_tasks_manager_appointment_user_email" name="pn_tasks_manager_appointment_user_email" value="<?php echo esc_attr($user_email); ?>" class="widefat">
			</p>

			<p>
				<label for="pn_tasks_manager_appointment_user_phone"><strong><?php esc_html_e('User Phone:', 'pn-tasks-manager'); ?></strong></label><br>
				<input type="text" id="pn_tasks_manager_appointment_user_phone" name="pn_tasks_manager_appointment_user_phone" value="<?php echo esc_attr($user_phone); ?>" class="widefat">
			</p>

			<p>
				<label for="pn_tasks_manager_appointment_status"><strong><?php esc_html_e('Status:', 'pn-tasks-manager'); ?></strong></label><br>
				<select id="pn_tasks_manager_appointment_status" name="pn_tasks_manager_appointment_status" class="widefat">
					<option value="pending" <?php selected($status, 'pending'); ?>><?php esc_html_e('Pending', 'pn-tasks-manager'); ?></option>
					<option value="payment_pending" <?php selected($status, 'payment_pending'); ?>><?php esc_html_e('Pending payment', 'pn-tasks-manager'); ?></option>
					<option value="confirmed" <?php selected($status, 'confirmed'); ?>><?php esc_html_e('Confirmed', 'pn-tasks-manager'); ?></option>
					<option value="cancelled" <?php selected($status, 'cancelled'); ?>><?php esc_html_e('Cancelled', 'pn-tasks-manager'); ?></option>
				</select>
			</p>
		</div>
		<?php
	}

	/**
	 * Save appointment metadata when post is saved.
	 *
	 * @since    1.0.13
	 */
	public function pn_tasks_manager_appointment_save_post($post_id, $post, $update) {
		// Security checks
		if (!isset($_POST['pn_tasks_manager_appointment_nonce'])) {
			return;
		}

		if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['pn_tasks_manager_appointment_nonce'])), 'pn_tasks_manager_appointment_save')) {
			return;
		}

		if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
			return;
		}

		if (!current_user_can('edit_post', $post_id)) {
			return;
		}

		// Read the previous status before overwriting it, otherwise
		// the pending -> confirmed / -> cancelled transitions below
		// can never be detected.
		$old_status = get_post_meta($post_id, 'pn_tasks_manager_appointment_status', true);

		// Save metadata
		$fields = [
			'pn_tasks_manager_appointment_date',
			'pn_tasks_manager_appointment_start_time',
			'pn_tasks_manager_appointment_end_time',
			'pn_tasks_manager_appointment_duration',
			'pn_tasks_manager_appointment_user_email',
			'pn_tasks_manager_appointment_user_name',
			'pn_tasks_manager_appointment_user_phone',
			'pn_tasks_manager_appointment_status',
		];

		foreach ($fields as $field) {
			if (isset($_POST[$field])) {
				update_post_meta($post_id, $field, sanitize_text_field(wp_unslash($_POST[$field])));
			}
		}

		// Handle status change to cancelled
		$new_status = isset($_POST['pn_tasks_manager_appointment_status']) ? sanitize_text_field(wp_unslash($_POST['pn_tasks_manager_appointment_status'])) : '';

		if ($old_status !== 'cancelled' && $new_status === 'cancelled') {
			// Trigger cancellation email
			if (class_exists('PN_TASKS_MANAGER_Email_Service')) {
				PN_TASKS_MANAGER_Email_Service::pn_tasks_manager_send_cancellation_email($post_id);
			}

			// Unschedule reminder
			if (class_exists('PN_TASKS_MANAGER_Appointment_Reminders')) {
				PN_TASKS_MANAGER_Appointment_Reminders::pn_tasks_manager_unschedule_reminder($post_id);
			}
		}

		// Handle status change from pending to confirmed (approval)
		if ($old_status === 'pending' && $new_status === 'confirmed') {
			// Send user confirmation email on approval
			if (class_exists('PN_TASKS_MANAGER_Email_Service')) {
				PN_TASKS_MANAGER_Email_Service::pn_tasks_manager_send_approval_email($post_id);
			}

			// Schedule reminder
			if (class_exists('PN_TASKS_MANAGER_Appointment_Reminders')) {
				PN_TASKS_MANAGER_Appointment_Reminders::pn_tasks_manager_schedule_reminder_24h($post_id);
			}
		}
	}

	/**
	 * Get appointment fields for forms.
	 *
	 * @since    1.0.13
	 */
	public static function pn_tasks_manager_appointment_get_fields($appointment_id = 0) {
		$fields = [];

		$fields['pn_tasks_manager_appointment_date'] = [
			'id'          => 'pn_tasks_manager_appointment_date',
			'class'       => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
			'input'       => 'input',
			'type'        => 'date',
			'required'    => true,
			'label'       => __('Appointment Date', 'pn-tasks-manager'),
			'placeholder' => __('Select date', 'pn-tasks-manager'),
		];

		$fields['pn_tasks_manager_appointment_start_time'] = [
			'id'          => 'pn_tasks_manager_appointment_start_time',
			'class'       => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
			'input'       => 'input',
			'type'        => 'time',
			'required'    => true,
			'label'       => __('Start Time', 'pn-tasks-manager'),
			'placeholder' => __('Select time', 'pn-tasks-manager'),
		];

		$fields['pn_tasks_manager_appointment_user_name'] = [
			'id'          => 'pn_tasks_manager_appointment_user_name',
			'class'       => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
			'input'       => 'input',
			'type'        => 'text',
			'required'    => true,
			'label'       => __('Your Name', 'pn-tasks-manager'),
			'placeholder' => __('John Doe', 'pn-tasks-manager'),
		];

		$fields['pn_tasks_manager_appointment_user_email'] = [
			'id'          => 'pn_tasks_manager_appointment_user_email',
			'class'       => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
			'input'       => 'input',
			'type'        => 'email',
			'required'    => true,
			'label'       => __('Your Email', 'pn-tasks-manager'),
			'placeholder' => __('john@example.com', 'pn-tasks-manager'),
		];

		$fields['pn_tasks_manager_appointment_user_phone'] = [
			'id'          => 'pn_tasks_manager_appointment_user_phone',
			'class'       => 'pn-tasks-manager-input pn-tasks-manager-width-100-percent',
			'input'       => 'input',
			'type'        => 'tel',
			'required'    => false,
			'label'       => __('Your Phone', 'pn-tasks-manager'),
			'placeholder' => __('+1 234 567 8900', 'pn-tasks-manager'),
		];

		return apply_filters('pn_tasks_manager_appointment_fields', $fields, $appointment_id);
	}

	/**
	 * Add custom columns to appointments list in admin.
	 *
	 * @since    1.0.13
	 */
	public function pn_tasks_manager_appointment_custom_columns($columns) {
		// Remove default columns we don't need
		unset($columns['date']);

		// Define new columns
		$new_columns = [
			'cb' => $columns['cb'],
			'title' => __('Title', 'pn-tasks-manager'),
			'appointment_date' => __('Date', 'pn-tasks-manager'),
			'appointment_time' => __('Time', 'pn-tasks-manager'),
			'appointment_user' => __('User', 'pn-tasks-manager'),
			'appointment_contact' => __('Contact', 'pn-tasks-manager'),
			'appointment_duration' => __('Duration', 'pn-tasks-manager'),
			'appointment_status' => __('Status', 'pn-tasks-manager'),
		];

		return $new_columns;
	}

	/**
	 * Populate custom columns with data.
	 *
	 * @since    1.0.13
	 */
	public function pn_tasks_manager_appointment_custom_column_content($column, $post_id) {
		switch ($column) {
			case 'appointment_date':
				$date = get_post_meta($post_id, 'pn_tasks_manager_appointment_date', true);
				if ($date) {
					$formatted_date = date_i18n(get_option('date_format'), strtotime($date));
					$today = wp_date('Y-m-d');
					$tomorrow = gmdate('Y-m-d', strtotime(wp_date('Y-m-d') . ' +1 day'));

					// Add visual indicator for today/tomorrow
					if ($date === $today) {
						echo '<strong style="color: #d63638;">' . esc_html($formatted_date) . ' (' . esc_html__('Today', 'pn-tasks-manager') . ')</strong>';
					} elseif ($date === $tomorrow) {
						echo '<strong style="color: #dba617;">' . esc_html($formatted_date) . ' (' . esc_html__('Tomorrow', 'pn-tasks-manager') . ')</strong>';
					} elseif (strtotime($date) < strtotime($today)) {
						echo '<span style="color: #999;">' . esc_html($formatted_date) . '</span>';
					} else {
						echo esc_html($formatted_date);
					}
				} else {
					echo '—';
				}
				break;

			case 'appointment_time':
				$start_time = get_post_meta($post_id, 'pn_tasks_manager_appointment_start_time', true);
				$end_time = get_post_meta($post_id, 'pn_tasks_manager_appointment_end_time', true);
				if ($start_time) {
					echo esc_html($start_time);
					if ($end_time) {
						echo ' - ' . esc_html($end_time);
					}
				} else {
					echo '—';
				}
				break;

			case 'appointment_user':
				$user_name = get_post_meta($post_id, 'pn_tasks_manager_appointment_user_name', true);
				if ($user_name) {
					echo '<strong>' . esc_html($user_name) . '</strong>';
				} else {
					echo '—';
				}
				break;

			case 'appointment_contact':
				$user_email = get_post_meta($post_id, 'pn_tasks_manager_appointment_user_email', true);
				$user_phone = get_post_meta($post_id, 'pn_tasks_manager_appointment_user_phone', true);

				if ($user_email) {
					echo '<a href="mailto:' . esc_attr($user_email) . '">' . esc_html($user_email) . '</a>';
				}
				if ($user_phone) {
					if ($user_email) {
						echo '<br>';
					}
					echo '<a href="tel:' . esc_attr($user_phone) . '">' . esc_html($user_phone) . '</a>';
				}
				if (!$user_email && !$user_phone) {
					echo '—';
				}
				break;

			case 'appointment_duration':
				$duration = get_post_meta($post_id, 'pn_tasks_manager_appointment_duration', true);
				if ($duration) {
					echo esc_html($duration) . ' ' . esc_html__('min', 'pn-tasks-manager');
				} else {
					echo '—';
				}
				break;

			case 'appointment_status':
				$status = get_post_meta($post_id, 'pn_tasks_manager_appointment_status', true);
				if ($status === 'pending') {
					echo '<span class="dashicons dashicons-clock" style="color: #dba617;"></span> ';
					echo '<strong style="color: #dba617;">' . esc_html__('Pending', 'pn-tasks-manager') . '</strong>';
				} elseif ($status === 'payment_pending') {
					echo '<span class="dashicons dashicons-cart" style="color: #dba617;"></span> ';
					echo '<strong style="color: #dba617;">' . esc_html__('Pending payment', 'pn-tasks-manager') . '</strong>';
				} elseif ($status === 'confirmed') {
					echo '<span class="dashicons dashicons-yes-alt" style="color: #00a32a;"></span> ';
					echo '<strong style="color: #00a32a;">' . esc_html__('Confirmed', 'pn-tasks-manager') . '</strong>';
				} elseif ($status === 'cancelled') {
					echo '<span class="dashicons dashicons-dismiss" style="color: #d63638;"></span> ';
					echo '<span style="color: #999;">' . esc_html__('Cancelled', 'pn-tasks-manager') . '</span>';
				} else {
					echo '—';
				}
				break;
		}
	}

	/**
	 * Make custom columns sortable.
	 *
	 * @since    1.0.13
	 */
	public function pn_tasks_manager_appointment_sortable_columns($columns) {
		$columns['appointment_date'] = 'appointment_date';
		$columns['appointment_time'] = 'appointment_time';
		$columns['appointment_user'] = 'appointment_user';
		$columns['appointment_status'] = 'appointment_status';

		return $columns;
	}

	/**
	 * Handle sorting for custom columns.
	 *
	 * @since    1.0.13
	 */
	public function pn_tasks_manager_appointment_orderby($query) {
		if (!is_admin() || !$query->is_main_query()) {
			return;
		}

		$orderby = $query->get('orderby');

		switch ($orderby) {
			case 'appointment_date':
				$query->set('meta_key', 'pn_tasks_manager_appointment_date');
				$query->set('orderby', 'meta_value');
				break;

			case 'appointment_time':
				$query->set('meta_key', 'pn_tasks_manager_appointment_start_time');
				$query->set('orderby', 'meta_value');
				break;

			case 'appointment_user':
				$query->set('meta_key', 'pn_tasks_manager_appointment_user_name');
				$query->set('orderby', 'meta_value');
				break;

			case 'appointment_status':
				$query->set('meta_key', 'pn_tasks_manager_appointment_status');
				$query->set('orderby', 'meta_value');
				break;
		}
	}

	/**
	 * Add filters dropdown to appointments list.
	 *
	 * @since    1.0.13
	 */
	public function pn_tasks_manager_appointment_filters() {
		global $typenow;

		if ($typenow !== 'pn_tasks_appointment') {
			return;
		}

		// Status filter
		$status = isset($_GET['appointment_status']) ? sanitize_text_field(wp_unslash($_GET['appointment_status'])) : '';
		?>
		<select name="appointment_status" aria-label="<?php esc_attr_e('Filter by appointment status', 'pn-tasks-manager'); ?>">
			<option value=""><?php esc_html_e('All Statuses', 'pn-tasks-manager'); ?></option>
			<option value="pending" <?php selected($status, 'pending'); ?>><?php esc_html_e('Pending', 'pn-tasks-manager'); ?></option>
			<option value="confirmed" <?php selected($status, 'confirmed'); ?>><?php esc_html_e('Confirmed', 'pn-tasks-manager'); ?></option>
			<option value="cancelled" <?php selected($status, 'cancelled'); ?>><?php esc_html_e('Cancelled', 'pn-tasks-manager'); ?></option>
		</select>
		<?php

		// Date filter
		$date_filter = isset($_GET['appointment_date_filter']) ? sanitize_text_field(wp_unslash($_GET['appointment_date_filter'])) : '';
		?>
		<select name="appointment_date_filter" aria-label="<?php esc_attr_e('Filter by appointment date', 'pn-tasks-manager'); ?>">
			<option value=""><?php esc_html_e('All Dates', 'pn-tasks-manager'); ?></option>
			<option value="today" <?php selected($date_filter, 'today'); ?>><?php esc_html_e('Today', 'pn-tasks-manager'); ?></option>
			<option value="tomorrow" <?php selected($date_filter, 'tomorrow'); ?>><?php esc_html_e('Tomorrow', 'pn-tasks-manager'); ?></option>
			<option value="this_week" <?php selected($date_filter, 'this_week'); ?>><?php esc_html_e('This Week', 'pn-tasks-manager'); ?></option>
			<option value="next_week" <?php selected($date_filter, 'next_week'); ?>><?php esc_html_e('Next Week', 'pn-tasks-manager'); ?></option>
			<option value="this_month" <?php selected($date_filter, 'this_month'); ?>><?php esc_html_e('This Month', 'pn-tasks-manager'); ?></option>
			<option value="past" <?php selected($date_filter, 'past'); ?>><?php esc_html_e('Past Appointments', 'pn-tasks-manager'); ?></option>
			<option value="upcoming" <?php selected($date_filter, 'upcoming'); ?>><?php esc_html_e('Upcoming', 'pn-tasks-manager'); ?></option>
		</select>
		<?php
	}

	/**
	 * Apply filters to appointments query.
	 *
	 * @since    1.0.13
	 */
	public function pn_tasks_manager_appointment_parse_query($query) {
		global $pagenow, $typenow;

		if ($pagenow !== 'edit.php' || $typenow !== 'pn_tasks_appointment' || !is_admin()) {
			return;
		}

		$meta_query = [];

		// Status filter
		if (isset($_GET['appointment_status']) && !empty($_GET['appointment_status'])) {
			$meta_query[] = [
				'key' => 'pn_tasks_manager_appointment_status',
				'value' => sanitize_text_field(wp_unslash($_GET['appointment_status'])),
				'compare' => '=',
			];
		}

		// Date filter
		if (isset($_GET['appointment_date_filter']) && !empty($_GET['appointment_date_filter'])) {
			$date_filter = sanitize_text_field(wp_unslash($_GET['appointment_date_filter']));
			$today = wp_date('Y-m-d');

			switch ($date_filter) {
				case 'today':
					$meta_query[] = [
						'key' => 'pn_tasks_manager_appointment_date',
						'value' => $today,
						'compare' => '=',
					];
					break;

				case 'tomorrow':
					$tomorrow = gmdate('Y-m-d', strtotime(wp_date('Y-m-d') . ' +1 day'));
					$meta_query[] = [
						'key' => 'pn_tasks_manager_appointment_date',
						'value' => $tomorrow,
						'compare' => '=',
					];
					break;

				case 'this_week':
					$start_of_week = gmdate('Y-m-d', strtotime('monday this week', strtotime(wp_date('Y-m-d'))));
					$end_of_week = gmdate('Y-m-d', strtotime('sunday this week', strtotime(wp_date('Y-m-d'))));
					$meta_query[] = [
						'key' => 'pn_tasks_manager_appointment_date',
						'value' => [$start_of_week, $end_of_week],
						'compare' => 'BETWEEN',
						'type' => 'DATE',
					];
					break;

				case 'next_week':
					$start_of_next_week = gmdate('Y-m-d', strtotime('monday next week', strtotime(wp_date('Y-m-d'))));
					$end_of_next_week = gmdate('Y-m-d', strtotime('sunday next week', strtotime(wp_date('Y-m-d'))));
					$meta_query[] = [
						'key' => 'pn_tasks_manager_appointment_date',
						'value' => [$start_of_next_week, $end_of_next_week],
						'compare' => 'BETWEEN',
						'type' => 'DATE',
					];
					break;

				case 'this_month':
					$start_of_month = wp_date('Y-m-01');
					$end_of_month = wp_date('Y-m-t');
					$meta_query[] = [
						'key' => 'pn_tasks_manager_appointment_date',
						'value' => [$start_of_month, $end_of_month],
						'compare' => 'BETWEEN',
						'type' => 'DATE',
					];
					break;

				case 'past':
					$meta_query[] = [
						'key' => 'pn_tasks_manager_appointment_date',
						'value' => $today,
						'compare' => '<',
						'type' => 'DATE',
					];
					break;

				case 'upcoming':
					$meta_query[] = [
						'key' => 'pn_tasks_manager_appointment_date',
						'value' => $today,
						'compare' => '>=',
						'type' => 'DATE',
					];
					break;
			}
		}

		if (!empty($meta_query)) {
			$query->set('meta_query', $meta_query);
		}
	}
}
