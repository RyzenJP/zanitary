<?php
session_start();
require_once 'db.php';

// Set admin session for testing
$_SESSION['username'] = 'admin';
$_SESSION['role'] = 'admin';
$_SESSION['admin_id'] = 1;

echo "<h2>Testing Concern Update Functionality</h2>";

// Check if client_concerns table exists and has the right structure
echo "<h3>1. Checking Database Structure</h3>";
$result = $conn->query("SHOW TABLES LIKE 'client_concerns'");
if ($result->num_rows > 0) {
    echo "✅ client_concerns table exists<br>";
    
    // Check table structure
    $columns = $conn->query("DESCRIBE client_concerns");
    echo "<h4>Table Structure:</h4>";
    echo "<table border='1'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    while ($row = $columns->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['Field']}</td>";
        echo "<td>{$row['Type']}</td>";
        echo "<td>{$row['Null']}</td>";
        echo "<td>{$row['Key']}</td>";
        echo "<td>{$row['Default']}</td>";
        echo "<td>{$row['Extra']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "❌ client_concerns table does not exist<br>";
    exit;
}

// Check if there are any concerns in the database
echo "<h3>2. Checking Existing Concerns</h3>";
$concerns = $conn->query("SELECT id, client_id, concern_type, status, urgency, admin_notes, resolution_notes, created_at, updated_at FROM client_concerns LIMIT 5");
if ($concerns->num_rows > 0) {
    echo "✅ Found {$concerns->num_rows} concerns in database<br>";
    echo "<h4>Sample Concerns:</h4>";
    echo "<table border='1'>";
    echo "<tr><th>ID</th><th>Client ID</th><th>Type</th><th>Status</th><th>Urgency</th><th>Admin Notes</th><th>Resolution Notes</th><th>Created</th><th>Updated</th></tr>";
    while ($concern = $concerns->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$concern['id']}</td>";
        echo "<td>{$concern['client_id']}</td>";
        echo "<td>{$concern['concern_type']}</td>";
        echo "<td>{$concern['status']}</td>";
        echo "<td>{$concern['urgency']}</td>";
        echo "<td>" . (empty($concern['admin_notes']) ? 'NULL' : substr($concern['admin_notes'], 0, 20) . '...') . "</td>";
        echo "<td>" . (empty($concern['resolution_notes']) ? 'NULL' : substr($concern['resolution_notes'], 0, 20) . '...') . "</td>";
        echo "<td>{$concern['created_at']}</td>";
        echo "<td>{$concern['updated_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "❌ No concerns found in database<br>";
}

// Test the update query
echo "<h3>3. Testing Update Query</h3>";
if ($concerns->num_rows > 0) {
    // Get the first concern
    $conn->query("SELECT id FROM client_concerns LIMIT 1");
    $result = $conn->query("SELECT id FROM client_concerns LIMIT 1");
    $concern = $result->fetch_assoc();
    $concern_id = $concern['id'];
    
    echo "Testing update on concern ID: $concern_id<br>";
    
    // Test the exact update query from the code
    $stmt = $conn->prepare("UPDATE client_concerns SET status = ?, urgency = ?, resolution_notes = ?, admin_notes = ?, updated_at = NOW() WHERE id = ?");
    if ($stmt) {
        echo "✅ Prepared statement created successfully<br>";
        
        $status = 'in_progress';
        $urgency = 'High';
        $resolution_notes = 'Test resolution notes';
        $admin_notes = 'Test admin notes';
        
        $stmt->bind_param("ssssi", $status, $urgency, $resolution_notes, $admin_notes, $concern_id);
        
        if ($stmt->execute()) {
            echo "✅ Update query executed successfully<br>";
            echo "Rows affected: " . $stmt->affected_rows . "<br>";
            
            // Check if the update worked
            $check = $conn->query("SELECT status, urgency, resolution_notes, admin_notes, updated_at FROM client_concerns WHERE id = $concern_id");
            $updated = $check->fetch_assoc();
            echo "<h4>Updated Values:</h4>";
            echo "Status: {$updated['status']}<br>";
            echo "Urgency: {$updated['urgency']}<br>";
            echo "Resolution Notes: {$updated['resolution_notes']}<br>";
            echo "Admin Notes: {$updated['admin_notes']}<br>";
            echo "Updated At: {$updated['updated_at']}<br>";
            
        } else {
            echo "❌ Update query failed: " . $stmt->error . "<br>";
        }
        $stmt->close();
    } else {
        echo "❌ Failed to prepare statement: " . $conn->error . "<br>";
    }
} else {
    echo "❌ No concerns available for testing<br>";
}

// Test form data simulation
echo "<h3>4. Testing Form Data Processing</h3>";
$_POST['update_concern'] = true;
$_POST['concern_id'] = $concern_id ?? 1;
$_POST['status'] = 'resolved';
$_POST['urgency'] = 'Medium';
$_POST['resolution_notes'] = 'Test resolution from form';
$_POST['admin_notes'] = 'Test admin notes from form';
$_POST['notify_client'] = '1';
$_POST['csrf_token'] = $_SESSION['csrf_token'];

echo "Simulated POST data:<br>";
echo "concern_id: {$_POST['concern_id']}<br>";
echo "status: {$_POST['status']}<br>";
echo "urgency: {$_POST['urgency']}<br>";
echo "resolution_notes: {$_POST['resolution_notes']}<br>";
echo "admin_notes: {$_POST['admin_notes']}<br>";
echo "notify_client: {$_POST['notify_client']}<br>";

// Test the exact code from client.php
if (isset($_POST['update_concern'])) {
    $concern_id = filter_input(INPUT_POST, 'concern_id', FILTER_VALIDATE_INT);
    $status = trim($_POST['status'] ?? 'pending');
    $urgency = trim($_POST['urgency'] ?? '');
    $resolution_notes = trim($_POST['resolution_notes'] ?? '');
    $admin_notes = trim($_POST['admin_notes'] ?? '');
    $notify_client = isset($_POST['notify_client']);

    echo "<h4>Processed Form Data:</h4>";
    echo "concern_id: $concern_id<br>";
    echo "status: $status<br>";
    echo "urgency: $urgency<br>";
    echo "resolution_notes: $resolution_notes<br>";
    echo "admin_notes: $admin_notes<br>";
    echo "notify_client: " . ($notify_client ? 'true' : 'false') . "<br>";

    if (!$concern_id) {
        echo "❌ Invalid concern ID provided.<br>";
    } else {
        echo "✅ Concern ID is valid<br>";
        
        // Test the update query
        $stmt = $conn->prepare("UPDATE client_concerns SET status = ?, urgency = ?, resolution_notes = ?, admin_notes = ?, updated_at = NOW() WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param("ssssi", $status, $urgency, $resolution_notes, $admin_notes, $concern_id);
            
            if ($stmt->execute()) {
                echo "✅ Form update successful! Rows affected: " . $stmt->affected_rows . "<br>";
            } else {
                echo "❌ Form update failed: " . $stmt->error . "<br>";
            }
            $stmt->close();
        } else {
            echo "❌ Failed to prepare form update statement: " . $conn->error . "<br>";
        }
    }
}

echo "<h3>5. Testing Complete</h3>";
echo "If you see ✅ marks above, the concern update functionality should work properly.<br>";
echo "If you see ❌ marks, there are issues that need to be fixed.<br>";
?>
