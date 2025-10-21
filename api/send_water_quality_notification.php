<?php
/**
 * Send Water Quality Notification to Client
 * Called when admin verifies water quality data
 */

session_start();
header('Content-Type: application/json');

include '../db.php';

// Check if admin is making the request
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit();
}

$water_quality_id = $_POST['water_quality_id'] ?? null;

if (!$water_quality_id) {
    echo json_encode(['success' => false, 'error' => 'Water quality ID required']);
    exit();
}

// Get water quality data and client info
$query = "
    SELECT wq.*, c.name as client_name, c.email, c.contact_number
    FROM water_quality wq
    JOIN clients c ON wq.client_id = c.client_id
    WHERE wq.id = ?
";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $water_quality_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'error' => 'Water quality record not found']);
    exit();
}

$wq_data = $result->fetch_assoc();
$stmt->close();

// Create notification message
$status_icon = $wq_data['status'] === 'Safe' ? '✅' : '⚠️';
$message = "{$status_icon} Your water quality test results are now available!\n\n";
$message .= "TDS: " . number_format($wq_data['tds_value'], 2) . " ppm\n";
$message .= "Turbidity: " . number_format($wq_data['turbidity_value'], 2) . " NTU\n";
$message .= "Status: " . $wq_data['status'] . "\n\n";
$message .= "View details on your dashboard: http://localhost/sanitary/client_dashboard_main.php";

// Insert into water_quality_notifications if table exists
$table_exists = $conn->query("SHOW TABLES LIKE 'water_quality_notifications'")->num_rows > 0;

if ($table_exists) {
    $notif_query = "
        INSERT INTO water_quality_notifications 
        (client_id, water_quality_id, notification_type, message, sent_via, is_read)
        VALUES (?, ?, 'verified', ?, 'in_app', 0)
    ";
    
    $stmt = $conn->prepare($notif_query);
    $stmt->bind_param("iis", $wq_data['client_id'], $water_quality_id, $message);
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Notification sent successfully',
            'client_name' => $wq_data['client_name'],
            'notification_id' => $stmt->insert_id
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'error' => 'Failed to create notification: ' . $stmt->error
        ]);
    }
    
    $stmt->close();
} else {
    // Fallback: Store in general notifications table
    $notif_query = "
        INSERT INTO notifications (user_id, client_id, message, is_read)
        VALUES (0, ?, ?, 0)
    ";
    
    $stmt = $conn->prepare($notif_query);
    $stmt->bind_param("is", $wq_data['client_id'], $message);
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Notification sent successfully (general notifications)',
            'client_name' => $wq_data['client_name']
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'error' => 'Failed to create notification: ' . $stmt->error
        ]);
    }
    
    $stmt->close();
}

$conn->close();
?>








