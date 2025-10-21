<?php
include 'db.php';

echo "<h2>🔧 System Diagnostic & Fix Tool</h2>";
echo "<p>This tool will identify and fix all system issues to ensure full functionality.</p>";

// Check database connection
echo "<h3>🔌 Database Connection Status</h3>";
if ($conn) {
    echo "<div style='background-color: #d4edda; padding: 15px; border-radius: 8px; border-left: 4px solid #28a745;'>";
    echo "<h4 style='margin-top: 0; color: #155724;'>✅ Database Connected</h4>";
    echo "<p style='color: #155724; margin: 0;'>Successfully connected to the database.</p>";
    echo "</div>";
} else {
    echo "<div style='background-color: #f8d7da; padding: 15px; border-radius: 8px; border-left: 4px solid #dc3545;'>";
    echo "<h4 style='margin-top: 0; color: #721c24;'>❌ Database Connection Failed</h4>";
    echo "<p style='color: #721c24; margin: 0;'>Failed to connect to the database.</p>";
    echo "</div>";
    exit;
}

// Check required tables
echo "<h3>📋 Database Table Status</h3>";
$requiredTables = ['users', 'markers', 'sanitation_task', 'field_worker_locations', 'notifications'];
$missingTables = [];

foreach ($requiredTables as $table) {
    $sql = "SHOW TABLES LIKE '$table'";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        echo "<div style='background-color: #d4edda; padding: 10px; border-radius: 5px; margin: 5px 0;'>";
        echo "✅ Table <strong>$table</strong> exists";
        echo "</div>";
    } else {
        echo "<div style='background-color: #f8d7da; padding: 10px; border-radius: 5px; margin: 5px 0;'>";
        echo "❌ Table <strong>$table</strong> is missing";
        echo "</div>";
        $missingTables[] = $table;
    }
}

// Create missing tables if needed
if (!empty($missingTables)) {
    echo "<h3>🔨 Creating Missing Tables</h3>";
    
    if (in_array('field_worker_locations', $missingTables)) {
        $sql = "CREATE TABLE IF NOT EXISTS field_worker_locations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            field_worker_id INT NOT NULL,
            latitude DECIMAL(10,8) NOT NULL,
            longitude DECIMAL(11,8) NOT NULL,
            status ENUM('active', 'busy', 'inactive', 'offline') DEFAULT 'active',
            current_task_id INT NULL,
            last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (field_worker_id) REFERENCES users(id) ON DELETE CASCADE
        )";
        
        if ($conn->query($sql)) {
            echo "<div style='background-color: #d4edda; padding: 10px; border-radius: 5px; margin: 5px 0;'>";
            echo "✅ Created table <strong>field_worker_locations</strong>";
            echo "</div>";
        } else {
            echo "<div style='background-color: #f8d7da; padding: 10px; border-radius: 5px; margin: 5px 0;'>";
            echo "❌ Failed to create table <strong>field_worker_locations</strong>: " . $conn->error;
            echo "</div>";
        }
    }
    
    if (in_array('notifications', $missingTables)) {
        $sql = "CREATE TABLE IF NOT EXISTS notifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            title VARCHAR(255) NOT NULL,
            message TEXT NOT NULL,
            type ENUM('info', 'success', 'warning', 'error') DEFAULT 'info',
            is_read BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )";
        
        if ($conn->query($sql)) {
            echo "<div style='background-color: #d4edda; padding: 10px; border-radius: 5px; margin: 5px 0;'>";
            echo "✅ Created table <strong>notifications</strong>";
            echo "</div>";
        } else {
            echo "<div style='background-color: #f8d7da; padding: 10px; border-radius: 5px; margin: 5px 0;'>";
            echo "❌ Failed to create table <strong>notifications</strong>: " . $conn->error;
            echo "</div>";
        }
    }
}

// Check markers table structure
echo "<h3>📍 Markers Table Structure</h3>";
$sql = "DESCRIBE markers";
$result = $conn->query($sql);

if ($result) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 20px 0;'>";
    echo "<tr style='background-color: #f8f9fa;'>";
    echo "<th style='padding: 10px; border: 1px solid #dee2e6;'>Field</th>";
    echo "<th style='padding: 10px; border: 1px solid #dee2e6;'>Type</th>";
    echo "<th style='padding: 10px; border: 1px solid #dee2e6;'>Null</th>";
    echo "<th style='padding: 10px; border: 1px solid #dee2e6;'>Key</th>";
    echo "<th style='padding: 10px; border: 1px solid #dee2e6;'>Default</th>";
    echo "</tr>";
    
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$row['Field']}</td>";
        echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$row['Type']}</td>";
        echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$row['Null']}</td>";
        echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$row['Key']}</td>";
        echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>{$row['Default']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>Error describing markers table: " . $conn->error . "</p>";
}

