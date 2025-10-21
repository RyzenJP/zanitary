<?php
session_start();
include 'db.php';
include 'partials/header.php';

if (!isset($_SESSION['client_id'])) {
    die("Client not logged in.");
}

$client_id = $_SESSION['client_id'];
?>

<div class="container-scroller d-flex flex-column min-vh-100">
    <?php include 'partials/navbar.php'; ?>
    <div class="container-fluid page-body-wrapper d-flex">
        <?php include 'partials/sidebar.php'; ?>

        <div class="main-panel flex-grow-1 bg-light">
            <div class="content-wrapper px-4 py-4">

                <!-- Page Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="fw-bold text-primary">My Appointment Schedules</h2>
                        <p class="text-muted mb-0">Track and review your sanitation service appointments.</p>
                    </div>
                </div>

                <!-- Appointment Table Card -->
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title mb-4 text-dark">Scheduled Sanitation Appointments</h5>

                        <div class="table-responsive">
                            <table class="table table-striped table-hover table-bordered align-middle text-center">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Schedule</th>
                                        <th>Status</th>
                                        <th>Location</th>
                                        <th>Assigned Worker</th>
                                        <th>Reason</th>
                                        <th>Created At</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $query = "SELECT a.*, u.name AS field_worker_name 
          FROM appointments a
          LEFT JOIN sanitation_task t ON a.appointment_id = t.appointment_id
          LEFT JOIN users u ON t.field_worker = u.id
          WHERE a.client_id = $client_id
          ORDER BY a.appointment_date DESC, a.appointment_time DESC";

                                    $result = mysqli_query($conn, $query);
                                    if ($result && mysqli_num_rows($result) > 0):
                                        $count = 1;
                                        while ($row = mysqli_fetch_assoc($result)):
                                    ?>
                                            <tr>
                                                <td><?= $count++ ?></td>
                                                <td><?= date('M d, Y h:i A', strtotime($row['schedule'])) ?></td>
                                                <td>
                                                    <span class="badge 
                          <?= $row['status'] === 'pending' ? 'bg-warning text-dark' : ($row['status'] === 'completed' ? 'bg-success' : ($row['status'] === 'approved' ? 'bg-info text-dark' : 'bg-secondary')) ?>">
                                                        <?= ucfirst($row['status']) ?>
                                                    </span>
                                                </td>
                                                <td><?= htmlspecialchars($row['location_id'] ?? 'N/A') ?></td>
                                                <td><?= htmlspecialchars($row['field_worker_name'] ?? 'Not Assigned') ?></td>
                                                <td><?= htmlspecialchars($row['reason']) ?></td>
                                                <td><?= date('M d, Y', strtotime($row['created_at'])) ?></td>
                                            </tr>
                                        <?php endwhile;
                                    else: ?>
                                        <tr>
                                            <td colspan="7" class="text-muted">No appointments scheduled yet.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                    </div>
                </div>

            </div>
            <?php include 'partials/footer.php'; ?>
        </div>
    </div>
</div>

<?php include 'partials/footer-scripts.php'; ?>