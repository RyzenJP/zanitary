<?php
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    die('Access denied. Admin role required.');
}

include 'db.php';

try {
    echo "<h2>Cleaning up problematic details data...</h2>";
    
    // Find markers with problematic details
    $check_query = "SELECT id, address, details FROM markers WHERE details LIKE '%eawdas%' OR details LIKE '%test%' OR details LIKE '%placeholder%'";
    $result = $conn->query($check_query);
    
    if ($result->num_rows > 0) {
        echo "<p>Found " . $result->num_rows . " records with problematic details:</p>";
        echo "<ul>";
        
        while ($row = $result->fetch_assoc()) {
            echo "<li>ID: {$row['id']} - {$row['address']}</li>";
            
            // Clean up the details
            $clean_details = cleanDetails($row['details']);
            
            // Update the record
            $update_query = "UPDATE markers SET details = ? WHERE id = ?";
            $stmt = $conn->prepare($update_query);
            $stmt->bind_param("si", $clean_details, $row['id']);
            
            if ($stmt->execute()) {
                echo " ✅ Updated successfully";
            } else {
                echo " ❌ Failed to update: " . $stmt->error;
            }
            echo "<br>";
            
            $stmt->close();
        }
        echo "</ul>";
    } else {
        echo "<p>No problematic details found.</p>";
    }
    
    echo "<p><strong>Cleanup completed!</strong></p>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}

function cleanDetails($details) {
    if (empty($details)) {
        return 'No previous details available.';
    }
    
    // Remove problematic patterns
    $details = preg_replace('/eawdas[^-\n]*/', '', $details);
    $details = preg_replace('/eawdasqweewqeq[^-\n]*/', '', $details);
    $details = preg_replace('/test[^-\n]*/', '', $details);
    $details = preg_replace('/placeholder[^-\n]*/', '', $details);
    
    // Clean up multiple newlines
    $details = preg_replace('/\n\s*\n\s*\n+/', "\n\n", $details);
    
    // Remove empty update entries
    $details = preg_replace('/--- Update on [^-\n]* by field worker ---\s*\n\s*/', '', $details);
    
    // Trim whitespace
    $details = trim($details);
    
    // If nothing meaningful is left, provide default message
    if (empty($details) || strlen($details) < 10) {
        return 'No previous details available.';
    }
    
    return $details;
}

$conn->close();
?>














