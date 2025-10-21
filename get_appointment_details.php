<?php
require_once('db.php');

if (!isset($_GET['id'])) {
    exit('<div class="alert alert-danger">No appointment ID.</div>');
}

$id = intval($_GET['id']);
$sql = "SELECT a.*, c.name AS client_name
        FROM appointments a
        JOIN clients c ON a.client_id = c.client_id
        WHERE a.appointment_id=$id LIMIT 1";
$result = $conn->query($sql);

if (!$result || $result->num_rows == 0) {
    exit('<div class="alert alert-warning">Appointment not found.</div>');
}

$appointment = $result->fetch_assoc();
?>

<ul class="list-group">
    <li class="list-group-item"><strong>Client:</strong> <?= htmlspecialchars($appointment['client_name']) ?></li>
    <li class="list-group-item"><strong>Schedule:</strong> <?= $appointment['scheduled_date'].' '.$appointment['scheduled_time'] ?></li>
    <li class="list-group-item"><strong>Status:</strong> <?= ucfirst($appointment['status']) ?></li>
    <li class="list-group-item"><strong>Reason:</strong> <?= htmlspecialchars($appointment['reason']) ?></li>
    <li class="list-group-item"><strong>Created:</strong> <?= date('M d, Y h:i A', strtotime($appointment['created_at'])) ?></li>
</ul>
