<?php
// Enhanced debugging version
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Starting database check...\n";
echo "=========================\n";

// Check if db.php exists and can be included
if (!file_exists('db.php')) {
    die("❌ db.php file not found in current directory!");
}

echo "✅ db.php file found\n";

require_once 'db.php';

echo "✅ db.php included successfully\n";

// Check if $conn variable is set
if (!isset($conn)) {
    die("❌ \$conn variable not found in db.php");
}

echo "✅ \$conn variable found\n";

// Check connection object type and status
if (!is_object($conn)) {
    die("❌ \$conn is not an object. Type: " . gettype($conn));
}

echo "✅ \$conn is an object\n";

// Check if it's a mysqli object
if (!($conn instanceof mysqli)) {
    die("❌ \$conn is not a mysqli object. Type: " . get_class($conn));
}

echo "✅ \$conn is a mysqli object\n";

// Check connection status
if ($conn->connect_error) {
    die("❌ Database connection failed: " . $conn->connect_error);
}

echo "✅ Database connection successful\n";
echo "✅ Database: " . $conn->host_info . "\n\n";

// Now check for appointments table
echo "Appointments Table Check\n";
echo "=======================\n";

$tableCheck = $conn->query("SHOW TABLES LIKE 'appointments'");
if (!$tableCheck) {
    die("❌ Error checking tables: " . $conn->error);
}

if ($tableCheck->num_rows > 0) {
    echo "✅ Appointments table exists!\n\n";
    
    // Show table structure
    echo "Appointments Table Structure:\n";
    echo "=============================\n";
    
    $result = $conn->query("DESCRIBE appointments");
    if (!$result) {
        echo "❌ Error describing table: " . $conn->error . "\n";
    } else {
        echo "+----------------------+------------------+------+-----+---------+----------------+\n";
        echo "| Field                | Type             | Null | Key | Default | Extra          |\n";
        echo "+----------------------+------------------+------+-----+---------+----------------+\n";
        
        while ($row = $result->fetch_assoc()) {
            printf("| %-20s | %-16s | %-4s | %-3s | %-7s | %-14s |\n", 
                   $row['Field'], 
                   $row['Type'], 
                   $row['Null'], 
                   $row['Key'], 
                   $row['Default'] ?? 'NULL', 
                   $row['Extra']);
        }
        echo "+----------------------+------------------+------+-----+---------+----------------+\n";
    }
    
    // Show sample data
    echo "\nSample appointments (latest 5):\n";
    echo "===============================\n";
    
    $sampleData = $conn->query("SELECT * FROM appointments ORDER BY id DESC LIMIT 5");
    if (!$sampleData) {
        echo "❌ Error fetching appointments: " . $conn->error . "\n";
    } else if ($sampleData->num_rows > 0) {
        // Get column names first
        $columns = [];
        $fields = $sampleData->fetch_fields();
        foreach ($fields as $field) {
            $columns[] = $field->name;
        }
        
        // Reset pointer
        $sampleData->data_seek(0);
        
        echo "Columns found: " . implode(', ', $columns) . "\n\n";
        
        while ($row = $sampleData->fetch_assoc()) {
            echo "Appointment Details:\n";
            foreach ($row as $key => $value) {
                echo "  {$key}: " . ($value ?? 'NULL') . "\n";
            }
            echo "---\n";
        }
    } else {
        echo "No appointments found in table.\n";
    }
    
} else {
    echo "❌ Appointments table does not exist!\n\n";
    
    // Show available tables
    echo "Available tables in database:\n";
    echo "=============================\n";
    
    $tables = $conn->query("SHOW TABLES");
    if ($tables && $tables->num_rows > 0) {
        while ($table = $tables->fetch_array()) {
            echo "- {$table[0]}\n";
        }
    } else {
        echo "No tables found in database.\n";
    }
}

$conn->close();
echo "\n✅ Script execution completed successfully.\n";
?>