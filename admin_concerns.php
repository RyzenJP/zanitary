<?php
session_start();
require_once 'db.php';

// Check if admin is logged in
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get filter parameters
$status_filter = $_GET['status'] ?? '';
$urgency_filter = $_GET['urgency'] ?? '';
$type_filter = $_GET['type'] ?? '';

// Build query with filters
$where_conditions = [];
$params = [];
$param_types = '';

if ($status_filter) {
    $where_conditions[] = "cc.status = ?";
    $params[] = $status_filter;
    $param_types .= 's';
}

if ($urgency_filter) {
    $where_conditions[] = "cc.urgency = ?";
    $params[] = $urgency_filter;
    $param_types .= 's';
}

if ($type_filter) {
    $where_conditions[] = "cc.concern_type = ?";
    $params[] = $type_filter;
    $param_types .= 's';
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get concerns with client and location information
$sql = "SELECT cc.*, c.name as client_name, c.email as client_email, 
               l.location_name, DATE_FORMAT(cc.created_at, '%M %d, %Y %h:%i %p') as formatted_created,
               DATE_FORMAT(cc.updated_at, '%M %d, %Y %h:%i %p') as formatted_updated
        FROM client_concerns cc
        LEFT JOIN clients c ON cc.client_id = c.client_id
        LEFT JOIN location l ON cc.location_id = l.location_id
        $where_clause
        ORDER BY 
            CASE cc.urgency 
                WHEN 'Critical' THEN 1 
                WHEN 'High' THEN 2 
                WHEN 'Medium' THEN 3 
                WHEN 'Low' THEN 4 
            END,
            cc.created_at DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($param_types, ...$params);
}
$stmt->execute();
$concerns = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get statistics
$stats_sql = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
    SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved,
    SUM(CASE WHEN urgency = 'Critical' THEN 1 ELSE 0 END) as critical
