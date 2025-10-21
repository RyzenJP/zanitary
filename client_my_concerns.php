<?php
session_start();
require_once 'db.php';

// Check if user is logged in
if (!isset($_SESSION['client_id'])) {
    header("Location: login.php");
    exit();
}

$client_id = $_SESSION['client_id'];

// Get client's concerns
$sql = "SELECT cc.*, l.location_name, 
               DATE_FORMAT(cc.created_at, '%M %d, %Y %h:%i %p') as formatted_created,
               DATE_FORMAT(cc.updated_at, '%M %d, %Y %h:%i %p') as formatted_updated
        FROM client_concerns cc
        LEFT JOIN location l ON cc.location_id = l.location_id
        WHERE cc.client_id = ?
        ORDER BY cc.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $client_id);
$stmt->execute();
$concerns = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get statistics
$stats_sql = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
    SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved
FROM client_concerns WHERE client_id = ?";
$stats_stmt = $conn->prepare($stats_sql);
$stats_stmt->bind_param("i", $client_id);
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();
$stats_stmt->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Concerns - Client Dashboard</title>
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
            max-width: 1200px;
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
        .concern-card {
            border-radius: 15px;
            border: none;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
            margin-bottom: 1rem;
        }
        .concern-card:hover {
            transform: translateY(-2px);
        }
        .badge {
            font-size: 0.75rem;
            padding: 0.5em 0.75em;
        }
        .status-timeline {
            position: relative;
            padding-left: 30px;
        }
        .status-timeline::before {
            content: '';
            position: absolute;
            left: 15px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #e9ecef;
        }
        .status-item {
            position: relative;
            margin-bottom: 1rem;
        }
        .status-item::before {
            content: '';
            position: absolute;
            left: -22px;
            top: 5px;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #667eea;
        }
        .status-item.active::before {
            background: #28a745;
        }
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #6c757d;
        }
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="main-container p-4">
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="text-primary mb-1">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        My Concerns
                    </h2>
                    <p class="text-muted mb-0">Track the status of your submitted concerns</p>
                </div>
                <div>
                    <a href="client_concern.php" class="btn btn-primary me-2">
                        <i class="bi bi-plus-circle"></i> Submit New Concern
                    </a>
                    <a href="client_dashboard_main.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Back to Dashboard
                    </a>
                </div>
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
                            <i class="bi bi-check-circle fs-1 mb-2"></i>
                            <h4 class="mb-1"><?= $stats['resolved'] ?></h4>
                            <p class="mb-0">Resolved</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Concerns List -->
            <?php if (empty($concerns)): ?>
                <div class="card concern-card">
                    <div class="card-body empty-state">
                        <i class="bi bi-inbox"></i>
                        <h4>No Concerns Yet</h4>
                        <p class="text-muted">You haven't submitted any concerns yet. Click the button below to submit your first concern.</p>
                        <a href="client_concern.php" class="btn btn-primary">
                            <i class="bi bi-plus-circle"></i> Submit Your First Concern
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($concerns as $concern): ?>
                    <div class="card concern-card">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-8">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <div>
                                            <h5 class="card-title mb-1">
                                                <i class="bi bi-exclamation-triangle"></i>
                                                <?= htmlspecialchars($concern['concern_type']) ?>
                                            </h5>
                                            <p class="text-muted mb-0">
                                                Submitted on <?= $concern['formatted_created'] ?>
                                            </p>
                                        </div>
                                        <div class="text-end">
                                            <?php
                                            $urgency_class = match($concern['urgency']) {
                                                'Critical' => 'bg-danger',
                                                'High' => 'bg-warning',
                                                'Medium' => 'bg-info',
                                                'Low' => 'bg-secondary',
                                                default => 'bg-secondary'
                                            };
                                            
                                            $status_class = match($concern['status']) {
                                                'pending' => 'bg-warning',
                                                'in_progress' => 'bg-info',
                                                'resolved' => 'bg-success',
                                                default => 'bg-secondary'
                                            };
                                            ?>
                                            <span class="badge <?= $urgency_class ?> me-2"><?= $concern['urgency'] ?></span>
                                            <span class="badge <?= $status_class ?>"><?= ucfirst(str_replace('_', ' ', $concern['status'])) ?></span>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <strong>Description:</strong>
                                        <p class="mb-2"><?= nl2br(htmlspecialchars($concern['description'])) ?></p>
                                    </div>
                                    
                                    <?php if ($concern['location_name']): ?>
                                        <div class="mb-3">
                                            <strong>Location:</strong> <?= htmlspecialchars($concern['location_name']) ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($concern['photo']): ?>
                                        <div class="mb-3">
                                            <strong>Attachment:</strong>
                                            <a href="uploads/concerns/<?= $concern['photo'] ?>" target="_blank" class="btn btn-sm btn-outline-primary ms-2">
                                                <i class="bi bi-file-earmark"></i> View Attachment
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($concern['resolution_notes']): ?>
                                        <div class="mb-3">
                                            <strong>Admin Response:</strong>
                                            <div class="alert alert-info mt-2">
                                                <i class="bi bi-chat-dots"></i>
                                                <?= nl2br(htmlspecialchars($concern['resolution_notes'])) ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="status-timeline">
                                        <h6 class="mb-3">Status Timeline</h6>
                                        
                                        <div class="status-item active">
                                            <div class="small">
                                                <strong>Submitted</strong>
                                                <br>
                                                <span class="text-muted"><?= $concern['formatted_created'] ?></span>
                                            </div>
                                        </div>
                                        
                                        <?php if ($concern['status'] !== 'pending'): ?>
                                            <div class="status-item active">
                                                <div class="small">
                                                    <strong>In Progress</strong>
                                                    <br>
                                                    <span class="text-muted">Processing your concern</span>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($concern['status'] === 'resolved'): ?>
                                            <div class="status-item active">
                                                <div class="small">
                                                    <strong>Resolved</strong>
                                                    <br>
                                                    <span class="text-muted"><?= $concern['formatted_updated'] ?></span>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <?php if ($concern['status'] === 'resolved'): ?>
                                <div class="mt-3 pt-3 border-top">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <small class="text-muted">
                                            <i class="bi bi-check-circle text-success"></i>
                                            This concern has been resolved
                                        </small>
                                        <button type="button" class="btn btn-sm btn-outline-primary" 
                                                onclick="submitFollowUp(<?= $concern['id'] ?>)">
                                            <i class="bi bi-plus-circle"></i> Submit Follow-up
                                        </button>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Follow-up Modal -->
    <div class="modal fade" id="followUpModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-plus-circle"></i> Submit Follow-up Concern
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="followUpForm" method="POST" action="client_concern.php">
                    <div class="modal-body">
                        <input type="hidden" name="follow_up_to" id="followUpTo">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i>
                            This will be submitted as a new concern related to your previous issue.
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Concern Type</label>
                            <select name="concern_type" class="form-select" required>
                                <option value="">Select Concern Type</option>
                                <option value="Follow-up">Follow-up to Previous Issue</option>
                                <option value="Water Quality">Water Quality Issue</option>
                                <option value="Sanitation">Sanitation Problem</option>
                                <option value="Infrastructure">Infrastructure Damage</option>
                                <option value="Service Complaint">Service Complaint</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="4" 
                                      placeholder="Describe your follow-up concern..." required></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Urgency Level</label>
                            <select name="urgency_level" class="form-select" required>
                                <option value="">Select Urgency</option>
                                <option value="Low">Low - Can wait</option>
                                <option value="Medium">Medium - Standard priority</option>
                                <option value="High">High - Needs attention soon</option>
                                <option value="Critical">Critical - Emergency</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Submit Follow-up</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function submitFollowUp(concernId) {
            document.getElementById('followUpTo').value = concernId;
            new bootstrap.Modal(document.getElementById('followUpModal')).show();
        }

        // Auto-refresh every 60 seconds to check for updates
        setInterval(() => {
            location.reload();
        }, 60000);
    </script>
</body>
</html>
