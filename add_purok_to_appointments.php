<?php
require_once 'db.php';

try {
    // Check if purok column already exists
    $check_column = $conn->query("SHOW COLUMNS FROM appointments LIKE 'purok'");
    
    if ($check_column->num_rows == 0) {
        // Add purok column to appointments table
        $alter_sql = "ALTER TABLE appointments ADD COLUMN purok VARCHAR(100) DEFAULT NULL AFTER reason";
        
        if ($conn->query($alter_sql)) {
            echo "✅ Successfully added 'purok' column to appointments table.\n";
        } else {
            echo "❌ Error adding purok column: " . $conn->error . "\n";
        }
    } else {
        echo "ℹ️ 'purok' column already exists in appointments table.\n";
    }
    
    // Verify the column was added
    $verify_sql = "DESCRIBE appointments";
    $result = $conn->query($verify_sql);
    
    echo "\n📋 Current appointments table structure:\n";
    echo "----------------------------------------\n";
    while ($row = $result->fetch_assoc()) {
        echo $row['Field'] . " - " . $row['Type'] . " - " . $row['Null'] . " - " . $row['Default'] . "\n";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}

$conn->close();
?>

