<?php
session_start();
include 'db.php';

// Restrict to admin only
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Access denied. Admins only.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$appointment_id = intval($_POST['appointment_id']);
$scheduled_date = $_POST['scheduled_date'];
$scheduled_time = $_POST['scheduled_time'];
$status = $_POST['status'];
$field_worker = !empty($_POST['field_worker']) ? intval($_POST['field_worker']) : null;
$notes = $_POST['notes'] ?? '';

// Validate inputs
if (empty($appointment_id) || empty($scheduled_date) || empty($scheduled_time) || empty($status)) {
    echo json_encode(['success' => false, 'message' => 'All required fields must be filled']);
    exit();
}

// Update appointment
$stmt = $conn->prepare("UPDATE appointments 
                       SET scheduled_date = ?, scheduled_time = ?, status = ?, notes = ?
                       WHERE appointment_id = ?");
$stmt->bind_param("ssssi", $scheduled_date, $scheduled_time, $status, $notes, $appointment_id);

if ($stmt->execute()) {
    // Update or create sanitation task if worker is assigned
    if ($field_worker) {
        $check_task = $conn->prepare("SELECT * FROM sanitation_task WHERE appointment_id = ?");
        $check_task->bind_param("i", $appointment_id);
        $check_task->execute();
        $task_exists = $check_task->get_result()->num_rows > 0;
        $check_task->close();
        
        if ($task_exists) {
            $update_task = $conn->prepare("UPDATE sanitation_task SET field_worker = ? WHERE appointment_id = ?");
            $update_task->bind_param("ii", $field_worker, $appointment_id);
            $update_task->execute();
            $update_task->close();
        } else {
            $insert_task = $conn->prepare("INSERT INTO sanitation_task (appointment_id, field_worker, status, created_at) 
                                          VALUES (?, ?, 'pending', NOW())");
            $insert_task->bind_param("is", $appointment_id, $field_worker);
            $insert_task->execute();
            $insert_task->close();
        }
    }
    
    echo json_encode(['success' => true, 'message' => 'Appointment updated successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update appointment: ' . $conn->error]);
}

$stmt->close();
$conn->close();
?>