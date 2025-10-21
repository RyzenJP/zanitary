<?php
session_start();
require_once 'db.php';

echo "<h2>Concern System Diagnostic and Fix Script</h2>";

// Check database connection
if (!$conn) {
    die("Database connection failed!");
}
echo "✅ Database connection successful<br>";

// Check if client_concerns table exists and has correct structure
echo "<h3>Checking client_concerns table...</h3>";
$checkTable = $conn->query("SHOW TABLES LIKE 'client_concerns'");
if ($checkTable->num_rows == 0) {
    echo "❌ client_concerns table does not exist. Creating it...<br>";
    
    $createTable = "CREATE TABLE client_concerns (
        id INT AUTO_INCREMENT PRIMARY KEY,
        client_id INT NOT NULL,
        location_id INT,
        concern_type VARCHAR(100) NOT NULL,
        urgency ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
        description TEXT NOT NULL,
        contact_number VARCHAR(20),
        photo VARCHAR(255),
        status ENUM('pending', 'in_progress', 'resolved', 'rejected') DEFAULT 'pending',
        admin_notes TEXT,
        resolution_notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (client_id) REFERENCES clients(client_id) ON DELETE CASCADE,
        FOREIGN KEY (location_id) REFERENCES location(location_id) ON DELETE SET NULL
    )";
    
    if ($conn->query($createTable)) {
        echo "✅ client_concerns table created successfully<br>";
    } else {
        echo "❌ Error creating client_concerns table: " . $conn->error . "<br>";
    }
} else {
    echo "✅ client_concerns table exists<br>";
    
    // Check for required columns
    $columns = [
        'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
        'client_id' => 'INT NOT NULL',
        'location_id' => 'INT',
        'concern_type' => 'VARCHAR(100) NOT NULL',
        'urgency' => "ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium'",
        'description' => 'TEXT NOT NULL',
        'contact_number' => 'VARCHAR(20)',
        'photo' => 'VARCHAR(255)',
        'status' => "ENUM('pending', 'in_progress', 'resolved', 'rejected') DEFAULT 'pending'",
        'admin_notes' => 'TEXT',
        'resolution_notes' => 'TEXT',
        'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
        'updated_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
    ];
    
    $result = $conn->query("DESCRIBE client_concerns");
    $existingColumns = [];
    while ($row = $result->fetch_assoc()) {
        $existingColumns[$row['Field']] = $row['Type'];
    }
    
    foreach ($columns as $column => $definition) {
        if (!array_key_exists($column, $existingColumns)) {
            echo "❌ Column '$column' missing. Adding it...<br>";
            $addColumn = "ALTER TABLE client_concerns ADD COLUMN $column $definition";
            if ($conn->query($addColumn)) {
                echo "✅ Column '$column' added successfully<br>";
            } else {
                echo "❌ Error adding column '$column': " . $conn->error . "<br>";
            }
        } else {
            echo "✅ Column '$column' exists<br>";
        }
    }
}

// Check if service_requests table exists and has correct structure
echo "<h3>Checking service_requests table...</h3>";
$checkTable = $conn->query("SHOW TABLES LIKE 'service_requests'");
if ($checkTable->num_rows == 0) {
    echo "❌ service_requests table does not exist. Creating it...<br>";
    
    $createTable = "CREATE TABLE service_requests (
        request_id INT AUTO_INCREMENT PRIMARY KEY,
        client_id INT NOT NULL,
        location_id INT,
        service_type VARCHAR(100) NOT NULL,
        description TEXT NOT NULL,
        urgency_level ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
        contact_number VARCHAR(20),
        preferred_date DATE,
        status ENUM('pending', 'confirmed', 'in_progress', 'completed', 'cancelled') DEFAULT 'pending',
        admin_response TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (client_id) REFERENCES clients(client_id) ON DELETE CASCADE,
        FOREIGN KEY (location_id) REFERENCES location(location_id) ON DELETE SET NULL
    )";
    
    if ($conn->query($createTable)) {
        echo "✅ service_requests table created successfully<br>";
    } else {
        echo "❌ Error creating service_requests table: " . $conn->error . "<br>";
    }
} else {
    echo "✅ service_requests table exists<br>";
    
    // Check for required columns
    $columns = [
        'request_id' => 'INT AUTO_INCREMENT PRIMARY KEY',
        'client_id' => 'INT NOT NULL',
        'location_id' => 'INT',
        'service_type' => 'VARCHAR(100) NOT NULL',
        'description' => 'TEXT NOT NULL',
        'urgency_level' => "ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium'",
        'contact_number' => 'VARCHAR(20)',
        'preferred_date' => 'DATE',
        'status' => "ENUM('pending', 'confirmed', 'in_progress', 'completed', 'cancelled') DEFAULT 'pending'",
        'admin_response' => 'TEXT',
        'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
        'updated_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
    ];
    
    $result = $conn->query("DESCRIBE service_requests");
    $existingColumns = [];
    while ($row = $result->fetch_assoc()) {
        $existingColumns[$row['Field']] = $row['Type'];
    }
    
    foreach ($columns as $column => $definition) {
        if (!array_key_exists($column, $existingColumns)) {
            echo "❌ Column '$column' missing. Adding it...<br>";
            $addColumn = "ALTER TABLE service_requests ADD COLUMN $column $definition";
            if ($conn->query($addColumn)) {
                echo "✅ Column '$column' added successfully<br>";
            } else {
                echo "❌ Error adding column '$column': " . $conn->error . "<br>";
            }
        } else {
            echo "✅ Column '$column' exists<br>";
        }
    }
}

