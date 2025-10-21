<?php
session_start();
include 'db.php';
include 'partials/header.php';

if (!isset($_SESSION['client_id'])) {
  die("Client not logged in.");
}

$client_id = $_SESSION['client_id'];

// Summary counts
$totalSql = "SELECT COUNT(*) AS total FROM appointments WHERE client_id = ?";
$pendingSql = "SELECT COUNT(*) AS pending FROM appointments WHERE client_id = ? AND status = 'pending'";
$completedSql = "SELECT COUNT(*) AS completed FROM appointments WHERE client_id = ? AND status = 'completed'";

$stmt1 = $conn->prepare($totalSql);
$stmt1->bind_param("i", $client_id);
$stmt1->execute();
$totalResult = $stmt1->get_result()->fetch_assoc()['total'];
$stmt1->close();

$stmt2 = $conn->prepare($pendingSql);
$stmt2->bind_param("i", $client_id);
$stmt2->execute();
$pendingResult = $stmt2->get_result()->fetch_assoc()['pending'];
$stmt2->close();

$stmt3 = $conn->prepare($completedSql);
$stmt3->bind_param("i", $client_id);
$stmt3->execute();
$completedResult = $stmt3->get_result()->fetch_assoc()['completed'];
$stmt3->close();

// Fetch client requests
$requests = [];
$sql = "SELECT 
            a.appointment_id, 
            a.status, 
            a.scheduled_date, 
            a.scheduled_time, 
            l.location_name, 
            u.name AS worker_name 
        FROM appointments a
        LEFT JOIN sanitation_task t ON a.appointment_id = t.appointment_id
        LEFT JOIN users u ON t.field_worker = u.id
        LEFT JOIN location l ON a.location_id = l.location_id
        WHERE a.client_id = ?
        ORDER BY a.scheduled_date DESC, a.scheduled_time DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $client_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
  $requests[] = $row;
}
$stmt->close();

// Fetch locations for modal dropdown
$locations = [];
$locResult = $conn->query("SELECT * FROM location ORDER BY location_name ASC");
while ($row = $locResult->fetch_assoc()) {
  $locations[] = $row;
}
?>

<style>
  .btn-add-request {
    float: right;
  }

  @media (max-width: 768px) {
    .table td,
    .table th {
      font-size: 0.85rem;
    }
  }
</style>

