<?php
/**
 * BHW User Migration Script
 * Migrates BHW users from the old 'bhw' table to the unified 'users' table
 */

require_once 'db.php';

echo "<h2>BHW User Migration Script</h2>";

try {
    // Check if bhw table exists
    $check_bhw_table = $conn->query("SHOW TABLES LIKE 'bhw'");
    
    if ($check_bhw_table->num_rows === 0) {
        echo "<p style='color: orange;'>⚠️ BHW table does not exist. No migration needed.</p>";
        exit;
    }
    
    // Get all BHW users from the old table
    $bhw_users = $conn->query("SELECT * FROM bhw");
    
    if ($bhw_users->num_rows === 0) {
        echo "<p style='color: orange;'>⚠️ No BHW users found in the old table.</p>";
        exit;
    }
    
    echo "<p>Found " . $bhw_users->num_rows . " BHW users to migrate.</p>";
    
    $migrated_count = 0;
    $skipped_count = 0;
    $error_count = 0;
    
    while ($bhw_user = $bhw_users->fetch_assoc()) {
        $username = $bhw_user['username'];
        $password = $bhw_user['password'];
        $barangay_name = $bhw_user['barangay_name'];
        $purok_name = $bhw_user['purok_name'];
        
        // Check if user already exists in users table
        $check_user = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $check_user->bind_param("ss", $username, $username);
        $check_user->execute();
        $existing_user = $check_user->get_result();
        
        if ($existing_user->num_rows > 0) {
            echo "<p style='color: orange;'>⚠️ User '$username' already exists in users table. Skipping.</p>";
            $skipped_count++;
            continue;
        }
        
        // Create user in users table
        $email = $username . "@bhw.local"; // Generate email if not provided
        $full_name = $barangay_name . " - " . $purok_name . " BHW";
        
        $insert_user = $conn->prepare("
            INSERT INTO users (username, email, password, name, role, is_active, created_at) 
            VALUES (?, ?, ?, ?, 'bhw', 1, NOW())
        ");
        $insert_user->bind_param("ssss", $username, $email, $password, $full_name);
        
        if ($insert_user->execute()) {
            $new_user_id = $conn->insert_id;
            echo "<p style='color: green;'>✅ Migrated BHW user: $username (ID: $new_user_id)</p>";
            $migrated_count++;
        } else {
            echo "<p style='color: red;'>❌ Failed to migrate user: $username - " . $conn->error . "</p>";
            $error_count++;
        }
        
        $insert_user->close();
    }
    
    echo "<hr>";
    echo "<h3>Migration Summary:</h3>";
    echo "<p style='color: green;'>✅ Successfully migrated: $migrated_count users</p>";
    echo "<p style='color: orange;'>⚠️ Skipped (already exist): $skipped_count users</p>";
    echo "<p style='color: red;'>❌ Errors: $error_count users</p>";
    
    if ($migrated_count > 0) {
        echo "<hr>";
        echo "<h3>Next Steps:</h3>";
        echo "<ol>";
        echo "<li>Test BHW login with migrated users</li>";
        echo "<li>Update BHW profiles with correct information</li>";
        echo "<li>Once confirmed working, you can drop the old 'bhw' table</li>";
        echo "</ol>";
        
        echo "<p><strong>To drop the old BHW table (run this after testing):</strong></p>";
        echo "<code>DROP TABLE IF EXISTS bhw;</code>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error during migration: " . $e->getMessage() . "</p>";
}

$conn->close();
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
h2, h3 { color: #333; }
p { margin: 5px 0; }
code { background: #f4f4f4; padding: 2px 5px; border-radius: 3px; }
hr { margin: 20px 0; }
</style>














