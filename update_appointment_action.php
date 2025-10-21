<?php
session_start();
require_once('db.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['appointment_id']);
    $client_id = intval($_POST['client_id']);
    $schedule = $_POST['schedule'];
    $status = $_POST['status'];
    $reason = $_POST['reason'];

    $scheduled_date = date('Y-m-d', strtotime($schedule));
    $scheduled_time = date('H:i:s', strtotime($schedule));

    $stmt = $conn->prepare("
        UPDATE appointments 
        SET client_id=?, scheduled_date=?, scheduled_time=?, status=?, reason=? 
        WHERE appointment_id=?
    ");
    $stmt->bind_param('issssi', $client_id, $scheduled_date, $scheduled_time, $status, $reason, $id);

    if ($stmt->execute()) {
        $_SESSION['success'] = "Appointment updated successfully.";
    } else {
        $_SESSION['error'] = "Failed to update: ".$stmt->error;
    }

    header("Location: appointments.php");
    exit;
}
