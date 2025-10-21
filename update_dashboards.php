<?php
/**
 * Dashboard Update Script
 * This script automatically updates all dashboard files to use the new authentication middleware
 */

// List of files to update with their required roles
$files_to_update = [
    'map.php' => 'admin',
    'manage_appointment.php' => 'admin',
    'manage_concern.php' => 'admin',
    'manage_water_test.php' => 'admin',
    'profile.php' => null, // No specific role required
    'water_quality_status.php' => 'admin',
    'water_testing_handler.php' => 'admin',
    'client_appointments.php' => 'client',
    'client_backend.php' => 'client',
    'client_get_task.php' => 'client',
    'client_request.php' => 'client',
    'client_request_handler.php' => 'client',
    'client_request_modal.php' => 'client',
    'client_request_view.php' => 'client',
    'client_schedule.php' => 'client',
    'client_signup.php' => null, // No specific role required
    'concern_handler.php' => 'admin',
    'create_service_request.php' => 'client',
    'edit_profile.php' => null, // No specific role required
    'fetch_appointment.php' => 'admin',
    'get_worker_details.php' => 'admin',
    'get_notifications.php' => null, // No specific role required
    'get_concern_details.php' => 'admin',
    'manage_appointment_modal.php' => 'admin',
    'refresh_appointments.php' => 'admin',
    'refresh_concern_table.php' => 'admin',
    'process_request.php' => 'admin',
    'process_appointment.php' => 'admin',
    'update_appointment_action.php' => 'admin',
    'update_appoinment.php' => 'admin',
    'update_concern.php' => 'admin',
    'update_profile_handler.php' => null, // No specific role required
    'update_profile.php' => null, // No specific role required
    'update_user.php' => 'admin',
    'cancel_request.php' => 'admin',
    'add_appointment_action.php' => 'admin',
    'add_user_action.php' => 'admin',
    'delete_appointment_action.php' => 'admin',
    'delete_marker.php' => 'admin',
    'delete.php' => 'admin',
    'update_marker_status.php' => 'admin',
    'update_marker.php' => 'admin',
    'updateStatus.php' => 'admin',
    'udpate_status.php' => 'admin',
    'add_marker_action.php' => 'admin',
    'check_duplicate_marker.php' => 'admin',
    'delete_all_markers.php' => 'admin',
    'fetch_marker_data.php' => 'admin',
    'get_all_markers.php' => 'admin',
    'get_markers_status.php' => 'admin',
    'get_markers.php' => 'admin',
    'get_places.php' => 'admin',
    'get_water_sanitation.php' => 'admin',
    'get_workers.php' => 'admin',
    'mark_adll_notifications_read.php' => null, // No specific role required
    'save_food_survey_data.php' => 'admin',
    'save_survey_data.php' => 'admin',
    'search_markers.php' => 'admin',
    'submit_checklist.php' => 'admin',
    'fetch_checklist.php' => 'admin',
    'fetch_food_survey_data.php' => 'admin',
    'fetch_survey_data.php' => 'admin',
    'get_appointment_details.php' => 'admin',
    'get_appointment_edit.php' => 'admin',
    'get_assignees.php' => 'admin',
    'sse_notifications.php' => null, // No specific role required
];

echo "Starting dashboard update process...\n";

foreach ($files_to_update as $file => $required_role) {
    if (!file_exists($file)) {
        echo "Skipping $file - file not found\n";
        continue;
    }
    
    $content = file_get_contents($file);
    
    // Check if file already has the middleware
    if (strpos($content, 'includes/auth_middleware.php') !== false) {
        echo "Skipping $file - already updated\n";
        continue;
    }
    
    // Replace session_start() with middleware include
    $old_pattern = '/^<\?php\s*session_start\(\);/m';
    $new_content = "<?php\nrequire_once 'includes/auth_middleware.php';\n";
    
    if ($required_role) {
        $new_content .= "\n// Initialize dashboard protection for " . $required_role . "s\ninitDashboardProtection('$required_role');\n";
    } else {
        $new_content .= "\n// Initialize dashboard protection\ninitDashboardProtection();\n";
    }
    
    $updated_content = preg_replace($old_pattern, $new_content, $content);
    
    if ($updated_content !== $content) {
        file_put_contents($file, $updated_content);
        echo "Updated $file\n";
    } else {
        echo "No changes needed for $file\n";
    }
}

echo "Dashboard update process completed!\n";
?>
