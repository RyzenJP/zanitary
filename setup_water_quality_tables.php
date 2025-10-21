<?php
/**
 * Water Quality Management Database Setup
 * Creates all necessary tables for the integrated sensor system
 */

include 'db.php';

echo "Setting up Water Quality Management System Tables...\n";

// 1. Create water_quality table
$water_quality_table = "
CREATE TABLE IF NOT EXISTS `water_quality` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `client_id` int(11) DEFAULT NULL,
  `field_worker_id` int(11) DEFAULT NULL,
  `location` varchar(255) NOT NULL,
  `tds_value` float NOT NULL,
  `turbidity_value` float NOT NULL,
  `ph_value` float NOT NULL,
  `temperature` float DEFAULT NULL,
  `status` enum('Safe','Unsafe') DEFAULT 'Safe',
  `remarks` text,
  `admin_remarks` text,
  `verified_by` int(11) DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `sensor_data_id` int(11) DEFAULT NULL,
  `recorded_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `client_id` (`client_id`),
  KEY `field_worker_id` (`field_worker_id`),
  KEY `verified_by` (`verified_by`),
  KEY `sensor_data_id` (`sensor_data_id`),
  KEY `recorded_at` (`recorded_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";

if ($conn->query($water_quality_table)) {
    echo "✓ water_quality table created successfully\n";
} else {
    echo "✗ Error creating water_quality table: " . $conn->error . "\n";
}

