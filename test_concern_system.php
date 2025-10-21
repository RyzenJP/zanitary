<?php
session_start();
require_once 'db.php';

echo "<h2>Concern System Test</h2>";

// Test 1: Check if client_concerns table exists
echo "<h3>1. Checking client_concerns table...</h3>";
$result = $conn->query("SHOW TABLES LIKE 'client_concerns'");
if ($result->num_rows > 0) {
    echo "✅ client_concerns table exists<br>";
    
    // Check table structure
    $columns = $conn->query("DESCRIBE client_concerns");
    echo "<h4>Table Structure:</h4>";
    echo "<ul>";
    while ($column = $columns->fetch_assoc()) {
        echo "<li>{$column['Field']} - {$column['Type']}</li>";
    }
    echo "</ul>";
} else {
    echo "❌ client_concerns table does not exist<br>";
}

// Test 2: Check if notifications table exists
echo "<h3>2. Checking notifications table...</h3>";
$result = $conn->query("SHOW TABLES LIKE 'notifications'");
if ($result->num_rows > 0) {
    echo "✅ notifications table exists<br>";
} else {
    echo "❌ notifications table does not exist<br>";
}

// Test 3: Check if service_requests table exists
echo "<h3>3. Checking service_requests table...</h3>";
$result = $conn->query("SHOW TABLES LIKE 'service_requests'");
if ($result->num_rows > 0) {
    echo "✅ service_requests table exists<br>";
} else {
    echo "❌ service_requests table does not exist<br>";
}

// Test 4: Check sample data
echo "<h3>4. Checking sample data...</h3>";
$concern_count = $conn->query("SELECT COUNT(*) as count FROM client_concerns")->fetch_assoc()['count'];
echo "Found $concern_count concerns in the database<br>";

if ($concern_count > 0) {
    $sample_concern = $conn->query("SELECT * FROM client_concerns LIMIT 1")->fetch_assoc();
    echo "<h4>Sample Concern:</h4>";
    echo "<ul>";
    echo "<li>ID: {$sample_concern['id']}</li>";
    echo "<li>Client ID: {$sample_concern['client_id']}</li>";
    echo "<li>Type: {$sample_concern['concern_type']}</li>";
    echo "<li>Status: {$sample_concern['status']}</li>";
    echo "<li>Created: {$sample_concern['created_at']}</li>";
    echo "</ul>";
}

// Test 5: Test API endpoints
echo "<h3>5. Testing API endpoints...</h3>";

// Test get_concern_details.php
echo "<h4>Testing get_concern_details.php...</h4>";
if ($concern_count > 0) {
    $test_concern_id = $sample_concern['id'];
    echo "Testing with concern ID: $test_concern_id<br>";
    
    // Simulate admin access
    $_SESSION['username'] = 'admin';
    $_SESSION['role'] = 'admin';
    
    // Test the endpoint
    ob_start();
    $_GET['id'] = $test_concern_id;
    include 'get_concern_details.php';
    $response = ob_get_clean();
    
    echo "Response: " . htmlspecialchars($response) . "<br>";
    
    // Parse JSON response
    $data = json_decode($response, true);
    if ($data && isset($data['success'])) {
        if ($data['success']) {
            echo "✅ get_concern_details.php is working correctly<br>";
            echo "Concern details retrieved successfully<br>";
        } else {
            echo "❌ get_concern_details.php returned error: " . $data['message'] . "<br>";
        }
    } else {
        echo "❌ get_concern_details.php returned invalid JSON<br>";
    }
} else {
    echo "No concerns found to test with<br>";
}

// Test 6: Check file permissions
echo "<h3>6. Checking file permissions...</h3>";
$upload_dir = 'uploads/concerns/';
if (is_dir($upload_dir)) {
    echo "✅ uploads/concerns directory exists<br>";
    if (is_writable($upload_dir)) {
        echo "✅ uploads/concerns directory is writable<br>";
    } else {
        echo "❌ uploads/concerns directory is not writable<br>";
    }
} else {
    echo "❌ uploads/concerns directory does not exist<br>";
}

// Test 7: Check required files
echo "<h3>7. Checking required files...</h3>";
$required_files = [
    'get_concern_details.php',
    'update_concern.php',
    'concern_handler.php',
    'modals/concern_modals.php',
    'get_notifications.php',
    'mark_notifications_read.php'
];

foreach ($required_files as $file) {
    if (file_exists($file)) {
        echo "✅ $file exists<br>";
    } else {
        echo "❌ $file missing<br>";
    }
}

echo "<h3>Test Complete!</h3>";
echo "<p>If you see any ❌ marks above, those issues need to be fixed.</p>";
echo "<p><a href='setup_concern_system.php'>Run Setup Script</a> to fix missing tables or columns.</p>";

$conn->close();
?>
