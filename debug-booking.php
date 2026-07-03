<?php
/**
 * Debug script for booking system
 *
 * Usage: Add this to your functions.php temporarily or access via browser
 */

// Only run if WordPress is loaded
if (!defined('ABSPATH')) {
    require_once('../../../wp-load.php');
}

echo "<h1>PN Tasks Manager - Booking Debug</h1>";

// Check if booking is enabled
$booking_enabled = get_option('pn_tasks_manager_booking_enabled');
echo "<h2>1. Booking System Status</h2>";
echo "<p><strong>Booking Enabled:</strong> " . ($booking_enabled === 'on' ? '✅ YES' : '❌ NO') . "</p>";

// Check timeslots configuration
$timeslots_json = get_option('pn_tasks_manager_booking_timeslots', '{}');
echo "<h2>2. Timeslots Configuration (Raw JSON)</h2>";
echo "<pre>" . esc_html($timeslots_json) . "</pre>";

$timeslots = json_decode($timeslots_json, true);
echo "<h2>3. Timeslots Configuration (Parsed)</h2>";
echo "<pre>" . print_r($timeslots, true) . "</pre>";

// Check each day
echo "<h2>4. Day by Day Analysis</h2>";
$days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
foreach ($days as $day) {
    echo "<h3>" . ucfirst($day) . "</h3>";

    if (!isset($timeslots[$day])) {
        echo "<p style='color: red;'>❌ Day not configured</p>";
        continue;
    }

    $day_config = $timeslots[$day];

    // Check if enabled
    $enabled = isset($day_config['enabled']) ? $day_config['enabled'] : false;
    echo "<p><strong>Enabled:</strong> " . ($enabled ? '✅ YES' : '❌ NO') . "</p>";

    // Check time_slots
    if (isset($day_config['time_slots'])) {
        echo "<p><strong>Time Slots Format:</strong> ✅ NEW FORMAT (time_slots array)</p>";
        echo "<p><strong>Number of time slots:</strong> " . count($day_config['time_slots']) . "</p>";

        if (!empty($day_config['time_slots'])) {
            echo "<ul>";
            foreach ($day_config['time_slots'] as $slot) {
                echo "<li>" . $slot['start'] . " - " . $slot['end'] . "</li>";
            }
            echo "</ul>";
        } else {
            echo "<p style='color: orange;'>⚠️ Time slots array is empty</p>";
        }
    } elseif (isset($day_config['start']) && isset($day_config['end'])) {
        echo "<p><strong>Time Slots Format:</strong> ⚠️ OLD FORMAT (start/end/breaks)</p>";
        echo "<p><strong>Start:</strong> " . $day_config['start'] . "</p>";
        echo "<p><strong>End:</strong> " . $day_config['end'] . "</p>";
    } else {
        echo "<p style='color: red;'>❌ No time configuration found</p>";
    }
}

// Check holidays
$holidays_json = get_option('pn_tasks_manager_booking_holidays', '{}');
$holidays = json_decode($holidays_json, true);
echo "<h2>5. Holidays Configuration</h2>";
echo "<p><strong>Number of holidays:</strong> " . count($holidays) . "</p>";
if (!empty($holidays)) {
    echo "<ul>";
    foreach ($holidays as $date => $holiday) {
        echo "<li>" . $date . ": " . $holiday['name'] . "</li>";
    }
    echo "</ul>";
}

// Check duration
$duration = get_option('pn_tasks_manager_booking_duration', 60);
echo "<h2>6. Appointment Duration</h2>";
echo "<p><strong>Duration:</strong> " . $duration . " minutes</p>";

// Test availability for today
echo "<h2>7. Test Availability for Today</h2>";
$today = date('Y-m-d');
echo "<p><strong>Testing date:</strong> " . $today . "</p>";

if (class_exists('PN_TASKS_MANAGER_Appointment_Availability')) {
    $slots = PN_TASKS_MANAGER_Appointment_Availability::pn_tasks_manager_get_available_slots($today);

    if (empty($slots)) {
        echo "<p style='color: red;'>❌ No slots available for today</p>";

        // Check why
        $day_of_week = strtolower(date('l', strtotime($today)));
        echo "<p><strong>Today is:</strong> " . ucfirst($day_of_week) . "</p>";

        if (!isset($timeslots[$day_of_week])) {
            echo "<p style='color: red;'>❌ Day not configured in timeslots</p>";
        } elseif (!$timeslots[$day_of_week]['enabled']) {
            echo "<p style='color: red;'>❌ Day is not enabled</p>";
        } elseif (!isset($timeslots[$day_of_week]['time_slots']) || empty($timeslots[$day_of_week]['time_slots'])) {
            echo "<p style='color: red;'>❌ No time slots configured for this day</p>";
        }
    } else {
        echo "<p style='color: green;'>✅ Found " . count($slots) . " time slots</p>";
        echo "<ul>";
        foreach ($slots as $slot) {
            $status = $slot['available'] ? '✅ Available' : '❌ Booked';
            echo "<li>" . $slot['time'] . " - " . $status . "</li>";
        }
        echo "</ul>";
    }
} else {
    echo "<p style='color: red;'>❌ PN_TASKS_MANAGER_Appointment_Availability class not found</p>";
}

echo "<hr>";
echo "<p><strong>Debug completed at:</strong> " . date('Y-m-d H:i:s') . "</p>";
