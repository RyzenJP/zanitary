<?php
session_start();
include('db.php');

// Check if user is logged in and is a client
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'client') {
    echo json_encode([]);
    exit();
}

$user_id = $_SESSION['user_id'] ?? $_SESSION['id'] ?? null;

if (!$user_id) {
    echo json_encode([]);
    exit();
}

// Check if tables exist
$check_table = $conn->query("SHOW TABLES LIKE 'appointments'");
if ($check_table->num_rows == 0) {
    echo json_encode([]);
    exit();
}

$type = $_GET['type'] ?? '';

switch ($type) {
    case 'appointments':
        getAppointments($conn, $user_id);
        break;
    case 'service_requests':
        getServiceRequests($conn, $user_id);
        break;
    case 'concerns':
        getConcerns($conn, $user_id);
        break;
    case 'notifications':
        getNotifications($conn, $user_id);
        break;
    default:
        echo json_encode([]);
}

function getAppointments($conn, $user_id) {
    $stmt = $conn->prepare("SELECT * FROM appointments WHERE client_id = ? ORDER BY appointment_date DESC, appointment_time DESC");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $appointments = [];
    while ($row = $result->fetch_assoc()) {
        $appointments[] = $row;
    }
    
    echo json_encode($appointments);
    $stmt->close();
}

function getServiceRequests($conn, $user_id) {
    $stmt = $conn->prepare("SELECT * FROM service_requests WHERE client_id = ? ORDER BY created_at DESC");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $requests = [];
    while ($row = $result->fetch_assoc()) {
        $requests[] = $row;
    }
    
    echo json_encode($requests);
    $stmt->close();
}

function getConcerns($conn, $user_id) {
    $stmt = $conn->prepare("SELECT * FROM concerns WHERE client_id = ? ORDER BY created_at DESC");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $concerns = [];
    while ($row = $result->fetch_assoc()) {
        $concerns[] = $row;
    }
    
    echo json_encode($concerns);
    $stmt->close();
}

function getNotifications($conn, $user_id) {
    $stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $notifications = [];
    while ($row = $result->fetch_assoc()) {
        $notifications[] = $row;
    }
    
    echo json_encode($notifications);
    $stmt->close();
}

$conn->close();
?>
