<?php
session_start();

// Include database connection - use absolute path if needed
require_once __DIR__ . 'db.php';

if (!isset($_SESSION['client_id'])) {
    header('Location: login.php');
    exit();
}

// Verify connection exists
if (!isset($conn) || !$conn) {
    $_SESSION['error'] = "Database connection failed. Please try again later.";
    header('Location: client_dashboard_main.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $client_id = $_SESSION['client_id'];
    $test_location_id = $_POST['test_location_id'] ?? '';
    $water_source = $_POST['water_source'] ?? '';
    $testing_reason = $_POST['testing_reason'] ?? '';
    $preferred_date = $_POST['preferred_date'] ?? '';
    $contact_number = $_POST['contact_number'] ?? '';
    
    // Validate required fields
    if (empty($test_location_id) || empty($water_source) || empty($testing_reason) || empty($preferred_date) || empty($contact_number)) {
        $_SESSION['error'] = "All fields are required.";
        header('Location: client_dashboard_main.php');
        exit();
    }
    
    try {
        // Insert water testing request
        $sql = "INSERT INTO water_testing_requests (client_id, location_id, water_source, testing_reason, preferred_date, contact_number, status, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())";
        
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        
        $stmt->bind_param("iissss", $client_id, $test_location_id, $water_source, $testing_reason, $preferred_date, $contact_number);
        
        if ($stmt->execute()) {
            // Create notification
            $notification_sql = "INSERT INTO notifications (client_id, title, message, type, created_at) 
                               VALUES (?, 'Water Testing Request Submitted', 'Your water testing request has been submitted successfully. We will contact you soon.', 'water_testing', NOW())";
            $notif_stmt = $conn->prepare($notification_sql);
            
            if (!$notif_stmt) {
                throw new Exception("Notification prepare failed: " . $conn->error);
            }
            
            $notif_stmt->bind_param("i", $client_id);
            $notif_stmt->execute();
            
            $_SESSION['success'] = "Water testing request submitted successfully! We will contact you soon.";
        } else {
            $_SESSION['error'] = "Failed to submit water testing request: " . $stmt->error;
        }
        
        $stmt->close();
        if (isset($notif_stmt)) {
            $notif_stmt->close();
        }
        
    } catch (Exception $e) {
        $_SESSION['error'] = "An error occurred: " . $e->getMessage();
        error_log("Water Testing Error: " . $e->getMessage());
    }
    
    header('Location: client_dashboard_main.php');
    exit();
} else {
    header('Location: client_dashboard_main.php');
    exit();
}
?>