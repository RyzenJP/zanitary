<?php
require_once('db.php');

if (!isset($_GET['id'])) {
    exit('<div class="alert alert-danger">No appointment ID provided.</div>');
}

$id = intval($_GET['id']);
$sql = "SELECT * FROM appointments WHERE appointment_id = $id LIMIT 1";
$result = $conn->query($sql);

if (!$result || $result->num_rows === 0) {
    exit('<div class="alert alert-warning">Appointment not found.</div>');
}

$appointment = $result->fetch_assoc();
?>

<div class="row g-3">
    <input type="hidden" name="appointment_id" value="<?= $appointment['appointment_id'] ?>">

    <div class="col-md-6">
        <label class="form-label fw-semibold">Client <span class="text-danger">*</span></label>
        <select name="client_id" class="form-select" required>
            <?php
            $clients = $conn->query("SELECT client_id, name FROM clients ORDER BY name");
            while ($client = $clients->fetch_assoc()) {
                $selected = $client['client_id'] == $appointment['client_id'] ? 'selected' : '';
                echo "<option value='{$client['client_id']}' $selected>".htmlspecialchars($client['name'])."</option>";
            }
            ?>
        </select>
    </div>

    <div class="col-md-6">
        <label class="form-label fw-semibold">Schedule Date & Time <span class="text-danger">*</span></label>
        <input type="datetime-local" name="schedule" class="form-control" required
               value="<?= $appointment['scheduled_date'].'T'.$appointment['scheduled_time'] ?>">
    </div>

    <div class="col-md-6">
        <label class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
        <select name="status" class="form-select" required>
            <?php
            foreach (['pending','approved','rejected'] as $status) {
                $selected = $appointment['status'] === $status ? 'selected' : '';
                echo "<option value='$status' $selected>".ucfirst($status)."</option>";
            }
            ?>
        </select>
    </div>

    <div class="col-md-12">
        <label class="form-label fw-semibold">Reason <span class="text-danger">*</span></label>
        <textarea name="reason" class="form-control" rows="3" required><?= htmlspecialchars($appointment['reason']) ?></textarea>
    </div>
</div>
