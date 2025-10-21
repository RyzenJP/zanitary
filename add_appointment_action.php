<?php
session_start();
require_once('db.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $client_id = intval($_POST['client_id']);
    $schedule = $_POST['schedule'];
    $reason = $_POST['reason'];

    $scheduled_date = date('Y-m-d', strtotime($schedule));
    $scheduled_time = date('H:i:s', strtotime($schedule));

    $stmt = $conn->prepare("
        INSERT INTO appointments (client_id, appointment_date, appointment_time, status, reason)
        VALUES (?, ?, ?, 'pending', ?)
    ");
    $stmt->bind_param('isss', $client_id, $scheduled_date, $scheduled_time, $reason);

    if ($stmt->execute()) {
        $_SESSION['success'] = "New appointment added successfully.";
    } else {
        $_SESSION['error'] = "Error adding appointment: ".$stmt->error;
    }

    header("Location: appointments.php");
    exit;
}
