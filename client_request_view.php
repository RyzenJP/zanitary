<?php
session_start();
include 'db.php';
include 'partials/header.php';

if (!isset($_SESSION['client_id'])) {
  die("Client not logged in.");
}

$client_id = $_SESSION['client_id'];
$request_id = $_GET['id'] ?? 0;

if (!$request_id) {
  header('Location: client_dashboard_main.php');
  exit();
}

// Fetch request details
$requestSql = "SELECT 
                  a.appointment_id, 
                  a.status, 
                  a.scheduled_date, 
                  a.scheduled_time, 
                  a.reason,
                  l.location_name, 
                  l.address,
                  u.name AS worker_name,
                  u.email AS worker_contact,
                  a.created_at
              FROM appointments a
              LEFT JOIN location l ON a.location_id = l.location_id
              LEFT JOIN sanitation_task t ON a.appointment_id = t.appointment_id
              LEFT JOIN users u ON t.field_worker = u.id
              WHERE a.appointment_id = ? AND a.client_id = ?";

$stmt = $conn->prepare($requestSql);
$stmt->bind_param("ii", $request_id, $client_id);
$stmt->execute();
$request = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$request) {
  header('Location: client_dashboard_main.php');
  exit();
}

// Initialize empty history array since request_updates table doesn't exist
$history = [];
?>

<style>
  .request-card {
    background: white;
    border-radius: 15px;
    padding: 1.5rem;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    transition: transform 0.2s ease;
    margin-bottom: 1rem;
  }
  
  .request-card:hover {
    transform: translateY(-3px);
  }
  
  .status-badge {
    padding: 0.5rem 1rem;
    border-radius: 25px;
    font-weight: 600;
    font-size: 0.85rem;
  }
  
  .status-pending {
    background: #fff3cd;
    color: #856404;
  }
  
  .status-approved {
    background: #d1ecf1;
    color: #0c5460;
  }
  
  .status-completed {
    background: #d4edda;
    color: #155724;
  }
  
  .status-cancelled {
    background: #f8d7da;
    color: #721c24;
  }
  
  .timeline {
    position: relative;
    padding-left: 2rem;
  }
  
  .timeline::before {
    content: '';
    position: absolute;
    left: 0.5rem;
    top: 0;
    bottom: 0;
    width: 2px;
    background: #e9ecef;
  }
  
  .timeline-item {
    position: relative;
    margin-bottom: 1.5rem;
  }
  
  .timeline-item::before {
    content: '';
    position: absolute;
    left: -1.5rem;
    top: 0.25rem;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: #007bff;
    border: 3px solid white;
    box-shadow: 0 0 0 2px #e9ecef;
  }
  
  .timeline-item.completed::before {
    background: #28a745;
  }
  
  .timeline-item.pending::before {
    background: #ffc107;
  }
  
  .info-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.75rem 0;
    border-bottom: 1px solid #f8f9fa;
  }
  
  .info-row:last-child {
    border-bottom: none;
  }
  
  .info-label {
    font-weight: 600;
    color: #6c757d;
  }
  
  .info-value {
    color: #212529;
  }
</style>

