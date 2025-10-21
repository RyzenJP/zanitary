<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied');
}

include('db.php');

// Verify database connection
if ($conn->connect_error) {
    header('HTTP/1.1 500 Internal Server Error');
    exit("Connection failed: " . $conn->connect_error);
}

if (!isset($_GET['worker_id']) || !is_numeric($_GET['worker_id'])) {
    header('HTTP/1.1 400 Bad Request');
    exit("Invalid worker ID");
}

$worker_id = intval($_GET['worker_id']);

// Get worker details
$query = "SELECT id, username, email, created_at FROM users WHERE id = ? AND role = 'field_worker'";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $worker_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('HTTP/1.1 404 Not Found');
    exit("Worker not found");
}

$worker = $result->fetch_assoc();

// Get worker's assigned tasks - FIXED: changed assigned_worker_id to assigned_worker
$tasks_query = "SELECT COUNT(*) as total_tasks FROM markers WHERE assigned_worker = ?";
$tasks_stmt = $conn->prepare($tasks_query);
$tasks_stmt->bind_param("i", $worker_id);
$tasks_stmt->execute();
$tasks_result = $tasks_stmt->get_result();
$tasks_data = $tasks_result->fetch_assoc();
$total_tasks = $tasks_data['total_tasks'];

// Get tasks by status - FIXED: changed assigned_worker_id to assigned_worker
$status_query = "SELECT status, COUNT(*) as count FROM markers WHERE assigned_worker = ? GROUP BY status";
$status_stmt = $conn->prepare($status_query);
$status_stmt->bind_param("i", $worker_id);
$status_stmt->execute();
$status_result = $status_stmt->get_result();

$status_counts = [
    'pending' => 0,
    'ongoing' => 0,
    'done' => 0
];

while ($row = $status_result->fetch_assoc()) {
    $status = strtolower($row['status']);
    if (array_key_exists($status, $status_counts)) {
        $status_counts[$status] = $row['count'];
    }
}

// Get recent tasks (last 5) - FIXED: changed assigned_worker_id to assigned_worker
$recent_tasks_query = "SELECT address, status, start_date, end_date 
                       FROM markers 
                       WHERE assigned_worker = ? 
                       ORDER BY created_at DESC 
                       LIMIT 5";
$recent_tasks_stmt = $conn->prepare($recent_tasks_query);
$recent_tasks_stmt->bind_param("i", $worker_id);
$recent_tasks_stmt->execute();
$recent_tasks_result = $recent_tasks_stmt->get_result();

$recent_tasks = [];
while ($row = $recent_tasks_result->fetch_assoc()) {
    $recent_tasks[] = $row;
}

// Calculate completion rate
$completion_rate = $total_tasks > 0 ? round(($status_counts['done'] / $total_tasks) * 100) : 0;

// Close statements
$stmt->close();
$tasks_stmt->close();
$status_stmt->close();
$recent_tasks_stmt->close();

// Generate HTML response
?>
<div class="worker-details">
    <div class="row mb-4">
        <div class="col-md-8">
            <h4 class="mb-1"><?= htmlspecialchars($worker['username']) ?></h4>
            <p class="text-muted mb-2">Field Worker</p>
            <p class="mb-1"><i class="bi bi-envelope me-2"></i> <?= htmlspecialchars($worker['email']) ?></p>
            <p class="mb-0"><i class="bi bi-calendar me-2"></i> Member since: <?= date('M j, Y', strtotime($worker['created_at'])) ?></p>
        </div>
        <div class="col-md-4 text-end">
            <div class="badge bg-success fs-6 p-2">
                <i class="bi bi-circle-fill me-1"></i> Active
            </div>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white text-center p-3">
                <h3 class="mb-0"><?= $total_tasks ?></h3>
                <p class="mb-0 small">Total Tasks</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-dark text-center p-3">
                <h3 class="mb-0"><?= $status_counts['pending'] ?></h3>
                <p class="mb-0 small">Pending</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white text-center p-3">
                <h3 class="mb-0"><?= $status_counts['ongoing'] ?></h3>
                <p class="mb-0 small">Ongoing</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white text-center p-3">
                <h3 class="mb-0"><?= $status_counts['done'] ?></h3>
                <p class="mb-0 small">Completed</p>
            </div>
        </div>
    </div>

    <div class="progress mb-4" style="height: 20px;">
        <div class="progress-bar bg-success" role="progressbar" style="width: <?= $completion_rate ?>%;" 
             aria-valuenow="<?= $completion_rate ?>" aria-valuemin="0" aria-valuemax="100">
            <?= $completion_rate ?>% Completion Rate
        </div>
    </div>

    <h5 class="mb-3">Recent Tasks</h5>
    <?php if (!empty($recent_tasks)): ?>
        <div class="table-responsive">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Location</th>
                        <th>Status</th>
                        <th>Start Date</th>
                        <th>Due Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_tasks as $task): ?>
                        <tr>
                            <td><?= htmlspecialchars($task['address']) ?></td>
                            <td>
                                <span class="badge bg-<?= 
                                    $task['status'] === 'done' ? 'success' : 
                                    ($task['status'] === 'ongoing' ? 'info' : 'warning') 
                                ?>">
                                    <?= ucfirst($task['status']) ?>
                                </span>
                            </td>
                            <td><?= $task['start_date'] ? date('M j, Y', strtotime($task['start_date'])) : 'N/A' ?></td>
                            <td><?= $task['end_date'] ? date('M j, Y', strtotime($task['end_date'])) : 'N/A' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p class="text-muted">No tasks assigned yet.</p>
    <?php endif; ?>

    <div class="d-flex justify-content-end mt-4">
        <button type="button" class="btn btn-primary me-2" onclick="assignTaskToWorker(<?= $worker_id ?>, '<?= htmlspecialchars($worker['username']) ?>')">
            <i class="bi bi-plus-circle me-1"></i> Assign New Task
        </button>
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
    </div>
</div>

<script>
function assignTaskToWorker(workerId, workerName) {
    // Set the worker in the add marker modal
    $('#assigned_worker').val(workerId).trigger('change');
    
    // Close the details modal and open the add marker modal
    $('#workerDetailsModal').modal('hide');
    $('#addMarkerModal').modal('show');
    
    // Show a notification
    Swal.fire({
        title: 'Worker Selected',
        text: 'Now assigning task to ' + workerName,
        icon: 'info',
        timer: 2000,
        showConfirmButton: false
    });
}
</script>