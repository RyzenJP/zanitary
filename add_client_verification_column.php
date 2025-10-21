<?php
/**
 * Add 'verified' column to clients table
 * This allows admin to verify clients before they can access water quality data
 */

require_once 'db.php';

try {
    // Check if the column already exists
    $checkColumn = $conn->query("SHOW COLUMNS FROM clients LIKE 'verified'");
    
    if ($checkColumn->num_rows > 0) {
        echo "✓ Column 'verified' already exists in clients table.<br>";
    } else {
        // Add the verified column
        $sql = "ALTER TABLE clients ADD COLUMN verified TINYINT(1) DEFAULT 0 AFTER status";
        
        if ($conn->query($sql)) {
            echo "✓ Successfully added 'verified' column to clients table.<br>";
            echo "  - Default value: 0 (unverified)<br>";
            echo "  - Admins can now verify clients to grant access to water quality data.<br>";
        } else {
            throw new Exception("Error adding column: " . $conn->error);
        }
    }
    
    // Add comment to the column for documentation
    $commentSql = "ALTER TABLE clients MODIFY COLUMN verified TINYINT(1) DEFAULT 0 COMMENT 'Client verification status by admin (0=unverified, 1=verified)'";
    
    if ($conn->query($commentSql)) {
        echo "✓ Column comment added successfully.<br>";
    }
    
    // Show the updated table structure
    echo "<br><strong>Updated clients table structure:</strong><br>";
    $result = $conn->query("DESCRIBE clients");
    echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Default</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Default'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "<br>";
    exit(1);
}

$conn->close();
?>











