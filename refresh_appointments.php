<?php
require_once 'db.php';
session_start();

if (!isset($_SESSION['client_id'])) {
    die('Unauthorized');
}

$client_id = $_SESSION['client_id'];

// Fetch updated appointments
$upcomingSql = "SELECT 
    a.appointment_id, 
    a.scheduled_date, 
    a.scheduled_time, 
    a.status,
    a.reason,
    l.location_name,
    u.name AS worker_name,
    u.phone AS worker_phone
FROM appointments a
LEFT JOIN location l ON a.location_id = l.location_id
LEFT JOIN sanitation_task t ON a.appointment_id = t.appointment_id
LEFT JOIN users u ON t.field_worker = u.id
WHERE a.client_id = ? 
AND (a.scheduled_date >= CURDATE() OR a.status IN ('pending', 'approved'))
ORDER BY 
    CASE 
        WHEN a.status = 'pending' THEN 1
        WHEN a.status = 'approved' THEN 2
        ELSE 3
    END,
    a.scheduled_date ASC, 
    a.scheduled_time ASC
LIMIT 10";

$stmt = $conn->prepare($upcomingSql);
$stmt->bind_param("i", $client_id);
$stmt->execute();
$upcomingResult = $stmt->get_result();
$upcomingAppointments = $upcomingResult->fetch_all(MYSQLI_ASSOC);
$stmt->close();

if (count($upcomingAppointments) > 0) {
    foreach ($upcomingAppointments as $appt) {
        echo '<tr data-status="' . $appt['status'] . '">';
        echo '<td data-label="Date">' . date('M d, Y', strtotime($appt['scheduled_date'])) . '</td>';
        echo '<td data-label="Time">' . date('h:i A', strtotime($appt['scheduled_time'])) . '</td>';
        echo '<td data-label="Location">' . htmlspecialchars($appt['location_name']) . '</td>';
        echo '<td data-label="Status">';
        echo '<span class="badge ';
        if ($appt['status'] == 'pending') echo 'bg-warning';
        elseif ($appt['status'] == 'approved') echo 'bg-info';
        elseif ($appt['status'] == 'completed') echo 'bg-success';
        elseif ($appt['status'] == 'rejected') echo 'bg-danger';
        else echo 'bg-secondary';
        echo '">' . ucfirst($appt['status']) . '</span>';
        echo '</td>';
        echo '<td data-label="Worker">';
        if (!empty($appt['worker_name'])) {
            echo '<span class="d-block">' . htmlspecialchars($appt['worker_name']) . '</span>';
            echo '<small class="text-muted">' . htmlspecialchars($appt['worker_phone'] ?? '') . '</small>';
        } else {
            echo 'Not assigned';
        }
        echo '</td>';
        echo '<td data-label="Action">';
        echo '<button class="btn btn-sm btn-outline-primary view-appointment-btn" data-id="' . $appt['appointment_id'] . '" data-bs-toggle="modal" data-bs-target="#appointmentDetailsModal">';
        echo '<i class="bi bi-eye"></i> View';
        echo '</button>';
        if ($appt['status'] == 'pending') {
            echo '<button class="btn btn-sm btn-outline-danger ms-1 cancel-appointment-btn" data-id="' . $appt['appointment_id'] . '">';
            echo '<i class="bi bi-x-circle"></i> Cancel';
            echo '</button>';
        }
        echo '</td>';
        echo '</tr>';
    }
} else {
    echo '<tr>';
    echo '<td colspan="6" class="text-center py-4">';
    echo '<div class="empty-state">';
    echo '<i class="bi bi-calendar-x" style="font-size: 2.5rem;"></i>';
    echo '<h5 class="mt-3">No Appointments Found</h5>';
    echo '<p class="text-muted">You don\'t have any scheduled appointments yet.</p>';
    echo '<button class="btn btn-primary mt-2" data-bs-toggle="modal" data-bs-target="#requestModal">';
    echo '<i class="bi bi-plus-circle"></i> Request Service';
    echo '</button>';
    echo '</div>';
    echo '</td>';
    echo '</tr>';
}
?>