<?php
session_start();
include 'db.php';

// Verify admin access
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    die("Access denied.");
}

$testId = $_GET['id'] ?? 0;
$test = mysqli_fetch_assoc(mysqli_query($conn, "SELECT w.*, c.name AS client_name, l.location_name 
                                              FROM water_test_requests w
                                              JOIN clients c ON w.client_id = c.client_id
                                              JOIN location l ON w.location_id = l.location_id
                                              WHERE w.id = $testId"));

if (!$test) {
    die("Water test request not found.");
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status = $_POST['status'];
    $adminNotes = $_POST['admin_notes'];
    
    mysqli_query($conn, "UPDATE water_test_requests 
                        SET status = '$status', admin_notes = '$adminNotes', updated_at = NOW() 
                        WHERE id = $testId");
    
    // Create notification for client
    $title = "Water Test Request Updated";
    $message = "Your water test request status has been updated to: " . ucfirst($status);
    mysqli_query($conn, "INSERT INTO notifications (client_id, title, message, created_at) 
                        VALUES ({$test['client_id']}, '$title', '$message', NOW())");
    
    echo json_encode(['success' => true]);
    exit;
}
?>

<div class="modal-header bg-info text-white">
    <h5 class="modal-title">Manage Water Test Request</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
    <form id="waterTestForm" action="manage_water_test.php" method="POST">
        <input type="hidden" name="id" value="<?= $testId ?>">
        
        <div class="mb-3">
            <label class="form-label">Client</label>
            <input type="text" class="form-control" value="<?= htmlspecialchars($test['client_name']) ?>" readonly>
        </div>
        
        <div class="mb-3">
            <label class="form-label">Location</label>
            <input type="text" class="form-control" value="<?= htmlspecialchars($test['location_name']) ?>" readonly>
        </div>
        
        <div class="mb-3">
            <label class="form-label">Water Source</label>
            <input type="text" class="form-control" value="<?= htmlspecialchars($test['water_source']) ?>" readonly>
        </div>
        
        <div class="mb-3">
            <label class="form-label">Testing Reason</label>
            <textarea class="form-control" rows="3" readonly><?= htmlspecialchars($test['testing_reason']) ?></textarea>
        </div>
        
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Preferred Date</label>
                <input type="text" class="form-control" value="<?= date('M d, Y', strtotime($test['preferred_date'])) ?>" readonly>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Contact Number</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($test['contact_number']) ?>" readonly>
            </div>
        </div>
        
        <div class="mb-3">
            <label for="status" class="form-label">Status</label>
            <select name="status" id="status" class="form-select" required>
                <option value="pending" <?= $test['status'] == 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="approved" <?= $test['status'] == 'approved' ? 'selected' : '' ?>>Approved</option>
                <option value="scheduled" <?= $test['status'] == 'scheduled' ? 'selected' : '' ?>>Scheduled</option>
                <option value="completed" <?= $test['status'] == 'completed' ? 'selected' : '' ?>>Completed</option>
                <option value="rejected" <?= $test['status'] == 'rejected' ? 'selected' : '' ?>>Rejected</option>
            </select>
        </div>
        
        <div class="mb-3">
            <label for="admin_notes" class="form-label">Admin Notes</label>
            <textarea name="admin_notes" id="admin_notes" class="form-control" rows="3"><?= htmlspecialchars($test['admin_notes'] ?? '') ?></textarea>
        </div>
    </form>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
    <button type="submit" form="waterTestForm" class="btn btn-primary">Save Changes</button>
</div>