// Check for markers with invalid coordinates
echo "<h3>🎯 Marker Coordinate Issues</h3>";
$sql = "SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN lat = 0 OR lng = 0 OR lat IS NULL OR lng IS NULL THEN 1 ELSE 0 END) as invalid_coords,
            SUM(CASE WHEN lat != 0 AND lng != 0 AND lat IS NOT NULL AND lng IS NOT NULL THEN 1 ELSE 0 END) as valid_coords
        FROM markers";
$result = $conn->query($sql);

if ($result) {
    $row = $result->fetch_assoc();
    $totalMarkers = $row['total'];
    $invalidCoords = $row['invalid_coords'];
    $validCoords = $row['valid_coords'];
    
    echo "<div style='display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin: 20px 0;'>";
    
    echo "<div style='background-color: #e2e3e5; padding: 20px; border-radius: 8px; text-align: center;'>";
    echo "<h4 style='margin-top: 0;'>Total Markers</h4>";
    echo "<p style='font-size: 24px; font-weight: bold; margin: 10px 0;'>{$totalMarkers}</p>";
    echo "</div>";
    
    if ($invalidCoords > 0) {
        echo "<div style='background-color: #fff3cd; padding: 20px; border-radius: 8px; text-align: center;'>";
        echo "<h4 style='margin-top: 0; color: #856404;'>⚠️ Invalid Coordinates</h4>";
        echo "<p style='font-size: 24px; font-weight: bold; color: #856404; margin: 10px 0;'>{$invalidCoords}</p>";
        echo "<p style='margin: 0; color: #856404;'>Need fixing</p>";
        echo "</div>";
    }
    
    echo "<div style='background-color: #d4edda; padding: 20px; border-radius: 8px; text-align: center;'>";
    echo "<h4 style='margin-top: 0; color: #155724;'>✅ Valid Coordinates</h4>";
    echo "<p style='font-size: 24px; font-weight: bold; color: #155724; margin: 10px 0;'>{$validCoords}</p>";
    echo "<p style='margin: 0; color: #155724;'>Ready to use</p>";
    echo "</div>";
    
    echo "</div>";
    
    if ($invalidCoords > 0) {
        echo "<div style='background-color: #fff3cd; padding: 15px; border-radius: 8px; border-left: 4px solid #ffc107;'>";
        echo "<h4 style='margin-top: 0; color: #856404;'>Action Required</h4>";
        echo "<p style='color: #856404; margin: 0;'>Found {$invalidCoords} markers with invalid coordinates that need fixing.</p>";
        echo "</div>";
    }
} else {
    echo "<p style='color: red;'>Error checking marker coordinates: " . $conn->error . "</p>";
}

// Check users table for field workers
echo "<h3>👥 Field Workers Status</h3>";
$sql = "SELECT COUNT(*) as count FROM users WHERE role = 'field_worker' AND is_active = 1";
$result = $conn->query($sql);

if ($result) {
    $row = $result->fetch_assoc();
    $fieldWorkerCount = $row['count'];
    
    if ($fieldWorkerCount > 0) {
        echo "<div style='background-color: #d4edda; padding: 15px; border-radius: 8px; border-left: 4px solid #28a745;'>";
        echo "<h4 style='margin-top: 0; color: #155724;'>✅ Field Workers Available</h4>";
        echo "<p style='color: #155724; margin: 0;'>Found {$fieldWorkerCount} active field workers in the system.</p>";
        echo "</div>";
    } else {
        echo "<div style='background-color: #fff3cd; padding: 15px; border-radius: 8px; border-left: 4px solid #ffc107;'>";
        echo "<h4 style='margin-top: 0; color: #856404;'>⚠️ No Field Workers</h4>";
        echo "<p style='color: #856404; margin: 0;'>No active field workers found. You may need to create some.</p>";
        echo "</div>";
    }
} else {
    echo "<p style='color: red;'>Error checking field workers: " . $conn->error . "</p>";
}

// Check file permissions and existence
echo "<h3>📁 File System Check</h3>";
$requiredFiles = [
    'map.php',
    'dashboard.php',
    'get_all_markers.php',
    'add_marker_action.php',
    'check_marker_accuracy.php',
    'fix_all_marker_coordinates.php',
    'test_coordinates.php'
];

