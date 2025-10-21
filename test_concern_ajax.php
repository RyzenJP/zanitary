<?php
// Simple test to verify the AJAX endpoint
echo "<h2>Testing Concern AJAX Endpoint</h2>";

// Simulate a client session
session_start();
$_SESSION['username'] = 'test_client';
$_SESSION['role'] = 'client';
$_SESSION['client_id'] = 1;

// Test the endpoint
$_GET['concern_id'] = 1;

// Capture output
ob_start();
include 'ajax/get_concern_details.php';
$output = ob_get_clean();

echo "<h3>Raw Response:</h3>";
echo "<pre>" . htmlspecialchars($output) . "</pre>";

// Try to decode JSON
$decoded = json_decode($output, true);
if ($decoded) {
    echo "<h3>Decoded Response:</h3>";
    echo "<pre>";
    print_r($decoded);
    echo "</pre>";
    
    if ($decoded['success']) {
        echo "<h3>✅ Success! Concern data retrieved:</h3>";
        $concern = $decoded['concern'];
        echo "<ul>";
        echo "<li><strong>ID:</strong> " . $concern['id'] . "</li>";
        echo "<li><strong>Type:</strong> " . $concern['concern_type'] . "</li>";
        echo "<li><strong>Status:</strong> " . $concern['status'] . "</li>";
        echo "<li><strong>Admin Notes:</strong> " . ($concern['admin_notes'] ?? 'None') . "</li>";
        echo "<li><strong>Resolution Notes:</strong> " . ($concern['resolution_notes'] ?? 'None') . "</li>";
        echo "<li><strong>Photo:</strong> " . ($concern['photo'] ?? 'None') . "</li>";
        echo "<li><strong>Updated At:</strong> " . ($concern['updated_at'] ?? 'None') . "</li>";
        echo "</ul>";
    } else {
        echo "<h3>❌ Error: " . $decoded['message'] . "</h3>";
    }
} else {
    echo "<h3>❌ Failed to decode JSON</h3>";
    echo "JSON Error: " . json_last_error_msg();
}
?>
