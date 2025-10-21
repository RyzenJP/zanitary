<?php
// Test JSON response with debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Testing JSON response...<br>";

// Test JSON response
header('Content-Type: application/json');

$test_data = [
    'success' => true,
    'message' => 'Test response',
    'timestamp' => date('Y-m-d H:i:s')
];

echo json_encode($test_data);
exit;
?>
