<?php
/**
 * Version Check Script
 * This script helps diagnose caching and file loading issues
 *
 * Instructions:
 * 1. Place this file in your WordPress plugin directory
 * 2. Access it via browser: http://your-site.com/wp-content/plugins/pn-tasks-manager/version-check.php
 * 3. Check the output to see which files are loaded and their versions
 */

// Load WordPress
if (!defined('ABSPATH')) {
    require_once(__DIR__ . '/../../../wp-load.php');
}

echo "<style>
    body { font-family: monospace; margin: 20px; }
    .success { color: green; }
    .error { color: red; }
    .warning { color: orange; }
    pre { background: #f5f5f5; padding: 10px; border-radius: 5px; }
    h2 { border-bottom: 2px solid #333; padding-bottom: 5px; }
</style>";

echo "<h1>PN Tasks Manager - Version Check</h1>";
echo "<p>Generated: " . date('Y-m-d H:i:s') . "</p>";

echo "<h2>1. File Locations</h2>";

// Check plugin file path
$plugin_file = WP_PLUGIN_DIR . '/pn-tasks-manager/pn-tasks-manager.php';
echo "<p><strong>Plugin Main File:</strong> " . $plugin_file . "</p>";
echo "<p><strong>File exists:</strong> " . (file_exists($plugin_file) ? '<span class="success">✓ YES</span>' : '<span class="error">✗ NO</span>') . "</p>";

if (file_exists($plugin_file)) {
    echo "<p><strong>Last modified:</strong> " . date('Y-m-d H:i:s', filemtime($plugin_file)) . "</p>";
}

// Check AJAX file
$ajax_file = WP_PLUGIN_DIR . '/pn-tasks-manager/includes/class-pn-tasks-manager-ajax-nopriv.php';
echo "<p><strong>AJAX File:</strong> " . $ajax_file . "</p>";
echo "<p><strong>File exists:</strong> " . (file_exists($ajax_file) ? '<span class="success">✓ YES</span>' : '<span class="error">✗ NO</span>') . "</p>";

if (file_exists($ajax_file)) {
    echo "<p><strong>Last modified:</strong> " . date('Y-m-d H:i:s', filemtime($ajax_file)) . "</p>";
    echo "<p><strong>File size:</strong> " . number_format(filesize($ajax_file)) . " bytes</p>";

    // Read first 50 lines to check for version marker
    $lines = file($ajax_file);
    $found_version = false;
    foreach ($lines as $line_num => $line) {
        if (strpos($line, "debug_version = '2026-07-05") !== false) {
            preg_match("/'([^']+)'/", $line, $matches);
            if (!empty($matches[1])) {
                echo "<p class='success'><strong>✓ Found Debug Version:</strong> " . $matches[1] . " (line " . ($line_num + 1) . ")</p>";
                $found_version = true;
                break;
            }
        }
        if ($line_num > 50) break;
    }

    if (!$found_version) {
        echo "<p class='error'><strong>✗ Debug Version Marker NOT FOUND</strong> - File may be cached or from different location</p>";
    }
}

// Check JS file
$js_file = WP_PLUGIN_DIR . '/pn-tasks-manager/assets/js/pn-tasks-manager-booking.js';
echo "<p><strong>JavaScript File:</strong> " . $js_file . "</p>";
echo "<p><strong>File exists:</strong> " . (file_exists($js_file) ? '<span class="success">✓ YES</span>' : '<span class="error">✗ NO</span>') . "</p>";

if (file_exists($js_file)) {
    echo "<p><strong>Last modified:</strong> " . date('Y-m-d H:i:s', filemtime($js_file)) . "</p>";
    echo "<p><strong>File size:</strong> " . number_format(filesize($js_file)) . " bytes</p>";
}

echo "<h2>2. WordPress Environment</h2>";
echo "<p><strong>WordPress Root:</strong> " . ABSPATH . "</p>";
echo "<p><strong>Plugins Directory:</strong> " . WP_PLUGIN_DIR . "</p>";
echo "<p><strong>Content Directory:</strong> " . WP_CONTENT_DIR . "</p>";

echo "<h2>3. Caching Status</h2>";

// Check OPcache
if (function_exists('opcache_get_status')) {
    $opcache_status = opcache_get_status();
    if ($opcache_status !== false) {
        echo "<p class='warning'><strong>⚠ OPcache is ENABLED</strong></p>";
        echo "<p>Files in cache: " . number_format($opcache_status['opcache_statistics']['num_cached_scripts']) . "</p>";
        echo "<p><em>Recommendation: Clear OPcache with <code>opcache_reset()</code> or restart PHP-FPM</em></p>";

        // Check if our AJAX file is cached
        if (isset($opcache_status['scripts'])) {
            $ajax_cached = false;
            foreach ($opcache_status['scripts'] as $script_path => $script_info) {
                if (strpos($script_path, 'class-pn-tasks-manager-ajax-nopriv.php') !== false) {
                    $ajax_cached = true;
                    echo "<p class='warning'>⚠ AJAX file IS in OPcache</p>";
                    echo "<p>Cache timestamp: " . date('Y-m-d H:i:s', $script_info['timestamp']) . "</p>";
                    break;
                }
            }
            if (!$ajax_cached) {
                echo "<p class='success'>✓ AJAX file NOT in OPcache yet</p>";
            }
        }
    } else {
        echo "<p class='success'>✓ OPcache is disabled or not active</p>";
    }
} else {
    echo "<p>OPcache extension not available</p>";
}

// Check object cache
if (function_exists('wp_cache_flush')) {
    echo "<p>WordPress Object Cache: Available</p>";
} else {
    echo "<p>WordPress Object Cache: Not available</p>";
}

echo "<h2>4. Plugin Status</h2>";

if (function_exists('is_plugin_active')) {
    $is_active = is_plugin_active('pn-tasks-manager/pn-tasks-manager.php');
    echo "<p><strong>Plugin Active:</strong> " . ($is_active ? '<span class="success">✓ YES</span>' : '<span class="error">✗ NO</span>') . "</p>";
}

// Check if the class exists
echo "<p><strong>Ajax Class Loaded:</strong> " . (class_exists('PN_TASKS_MANAGER_Ajax_Nopriv') ? '<span class="success">✓ YES</span>' : '<span class="error">✗ NO</span>') . "</p>";

echo "<h2>5. Recommendations</h2>";
echo "<ol>";
echo "<li>If the debug version marker is NOT found, the file in WordPress is different from your development file</li>";
echo "<li>If OPcache is enabled, restart PHP or run: <code>opcache_reset()</code></li>";
echo "<li>Clear browser cache and do a hard refresh (Ctrl+Shift+R)</li>";
echo "<li>Check if plugin files are symlinked or loaded from different location</li>";
echo "<li>Deactivate and reactivate the plugin to force reload</li>";
echo "</ol>";

echo "<h2>6. Quick Actions</h2>";
echo "<p><a href='?clear_opcache=1' style='padding: 10px 20px; background: #0073aa; color: white; text-decoration: none; border-radius: 3px;'>Clear OPcache</a></p>";

if (isset($_GET['clear_opcache']) && function_exists('opcache_reset')) {
    if (opcache_reset()) {
        echo "<p class='success'>✓ OPcache cleared successfully!</p>";
    } else {
        echo "<p class='error'>✗ Failed to clear OPcache</p>";
    }
}
