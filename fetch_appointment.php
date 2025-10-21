<?php
require_once 'db.php';
session_start();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$appointmentId = $_POST['appointment_id'] ?? null;
$clientView = isset($_POST['client_view']);

if (!$appointmentId) {
    echo json_encode(['success' => false, 'message' => 'Appointment ID is required']);
    exit;
}

// Fetch appointment details
$query = "SELECT 
    a.appointment_id, 
    a.scheduled_date, 
    a.scheduled_time, 
    a.status, 
    a.reason,
    a.created_at,
    c.name as client_name,
    c.email as client_email,
    c.phone as client_phone,
    l.location_name,
    l.address as location_address,
    u.name as worker_name,
    u.phone as worker_phone,
    u.email as worker_email
FROM appointments a
JOIN users c ON a.client_id = c.id
LEFT JOIN location l ON a.location_id = l.location_id
LEFT JOIN sanitation_task t ON a.appointment_id = t.appointment_id
LEFT JOIN users u ON t.field_worker = u.id
WHERE a.appointment_id = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $appointmentId);
$stmt->execute();
$result = $stmt->get_result();
$appointment = $result->fetch_assoc();
$stmt->close();

if (!$appointment) {
    echo json_encode(['success' => false, 'message' => 'Appointment not found']);
    exit;
}

if ($clientView) {
    // Return HTML for client view
    ob_start();
    ?>
    <div class="appointment-details">
        <div class="row mb-4">
            <div class="col-md-6">
                <h6 class="text-muted">Appointment ID</h6>
                <p><?= htmlspecialchars($appointment['appointment_id']) ?></p>
            </div>
            <div class="col-md-6">
                <h6 class="text-muted">Status</h6>
                <p>
                    <span class="badge <?= 
                        $appointment['status'] == 'pending' ? 'bg-warning' : 
                        ($appointment['status'] == 'approved' ? 'bg-info' : 
                        ($appointment['status'] == 'completed' ? 'bg-success' : 
                        ($appointment['status'] == 'rejected' ? 'bg-danger' : 'bg-secondary')))
                    ?>">
                        <?= ucfirst($appointment['status']) ?>
                    </span>
                </p>
            </div>
        </div>
        
        <div class="row mb-4">
            <div class="col-md-6">
                <h6 class="text-muted">Date & Time</h6>
                <p>
                    <?= date('F j, Y', strtotime($appointment['scheduled_date'])) ?><br>
                    <?= date('h:i A', strtotime($appointment['scheduled_time'])) ?>
                </p>
            </div>
            <div class="col-md-6">
                <h6 class="text-muted">Location</h6>
                <p>
                    <strong><?= htmlspecialchars($appointment['location_name']) ?></strong><br>
                    <?= htmlspecialchars($appointment['location_address']) ?>
                </p>
            </div>
        </div>
        
        <div class="mb-4">
            <h6 class="text-muted">Service Details</h6>
            <p><?= htmlspecialchars($appointment['reason']) ?></p>
        </div>
        
        <?php if (!empty($appointment['worker_name'])): ?>
        <div class="mb-4">
            <h6 class="text-muted">Assigned Worker</h6>
            <div class="d-flex align-items-center">
                <div class="flex-grow-1">
                    <p class="mb-1"><strong><?= htmlspecialchars($appointment['worker_name']) ?></strong></p>
                    <p class="mb-1 text-muted">
                        <i class="bi bi-telephone"></i> <?= htmlspecialchars($appointment['worker_phone']) ?>
                    </p>
                    <p class="mb-0 text-muted">
                        <i class="bi bi-envelope"></i> <?= htmlspecialchars($appointment['worker_email']) ?>
                    </p>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <div class="text-muted small mt-4">
            <p>Requested on <?= date('F j, Y \a\t h:i A', strtotime($appointment['created_at'])) ?></p>
        </div>
    </div>
    <?php
    $html = ob_get_clean();
    echo $html;
} else {
    // Return JSON for admin view
    echo json_encode([
        'success' => true,
        'data' => $appointment
    ]);
}
?>