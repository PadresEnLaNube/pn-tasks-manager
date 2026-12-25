<?php
/**
 * Class PN_TASKS_MANAGER_Popups
 *
 * The plugin popup system. Every popup has the same structure:
 *   .pn-tasks-manager-popup
 *     .pn-tasks-manager-popup-overlay
 *     .pn-tasks-manager-popup-content
 *       .pn-tasks-manager-popup-header  fixed at the top (title + close)
 *       .pn-tasks-manager-popup-body    the only scrolling region
 *       .pn-tasks-manager-popup-footer  fixed at the bottom (buttons)
 *
 * Markup that does not use header/body/footer yet is normalised into it
 * by assets/js/pn-tasks-manager-popups.js, so the close button and the
 * footer buttons stay visible on mobile, keyboard included.
 */
class PN_TASKS_MANAGER_Popups {
    protected static $_instance = null;

    public static function instance() {
        if (is_null(self::$_instance)) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    /**
     * Render a popup.
     *
     * Options: id, class, size (small|medium|large|full-size), title,
     * subtitle, footer (HTML for the fixed footer), closeButton.
     * $content goes in the scrolling body.
     */
    public static function open($content, $options = array()) {
        $defaults = array(
            'id' => uniqid('pn-tasks-manager-popup-'),
            'class' => '',
            'size' => 'medium',
            'title' => '',
            'subtitle' => '',
            'footer' => '',
            'closeButton' => true,
            'overlayClose' => true,
            'escClose' => true,
        );
        $options = wp_parse_args($options, $defaults);
        $size = in_array($options['size'], ['small', 'medium', 'large', 'full-size'], true)
            ? $options['size'] : 'medium';

        ob_start();
        ?>
        <div id="<?php echo esc_attr($options['id']); ?>"
             class="pn-tasks-manager-popup pn-tasks-manager-popup-size-<?php echo esc_attr($size); ?> pn-tasks-manager-display-none-soft <?php echo esc_attr($options['class']); ?>"
             <?php if (!$options['closeButton']) : ?>data-pn-tasks-manager-close-button="false"<?php endif; ?>>
            <div class="pn-tasks-manager-popup-overlay"></div>
            <div class="pn-tasks-manager-popup-content" role="dialog" aria-modal="true"<?php if ($options['title'] !== '') : ?> aria-labelledby="<?php echo esc_attr($options['id']); ?>-title"<?php endif; ?>>
                <div class="pn-tasks-manager-popup-header">
                    <div class="pn-tasks-manager-popup-title">
                        <?php if ($options['title'] !== '') : ?>
                            <h2 id="<?php echo esc_attr($options['id']); ?>-title"><?php echo esc_html($options['title']); ?></h2>
                        <?php endif; ?>
                        <?php if ($options['subtitle'] !== '') : ?>
                            <p><?php echo esc_html($options['subtitle']); ?></p>
                        <?php endif; ?>
                    </div>
                    <?php if ($options['closeButton']) : ?>
                        <button type="button" class="pn-tasks-manager-popup-close-wrapper"
                                aria-label="<?php esc_attr_e('Close', 'pn-tasks-manager'); ?>"
                                title="<?php esc_attr_e('Close', 'pn-tasks-manager'); ?>">
                            <i class="material-icons-outlined" aria-hidden="true">close</i>
                        </button>
                    <?php endif; ?>
                </div>
                <div class="pn-tasks-manager-popup-body">
                    <?php echo wp_kses_post($content); ?>
                </div>
                <?php if ($options['footer'] !== '') : ?>
                    <div class="pn-tasks-manager-popup-footer">
                        <?php echo wp_kses_post($options['footer']); ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Close a popup by id, or the top one when no id is given.
     */
    public static function close($id = null) {
        $script = $id
            ? "PN_TASKS_MANAGER_Popups.close('" . esc_js($id) . "');"
            : "PN_TASKS_MANAGER_Popups.close();";
        wp_add_inline_script('pn-tasks-manager-popups', $script);
        return '';
    }
}
