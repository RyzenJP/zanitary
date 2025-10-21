<?php
require_once 'db.php';

echo "<h2>Setting up Concern System Database</h2>";

// 1. Check and create client_concerns table
echo "<h3>1. Checking client_concerns table...</h3>";
$result = $conn->query("SHOW TABLES LIKE 'client_concerns'");
if ($result->num_rows > 0) {
    echo "✅ client_concerns table exists<br>";
    
    // Check for required columns
    $columns = [
        'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
        'client_id' => 'INT NOT NULL',
        'location_id' => 'INT NULL',
        'concern_type' => 'VARCHAR(255) NOT NULL',
        'description' => 'TEXT NOT NULL',
        'photo' => 'VARCHAR(255) NULL',
        'urgency' => "ENUM('Low', 'Medium', 'High', 'Critical') DEFAULT 'Medium'",
        'contact_number' => 'VARCHAR(20) NULL',
        'status' => "ENUM('pending', 'in_progress', 'resolved', 'rejected') DEFAULT 'pending'",
        'resolution_notes' => 'TEXT NULL',
        'admin_notes' => 'TEXT NULL',
        'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
        'updated_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
    ];
    
    foreach ($columns as $column => $definition) {
        $check = $conn->query("SHOW COLUMNS FROM client_concerns LIKE '$column'");
        if ($check->num_rows == 0) {
            echo "Adding missing column: $column<br>";
            $conn->query("ALTER TABLE client_concerns ADD COLUMN $column $definition");
        }
    }
    
    // Add foreign keys if they don't exist
    $fk_check = $conn->query("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE 
                              WHERE TABLE_NAME = 'client_concerns' AND CONSTRAINT_NAME = 'fk_client_concerns_client'");
    if ($fk_check->num_rows == 0) {
        echo "Adding foreign key constraint for client_id<br>";
        $conn->query("ALTER TABLE client_concerns ADD CONSTRAINT fk_client_concerns_client 
                     FOREIGN KEY (client_id) REFERENCES clients(client_id) ON DELETE CASCADE");
    }
    
    $fk_check2 = $conn->query("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE 
                               WHERE TABLE_NAME = 'client_concerns' AND CONSTRAINT_NAME = 'fk_client_concerns_location'");
    if ($fk_check2->num_rows == 0) {
        echo "Adding foreign key constraint for location_id<br>";
        $conn->query("ALTER TABLE client_concerns ADD CONSTRAINT fk_client_concerns_location 
                     FOREIGN KEY (location_id) REFERENCES location(location_id) ON DELETE SET NULL");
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

// 2. Check and create notifications table
echo "<h3>2. Checking notifications table...</h3>";
$result = $conn->query("SHOW TABLES LIKE 'notifications'");
if ($result->num_rows > 0) {
    echo "✅ notifications table exists<br>";
    
    // Check for required columns
    $notif_columns = [
        'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
        'client_id' => 'INT NULL',
        'title' => 'VARCHAR(255) NOT NULL',
        'message' => 'TEXT NOT NULL',
        'type' => 'VARCHAR(50) DEFAULT "general"',
        'is_read' => 'BOOLEAN DEFAULT 0',
        'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP'
    ];
    
    foreach ($notif_columns as $column => $definition) {
        $check = $conn->query("SHOW COLUMNS FROM notifications LIKE '$column'");
        if ($check->num_rows == 0) {
            echo "Adding missing column: $column<br>";
            $conn->query("ALTER TABLE notifications ADD COLUMN $column $definition");
        }
    }
    
} else {
    echo "❌ notifications table does not exist. Creating it...<br>";
    
    $createNotifTable = "CREATE TABLE notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        client_id INT NULL,
        title VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        type VARCHAR(50) DEFAULT 'general',
        is_read BOOLEAN DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (client_id) REFERENCES clients(client_id) ON DELETE CASCADE
    )";
    
    if ($conn->query($createNotifTable)) {
        echo "✅ notifications table created successfully<br>";
    } else {
        echo "❌ Failed to create table: " . $conn->error . "<br>";
    }
}

// 3. Create uploads directory
echo "<h3>3. Checking uploads directory...</h3>";
$upload_dir = 'uploads/concerns/';
if (!is_dir($upload_dir)) {
    if (mkdir($upload_dir, 0755, true)) {
        echo "✅ Created uploads/concerns directory<br>";
    } else {
        echo "❌ Failed to create uploads directory<br>";
    }
} else {
    echo "✅ uploads/concerns directory exists<br>";
}

// 4. Insert sample data for testing
echo "<h3>4. Checking for sample data...</h3>";
$sample_count = $conn->query("SELECT COUNT(*) as count FROM client_concerns")->fetch_assoc()['count'];
if ($sample_count == 0) {
    echo "No concerns found. Would you like to insert sample data?<br>";
    echo "<a href='?insert_sample=1' class='btn btn-primary'>Insert Sample Data</a><br>";
} else {
    echo "✅ Found $sample_count existing concerns<br>";
}

// Insert sample data if requested
if (isset($_GET['insert_sample'])) {
    echo "<h3>5. Inserting sample data...</h3>";
    
    // Get a sample client
    $client_result = $conn->query("SELECT client_id FROM clients LIMIT 1");
    if ($client_result->num_rows > 0) {
        $client_id = $client_result->fetch_assoc()['client_id'];
        
        $sample_concerns = [
            [
                'client_id' => $client_id,
                'concern_type' => 'Water Quality',
                'description' => 'The water in our area has a strange taste and odor. We are concerned about the water quality.',
                'urgency' => 'High',
                'status' => 'pending'
            ],
            [
                'client_id' => $client_id,
                'concern_type' => 'Infrastructure',
                'description' => 'There is a broken water pipe in our street that is causing water wastage.',
                'urgency' => 'Critical',
                'status' => 'in_progress'
            ],
            [
                'client_id' => $client_id,
                'concern_type' => 'Service Complaint',
                'description' => 'The scheduled maintenance was not completed as promised.',
                'urgency' => 'Medium',
                'status' => 'resolved',
                'resolution_notes' => 'We have rescheduled the maintenance for next week. We apologize for the inconvenience.'
            ]
        ];
        
        $insert_stmt = $conn->prepare("INSERT INTO client_concerns (client_id, concern_type, description, urgency, status, resolution_notes, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
        
        foreach ($sample_concerns as $concern) {
            $insert_stmt->bind_param("isssss", 
                $concern['client_id'],
                $concern['concern_type'],
                $concern['description'],
                $concern['urgency'],
                $concern['status'],
                $concern['resolution_notes'] ?? null
            );
            
            if ($insert_stmt->execute()) {
                echo "✅ Inserted sample concern: {$concern['concern_type']}<br>";
            } else {
                echo "❌ Failed to insert sample concern: " . $insert_stmt->error . "<br>";
            }
        }
        
        $insert_stmt->close();
    } else {
        echo "❌ No clients found. Please create a client first.<br>";
    }
}

// 5. Test the system
echo "<h3>6. Testing the system...</h3>";

// Test database connections
$test_result = $conn->query("SELECT COUNT(*) as count FROM client_concerns");
if ($test_result) {
    $count = $test_result->fetch_assoc()['count'];
    echo "✅ Database connection working. Found $count concerns.<br>";
} else {
    echo "❌ Database connection failed.<br>";
}

// Test file permissions
if (is_writable($upload_dir)) {
    echo "✅ Upload directory is writable.<br>";
} else {
    echo "❌ Upload directory is not writable.<br>";
}

echo "<h3>Setup Complete!</h3>";
echo "<p>The concern system is now ready to use.</p>";
echo "<ul>";
echo "<li><a href='client_concern.php'>Submit a Concern (Client)</a></li>";
echo "<li><a href='client_my_concerns.php'>View My Concerns (Client)</a></li>";
echo "<li><a href='admin_concerns.php'>Manage Concerns (Admin)</a></li>";
echo "</ul>";

$conn->close();
?>
