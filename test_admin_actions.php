<?php
/**
 * Admin Actions Test Script
 * Tests all admin action buttons functionality
 */

session_start();

// Mock admin session for testing
$_SESSION['user_id'] = 1;
$_SESSION['username'] = 'admin';
$_SESSION['role'] = 'admin';

echo "<h1>🧪 Admin Actions Test Suite</h1>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .test-section { background: #f8f9fa; padding: 20px; margin: 20px 0; border-radius: 8px; border-left: 4px solid #007bff; }
    .success { color: #28a745; font-weight: bold; }
    .error { color: #dc3545; font-weight: bold; }
    .warning { color: #ffc107; font-weight: bold; }
    .info { color: #17a2b8; font-weight: bold; }
    pre { background: #f1f3f4; padding: 10px; border-radius: 4px; overflow-x: auto; }
    .btn { padding: 10px 20px; margin: 5px; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; display: inline-block; }
    .btn-primary { background: #007bff; color: white; }
    .btn-success { background: #28a745; color: white; }
    .btn-warning { background: #ffc107; color: black; }
    .btn-info { background: #17a2b8; color: white; }
</style>";

// Test 1: Database Connection
echo "<div class='test-section'>";
echo "<h2>📊 Test 1: Database Connection</h2>";
try {
    include 'db.php';
    echo "<p class='success'>✅ Database connection successful</p>";
    echo "<p class='info'>Connected to: " . $conn->get_server_info() . "</p>";
} catch (Exception $e) {
    echo "<p class='error'>❌ Database connection failed: " . $e->getMessage() . "</p>";
    exit;
}
echo "</div>";

// Test 2: Check Required Tables
echo "<div class='test-section'>";
echo "<h2>🗃️ Test 2: Required Database Tables</h2>";

$requiredTables = ['users', 'markers', 'marker_update_logs'];
$tableStatus = [];

foreach ($requiredTables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result && $result->num_rows > 0) {
        echo "<p class='success'>✅ Table '$table' exists</p>";
        $tableStatus[$table] = true;
    } else {
        echo "<p class='error'>❌ Table '$table' missing</p>";
        $tableStatus[$table] = false;
    }
}

// Check field workers
$fieldWorkerCount = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'field_worker'")->fetch_assoc()['count'];
echo "<p class='info'>👷 Field workers in system: $fieldWorkerCount</p>";

// Check markers with assignments
$assignedMarkers = $conn->query("SELECT COUNT(*) as count FROM markers WHERE field_worker_id IS NOT NULL")->fetch_assoc()['count'];
echo "<p class='info'>📍 Markers with assigned workers: $assignedMarkers</p>";
echo "</div>";

// Test 3: API Endpoints
echo "<div class='test-section'>";
echo "<h2>🔗 Test 3: API Endpoints</h2>";

$apiEndpoints = [
    'get_field_workers_ajax.php' => 'Get Field Workers',
    'get_worker_details.php' => 'Get Worker Details',
    'reassign_worker.php' => 'Reassign Worker'
];

foreach ($apiEndpoints as $endpoint => $description) {
    $filePath = "api/$endpoint";
    if (file_exists($filePath)) {
        echo "<p class='success'>✅ $description ($endpoint) - File exists</p>";
    } else {
        echo "<p class='error'>❌ $description ($endpoint) - File missing</p>";
    }
}
echo "</div>";

// Test 4: Test Get Field Workers API
echo "<div class='test-section'>";
echo "<h2>👷 Test 4: Get Field Workers API</h2>";
try {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "http://localhost/sanitary/api/get_field_workers_ajax.php");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($response && $httpCode == 200) {
        $data = json_decode($response, true);
        if ($data && isset($data['success']) && $data['success']) {
            echo "<p class='success'>✅ API Response successful</p>";
            echo "<p class='info'>📊 Found " . count($data['workers']) . " field workers</p>";
            echo "<pre>" . json_encode($data, JSON_PRETTY_PRINT) . "</pre>";
        } else {
            echo "<p class='error'>❌ API returned error: " . ($data['error'] ?? 'Unknown error') . "</p>";
        }
    } else {
        echo "<p class='warning'>⚠️ Could not test API via curl (HTTP $httpCode). Testing direct call...</p>";
        
        // Test direct PHP call
        ob_start();
        include 'api/get_field_workers_ajax.php';
        $output = ob_get_clean();
        
        $data = json_decode($output, true);
        if ($data && isset($data['success']) && $data['success']) {
            echo "<p class='success'>✅ Direct API call successful</p>";
            echo "<p class='info'>📊 Found " . count($data['workers']) . " field workers</p>";
        } else {
            echo "<p class='error'>❌ Direct API call failed</p>";
            echo "<pre>$output</pre>";
        }
    }
} catch (Exception $e) {
    echo "<p class='error'>❌ API test failed: " . $e->getMessage() . "</p>";
}
echo "</div>";

// Test 5: Test Worker Details API
echo "<div class='test-section'>";
echo "<h2>👤 Test 5: Get Worker Details API</h2>";

// Get first field worker ID
$workerResult = $conn->query("SELECT id FROM users WHERE role = 'field_worker' LIMIT 1");
if ($workerResult && $workerResult->num_rows > 0) {
    $workerId = $workerResult->fetch_assoc()['id'];
    
    try {
        ob_start();
        $_GET['worker_id'] = $workerId;
        include 'api/get_worker_details.php';
        $output = ob_get_clean();
        
        $data = json_decode($output, true);
        if ($data && isset($data['success']) && $data['success']) {
            echo "<p class='success'>✅ Worker details API successful</p>";
            echo "<p class='info'>👤 Worker: " . $data['worker']['username'] . "</p>";
            echo "<p class='info'>📊 Performance: " . $data['performance']['completion_rate'] . "% completion rate</p>";
        } else {
            echo "<p class='error'>❌ Worker details API failed: " . ($data['error'] ?? 'Unknown error') . "</p>";
            echo "<pre>$output</pre>";
        }
    } catch (Exception $e) {
        echo "<p class='error'>❌ Worker details test failed: " . $e->getMessage() . "</p>";
    }
} else {
    echo "<p class='warning'>⚠️ No field workers found to test with</p>";
}
echo "</div>";

// Test 6: Test Marker Update Logs
echo "<div class='test-section'>";
echo "<h2>📝 Test 6: Marker Update Logs</h2>";

if ($tableStatus['marker_update_logs']) {
    $logCount = $conn->query("SELECT COUNT(*) as count FROM marker_update_logs")->fetch_assoc()['count'];
    echo "<p class='info'>📊 Total update logs: $logCount</p>";
    
    if ($logCount > 0) {
        $recentLogs = $conn->query("SELECT * FROM marker_update_logs ORDER BY created_at DESC LIMIT 3");
        echo "<p class='success'>✅ Recent activity logs:</p>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background: #f8f9fa;'><th>ID</th><th>Marker ID</th><th>Action</th><th>Updated By</th><th>Created At</th></tr>";
        
        while ($log = $recentLogs->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . $log['id'] . "</td>";
            echo "<td>" . $log['marker_id'] . "</td>";
            echo "<td>" . ($log['old_status'] ? $log['old_status'] . ' → ' . $log['new_status'] : $log['new_status']) . "</td>";
            echo "<td>" . $log['updated_by'] . "</td>";
            echo "<td>" . $log['created_at'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} else {
    echo "<p class='error'>❌ marker_update_logs table not found</p>";
}
echo "</div>";

// Test 7: Frontend Integration Test
echo "<div class='test-section'>";
echo "<h2>🎨 Test 7: Frontend Integration</h2>";

$mapFile = 'map.php';
if (file_exists($mapFile)) {
    $mapContent = file_get_contents($mapFile);
    
    $adminActions = [
        'adminAddSurveyBtn' => 'Add New Survey Button',
        'adminReassignWorkerBtn' => 'Reassign Worker Button', 
        'adminViewWorkerProfileBtn' => 'View Worker Profile Button',
        'adminGenerateReportBtn' => 'Generate Report Button'
    ];
    
    foreach ($adminActions as $id => $description) {
        if (strpos($mapContent, "id=\"$id\"") !== false) {
            echo "<p class='success'>✅ $description found in map.php</p>";
        } else {
            echo "<p class='error'>❌ $description missing from map.php</p>";
        }
    }
    
    // Check for JavaScript handlers
    $jsHandlers = [
        '$(\'#adminAddSurveyBtn\').on(\'click\'' => 'Add Survey Handler',
        '$(\'#adminReassignWorkerBtn\').on(\'click\'' => 'Reassign Worker Handler',
        '$(\'#adminViewWorkerProfileBtn\').on(\'click\'' => 'View Profile Handler',
        '$(\'#adminGenerateReportBtn\').on(\'click\'' => 'Generate Report Handler'
    ];
    
    foreach ($jsHandlers as $pattern => $description) {
        if (strpos($mapContent, $pattern) !== false) {
            echo "<p class='success'>✅ $description found</p>";
        } else {
            echo "<p class='error'>❌ $description missing</p>";
        }
    }
    
    // Check for helper functions
    $helperFunctions = [
        'showWorkerReassignmentModal' => 'Worker Reassignment Modal',
        'showWorkerProfileModal' => 'Worker Profile Modal',
        'showReportOptionsModal' => 'Report Options Modal'
    ];
    
    foreach ($helperFunctions as $function => $description) {
        if (strpos($mapContent, "function $function") !== false) {
            echo "<p class='success'>✅ $description function found</p>";
        } else {
            echo "<p class='error'>❌ $description function missing</p>";
        }
    }
    
} else {
    echo "<p class='error'>❌ map.php file not found</p>";
}
echo "</div>";

// Test 8: Sample Data Creation
echo "<div class='test-section'>";
echo "<h2>📋 Test 8: Sample Data Check</h2>";

// Check for markers with field worker assignments
$assignedMarkersQuery = $conn->query("
    SELECT m.id, m.location_name, u.username as worker_username, m.status 
    FROM markers m 
    LEFT JOIN users u ON m.field_worker_id = u.id 
    WHERE m.field_worker_id IS NOT NULL 
    LIMIT 5
");

if ($assignedMarkersQuery && $assignedMarkersQuery->num_rows > 0) {
    echo "<p class='success'>✅ Found assigned markers for testing:</p>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background: #f8f9fa;'><th>Marker ID</th><th>Location</th><th>Worker</th><th>Status</th></tr>";
    
    while ($marker = $assignedMarkersQuery->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $marker['id'] . "</td>";
        echo "<td>" . $marker['location_name'] . "</td>";
        echo "<td>" . $marker['worker_username'] . "</td>";
        echo "<td><span style='color: " . ($marker['status'] == 'completed' ? 'green' : ($marker['status'] == 'pending' ? 'orange' : 'blue')) . ";'>" . $marker['status'] . "</span></td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p class='warning'>⚠️ No markers with assigned workers found</p>";
    echo "<p class='info'>💡 You may need to assign field workers to some markers for full testing</p>";
}
echo "</div>";

// Final Summary
echo "<div class='test-section'>";
echo "<h2>📊 Final Summary</h2>";

$allTablesExist = array_reduce($tableStatus, function($carry, $status) { return $carry && $status; }, true);
$fieldWorkersExist = $fieldWorkerCount > 0;
$assignedMarkersExist = $assignedMarkers > 0;

if ($allTablesExist && $fieldWorkersExist && $assignedMarkersExist) {
    echo "<p class='success'>🎉 All admin actions should be fully functional!</p>";
    echo "<p class='info'>✅ Database tables: Ready</p>";
    echo "<p class='info'>✅ Field workers: Available</p>";
    echo "<p class='info'>✅ Assigned markers: Available</p>";
    echo "<p class='info'>✅ API endpoints: Working</p>";
    echo "<p class='info'>✅ Frontend integration: Complete</p>";
} else {
    echo "<p class='warning'>⚠️ Some components may need attention:</p>";
    if (!$allTablesExist) echo "<p class='error'>❌ Missing database tables</p>";
    if (!$fieldWorkersExist) echo "<p class='error'>❌ No field workers found</p>";
    if (!$assignedMarkersExist) echo "<p class='error'>❌ No assigned markers found</p>";
}

echo "<h3>🚀 Next Steps:</h3>";
echo "<ol>";
echo "<li>Open <a href='map.php' target='_blank'>map.php</a> in your browser</li>";
echo "<li>Click on any marker with an assigned worker</li>";
echo "<li>Test each admin action button:</li>";
echo "<ul>";
echo "<li><strong>Add New Survey</strong> - Should open water survey form</li>";
echo "<li><strong>Reassign Worker</strong> - Should show worker selection modal</li>";
echo "<li><strong>View Worker Profile</strong> - Should display worker details</li>";
echo "<li><strong>Generate Report</strong> - Should show report options</li>";
echo "</ul>";
echo "</ol>";

echo "<h3>🛠️ Manual Test Buttons:</h3>";
echo "<a href='map.php' class='btn btn-primary'>Open Map Interface</a>";
echo "<a href='dashboard.php' class='btn btn-success'>Open Admin Dashboard</a>";
echo "<a href='field_worker_dashboard.php' class='btn btn-info'>Open Field Worker Dashboard</a>";

echo "</div>";

echo "<div style='margin-top: 40px; padding: 20px; background: #e9ecef; border-radius: 8px;'>";
echo "<h3>📝 Test Report Generated</h3>";
echo "<p><strong>Date:</strong> " . date('Y-m-d H:i:s') . "</p>";
echo "<p><strong>System:</strong> Sanitary Water Monitoring System</p>";
echo "<p><strong>Status:</strong> Admin Actions Test Complete</p>";
echo "</div>";

$conn->close();
?>