// 2. Create water_test_results table
$water_test_results_table = "
CREATE TABLE IF NOT EXISTS `water_test_results` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `worker_id` int(11) NOT NULL,
  `location_id` int(11) NOT NULL,
  `sensor_data_id` int(11) DEFAULT NULL,
  `ph_level` float NOT NULL,
  `tds_level` float NOT NULL,
  `turbidity` float NOT NULL,
  `temperature` float NOT NULL,
  `quality_status` varchar(50) NOT NULL,
  `test_date` datetime NOT NULL,
  `notes` text,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `worker_id` (`worker_id`),
  KEY `location_id` (`location_id`),
  KEY `sensor_data_id` (`sensor_data_id`),
  KEY `test_date` (`test_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";

if ($conn->query($water_test_results_table)) {
    echo "✓ water_test_results table created successfully\n";
} else {
    echo "✗ Error creating water_test_results table: " . $conn->error . "\n";
}

// 3. Create water_quality_notifications table
$water_quality_notifications_table = "
CREATE TABLE IF NOT EXISTS `water_quality_notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `client_id` int(11) NOT NULL,
  `water_quality_id` int(11) NOT NULL,
  `notification_type` enum('new_test','status_update','alert') NOT NULL,
  `message` text NOT NULL,
  `sent_via` varchar(50) DEFAULT 'in_app',
  `is_read` tinyint(1) DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `client_id` (`client_id`),
  KEY `water_quality_id` (`water_quality_id`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";

if ($conn->query($water_quality_notifications_table)) {
    echo "✓ water_quality_notifications table created successfully\n";
} else {
    echo "✗ Error creating water_quality_notifications table: " . $conn->error . "\n";
}

// 4. Ensure TDS readings table exists
$tds_readings_table = "
CREATE TABLE IF NOT EXISTS `tds_readings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tds_value` float NOT NULL,
  `analog_value` int(11) NOT NULL,
  `voltage` float NOT NULL,
  `reading_time` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `reading_time` (`reading_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";

if ($conn->query($tds_readings_table)) {
    echo "✓ tds_readings table created successfully\n";
} else {
    echo "✗ Error creating tds_readings table: " . $conn->error . "\n";
}

// 5. Ensure turbidity readings table exists
$turbidity_readings_table = "
CREATE TABLE IF NOT EXISTS `turbidity_readings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ntu_value` float NOT NULL,
  `analog_value` int(11) NOT NULL,
  `voltage` float NOT NULL,
  `raw_adc` int(11) DEFAULT NULL,
  `vout_esp32` float DEFAULT NULL,
  `sensor_voltage` float DEFAULT NULL,
  `water_quality` varchar(50) DEFAULT NULL,
  `reading_time` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `reading_time` (`reading_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";

if ($conn->query($turbidity_readings_table)) {
    echo "✓ turbidity_readings table created successfully\n";
} else {
    echo "✗ Error creating turbidity_readings table: " . $conn->error . "\n";
}

// 6. Create device_status table for tracking sensor health
$device_status_table = "
CREATE TABLE IF NOT EXISTS `device_status` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `device_id` varchar(100) NOT NULL,
  `device_type` varchar(50) NOT NULL,
  `status` enum('online','offline','error') NOT NULL DEFAULT 'offline',
  `last_ping` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `location_id` int(11) DEFAULT NULL,
  `ip_address` varchar(50) DEFAULT NULL,
  `firmware_version` varchar(50) DEFAULT NULL,
  `battery_level` int(11) DEFAULT NULL,
  `notes` text,
  PRIMARY KEY (`id`),
  UNIQUE KEY `device_id` (`device_id`),
  KEY `location_id` (`location_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";

if ($conn->query($device_status_table)) {
    echo "✓ device_status table created successfully\n";
} else {
    echo "✗ Error creating device_status table: " . $conn->error . "\n";
}

// 7. Create water_quality_alerts table
$water_quality_alerts_table = "
CREATE TABLE IF NOT EXISTS `water_quality_alerts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `alert_type` enum('critical','warning','info') NOT NULL,
  `location_id` int(11) DEFAULT NULL,
  `message` text NOT NULL,
  `parameters` json DEFAULT NULL,
  `resolved` tinyint(1) DEFAULT '0',
  `resolved_by` int(11) DEFAULT NULL,
  `resolved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `location_id` (`location_id`),
  KEY `resolved` (`resolved`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";

if ($conn->query($water_quality_alerts_table)) {
    echo "✓ water_quality_alerts table created successfully\n";
} else {
    echo "✗ Error creating water_quality_alerts table: " . $conn->error . "\n";
}

// 8. Add foreign key constraints if they don't exist
$add_foreign_keys = [
    "ALTER TABLE `water_quality` 
     ADD CONSTRAINT `fk_water_quality_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`client_id`) ON DELETE CASCADE,
     ADD CONSTRAINT `fk_water_quality_worker` FOREIGN KEY (`field_worker_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
     ADD CONSTRAINT `fk_water_quality_verifier` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL",
    
    "ALTER TABLE `water_test_results` 
     ADD CONSTRAINT `fk_water_test_worker` FOREIGN KEY (`worker_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
     ADD CONSTRAINT `fk_water_test_location` FOREIGN KEY (`location_id`) REFERENCES `location` (`location_id`) ON DELETE CASCADE",
    
    "ALTER TABLE `water_quality_notifications` 
     ADD CONSTRAINT `fk_wq_notif_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`client_id`) ON DELETE CASCADE,
     ADD CONSTRAINT `fk_wq_notif_quality` FOREIGN KEY (`water_quality_id`) REFERENCES `water_quality` (`id`) ON DELETE CASCADE",
    
    "ALTER TABLE `water_quality_alerts` 
     ADD CONSTRAINT `fk_wq_alert_location` FOREIGN KEY (`location_id`) REFERENCES `location` (`location_id`) ON DELETE SET NULL,
     ADD CONSTRAINT `fk_wq_alert_resolver` FOREIGN KEY (`resolved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL",
    
    "ALTER TABLE `device_status` 
     ADD CONSTRAINT `fk_device_location` FOREIGN KEY (`location_id`) REFERENCES `location` (`location_id`) ON DELETE SET NULL"
];

foreach ($add_foreign_keys as $fk_query) {
    if ($conn->query($fk_query)) {
        echo "✓ Foreign key constraint added\n";
    } else {
        // Ignore errors if foreign keys already exist
        if (strpos($conn->error, 'Duplicate key name') === false && 
            strpos($conn->error, 'already exists') === false) {
            echo "  Note: " . $conn->error . "\n";
        }
    }
}

// 9. Create indexes for better performance
$create_indexes = [
    "CREATE INDEX IF NOT EXISTS idx_wq_status ON water_quality(status, recorded_at)",
    "CREATE INDEX IF NOT EXISTS idx_wtr_quality ON water_test_results(quality_status, test_date)",
    "CREATE INDEX IF NOT EXISTS idx_tds_value ON tds_readings(tds_value, reading_time)",
    "CREATE INDEX IF NOT EXISTS idx_turbidity_value ON turbidity_readings(ntu_value, reading_time)",
    "CREATE INDEX IF NOT EXISTS idx_wq_notif_unread ON water_quality_notifications(is_read, created_at)"
];

foreach ($create_indexes as $index_query) {
    if ($conn->query($index_query)) {
        echo "✓ Index created\n";
    } else {
        // Ignore duplicate index errors
        if (strpos($conn->error, 'Duplicate key name') === false) {
            echo "  Note: " . $conn->error . "\n";
        }
    }
}

echo "\n===========================================\n";
echo "Water Quality Management System Setup Complete!\n";
echo "===========================================\n";
echo "\nTables created:\n";
echo "  1. water_quality\n";
echo "  2. water_test_results\n";
echo "  3. water_quality_notifications\n";
echo "  4. tds_readings\n";
echo "  5. turbidity_readings\n";
echo "  6. device_status\n";
echo "  7. water_quality_alerts\n";
echo "\nYou can now use the integrated water quality management system.\n";

$conn->close();
?>

