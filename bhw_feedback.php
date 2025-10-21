<?php
require_once 'includes/auth_middleware.php';
require_once 'db.php';

// Initialize dashboard protection for BHW users
initDashboardProtection('bhw');

$bhw_id = $_SESSION['bhw_id'] ?? $_SESSION['user_id'];
$bhw_name = $_SESSION['bhw_name'] ?? $_SESSION['username'] ?? 'BHW User';
$bhw_username = $_SESSION['bhw_username'] ?? $_SESSION['username'] ?? 'bhw';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_feedback'])) {
    $success_message = "Household feedback submitted successfully!";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Input Household Feedback - BHW Dashboard</title>
    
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

        .feedback-card {
            background: #fff;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }

        .feedback-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }

        .feedback-type {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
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

        .rating-stars {
            font-size: 24px;
            color: #ffc107;
        }

        .rating-stars .star {
            cursor: pointer;
            transition: color 0.2s ease;
        }

        .rating-stars .star:hover,
        .rating-stars .star.active {
            color: #ffc107;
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
                                                    <h2 class="mb-0">Input Household Feedback</h2>
                    <p class="text-muted mb-0">Input and manage household feedback and concerns</p>
                            </div>
                            <div class="col-md-6 text-end">
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addFeedbackModal">
                                    <i class="fas fa-plus me-2"></i>Add New Feedback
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

                    <!-- Feedback Form -->
                    <div class="form-section">
                        <h5 class="mb-4"><i class="fas fa-comments me-2"></i>Input Household Feedback</h5>
                        
                        <form method="POST" action="">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Household Name</label>
                                        <input type="text" class="form-control" name="household_name" placeholder="Enter household name" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Contact Number</label>
                                        <input type="tel" class="form-control" name="contact_number" placeholder="Enter contact number">
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Barangay/Location</label>
                                        <input type="text" class="form-control" name="location" placeholder="Enter barangay/location" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Feedback Type</label>
                                        <select class="form-select" name="feedback_type" required>
                                            <option value="">Select feedback type</option>
                                            <option value="water_quality">Water Quality Concern</option>
                                            <option value="sanitation">Sanitation Issue</option>
                                            <option value="health">Health Concern</option>
                                            <option value="service">Service Feedback</option>
                                            <option value="suggestion">Suggestion/Recommendation</option>
                                            <option value="complaint">Complaint</option>
                                            <option value="other">Other</option>
                                        </select>
                                    </div>
                                </div>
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
                                        <label class="form-label">Date of Feedback</label>
                                        <input type="date" class="form-control" name="feedback_date" required>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Feedback Title</label>
                                <input type="text" class="form-control" name="feedback_title" placeholder="Brief title for the feedback" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Detailed Description</label>
                                <textarea class="form-control" name="description" rows="4" placeholder="Provide detailed description of the feedback or concern" required></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Satisfaction Rating</label>
                                <div class="rating-stars" id="ratingStars">
                                    <i class="fas fa-star star" data-rating="1"></i>
                                    <i class="fas fa-star star" data-rating="2"></i>
                                    <i class="fas fa-star star" data-rating="3"></i>
                                    <i class="fas fa-star star" data-rating="4"></i>
                                    <i class="fas fa-star star" data-rating="5"></i>
                                </div>
                                <input type="hidden" name="rating" id="ratingValue" value="0">
                                <small class="text-muted">Click on stars to rate (1-5)</small>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Action Taken</label>
                                <textarea class="form-control" name="action_taken" rows="3" placeholder="Describe any action taken to address the feedback"></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Follow-up Required</label>
                                <select class="form-select" name="follow_up_required">
                                    <option value="">Select option</option>
                                    <option value="yes">Yes</option>
                                    <option value="no">No</option>
                                    <option value="pending">Pending</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Additional Notes</label>
                                <textarea class="form-control" name="additional_notes" rows="3" placeholder="Any additional notes or observations"></textarea>
                            </div>

                            <div class="text-end">
                                <button type="submit" name="submit_feedback" class="btn btn-submit">
                                    <i class="fas fa-save me-2"></i>Submit Feedback
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Recent Feedback -->
                    <div class="feedback-card">
                        <h5 class="mb-4"><i class="fas fa-history me-2"></i>Recent Household Feedback</h5>
                        
                        <div class="row">
                            <!-- Feedback 1 -->
                            <div class="col-md-6 mb-3">
                                <div class="feedback-card priority-high">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <div>
                                            <h6 class="mb-1">Water Quality Concern</h6>
                                            <small class="text-muted">Santos Family - Brgy. San Antonio</small>
                                        </div>
                                        <span class="feedback-type">Water Quality</span>
                                    </div>
                                    <p class="text-muted small mb-3">Water from deep well has unusual taste and color. Family concerned about safety.</p>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div class="rating-stars">
                                            <i class="fas fa-star text-warning"></i>
                                            <i class="fas fa-star text-warning"></i>
                                            <i class="fas fa-star text-warning"></i>
                                            <i class="far fa-star text-muted"></i>
                                            <i class="far fa-star text-muted"></i>
                                        </div>
                                        <small class="text-muted">March 25, 2024</small>
                                    </div>
                                    <div class="mt-3">
                                        <span class="badge bg-warning">High Priority</span>
                                        <span class="badge bg-info">Follow-up Required</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Feedback 2 -->
                            <div class="col-md-6 mb-3">
                                <div class="feedback-card priority-medium">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <div>
                                            <h6 class="mb-1">Sanitation Improvement</h6>
                                            <small class="text-muted">Garcia Family - Brgy. San Jose</small>
                                        </div>
                                        <span class="feedback-type">Suggestion</span>
                                    </div>
                                    <p class="text-muted small mb-3">Suggestion to improve waste collection schedule in the area.</p>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div class="rating-stars">
                                            <i class="fas fa-star text-warning"></i>
                                            <i class="fas fa-star text-warning"></i>
                                            <i class="fas fa-star text-warning"></i>
                                            <i class="fas fa-star text-warning"></i>
                                            <i class="fas fa-star text-warning"></i>
                                        </div>
                                        <small class="text-muted">March 23, 2024</small>
                                    </div>
                                    <div class="mt-3">
                                        <span class="badge bg-primary">Medium Priority</span>
                                        <span class="badge bg-success">Resolved</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Feedback 3 -->
                            <div class="col-md-6 mb-3">
                                <div class="feedback-card priority-low">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <div>
                                            <h6 class="mb-1">Health Assessment Request</h6>
                                            <small class="text-muted">Reyes Family - Brgy. San Pedro</small>
                                        </div>
                                        <span class="feedback-type">Health</span>
                                    </div>
                                    <p class="text-muted small mb-3">Request for health assessment due to recent water-related illness.</p>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div class="rating-stars">
                                            <i class="fas fa-star text-warning"></i>
                                            <i class="fas fa-star text-warning"></i>
                                            <i class="fas fa-star text-warning"></i>
                                            <i class="fas fa-star text-warning"></i>
                                            <i class="far fa-star text-muted"></i>
                                        </div>
                                        <small class="text-muted">March 20, 2024</small>
                                    </div>
                                    <div class="mt-3">
                                        <span class="badge bg-success">Low Priority</span>
                                        <span class="badge bg-info">In Progress</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Feedback 4 -->
                            <div class="col-md-6 mb-3">
                                <div class="feedback-card priority-high">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <div>
                                            <h6 class="mb-1">Service Complaint</h6>
                                            <small class="text-muted">Lopez Family - Brgy. San Miguel</small>
                                        </div>
                                        <span class="feedback-type">Complaint</span>
                                    </div>
                                    <p class="text-muted small mb-3">Complaint about delayed response to previous water quality issue.</p>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div class="rating-stars">
                                            <i class="fas fa-star text-warning"></i>
                                            <i class="fas fa-star text-warning"></i>
                                            <i class="far fa-star text-muted"></i>
                                            <i class="far fa-star text-muted"></i>
                                            <i class="far fa-star text-muted"></i>
                                        </div>
                                        <small class="text-muted">March 18, 2024</small>
                                    </div>
                                    <div class="mt-3">
                                        <span class="badge bg-danger">Urgent</span>
                                        <span class="badge bg-warning">Pending</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Feedback Modal -->
    <div class="modal fade" id="addFeedbackModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Household Feedback</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Household Name</label>
                                    <input type="text" class="form-control" placeholder="Enter household name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Feedback Type</label>
                                    <select class="form-select" required>
                                        <option value="">Select type</option>
                                        <option value="water_quality">Water Quality</option>
                                        <option value="sanitation">Sanitation</option>
                                        <option value="health">Health</option>
                                        <option value="service">Service</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" rows="3" placeholder="Brief description of the feedback"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary">Add Feedback</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <script>
        // Star rating functionality
        $(document).ready(function() {
            $('.star').click(function() {
                const rating = $(this).data('rating');
                $('#ratingValue').val(rating);
                
                // Update star display
                $('.star').removeClass('active');
                $('.star').each(function(index) {
                    if (index < rating) {
                        $(this).addClass('active');
                    }
                });
            });
        });
    </script>
</body>
</html>
