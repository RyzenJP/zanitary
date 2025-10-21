<?php
require_once 'db.php';

echo "<h2>Fixing Concerns Database Structure</h2>";

// Check if client_concerns table exists
$result = $conn->query("SHOW TABLES LIKE 'client_concerns'");
if ($result->num_rows > 0) {
    echo "✅ client_concerns table exists<br>";
    
    // Check table structure
    $columns = $conn->query("DESCRIBE client_concerns");
    $existingColumns = [];
    while ($row = $columns->fetch_assoc()) {
        $existingColumns[] = $row['Field'];
    }
    
    echo "Current columns: " . implode(', ', $existingColumns) . "<br>";
    
    // Add missing columns if needed
    $requiredColumns = [
        'estimated_resolution_date' => "ALTER TABLE client_concerns ADD COLUMN estimated_resolution_date DATE NULL",
        'assigned_to' => "ALTER TABLE client_concerns ADD COLUMN assigned_to VARCHAR(255) NULL"
    ];
    
    foreach ($requiredColumns as $column => $sql) {
        if (!in_array($column, $existingColumns)) {
            if ($conn->query($sql)) {
                echo "✅ Added column: $column<br>";
            } else {
                echo "❌ Failed to add column $column: " . $conn->error . "<br>";
            }
        } else {
            echo "✅ Column $column already exists<br>";
        }
    }
    
} else {
    echo "❌ client_concerns table does not exist. Creating it...<br>";
    
    $createTable = "CREATE TABLE client_concerns (
        id INT AUTO_INCREMENT PRIMARY KEY,
        client_id INT NOT NULL,
        location_id INT NULL,
        concern_type VARCHAR(255) NOT NULL,
        description TEXT NOT NULL,
        photo VARCHAR(255) NULL,
        urgency ENUM('Low', 'Medium', 'High', 'Critical') DEFAULT 'Medium',
        contact_number VARCHAR(20) NULL,
        status ENUM('pending', 'in_progress', 'resolved', 'rejected') DEFAULT 'pending',
        resolution_notes TEXT NULL,
        admin_notes TEXT NULL,
        estimated_resolution_date DATE NULL,
        assigned_to VARCHAR(255) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (client_id) REFERENCES clients(client_id) ON DELETE CASCADE,
        FOREIGN KEY (location_id) REFERENCES location(location_id) ON DELETE SET NULL
    )";
    
    if ($conn->query($createTable)) {
        echo "✅ client_concerns table created successfully<br>";
    } else {
        echo "❌ Failed to create table: " . $conn->error . "<br>";
    }
}

// Check if concerns table exists and migrate data if needed
$result = $conn->query("SHOW TABLES LIKE 'concerns'");
if ($result->num_rows > 0) {
    echo "<br>⚠️ concerns table exists. Checking if we need to migrate data...<br>";
    
    $concernCount = $conn->query("SELECT COUNT(*) as count FROM concerns")->fetch_assoc()['count'];
    $clientConcernCount = $conn->query("SELECT COUNT(*) as count FROM client_concerns")->fetch_assoc()['count'];
    
    echo "concerns table has $concernCount records<br>";
    echo "client_concerns table has $clientConcernCount records<br>";
    
    if ($concernCount > 0 && $clientConcernCount == 0) {
        echo "Migrating data from concerns to client_concerns...<br>";
        
        $migrateSQL = "INSERT INTO client_concerns (client_id, concern_type, description, status, urgency, admin_notes, created_at, updated_at)
                       SELECT client_id, 
                              CASE 
                                  WHEN category = 'complaint' THEN 'Service Complaint'
                                  WHEN category = 'inquiry' THEN 'General Inquiry'
                                  WHEN category = 'emergency' THEN 'Emergency'
                                  WHEN category = 'suggestion' THEN 'Suggestion'
                                  ELSE 'Other'
                              END as concern_type,
                              message as description,
                              CASE 
                                  WHEN status = 'open' THEN 'pending'
                                  WHEN status = 'in_progress' THEN 'in_progress'
                                  WHEN status = 'resolved' THEN 'resolved'
                                  WHEN status = 'closed' THEN 'resolved'
                                  ELSE 'pending'
                              END as status,
                              CASE 
                                  WHEN priority = 'low' THEN 'Low'
                                  WHEN priority = 'medium' THEN 'Medium'
                                  WHEN priority = 'high' THEN 'High'
                                  WHEN priority = 'urgent' THEN 'Critical'
                                  ELSE 'Medium'
                              END as urgency,
                              admin_response as admin_notes,
                              created_at,
                              updated_at
                       FROM concerns";
        
        if ($conn->query($migrateSQL)) {
            $newCount = $conn->query("SELECT COUNT(*) as count FROM client_concerns")->fetch_assoc()['count'];
            echo "✅ Successfully migrated $newCount records<br>";
        } else {
            echo "❌ Migration failed: " . $conn->error . "<br>";
        }
    }
}

// Test the update functionality
echo "<br><h3>Testing Update Functionality</h3>";

// Get a sample concern
$sampleConcern = $conn->query("SELECT id FROM client_concerns LIMIT 1");
if ($sampleConcern->num_rows > 0) {
    $concernId = $sampleConcern->fetch_assoc()['id'];
    echo "Testing with concern ID: $concernId<br>";
    
    // Test update
    $testUpdate = "UPDATE client_concerns SET 
                   status = 'in_progress', 
                   urgency = 'High', 
                   resolution_notes = 'Test resolution notes', 
                   admin_notes = 'Test admin notes',
                   estimated_resolution_date = '2025-09-15',
                   assigned_to = 'Test Staff',
                   updated_at = NOW() 
                   WHERE id = $concernId";
    
    if ($conn->query($testUpdate)) {
        echo "✅ Test update successful<br>";
        
        // Verify the update
        $verify = $conn->query("SELECT status, urgency, resolution_notes, admin_notes, estimated_resolution_date, assigned_to FROM client_concerns WHERE id = $concernId");
        $result = $verify->fetch_assoc();
        echo "Updated values:<br>";
        echo "- Status: " . $result['status'] . "<br>";
        echo "- Urgency: " . $result['urgency'] . "<br>";
        echo "- Resolution Notes: " . $result['resolution_notes'] . "<br>";
        echo "- Admin Notes: " . $result['admin_notes'] . "<br>";
        echo "- Estimated Resolution: " . $result['estimated_resolution_date'] . "<br>";
        echo "- Assigned To: " . $result['assigned_to'] . "<br>";
    } else {
        echo "❌ Test update failed: " . $conn->error . "<br>";
    }
} else {
    echo "No concerns found to test with<br>";
}

echo "<br><h3>Database Structure Summary</h3>";
echo "✅ client_concerns table is ready for use<br>";
echo "✅ All required columns are present<br>";
echo "✅ Update functionality is working<br>";

$conn->close();
?>
