<?php
/**
 * Debug Session
 * This script helps debug session-related issues
 */

session_start();

echo "<h2>Session Debug Information</h2>";

// Check if session is started
if (session_status() === PHP_SESSION_ACTIVE) {
    echo "<p style='color: green;'>✅ Session is active</p>";
} else {
    echo "<p style='color: red;'>❌ Session is not active</p>";
}

// Display session ID
echo "<p><strong>Session ID:</strong> " . session_id() . "</p>";

// Display session name
echo "<p><strong>Session Name:</strong> " . session_name() . "</p>";

// Display session data
echo "<p><strong>Session Data:</strong></p>";
if (!empty($_SESSION)) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Key</th><th>Value</th></tr>";
    foreach ($_SESSION as $key => $value) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($key) . "</td>";
        echo "<td>" . htmlspecialchars(print_r($value, true)) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>No session data found.</p>";
}

// Display session configuration
echo "<p><strong>Session Configuration:</strong></p>";
echo "<ul>";
echo "<li><strong>session.cookie_lifetime:</strong> " . ini_get('session.cookie_lifetime') . "</li>";
echo "<li><strong>session.cookie_path:</strong> " . ini_get('session.cookie_path') . "</li>";
echo "<li><strong>session.cookie_domain:</strong> " . ini_get('session.cookie_domain') . "</li>";
echo "<li><strong>session.cookie_secure:</strong> " . (ini_get('session.cookie_secure') ? 'Yes' : 'No') . "</li>";
echo "<li><strong>session.cookie_httponly:</strong> " . (ini_get('session.cookie_httponly') ? 'Yes' : 'No') . "</li>";
echo "<li><strong>session.gc_maxlifetime:</strong> " . ini_get('session.gc_maxlifetime') . "</li>";
echo "<li><strong>session.save_path:</strong> " . ini_get('session.save_path') . "</li>";
echo "</ul>";

// Display cookies
echo "<p><strong>Cookies:</strong></p>";
if (!empty($_COOKIE)) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Name</th><th>Value</th></tr>";
    foreach ($_COOKIE as $name => $value) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($name) . "</td>";
        echo "<td>" . htmlspecialchars($value) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>No cookies found.</p>";
}

// Test session functionality
echo "<p><strong>Session Test:</strong></p>";
if (!isset($_SESSION['test_counter'])) {
    $_SESSION['test_counter'] = 1;
} else {
    $_SESSION['test_counter']++;
}
echo "<p>Test counter: " . $_SESSION['test_counter'] . "</p>";

// Clear session button
echo "<p><a href='?clear_session=1' style='background: #dc3545; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Clear Session</a></p>";

// Handle clear session
if (isset($_GET['clear_session'])) {
    session_unset();
    session_destroy();
    echo "<p style='color: green;'>✅ Session cleared. <a href='debug_session.php'>Refresh</a> to see changes.</p>";
}
?>

<style>
body {
    font-family: Arial, sans-serif;
    margin: 20px;
    background-color: #f5f5f5;
}
h2 {
    color: #333;
    border-bottom: 2px solid #007bff;
    padding-bottom: 10px;
}
p {
    margin: 10px 0;
    line-height: 1.5;
}
table {
    margin: 10px 0;
}
th, td {
    padding: 8px;
    text-align: left;
}
th {
    background-color: #f2f2f2;
}
ul {
    margin: 10px 0;
    padding-left: 20px;
}
li {
    margin: 5px 0;
}
</style>