FROM client_concerns";
$stats = $conn->query($stats_sql)->fetch_assoc();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Concerns - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .main-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(10px);
            margin: 2rem auto;
        }
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            border: none;
            transition: transform 0.3s ease;
        }
        .stats-card:hover {
            transform: translateY(-5px);
        }
        .table {
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        .table th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            font-weight: 600;
        }
        .badge {
            font-size: 0.75rem;
            padding: 0.5em 0.75em;
        }
        .btn-sm {
            border-radius: 8px;
            font-size: 0.8rem;
        }
        .filter-section {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        .description-cell {
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .description-expanded {
            white-space: normal;
            word-wrap: break-word;
        }
        .modal-content {
            border-radius: 15px;
            border: none;
        }
        .modal-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px 15px 0 0;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="main-container p-4">
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="text-primary mb-1">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        Manage Concerns
                    </h2>
                    <p class="text-muted mb-0">Review and respond to client concerns</p>
                </div>
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card stats-card">
                        <div class="card-body text-center">
                            <i class="bi bi-list-ul fs-1 mb-2"></i>
                            <h4 class="mb-1"><?= $stats['total'] ?></h4>
                            <p class="mb-0">Total Concerns</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stats-card">
                        <div class="card-body text-center">
                            <i class="bi bi-clock fs-1 mb-2"></i>
                            <h4 class="mb-1"><?= $stats['pending'] ?></h4>
                            <p class="mb-0">Pending</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stats-card">
                        <div class="card-body text-center">
                            <i class="bi bi-gear fs-1 mb-2"></i>
                            <h4 class="mb-1"><?= $stats['in_progress'] ?></h4>
                            <p class="mb-0">In Progress</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stats-card">
                        <div class="card-body text-center">
                            <i class="bi bi-exclamation-triangle fs-1 mb-2"></i>
                            <h4 class="mb-1"><?= $stats['critical'] ?></h4>
                            <p class="mb-0">Critical</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="filter-section">
                <h5 class="mb-3"><i class="bi bi-funnel"></i> Filters</h5>
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="">All Status</option>
                            <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="in_progress" <?= $status_filter === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                            <option value="resolved" <?= $status_filter === 'resolved' ? 'selected' : '' ?>>Resolved</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Urgency</label>
                        <select name="urgency" class="form-select">
                            <option value="">All Urgency</option>
                            <option value="Critical" <?= $urgency_filter === 'Critical' ? 'selected' : '' ?>>Critical</option>
                            <option value="High" <?= $urgency_filter === 'High' ? 'selected' : '' ?>>High</option>
                            <option value="Medium" <?= $urgency_filter === 'Medium' ? 'selected' : '' ?>>Medium</option>
                            <option value="Low" <?= $urgency_filter === 'Low' ? 'selected' : '' ?>>Low</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Type</label>
                        <select name="type" class="form-select">
                            <option value="">All Types</option>
                            <option value="Water Quality" <?= $type_filter === 'Water Quality' ? 'selected' : '' ?>>Water Quality</option>
                            <option value="Sanitation" <?= $type_filter === 'Sanitation' ? 'selected' : '' ?>>Sanitation</option>
                            <option value="Infrastructure" <?= $type_filter === 'Infrastructure' ? 'selected' : '' ?>>Infrastructure</option>
                            <option value="Service Complaint" <?= $type_filter === 'Service Complaint' ? 'selected' : '' ?>>Service Complaint</option>
                            <option value="Billing" <?= $type_filter === 'Billing' ? 'selected' : '' ?>>Billing</option>
                            <option value="Health Risk" <?= $type_filter === 'Health Risk' ? 'selected' : '' ?>>Health Risk</option>
                            <option value="General Inquiry" <?= $type_filter === 'General Inquiry' ? 'selected' : '' ?>>General Inquiry</option>
                            <option value="Suggestion" <?= $type_filter === 'Suggestion' ? 'selected' : '' ?>>Suggestion</option>
                            <option value="Other" <?= $type_filter === 'Other' ? 'selected' : '' ?>>Other</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary me-2">
                            <i class="bi bi-search"></i> Filter
                        </button>
                        <a href="admin_concerns.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-clockwise"></i> Reset
                        </a>
                    </div>
                </form>
            </div>

            <!-- Concerns Table -->
            <div class="card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Client</th>
                                    <th>Type</th>
                                    <th>Description</th>
                                    <th>Location</th>
                                    <th>Urgency</th>
                                    <th>Status</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($concerns)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center py-4">
                                            <i class="bi bi-inbox fs-1 text-muted"></i>
                                            <p class="text-muted mt-2">No concerns found</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($concerns as $concern): ?>
                                        <tr>
                                            <td>
                                                <div>
                                                    <strong><?= htmlspecialchars($concern['client_name']) ?></strong>
                                                    <br>
                                                    <small class="text-muted"><?= htmlspecialchars($concern['client_email']) ?></small>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-info"><?= htmlspecialchars($concern['concern_type']) ?></span>
                                            </td>
                                            <td>
                                                <div class="description-cell" title="<?= htmlspecialchars($concern['description']) ?>">
                                                    <?= htmlspecialchars(substr($concern['description'], 0, 100)) ?>
                                                    <?= strlen($concern['description']) > 100 ? '...' : '' ?>
                                                </div>
                                            </td>
                                            <td>
                                                <?= $concern['location_name'] ? htmlspecialchars($concern['location_name']) : '<span class="text-muted">Not specified</span>' ?>
                                            </td>
                                            <td>
                                                <?php
                                                $urgency_class = match($concern['urgency']) {
                                                    'Critical' => 'bg-danger',
                                                    'High' => 'bg-warning',
                                                    'Medium' => 'bg-info',
                                                    'Low' => 'bg-secondary',
                                                    default => 'bg-secondary'
                                                };
                                                ?>
                                                <span class="badge <?= $urgency_class ?>"><?= $concern['urgency'] ?></span>
                                            </td>
                                            <td>
                                                <?php
                                                $status_class = match($concern['status']) {
                                                    'pending' => 'bg-warning',
                                                    'in_progress' => 'bg-info',
                                                    'resolved' => 'bg-success',
                                                    default => 'bg-secondary'
                                                };
                                                ?>
                                                <span class="badge <?= $status_class ?>"><?= ucfirst(str_replace('_', ' ', $concern['status'])) ?></span>
                                            </td>
                                            <td>
                                                <small><?= $concern['formatted_created'] ?></small>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <button type="button" class="btn btn-sm btn-outline-primary" 
                                                            onclick="viewConcern(<?= $concern['id'] ?>)">
                                                        <i class="bi bi-eye"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-outline-success" 
                                                            onclick="updateStatus(<?= $concern['id'] ?>, '<?= $concern['status'] ?>')">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- View Concern Modal -->
    <div class="modal fade" id="viewConcernModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-exclamation-triangle"></i> Concern Details
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="concernDetails">
                    <!-- Content will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <!-- Update Status Modal -->
    <div class="modal fade" id="updateStatusModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-pencil"></i> Update Concern Status
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="updateStatusForm">
                    <div class="modal-body">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <input type="hidden" name="concern_id" id="updateConcernId">
                        
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select" required>
                                <option value="pending">Pending</option>
                                <option value="in_progress">In Progress</option>
                                <option value="resolved">Resolved</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Admin Response</label>
                            <textarea name="resolution_notes" class="form-control" rows="4" 
                                      placeholder="Provide a response or resolution notes..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function viewConcern(concernId) {
            fetch(`get_concern_details.php?id=${concernId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const concern = data.concern;
                        document.getElementById('concernDetails').innerHTML = `
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>Client Information</h6>
                                    <p><strong>Name:</strong> ${concern.client_name}</p>
                                    <p><strong>Email:</strong> ${concern.client_email}</p>
                                    <p><strong>Contact:</strong> ${concern.contact_number || 'Not provided'}</p>
                                </div>
                                <div class="col-md-6">
                                    <h6>Concern Information</h6>
                                    <p><strong>Type:</strong> ${concern.concern_type}</p>
                                    <p><strong>Urgency:</strong> <span class="badge bg-${getUrgencyClass(concern.urgency)}">${concern.urgency}</span></p>
                                    <p><strong>Status:</strong> <span class="badge bg-${getStatusClass(concern.status)}">${concern.status.replace('_', ' ')}</span></p>
                                    <p><strong>Location:</strong> ${concern.location_name || 'Not specified'}</p>
                                </div>
                            </div>
                            <hr>
                            <div class="mb-3">
                                <h6>Description</h6>
                                <p>${concern.description}</p>
                            </div>
                            ${concern.photo ? `
                            <div class="mb-3">
                                <h6>Attachment</h6>
                                <a href="uploads/concerns/${concern.photo}" target="_blank" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-file-earmark"></i> View Attachment
                                </a>
                            </div>
                            ` : ''}
                            ${concern.resolution_notes ? `
                            <div class="mb-3">
                                <h6>Resolution Notes</h6>
                                <p>${concern.resolution_notes}</p>
                            </div>
                            ` : ''}
                            <div class="row">
                                <div class="col-md-6">
                                    <small class="text-muted">Created: ${concern.created_at}</small>
                                </div>
                                <div class="col-md-6">
                                    <small class="text-muted">Updated: ${concern.updated_at || 'Not updated'}</small>
                                </div>
                            </div>
                        `;
                        
                        new bootstrap.Modal(document.getElementById('viewConcernModal')).show();
                    } else {
                        alert('Error loading concern details: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error loading concern details');
                });
        }

        function updateStatus(concernId, currentStatus) {
            document.getElementById('updateConcernId').value = concernId;
            document.querySelector('#updateStatusModal select[name="status"]').value = currentStatus;
            new bootstrap.Modal(document.getElementById('updateStatusModal')).show();
        }

        function getUrgencyClass(urgency) {
            switch(urgency) {
                case 'Critical': return 'danger';
                case 'High': return 'warning';
                case 'Medium': return 'info';
                case 'Low': return 'secondary';
                default: return 'secondary';
            }
        }

        function getStatusClass(status) {
            switch(status) {
                case 'pending': return 'warning';
                case 'in_progress': return 'info';
                case 'resolved': return 'success';
                default: return 'secondary';
            }
        }

        // Handle status update form submission
        document.getElementById('updateStatusForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch('update_concern.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Concern status updated successfully!');
                    location.reload();
                } else {
                    alert('Error updating concern: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error updating concern status');
            });
        });

        // Auto-refresh every 30 seconds
        setInterval(() => {
            location.reload();
        }, 30000);
    </script>
</body>
</html>
