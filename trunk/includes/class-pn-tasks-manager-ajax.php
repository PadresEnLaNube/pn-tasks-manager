<?php
/**
 * Load the plugin Ajax functions.
 *
 * Load the plugin Ajax functions to be executed in background.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    PN_TASKS_MANAGER
 * @subpackage pn-tasks-manager/includes
 * @author     Padres en la Nube
 */
class PN_TASKS_MANAGER_Ajax
{
          private function pn_tasks_manager_can_manage_appointment($appointment_id = 0) {
            if (current_user_can('manage_options')) return true;
            if ($appointment_id > 0) {
              $owner = (int) get_post_meta($appointment_id, 'pn_tasks_manager_appointment_owner_user_id', true);
              return $owner > 0 && get_current_user_id() === $owner;
            }
            return false;
          }

  /**
   * Load ajax functions.
   *
   * @since    1.0.0
   */
  public function pn_tasks_manager_ajax_server()
  {
    $raw_action = isset($_POST['action']) ? wp_unslash($_POST['action']) : '';
    $posted_action = $raw_action !== '' ? sanitize_text_field($raw_action) : '';
    $raw_ajax_type = isset($_POST['pn_tasks_manager_ajax_type']) ? wp_unslash($_POST['pn_tasks_manager_ajax_type']) : '';
    $sanitized_ajax_type = $raw_ajax_type !== '' ? PN_TASKS_MANAGER_Forms::pn_tasks_manager_sanitizer($raw_ajax_type) : '';

    // Clean any existing output buffers first
    while (ob_get_level() > 0) {
      ob_end_clean();
    }

    // Set proper headers for JSON response BEFORE any output
    if (!headers_sent()) {
      header('Content-Type: application/json; charset=utf-8');
      status_header(200); // Always return 200, errors are in JSON
    }

    // Check if action matches (WordPress requires this)
    if ($posted_action !== 'pn_tasks_manager_ajax') {
      echo wp_json_encode([
        'error_key' => 'pn_tasks_manager_ajax_action_error',
        'error_content' => esc_html(__('Invalid action.', 'pn-tasks-manager')),
      ]);
      exit;
    }

    if (array_key_exists('pn_tasks_manager_ajax_type', $_POST)) {
      // Always require nonce verification
      if (!array_key_exists('pn_tasks_manager_ajax_nonce', $_POST) || empty($_POST['pn_tasks_manager_ajax_nonce'])) {
        echo wp_json_encode([
          'error_key' => 'pn_tasks_manager_nonce_ajax_error_required',
          'error_content' => esc_html(__('Security check failed: Nonce is required.', 'pn-tasks-manager')),
        ]);

        exit;
      }

      $nonce_value = isset($_POST['pn_tasks_manager_ajax_nonce']) ? sanitize_text_field(wp_unslash($_POST['pn_tasks_manager_ajax_nonce'])) : '';
      $nonce_verified = wp_verify_nonce($nonce_value, 'pn-tasks-manager-nonce');

      if (!$nonce_verified) {
        echo wp_json_encode([
          'error_key' => 'pn_tasks_manager_nonce_ajax_error_invalid',
          'error_content' => esc_html(__('Security check failed: Invalid nonce.', 'pn-tasks-manager')),
        ]);

        exit;
      }

      $pn_tasks_manager_ajax_type = $sanitized_ajax_type;

      $pn_tasks_manager_ajax_keys = !empty($_POST['pn_tasks_manager_ajax_keys']) && isset($_POST['pn_tasks_manager_ajax_keys']) ? array_map(function ($key) {
        return array(
          'id' => sanitize_key($key['id']),
          'node' => sanitize_key($key['node']),
          'type' => sanitize_key($key['type']),
          'field_config' => !empty($key['field_config']) ? map_deep($key['field_config'], 'sanitize_text_field') : []
        );
      }, wp_unslash($_POST['pn_tasks_manager_ajax_keys'])) : [];

      $pn_tasks_manager_task_id = !empty($_POST['pn_tasks_manager_task_id']) && isset($_POST['pn_tasks_manager_task_id']) ? PN_TASKS_MANAGER_Forms::pn_tasks_manager_sanitizer(wp_unslash($_POST['pn_tasks_manager_task_id'])) : 0;

      $pn_tasks_manager_key_value = [];

      if (!empty($pn_tasks_manager_ajax_keys)) {
        foreach ($pn_tasks_manager_ajax_keys as $pn_tasks_manager_key) {
          if (strpos((string) $pn_tasks_manager_key['id'], '[]') !== false) {
            $pn_tasks_manager_clear_key = str_replace('[]', '', $pn_tasks_manager_key['id']);
            $pn_tasks_manager_key_value[$pn_tasks_manager_clear_key] = [];

            if (!empty($_POST[$pn_tasks_manager_clear_key]) && isset($_POST[$pn_tasks_manager_clear_key])) {
              $unslashed_array = wp_unslash($_POST[$pn_tasks_manager_clear_key]);
              $sanitized_array = array_map(function ($value) use ($pn_tasks_manager_key) {
                return PN_TASKS_MANAGER_Forms::pn_tasks_manager_sanitizer(
                  $value,
                  $pn_tasks_manager_key['node'],
                  $pn_tasks_manager_key['type'],
                  $pn_tasks_manager_key['field_config']
                );
              }, $unslashed_array);

              // filter empty entries
              $sanitized_array = array_filter($sanitized_array, function ($v) {
                return $v !== '' && $v !== null; });
              // generic normalization: ints if all numeric, unique, reindex
              $all_numeric = !empty($sanitized_array) && count(array_filter($sanitized_array, 'is_numeric')) === count($sanitized_array);
              if ($all_numeric) {
                $sanitized_array = array_map('intval', $sanitized_array);
              }
              $sanitized_array = array_values(array_unique($sanitized_array));
              $pn_tasks_manager_key_value[$pn_tasks_manager_clear_key] = $sanitized_array;
            } else {
              // explicit empty array for multiple fields
              $pn_tasks_manager_key_value[$pn_tasks_manager_clear_key] = [];
            }
          } else {
            $sanitized_key = sanitize_key($pn_tasks_manager_key['id']);
            $pn_tasks_manager_key_id = !empty($_POST[$sanitized_key]) && isset($_POST[$sanitized_key]) ?
              PN_TASKS_MANAGER_Forms::pn_tasks_manager_sanitizer(
                wp_unslash($_POST[$sanitized_key]),
                $pn_tasks_manager_key['node'],
                $pn_tasks_manager_key['type'],
                $pn_tasks_manager_key['field_config']
              ) : '';
            $pn_tasks_manager_key_value[$pn_tasks_manager_key['id']] = $pn_tasks_manager_key_id;
          }
        }
      }

      switch ($pn_tasks_manager_ajax_type) {
        case 'pn_tasks_manager_settings_section_load':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'pn_tasks_manager_settings_section_load_unauthorized', 'error_content' => esc_html__('You are not authorized to perform this action.', 'pn-tasks-manager')]);
            exit();
          }
          $pn_tasks_manager_section_id = isset($_POST['pn_tasks_manager_section_id']) ? sanitize_text_field(wp_unslash($_POST['pn_tasks_manager_section_id'])) : '';
          $pn_tasks_manager_settings_obj = new PN_TASKS_MANAGER_Settings();
          $pn_tasks_manager_all_options = $pn_tasks_manager_settings_obj->pn_tasks_manager_get_options();
          $pn_tasks_manager_section_html = PN_TASKS_MANAGER_Forms::pn_tasks_manager_render_settings_section($pn_tasks_manager_all_options, $pn_tasks_manager_section_id);
          if ($pn_tasks_manager_section_html === null) {
            echo wp_json_encode(['error_key' => 'pn_tasks_manager_settings_section_not_found', 'error_content' => esc_html__('The requested settings section could not be found.', 'pn-tasks-manager')]);
            exit();
          }
          echo wp_json_encode([
            'error_key' => '',
            'html' => $pn_tasks_manager_section_html,
          ]);
          exit();
        case 'pn_tasks_manager_assign_role':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode([
              'success' => false,
              'message' => esc_html(__('You do not have permission to manage user roles.', 'pn-tasks-manager')),
            ]);
            exit;
          }

          $role_nonce = !empty($_POST['pn_tasks_manager_role_nonce']) ? sanitize_text_field(wp_unslash($_POST['pn_tasks_manager_role_nonce'])) : '';
          if (!wp_verify_nonce($role_nonce, 'pn-tasks-manager-role-assignment')) {
            echo wp_json_encode([
              'success' => false,
              'message' => esc_html(__('Security check failed for role assignment.', 'pn-tasks-manager')),
            ]);
            exit;
          }

          $user_ids = !empty($_POST['user_ids']) ? array_map('intval', (array) $_POST['user_ids']) : [];
          $role = !empty($_POST['role']) ? sanitize_text_field(wp_unslash($_POST['role'])) : '';
          $action_type = !empty($_POST['action_type']) ? sanitize_text_field(wp_unslash($_POST['action_type'])) : '';

          $plugin_roles = ['pn_tasks_manager_role_manager'];
          if (!in_array($role, $plugin_roles)) {
            echo wp_json_encode([
              'success' => false,
              'message' => esc_html(__('Invalid role specified.', 'pn-tasks-manager')),
            ]);
            exit;
          }

          $role_labels = ['pn_tasks_manager_role_manager' => __('PN Tasks Manager', 'pn-tasks-manager')];

          // Ensure role exists in WordPress
          if (!get_role($role)) {
            add_role($role, $role_labels[$role], ['read' => true]);
          }

          $processed = 0;
          foreach ($user_ids as $uid) {
            $user = get_userdata($uid);
            if (!$user)
              continue;
            if ($action_type === 'assign') {
              $user->add_role($role);
            } else {
              $user->remove_role($role);
            }
            $processed++;
          }

          $label = $role_labels[$role];
          if ($action_type === 'assign') {
            /* translators: 1: Role label, 2: Number of users */
            $message = sprintf(__('%1$s role assigned to %2$d user(s) successfully.', 'pn-tasks-manager'), $label, $processed);
          } else {
            /* translators: 1: Role label, 2: Number of users */
            $message = sprintf(__('%1$s role removed from %2$d user(s) successfully.', 'pn-tasks-manager'), $label, $processed);
          }

          echo wp_json_encode([
            'success' => true,
            'message' => esc_html($message),
          ]);
          exit;
          break;
        case 'pn_tasks_manager_task_toggle_completed':
          if (!is_user_logged_in()) {
            echo wp_json_encode([
              'error_key' => 'not_logged_in',
              'error_content' => esc_html(__('You must be logged in to update a task.', 'pn-tasks-manager')),
            ]);
            exit;
          }

          $task_id = intval($pn_tasks_manager_task_id);
          $task = get_post($task_id);
          if (!$task || $task->post_type !== 'pn_tasks_task') {
            echo wp_json_encode([
              'error_key' => 'invalid_task',
              'error_content' => esc_html(__('Invalid task.', 'pn-tasks-manager')),
            ]);
            exit;
          }

          $task_class = new PN_TASKS_MANAGER_Post_Type_Task();
          $new = $task_class->pn_tasks_manager_task_toggle_completed($task_id, get_current_user_id());
          echo wp_json_encode([
            'error_key' => '',
            'completed' => $new,
          ]);
          exit;
          break;
        case 'pn_tasks_manager_users_ranking_user_tasks':
          $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
          if (empty($user_id)) {
            echo wp_json_encode([
              'error_key' => 'invalid_user',
              'error_content' => esc_html(__('Invalid user.', 'pn-tasks-manager')),
            ]);
            exit;
          }

          // Fetch completed tasks and filter by ownership
          $query_args = [
            'fields' => 'ids',
            'numberposts' => -1,
            'no_found_rows' => true,
            'post_type' => 'pn_tasks_task',
            'post_status' => 'publish',
            'meta_query' => [
              ['key' => 'pn_tasks_manager_task_completed', 'value' => 'on', 'compare' => '='],
              ['key' => 'pn_tasks_manager_repeated_from', 'compare' => 'NOT EXISTS'],
            ],
          ];

          if (class_exists('Polylang')) {
            $query_args['lang'] = pll_current_language('slug');
          }

          $tasks = get_posts($query_args);

          $items = [];
          $task_class = new PN_TASKS_MANAGER_Post_Type_Task();
          foreach ($tasks as $tid) {
            // Use canonical owners resolver to include author and normalize formats
            $owners = $task_class->pn_tasks_manager_task_owners($tid);
            if (!in_array(intval($user_id), array_map('intval', $owners), true)) {
              continue;
            }

            $hours = floatval(get_post_meta($tid, 'pn_tasks_manager_task_estimated_hours', true));
            $completed_at = get_post_meta($tid, 'pn_tasks_manager_task_completed_at', true);
            if (empty($completed_at)) {
              $p = get_post($tid);
              $completed_at = $p ? $p->post_modified : '';
            }
            $items[] = [
              'title' => get_the_title($tid),
              'hours' => $hours,
              'completed_at' => $completed_at,
              'id' => $tid,
            ];
          }

          // Sort by completion time desc
          usort($items, function ($a, $b) {
            return strtotime($b['completed_at']) <=> strtotime($a['completed_at']);
          });

          ob_start();
          ?>
          <div class="pn-tasks-manager-p-20">
            <h4 class="pn-tasks-manager-mb-20"><?php esc_html_e('Completed tasks', 'pn-tasks-manager'); ?></h4>
            <?php if (empty($items)): ?>
              <p><?php esc_html_e('No completed tasks found for this user.', 'pn-tasks-manager'); ?></p>
            <?php else: ?>
              <ul class="pn-tasks-manager-list-style-none pn-tasks-manager-p-0">
                <?php foreach ($items as $it): ?>
                  <li class="pn-tasks-manager-bordered pn-tasks-manager-border-radius-5 pn-tasks-manager-p-10 pn-tasks-manager-mb-10">
                    <div class="pn-tasks-manager-display-table pn-tasks-manager-width-100-percent">
                      <div class="pn-tasks-manager-display-inline-table pn-tasks-manager-width-30-percent">
                        <strong><?php echo esc_html($it['title']); ?></strong>
                      </div>
                      <div
                        class="pn-tasks-manager-display-inline-table pn-tasks-manager-width-40-percent pn-tasks-manager-text-align-right">
                        <i
                          class="material-icons-outlined pn-tasks-manager-font-size-20 pn-tasks-manager-vertical-align-middle pn-tasks-manager-mr-10">calendar_today</i>
                        <small
                          class="pn-tasks-manager-font-size-small"><?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($it['completed_at']))); ?></small>
                      </div>
                      <div class="pn-tasks-manager-display-inline-table pn-tasks-manager-width-30-percent">
                        <i
                          class="material-icons-outlined pn-tasks-manager-font-size-20 pn-tasks-manager-vertical-align-middle pn-tasks-manager-mr-10">timer</i>
                        <span class="pn-tasks-manager-mr-10"><?php echo esc_html(number_format((float) $it['hours'], 2)); ?>
                          <?php esc_html_e('hours', 'pn-tasks-manager'); ?></span>
                      </div>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </div>
          <?php
          $html = ob_get_clean();
          echo wp_json_encode([
            'error_key' => '',
            'html' => $html,
          ]);
          exit;
          break;
        case 'pn_tasks_manager_task_join':
          if (!is_user_logged_in()) {
            echo wp_json_encode([
              'error_key' => 'not_logged_in',
              'error_content' => esc_html(__('You must be logged in to join a task.', 'pn-tasks-manager')),
            ]);
            exit;
          }

          $task_id = intval($pn_tasks_manager_task_id);
          $task = get_post($task_id);
          if (!$task || $task->post_type !== 'pn_tasks_task' || $task->post_status !== 'publish') {
            echo wp_json_encode([
              'error_key' => 'invalid_task',
              'error_content' => esc_html(__('Invalid task.', 'pn-tasks-manager')),
            ]);
            exit;
          }

          // If set to public_only in shortcode, tasks likely have meta 'pn_tasks_manager_task_public' => 'on'. We do not enforce here strictly.
          $owners = get_post_meta($task_id, 'pn_tasks_manager_task_owners', true);
          $user_id = get_current_user_id();
          if (!is_array($owners)) {
            $owners = empty($owners) ? [] : [intval($owners)];
          }
          if (!in_array($user_id, $owners)) {
            $owners[] = $user_id;
            update_post_meta($task_id, 'pn_tasks_manager_task_owners', array_values(array_unique(array_map('intval', $owners))));
          }

          echo wp_json_encode([
            'error_key' => '',
            'status' => 'joined',
          ]);
          exit;
          break;
        case 'pn_tasks_manager_task_view':
          // Ensure we have proper headers for JSON response
          // Set headers before any output
          if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
            status_header(200);
          }

          if (!empty($pn_tasks_manager_task_id)) {
            // Clean any existing output buffers
            while (ob_get_level() > 0) {
              ob_end_clean();
            }

            try {
              // Clean any existing output buffers first
              while (ob_get_level() > 0) {
                ob_end_clean();
              }

              $plugin_post_type_taskpn = new PN_TASKS_MANAGER_Post_Type_Task();

              // Call pn_tasks_manager_task_view - it uses its own output buffering internally
              $task_html = $plugin_post_type_taskpn->pn_tasks_manager_task_view(intval($pn_tasks_manager_task_id));

              if (!empty($task_html) && strpos($task_html, 'error crítico') === false && strpos($task_html, 'critical error') === false && strpos($task_html, 'Ha habido un error crítico') === false) {
                $response_payload = [
                  'error_key' => '',
                  'html' => $task_html,
                ];

                if (wp_json_encode($response_payload) !== false) {
                  wp_send_json($response_payload);
                } else {
                  echo wp_json_encode([
                    'error_key' => 'pn_tasks_manager_task_view_error',
                    'error_content' => esc_html(__('An error occurred while encoding the response.', 'pn-tasks-manager')),
                  ]);
                }
              } else {
                echo wp_json_encode([
                  'error_key' => 'pn_tasks_manager_task_view_error',
                  'error_content' => esc_html(__('An error occurred while showing the Task.', 'pn-tasks-manager')),
                ]);
              }
            } catch (Exception $e) {
              // Clean any output buffer
              while (ob_get_level() > 0) {
                ob_end_clean();
              }
              echo wp_json_encode([
                'error_key' => 'pn_tasks_manager_task_view_error',
                'error_content' => esc_html(__('An error occurred while showing the Task.', 'pn-tasks-manager')),
              ]);
            } catch (Error $e) {
              // Clean any output buffer
              while (ob_get_level() > 0) {
                ob_end_clean();
              }
              echo wp_json_encode([
                'error_key' => 'pn_tasks_manager_task_view_error',
                'error_content' => esc_html(__('An error occurred while showing the Task.', 'pn-tasks-manager')),
              ]);
            }

            exit;
          } else {
            echo wp_json_encode([
              'error_key' => 'pn_tasks_manager_task_view_error',
              'error_content' => esc_html(__('Task ID is required.', 'pn-tasks-manager')),
            ]);

            exit;
          }
          break;
        case 'pn_tasks_manager_task_edit':
          if (!is_user_logged_in()) {
            echo wp_json_encode([
              'error_key' => 'not_logged_in',
              'error_content' => esc_html(__('You must be logged in to edit a task.', 'pn-tasks-manager')),
            ]);
            exit;
          }

          // Check if the Task exists
          $pn_tasks_manager_task = get_post($pn_tasks_manager_task_id);

          // Check ownership or capability
          if ($pn_tasks_manager_task && $pn_tasks_manager_task->post_author !== get_current_user_id() && !current_user_can('edit_others_posts')) {
            echo wp_json_encode([
              'error_key' => 'pn_tasks_manager_permission_denied',
              'error_content' => esc_html(__('You do not have permission to edit this task.', 'pn-tasks-manager')),
            ]);
            exit;
          }

          if (!empty($pn_tasks_manager_task_id)) {
            $plugin_post_type_taskpn = new PN_TASKS_MANAGER_Post_Type_Task();
            echo wp_json_encode([
              'error_key' => '',
              'html' => $plugin_post_type_taskpn->pn_tasks_manager_task_edit($pn_tasks_manager_task_id),
            ]);

            exit;
          } else {
            echo wp_json_encode([
              'error_key' => 'pn_tasks_manager_task_edit_error',
              'error_content' => esc_html(__('An error occurred while showing the Task.', 'pn-tasks-manager')),
            ]);

            exit;
          }
          break;
        case 'pn_tasks_manager_task_new':
          if (!is_user_logged_in()) {
            echo wp_json_encode([
              'error_key' => 'not_logged_in',
              'error_content' => esc_html(__('You must be logged in to create a new asset.', 'pn-tasks-manager')),
            ]);
            exit;
          }

          $plugin_post_type_taskpn = new PN_TASKS_MANAGER_Post_Type_Task();

          echo wp_json_encode([
            'error_key' => '',
            'html' => $plugin_post_type_taskpn->pn_tasks_manager_task_new($pn_tasks_manager_task_id),
          ]);

          exit;
          break;
        case 'pn_tasks_manager_task_check':
          // Ensure we have proper headers for JSON response
          if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
            status_header(200);
          }

          if (!empty($pn_tasks_manager_task_id)) {
            // Clean any existing output buffers
            while (ob_get_level() > 0) {
              ob_end_clean();
            }

            try {
              $plugin_post_type_taskpn = new PN_TASKS_MANAGER_Post_Type_Task();
              $task_html = $plugin_post_type_taskpn->pn_tasks_manager_task_check(intval($pn_tasks_manager_task_id));

              if (!empty($task_html)) {
                $response_payload = [
                  'error_key' => '',
                  'html' => $task_html,
                ];

                if (wp_json_encode($response_payload) !== false) {
                  wp_send_json($response_payload);
                } else {
                  echo wp_json_encode([
                    'error_key' => 'pn_tasks_manager_task_check_error',
                    'error_content' => esc_html(__('An error occurred while encoding the response.', 'pn-tasks-manager')),
                  ]);
                }
              } else {
                echo wp_json_encode([
                  'error_key' => 'pn_tasks_manager_task_check_error',
                  'error_content' => esc_html(__('An error occurred while checking the Task.', 'pn-tasks-manager')),
                ]);
              }
            } catch (Exception $e) {
              while (ob_get_level() > 0) {
                ob_end_clean();
              }
              echo wp_json_encode([
                'error_key' => 'pn_tasks_manager_task_check_error',
                'error_content' => esc_html(__('An error occurred while checking the Task.', 'pn-tasks-manager')),
              ]);
            } catch (Error $e) {
              while (ob_get_level() > 0) {
                ob_end_clean();
              }
              echo wp_json_encode([
                'error_key' => 'pn_tasks_manager_task_check_error',
                'error_content' => esc_html(__('An error occurred while checking the Task.', 'pn-tasks-manager')),
              ]);
            }

            exit;
          } else {
            echo wp_json_encode([
              'error_key' => 'pn_tasks_manager_task_check_error',
              'error_content' => esc_html(__('Task ID is required.', 'pn-tasks-manager')),
            ]);

            exit;
          }
          break;
        case 'pn_tasks_manager_task_duplicate':
          if (!current_user_can('edit_posts')) {
            echo wp_json_encode([
              'error_key' => 'pn_tasks_manager_permission_denied',
              'error_content' => esc_html(__('You do not have permission to duplicate tasks.', 'pn-tasks-manager')),
            ]);
            exit;
          }
          if (!empty($pn_tasks_manager_task_id)) {
            $plugin_post_type_post = new PN_TASKS_MANAGER_Functions_Post();
            $plugin_post_type_post->pn_tasks_manager_duplicate_post($pn_tasks_manager_task_id, 'publish');

            $plugin_post_type_taskpn = new PN_TASKS_MANAGER_Post_Type_Task();
            $orderby = isset($_POST['orderby']) ? sanitize_text_field(wp_unslash($_POST['orderby'])) : 'date';
            echo wp_json_encode([
              'error_key' => '',
              'html' => $plugin_post_type_taskpn->pn_tasks_manager_task_list($orderby),
            ]);

            exit;
          } else {
            echo wp_json_encode([
              'error_key' => 'pn_tasks_manager_task_duplicate_error',
              'error_content' => esc_html(__('An error occurred while duplicating the Task.', 'pn-tasks-manager')),
            ]);

            exit;
          }
          break;
        case 'pn_tasks_manager_task_remove':
          if (!current_user_can('delete_posts')) {
            echo wp_json_encode([
              'error_key' => 'pn_tasks_manager_permission_denied',
              'error_content' => esc_html(__('You do not have permission to remove tasks.', 'pn-tasks-manager')),
            ]);
            exit;
          }
          if (!empty($pn_tasks_manager_task_id)) {
            wp_delete_post($pn_tasks_manager_task_id, true);

            $plugin_post_type_taskpn = new PN_TASKS_MANAGER_Post_Type_Task();
            $orderby = isset($_POST['orderby']) ? sanitize_text_field(wp_unslash($_POST['orderby'])) : 'date';
            echo wp_json_encode([
              'error_key' => '',
              'html' => $plugin_post_type_taskpn->pn_tasks_manager_task_list($orderby),
            ]);

            exit;
          } else {
            echo wp_json_encode([
              'error_key' => 'pn_tasks_manager_task_remove_error',
              'error_content' => esc_html(__('An error occurred while removing the Task.', 'pn-tasks-manager')),
            ]);

            exit;
          }
          break;
        case 'pn_tasks_manager_task_list_sort':
          $orderby = isset($_POST['orderby']) ? sanitize_text_field(wp_unslash($_POST['orderby'])) : 'date';
          $plugin_post_type_taskpn = new PN_TASKS_MANAGER_Post_Type_Task();
          echo wp_json_encode([
            'error_key' => '',
            'html' => $plugin_post_type_taskpn->pn_tasks_manager_task_list($orderby),
          ]);

          exit;
          break;
        case 'pn_tasks_manager_task_share':
          if (!current_user_can('edit_posts')) {
            echo wp_json_encode([
              'error_key' => 'pn_tasks_manager_permission_denied',
              'error_content' => esc_html(__('You do not have permission to share tasks.', 'pn-tasks-manager')),
            ]);
            exit;
          }
          $plugin_post_type_taskpn = new PN_TASKS_MANAGER_Post_Type_Task();
          echo wp_json_encode([
            'error_key' => '',
            'html' => $plugin_post_type_taskpn->pn_tasks_manager_task_share(),
          ]);

          exit;
          break;
        case 'pn_tasks_manager_calendar_view':
          $calendar_view = !empty($_POST['calendar_view']) ? sanitize_text_field(wp_unslash($_POST['calendar_view'])) : 'month';
          $calendar_year = !empty($_POST['calendar_year']) ? intval(wp_unslash($_POST['calendar_year'])) : gmdate('Y');
          $calendar_month = !empty($_POST['calendar_month']) ? intval(wp_unslash($_POST['calendar_month'])) : gmdate('m');
          $calendar_day = !empty($_POST['calendar_day']) ? intval(wp_unslash($_POST['calendar_day'])) : gmdate('d');
          $hide_others = !empty($_POST['hide_others']) ? (bool) intval(wp_unslash($_POST['hide_others'])) : false;

          $plugin_calendar = new PN_TASKS_MANAGER_Calendar();
          $calendar_html = $plugin_calendar->pn_tasks_manager_calendar_render_view_content($calendar_view, $calendar_year, $calendar_month, $calendar_day, $hide_others);

          echo wp_json_encode([
            'error_key' => '',
            'html' => $calendar_html,
            'view' => $calendar_view,
            'year' => $calendar_year,
            'month' => $calendar_month,
            'day' => $calendar_day,
            'hide_others' => $hide_others ? 1 : 0
          ]);

          exit;
          break;
        case 'pn_tasks_manager_appointment_view':
          $appointment_id = !empty($_POST['appointment_id']) ? intval(wp_unslash($_POST['appointment_id'])) : 0;

          if (empty($appointment_id)) {
            echo wp_json_encode([
              'error_key' => 'pn_tasks_manager_appointment_view_no_id',
              'error_content' => esc_html(__('No appointment ID provided.', 'pn-tasks-manager')),
            ]);
            exit;
          }

          // Get appointment data
          if (class_exists('PN_TASKS_MANAGER_Appointment_Manager')) {
            $appointment_manager = new PN_TASKS_MANAGER_Appointment_Manager();
            $appointment = $appointment_manager->pn_tasks_manager_get_appointment($appointment_id);

            if (is_wp_error($appointment)) {
              echo wp_json_encode([
                'error_key' => 'pn_tasks_manager_appointment_not_found',
                'error_content' => esc_html(__('Appointment not found.', 'pn-tasks-manager')),
              ]);
              exit;
            }

            // Check permissions
            $current_user_id = get_current_user_id();
            $is_admin = current_user_can('administrator') || current_user_can('manage_options');
            $user = wp_get_current_user();
            $is_owner = $current_user_id > 0 && $user && ($user->user_email === $appointment['user_email'] || (int) ($appointment['owner_user_id'] ?? 0) === $current_user_id);

            if (!$is_admin && !$is_owner) {
              echo wp_json_encode([
                'error_key' => 'pn_tasks_manager_appointment_view_no_permission',
                'error_content' => esc_html(__('You do not have permission to view this appointment.', 'pn-tasks-manager')),
              ]);
              exit;
            }

            // Generate HTML for appointment details
            ob_start();
            ?>
            <div class="pn-tasks-manager-appointment-details">
              <button class="pn-tasks-manager-popup-close-wrapper" aria-label="<?php esc_attr_e( 'Close', 'pn-tasks-manager' ); ?>"><i class="material-icons-outlined">close</i></button>
              <div class="pn-tasks-manager-p-30">
                <h3><?php esc_html_e('Appointment Details', 'pn-tasks-manager'); ?></h3>
                <div class="pn-tasks-manager-appointment-info">
                  <div class="pn-tasks-manager-appointment-info-row">
                    <strong><?php esc_html_e('Date:', 'pn-tasks-manager'); ?></strong>
                    <span><?php echo esc_html(date_i18n(get_option('date_format'), strtotime($appointment['date']))); ?></span>
                  </div>
                  <div class="pn-tasks-manager-appointment-info-row">
                    <strong><?php esc_html_e('Time:', 'pn-tasks-manager'); ?></strong>
                    <span><?php echo esc_html($appointment['start_time']); ?> -
                      <?php echo esc_html($appointment['end_time']); ?></span>
                  </div>
                  <div class="pn-tasks-manager-appointment-info-row">
                    <strong><?php esc_html_e('Duration:', 'pn-tasks-manager'); ?></strong>
                    <span><?php echo esc_html($appointment['duration']); ?>
                      <?php esc_html_e('minutes', 'pn-tasks-manager'); ?></span>
                  </div>
                  <div class="pn-tasks-manager-appointment-info-row">
                    <strong><?php esc_html_e('Name:', 'pn-tasks-manager'); ?></strong>
                    <span><?php echo esc_html($appointment['user_name']); ?></span>
                  </div>
                  <div class="pn-tasks-manager-appointment-info-row">
                    <strong><?php esc_html_e('Email:', 'pn-tasks-manager'); ?></strong>
                    <span><?php echo esc_html($appointment['user_email']); ?></span>
                  </div>
                  <?php if (!empty($appointment['user_phone'])): ?>
                    <div class="pn-tasks-manager-appointment-info-row">
                      <strong><?php esc_html_e('Phone:', 'pn-tasks-manager'); ?></strong>
                      <span><?php echo esc_html($appointment['user_phone']); ?></span>
                    </div>
                  <?php endif; ?>
                  <?php if (!empty($appointment['notes'])): ?>
                    <div class="pn-tasks-manager-appointment-info-row">
                      <strong><?php esc_html_e('Notes:', 'pn-tasks-manager'); ?></strong>
                      <span><?php echo nl2br(esc_html($appointment['notes'])); ?></span>
                    </div>
                  <?php endif; ?>
                  <div class="pn-tasks-manager-appointment-info-row">
                    <strong><?php esc_html_e('Status:', 'pn-tasks-manager'); ?></strong>
                    <span class="pn-tasks-manager-appointment-status-<?php echo esc_attr($appointment['status']); ?>">
                      <?php echo esc_html(ucfirst($appointment['status'])); ?>
                    </span>
                  </div>
                </div>

                <?php
                // Load custom fields
                $shortcode_id_meta = get_post_meta($appointment_id, 'pn_tasks_manager_appointment_shortcode_id', true);
                $booking_instance = '';
                if (!empty($shortcode_id_meta)) {
                  $booking_instance = $shortcode_id_meta;
                }

                if (!empty($booking_instance)) {
                  $fields_json = get_option('pn_tasks_manager_booking_fields_' . $booking_instance, '[]');
                  $custom_fields = json_decode($fields_json, true);

                  if (!empty($custom_fields) && is_array($custom_fields)) {
                    $has_values = false;
                    $custom_html = '';
                    foreach ($custom_fields as $field) {
                      $field_id = isset($field['id']) ? $field['id'] : '';
                      if (empty($field_id)) continue;

                      $value = get_post_meta($appointment_id, 'pn_tasks_manager_custom_field_' . $field_id, true);
                      if ($value === '' || $value === null) continue;

                      $has_values = true;
                      $label = isset($field['label']) ? $field['label'] : $field_id;
                      $custom_html .= '<div class="pn-tasks-manager-appointment-info-row">';
                      $custom_html .= '<strong>' . esc_html($label) . ':</strong>';
                      $custom_html .= '<span>' . esc_html($value) . '</span>';
                      $custom_html .= '</div>';
                    }

                    if ($has_values) {
                      ?>
                      <hr style="margin: 15px 0; border: none; border-top: 1px solid #e5e7eb;">
                      <h4 style="margin: 0 0 10px; font-size: 14px; color: #374151;"><?php esc_html_e('Custom Fields', 'pn-tasks-manager'); ?></h4>
                      <div class="pn-tasks-manager-appointment-info">
                        <?php echo wp_kses_post($custom_html); ?>
                      </div>
                      <?php
                    }
                  }
                }
                ?>

                <?php if (!empty($appointment['intake'])): ?>
                  <hr style="margin: 15px 0; border: none; border-top: 1px solid #e5e7eb;">
                  <h4 style="margin: 0 0 10px; font-size: 14px; color: #374151;"><?php esc_html_e('Pre-session Intake', 'pn-tasks-manager'); ?></h4>
                  <div class="pn-tasks-manager-appointment-info">
                    <div class="pn-tasks-manager-appointment-info-row"><strong><?php esc_html_e('Age range:', 'pn-tasks-manager'); ?></strong><span><?php echo esc_html($appointment['intake']['age_range']); ?></span></div>
                    <div class="pn-tasks-manager-appointment-info-row"><strong><?php esc_html_e('Occupation:', 'pn-tasks-manager'); ?></strong><span><?php echo esc_html($appointment['intake']['occupation']); ?></span></div>
                    <div class="pn-tasks-manager-appointment-info-row"><strong><?php esc_html_e('What brings you to Reset & Grow?', 'pn-tasks-manager'); ?></strong><span><?php echo nl2br(esc_html($appointment['intake']['reason'])); ?></span></div>
                    <div class="pn-tasks-manager-appointment-info-row"><strong><?php esc_html_e('What would you like to take away from the session?', 'pn-tasks-manager'); ?></strong><span><?php echo nl2br(esc_html($appointment['intake']['goal'])); ?></span></div>
                  </div>
                <?php endif; ?>
                <?php
                // Show admin notes if current user is admin
                if ($is_admin) {
                  $admin_notes = get_post_meta($appointment_id, 'pn_tasks_manager_appointment_admin_notes', true);
                  if (!empty($admin_notes)) {
                    ?>
                    <hr style="margin: 15px 0; border: none; border-top: 1px solid #e5e7eb;">
                    <h4 style="margin: 0 0 10px; font-size: 14px; color: #374151;">
                      <i class="material-icons-outlined" style="vertical-align: middle; font-size: 18px; margin-right: 4px;">note_add</i>
                      <?php esc_html_e('Admin Notes', 'pn-tasks-manager'); ?>
                    </h4>
                    <div class="pn-tasks-manager-appointment-admin-notes-display">
                      <?php echo nl2br(esc_html($admin_notes)); ?>
                    </div>
                    <?php
                  }
                }
                ?>
              </div>
            </div>
            <?php
            $html = ob_get_clean();

            echo wp_json_encode([
              'error_key' => '',
              'html' => $html,
            ]);
          } else {
            echo wp_json_encode([
              'error_key' => 'pn_tasks_manager_appointment_manager_not_found',
              'error_content' => esc_html(__('Appointment manager class not found.', 'pn-tasks-manager')),
            ]);
          }

          exit;
          break;
        case 'pn_tasks_manager_create_taxonomy_term':
          if (!is_user_logged_in()) {
            wp_send_json_error(['message' => __('You must be logged in to create a category.', 'pn-tasks-manager')]);
          }

          if (!current_user_can('manage_categories')) {
            wp_send_json_error(['message' => __('You do not have permission to create categories.', 'pn-tasks-manager')]);
          }

          // Verify nonce
          if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'pn-tasks-manager-nonce')) {
            wp_send_json_error(['message' => __('Security check failed.', 'pn-tasks-manager')]);
          }

          $taxonomy = isset($_POST['taxonomy']) ? sanitize_text_field(wp_unslash($_POST['taxonomy'])) : '';
          $term_name = isset($_POST['term_name']) ? sanitize_text_field(wp_unslash($_POST['term_name'])) : '';

          if (empty($taxonomy) || empty($term_name)) {
            wp_send_json_error(['message' => __('Taxonomy and term name are required.', 'pn-tasks-manager')]);
          }

          // Check if term already exists
          $existing_term = get_term_by('name', $term_name, $taxonomy);
          if ($existing_term) {
            wp_send_json_success([
              'term_id' => $existing_term->term_id,
              'message' => __('Category already exists.', 'pn-tasks-manager')
            ]);
          }

          // Create new term
          $term_result = wp_insert_term($term_name, $taxonomy);

          if (is_wp_error($term_result)) {
            wp_send_json_error(['message' => $term_result->get_error_message()]);
          }

          /* translators: this is a success message shown after creating a task category */
          wp_send_json_success([
            'term_id' => $term_result['term_id'],
            'message' => __('Category created successfully.', 'pn-tasks-manager')
          ]);
          break;
        case 'pn_tasks_manager_search_pages':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['success' => false, 'results' => []]);
            exit;
          }

          $search_term = !empty($_POST['search_term']) ? sanitize_text_field(wp_unslash($_POST['search_term'])) : '';

          if (empty($search_term) || strlen($search_term) < 2) {
            echo wp_json_encode(['success' => true, 'results' => []]);
            exit;
          }

          $pages = get_posts([
            'post_type'      => 'page',
            'post_status'    => ['publish', 'draft', 'private'],
            's'              => $search_term,
            'posts_per_page' => 10,
            'orderby'        => 'title',
            'order'          => 'ASC',
          ]);

          $results = [];
          foreach ($pages as $p) {
            $results[] = [
              'id'     => $p->ID,
              'title'  => esc_html($p->post_title),
              'status' => $p->post_status,
            ];
          }

          echo wp_json_encode(['success' => true, 'results' => $results]);
          exit;
          break;
        case 'pn_tasks_manager_create_plugin_page':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode([
              'success' => false,
              'message' => esc_html(__('You do not have permission to create pages.', 'pn-tasks-manager')),
            ]);
            exit;
          }

          $page_title = !empty($_POST['page_title']) ? sanitize_text_field(wp_unslash($_POST['page_title'])) : '';
          $block_name = !empty($_POST['block_name']) ? sanitize_text_field(wp_unslash($_POST['block_name'])) : '';
          $page_option = !empty($_POST['page_option']) ? sanitize_key(wp_unslash($_POST['page_option'])) : '';

          if (empty($page_title) || empty($block_name) || empty($page_option)) {
            echo wp_json_encode([
              'success' => false,
              'message' => esc_html(__('Missing required fields.', 'pn-tasks-manager')),
            ]);
            exit;
          }

          $allowed_options = ['pn_tasks_manager_page_task_list', 'pn_tasks_manager_page_calendar', 'pn_tasks_manager_booking_page'];
          if (!in_array($page_option, $allowed_options, true)) {
            echo wp_json_encode([
              'success' => false,
              'message' => esc_html(__('Invalid page option.', 'pn-tasks-manager')),
            ]);
            exit;
          }

          // Detect shortcode equivalent for the block
          $shortcode_map = [
            'pn-tasks-manager/task-list' => 'pn-tasks-manager-joinable-tasks',
            'pn-tasks-manager/calendar' => 'pn-tasks-manager-calendar',
            'pn-tasks-manager/booking' => 'pn-tasks-manager-booking',
          ];

          // Check if there's an existing page with this shortcode
          $shortcode = isset($shortcode_map[$block_name]) ? $shortcode_map[$block_name] : '';
          $existing_page_id = 0;

          if ($shortcode) {
            global $wpdb;
            $existing_page = $wpdb->get_row($wpdb->prepare(
              "SELECT ID, post_title FROM {$wpdb->posts}
               WHERE post_type = 'page'
               AND post_status IN ('publish', 'draft')
               AND (post_content LIKE %s OR post_content LIKE %s)
               ORDER BY post_status DESC, ID ASC
               LIMIT 1",
              '%[' . $shortcode . '%',
              '%wp:' . $block_name . '%'
            ));

            if ($existing_page) {
              $existing_page_id = $existing_page->ID;
              update_option($page_option, $existing_page_id);

              echo wp_json_encode([
                'success' => true,
                /* translators: %s: the page title that was found and linked */
                'message' => esc_html(sprintf(__('Found and linked existing page: %s', 'pn-tasks-manager'), $existing_page->post_title)),
                'page_id' => $existing_page_id,
                'page_title' => esc_html($existing_page->post_title),
                'page_url' => esc_url(get_permalink($existing_page_id)),
                'edit_url' => esc_url(get_edit_post_link($existing_page_id, 'raw')),
              ]);
              exit;
            }
          }

          $block_content = '<!-- wp:' . esc_attr($block_name) . ' /-->';

          $post_id = wp_insert_post([
            'post_title' => $page_title,
            'post_content' => $block_content,
            'post_status' => 'publish',
            'post_type' => 'page',
          ]);

          if (is_wp_error($post_id)) {
            echo wp_json_encode([
              'success' => false,
              'message' => esc_html($post_id->get_error_message()),
            ]);
            exit;
          }

          update_option($page_option, $post_id);

          echo wp_json_encode([
            'success' => true,
            'message' => esc_html(__('Page created successfully.', 'pn-tasks-manager')),
            'page_id' => $post_id,
            'page_title' => esc_html($page_title),
            'page_url' => esc_url(get_permalink($post_id)),
            'edit_url' => esc_url(get_edit_post_link($post_id, 'raw')),
          ]);
          exit;
          break;
        case 'pn_tasks_manager_unlink_plugin_page':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode([
              'success' => false,
              'message' => esc_html(__('You do not have permission to manage pages.', 'pn-tasks-manager')),
            ]);
            exit;
          }

          $page_option = !empty($_POST['page_option']) ? sanitize_key(wp_unslash($_POST['page_option'])) : '';

          $allowed_options = ['pn_tasks_manager_page_task_list', 'pn_tasks_manager_page_calendar', 'pn_tasks_manager_booking_page'];
          if (empty($page_option) || !in_array($page_option, $allowed_options, true)) {
            echo wp_json_encode([
              'success' => false,
              'message' => esc_html(__('Invalid page option.', 'pn-tasks-manager')),
            ]);
            exit;
          }

          delete_option($page_option);

          echo wp_json_encode([
            'success' => true,
            'message' => esc_html(__('Page unlinked successfully.', 'pn-tasks-manager')),
          ]);
          exit;
          break;
        case 'pn_tasks_manager_link_plugin_page':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode([
              'success' => false,
              'message' => esc_html(__('You do not have permission to manage pages.', 'pn-tasks-manager')),
            ]);
            exit;
          }

          $page_option = !empty($_POST['page_option']) ? sanitize_key(wp_unslash($_POST['page_option'])) : '';
          $page_id = !empty($_POST['page_id']) ? intval(wp_unslash($_POST['page_id'])) : 0;

          $allowed_options = ['pn_tasks_manager_page_task_list', 'pn_tasks_manager_page_calendar', 'pn_tasks_manager_booking_page'];
          if (empty($page_option) || !in_array($page_option, $allowed_options, true)) {
            echo wp_json_encode([
              'success' => false,
              'message' => esc_html(__('Invalid page option.', 'pn-tasks-manager')),
            ]);
            exit;
          }

          if (empty($page_id)) {
            echo wp_json_encode([
              'success' => false,
              'message' => esc_html(__('Invalid page ID.', 'pn-tasks-manager')),
            ]);
            exit;
          }

          $page = get_post($page_id);
          if (!$page || $page->post_type !== 'page' || $page->post_status === 'trash') {
            echo wp_json_encode([
              'success' => false,
              'message' => esc_html(__('Page not found or invalid.', 'pn-tasks-manager')),
            ]);
            exit;
          }

          update_option($page_option, $page_id);

          echo wp_json_encode([
            'success' => true,
            'message' => esc_html(__('Page linked successfully.', 'pn-tasks-manager')),
            'page_id' => $page_id,
            'page_title' => esc_html($page->post_title),
            'page_status' => esc_html(ucfirst($page->post_status)),
            'page_url' => esc_url(get_permalink($page_id)),
            'edit_url' => esc_url(get_edit_post_link($page_id, 'raw')),
          ]);
          exit;
          break;
        case 'pn_tasks_manager_hide_banner':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'permission_denied']);
            exit;
          }
          update_option('pn_tasks_manager_show_banner', '');
          echo wp_json_encode(['error_key' => '']);
          exit;
          break;

        case 'pn_tasks_manager_settings_export':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'permission_denied']);
            exit;
          }

          $settings = new PN_TASKS_MANAGER_Settings();
          $options = $settings->pn_tasks_manager_get_options();
          $export = [];

          foreach ($options as $key => $config) {
            // Secrets are never exported.
            if (in_array($key, ['pn_tasks_manager_ai_webhook_secret', 'pn_tasks_manager_whatsapp_access_token', 'pn_tasks_manager_external_calendar_ical_url', 'pn_tasks_manager_external_calendar_caldav_url', 'pn_tasks_manager_external_calendar_caldav_password'], true))
              continue;
            if (!isset($config['input']) || in_array($config['input'], ['html_multi']))
              continue;
            if (isset($config['type']) && in_array($config['type'], ['nonce', 'submit']))
              continue;
            if (isset($config['section']))
              continue;

            $value = get_option($key, '');
            if ($value !== '') {
              $export[$key] = $value;
            }
          }

          echo wp_json_encode(['error_key' => '', 'settings' => $export]);
          exit;
          break;

        case 'pn_tasks_manager_settings_import':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'permission_denied']);
            exit;
          }

          $raw = isset($_POST['settings']) ? wp_unslash($_POST['settings']) : '';
          $import = json_decode($raw, true);

          if (!is_array($import) || empty($import)) {
            echo wp_json_encode(['error_key' => 'invalid_data', 'error_content' => 'Invalid settings data.']);
            exit;
          }

          $settings = new PN_TASKS_MANAGER_Settings();
          $options = $settings->pn_tasks_manager_get_options();
          $allowed = array_keys($options);
          $count = 0;

          foreach ($import as $key => $value) {
            // Secrets are never imported; set them in the settings UI.
            if (in_array($key, ['pn_tasks_manager_ai_webhook_secret', 'pn_tasks_manager_whatsapp_access_token', 'pn_tasks_manager_external_calendar_ical_url', 'pn_tasks_manager_external_calendar_caldav_url', 'pn_tasks_manager_external_calendar_caldav_password'], true)) {
              continue;
            }
            if (in_array($key, $allowed)) {
              // Checkbox options use the plugin-wide 'on' convention:
              // normalize any truthy imported value ('1', 'on', 'yes',
              // true) to 'on' and anything else to '', matching what
              // pn_tasks_manager_settings_save stores.
              if (isset($options[$key]['type']) && $options[$key]['type'] === 'checkbox') {
                update_option($key, in_array($value, ['on', '1', 'yes', 'true', 1, true], true) ? 'on' : '');
              } else {
                update_option($key, sanitize_text_field($value));
              }
              $count++;
            }
          }

          echo wp_json_encode(['error_key' => '', 'count' => $count]);
          exit;
          break;

        case 'pn_tasks_manager_settings_save':
          // Dedicated settings save (1.0.125). The settings screen used to
          // save through the public generic form handler, which rebuilds
          // every field server-side and aborts all-or-nothing with the
          // generic error key. This endpoint reads the posted fields
          // directly, allowlists them against the registered options and
          // saves field by field with each field's own sanitization, so
          // one bad field (e.g. an invalid JSON schedule) is skipped and
          // reported by name instead of losing the whole save.
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'permission_denied', 'error_content' => esc_html(__('You do not have permission to save settings.', 'pn-tasks-manager'))]);
            exit;
          }

          $pn_tm_settings = new PN_TASKS_MANAGER_Settings();
          $pn_tm_options = $pn_tm_settings->pn_tasks_manager_get_options();

          // Allowlist: registered options that render a real field, plus
          // the subfield ids of html_multi fields.
          $pn_tm_allowed = [];
          foreach ($pn_tm_options as $pn_tm_key => $pn_tm_config) {
            if (!is_array($pn_tm_config) || isset($pn_tm_config['section'])) {
              continue;
            }
            if (isset($pn_tm_config['input']) && $pn_tm_config['input'] === 'html_multi' && !empty($pn_tm_config['html_multi_fields']) && is_array($pn_tm_config['html_multi_fields'])) {
              foreach ($pn_tm_config['html_multi_fields'] as $pn_tm_sub) {
                if (isset($pn_tm_sub['id'])) {
                  $pn_tm_allowed[$pn_tm_sub['id']] = $pn_tm_sub;
                }
              }
              continue;
            }
            if (!isset($pn_tm_config['input'])) {
              continue;
            }
            if (isset($pn_tm_config['type']) && in_array($pn_tm_config['type'], ['nonce', 'submit'], true)) {
              continue;
            }
            $pn_tm_allowed[$pn_tm_key] = $pn_tm_config;
          }

          $pn_tm_saved = [];
          $pn_tm_skipped = [];

          foreach ($pn_tm_allowed as $pn_tm_key => $pn_tm_config) {
            $pn_tm_input = isset($pn_tm_config['input']) ? $pn_tm_config['input'] : 'input';
            $pn_tm_type = isset($pn_tm_config['type']) ? $pn_tm_config['type'] : 'text';
            $pn_tm_present = isset($_POST[$pn_tm_key]);

            try {
              // Unchecked checkboxes are not posted: save them as off.
              if (!$pn_tm_present) {
                if ($pn_tm_type === 'checkbox' && $pn_tm_input === 'input') {
                  update_option($pn_tm_key, '');
                  $pn_tm_saved[$pn_tm_key] = '';
                }
                continue;
              }

              $pn_tm_raw = wp_unslash($_POST[$pn_tm_key]); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per field type below.

              if ($pn_tm_type === 'checkbox' && $pn_tm_input === 'input') {
                // The Forms class renders checkboxes with value="1", so a
                // ticked box posts '1'. The plugin-wide convention for a
                // switched-on option is 'on' (every reader compares the
                // option against 'on'), so normalize here or the setting
                // looks saved but never takes effect. Unticked checkboxes
                // are not posted and are stored as '' above.
                $pn_tm_value = 'on';
              } elseif (in_array($pn_tm_input, ['custom_availability_schedule', 'custom_holidays_manager'], true)) {
                // JSON fields: validate and store normalized verbatim.
                $pn_tm_json = is_string($pn_tm_raw) ? json_decode($pn_tm_raw, true) : $pn_tm_raw;
                if (!is_array($pn_tm_json)) {
                  $pn_tm_skipped[] = isset($pn_tm_config['label']) ? $pn_tm_config['label'] : $pn_tm_key;
                  continue;
                }
                $pn_tm_value = wp_json_encode($pn_tm_json);
              } elseif ($pn_tm_type === 'color') {
                $pn_tm_value = is_string($pn_tm_raw) ? sanitize_hex_color($pn_tm_raw) : null;
                if ($pn_tm_value === null) {
                  $pn_tm_skipped[] = isset($pn_tm_config['label']) ? $pn_tm_config['label'] : $pn_tm_key;
                  continue;
                }
              } elseif ($pn_tm_input === 'editor' || $pn_tm_type === 'editor') {
                $pn_tm_value = wp_kses_post(is_string($pn_tm_raw) ? $pn_tm_raw : '');
              } elseif ($pn_tm_type === 'textarea') {
                $pn_tm_value = sanitize_textarea_field(is_string($pn_tm_raw) ? $pn_tm_raw : '');
              } elseif ($pn_tm_input === 'select') {
                $pn_tm_value = is_array($pn_tm_raw) ? array_map('sanitize_key', $pn_tm_raw) : sanitize_key(is_string($pn_tm_raw) ? $pn_tm_raw : '');
              } elseif ($pn_tm_input === 'user_role_selector') {
                $pn_tm_value = is_array($pn_tm_raw) ? array_values(array_map('sanitize_key', $pn_tm_raw)) : sanitize_key(is_string($pn_tm_raw) ? $pn_tm_raw : '');
              } elseif ($pn_tm_type === 'number') {
                $pn_tm_value = is_numeric($pn_tm_raw) ? $pn_tm_raw + 0 : '';
              } elseif ($pn_tm_type === 'email') {
                $pn_tm_value = sanitize_email(is_string($pn_tm_raw) ? $pn_tm_raw : '');
              } elseif ($pn_tm_type === 'url') {
                $pn_tm_value = esc_url_raw(is_string($pn_tm_raw) ? $pn_tm_raw : '');
              } elseif (is_array($pn_tm_raw)) {
                $pn_tm_value = array_values(map_deep($pn_tm_raw, 'sanitize_text_field'));
                // Generic normalization: ints if all numeric, unique.
                $pn_tm_nums = array_filter($pn_tm_value, function ($v) { return $v !== '' && $v !== null; });
                if (!empty($pn_tm_nums) && count(array_filter($pn_tm_nums, 'is_numeric')) === count($pn_tm_nums)) {
                  $pn_tm_value = array_map('intval', $pn_tm_value);
                }
                $pn_tm_value = array_values(array_unique($pn_tm_value));
              } else {
                $pn_tm_value = sanitize_text_field(is_string($pn_tm_raw) ? $pn_tm_raw : '');
              }

              // Secrets keep flowing through the pre_update_option_*
              // mask/encrypt filters, exactly as with the legacy save.
              update_option($pn_tm_key, $pn_tm_value);
              $pn_tm_saved[$pn_tm_key] = $pn_tm_value;
            } catch (\Throwable $pn_tm_e) {
              $pn_tm_skipped[] = isset($pn_tm_config['label']) ? $pn_tm_config['label'] : $pn_tm_key;
            }
          }

          if (empty($pn_tm_saved)) {
            echo wp_json_encode([
              'error_key' => 'pn_tasks_manager_settings_save_error',
              'error_content' => esc_html(__('An error has occurred. Please try again in a few minutes.', 'pn-tasks-manager')),
              'skipped' => $pn_tm_skipped,
            ]);
            exit;
          }

          do_action('pn_tasks_manager_form_save', 0, $pn_tm_saved, 'option', 'option', '');

          echo wp_json_encode([
            'error_key' => '',
            'saved' => count($pn_tm_saved),
            'skipped' => $pn_tm_skipped,
          ]);
          exit;
          break;

        case 'pn_tasks_manager_complete_tutorial':
          $completed = !empty($_POST['completed']) ? intval($_POST['completed']) : 0;
          update_option('pn_tasks_manager_tutorial_completed', $completed ? 'completed' : 'skipped');
          update_option('pn_tasks_manager_show_tutorial', '');
          echo wp_json_encode(['success' => true]);
          exit;
          break;

        case 'save_shortcode_config':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode([
              'success' => false,
              'message' => esc_html__('You do not have permission to save shortcode configurations.', 'pn-tasks-manager'),
            ]);
            exit;
          }

          $shortcode_id = !empty($_POST['shortcode_id']) ? sanitize_text_field(wp_unslash($_POST['shortcode_id'])) : '';
          $config = [
            'title' => !empty($_POST['title']) ? sanitize_text_field(wp_unslash($_POST['title'])) : '',
            'description' => !empty($_POST['description']) ? wp_kses_post(wp_unslash($_POST['description'])) : '',
            'image_id' => !empty($_POST['image_id']) ? absint($_POST['image_id']) : 0,
            'image_url' => !empty($_POST['image_url']) ? esc_url_raw(wp_unslash($_POST['image_url'])) : '',
            'welcome_message' => !empty($_POST['welcome_message']) ? wp_kses_post(wp_unslash($_POST['welcome_message'])) : '',
            'success_message' => !empty($_POST['success_message']) ? wp_kses_post(wp_unslash($_POST['success_message'])) : '',
            'timezone' => !empty($_POST['timezone']) ? sanitize_text_field(wp_unslash($_POST['timezone'])) : '',
            'show_timezone_selector' => !empty($_POST['show_timezone_selector']) ? '1' : '',
            'require_approval' => !empty($_POST['require_approval']) ? '1' : '',
            'notify_admin_email' => !empty($_POST['notify_admin_email']) ? '1' : '',
            'admin_email' => !empty($_POST['admin_email']) ? sanitize_email(wp_unslash($_POST['admin_email'])) : '',
            'owner_user_id' => !empty($_POST['owner_user_id']) ? absint($_POST['owner_user_id']) : 0,
            'intake_enabled' => !empty($_POST['intake_enabled']) ? '1' : '',
            'custom_slots_enabled' => !empty($_POST['custom_slots_enabled']) ? '1' : '',
            'custom_duration' => !empty($_POST['custom_duration']) ? absint($_POST['custom_duration']) : 0,
            'custom_breaks_enabled' => !empty($_POST['custom_breaks_enabled']) ? '1' : '',
            'custom_break_duration' => !empty($_POST['custom_break_duration']) ? absint($_POST['custom_break_duration']) : 0,
            'custom_timeslots' => !empty($_POST['custom_timeslots']) ? sanitize_text_field(wp_unslash($_POST['custom_timeslots'])) : '',
            // Booking-rule overrides: '' inherits the global
            // setting, '0' is an explicit zero. isset() matters:
            // empty('0') would silently turn an override back into
            // "inherit".
            'custom_buffer_before' => isset($_POST['custom_buffer_before']) ? sanitize_text_field(wp_unslash($_POST['custom_buffer_before'])) : '',
            'custom_buffer_after' => isset($_POST['custom_buffer_after']) ? sanitize_text_field(wp_unslash($_POST['custom_buffer_after'])) : '',
            'custom_min_notice_hours' => isset($_POST['custom_min_notice_hours']) ? sanitize_text_field(wp_unslash($_POST['custom_min_notice_hours'])) : '',
            'custom_max_advance_days' => isset($_POST['custom_max_advance_days']) ? sanitize_text_field(wp_unslash($_POST['custom_max_advance_days'])) : '',
            'custom_calendar_range_mode' => isset($_POST['custom_calendar_range_mode']) ? sanitize_text_field(wp_unslash($_POST['custom_calendar_range_mode'])) : '',
            'custom_calendar_range_value' => isset($_POST['custom_calendar_range_value']) ? sanitize_text_field(wp_unslash($_POST['custom_calendar_range_value'])) : '',
            'external_calendar_mode' => isset($_POST['external_calendar_mode']) ? sanitize_text_field(wp_unslash($_POST['external_calendar_mode'])) : '',
            'external_calendar_ical_url' => isset($_POST['external_calendar_ical_url']) ? sanitize_text_field(wp_unslash($_POST['external_calendar_ical_url'])) : '',
            'external_calendar_caldav_url' => isset($_POST['external_calendar_caldav_url']) ? sanitize_text_field(wp_unslash($_POST['external_calendar_caldav_url'])) : '',
            'external_calendar_caldav_username' => isset($_POST['external_calendar_caldav_username']) ? sanitize_text_field(wp_unslash($_POST['external_calendar_caldav_username'])) : '',
            'external_calendar_caldav_password' => isset($_POST['external_calendar_caldav_password']) ? sanitize_text_field(wp_unslash($_POST['external_calendar_caldav_password'])) : '',
            // '' inherits, '1' requires, '0' never requires.
            'payment_enabled' => isset($_POST['payment_enabled']) ? sanitize_text_field(wp_unslash($_POST['payment_enabled'])) : '',
            'payment_price' => isset($_POST['payment_price']) ? sanitize_text_field(wp_unslash($_POST['payment_price'])) : '',
            // pn-booking-popup-forms-woo-selector-20261220: '' inherits, '0' means no product.
            'payment_product_id' => isset($_POST['payment_product_id']) && $_POST['payment_product_id'] !== '' ? absint($_POST['payment_product_id']) : '',
          ];

          if (empty($shortcode_id)) {
            echo wp_json_encode([
              'success' => false,
              'message' => esc_html__('Invalid shortcode ID.', 'pn-tasks-manager'),
            ]);
            exit;
          }

          $result = PN_TASKS_MANAGER_Shortcode_Config::save_config($shortcode_id, $config);

          if ($result) {
            echo wp_json_encode([
              'success' => true,
              'message' => esc_html__('Configuration saved successfully.', 'pn-tasks-manager'),
            ]);
          } else {
            echo wp_json_encode([
              'success' => false,
              'message' => esc_html__('Error saving configuration.', 'pn-tasks-manager'),
            ]);
          }
          exit;
          break;

        case 'approve_appointment':
          if (!$this->pn_tasks_manager_can_manage_appointment(!empty($_POST['appointment_id']) ? absint(wp_unslash($_POST['appointment_id'])) : 0)) {
            echo wp_json_encode([
              'success' => false,
              'message' => esc_html__('You do not have permission to approve appointments.', 'pn-tasks-manager'),
            ]);
            exit;
          }

          $appointment_id = !empty($_POST['appointment_id']) ? absint(wp_unslash($_POST['appointment_id'])) : 0;

          if (empty($appointment_id)) {
            echo wp_json_encode(['success' => false, 'message' => esc_html__('Invalid appointment ID.', 'pn-tasks-manager')]);
            exit;
          }

          $appointment = get_post($appointment_id);
          if (!$appointment || $appointment->post_type !== 'pn_tasks_appointment') {
            echo wp_json_encode(['success' => false, 'message' => esc_html__('Appointment not found.', 'pn-tasks-manager')]);
            exit;
          }

          $current_status = get_post_meta($appointment_id, 'pn_tasks_manager_appointment_status', true);
          if ($current_status === 'confirmed') {
            echo wp_json_encode(['success' => false, 'message' => esc_html__('This appointment is already confirmed.', 'pn-tasks-manager')]);
            exit;
          }

          // Update status to confirmed
          update_post_meta($appointment_id, 'pn_tasks_manager_appointment_status', 'confirmed');

          // Send approval email to user
          if (class_exists('PN_TASKS_MANAGER_Email_Service')) {
            PN_TASKS_MANAGER_Email_Service::pn_tasks_manager_send_approval_email($appointment_id);
          }

          // Schedule reminder
          if (class_exists('PN_TASKS_MANAGER_Appointment_Reminders')) {
            PN_TASKS_MANAGER_Appointment_Reminders::pn_tasks_manager_schedule_reminder_24h($appointment_id);
          }

          do_action('pn_tasks_manager_appointment_approved', $appointment_id);

          echo wp_json_encode(['success' => true, 'message' => esc_html__('Appointment approved successfully.', 'pn-tasks-manager')]);
          exit;
          break;

        case 'reject_appointment':
          if (!$this->pn_tasks_manager_can_manage_appointment(!empty($_POST['appointment_id']) ? absint(wp_unslash($_POST['appointment_id'])) : 0)) {
            echo wp_json_encode([
              'success' => false,
              'message' => esc_html__('You do not have permission to reject appointments.', 'pn-tasks-manager'),
            ]);
            exit;
          }

          $appointment_id = !empty($_POST['appointment_id']) ? absint(wp_unslash($_POST['appointment_id'])) : 0;

          if (empty($appointment_id)) {
            echo wp_json_encode(['success' => false, 'message' => esc_html__('Invalid appointment ID.', 'pn-tasks-manager')]);
            exit;
          }

          $appointment = get_post($appointment_id);
          if (!$appointment || $appointment->post_type !== 'pn_tasks_appointment') {
            echo wp_json_encode(['success' => false, 'message' => esc_html__('Appointment not found.', 'pn-tasks-manager')]);
            exit;
          }

          $current_status = get_post_meta($appointment_id, 'pn_tasks_manager_appointment_status', true);
          if ($current_status === 'cancelled') {
            echo wp_json_encode(['success' => false, 'message' => esc_html__('This appointment is already cancelled.', 'pn-tasks-manager')]);
            exit;
          }

          // Update status to cancelled
          update_post_meta($appointment_id, 'pn_tasks_manager_appointment_status', 'cancelled');

          // Unschedule reminder if exists
          if (class_exists('PN_TASKS_MANAGER_Appointment_Reminders')) {
            PN_TASKS_MANAGER_Appointment_Reminders::pn_tasks_manager_unschedule_reminder($appointment_id);
          }

          // Send rejection email to user
          if (class_exists('PN_TASKS_MANAGER_Email_Service')) {
            PN_TASKS_MANAGER_Email_Service::pn_tasks_manager_send_rejection_email($appointment_id);
          }

          do_action('pn_tasks_manager_appointment_rejected', $appointment_id);

          echo wp_json_encode(['success' => true, 'message' => esc_html__('Appointment rejected.', 'pn-tasks-manager')]);
          exit;
          break;

        case 'set_appointment_pending':
          if (!$this->pn_tasks_manager_can_manage_appointment(!empty($_POST['appointment_id']) ? absint(wp_unslash($_POST['appointment_id'])) : 0)) {
            echo wp_json_encode([
              'success' => false,
              'message' => esc_html__('You do not have permission to modify appointments.', 'pn-tasks-manager'),
            ]);
            exit;
          }

          $appointment_id = !empty($_POST['appointment_id']) ? absint(wp_unslash($_POST['appointment_id'])) : 0;

          if (empty($appointment_id)) {
            echo wp_json_encode(['success' => false, 'message' => esc_html__('Invalid appointment ID.', 'pn-tasks-manager')]);
            exit;
          }

          $appointment = get_post($appointment_id);
          if (!$appointment || $appointment->post_type !== 'pn_tasks_appointment') {
            echo wp_json_encode(['success' => false, 'message' => esc_html__('Appointment not found.', 'pn-tasks-manager')]);
            exit;
          }

          $current_status = get_post_meta($appointment_id, 'pn_tasks_manager_appointment_status', true);
          if ($current_status === 'pending') {
            echo wp_json_encode(['success' => false, 'message' => esc_html__('This appointment is already pending.', 'pn-tasks-manager')]);
            exit;
          }

          // Unschedule existing reminder if was confirmed
          if ($current_status === 'confirmed' && class_exists('PN_TASKS_MANAGER_Appointment_Reminders')) {
            PN_TASKS_MANAGER_Appointment_Reminders::pn_tasks_manager_unschedule_reminder($appointment_id);
          }

          // Update status to pending
          update_post_meta($appointment_id, 'pn_tasks_manager_appointment_status', 'pending');

          do_action('pn_tasks_manager_appointment_set_pending', $appointment_id);

          echo wp_json_encode(['success' => true, 'message' => esc_html__('Appointment set to pending.', 'pn-tasks-manager')]);
          exit;
          break;

        case 'delete_appointment':
          // pn-tasks-appointment-delete-tooltip-20261220
          $appointment_id = !empty($_POST['appointment_id']) ? absint(wp_unslash($_POST['appointment_id'])) : 0;
          if (!$this->pn_tasks_manager_can_manage_appointment($appointment_id)) {
            echo wp_json_encode(['success' => false, 'message' => esc_html__('You do not have permission to delete appointments.', 'pn-tasks-manager')]);
            exit;
          }
          $appointment = $appointment_id ? get_post($appointment_id) : null;
          if (!$appointment || $appointment->post_type !== 'pn_tasks_appointment') {
            echo wp_json_encode(['success' => false, 'message' => esc_html__('Appointment not found.', 'pn-tasks-manager')]);
            exit;
          }
          // A session credit spent on this appointment goes back to the
          // client unless cancellation already restored it (idempotent).
          if (class_exists('PN_TASKS_MANAGER_WooCommerce')) {
            PN_TASKS_MANAGER_WooCommerce::on_appointment_cancelled($appointment_id);
          }
          $result = PN_TASKS_MANAGER_Appointment_Manager::pn_tasks_manager_delete_appointment($appointment_id, true);
          if (is_wp_error($result)) {
            echo wp_json_encode(['success' => false, 'message' => esc_html__('Error deleting appointment. Please try again.', 'pn-tasks-manager')]);
            exit;
          }
          echo wp_json_encode(['success' => true, 'message' => esc_html__('Appointment deleted permanently.', 'pn-tasks-manager')]);
          exit;
          break;

        case 'get_appointments_list':
          if (!current_user_can('manage_options') && !is_user_logged_in()) {
            echo wp_json_encode([
              'success' => false,
              'message' => esc_html__('You do not have permission to view appointments.', 'pn-tasks-manager'),
            ]);
            exit;
          }

          $shortcode_id = !empty($_POST['shortcode_id']) ? sanitize_text_field(wp_unslash($_POST['shortcode_id'])) : '';
          $status_filter = !empty($_POST['status_filter']) ? sanitize_text_field(wp_unslash($_POST['status_filter'])) : 'all';

          $meta_query = [];

          if (!empty($shortcode_id)) {
            $meta_query[] = [
              'key' => 'pn_tasks_manager_appointment_shortcode_id',
              'value' => $shortcode_id,
              'compare' => '=',
            ];
          }

          if ($status_filter !== 'all') {
            $meta_query[] = [
              'key' => 'pn_tasks_manager_appointment_status',
              'value' => $status_filter,
              'compare' => '=',
            ];
          }

          if (!current_user_can('manage_options')) {
            $meta_query[] = ['key' => 'pn_tasks_manager_appointment_owner_user_id', 'value' => get_current_user_id(), 'compare' => '='];
          }
          $args = [
            'post_type' => 'pn_tasks_appointment',
            'post_status' => 'publish',
            'posts_per_page' => 50,
            'no_found_rows' => true,
            'fields' => 'ids',
            'meta_query' => $meta_query,
            'orderby' => 'meta_value',
            'meta_key' => 'pn_tasks_manager_appointment_date',
            'order' => 'DESC',
          ];

          $appointment_ids = get_posts($args);

          // Prime meta cache to avoid N+1 queries
          if (!empty($appointment_ids)) {
            update_meta_cache('post', $appointment_ids);
          }

          $appointments = [];

          foreach ($appointment_ids as $aid) {
            $appointment = PN_TASKS_MANAGER_Appointment_Manager::pn_tasks_manager_get_appointment($aid);
            if (!is_wp_error($appointment)) {
              $appointments[] = $appointment;
            }
          }

          echo wp_json_encode(['success' => true, 'appointments' => $appointments]);
          exit;
          break;

        case 'upload_shortcode_image':
          if (!current_user_can('manage_options') || empty($_FILES['file'])) {
            echo wp_json_encode([
              'success' => false,
              'message' => esc_html__('Permission denied or no file provided.', 'pn-tasks-manager'),
            ]);
            exit;
          }

          require_once ABSPATH . 'wp-admin/includes/file.php';
          require_once ABSPATH . 'wp-admin/includes/image.php';
          require_once ABSPATH . 'wp-admin/includes/media.php';

          $attachment_id = media_handle_upload('file', 0);

          if (is_wp_error($attachment_id)) {
            echo wp_json_encode([
              'success' => false,
              'message' => $attachment_id->get_error_message(),
            ]);
            exit;
          }

          echo wp_json_encode([
            'success' => true,
            'attachment_id' => $attachment_id,
            'url' => wp_get_attachment_url($attachment_id),
          ]);
          exit;
          break;

        case 'pn_tm_install_plugin':
          if (!current_user_can('install_plugins')) {
            echo wp_json_encode(['error_key' => 'permission_denied']);
            exit;
          }

          $slug = isset($_POST['slug']) ? sanitize_text_field(wp_unslash($_POST['slug'])) : '';
          $allowed_slugs = ['pn-customers-manager', 'mailpn', 'userspn', 'pn-cookies-manager', 'pn-learning-manager'];

          if (!in_array($slug, $allowed_slugs, true)) {
            echo wp_json_encode(['error_key' => 'invalid_slug']);
            exit;
          }

          include_once ABSPATH . 'wp-admin/includes/plugin-install.php';
          include_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
          include_once ABSPATH . 'wp-admin/includes/plugin.php';

          $api = plugins_api('plugin_information', [
            'slug' => $slug,
            'fields' => ['sections' => false],
          ]);

          if (is_wp_error($api)) {
            echo wp_json_encode(['error_key' => 'api_error', 'error_content' => $api->get_error_message()]);
            exit;
          }

          $upgrader = new Plugin_Upgrader(new WP_Ajax_Upgrader_Skin());
          $result = $upgrader->install($api->download_link);

          if (is_wp_error($result)) {
            echo wp_json_encode(['error_key' => 'install_error', 'error_content' => $result->get_error_message()]);
            exit;
          }

          if ($result === false) {
            echo wp_json_encode(['error_key' => 'install_failed', 'error_content' => 'Installation failed.']);
            exit;
          }

          echo wp_json_encode(['error_key' => '']);
          exit;
          break;

        case 'pn_tm_activate_plugin':
          if (!current_user_can('activate_plugins')) {
            echo wp_json_encode(['error_key' => 'permission_denied']);
            exit;
          }

          $slug = isset($_POST['slug']) ? sanitize_text_field(wp_unslash($_POST['slug'])) : '';
          $plugin_files = [
            'pn-customers-manager' => 'pn-customers-manager/pn-customers-manager.php',
            'mailpn' => 'mailpn/mailpn.php',
            'userspn' => 'userspn/userspn.php',
            'pn-cookies-manager' => 'pn-cookies-manager/pn-cookies-manager.php',
            'pn-learning-manager' => 'pn-learning-manager/pn-learning-manager.php',
          ];

          if (!isset($plugin_files[$slug])) {
            echo wp_json_encode(['error_key' => 'invalid_slug']);
            exit;
          }

          $plugin_file = $plugin_files[$slug];
          $result = activate_plugin($plugin_file);

          if (is_wp_error($result)) {
            echo wp_json_encode(['error_key' => 'activate_error', 'error_content' => $result->get_error_message()]);
            exit;
          }

          echo wp_json_encode(['error_key' => '']);
          exit;
          break;

        case 'get_booking_custom_fields':
          header('Content-Type: application/json; charset=utf-8');
          status_header(200);

          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['success' => false, 'message' => __('Permission denied.', 'pn-tasks-manager')]);
            exit;
          }

          $booking_instance = isset($_POST['booking_instance']) ? sanitize_text_field(wp_unslash($_POST['booking_instance'])) : '';

          if (empty($booking_instance)) {
            /* translators: error message when the booking instance identifier is missing or invalid */
            echo wp_json_encode(['success' => false, 'message' => __('Invalid booking instance.', 'pn-tasks-manager')]);
            exit;
          }

          $fields_json = get_option('pn_tasks_manager_booking_fields_' . $booking_instance, '[]');
          $fields = json_decode($fields_json, true);

          if (!is_array($fields)) {
            $fields = [];
          }

          echo wp_json_encode(['success' => true, 'fields' => $fields]);
          exit;
          break;

        case 'save_booking_custom_fields':
          header('Content-Type: application/json; charset=utf-8');
          status_header(200);

          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['success' => false, 'message' => __('Permission denied.', 'pn-tasks-manager')]);
            exit;
          }

          $booking_instance = isset($_POST['booking_instance']) ? sanitize_text_field(wp_unslash($_POST['booking_instance'])) : '';
          $fields_data = isset($_POST['fields']) ? wp_unslash($_POST['fields']) : '[]';

          if (empty($booking_instance)) {
            echo wp_json_encode(['success' => false, 'message' => __('Invalid booking instance.', 'pn-tasks-manager')]);
            exit;
          }

          // Validate JSON
          $fields = json_decode($fields_data, true);
          if (!is_array($fields)) {
            /* translators: error message when the submitted custom fields JSON data is malformed */
            echo wp_json_encode(['success' => false, 'message' => __('Invalid fields data.', 'pn-tasks-manager')]);
            exit;
          }

          // Save to database
          update_option('pn_tasks_manager_booking_fields_' . $booking_instance, wp_json_encode($fields));

          echo wp_json_encode(['success' => true, 'message' => __('Custom fields saved successfully.', 'pn-tasks-manager')]);
          exit;
          break;

        case 'get_admin_appointment_note':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode([
              'success' => false,
              'message' => esc_html__('Permission denied.', 'pn-tasks-manager'),
            ]);
            exit;
          }

          $appointment_id = !empty($_POST['appointment_id']) ? absint(wp_unslash($_POST['appointment_id'])) : 0;

          if (empty($appointment_id)) {
            echo wp_json_encode(['success' => false, 'message' => esc_html__('Invalid appointment ID.', 'pn-tasks-manager')]);
            exit;
          }

          $appointment = get_post($appointment_id);
          if (!$appointment || $appointment->post_type !== 'pn_tasks_appointment') {
            echo wp_json_encode(['success' => false, 'message' => esc_html__('Appointment not found.', 'pn-tasks-manager')]);
            exit;
          }

          $note = get_post_meta($appointment_id, 'pn_tasks_manager_appointment_admin_notes', true);

          echo wp_json_encode([
            'success' => true,
            'note' => $note ? $note : '',
          ]);
          exit;
          break;

        case 'save_admin_appointment_note':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode([
              'success' => false,
              'message' => esc_html__('Permission denied.', 'pn-tasks-manager'),
            ]);
            exit;
          }

          $appointment_id = !empty($_POST['appointment_id']) ? absint(wp_unslash($_POST['appointment_id'])) : 0;

          if (empty($appointment_id)) {
            echo wp_json_encode(['success' => false, 'message' => esc_html__('Invalid appointment ID.', 'pn-tasks-manager')]);
            exit;
          }

          $appointment = get_post($appointment_id);
          if (!$appointment || $appointment->post_type !== 'pn_tasks_appointment') {
            echo wp_json_encode(['success' => false, 'message' => esc_html__('Appointment not found.', 'pn-tasks-manager')]);
            exit;
          }

          $note = isset($_POST['note']) ? wp_kses_post(wp_unslash($_POST['note'])) : '';
          update_post_meta($appointment_id, 'pn_tasks_manager_appointment_admin_notes', $note);

          echo wp_json_encode([
            'success' => true,
            'message' => esc_html__('Note saved successfully.', 'pn-tasks-manager'),
          ]);
          exit;
          break;

        case 'get_admin_date_details':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode([
              'error_key' => 'permission_denied',
              'error_content' => esc_html__('You do not have permission to view this information.', 'pn-tasks-manager'),
            ]);
            exit;
          }

          $date = !empty($_POST['date']) ? sanitize_text_field(wp_unslash($_POST['date'])) : '';
          $shortcode_id = !empty($_POST['shortcode_id']) ? sanitize_text_field(wp_unslash($_POST['shortcode_id'])) : '';

          if (empty($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            echo wp_json_encode([
              'error_key' => 'invalid_date',
              'error_content' => esc_html__('Invalid date.', 'pn-tasks-manager'),
            ]);
            exit;
          }

          // Get appointments for this date
          $appointment_ids = PN_TASKS_MANAGER_Appointment_Manager::pn_tasks_manager_get_appointments_by_date($date, 'all');
          $appointments = [];
          foreach ($appointment_ids as $aid) {
            $apt = PN_TASKS_MANAGER_Appointment_Manager::pn_tasks_manager_get_appointment($aid);
            if (!is_wp_error($apt)) {
              $appointments[] = $apt;
            }
          }

          // Get available slots
          $available_slots = [];
          if (class_exists('PN_TASKS_MANAGER_Appointment_Availability')) {
            $all_slots = PN_TASKS_MANAGER_Appointment_Availability::pn_tasks_manager_get_available_slots($date, $shortcode_id);
            foreach ($all_slots as $slot) {
              if ($slot['available']) {
                $available_slots[] = $slot['time'];
              }
            }
          }

          // Generate HTML
          ob_start();
          ?>
          <div class="pn-tasks-manager-admin-date-details">
            <button class="pn-tasks-manager-popup-close-wrapper" aria-label="<?php esc_attr_e( 'Close', 'pn-tasks-manager' ); ?>"><i class="material-icons-outlined">close</i></button>
            <div class="pn-tasks-manager-p-30">
              <h3><?php echo esc_html(date_i18n(get_option('date_format'), strtotime($date))); ?></h3>

              <h4 class="pn-tasks-manager-mt-20 pn-tasks-manager-mb-10"><?php esc_html_e('Appointments', 'pn-tasks-manager'); ?></h4>
              <?php if (empty($appointments)): ?>
                <p class="pn-tasks-manager-booking-message info" style="margin-bottom: 20px;"><?php esc_html_e('No appointments for this date.', 'pn-tasks-manager'); ?></p>
              <?php else: ?>
                <div class="pn-tasks-manager-booking-admin-table-wrapper"><table class="pn-tasks-manager-booking-admin-table" style="margin-bottom: 20px;">
                  <thead>
                    <tr>
                      <th><?php esc_html_e('Time', 'pn-tasks-manager'); ?></th>
                      <th><?php esc_html_e('Client', 'pn-tasks-manager'); ?></th>
                      <th><?php esc_html_e('Status', 'pn-tasks-manager'); ?></th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($appointments as $apt): ?>
                      <tr>
                        <td><?php echo esc_html($apt['start_time'] . ' - ' . $apt['end_time']); ?></td>
                        <td><?php echo esc_html($apt['user_name']); ?></td>
                        <td>
                          <span class="pn-tasks-manager-booking-admin-status pn-tasks-manager-booking-admin-status-<?php echo esc_attr($apt['status']); ?>">
                            <?php echo esc_html(ucfirst($apt['status'])); ?>
                          </span>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table></div>
              <?php endif; ?>

              <h4 class="pn-tasks-manager-mb-10"><?php esc_html_e('Available Slots', 'pn-tasks-manager'); ?></h4>
              <?php if (empty($available_slots)): ?>
                <p class="pn-tasks-manager-booking-message info"><?php esc_html_e('No available slots for this date.', 'pn-tasks-manager'); ?></p>
              <?php else: ?>
                <div class="pn-tasks-manager-booking-admin-available-slots">
                  <?php foreach ($available_slots as $slot_time): ?>
                    <span class="pn-tasks-manager-booking-admin-slot-badge"><?php echo esc_html($slot_time); ?></span>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>
          </div>
          <?php
          $html = ob_get_clean();

          echo wp_json_encode([
            'error_key' => '',
            'html' => $html,
          ]);
          exit;
          break;

        case 'export_appointments_ics':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode([
              'success' => false,
              'message' => esc_html__('Permission denied.', 'pn-tasks-manager'),
            ]);
            exit;
          }

          $shortcode_id = !empty($_POST['shortcode_id']) ? sanitize_text_field(wp_unslash($_POST['shortcode_id'])) : '';

          $meta_query = [];
          if (!empty($shortcode_id)) {
            $meta_query[] = [
              'key' => 'pn_tasks_manager_appointment_shortcode_id',
              'value' => $shortcode_id,
              'compare' => '=',
            ];
          }
          // Only confirmed and pending
          $meta_query[] = [
            'key' => 'pn_tasks_manager_appointment_status',
            'value' => ['confirmed', 'pending'],
            'compare' => 'IN',
          ];

          $args = [
            'post_type' => 'pn_tasks_appointment',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'no_found_rows' => true,
            'fields' => 'ids',
            'meta_query' => $meta_query,
            'orderby' => 'meta_value',
            'meta_key' => 'pn_tasks_manager_appointment_date',
            'order' => 'ASC',
          ];

          $appointment_ids = get_posts($args);

          if (empty($appointment_ids)) {
            echo wp_json_encode([
              'success' => false,
              'message' => esc_html__('No appointments to export.', 'pn-tasks-manager'),
            ]);
            exit;
          }

          $ics = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//PN Tasks Manager//Appointments//EN\r\nCALSCALE:GREGORIAN\r\nMETHOD:PUBLISH\r\n";

          foreach ($appointment_ids as $aid) {
            $apt = PN_TASKS_MANAGER_Appointment_Manager::pn_tasks_manager_get_appointment($aid);
            if (is_wp_error($apt)) continue;

            $dtstart = str_replace('-', '', $apt['date']) . 'T' . str_replace(':', '', $apt['start_time']) . '00';
            $dtend = str_replace('-', '', $apt['date']) . 'T' . str_replace(':', '', $apt['end_time']) . '00';
            $uid = 'apt-' . $aid . '@' . wp_parse_url(home_url(), PHP_URL_HOST);
            $summary = sprintf('%s - %s', $apt['user_name'], $apt['start_time']);
            $description = '';
            if (!empty($apt['user_email'])) {
              $description .= 'Email: ' . $apt['user_email'] . '\\n';
            }
            if (!empty($apt['notes'])) {
              $description .= 'Notes: ' . str_replace(["\r\n", "\n", "\r"], '\\n', $apt['notes']);
            }

            $ics .= "BEGIN:VEVENT\r\n";
            $ics .= "UID:" . $uid . "\r\n";
            $ics .= "DTSTART:" . $dtstart . "\r\n";
            $ics .= "DTEND:" . $dtend . "\r\n";
            $ics .= "SUMMARY:" . $summary . "\r\n";
            if (!empty($description)) {
              $ics .= "DESCRIPTION:" . $description . "\r\n";
            }
            $ics .= "STATUS:" . ($apt['status'] === 'confirmed' ? 'CONFIRMED' : 'TENTATIVE') . "\r\n";
            $ics .= "END:VEVENT\r\n";
          }

          $ics .= "END:VCALENDAR\r\n";

          echo wp_json_encode([
            'success' => true,
            'ics_content' => $ics,
          ]);
          exit;
          break;

        case 'get_calendar_sync_urls':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode([
              'success' => false,
              'message' => esc_html__('Permission denied.', 'pn-tasks-manager'),
            ]);
            exit;
          }

          $shortcode_id = !empty($_POST['shortcode_id']) ? sanitize_text_field(wp_unslash($_POST['shortcode_id'])) : '';
          $provider = !empty($_POST['provider']) ? sanitize_text_field(wp_unslash($_POST['provider'])) : 'google';

          $meta_query = [];
          if (!empty($shortcode_id)) {
            $meta_query[] = [
              'key' => 'pn_tasks_manager_appointment_shortcode_id',
              'value' => $shortcode_id,
              'compare' => '=',
            ];
          }
          $meta_query[] = [
            'key' => 'pn_tasks_manager_appointment_status',
            'value' => ['confirmed', 'pending'],
            'compare' => 'IN',
          ];

          $args = [
            'post_type' => 'pn_tasks_appointment',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'no_found_rows' => true,
            'fields' => 'ids',
            'meta_query' => $meta_query,
            'orderby' => 'meta_value',
            'meta_key' => 'pn_tasks_manager_appointment_date',
            'order' => 'ASC',
          ];

          $appointment_ids = get_posts($args);

          if (empty($appointment_ids)) {
            echo wp_json_encode([
              'success' => false,
              'message' => esc_html__('No appointments to sync.', 'pn-tasks-manager'),
            ]);
            exit;
          }

          $urls = [];
          foreach ($appointment_ids as $aid) {
            $apt = PN_TASKS_MANAGER_Appointment_Manager::pn_tasks_manager_get_appointment($aid);
            if (is_wp_error($apt)) continue;

            $date_clean = str_replace('-', '', $apt['date']);
            $start_clean = str_replace(':', '', $apt['start_time']) . '00';
            $end_clean = str_replace(':', '', $apt['end_time']) . '00';
            $title = sprintf('%s - %s', $apt['user_name'], get_bloginfo('name'));
            $details = '';
            if (!empty($apt['user_email'])) {
              $details .= 'Email: ' . $apt['user_email'];
            }
            if (!empty($apt['notes'])) {
              $details .= ($details ? "\n" : '') . 'Notes: ' . $apt['notes'];
            }

            if ($provider === 'google') {
              $url = 'https://calendar.google.com/calendar/render?action=TEMPLATE';
              $url .= '&text=' . rawurlencode($title);
              $url .= '&dates=' . $date_clean . 'T' . $start_clean . '/' . $date_clean . 'T' . $end_clean;
              if (!empty($details)) {
                $url .= '&details=' . rawurlencode($details);
              }
            } else {
              // Outlook / Microsoft
              $url = 'https://outlook.live.com/calendar/0/deeplink/compose?path=/calendar/action/compose&rru=addevent';
              $url .= '&subject=' . rawurlencode($title);
              $url .= '&startdt=' . $apt['date'] . 'T' . $apt['start_time'] . ':00';
              $url .= '&enddt=' . $apt['date'] . 'T' . $apt['end_time'] . ':00';
              if (!empty($details)) {
                $url .= '&body=' . rawurlencode($details);
              }
            }

            $urls[] = [
              'url' => $url,
              'title' => $apt['user_name'],
              'date' => $apt['date'],
              'time' => $apt['start_time'] . ' - ' . $apt['end_time'],
            ];
          }

          echo wp_json_encode([
            'success' => true,
            'urls' => $urls,
          ]);
          exit;
          break;

        case 'pn_tasks_manager_booking_fetch_holidays':
          header('Content-Type: application/json; charset=utf-8');
          status_header(200);

          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['success' => false, 'message' => __('Permission denied.', 'pn-tasks-manager')]);
            exit;
          }

          $country = isset($_POST['country']) ? strtoupper(sanitize_text_field(wp_unslash($_POST['country']))) : 'US';
          $year = isset($_POST['year']) ? absint(wp_unslash($_POST['year'])) : (int) gmdate('Y');

          if (!preg_match('/^[A-Z]{2}$/', $country)
            || $year < (int) gmdate('Y') - 5
            || $year > (int) gmdate('Y') + 5) {
            echo wp_json_encode(['success' => false, 'message' => __('Invalid country or year.', 'pn-tasks-manager')]);
            exit;
          }

          $api_url = 'https://date.nager.at/api/v3/PublicHolidays/' . $year . '/' . $country;
          $response = wp_remote_get($api_url, ['timeout' => 15]);

          if (is_wp_error($response)) {
            echo wp_json_encode([
              'success' => false,
              'message' => __('Failed to connect to holidays API: ', 'pn-tasks-manager') . $response->get_error_message()
            ]);
            exit;
          }

          $response_code = wp_remote_retrieve_response_code($response);
          if ($response_code !== 200) {
            echo wp_json_encode([
              'success' => false,
              /* translators: %d: the HTTP error code returned by the API */
              'message' => sprintf(__('API returned error code: %d', 'pn-tasks-manager'), $response_code)
            ]);
            exit;
          }

          $holidays_data = json_decode(wp_remote_retrieve_body($response), true);
          if (empty($holidays_data) || !is_array($holidays_data)) {
            echo wp_json_encode(['success' => false, 'message' => __('No holidays found for this country.', 'pn-tasks-manager')]);
            exit;
          }

          $formatted_holidays = [];
          foreach ($holidays_data as $holiday) {
            if (isset($holiday['date'])) {
              $date_parts = explode('-', $holiday['date']);
              $recurring_key = $date_parts[1] . '-' . $date_parts[2];
              $formatted_holidays[$recurring_key] = [
                'name' => isset($holiday['localName']) && !empty($holiday['localName']) ? $holiday['localName'] : $holiday['name'],
                'all_day' => true,
                'custom' => false,
                'recurring' => true,
              ];
            }
          }

          $existing_holidays_json = get_option('pn_tasks_manager_booking_holidays', '{}');
          $existing_holidays = json_decode($existing_holidays_json, true);
          if (!is_array($existing_holidays)) {
            $existing_holidays = [];
          }
          $merged_holidays = array_merge($existing_holidays, $formatted_holidays);
          update_option('pn_tasks_manager_booking_holidays', wp_json_encode($merged_holidays));

          echo wp_json_encode([
            'success' => true,
            'holidays' => $merged_holidays,
            /* translators: %d: the number of holidays imported */
            'message' => sprintf(__('Successfully imported %d holidays.', 'pn-tasks-manager'), count($formatted_holidays))
          ]);
          exit;
          break;
      }

      echo wp_json_encode([
        'error_key' => 'pn_tasks_manager_save_error',
      ]);

      exit;
    }
  }

  /**
   * Handle AJAX request for creating taxonomy terms
   * 
   * @since    1.0.0
   */
  public function pn_tasks_manager_create_taxonomy_term_ajax()
  {
    // Set proper headers for JSON response
    if (!headers_sent()) {
      header('Content-Type: application/json; charset=utf-8');
      status_header(200);
    }

    if (!is_user_logged_in()) {
      wp_send_json_error(['message' => __('You must be logged in to create a category.', 'pn-tasks-manager')]);
    }

    if (!current_user_can('manage_categories')) {
      wp_send_json_error(['message' => __('You do not have permission to create categories.', 'pn-tasks-manager')]);
    }

    // Verify nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'pn-tasks-manager-nonce')) {
      wp_send_json_error(['message' => __('Security check failed.', 'pn-tasks-manager')]);
    }

    $taxonomy = isset($_POST['taxonomy']) ? sanitize_text_field(wp_unslash($_POST['taxonomy'])) : '';
    $term_name = isset($_POST['term_name']) ? sanitize_text_field(wp_unslash($_POST['term_name'])) : '';

    if (empty($taxonomy) || empty($term_name)) {
      wp_send_json_error(['message' => __('Taxonomy and term name are required.', 'pn-tasks-manager')]);
    }

    // Check if term already exists
    $existing_term = get_term_by('name', $term_name, $taxonomy);
    if ($existing_term) {
      wp_send_json_success([
        'term_id' => $existing_term->term_id,
        'message' => __('Category already exists.', 'pn-tasks-manager')
      ]);
    }

    // Create new term
    $term_result = wp_insert_term($term_name, $taxonomy);

    if (is_wp_error($term_result)) {
      wp_send_json_error(['message' => $term_result->get_error_message()]);
    }

    wp_send_json_success([
      'term_id' => $term_result['term_id'],
      'message' => __('Category created successfully.', 'pn-tasks-manager')
    ]);
  }
}
