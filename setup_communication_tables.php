<?php
include('db.php');

// Create the communication flow tables
$tables = [
    // 1. Appointments Table
    "CREATE TABLE IF NOT EXISTS appointments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        client_id INT NOT NULL,
        appointment_date DATE NOT NULL,
        appointment_time TIME NOT NULL,
        purpose VARCHAR(255) NOT NULL,
        barangay VARCHAR(100) NOT NULL,
        status ENUM('pending', 'approved', 'rejected', 'rescheduled', 'completed') DEFAULT 'pending',
        admin_notes TEXT,
        assigned_worker_id INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (assigned_worker_id) REFERENCES users(id) ON DELETE SET NULL
    )",
    
    // 2. Service Requests Table
    "CREATE TABLE IF NOT EXISTS service_requests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        client_id INT NOT NULL,
        request_type ENUM('water_quality_check', 'sanitation_inspection', 'document_request', 'other') NOT NULL,
        barangay VARCHAR(100) NOT NULL,
        urgency ENUM('low', 'medium', 'high', 'emergency') DEFAULT 'medium',
        description TEXT NOT NULL,
        status ENUM('pending', 'in_progress', 'completed', 'cancelled') DEFAULT 'pending',
        assigned_worker_id INT NULL,
        admin_notes TEXT,
        completion_notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        completed_at TIMESTAMP NULL,
        FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (assigned_worker_id) REFERENCES users(id) ON DELETE SET NULL
    )",
    
    // 3. Concerns/Feedback Table
    "CREATE TABLE IF NOT EXISTS concerns (
        id INT AUTO_INCREMENT PRIMARY KEY,
        client_id INT NOT NULL,
        category ENUM('complaint', 'inquiry', 'emergency', 'suggestion') NOT NULL,
        subject VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        status ENUM('open', 'in_progress', 'resolved', 'closed') DEFAULT 'open',
        priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium',
        admin_response TEXT,
        escalated_to_service_request BOOLEAN DEFAULT FALSE,
        service_request_id INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        resolved_at TIMESTAMP NULL,
        FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (service_request_id) REFERENCES service_requests(id) ON DELETE SET NULL
    )",
    
    // 4. Notifications Table
    "CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        type ENUM('appointment', 'service_request', 'concern', 'general') NOT NULL,
        title VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        related_id INT NULL,
        related_type VARCHAR(50) NULL,
        is_read BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )",
    
    // 5. Communication Log Table
    "CREATE TABLE IF NOT EXISTS communication_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        admin_id INT NULL,
        type ENUM('appointment', 'service_request', 'concern') NOT NULL,
        action VARCHAR(100) NOT NULL,
        details TEXT,
        related_id INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL
    )"
];

// Execute table creation
$success = true;
foreach ($tables as $sql) {
    if (!$conn->query($sql)) {
        echo "Error creating table: " . $conn->error . "<br>";
        $success = false;
    }
}

// Create indexes for better performance
$indexes = [
    "CREATE INDEX IF NOT EXISTS idx_appointments_client_id ON appointments(client_id)",
    "CREATE INDEX IF NOT EXISTS idx_appointments_status ON appointments(status)",
    "CREATE INDEX IF NOT EXISTS idx_appointments_date ON appointments(appointment_date)",
    "CREATE INDEX IF NOT EXISTS idx_service_requests_client_id ON service_requests(client_id)",
    "CREATE INDEX IF NOT EXISTS idx_service_requests_status ON service_requests(status)",
    "CREATE INDEX IF NOT EXISTS idx_service_requests_type ON service_requests(request_type)",
    "CREATE INDEX IF NOT EXISTS idx_concerns_client_id ON concerns(client_id)",
    "CREATE INDEX IF NOT EXISTS idx_concerns_status ON concerns(status)",
    "CREATE INDEX IF NOT EXISTS idx_concerns_category ON concerns(category)",
    "CREATE INDEX IF NOT EXISTS idx_notifications_user_id ON notifications(user_id)",
    "CREATE INDEX IF NOT EXISTS idx_notifications_is_read ON notifications(is_read)",
    "CREATE INDEX IF NOT EXISTS idx_communication_log_user_id ON communication_log(user_id)",
    "CREATE INDEX IF NOT EXISTS idx_communication_log_type ON communication_log(type)"
];

foreach ($indexes as $sql) {
    if (!$conn->query($sql)) {
        echo "Error creating index: " . $conn->error . "<br>";
        $success = false;
    }
}

if ($success) {
    echo "✅ All communication flow tables created successfully!<br>";
    echo "✅ Indexes created successfully!<br>";
    echo "<a href='client_dashboard_main.php'>Go to Client Dashboard</a><br>";
    echo "<a href='client.php'>Go to Admin Client Management</a>";
} else {
    echo "❌ Some errors occurred during table creation.";
}

$conn->close();
?>
