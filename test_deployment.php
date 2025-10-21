<?php
/**
 * Deployment Test File
 * Use this to test if your system is working correctly online
 */

echo "<h1>Sanitary System - Deployment Test</h1>";

// Test 1: PHP Version
echo "<h2>1. PHP Version Test</h2>";
echo "PHP Version: " . phpversion() . "<br>";
echo "Status: " . (version_compare(PHP_VERSION, '7.4.0') >= 0 ? "✅ PASS" : "❌ FAIL - Need PHP 7.4+") . "<br><br>";

// Test 2: Database Connection
echo "<h2>2. Database Connection Test</h2>";
try {
    require_once 'config/database.php';
    echo "Database connection: ✅ PASS<br>";
    echo "Database name: " . $dbname . "<br>";
} catch (Exception $e) {
    echo "Database connection: ❌ FAIL<br>";
    echo "Error: " . $e->getMessage() . "<br>";
}
echo "<br>";

// Test 3: Required Extensions
echo "<h2>3. Required Extensions Test</h2>";
$required_extensions = ['mysqli', 'json', 'session', 'curl'];
foreach ($required_extensions as $ext) {
    $status = extension_loaded($ext) ? "✅ PASS" : "❌ FAIL";
    echo "$ext: $status<br>";
}
echo "<br>";

// Test 4: File Permissions
echo "<h2>4. File Permissions Test</h2>";
$test_files = ['config/database.php', 'db.php', 'client.php'];
foreach ($test_files as $file) {
    if (file_exists($file)) {
        $readable = is_readable($file) ? "✅ PASS" : "❌ FAIL";
        echo "$file: $readable<br>";
    } else {
        echo "$file: ❌ NOT FOUND<br>";
    }
}
echo "<br>";

// Test 5: Session Test
echo "<h2>5. Session Test</h2>";
session_start();
if (session_status() === PHP_SESSION_ACTIVE) {
    echo "Session: ✅ PASS<br>";
} else {
    echo "Session: ❌ FAIL<br>";
}
echo "<br>";

// Test 6: Directory Structure
echo "<h2>6. Directory Structure Test</h2>";
$required_dirs = ['config', 'includes', 'assets', 'js', 'uploads'];
foreach ($required_dirs as $dir) {
    if (is_dir($dir)) {
        $writable = is_writable($dir) ? "✅ PASS" : "⚠️ READ-ONLY";
        echo "$dir/: $writable<br>";
    } else {
        echo "$dir/: ❌ NOT FOUND<br>";
    }
}
echo "<br>";

// Test 7: Database Tables
echo "<h2>7. Database Tables Test</h2>";
if (isset($conn)) {
    try {
        $tables = ['users', 'clients', 'appointments', 'service_requests', 'concerns', 'markers'];
        foreach ($tables as $table) {
            $result = $conn->query("SHOW TABLES LIKE '$table'");
            $status = $result->num_rows > 0 ? "✅ PASS" : "❌ NOT FOUND";
            echo "$table: $status<br>";
        }
    } catch (Exception $e) {
        echo "Error checking tables: " . $e->getMessage() . "<br>";
    }
}
echo "<br>";

// Test 8: Email Configuration
echo "<h2>8. Email Configuration Test</h2>";
if (function_exists('mail')) {
    echo "mail() function: ✅ AVAILABLE<br>";
} else {
    echo "mail() function: ❌ NOT AVAILABLE<br>";
}

if (file_exists('includes/RealEmailService.php')) {
    echo "RealEmailService: ✅ FOUND<br>";
} else {
    echo "RealEmailService: ❌ NOT FOUND<br>";
}
echo "<br>";

echo "<h2>Deployment Status</h2>";
echo "<p>If all tests show ✅ PASS, your system should work online.</p>";
echo "<p>If any tests show ❌ FAIL, please fix those issues before using the system.</p>";
echo "<p><strong>Remember to delete this test file after testing for security!</strong></p>";
?>


