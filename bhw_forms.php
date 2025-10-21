<?php
require_once 'includes/auth_middleware.php';
require_once 'db.php';

// Initialize dashboard protection for BHW users
initDashboardProtection('bhw');

$bhw_id = $_SESSION['bhw_id'] ?? $_SESSION['user_id'];
$bhw_name = $_SESSION['bhw_name'] ?? $_SESSION['username'] ?? 'BHW User';
$bhw_username = $_SESSION['bhw_username'] ?? $_SESSION['username'] ?? 'bhw';

// Handle form status updates
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $form_id = $_POST['form_id'];
    $new_status = $_POST['status'];
    $success_message = "Form status updated successfully!";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Assigned Forms - BHW Dashboard</title>
    <?= getCacheControlMetaTags() ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        @import url('https://fonts.googleapis.com/css?family=Poppins:400,500,600,700,800,900');

        body {
            font-family: 'Inter', sans-serif;
            background: #f8f9fa;
        }

        .sidebar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }

        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 20px;
            margin: 5px 0;
            border-radius: 10px;
            transition: all 0.3s ease;
        }

        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            color: #fff;
            background: rgba(255,255,255,0.1);
            transform: translateX(5px);
        }

        .sidebar .nav-link i {
            width: 20px;
            margin-right: 10px;
        }

        .main-content {
            padding: 20px;
        }

        .header {
            background: #fff;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .form-card {
            background: #fff;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }

        .form-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-in-progress {
            background: #d1ecf1;
            color: #0c5460;
        }

        .status-completed {
            background: #d4edda;
            color: #155724;
        }

        .status-overdue {
            background: #f8d7da;
            color: #721c24;
        }

        .priority-high {
            border-left: 4px solid #dc3545;
        }

        .priority-medium {
            border-left: 4px solid #ffc107;
        }

        .priority-low {
            border-left: 4px solid #28a745;
        }

        .filter-section {
            background: #fff;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .user-profile {
            background: rgba(255,255,255,0.1);
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .logout-btn {
            background: rgba(220, 53, 69, 0.8);
            color: #fff;
            border: none;
            border-radius: 10px;
            padding: 10px 20px;
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            background: #dc3545;
            color: #fff;
        }

        .btn-action {
            border-radius: 8px;
            padding: 8px 16px;
            font-size: 12px;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 px-0">
                <div class="sidebar p-3">
                    <!-- User Profile -->
                    <div class="user-profile text-center">
                        <div class="d-flex justify-content-center">
                            <i class="fas fa-user-md fa-2x text-white"></i>
                        </div>
                        <h6 class="text-white mb-1"><?php echo $bhw_name; ?></h6>
                        <small class="text-white-50">Barangay Health Worker</small>
                    </div>

                    <!-- Navigation -->
                    <nav class="nav flex-column">
                        <!-- Update Profile -->
                        <a class="nav-link" href="bhw_profile.php">
                            <i class="fas fa-user-edit"></i> Update Profile
                        </a>
                        
                        <!-- Dashboard -->
                        <a class="nav-link" href="bhw_dashboard.php">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                        
                        <!-- View Water Quality Status in Area -->
                        <a class="nav-link" href="bhw_water_status.php">
                            <i class="fas fa-tint"></i> View Water Quality Status in Area
                        </a>
                        
                        <!-- View Sanitation Schedules -->
                        <a class="nav-link" href="bhw_sanitation_schedules.php">
                            <i class="fas fa-calendar-alt"></i> View Sanitation Schedules
                        </a>
                        
                        <!-- Submit Request -->
                        <a class="nav-link" href="bhw_submit_request.php">
                            <i class="fas fa-paper-plane"></i> Submit Request
                        </a>
                        
                        <!-- Request for Water Testing -->
                        <a class="nav-link" href="bhw_water_testing_request.php">
                            <i class="fas fa-flask"></i> Request for Water Testing
                        </a>
                        
                        <!-- Report Water-Related Concerns -->
                        <a class="nav-link" href="bhw_water_concerns.php">
                            <i class="fas fa-exclamation-triangle"></i> Report Water-Related Concerns
                        </a>
                        
                        <!-- Notifications -->
                        <a class="nav-link position-relative" href="bhw_notifications.php">
                            <i class="fas fa-bell"></i> Notifications
                            <span class="notification-badge">3</span>
                        </a>
                        
                        <!-- Receive Confirmation of Schedule / Request Status -->
                        <a class="nav-link" href="bhw_confirmations.php">
                            <i class="fas fa-check-circle"></i> Receive Confirmation of Schedule / Request Status
                        </a>
                        
                        <!-- Logout -->
                        <a class="nav-link" href="bhw_logout.php">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </nav>

                    <!-- Logout -->
                    <div class="mt-auto pt-3">
                        <a href="bhw_logout.php" class="logout-btn w-100 text-center d-block">
                            <i class="fas fa-sign-out-alt me-2"></i>Logout
                        </a>
                    </div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10">
                <div class="main-content">
                    <!-- Header -->
                    <div class="header">
                        <div class="row align-items-center">
                            <div class="col-md-6">
                                <h2 class="mb-0">Manage Assigned Forms</h2>
                                <p class="text-muted mb-0">View and manage your assigned forms</p>
                            </div>
                            <div class="col-md-6 text-end">
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addFormModal">
                                    <i class="fas fa-plus me-2"></i>Add New Form
                                </button>
                            </div>
                        </div>
                    </div>

                    <?php if (isset($success_message)): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Filter Section -->
                    <div class="filter-section">
                        <div class="row">
                            <div class="col-md-3">
                                <label class="form-label">Status</label>
                                <select class="form-select" id="statusFilter">
                                    <option value="">All Status</option>
                                    <option value="pending">Pending</option>
                                    <option value="in-progress">In Progress</option>
                                    <option value="completed">Completed</option>
                                    <option value="overdue">Overdue</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Priority</label>
                                <select class="form-select" id="priorityFilter">
                                    <option value="">All Priority</option>
                                    <option value="high">High</option>
                                    <option value="medium">Medium</option>
                                    <option value="low">Low</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Form Type</label>
                                <select class="form-select" id="typeFilter">
                                    <option value="">All Types</option>
                                    <option value="household">Household Survey</option>
                                    <option value="water-quality">Water Quality Test</option>
                                    <option value="sanitation">Sanitation Check</option>
                                    <option value="health">Health Assessment</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Search</label>
                                <input type="text" class="form-control" id="searchInput" placeholder="Search forms...">
                            </div>
                        </div>
                    </div>

                    <!-- Forms List -->
                    <div class="row">
                        <!-- Form 1 -->
                        <div class="col-md-6 col-lg-4 mb-3">
                            <div class="form-card priority-high">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <h6 class="mb-1">Household Survey #123</h6>
                                        <small class="text-muted">Brgy. San Antonio</small>
                                    </div>
                                    <span class="status-badge status-pending">Pending</span>
                                </div>
                                <p class="text-muted small mb-3">Complete household survey for family of 5 members. Check water source and sanitation facilities.</p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted">Due: March 25, 2024</small>
                                    <div>
                                        <button class="btn btn-sm btn-outline-primary btn-action" onclick="viewForm(1)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-success btn-action" onclick="startForm(1)">
                                            <i class="fas fa-play"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Form 2 -->
                        <div class="col-md-6 col-lg-4 mb-3">
                            <div class="form-card priority-medium">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <h6 class="mb-1">Water Quality Test #456</h6>
                                        <small class="text-muted">Brgy. San Jose</small>
                                    </div>
                                    <span class="status-badge status-in-progress">In Progress</span>
                                </div>
                                <p class="text-muted small mb-3">Test water quality from deep well. Check pH levels, turbidity, and bacterial content.</p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted">Due: March 28, 2024</small>
                                    <div>
                                        <button class="btn btn-sm btn-outline-primary btn-action" onclick="viewForm(2)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-warning btn-action" onclick="editForm(2)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Form 3 -->
                        <div class="col-md-6 col-lg-4 mb-3">
                            <div class="form-card priority-low">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <h6 class="mb-1">Sanitation Check #789</h6>
                                        <small class="text-muted">Brgy. San Pedro</small>
                                    </div>
                                    <span class="status-badge status-completed">Completed</span>
                                </div>
                                <p class="text-muted small mb-3">Inspect toilet facilities and waste disposal methods. Document findings.</p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-success">Completed: March 20, 2024</small>
                                    <div>
                                        <button class="btn btn-sm btn-outline-primary btn-action" onclick="viewForm(3)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-info btn-action" onclick="downloadForm(3)">
                                            <i class="fas fa-download"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Form 4 -->
                        <div class="col-md-6 col-lg-4 mb-3">
                            <div class="form-card priority-high">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <h6 class="mb-1">Health Assessment #101</h6>
                                        <small class="text-muted">Brgy. San Miguel</small>
                                    </div>
                                    <span class="status-badge status-overdue">Overdue</span>
                                </div>
                                <p class="text-muted small mb-3">Assess health conditions related to water and sanitation. Check for waterborne diseases.</p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-danger">Overdue: March 15, 2024</small>
                                    <div>
                                        <button class="btn btn-sm btn-outline-primary btn-action" onclick="viewForm(4)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-danger btn-action" onclick="markUrgent(4)">
                                            <i class="fas fa-exclamation"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Form 5 -->
                        <div class="col-md-6 col-lg-4 mb-3">
                            <div class="form-card priority-medium">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <h6 class="mb-1">Water Source Mapping #202</h6>
                                        <small class="text-muted">Brgy. San Isidro</small>
                                    </div>
                                    <span class="status-badge status-pending">Pending</span>
                                </div>
                                <p class="text-muted small mb-3">Map all water sources in the barangay. Document location and accessibility.</p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted">Due: April 5, 2024</small>
                                    <div>
                                        <button class="btn btn-sm btn-outline-primary btn-action" onclick="viewForm(5)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-success btn-action" onclick="startForm(5)">
                                            <i class="fas fa-play"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Form 6 -->
                        <div class="col-md-6 col-lg-4 mb-3">
                            <div class="form-card priority-low">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <h6 class="mb-1">Community Feedback #303</h6>
                                        <small class="text-muted">Brgy. San Lorenzo</small>
                                    </div>
                                    <span class="status-badge status-in-progress">In Progress</span>
                                </div>
                                <p class="text-muted small mb-3">Collect community feedback on water and sanitation services. Conduct interviews.</p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted">Due: April 10, 2024</small>
                                    <div>
                                        <button class="btn btn-sm btn-outline-primary btn-action" onclick="viewForm(6)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-warning btn-action" onclick="editForm(6)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Form Modal -->
    <div class="modal fade" id="addFormModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Form</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form>
                        <div class="mb-3">
                            <label class="form-label">Form Type</label>
                            <select class="form-select" required>
                                <option value="">Select Form Type</option>
                                <option value="household">Household Survey</option>
                                <option value="water-quality">Water Quality Test</option>
                                <option value="sanitation">Sanitation Check</option>
                                <option value="health">Health Assessment</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Location</label>
                            <input type="text" class="form-control" placeholder="Enter location" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Priority</label>
                            <select class="form-select" required>
                                <option value="">Select Priority</option>
                                <option value="high">High</option>
                                <option value="medium">Medium</option>
                                <option value="low">Low</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Due Date</label>
                            <input type="date" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" rows="3" placeholder="Enter form description"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary">Add Form</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <script>
        // Form action functions
        function viewForm(id) {
            alert('Viewing form #' + id);
        }

        function startForm(id) {
            alert('Starting form #' + id);
        }

        function editForm(id) {
            alert('Editing form #' + id);
        }

        function downloadForm(id) {
            alert('Downloading form #' + id);
        }

        function markUrgent(id) {
            alert('Marking form #' + id + ' as urgent');
        }

        // Filter functionality
        $(document).ready(function() {
            $('#statusFilter, #priorityFilter, #typeFilter').change(function() {
                // Add filter logic here
                console.log('Filter changed');
            });

            $('#searchInput').keyup(function() {
                // Add search logic here
                console.log('Searching for: ' + $(this).val());
            });
        });
    </script>
</body>
</html>
