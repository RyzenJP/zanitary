<?php
session_start();
require_once 'db.php';

// Check if user is logged in and has BHW role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'bhw') {
    header("Location: bhw_login.php");
    exit();
}

$bhw_id = $_SESSION['user_id'];
$bhw_name = $_SESSION['name'] ?? $_SESSION['username'] ?? 'BHW User';
$bhw_username = $_SESSION['username'] ?? '';
$bhw_email = $_SESSION['email'] ?? '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_water_quality'])) {
    $success_message = "Water quality information submitted successfully!";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Submit Water Quality Info - BHW Dashboard</title>
    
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

        .quality-card {
            background: #fff;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }

        .quality-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }

        .quality-indicator {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 10px;
        }

        .quality-excellent {
            background: #28a745;
        }

        .quality-good {
            background: #17a2b8;
        }

        .quality-fair {
            background: #ffc107;
        }

        .quality-poor {
            background: #dc3545;
        }

        .test-result {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
        }

        .parameter-value {
            font-size: 24px;
            font-weight: 700;
            color: #667eea;
        }

        .parameter-label {
            font-size: 14px;
            color: #6c757d;
            text-transform: uppercase;
            letter-spacing: 1px;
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
                                                    <h2 class="mb-0">Submit Water Quality Info</h2>
                    <p class="text-muted mb-0">Submit water quality test results and observations</p>
                            </div>
                            <div class="col-md-6 text-end">
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTestModal">
                                    <i class="fas fa-plus me-2"></i>Add New Test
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

                    <!-- Water Quality Form -->
                    <div class="form-section">
                        <h5 class="mb-4"><i class="fas fa-tint me-2"></i>Submit Water Quality Information</h5>
                        
                        <form method="POST" action="">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Location/Barangay</label>
                                        <input type="text" class="form-control" name="location" placeholder="Enter location" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Water Source Type</label>
                                        <select class="form-select" name="water_source" required>
                                            <option value="">Select water source</option>
                                            <option value="deep_well">Deep Well</option>
                                            <option value="shallow_well">Shallow Well</option>
                                            <option value="spring">Spring</option>
                                            <option value="river">River</option>
                                            <option value="municipal">Municipal Water</option>
                                            <option value="rainwater">Rainwater Collection</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Test Date</label>
                                        <input type="date" class="form-control" name="test_date" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Test Time</label>
                                        <input type="time" class="form-control" name="test_time" required>
                                    </div>
                                </div>
                            </div>

                            <hr class="my-4">

                            <h6 class="mb-3">Water Quality Parameters</h6>
                            
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="mb-3">
                                        <label class="form-label">pH Level</label>
                                        <input type="number" class="form-control" name="ph_level" step="0.1" min="0" max="14" placeholder="0.0 - 14.0">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="mb-3">
                                        <label class="form-label">Turbidity (NTU)</label>
                                        <input type="number" class="form-control" name="turbidity" step="0.1" min="0" placeholder="0.0">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="mb-3">
                                        <label class="form-label">Temperature (°C)</label>
                                        <input type="number" class="form-control" name="temperature" step="0.1" placeholder="0.0">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="mb-3">
                                        <label class="form-label">Dissolved Oxygen (mg/L)</label>
                                        <input type="number" class="form-control" name="dissolved_oxygen" step="0.1" min="0" placeholder="0.0">
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-3">
                                    <div class="mb-3">
                                        <label class="form-label">Total Coliform (CFU/100ml)</label>
                                        <input type="number" class="form-control" name="total_coliform" min="0" placeholder="0">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="mb-3">
                                        <label class="form-label">Fecal Coliform (CFU/100ml)</label>
                                        <input type="number" class="form-control" name="fecal_coliform" min="0" placeholder="0">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="mb-3">
                                        <label class="form-label">Chlorine Residual (mg/L)</label>
                                        <input type="number" class="form-control" name="chlorine_residual" step="0.01" min="0" placeholder="0.00">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="mb-3">
                                        <label class="form-label">Conductivity (µS/cm)</label>
                                        <input type="number" class="form-control" name="conductivity" min="0" placeholder="0">
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Visual Observations</label>
                                <textarea class="form-control" name="visual_observations" rows="3" placeholder="Describe the visual appearance of the water (color, clarity, odor, etc.)"></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Overall Water Quality Assessment</label>
                                <select class="form-select" name="quality_assessment" required>
                                    <option value="">Select assessment</option>
                                    <option value="excellent">Excellent - Safe for drinking</option>
                                    <option value="good">Good - Safe with treatment</option>
                                    <option value="fair">Fair - Requires treatment</option>
                                    <option value="poor">Poor - Not safe for drinking</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Recommendations</label>
                                <textarea class="form-control" name="recommendations" rows="3" placeholder="Enter recommendations for water treatment or improvement"></textarea>
                            </div>

                            <div class="text-end">
                                <button type="submit" name="submit_water_quality" class="btn btn-submit">
                                    <i class="fas fa-save me-2"></i>Submit Water Quality Data
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Recent Test Results -->
                    <div class="quality-card">
                        <h5 class="mb-4"><i class="fas fa-history me-2"></i>Recent Test Results</h5>
                        
                        <div class="row">
                            <!-- Test Result 1 -->
                            <div class="col-md-6 mb-3">
                                <div class="test-result">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <div>
                                            <h6 class="mb-1">Brgy. San Antonio - Deep Well</h6>
                                            <small class="text-muted">Tested: March 22, 2024</small>
                                        </div>
                                        <span class="quality-indicator quality-good"></span>
                                    </div>
                                    <div class="row text-center">
                                        <div class="col-3">
                                            <div class="parameter-value">7.2</div>
                                            <div class="parameter-label">pH</div>
                                        </div>
                                        <div class="col-3">
                                            <div class="parameter-value">2.1</div>
                                            <div class="parameter-label">Turbidity</div>
                                        </div>
                                        <div class="col-3">
                                            <div class="parameter-value">25</div>
                                            <div class="parameter-label">Temp °C</div>
                                        </div>
                                        <div class="col-3">
                                            <div class="parameter-value">8.5</div>
                                            <div class="parameter-label">DO mg/L</div>
                                        </div>
                                    </div>
                                    <div class="mt-3">
                                        <small class="text-success">Assessment: Good - Safe with treatment</small>
                                    </div>
                                </div>
                            </div>

                            <!-- Test Result 2 -->
                            <div class="col-md-6 mb-3">
                                <div class="test-result">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <div>
                                            <h6 class="mb-1">Brgy. San Jose - Spring</h6>
                                            <small class="text-muted">Tested: March 20, 2024</small>
                                        </div>
                                        <span class="quality-indicator quality-excellent"></span>
                                    </div>
                                    <div class="row text-center">
                                        <div class="col-3">
                                            <div class="parameter-value">6.8</div>
                                            <div class="parameter-label">pH</div>
                                        </div>
                                        <div class="col-3">
                                            <div class="parameter-value">0.5</div>
                                            <div class="parameter-label">Turbidity</div>
                                        </div>
                                        <div class="col-3">
                                            <div class="parameter-value">22</div>
                                            <div class="parameter-label">Temp °C</div>
                                        </div>
                                        <div class="col-3">
                                            <div class="parameter-value">9.2</div>
                                            <div class="parameter-label">DO mg/L</div>
                                        </div>
                                    </div>
                                    <div class="mt-3">
                                        <small class="text-success">Assessment: Excellent - Safe for drinking</small>
                                    </div>
                                </div>
                            </div>

                            <!-- Test Result 3 -->
                            <div class="col-md-6 mb-3">
                                <div class="test-result">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <div>
                                            <h6 class="mb-1">Brgy. San Pedro - River</h6>
                                            <small class="text-muted">Tested: March 18, 2024</small>
                                        </div>
                                        <span class="quality-indicator quality-poor"></span>
                                    </div>
                                    <div class="row text-center">
                                        <div class="col-3">
                                            <div class="parameter-value">8.5</div>
                                            <div class="parameter-label">pH</div>
                                        </div>
                                        <div class="col-3">
                                            <div class="parameter-value">15.2</div>
                                            <div class="parameter-label">Turbidity</div>
                                        </div>
                                        <div class="col-3">
                                            <div class="parameter-value">28</div>
                                            <div class="parameter-label">Temp °C</div>
                                        </div>
                                        <div class="col-3">
                                            <div class="parameter-value">3.1</div>
                                            <div class="parameter-label">DO mg/L</div>
                                        </div>
                                    </div>
                                    <div class="mt-3">
                                        <small class="text-danger">Assessment: Poor - Not safe for drinking</small>
                                    </div>
                                </div>
                            </div>

                            <!-- Test Result 4 -->
                            <div class="col-md-6 mb-3">
                                <div class="test-result">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <div>
                                            <h6 class="mb-1">Brgy. San Miguel - Municipal</h6>
                                            <small class="text-muted">Tested: March 15, 2024</small>
                                        </div>
                                        <span class="quality-indicator quality-fair"></span>
                                    </div>
                                    <div class="row text-center">
                                        <div class="col-3">
                                            <div class="parameter-value">7.8</div>
                                            <div class="parameter-label">pH</div>
                                        </div>
                                        <div class="col-3">
                                            <div class="parameter-value">5.8</div>
                                            <div class="parameter-label">Turbidity</div>
                                        </div>
                                        <div class="col-3">
                                            <div class="parameter-value">26</div>
                                            <div class="parameter-label">Temp °C</div>
                                        </div>
                                        <div class="col-3">
                                            <div class="parameter-value">6.2</div>
                                            <div class="parameter-label">DO mg/L</div>
                                        </div>
                                    </div>
                                    <div class="mt-3">
                                        <small class="text-warning">Assessment: Fair - Requires treatment</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Test Modal -->
    <div class="modal fade" id="addTestModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Water Quality Test</h5>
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
                                    <label class="form-label">Water Source</label>
                                    <select class="form-select" required>
                                        <option value="">Select source</option>
                                        <option value="deep_well">Deep Well</option>
                                        <option value="shallow_well">Shallow Well</option>
                                        <option value="spring">Spring</option>
                                        <option value="river">River</option>
                                        <option value="municipal">Municipal Water</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Test Date</label>
                                    <input type="date" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Test Time</label>
                                    <input type="time" class="form-control" required>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <textarea class="form-control" rows="3" placeholder="Enter any additional notes"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary">Add Test</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <script>
        // Auto-calculate quality assessment based on parameters
        $(document).ready(function() {
            $('input[name="ph_level"], input[name="turbidity"], input[name="dissolved_oxygen"]').on('input', function() {
                calculateQualityAssessment();
            });
        });

        function calculateQualityAssessment() {
            const ph = parseFloat($('input[name="ph_level"]').val()) || 0;
            const turbidity = parseFloat($('input[name="turbidity"]').val()) || 0;
            const do_level = parseFloat($('input[name="dissolved_oxygen"]').val()) || 0;
            
            let assessment = '';
            
            if (ph >= 6.5 && ph <= 8.5 && turbidity <= 5 && do_level >= 6) {
                assessment = 'excellent';
            } else if (ph >= 6.0 && ph <= 9.0 && turbidity <= 10 && do_level >= 4) {
                assessment = 'good';
            } else if (ph >= 5.5 && ph <= 9.5 && turbidity <= 20 && do_level >= 2) {
                assessment = 'fair';
            } else {
                assessment = 'poor';
            }
            
            $('select[name="quality_assessment"]').val(assessment);
        }
    </script>
</body>
</html>
