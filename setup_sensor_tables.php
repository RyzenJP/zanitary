<?php
// Setup sensor database tables for integration with sanitary system
include 'db.php';

echo "<h2>Setting up Sensor Database Tables</h2>";

// Create TDS readings table
$tds_table_sql = "
CREATE TABLE IF NOT EXISTS tds_readings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tds_value DECIMAL(10,2) NOT NULL,
    analog_value INT NOT NULL,
    voltage DECIMAL(8,4) NOT NULL,
    reading_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    device_id VARCHAR(50) DEFAULT NULL,
    location_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_reading_time (reading_time),
    INDEX idx_device_id (device_id),
    INDEX idx_location_id (location_id),
    FOREIGN KEY (location_id) REFERENCES markers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";

// Create turbidity readings table
$turbidity_table_sql = "
CREATE TABLE IF NOT EXISTS turbidity_readings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ntu_value DECIMAL(10,2) NOT NULL,
    analog_value INT NOT NULL,
    voltage DECIMAL(8,4) NOT NULL,
    raw_adc INT DEFAULT NULL,
    vout_esp32 DECIMAL(8,4) DEFAULT NULL,
    sensor_voltage DECIMAL(8,4) DEFAULT NULL,
    water_quality ENUM('good', 'warning', 'bad') DEFAULT 'bad',
    reading_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    device_id VARCHAR(50) DEFAULT NULL,
    location_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_reading_time (reading_time),
    INDEX idx_device_id (device_id),
    INDEX idx_location_id (location_id),
    INDEX idx_water_quality (water_quality),
    FOREIGN KEY (location_id) REFERENCES markers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";

// Create sensor devices table
$devices_table_sql = "
CREATE TABLE IF NOT EXISTS sensor_devices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    device_id VARCHAR(50) UNIQUE NOT NULL,
    device_name VARCHAR(100) NOT NULL,
    device_type ENUM('tds', 'turbidity', 'combined') DEFAULT 'combined',
    location_id INT DEFAULT NULL,
    status ENUM('active', 'inactive', 'maintenance') DEFAULT 'active',
    last_seen TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_device_id (device_id),
    INDEX idx_location_id (location_id),
    INDEX idx_status (status),
    FOREIGN KEY (location_id) REFERENCES markers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";

// Create sensor alerts table
$alerts_table_sql = "
CREATE TABLE IF NOT EXISTS sensor_alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    device_id VARCHAR(50) NOT NULL,
    location_id INT DEFAULT NULL,
    alert_type ENUM('tds_high', 'tds_low', 'turbidity_high', 'turbidity_low', 'device_offline', 'water_quality_poor') NOT NULL,
    alert_level ENUM('info', 'warning', 'critical') DEFAULT 'warning',
    message TEXT NOT NULL,
    sensor_value DECIMAL(10,2) DEFAULT NULL,
    threshold_value DECIMAL(10,2) DEFAULT NULL,
    is_resolved BOOLEAN DEFAULT FALSE,
    resolved_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_device_id (device_id),
    INDEX idx_location_id (location_id),
    INDEX idx_alert_type (alert_type),
    INDEX idx_alert_level (alert_level),
    INDEX idx_is_resolved (is_resolved),
    INDEX idx_created_at (created_at),
    FOREIGN KEY (location_id) REFERENCES markers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";

// Execute table creation
$tables = [
    'TDS Readings' => $tds_table_sql,
    'Turbidity Readings' => $turbidity_table_sql,
    'Sensor Devices' => $devices_table_sql,
    'Sensor Alerts' => $alerts_table_sql
];

foreach ($tables as $table_name => $sql) {
    if ($conn->query($sql) === TRUE) {
        echo "<p style='color: green;'>✅ Table '$table_name' created successfully or already exists.</p>";
    } else {
        echo "<p style='color: red;'>❌ Error creating table '$table_name': " . $conn->error . "</p>";
    }
}

// Insert sample sensor device
$sample_device_sql = "
INSERT IGNORE INTO sensor_devices (device_id, device_name, device_type, status) 
VALUES ('NICOLE_001', 'Nicole Water Quality Sensor', 'combined', 'active')
";

if ($conn->query($sample_device_sql) === TRUE) {
    echo "<p style='color: green;'>✅ Sample sensor device created successfully.</p>";
} else {
    echo "<p style='color: orange;'>⚠️ Sample sensor device already exists or error: " . $conn->error . "</p>";
}

// Create indexes for better performance
$indexes = [
    "CREATE INDEX IF NOT EXISTS idx_tds_location_time ON tds_readings(location_id, reading_time)",
    "CREATE INDEX IF NOT EXISTS idx_turbidity_location_time ON turbidity_readings(location_id, reading_time)",
    "CREATE INDEX IF NOT EXISTS idx_alerts_unresolved ON sensor_alerts(is_resolved, created_at)"
];

foreach ($indexes as $index_sql) {
    if ($conn->query($index_sql) === TRUE) {
        echo "<p style='color: blue;'>📊 Index created successfully.</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ Index creation warning: " . $conn->error . "</p>";
    }
}

echo "<h3>Sensor Integration Setup Complete!</h3>";
echo "<p>Database tables have been created for sensor data integration.</p>";
echo "<p><strong>Next steps:</strong></p>";
echo "<ul>";
echo "<li>Update sensor receiver to use main database</li>";
echo "<li>Integrate sensor dashboard with main system</li>";
echo "<li>Add sensor data visualization to map</li>";
echo "<li>Create sensor management interface</li>";
echo "</ul>";

$conn->close();
?>

