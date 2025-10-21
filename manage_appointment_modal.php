<?php
session_start();
include 'db.php';

// Restrict to admin only
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    echo "Access denied. Admins only.";
    exit();
}

if (!isset($_GET['id'])) {
    echo "No appointment ID provided";
    exit();
}

$appointment_id = intval($_GET['id']);

// Get appointment details
$stmt = $conn->prepare("SELECT a.*, c.name AS client_name, l.location_name 
                       FROM appointments a
                       JOIN clients c ON a.client_id = c.client_id
                       JOIN location l ON a.location_id = l.location_id
                       WHERE a.appointment_id = ?");
$stmt->bind_param("i", $appointment_id);
$stmt->execute();
$appointment = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$appointment) {
    echo "Appointment not found";
    exit();
}

// Get available workers
$workers = $conn->query("SELECT id, name, role FROM users WHERE role = 'field_worker' ORDER BY name ASC")->fetch_all(MYSQLI_ASSOC);
?>

<div class="modal-header bg-primary text-white">
    <h5 class="modal-title">Manage Appointment</h5>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
    <form id="appointmentForm" action="update_appointment.php" method="POST">
        <input type="hidden" name="appointment_id" value="<?= $appointment_id ?>">
        
        <div class="mb-3">
            <label class="form-label">Client</label>
            <input type="text" class="form-control" value="<?= htmlspecialchars($appointment['client_name']) ?>" readonly>
        </div>
        
        <div class="mb-3">
            <label class="form-label">Location</label>
            <input type="text" class="form-control" value="<?= htmlspecialchars($appointment['location_name']) ?>" readonly>
        </div>
        
        <div class="row mb-3">
            <div class="col-md-6">
                <label class="form-label">Scheduled Date</label>
                <input type="date" name="scheduled_date" class="form-control" value="<?= $appointment['scheduled_date'] ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Scheduled Time</label>
                <input type="time" name="scheduled_time" class="form-control" value="<?= date('H:i', strtotime($appointment['scheduled_time'])) ?>">
            </div>
        </div>
        
        <div class="mb-3">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
                <option value="pending" <?= $appointment['status'] == 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="approved" <?= $appointment['status'] == 'approved' ? 'selected' : '' ?>>Approved</option>
                <option value="completed" <?= $appointment['status'] == 'completed' ? 'selected' : '' ?>>Completed</option>
                <option value="cancelled" <?= $appointment['status'] == 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
            </select>
        </div>
        
        <div class="mb-3">
            <label class="form-label">Assign Field Worker</label>
            <select name="field_worker" class="form-select">
                <option value="">-- Select Worker --</option>
                <?php foreach ($workers as $worker): ?>
                    <option value="<?= $worker['id'] ?>" <?= isset($appointment['field_worker']) && $appointment['field_worker'] == $worker['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($worker['name']) ?> (<?= $worker['role'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="mb-3">
            <label class="form-label">Notes</label>
            <textarea name="notes" class="form-control" rows="3"><?= htmlspecialchars($appointment['notes'] ?? '') ?></textarea>
        </div>
    </form>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
    <button type="submit" form="appointmentForm" class="btn btn-primary">Save Changes</button>
</div>