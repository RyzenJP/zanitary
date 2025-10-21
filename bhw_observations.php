<?php
require_once 'includes/auth_middleware.php';
require_once 'db.php';

// Initialize dashboard protection for BHW users
initDashboardProtection('bhw');

$bhw_id = $_SESSION['bhw_id'] ?? $_SESSION['user_id'];
$bhw_name = $_SESSION['bhw_name'] ?? $_SESSION['username'] ?? 'BHW User';
$bhw_username = $_SESSION['bhw_username'] ?? $_SESSION['username'] ?? 'bhw';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_observation'])) {
    $success_message = "Observation submitted successfully!";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Add Basic Observations - BHW Dashboard</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    
    <style>
        @import url('https://fonts.googleapis.com/css?family=Poppins:400,500,600,700,800,900');

        body {
            font-family: 'Poppins', sans-serif;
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

        .observation-card {
            background: #fff;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }

        .observation-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }

        .observation-type {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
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

        .form-section {
            background: #fff;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            border: none;
            border-radius: 10px;
            padding: 12px 30px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-submit:hover {
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .observation-item {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            border-left: 4px solid #667eea;
        }

        .observation-item.urgent {
            border-left-color: #dc3545;
            background: #fff5f5;
        }

        .observation-item.normal {
            border-left-color: #28a745;
            background: #f8fff9;
        }

        .observation-item.warning {
            border-left-color: #ffc107;
            background: #fffbf0;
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
                                <h2 class="mb-0">Add Basic Observations</h2>
                                <p class="text-muted mb-0">Record and manage field observations</p>
                            </div>
                            <div class="col-md-6 text-end">
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addObservationModal">
                                    <i class="fas fa-plus me-2"></i>Add Observation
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

                    <!-- Observation Form -->
                    <div class="form-section">
                        <h5 class="mb-4"><i class="fas fa-eye me-2"></i>Add Basic Observation</h5>
                        
                        <form method="POST" action="">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Location/Area</label>
                                        <input type="text" class="form-control" name="location" placeholder="Enter location or area" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Observation Type</label>
                                        <select class="form-select" name="observation_type" required>
                                            <option value="">Select observation type</option>
                                            <option value="water_source">Water Source</option>
                                            <option value="sanitation">Sanitation</option>
                                            <option value="environmental">Environmental</option>
                                            <option value="health">Health Related</option>
                                            <option value="infrastructure">Infrastructure</option>
                                            <option value="community">Community</option>
                                            <option value="other">Other</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Date of Observation</label>
                                        <input type="date" class="form-control" name="observation_date" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Time of Observation</label>
                                        <input type="time" class="form-control" name="observation_time" required>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Observation Title</label>
                                <input type="text" class="form-control" name="observation_title" placeholder="Brief title for the observation" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Detailed Description</label>
                                <textarea class="form-control" name="description" rows="4" placeholder="Provide detailed description of what you observed" required></textarea>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Priority Level</label>
                                        <select class="form-select" name="priority" required>
                                            <option value="">Select priority</option>
                                            <option value="low">Low</option>
                                            <option value="medium">Medium</option>
                                            <option value="high">High</option>
                                            <option value="urgent">Urgent</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Weather Conditions</label>
                                        <select class="form-select" name="weather">
                                            <option value="">Select weather</option>
                                            <option value="sunny">Sunny</option>
                                            <option value="cloudy">Cloudy</option>
                                            <option value="rainy">Rainy</option>
                                            <option value="stormy">Stormy</option>
                                            <option value="dry">Dry</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Specific Issues Found</label>
                                <textarea class="form-control" name="issues_found" rows="3" placeholder="List any specific issues or problems observed"></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Recommendations</label>
                                <textarea class="form-control" name="recommendations" rows="3" placeholder="Provide recommendations based on your observation"></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Action Required</label>
                                <select class="form-select" name="action_required">
                                    <option value="">Select action</option>
                                    <option value="immediate">Immediate Action</option>
                                    <option value="short_term">Short Term</option>
                                    <option value="long_term">Long Term</option>
                                    <option value="monitoring">Monitoring Required</option>
                                    <option value="none">No Action Required</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Additional Notes</label>
                                <textarea class="form-control" name="additional_notes" rows="3" placeholder="Any additional notes or observations"></textarea>
                            </div>

                            <div class="text-end">
                                <button type="submit" name="submit_observation" class="btn btn-submit">
                                    <i class="fas fa-save me-2"></i>Submit Observation
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Recent Observations -->
                    <div class="observation-card">
                        <h5 class="mb-4"><i class="fas fa-history me-2"></i>Recent Observations</h5>
                        
                        <div class="observation-item urgent">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <h6 class="mb-1">Contaminated Water Source</h6>
                                    <small class="text-muted">Brgy. San Antonio - Deep Well #3</small>
                                </div>
                                <span class="observation-type">Water Source</span>
                            </div>
                            <p class="text-muted small mb-2">Observed unusual color and odor in deep well water. Possible contamination from nearby septic tank.</p>
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-danger">Priority: Urgent</small>
                                <small class="text-muted">March 25, 2024 - 2:30 PM</small>
                            </div>
                            <div class="mt-2">
                                <span class="badge bg-danger">Immediate Action</span>
                                <span class="badge bg-warning">Follow-up Required</span>
                            </div>
                        </div>

                        <div class="observation-item normal">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <h6 class="mb-1">Improved Sanitation Facilities</h6>
                                    <small class="text-muted">Brgy. San Jose - Community Center</small>
                                </div>
                                <span class="observation-type">Sanitation</span>
                            </div>
                            <p class="text-muted small mb-2">New toilet facilities installed and properly maintained. Good hygiene practices observed.</p>
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-success">Priority: Low</small>
                                <small class="text-muted">March 23, 2024 - 10:15 AM</small>
                            </div>
                            <div class="mt-2">
                                <span class="badge bg-success">No Action Required</span>
                                <span class="badge bg-info">Positive Observation</span>
                            </div>
                        </div>

                        <div class="observation-item warning">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <h6 class="mb-1">Drainage System Issue</h6>
                                    <small class="text-muted">Brgy. San Pedro - Main Street</small>
                                </div>
                                <span class="observation-type">Infrastructure</span>
                            </div>
                            <p class="text-muted small mb-2">Clogged drainage causing water accumulation. Potential breeding ground for mosquitoes.</p>
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-warning">Priority: Medium</small>
                                <small class="text-muted">March 20, 2024 - 3:45 PM</small>
                            </div>
                            <div class="mt-2">
                                <span class="badge bg-primary">Short Term</span>
                                <span class="badge bg-info">Monitoring Required</span>
                            </div>
                        </div>

                        <div class="observation-item normal">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <h6 class="mb-1">Community Health Awareness</h6>
                                    <small class="text-muted">Brgy. San Miguel - Health Center</small>
                                </div>
                                <span class="observation-type">Community</span>
                            </div>
                            <p class="text-muted small mb-2">Good attendance at health awareness session. Community showing interest in water safety.</p>
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-success">Priority: Low</small>
                                <small class="text-muted">March 18, 2024 - 9:00 AM</small>
                            </div>
                            <div class="mt-2">
                                <span class="badge bg-success">No Action Required</span>
                                <span class="badge bg-info">Positive Observation</span>
                            </div>
                        </div>

                        <div class="observation-item urgent">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <h6 class="mb-1">Illegal Waste Disposal</h6>
                                    <small class="text-muted">Brgy. San Isidro - River Bank</small>
                                </div>
                                <span class="observation-type">Environmental</span>
                            </div>
                            <p class="text-muted small mb-2">Observed illegal dumping of waste near river bank. Potential water contamination risk.</p>
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-danger">Priority: High</small>
                                <small class="text-muted">March 15, 2024 - 4:20 PM</small>
                            </div>
                            <div class="mt-2">
                                <span class="badge bg-danger">Immediate Action</span>
                                <span class="badge bg-warning">Follow-up Required</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Observation Modal -->
    <div class="modal fade" id="addObservationModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Observation</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Location</label>
                                    <input type="text" class="form-control" placeholder="Enter location" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Observation Type</label>
                                    <select class="form-select" required>
                                        <option value="">Select type</option>
                                        <option value="water_source">Water Source</option>
                                        <option value="sanitation">Sanitation</option>
                                        <option value="environmental">Environmental</option>
                                        <option value="health">Health Related</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" rows="3" placeholder="Brief description of the observation"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Priority</label>
                            <select class="form-select" required>
                                <option value="">Select priority</option>
                                <option value="low">Low</option>
                                <option value="medium">Medium</option>
                                <option value="high">High</option>
                                <option value="urgent">Urgent</option>
                            </select>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary">Add Observation</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</body>
</html>