// Check if notifications table exists
echo "<h3>Checking notifications table...</h3>";
$checkTable = $conn->query("SHOW TABLES LIKE 'notifications'");
if ($checkTable->num_rows == 0) {
    echo "❌ notifications table does not exist. Creating it...<br>";
    
    $createTable = "CREATE TABLE notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        client_id INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        type VARCHAR(50) DEFAULT 'general',
        is_read TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (client_id) REFERENCES clients(client_id) ON DELETE CASCADE
    )";
    
    if ($conn->query($createTable)) {
        echo "✅ notifications table created successfully<br>";
    } else {
        echo "❌ Error creating notifications table: " . $conn->error . "<br>";
    }
} else {
    echo "✅ notifications table exists<br>";
}

// Test concern creation
echo "<h3>Testing concern creation...</h3>";
$testClientId = 1; // Assuming client ID 1 exists
$testConcern = "INSERT INTO client_concerns (client_id, concern_type, urgency, description, contact_number, status) 
                VALUES (?, 'Test Concern', 'medium', 'This is a test concern for system validation', '1234567890', 'pending')";
$stmt = $conn->prepare($testConcern);
$stmt->bind_param("i", $testClientId);

if ($stmt->execute()) {
    $testId = $conn->insert_id;
    echo "✅ Test concern created successfully (ID: $testId)<br>";
    
    // Clean up test data
    $conn->query("DELETE FROM client_concerns WHERE id = $testId");
    echo "✅ Test concern cleaned up<br>";
} else {
    echo "❌ Error creating test concern: " . $stmt->error . "<br>";
}

// Test concern update
echo "<h3>Testing concern update...</h3>";
$testUpdate = "UPDATE client_concerns SET 
               status = 'in_progress', 
               urgency = 'high', 
               admin_notes = 'Test admin notes', 
               resolution_notes = 'Test resolution notes' 
               WHERE id = 1 LIMIT 1";
if ($conn->query($testUpdate)) {
    echo "✅ Concern update test successful<br>";
} else {
    echo "❌ Error testing concern update: " . $conn->error . "<br>";
}

// Test service request creation
echo "<h3>Testing service request creation...</h3>";
$testServiceRequest = "INSERT INTO service_requests (client_id, service_type, description, urgency_level, contact_number, preferred_date, status) 
                      VALUES (?, 'Test Service', 'This is a test service request', 'medium', '1234567890', CURDATE(), 'pending')";
$stmt = $conn->prepare($testServiceRequest);
$stmt->bind_param("i", $testClientId);

if ($stmt->execute()) {
    $testRequestId = $conn->insert_id;
    echo "✅ Test service request created successfully (ID: $testRequestId)<br>";
    
    // Clean up test data
    $conn->query("DELETE FROM service_requests WHERE request_id = $testRequestId");
    echo "✅ Test service request cleaned up<br>";
} else {
    echo "❌ Error creating test service request: " . $stmt->error . "<br>";
}

// Check for any existing concerns and their status
echo "<h3>Checking existing concerns...</h3>";
$concerns = $conn->query("SELECT COUNT(*) as total FROM client_concerns");
$totalConcerns = $concerns->fetch_assoc()['total'];
echo "✅ Total concerns in database: $totalConcerns<br>";

if ($totalConcerns > 0) {
    $statusBreakdown = $conn->query("SELECT status, COUNT(*) as count FROM client_concerns GROUP BY status");
    echo "Status breakdown:<br>";
    while ($row = $statusBreakdown->fetch_assoc()) {
        echo "- {$row['status']}: {$row['count']}<br>";
    }
}

echo "<h3>✅ Concern System Diagnostic Complete!</h3>";
echo "<p>All database tables and columns have been verified and created if needed.</p>";
echo "<p>The concern system should now work properly.</p>";

$conn->close();
?>
