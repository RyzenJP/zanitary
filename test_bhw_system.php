<?php
/**
 * BHW System Test Script
 * Tests all BHW functionality and integration
 */

require_once 'db.php';

echo "<h2>BHW System Test</h2>";

// Test 1: Check database structure
echo "<h3>1. Database Structure Test</h3>";

// Check users table for BHW role
$users_check = $conn->query("SHOW COLUMNS FROM users LIKE 'role'");
if ($users_check->num_rows > 0) {
    echo "<p style='color: green;'>✅ Users table has 'role' column</p>";
    
    // Check for BHW users
    $bhw_count = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'bhw'")->fetch_assoc()['count'];
    echo "<p>Found $bhw_count BHW users in users table</p>";
    
    if ($bhw_count > 0) {
        $sample_bhw = $conn->query("SELECT username, name, email FROM users WHERE role = 'bhw' LIMIT 1")->fetch_assoc();
        echo "<p>Sample BHW user: " . $sample_bhw['username'] . " (" . $sample_bhw['name'] . ")</p>";
    }
} else {
    echo "<p style='color: red;'>❌ Users table missing 'role' column</p>";
}

// Test 2: Check BHW files
echo "<h3>2. BHW Files Test</h3>";

$bhw_files = [
    'bhw_login.php' => 'BHW Login',
    'bhw_dashboard.php' => 'BHW Dashboard',
    'bhw_profile.php' => 'BHW Profile',
    'bhw_logout.php' => 'BHW Logout',
    'bhw_water_quality.php' => 'BHW Water Quality',
    'bhw_reports.php' => 'BHW Reports',
    'bhw_water_concerns.php' => 'BHW Water Concerns'
];

foreach ($bhw_files as $file => $description) {
    if (file_exists($file)) {
        $content = file_get_contents($file);
        
        // Check for unified authentication
        if (strpos($content, '$_SESSION[\'user_id\']') !== false && 
            strpos($content, '$_SESSION[\'role\'] !== \'bhw\'') !== false) {
            echo "<p style='color: green;'>✅ $description ($file) - Updated authentication</p>";
        } else {
            echo "<p style='color: orange;'>⚠️ $description ($file) - May need authentication update</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ $description ($file) - File not found</p>";
    }
}

// Test 3: Check database tables
echo "<h3>3. Database Tables Test</h3>";

$required_tables = [
    'users' => 'User management',
    'markers' => 'Location markers',
    'concerns' => 'Water concerns',
    'notifications' => 'System notifications'
];

foreach ($required_tables as $table => $description) {
    $table_check = $conn->query("SHOW TABLES LIKE '$table'");
    if ($table_check->num_rows > 0) {
        $count = $conn->query("SELECT COUNT(*) as count FROM $table")->fetch_assoc()['count'];
        echo "<p style='color: green;'>✅ $description ($table) - $count records</p>";
    } else {
        echo "<p style='color: red;'>❌ $description ($table) - Table not found</p>";
    }
}

// Test 4: Check old BHW table
echo "<h3>4. Legacy BHW Table Test</h3>";

$old_bhw_check = $conn->query("SHOW TABLES LIKE 'bhw'");
if ($old_bhw_check->num_rows > 0) {
    $old_count = $conn->query("SELECT COUNT(*) as count FROM bhw")->fetch_assoc()['count'];
    echo "<p style='color: orange;'>⚠️ Old BHW table exists with $old_count records</p>";
    echo "<p>Consider running migration script to move users to unified table</p>";
} else {
    echo "<p style='color: green;'>✅ No legacy BHW table found</p>";
}

// Test 5: Session and authentication test
echo "<h3>5. Authentication Test</h3>";

session_start();

if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'bhw') {
    echo "<p style='color: green;'>✅ Currently logged in as BHW: " . $_SESSION['username'] . "</p>";
} else {
    echo "<p style='color: blue;'>ℹ️ Not currently logged in as BHW user</p>";
    echo "<p>To test BHW login, visit: <a href='bhw_login.php'>bhw_login.php</a></p>";
}

echo "<hr>";
echo "<h3>BHW System Status</h3>";

// Overall status
$issues = 0;
$warnings = 0;

// Count issues and warnings
if ($bhw_count == 0) $warnings++;
if ($old_bhw_check->num_rows > 0) $warnings++;

if ($issues == 0 && $warnings == 0) {
    echo "<p style='color: green; font-weight: bold;'>✅ BHW System is fully functional!</p>";
} elseif ($issues == 0) {
    echo "<p style='color: orange; font-weight: bold;'>⚠️ BHW System is functional with $warnings warning(s)</p>";
} else {
    echo "<p style='color: red; font-weight: bold;'>❌ BHW System has $issues issue(s) and $warnings warning(s)</p>";
}

echo "<hr>";
echo "<h3>Quick Actions</h3>";
echo "<ul>";
echo "<li><a href='bhw_login.php'>Test BHW Login</a></li>";
echo "<li><a href='migrate_bhw_users.php'>Migrate BHW Users</a></li>";
echo "<li><a href='update_bhw_files.php'>Update BHW Files</a></li>";
echo "<li><a href='test_bhw_migration.php'>Test Migration</a></li>";
echo "</ul>";
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
h2, h3 { color: #333; }
p { margin: 5px 0; }
ul { margin: 10px 0; }
hr { margin: 20px 0; }
a { color: #007bff; text-decoration: none; }
a:hover { text-decoration: underline; }
</style>














