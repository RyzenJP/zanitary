<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

require_once 'db.php';

echo "<h2>Forgot Password System Test</h2>";

// Check if Gmail is configured
require_once 'config/gmail_config.php';
echo "<h3>Gmail Configuration Status:</h3>";
echo "<p><strong>Gmail Enabled:</strong> " . (GMAIL_ENABLED ? 'Yes' : 'No') . "</p>";
echo "<p><strong>Gmail Username:</strong> " . GMAIL_USERNAME . "</p>";
echo "<p><strong>App Password:</strong> " . (GMAIL_APP_PASSWORD === 'your-app-password' ? 'Not Set' : 'Configured') . "</p>";

// Check database structure
echo "<h3>Database Structure:</h3>";
$result = mysqli_query($conn, "SHOW COLUMNS FROM clients");
if ($result) {
    echo "<ul>";
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<li>{$row['Field']}: {$row['Type']}</li>";
    }
    echo "</ul>";
}

// Show clients with email addresses
echo "<h3>Clients with Email Addresses:</h3>";
$result = mysqli_query($conn, "SELECT client_id, name, email FROM clients WHERE email IS NOT NULL AND email != '' LIMIT 5");
if ($result && $result->num_rows > 0) {
    echo "<ul>";
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<li>ID {$row['client_id']}: {$row['name']} - {$row['email']}</li>";
    }
    echo "</ul>";
} else {
    echo "<p>No clients with email addresses found.</p>";
}

echo "<h3>Test Links:</h3>";
echo "<p><a href='forgot_password.html' target='_blank'>Test Forgot Password Form</a></p>";
echo "<p><a href='quick_gmail_setup.php'>Setup Gmail Credentials</a></p>";

mysqli_close($conn);
?>
