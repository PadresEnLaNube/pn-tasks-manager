<?php
/**
 * PN TASKS MANAGER Custom Selector.
 *
 * A custom select plugin with multiple selection and search capabilities.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    PN_TASKS_MANAGER
 * @subpackage pn-tasks-manager/includes
 * @author     Padres en la Nube
 */

if (!defined('ABSPATH')) {
    exit;
}

class PN_TASKS_MANAGER_Selector {
    private static $instance = null;

    public static function instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'));
    }

    public function enqueue_scripts() {
        // Only where the Tasks assets load: own admin screens / Tasks pages.
        if (class_exists('PN_TASKS_MANAGER_Common') && !PN_TASKS_MANAGER_Common::pn_tasks_manager_should_enqueue()) {
            return;
        }
        wp_enqueue_style(
            'pn-tasks-manager-selector',
            ( defined( 'PN_TASKS_MANAGER_URL' ) ? PN_TASKS_MANAGER_URL : plugin_dir_url( __FILE__ ) ) . 'assets/css/pn-tasks-manager-selector.css',
            array(),
            ( defined( 'PN_TASKS_MANAGER_DIR' ) && file_exists( PN_TASKS_MANAGER_DIR . 'assets/css/pn-tasks-manager-selector.css' ) ? filemtime( PN_TASKS_MANAGER_DIR . 'assets/css/pn-tasks-manager-selector.css' ) : ( '1.0.0' ) )
        );

        wp_enqueue_script(
            'pn-tasks-manager-selector',
            ( defined( 'PN_TASKS_MANAGER_URL' ) ? PN_TASKS_MANAGER_URL : plugin_dir_url( __FILE__ ) ) . 'assets/js/pn-tasks-manager-selector.js',
            array('jquery'),
            ( defined( 'PN_TASKS_MANAGER_DIR' ) && file_exists( PN_TASKS_MANAGER_DIR . 'assets/js/pn-tasks-manager-selector.js' ) ? filemtime( PN_TASKS_MANAGER_DIR . 'assets/js/pn-tasks-manager-selector.js' ) : ( '1.0.0' ) ),
            true
        );

        wp_localize_script('pn-tasks-manager-selector', 'PN_TASKS_MANAGER_Selector', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('pn-tasks-manager-selector-nonce')
        ));
    }
}