<div class="container-scroller d-flex flex-column min-vh-100">
  <?php include 'partials/navbar.php'; ?>
  <div class="container-fluid page-body-wrapper d-flex">
    <?php include 'partials/sidebar.php'; ?>

    <div class="main-panel flex-grow-1">
      <div class="content-wrapper px-4 py-4">

        <!-- Header -->
        <div class="mb-4 d-sm-flex justify-content-between align-items-center">
          <div>
            <h2 class="fw-bold text-dark">Client Dashboard</h2>
            <p class="text-muted mb-0">Monitor your sanitation requests, assigned field workers, and statuses.</p>
          </div>
          <a href="#" class="btn btn-primary btn-add-request" data-bs-toggle="modal" data-bs-target="#requestModal">
            <i class="bi bi-plus-lg"></i> New Request
          </a>
        </div>

        <!-- Summary Cards -->
        <div class="row row-cols-1 row-cols-md-3 g-4 mb-5">
          <div class="col">
            <div class="card shadow-sm border-0">
              <div class="card-body">
                <h6 class="text-muted">Total Requests</h6>
                <h3 class="fw-bold"><?= $totalResult ?></h3>
                <p class="text-secondary">All submitted tasks</p>
              </div>
            </div>
          </div>
          <div class="col">
            <div class="card shadow-sm border-0">
              <div class="card-body">
                <h6 class="text-warning">Pending</h6>
                <h3 class="fw-bold"><?= $pendingResult ?></h3>
                <p class="text-secondary">Waiting for approval</p>
              </div>
            </div>
          </div>
          <div class="col">
            <div class="card shadow-sm border-0">
              <div class="card-body">
                <h6 class="text-success">Completed</h6>
                <h3 class="fw-bold"><?= $completedResult ?></h3>
                <p class="text-secondary">Marked as done</p>
              </div>
            </div>
          </div>
        </div>

        <!-- Table of Requests -->
        <div class="card border-0 shadow-sm">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <h5 class="mb-0">Your Sanitation Requests</h5>
              <a href="client_dashboard_main.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-clockwise"></i> Refresh
              </a>
            </div>
            <div class="table-responsive">
              <table class="table table-bordered table-hover align-middle text-center mb-0">
                <thead class="table-light">
                  <tr>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Location</th>
                    <th>Assigned Worker</th>
                    <th>Time</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (count($requests) > 0): ?>
                    <?php foreach ($requests as $req): ?>
                      <tr>
                        <td><?= date('M d, Y', strtotime($req['scheduled_date'])) ?></td>
                        <td>
                          <span class="badge <?= $req['status'] === 'pending' ? 'bg-warning text-dark' : ($req['status'] === 'completed' ? 'bg-success' : ($req['status'] === 'approved' ? 'bg-info text-dark' : 'bg-secondary')) ?>">
                            <?= ucfirst($req['status']) ?>
                          </span>
                        </td>
                        <td><?= htmlspecialchars($req['location_name'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($req['worker_name'] ?? 'Not Assigned') ?></td>
                        <td><?= date('h:i A', strtotime($req['scheduled_time'])) ?></td>
                        <td>
                          <a href="client_request_view.php?id=<?= $req['appointment_id'] ?>" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-eye"></i> View
                          </a>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php else: ?>
                    <tr>
                      <td colspan="6" class="text-muted">No requests found.</td>
                    </tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Modal -->
        <div class="modal fade" id="requestModal" tabindex="-1" aria-labelledby="requestModalLabel" aria-hidden="true">
          <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
              <form method="POST" action="client_request_handler.php">
                <div class="modal-header">
                  <h5 class="modal-title fw-bold" id="requestModalLabel"><i class="bi bi-calendar-plus me-2"></i>New Sanitation Request</h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                  <div class="mb-3">
                    <label for="location_id" class="form-label">Select Location</label>
                    <select name="location_id" id="location_id" class="form-select" required>
                      <option value="" disabled selected>-- Select Barangay --</option>
                      <?php foreach ($locations as $loc): ?>
                        <option value="<?= $loc['location_id'] ?>"><?= htmlspecialchars($loc['location_name']) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="mb-3">
                    <label for="reason" class="form-label">Reason for Request</label>
                    <select name="reason" id="reason" class="form-select" required>
                      <option value="" disabled selected>-- Select Reason --</option>
                      <option value="Water appears dirty or discolored">Water appears dirty or discolored</option>
                      <option value="Water smells unusual">Water smells unusual</option>
                      <option value="Drinking water tastes bad">Drinking water tastes bad</option>
                      <option value="Suspected contamination in spring">Suspected contamination in spring</option>
                      <option value="Check if water is safe for drinking">Check if water is safe for drinking</option>
                      <option value="Routine water quality check request">Routine water quality check request</option>
                      <option value="Other">Other</option>
                    </select>
                  </div>

                  <div class="row">
                    <div class="col-md-6 mb-3">
                      <label for="scheduled_date" class="form-label">Date</label>
                      <input type="date" name="scheduled_date" id="scheduled_date" class="form-control" required min="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                      <label for="scheduled_time" class="form-label">Time</label>
                      <input type="time" name="scheduled_time" id="scheduled_time" class="form-control" required>
                    </div>
                  </div>
                </div>
                <div class="modal-footer">
                  <button type="submit" class="btn btn-primary">
                    <i class="bi bi-send"></i> Submit Request
                  </button>
                  <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                </div>
              </form>
            </div>
          </div>
        </div>

      </div>
      <?php include 'partials/footer.php'; ?>
    </div>
  </div>
</div>

<!-- Dynamic Reason Textarea -->
<script>
  document.addEventListener("DOMContentLoaded", function () {
    const reasonSelect = document.getElementById("reason");
    const otherField = document.createElement("textarea");
    otherField.name = "reason_details";
    otherField.placeholder = "Please explain your reason...";
    otherField.className = "form-control mt-2 d-none";
    reasonSelect.parentNode.appendChild(otherField);

    reasonSelect.addEventListener("change", () => {
      if (reasonSelect.value === "Other") {
        otherField.classList.remove("d-none");
        otherField.required = true;
      } else {
        otherField.classList.add("d-none");
        otherField.required = false;
      }
    });
  });
</script>

<?php include 'partials/footer-scripts.php'; ?>