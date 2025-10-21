<?php
require_once 'db.php';

echo "<h2>BHW Migration Test</h2>";

// Check if bhw table exists
$check_bhw_table = $conn->query("SHOW TABLES LIKE 'bhw'");
if ($check_bhw_table->num_rows > 0) {
    echo "<p>✅ BHW table exists</p>";
    
    // Count BHW users
    $bhw_count = $conn->query("SELECT COUNT(*) as count FROM bhw")->fetch_assoc()['count'];
    echo "<p>Found $bhw_count BHW users in old table</p>";
    
    // Show sample BHW users
    $sample_users = $conn->query("SELECT * FROM bhw LIMIT 3");
    echo "<h3>Sample BHW Users:</h3>";
    echo "<ul>";
    while ($user = $sample_users->fetch_assoc()) {
        echo "<li>Username: " . $user['username'] . " | Barangay: " . $user['barangay_name'] . "</li>";
    }
    echo "</ul>";
} else {
    echo "<p>❌ BHW table does not exist</p>";
}

// Check users table for BHW role
$bhw_users_count = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'bhw'")->fetch_assoc()['count'];
echo "<p>Found $bhw_users_count BHW users in users table</p>";

// Show sample BHW users from users table
$sample_bhw_users = $conn->query("SELECT username, name, email FROM users WHERE role = 'bhw' LIMIT 3");
echo "<h3>Sample BHW Users in Users Table:</h3>";
echo "<ul>";
while ($user = $sample_bhw_users->fetch_assoc()) {
    echo "<li>Username: " . $user['username'] . " | Name: " . $user['name'] . " | Email: " . $user['email'] . "</li>";
}
echo "</ul>";

echo "<p><a href='migrate_bhw_users.php'>Run Migration Script</a></p>";
?>