$missingFiles = [];
foreach ($requiredFiles as $file) {
    if (file_exists($file)) {
        echo "<div style='background-color: #d4edda; padding: 10px; border-radius: 5px; margin: 5px 0;'>";
        echo "✅ File <strong>$file</strong> exists";
        echo "</div>";
    } else {
        echo "<div style='background-color: #f8d7da; padding: 10px; border-radius: 5px; margin: 5px 0;'>";
        echo "❌ File <strong>$file</strong> is missing";
        echo "</div>";
        $missingFiles[] = $file;
    }
}

// Check API endpoints
echo "<h3>🔗 API Endpoint Status</h3>";
$apiEndpoints = [
    'get_all_markers.php' => 'Markers API',
    'add_marker_action.php' => 'Add Marker API',
    'get_marker_coordinates.php' => 'Marker Coordinates API'
];

foreach ($apiEndpoints as $endpoint => $description) {
    if (file_exists($endpoint)) {
        echo "<div style='background-color: #d4edda; padding: 10px; border-radius: 5px; margin: 5px 0;'>";
        echo "✅ <strong>$description</strong> ($endpoint) available";
        echo "</div>";
    } else {
        echo "<div style='background-color: #f8d7da; padding: 10px; border-radius: 5px; margin: 5px 0;'>";
        echo "❌ <strong>$description</strong> ($endpoint) missing";
        echo "</div>";
    }
}

// System recommendations
echo "<h3>💡 System Recommendations</h3>";

if ($invalidCoords > 0) {
    echo "<div style='background-color: #fff3cd; padding: 15px; border-radius: 8px; border-left: 4px solid #ffc107;'>";
    echo "<h4 style='margin-top: 0; color: #856404;'>Priority 1: Fix Marker Coordinates</h4>";
    echo "<p style='color: #856404; margin: 0;'>Run the coordinate fix tool to resolve {$invalidCoords} markers with invalid coordinates.</p>";
    echo "<p style='margin: 10px 0 0 0;'><a href='fix_all_marker_coordinates.php' class='btn btn-warning'>🎯 Fix All Coordinates</a></p>";
    echo "</div>";
}

if ($fieldWorkerCount == 0) {
    echo "<div style='background-color: #fff3cd; padding: 15px; border-radius: 8px; border-left: 4px solid #ffc107;'>";
    echo "<h4 style='margin-top: 0; color: #856404;'>Priority 2: Create Field Workers</h4>";
    echo "<p style='color: #856404; margin: 0;'>Create field worker accounts to enable task assignment and tracking.</p>";
    echo "<p style='margin: 10px 0 0 0;'><a href='dashboard.php' class='btn btn-info'>Go to Dashboard</a></p>";
    echo "</div>";
}

echo "<div style='background-color: #e2e3e5; padding: 15px; border-radius: 8px;'>";
echo "<h4 style='margin-top: 0;'>System Health Check</h4>";
echo "<p style='margin: 0;'>Run these tools to ensure optimal system performance:</p>";
echo "<div style='margin-top: 10px;'>";
echo "<a href='test_coordinates.php' class='btn btn-info'>🧪 Test Coordinates</a> ";
echo "<a href='check_marker_accuracy.php' class='btn btn-primary'>🔍 Check Accuracy</a> ";
echo "<a href='map.php' class='btn btn-success'>🗺️ View Map</a>";
echo "</div>";
echo "</div>";

// Quick actions
echo "<h3>🚀 Quick Actions</h3>";
echo "<div style='display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin: 20px 0;'>";

echo "<div style='background-color: #e2e3e5; padding: 20px; border-radius: 8px; text-align: center;'>";
echo "<h4 style='margin-top: 0;'>Fix All Issues</h4>";
echo "<p>Automatically fix all system issues</p>";
echo "<a href='fix_all_marker_coordinates.php' class='btn btn-warning'>Fix Issues</a>";
echo "</div>";

echo "<div style='background-color: #e2e3e5; padding: 20px; border-radius: 8px; text-align: center;'>";
echo "<h4 style='margin-top: 0;'>System Test</h4>";
echo "<p>Test all system components</p>";
echo "<a href='test_coordinates.php' class='btn btn-info'>Run Tests</a>";
echo "</div>";

echo "<div style='background-color: #e2e3e5; padding: 20px; border-radius: 8px; text-align: center;'>";
echo "<h4 style='margin-top: 0;'>View Map</h4>";
echo "<p>Check map functionality</p>";
echo "<a href='map.php' class='btn btn-success'>Open Map</a>";
echo "</div>";

echo "<div style='background-color: #e2e3e5; padding: 20px; border-radius: 8px; text-align: center;'>";
echo "<h4 style='margin-top: 0;'>Admin Dashboard</h4>";
echo "<p>Manage system settings</p>";
echo "<a href='dashboard.php' class='btn btn-info'>Dashboard</a>";
echo "</div>";

echo "</div>";

$conn->close();
?>
