<?php
require_once 'includes/auth_middleware.php';
require_once 'db.php';

// Initialize dashboard protection for BHW users
initDashboardProtection('bhw');

$bhw_id = $_SESSION['bhw_id'] ?? $_SESSION['user_id'];
$bhw_name = $_SESSION['bhw_name'] ?? $_SESSION['username'] ?? 'BHW User';
$bhw_username = $_SESSION['bhw_username'] ?? $_SESSION['username'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Request - BHW Dashboard</title>
    <?= getCacheControlMetaTags() ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --accent-color: #e74c3c;
            --success-color: #27ae60;
            --warning-color: #f39c12;
            --info-color: #17a2b8;
            --light-color: #ecf0f1;
            --dark-color: #2c3e50;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8f9fa;
        }

        .sidebar {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--dark-color) 100%);
            min-height: 100vh;
            color: white;
            transition: all 0.3s ease;
        }

        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar-header h4 {
            margin: 0;
            font-weight: 600;
        }

        .sidebar-menu {
            padding: 20px 0;
        }

        .sidebar-menu .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 12px 20px;
            border-radius: 0;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
        }

        .sidebar-menu .nav-link:hover,
        .sidebar-menu .nav-link.active {
            background-color: rgba(255, 255, 255, 0.1);
            color: white;
            transform: translateX(5px);
        }

        .sidebar-menu .nav-link i {
            width: 20px;
            text-align: center;
        }

        .main-content {
            padding: 20px;
        }

        .header {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--secondary-color) 0%, var(--info-color) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }

        @media (max-width: 768px) {
            .sidebar {
                position: fixed;
                left: -100%;
                z-index: 1000;
            }
            
            .sidebar.show {
                left: 0;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar">
                <div class="sidebar-header">
                    <h4><i class="fas fa-user-md me-2"></i>BHW Portal</h4>
                </div>
                
                <div class="sidebar-menu">
                    <nav class="nav flex-column">
                        <!-- Update Profile -->
                        <a class="nav-link" href="bhw_profile.php">
                            <i class="fas fa-user-edit"></i>
                            <span>Update Profile</span>
                        </a>
                        
                        <!-- Dashboard -->
                        <a class="nav-link" href="bhw_dashboard.php">
                            <i class="fas fa-tachometer-alt"></i>
                            <span>Dashboard</span>
                        </a>
                        
                        <!-- View Water Quality Status in Area -->
                        <a class="nav-link" href="bhw_water_status.php">
                            <i class="fas fa-tint"></i>
                            <span>View Water Quality Status in Area</span>
                        </a>
                        
                        <!-- View Sanitation Schedules -->
                        <a class="nav-link" href="bhw_sanitation_schedules.php">
                            <i class="fas fa-calendar-alt"></i>
                            <span>View Sanitation Schedules</span>
                        </a>
                        
                        <!-- Submit Request -->
                        <a class="nav-link active" href="bhw_submit_request.php">
                            <i class="fas fa-paper-plane"></i>
                            <span>Submit Request</span>
                        </a>
                        
                        <!-- Request for Water Testing -->
                        <a class="nav-link" href="bhw_water_testing_request.php">
                            <i class="fas fa-flask"></i>
                            <span>Request for Water Testing</span>
                        </a>
                        
                        <!-- Report Water-Related Concerns -->
                        <a class="nav-link" href="bhw_water_concerns.php">
                            <i class="fas fa-exclamation-triangle"></i>
                            <span>Report Water-Related Concerns</span>
                        </a>
                        
                        <!-- Notifications -->
                        <a class="nav-link" href="bhw_notifications.php">
                            <i class="fas fa-bell"></i>
                            <span>Notifications</span>
                        </a>
                        
                        <!-- Receive Confirmation of Schedule / Request Status -->
                        <a class="nav-link" href="bhw_confirmations.php">
                            <i class="fas fa-check-circle"></i>
                            <span>Receive Confirmation of Schedule / Request Status</span>
                        </a>
                        
                        <!-- Logout -->
                        <a class="nav-link" href="bhw_logout.php">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>Logout</span>
                        </a>
                    </nav>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 main-content">
                <!-- Header -->
                <div class="header">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <h2 class="mb-1">Submit Request</h2>
                            <p class="text-muted mb-0">Submit various requests to the administration</p>
                        </div>
                        <div class="col-md-6 text-end">
                            <div class="user-info">
                                <div class="user-avatar">
                                    <?php echo strtoupper(substr($bhw_name, 0, 1)); ?>
                                </div>
                                <div>
                                    <h6 class="mb-0"><?php echo htmlspecialchars($bhw_name); ?></h6>
                                    <small class="text-muted">Barangay Health Worker</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Content -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Request Options</h5>
                                <p class="card-text">Choose the type of request you want to submit:</p>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <div class="card">
                                            <div class="card-body text-center">
                                                <i class="fas fa-flask fa-3x text-primary mb-3"></i>
                                                <h5>Water Testing Request</h5>
                                                <p>Request water quality testing for your area</p>
                                                <a href="bhw_water_testing_request.php" class="btn btn-primary">Submit Request</a>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <div class="card">
                                            <div class="card-body text-center">
                                                <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                                                <h5>Report Concerns</h5>
                                                <p>Report water-related concerns or issues</p>
                                                <a href="bhw_water_concerns.php" class="btn btn-warning">Report Issue</a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