<div class="container-scroller d-flex flex-column min-vh-100">
  <?php include 'partials/navbar.php'; ?>
  <div class="container-fluid page-body-wrapper d-flex">
    <?php include 'partials/sidebar.php'; ?>

    <div class="main-panel flex-grow-1">
      <div class="content-wrapper px-4 py-4">
        
        <!-- Header -->
        <div class="mb-4">
          <div class="d-flex align-items-center mb-3">
            <a href="client_dashboard_main.php" class="btn btn-outline-secondary me-3">
              <i class="bi bi-arrow-left"></i> Back to Dashboard
            </a>
            <h1 class="fw-bold text-dark mb-0">Request Details</h1>
          </div>
          <p class="text-muted mb-0">View detailed information about your sanitation request</p>
        </div>

        <!-- Request Status -->
        <div class="row mb-4">
          <div class="col-md-8">
            <div class="request-card">
              <div class="d-flex justify-content-between align-items-start mb-3">
                <h5 class="fw-bold mb-0">Request #<?= $request['appointment_id'] ?></h5>
                <span class="status-badge status-<?= $request['status'] ?>">
                  <?= ucfirst($request['status']) ?>
                </span>
              </div>
              
              <div class="row">
                <div class="col-md-6">
                  <div class="info-row">
                    <span class="info-label">Scheduled Date:</span>
                    <span class="info-value"><?= date('M d, Y', strtotime($request['scheduled_date'])) ?></span>
                  </div>
                  <div class="info-row">
                    <span class="info-label">Scheduled Time:</span>
                    <span class="info-value"><?= date('h:i A', strtotime($request['scheduled_time'])) ?></span>
                  </div>
                  <div class="info-row">
                    <span class="info-label">Location:</span>
                    <span class="info-value"><?= htmlspecialchars($request['location_name']) ?></span>
                  </div>
                  <div class="info-row">
                    <span class="info-label">Address:</span>
                    <span class="info-value"><?= htmlspecialchars($request['address'] ?? 'N/A') ?></span>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="info-row">
                    <span class="info-label">Assigned Worker:</span>
                    <span class="info-value"><?= htmlspecialchars($request['worker_name'] ?? 'Not Assigned') ?></span>
                  </div>
                  <div class="info-row">
                    <span class="info-label">Worker Email:</span>
                    <span class="info-value"><?= htmlspecialchars($request['worker_contact'] ?? 'N/A') ?></span>
                  </div>
                  <div class="info-row">
                    <span class="info-label">Reason:</span>
                    <span class="info-value"><?= htmlspecialchars($request['reason']) ?></span>
                  </div>
                  <div class="info-row">
                    <span class="info-label">Created:</span>
                    <span class="info-value"><?= date('M d, Y h:i A', strtotime($request['created_at'])) ?></span>
                  </div>
                </div>
              </div>
            </div>
          </div>
          
          <div class="col-md-4">
            <div class="request-card">
              <h6 class="fw-bold mb-3">Quick Actions</h6>
              <div class="d-grid gap-2">
                <button class="btn btn-outline-primary" onclick="rescheduleRequest()">
                  <i class="bi bi-calendar-event me-2"></i>Reschedule
                </button>
                <button class="btn btn-outline-warning" onclick="cancelRequest()">
                  <i class="bi bi-x-circle me-2"></i>Cancel Request
                </button>
                <button class="btn btn-outline-info" onclick="contactWorker()">
                  <i class="bi bi-envelope me-2"></i>Email Worker
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Request Timeline -->
        <div class="row">
          <div class="col-12">
            <div class="request-card">
              <h6 class="fw-bold mb-3">Request Timeline</h6>
              <div class="timeline">
                <div class="timeline-item completed">
                  <div class="ms-3">
                    <h6 class="mb-1">Request Submitted</h6>
                    <p class="text-muted mb-1">Your request has been submitted successfully</p>
                    <small class="text-muted"><?= date('M d, Y h:i A', strtotime($request['created_at'])) ?></small>
                  </div>
                </div>
                
                <?php if ($request['status'] === 'approved' || $request['status'] === 'completed'): ?>
                <div class="timeline-item completed">
                  <div class="ms-3">
                    <h6 class="mb-1">Request Approved</h6>
                    <p class="text-muted mb-1">Your request has been approved and assigned to a worker</p>
                    <small class="text-muted">Status updated</small>
                  </div>
                </div>
                <?php endif; ?>
                
                <?php if ($request['status'] === 'completed'): ?>
                <div class="timeline-item completed">
                  <div class="ms-3">
                    <h6 class="mb-1">Service Completed</h6>
                    <p class="text-muted mb-1">Sanitation service has been completed successfully</p>
                    <small class="text-muted">Service completed</small>
                  </div>
                </div>
                <?php endif; ?>
                
                <?php if ($request['status'] === 'pending'): ?>
                <div class="timeline-item pending">
                  <div class="ms-3">
                    <h6 class="mb-1">Pending Approval</h6>
                    <p class="text-muted mb-1">Your request is currently being reviewed</p>
                    <small class="text-muted">Status: Pending</small>
                  </div>
                </div>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>

        <!-- Request History (Hidden since table doesn't exist) -->
        <?php if (count($history) > 0): ?>
        <div class="row mt-4">
          <div class="col-12">
            <div class="request-card">
              <h6 class="fw-bold mb-3">Request Updates</h6>
              <?php foreach ($history as $update): ?>
                <div class="border-bottom pb-3 mb-3">
                  <div class="d-flex justify-content-between align-items-start">
                    <div>
                      <h6 class="mb-1"><?= htmlspecialchars($update['title']) ?></h6>
                      <p class="text-muted mb-1"><?= htmlspecialchars($update['message']) ?></p>
                    </div>
                    <small class="text-muted"><?= date('M d, Y h:i A', strtotime($update['created_at'])) ?></small>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
        <?php endif; ?>

      </div>
      <?php include 'partials/footer.php'; ?>
    </div>
  </div>
</div>

<script>
function rescheduleRequest() {
  if (confirm('Are you sure you want to reschedule this request?')) {
    // Redirect to reschedule page
    window.location.href = 'reschedule_request.php?id=<?= $request_id ?>';
  }
}

function cancelRequest() {
  if (confirm('Are you sure you want to cancel this request? This action cannot be undone.')) {
    // Send cancel request
    fetch('cancel_request.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({
        request_id: <?= $request_id ?>
      })
    })
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        alert('Request cancelled successfully');
        window.location.reload();
      } else {
        alert('Failed to cancel request: ' + data.message);
      }
    })
    .catch(error => {
      alert('Error cancelling request');
    });
  }
}

function contactWorker() {
  const workerEmail = '<?= $request['worker_contact'] ?? '' ?>';
  if (workerEmail && workerEmail !== 'N/A') {
    window.open('mailto:' + workerEmail);
  } else {
    alert('Worker email information is not available.');
  }
}
</script>

<?php include 'partials/footer-scripts.php'; ?>