<?php
session_start();
require_once 'db.php';

// Test appointment scheduling functionality
echo "<h2>Testing Appointment System</h2>";

// Test 1: Check if appointments table exists and has data
echo "<h3>Test 1: Checking Appointments Table</h3>";
$result = $conn->query("SHOW TABLES LIKE 'appointments'");
if ($result->num_rows > 0) {
    echo "✓ Appointments table exists<br>";
    
    $count = $conn->query("SELECT COUNT(*) as count FROM appointments")->fetch_assoc()['count'];
    echo "✓ Appointments table has $count records<br>";
} else {
    echo "✗ Appointments table does not exist<br>";
}

// Test 2: Check if service_requests table exists and has data
echo "<h3>Test 2: Checking Service Requests Table</h3>";
$result = $conn->query("SHOW TABLES LIKE 'service_requests'");
if ($result->num_rows > 0) {
    echo "✓ Service requests table exists<br>";
    
    $count = $conn->query("SELECT COUNT(*) as count FROM service_requests")->fetch_assoc()['count'];
    echo "✓ Service requests table has $count records<br>";
} else {
    echo "✗ Service requests table does not exist<br>";
}

// Test 3: Check if client_concerns table exists and has data
echo "<h3>Test 3: Checking Client Concerns Table</h3>";
$result = $conn->query("SHOW TABLES LIKE 'client_concerns'");
if ($result->num_rows > 0) {
    echo "✓ Client concerns table exists<br>";
    
    $count = $conn->query("SELECT COUNT(*) as count FROM client_concerns")->fetch_assoc()['count'];
    echo "✓ Client concerns table has $count records<br>";
} else {
    echo "✗ Client concerns table does not exist<br>";
}

// Test 4: Check if clients table exists and has data
echo "<h3>Test 4: Checking Clients Table</h3>";
$result = $conn->query("SHOW TABLES LIKE 'clients'");
if ($result->num_rows > 0) {
    echo "✓ Clients table exists<br>";
    
    $count = $conn->query("SELECT COUNT(*) as count FROM clients")->fetch_assoc()['count'];
    echo "✓ Clients table has $count records<br>";
} else {
    echo "✗ Clients table does not exist<br>";
}

// Test 5: Check if location table exists and has data
echo "<h3>Test 5: Checking Location Table</h3>";
$result = $conn->query("SHOW TABLES LIKE 'location'");
if ($result->num_rows > 0) {
    echo "✓ Location table exists<br>";
    
    $count = $conn->query("SELECT COUNT(*) as count FROM location")->fetch_assoc()['count'];
    echo "✓ Location table has $count records<br>";
} else {
    echo "✗ Location table does not exist<br>";
}

// Test 6: Check if field_worker table exists and has data
echo "<h3>Test 6: Checking Field Worker Table</h3>";
$result = $conn->query("SHOW TABLES LIKE 'field_worker'");
if ($result->num_rows > 0) {
    echo "✓ Field worker table exists<br>";
    
    $count = $conn->query("SELECT COUNT(*) as count FROM field_worker")->fetch_assoc()['count'];
    echo "✓ Field worker table has $count records<br>";
} else {
    echo "✗ Field worker table does not exist<br>";
}

// Test 7: Check if service_assignments table exists
echo "<h3>Test 7: Checking Service Assignments Table</h3>";
$result = $conn->query("SHOW TABLES LIKE 'service_assignments'");
if ($result->num_rows > 0) {
    echo "✓ Service assignments table exists<br>";
    
    $count = $conn->query("SELECT COUNT(*) as count FROM service_assignments")->fetch_assoc()['count'];
    echo "✓ Service assignments table has $count records<br>";
} else {
    echo "✗ Service assignments table does not exist<br>";
}

// Test 8: Check if sanitation_task table exists
echo "<h3>Test 8: Checking Sanitation Task Table</h3>";
$result = $conn->query("SHOW TABLES LIKE 'sanitation_task'");
if ($result->num_rows > 0) {
    echo "✓ Sanitation task table exists<br>";
    
    $count = $conn->query("SELECT COUNT(*) as count FROM sanitation_task")->fetch_assoc()['count'];
    echo "✓ Sanitation task table has $count records<br>";
} else {
    echo "✗ Sanitation task table does not exist<br>";
}

echo "<h3>Test Summary</h3>";
echo "All database tables have been checked. The appointment system should be working correctly if all tables exist.<br>";
echo "<a href='client_dashboard.php'>Go to Client Dashboard</a><br>";
echo "<a href='client.php'>Go to Admin Client Management</a>";
?> 