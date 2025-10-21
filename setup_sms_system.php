<?php
require_once 'db.php';

echo "<h2>Setting up SMS Notification System</h2>";

// 1. Create SMS logs table
echo "<h3>1. Creating SMS logs table...</h3>";
$createTableSQL = "
CREATE TABLE IF NOT EXISTS `sms_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `appointment_id` int(11) NOT NULL,
  `sms_type` varchar(50) NOT NULL COMMENT 'approval, rejection, reschedule, reminder, cancellation',
  `phone_number` varchar(20) NOT NULL,
  `message` text NOT NULL,
  `success` tinyint(1) NOT NULL DEFAULT 0,
  `response_message` text,
  `sent_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_appointment_id` (`appointment_id`),
  KEY `idx_sms_type` (`sms_type`),
  KEY `idx_sent_at` (`sent_at`),
  KEY `idx_success` (`success`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='SMS notification logs for appointments';
";

if (mysqli_query($conn, $createTableSQL)) {
    echo "<p style='color: green;'>✓ SMS logs table created successfully</p>";
} else {
    echo "<p style='color: red;'>✗ Error creating SMS logs table: " . mysqli_error($conn) . "</p>";
}

// 2. Check if appointments table has required fields
echo "<h3>2. Checking appointments table structure...</h3>";
$result = mysqli_query($conn, "DESCRIBE appointments");
if ($result) {
    $fields = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $fields[] = $row['Field'];
    }
    
    // Check for required fields
    $requiredFields = ['appointment_id', 'client_id', 'appointment_date', 'appointment_time', 'status'];
    $missingFields = [];
    
    foreach ($requiredFields as $field) {
        if (!in_array($field, $fields)) {
            $missingFields[] = $field;
        }
    }
    
    if (empty($missingFields)) {
        echo "<p style='color: green;'>✓ All required fields found in appointments table</p>";
    } else {
        echo "<p style='color: red;'>✗ Missing fields: " . implode(', ', $missingFields) . "</p>";
    }
    
    // Check for rejection_reason field
    if (!in_array('rejection_reason', $fields)) {
        echo "<h3>3. Adding rejection_reason field to appointments table...</h3>";
        $alterSQL = "ALTER TABLE appointments ADD COLUMN rejection_reason TEXT AFTER status";
        if (mysqli_query($conn, $alterSQL)) {
            echo "<p style='color: green;'>✓ rejection_reason field added successfully</p>";
        } else {
            echo "<p style='color: red;'>✗ Error adding rejection_reason field: " . mysqli_error($conn) . "</p>";
        }
    } else {
        echo "<p style='color: green;'>✓ rejection_reason field already exists</p>";
    }
    
    // Check for updated_at field
    if (!in_array('updated_at', $fields)) {
        echo "<h3>4. Adding updated_at field to appointments table...</h3>";
        $alterSQL = "ALTER TABLE appointments ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at";
        if (mysqli_query($conn, $alterSQL)) {
            echo "<p style='color: green;'>✓ updated_at field added successfully</p>";
        } else {
            echo "<p style='color: red;'>✗ Error adding updated_at field: " . mysqli_error($conn) . "</p>";
        }
    } else {
        echo "<p style='color: green;'>✓ updated_at field already exists</p>";
    }
    
} else {
    echo "<p style='color: red;'>✗ Error checking appointments table: " . mysqli_error($conn) . "</p>";
}

// 3. Check if clients table has contact_number field
echo "<h3>5. Checking clients table structure...</h3>";
$result = mysqli_query($conn, "DESCRIBE clients");
if ($result) {
    $fields = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $fields[] = $row['Field'];
    }
    
    if (in_array('contact_number', $fields)) {
        echo "<p style='color: green;'>✓ contact_number field found in clients table</p>";
    } else {
        echo "<p style='color: red;'>✗ contact_number field not found in clients table</p>";
        echo "<p style='color: orange;'>Note: You need to add a contact_number field to store client phone numbers</p>";
    }
} else {
    echo "<p style='color: red;'>✗ Error checking clients table: " . mysqli_error($conn) . "</p>";
}

// 4. Test SMS service
echo "<h3>6. Testing SMS service...</h3>";
if (file_exists('includes/SMSService.php')) {
    echo "<p style='color: green;'>✓ SMSService.php found</p>";
    
    if (file_exists('config/sms_config.php')) {
        echo "<p style='color: green;'>✓ sms_config.php found</p>";
        
        // Try to include and test
        try {
            require_once 'includes/SMSService.php';
            $smsService = new SMSService();
            $testResult = $smsService->testService();
            
            if ($testResult['success']) {
                echo "<p style='color: green;'>✓ SMS service test successful</p>";
                if (isset($testResult['debug']) && $testResult['debug']) {
                    echo "<p style='color: blue;'>ℹ Running in DEBUG mode - no actual SMS sent</p>";
                }
            } else {
                echo "<p style='color: orange;'>⚠ SMS service test failed: " . $testResult['message'] . "</p>";
            }
        } catch (Exception $e) {
            echo "<p style='color: red;'>✗ Error testing SMS service: " . $e->getMessage() . "</p>";
        }
    } else {
        echo "<p style='color: red;'>✗ sms_config.php not found</p>";
    }
} else {
    echo "<p style='color: red;'>✗ SMSService.php not found</p>";
}

// 5. Final status
echo "<h3>7. Setup Summary</h3>";
$result = mysqli_query($conn, "SHOW TABLES LIKE 'sms_logs'");
$smsLogsExists = $result->num_rows > 0;

if ($smsLogsExists) {
    echo "<p style='color: green;'><strong>✓ SMS Notification System Setup Complete!</strong></p>";
    echo "<p><strong>Next Steps:</strong></p>";
    echo "<ol>";
    echo "<li>Update your SMS credentials in <code>config/sms_config.php</code></li>";
    echo "<li>Test the system using <a href='test_sms_service.php' target='_blank'>test_sms_service.php</a></li>";
    echo "<li>Integrate SMS notifications into your appointment management workflow</li>";
    echo "</ol>";
    
    echo "<p><strong>Available Features:</strong></p>";
    echo "<ul>";
    echo "<li>✓ SMS notifications for appointment approval</li>";
    echo "<li>✓ SMS notifications for appointment rejection</li>";
    echo "<li>✓ SMS notifications for appointment rescheduling</li>";
    echo "<li>✓ SMS logs tracking</li>";
    echo "<li>✓ Support for Twilio and Vonage SMS services</li>";
    echo "<li>✓ Debug mode for testing</li>";
    echo "</ul>";
} else {
    echo "<p style='color: red;'><strong>✗ SMS system setup incomplete. Please check the errors above.</strong></p>";
}

mysqli_close($conn);
?>
