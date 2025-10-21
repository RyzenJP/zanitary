<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'db.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    echo "Access denied. Admins only. <a href='login.php'>Login here</a>";
    exit();
}

// Process form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $_SESSION['error_message'] = "Invalid form submission. Please try again.";
    } else {
        $appointment_id = filter_input(INPUT_POST, 'appointment_id', FILTER_VALIDATE_INT);
        $action = $_POST['action'] ?? '';

        try {
            switch ($action) {
                case 'approve':
                    $stmt = $conn->prepare("UPDATE appointments SET status = 'confirmed' WHERE appointment_id = ?");
                    $stmt->bind_param("i", $appointment_id);
                    $_SESSION['success_message'] = $stmt->execute() ? "Appointment approved successfully!" : "Error: " . $stmt->error;
                    break;

                case 'reject':
                    $rejection_reason = trim($_POST['rejection_reason'] ?? '');
                    $stmt = $conn->prepare("UPDATE appointments SET status = 'cancelled', cancellation_reason = ? WHERE appointment_id = ?");
                    $stmt->bind_param("si", $rejection_reason, $appointment_id);
                    $_SESSION['success_message'] = $stmt->execute() ? "Appointment rejected successfully!" : "Error: " . $stmt->error;
                    break;

                case 'reschedule':
                    $new_date = $_POST['rescheduled_date'] ?? '';
                    $new_time = $_POST['rescheduled_time'] ?? '';
                    $reschedule_reason = trim($_POST['reschedule_reason'] ?? '');

                    $stmt = $conn->prepare("UPDATE appointments SET status = 'rescheduled', rescheduled_date = ?, rescheduled_time = ?, reschedule_reason = ? WHERE appointment_id = ?");
                    $stmt->bind_param("sssi", $new_date, $new_time, $reschedule_reason, $appointment_id);
                    $_SESSION['success_message'] = $stmt->execute() ? "Appointment rescheduled successfully!" : "Error: " . $stmt->error;
                    break;
            }
        } catch (Exception $e) {
            $_SESSION['error_message'] = "An error occurred: " . $e->getMessage();
        }

        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}

// CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Fetch appointments
$appointments = $conn->query("
    SELECT a.*, c.name as client_name, l.location_name, c.client_id, c.contact_number, c.email
    FROM appointments a 
    JOIN clients c ON a.client_id = c.client_id 
    LEFT JOIN location l ON a.location_id = l.location_id 
    ORDER BY a.created_at DESC
")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointment Management | Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        .status-badge {
            padding: 0.35em 0.65em;
            font-size: .75em;
            font-weight: 700;
            border-radius: 50rem;
            text-transform: uppercase;
        }

        .status-pending {
            background-color: #f39c12 !important;
            color: #fff;
        }

        .status-confirmed {
            background-color: #1abc9c !important;
            color: #fff;
        }

        .status-completed {
            background-color: #27ae60 !important;
            color: #fff;
        }

        .status-cancelled {
            background-color: #e74c3c !important;
            color: #fff;
        }

        .status-rescheduled {
            background-color: #3498db !important;
            color: #fff;
        }

        .btn-action-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
            margin: 0.1rem;
        }

        .action-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 0.25rem;
        }

        .table-responsive {
            overflow-x: auto;
        }

        .dataTables_wrapper {
            padding: 0 0.5rem;
        }
    </style>
</head>

