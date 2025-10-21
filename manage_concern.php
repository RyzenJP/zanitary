<?php
session_start();
include 'db.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    die("Access denied");
}

if (!isset($_GET['id'])) {
    die("Invalid request");
}

// Generate CSRF token if not exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$concernId = intval($_GET['id']);

// Fetch concern data safely
$stmt = $conn->prepare("SELECT * FROM client_concerns WHERE id = ?");
$stmt->bind_param("i", $concernId);
$stmt->execute();
$concern = $stmt->get_result()->fetch_assoc();

if (!$concern) {
    die("Concern not found");
}

// Fetch client and location details
$client = mysqli_fetch_assoc(mysqli_query($conn, "SELECT name FROM clients WHERE client_id = {$concern['client_id']}"));
$location = mysqli_fetch_assoc(mysqli_query($conn, "SELECT location_name FROM location WHERE location_id = {$concern['location_id']}"));
?>

<form id="updateConcernForm" action="update_concern.php" method="POST">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
    <input type="hidden" name="id" value="<?= $concern['id'] ?>">

    <div class="mb-3">
        <label class="form-label">Client</label>
        <input type="text" class="form-control" value="<?= htmlspecialchars($client['name']) ?>" readonly>
    </div>

    <div class="mb-3">
        <label class="form-label">Location</label>
        <input type="text" class="form-control" value="<?= htmlspecialchars($location['location_name']) ?>" readonly>
    </div>

    <div class="mb-3">
        <label for="status" class="form-label">Status</label>
        <select name="status" id="status" class="form-select" required>
            <option value="pending" <?= $concern['status'] == 'pending' ? 'selected' : '' ?>>Pending</option>
            <option value="in_progress" <?= $concern['status'] == 'in_progress' ? 'selected' : '' ?>>In Progress</option>
            <option value="resolved" <?= $concern['status'] == 'resolved' ? 'selected' : '' ?>>Resolved</option>
        </select>
    </div>

    <div class="mb-3">
        <label for="resolution_notes" class="form-label">Resolution Notes</label>
        <textarea name="resolution_notes" id="resolution_notes" class="form-control" rows="4"><?= htmlspecialchars($concern['resolution_notes'] ?? '') ?></textarea>
    </div>

    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button type="submit" class="btn btn-warning">Update Concern</button>
    </div>
</form>