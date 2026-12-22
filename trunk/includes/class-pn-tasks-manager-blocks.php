<?php
/**
 * Gutenberg Blocks registration.
 *
 * Registers simple server-side blocks that render existing shortcodes.
 *
 * @since 1.0.0
 */
class PN_TASKS_MANAGER_Blocks {
  public function register_blocks() {
    // Ensure block category exists (WP 5.8 fallback)
    add_filter('block_categories_all', function($categories) {
      $slug = 'pn-tasks-manager';
      foreach ($categories as $cat) {
        if (!empty($cat['slug']) && $cat['slug'] === $slug) {
          return $categories;
        }
      }
      $categories[] = [
        'slug' => $slug,
        'title' => __('PN Tasks Manager', 'pn-tasks-manager'),
        'icon' => null,
      ];
      return $categories;
    });

    // Add render hook for our blocks
    add_filter('render_block', [$this, 'render_block_callback'], 10, 2);
  }

  /**
   * Render callback for all PN Tasks Manager blocks
   */
  public function render_block_callback($block_content, $block) {
    // Check if this is one of our blocks
    if (empty($block['blockName']) || strpos($block['blockName'], 'pn-tasks-manager/') !== 0) {
      return $block_content;
    }

    // Map block names to shortcodes
    $shortcode_map = [
      'pn-tasks-manager/joinable-tasks' => '[pn-tasks-manager-joinable-tasks]',
      'pn-tasks-manager/users-ranking' => '[pn-tasks-manager-users-ranking]',
      'pn-tasks-manager/calendar' => '[pn-tasks-manager-calendar]',
      'pn-tasks-manager/task' => '[pn-tasks-manager-task]',
      'pn-tasks-manager/task-list' => '[pn-tasks-manager-task-list]',
      'pn-tasks-manager/booking' => '[pn-tasks-manager-booking]',
    ];

    $shortcode = isset($shortcode_map[$block['blockName']]) ? $shortcode_map[$block['blockName']] : '';

    if ($shortcode) {
      return '<div class="pn-tasks-manager-block-content">' . do_shortcode($shortcode) . '</div>';
    }

    return $block_content;
  }

  private function register_shortcode_block($name, $title, $shortcode) {
    // Not used anymore - blocks are registered in JavaScript only
  }

  public function enqueue_editor_assets() {
    // Register and enqueue editor script
    wp_enqueue_script(
      'pn-tasks-manager-blocks',
      PN_TASKS_MANAGER_URL . 'assets/js/pn-tasks-manager-blocks.js',
      ['wp-blocks', 'wp-element', 'wp-i18n', 'wp-block-editor', 'wp-components'],
      PN_TASKS_MANAGER_VERSION,
      true
    );

    // Register and enqueue editor styles
    wp_register_style(
      'pn-tasks-manager-blocks-editor',
      false, // No external file, using inline styles
      [],
      PN_TASKS_MANAGER_VERSION
    );
    wp_enqueue_style('pn-tasks-manager-blocks-editor');

    // Add inline styles for block editor
    wp_add_inline_style('pn-tasks-manager-blocks-editor', '
      .pn-tasks-manager-block-wrapper {
        padding: 20px;
        border: 2px dashed #ccc !important;
        border-radius: 4px;
        background-color: #f9f9f9;
        cursor: pointer;
        transition: all 0.2s ease;
        min-height: 100px;
        display: block;
      }
      .pn-tasks-manager-block-wrapper:hover {
        border-color: var(--wp-admin-theme-color, #007cba) !important;
        background-color: #f0f0f0;
      }
      .block-editor-block-list__block.is-selected .pn-tasks-manager-block-wrapper {
        border-color: var(--wp-admin-theme-color, #007cba) !important;
        border-style: solid !important;
        background-color: #fff;
      }
      .pn-tasks-manager-call-to-action {
        pointer-events: none;
      }
    ');
  }
}