<body>
    <?php include 'header.php'; ?>

    <div class="container-fluid py-4">
        <!-- Notification Messages -->
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $_SESSION['error_message'];
                unset($_SESSION['error_message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $_SESSION['success_message'];
                unset($_SESSION['success_message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-calendar-check me-2"></i>Appointment Management</h5>
                <span class="badge bg-primary"><?= count($appointments) ?> Appointments</span>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="appointmentsTable" class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Client</th>
                                <th>Contact Info</th>
                                <th>Date & Time</th>
                                <th>Location</th>
                                <th>Reason</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($appointments as $item): ?>
                                <tr>
                                    <td><?= $item['appointment_id'] ?></td>
                                    <td>
                                        <strong><?= htmlspecialchars($item['client_name']) ?></strong><br>
                                        <small class="text-muted">ID: <?= $item['client_id'] ?></small>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($item['email']) ?><br>
                                        <small class="text-muted"><?= htmlspecialchars($item['contact_number']) ?></small>
                                    </td>
                                    <td>
                                        <?php
                                        // Safely handle date/time display with fallbacks
                                        $scheduledDate = $item['scheduled_date'] ?? '';
                                        $scheduledTime = $item['scheduled_time'] ?? '';
                                        $rescheduledDate = $item['rescheduled_date'] ?? '';
                                        $rescheduledTime = $item['rescheduled_time'] ?? '';

                                        if ($item['status'] === 'rescheduled' && !empty($rescheduledDate)): ?>
                                            <span class="text-primary">
                                                <?= !empty($rescheduledDate) ? date('M d, Y', strtotime($rescheduledDate)) : 'N/A' ?> at
                                                <?= !empty($rescheduledTime) ? date('h:i A', strtotime($rescheduledTime)) : 'N/A' ?>
                                            </span>
                                            <br><small class="text-muted">(Originally: <?= !empty($scheduledDate) ? date('M d, Y', strtotime($scheduledDate)) : 'N/A' ?> at <?= !empty($scheduledTime) ? date('h:i A', strtotime($scheduledTime)) : 'N/A' ?>)</small>
                                        <?php else: ?>
                                            <?= !empty($scheduledDate) ? date('M d, Y', strtotime($scheduledDate)) : 'N/A' ?> at
                                            <?= !empty($scheduledTime) ? date('h:i A', strtotime($scheduledTime)) : 'N/A' ?>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($item['location_name'] ?? 'N/A') ?></td>
                                    <td><?= htmlspecialchars($item['reason']) ?></td>
                                    <td>
                                        <span class="status-badge status-<?= str_replace(' ', '-', strtolower($item['status'])) ?>">
                                            <?= ucfirst($item['status']) ?>
                                        </span>
                                        <?php if (!empty($item['cancellation_reason'])): ?>
                                            <br><small class="text-muted">Reason: <?= htmlspecialchars($item['cancellation_reason']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= date('M d, Y', strtotime($item['created_at'])) ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <?php if ($item['status'] === 'pending'): ?>
                                                <button class="btn btn-success btn-action-sm"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#appointmentActionModal"
                                                    data-id="<?= $item['appointment_id'] ?>"
                                                    data-action="approve">
                                                    <i class="bi bi-check-lg"></i> Approve
                                                </button>
                                                <button class="btn btn-danger btn-action-sm"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#appointmentActionModal"
                                                    data-id="<?= $item['appointment_id'] ?>"
                                                    data-action="reject">
                                                    <i class="bi bi-x-lg"></i> Reject
                                                </button>
                                                <button class="btn btn-primary btn-action-sm"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#appointmentActionModal"
                                                    data-id="<?= $item['appointment_id'] ?>"
                                                    data-action="reschedule"
                                                    data-current-date="<?= $item['scheduled_date'] ?? '' ?>"
                                                    data-current-time="<?= $item['scheduled_time'] ?? '' ?>">
                                                    <i class="bi bi-calendar-event"></i> Reschedule
                                                </button>
                                            <?php elseif ($item['status'] === 'rescheduled'): ?>
                                                <button class="btn btn-success btn-action-sm"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#appointmentActionModal"
                                                    data-id="<?= $item['appointment_id'] ?>"
                                                    data-action="approve">
                                                    <i class="bi bi-check-lg"></i> Confirm
                                                </button>
                                            <?php else: ?>
                                                <span class="text-muted">No actions available</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Appointment Action Modal -->
    <div class="modal fade" id="appointmentActionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Appointment Action</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" id="appointmentActionForm">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <input type="hidden" name="appointment_id" id="modalAppointmentId">
                    <input type="hidden" name="action" id="modalAction">

                    <div class="modal-body">
                        <div id="approveContent" style="display: none;">
                            <p>Are you sure you want to approve this appointment?</p>
                        </div>

                        <div id="rejectContent" style="display: none;">
                            <div class="mb-3">
                                <label for="rejection_reason" class="form-label">Reason for Rejection *</label>
                                <textarea class="form-control" id="rejection_reason" name="rejection_reason" rows="3" required placeholder="Please provide a reason for rejecting this appointment..."></textarea>
                            </div>
                        </div>

                        <div id="rescheduleContent" style="display: none;">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="rescheduled_date" class="form-label">New Date *</label>
                                    <input type="date" class="form-control" id="rescheduled_date" name="rescheduled_date" required min="<?= date('Y-m-d') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="rescheduled_time" class="form-label">New Time *</label>
                                    <select class="form-select" id="rescheduled_time" name="rescheduled_time" required>
                                        <option value="">Select Time</option>
                                        <option value="09:00:00">9:00 AM</option>
                                        <option value="10:00:00">10:00 AM</option>
                                        <option value="11:00:00">11:00 AM</option>
                                        <option value="13:00:00">1:00 PM</option>
                                        <option value="14:00:00">2:00 PM</option>
                                        <option value="15:00:00">3:00 PM</option>
                                        <option value="16:00:00">4:00 PM</option>
                                    </select>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="reschedule_reason" class="form-label">Reason for Rescheduling *</label>
                                <textarea class="form-control" id="reschedule_reason" name="reschedule_reason" rows="3" required placeholder="Please explain why this appointment needs to be rescheduled..."></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="modalSubmitBtn">Confirm</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            // Initialize DataTable with more robust check
            var table = $('#appointmentsTable');

            // Check if DataTable is already initialized
            if ($.fn.DataTable.isDataTable('#appointmentsTable')) {
                // If already initialized, get the instance and re-draw if needed
                table.DataTable().draw();
            } else {
                // Initialize for the first time
                table.DataTable({
                    pageLength: 10,
                    responsive: true,
                    order: [
                        [7, 'desc'] // Sort by Created column (created_at) descending
                    ],
                    stateSave: true, // Save state like page number, filter etc.
                    initComplete: function() {
                        console.log('DataTable initialized successfully');
                    }
                });
            }

            // Appointment Action Modal Handler
            const actionModal = document.getElementById('appointmentActionModal');
            if (actionModal) {
                actionModal.addEventListener('show.bs.modal', function(event) {
                    const button = event.relatedTarget;
                    const appointmentId = button.getAttribute('data-id');
                    const action = button.getAttribute('data-action');

                    document.getElementById('modalAppointmentId').value = appointmentId;
                    document.getElementById('modalAction').value = action;

                    // Hide all content sections first
                    document.getElementById('approveContent').style.display = 'none';
                    document.getElementById('rejectContent').style.display = 'none';
                    document.getElementById('rescheduleContent').style.display = 'none';

                    // Show appropriate content and set modal title
                    let modalTitle = '';
                    let submitBtnText = '';

                    switch (action) {
                        case 'approve':
                            modalTitle = 'Approve Appointment';
                            submitBtnText = 'Approve';
                            document.getElementById('approveContent').style.display = 'block';
                            break;
                        case 'reject':
                            modalTitle = 'Reject Appointment';
                            submitBtnText = 'Reject';
                            document.getElementById('rejectContent').style.display = 'block';
                            break;
                        case 'reschedule':
                            modalTitle = 'Reschedule Appointment';
                            submitBtnText = 'Reschedule';
                            document.getElementById('rescheduleContent').style.display = 'block';

                            // Pre-fill current date/time if available
                            const currentDate = button.getAttribute('data-current-date');
                            const currentTime = button.getAttribute('data-current-time');
                            if (currentDate) {
                                document.getElementById('rescheduled_date').value = currentDate;
                            }
                            if (currentTime) {
                                document.getElementById('rescheduled_time').value = currentTime;
                            }
                            break;
                    }

                    document.getElementById('modalTitle').textContent = modalTitle;
                    document.getElementById('modalSubmitBtn').textContent = submitBtnText;
                });
            }

            // Date validation for weekdays (reschedule)
            const rescheduledDateEl = document.getElementById('rescheduled_date');
            if (rescheduledDateEl) {
                rescheduledDateEl.addEventListener('change', function() {
                    const selectedDate = new Date(this.value);
                    const dayOfWeek = selectedDate.getDay();

                    // 0 = Sunday, 6 = Saturday
                    if (dayOfWeek === 0 || dayOfWeek === 6) {
                        alert('Appointments can only be scheduled on weekdays (Monday-Friday). Please select a different date.');
                        this.value = '';
                    }
                });
            }
        });
    </script>
</body>

</html>