<?php
session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Strict'
]);

// Security headers
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: strict-origin-when-cross-origin");

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Only admins can access
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        header('Content-Type: application/json');
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Access denied']);
        exit;
    } else {
        die('Access denied');
    }
}

include 'db.php';
if (!$conn || $conn->connect_error) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        header('Content-Type: application/json');
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database connection failed']);
        exit;
    } else {
        die('Database connection failed');
    }
}

/* ===== AJAX SAVE ===== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $data = json_decode(file_get_contents('php://input'), true);

    try {
        // CSRF check
        if (!isset($data['csrf_token']) || $data['csrf_token'] !== $_SESSION['csrf_token']) {
            throw new Exception('CSRF token invalid');
        }

        $appointment_id = intval($data['appointment_id'] ?? 0);
        if ($appointment_id <= 0) throw new Exception('Invalid appointment ID');

        $status = $data['status'] ?? '';
        $allowed_statuses = ['pending', 'approved', 'completed', 'rejected'];
        if (!in_array($status, $allowed_statuses)) throw new Exception('Invalid status');

        $worker_id = intval($data['field_worker'] ?? 0);
        if ($worker_id <= 0) throw new Exception('Field worker required');

        $schedule = $data['schedule'] ?? '';
        $schedule_timestamp = strtotime($schedule);
        if (!$schedule_timestamp) throw new Exception('Invalid schedule');

        $reason = trim($data['reason'] ?? '');

        $conn->begin_transaction();

        // Validate worker exists
        $check = $conn->prepare("SELECT username FROM users WHERE id=? AND role='field_worker'");
        $check->bind_param('i', $worker_id);
        $check->execute();
        $res = $check->get_result();
        if (!$res->num_rows) throw new Exception('Field worker not found');
        $worker = $res->fetch_assoc();
        $check->close();

        // Update appointment
        $stmt = $conn->prepare("
            UPDATE appointments
            SET status=?, scheduled_date=?, scheduled_time=?, reason=?
            WHERE appointment_id=?");
        if (!$stmt) throw new Exception("Prepare failed: " . $conn->error);

        $stmt->bind_param(
            'ssssi',
            $status,
            date('Y-m-d', $schedule_timestamp),
            date('H:i:s', $schedule_timestamp),
            $reason,
            $appointment_id
        );

        if (!$stmt->execute()) throw new Exception('Failed to update appointment: ' . $stmt->error);
        $stmt->close();

        // Upsert sanitation_task
        $exists = $conn->prepare("SELECT 1 FROM sanitation_task WHERE appointment_id=?");
        $exists->bind_param('i', $appointment_id);
        $exists->execute();
        $exists_res = $exists->get_result();
        $exists->close();

        if ($exists_res->num_rows) {
            $up = $conn->prepare("UPDATE sanitation_task 
                SET field_worker=?, worker_name=?, updated_at=NOW() WHERE appointment_id=?");
            $up->bind_param('isi', $worker_id, $worker['username'], $appointment_id);
            if (!$up->execute()) throw new Exception('Failed to update sanitation_task: ' . $up->error);
            $up->close();
        } else {
            $ins = $conn->prepare("
                INSERT INTO sanitation_task (appointment_id, field_worker, worker_name, created_at) 
                VALUES (?,?,?,NOW())");
            $ins->bind_param('iis', $appointment_id, $worker_id, $worker['username']);
            if (!$ins->execute()) throw new Exception('Failed to insert sanitation_task: ' . $ins->error);
            $ins->close();
        }

        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Appointment updated successfully']);
    } catch (Exception $e) {
        $conn->rollback();
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

/* ===== FETCH DETAILS FOR MODAL ===== */
$appointment_id = intval($_GET['id'] ?? 0);
if ($appointment_id <= 0) die('Invalid appointment ID');

$stmt = $conn->prepare("
    SELECT a.*, c.name AS client_name, l.location_name,
        (SELECT st.field_worker 
         FROM sanitation_task st 
         WHERE st.appointment_id=a.appointment_id LIMIT 1) AS assigned_worker_id
    FROM appointments a
    JOIN clients c ON a.client_id=c.client_id
    JOIN location l ON a.location_id=l.location_id
    WHERE a.appointment_id=?");
$stmt->bind_param('i', $appointment_id);
$stmt->execute();
$appointment = $stmt->get_result()->fetch_assoc();
$stmt->close();

$workers = [];
$res = $conn->query("SELECT id, username FROM users WHERE role='field_worker' ORDER BY username ASC");
while ($row = $res->fetch_assoc()) {
    $workers[] = $row;
}
?>
<div class="modal-header bg-info text-white">
    <h5 class="modal-title">Manage Appointment #<?= htmlspecialchars($appointment_id) ?></h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>
<div class="modal-body">
    <form id="appointmentForm">
        <input type="hidden" name="appointment_id" value="<?= $appointment_id ?>">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        <div class="mb-3">
            <label class="form-label">Client</label>
            <input class="form-control" readonly value="<?= htmlspecialchars($appointment['client_name']) ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">Location</label>
            <input class="form-control" readonly value="<?= htmlspecialchars($appointment['location_name']) ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">Schedule</label>
            <input type="datetime-local" class="form-control" name="schedule"
                value="<?= htmlspecialchars(date('Y-m-d\TH:i', strtotime($appointment['scheduled_date'] . ' ' . $appointment['scheduled_time']))) ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
                <?php foreach (['pending', 'approved', 'completed', 'rejected'] as $s): ?>
                    <option value="<?= $s ?>" <?= $appointment['status'] == $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Assign Field Worker</label>
            <select name="field_worker" class="form-select select2-field-worker" required>
                <option value="">-- Select Field Worker --</option>
                <?php foreach ($workers as $w): ?>
                    <option value="<?= $w['id'] ?>" <?= $appointment['assigned_worker_id'] == $w['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($w['username'] ?? 'NoUsername') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Reason</label>
            <textarea name="reason" class="form-control"><?= htmlspecialchars($appointment['reason'] ?? '') ?></textarea>
        </div>
    </form>
</div>
<div class="modal-footer">
    <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
    <button type="button" class="btn btn-primary" id="confirmSaveBtn">Save</button>
</div>

<script>
    $(function() {
        $('.select2-field-worker').select2({
            width: '100%',
            dropdownParent: $('#manageAppointmentModal')
        });
        $('#confirmSaveBtn').click(function() {
            const jsonData = {};
            $.each($('#appointmentForm').serializeArray(), (i, f) => jsonData[f.name] = f.value);

            $.ajax({
                url: 'manage_appointment.php?id=' + jsonData.appointment_id, // ✅ ensure ID is passed
                method: 'POST',
                contentType: 'application/json',
                dataType: 'json',
                data: JSON.stringify(jsonData),
                success: function(res) {
                    alert(res.message || 'Success');
                    location.reload();
                },
                error: function(xhr) {
                    let msg = 'Update failed';
                    try { msg = JSON.parse(xhr.responseText).message; } catch (e) {}
                    alert(msg);
                }
            });
        });
    });
</script>
    