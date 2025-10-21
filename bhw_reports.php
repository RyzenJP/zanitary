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
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_report'])) {
    $success_message = "Report submitted successfully!";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Submit Reports to Admin - BHW Dashboard</title>
    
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

        .report-card {
            background: #fff;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }

        .report-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }

        .report-type {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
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

        .status-approved {
            background: #d4edda;
            color: #155724;
        }

        .status-rejected {
            background: #f8d7da;
            color: #721c24;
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

        .report-template {
            background: #f8f9fa;
            border: 2px dashed #dee2e6;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .report-template:hover {
            border-color: #667eea;
            background: #e3f2fd;
        }

        .report-template i {
            font-size: 48px;
            color: #667eea;
            margin-bottom: 15px;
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
                                <h2 class="mb-0">Submit Reports to Admin</h2>
                                <p class="text-muted mb-0">Create and submit various reports to administration</p>
                            </div>
                            <div class="col-md-6 text-end">
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newReportModal">
                                    <i class="fas fa-plus me-2"></i>Create New Report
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

                    <!-- Report Templates -->
                    <div class="report-card">
                        <h5 class="mb-4"><i class="fas fa-file-alt me-2"></i>Report Templates</h5>
                        
                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <div class="report-template" onclick="selectTemplate('monthly')">
                                    <i class="fas fa-calendar-alt"></i>
                                    <h6>Monthly Report</h6>
                                    <small class="text-muted">Monthly summary of activities</small>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="report-template" onclick="selectTemplate('weekly')">
                                    <i class="fas fa-calendar-week"></i>
                                    <h6>Weekly Report</h6>
                                    <small class="text-muted">Weekly activity summary</small>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="report-template" onclick="selectTemplate('incident')">
                                    <i class="fas fa-exclamation-triangle"></i>
                                    <h6>Incident Report</h6>
                                    <small class="text-muted">Report incidents or issues</small>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="report-template" onclick="selectTemplate('custom')">
                                    <i class="fas fa-edit"></i>
                                    <h6>Custom Report</h6>
                                    <small class="text-muted">Create custom report</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Report Form -->
                    <div class="form-section">
                        <h5 class="mb-4"><i class="fas fa-edit me-2"></i>Create Report</h5>
                        
                        <form method="POST" action="">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Report Type</label>
                                        <select class="form-select" name="report_type" required>
                                            <option value="">Select report type</option>
                                            <option value="monthly">Monthly Activity Report</option>
                                            <option value="weekly">Weekly Summary Report</option>
                                            <option value="incident">Incident Report</option>
                                            <option value="water_quality">Water Quality Report</option>
                                            <option value="sanitation">Sanitation Assessment Report</option>
                                            <option value="health">Health Assessment Report</option>
                                            <option value="custom">Custom Report</option>
                                        </select>
                                    </div>
                                </div>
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
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Report Period</label>
                                        <input type="text" class="form-control" name="report_period" placeholder="e.g., March 2024, Week 12" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Coverage Area</label>
                                        <input type="text" class="form-control" name="coverage_area" placeholder="e.g., Brgy. San Antonio, San Jose" required>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Report Title</label>
                                <input type="text" class="form-control" name="report_title" placeholder="Enter report title" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Executive Summary</label>
                                <textarea class="form-control" name="executive_summary" rows="3" placeholder="Brief summary of the report"></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Key Findings</label>
                                <textarea class="form-control" name="key_findings" rows="4" placeholder="List the key findings and observations"></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Recommendations</label>
                                <textarea class="form-control" name="recommendations" rows="4" placeholder="Provide recommendations for improvement"></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Challenges Faced</label>
                                <textarea class="form-control" name="challenges" rows="3" placeholder="Describe any challenges encountered"></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Next Steps</label>
                                <textarea class="form-control" name="next_steps" rows="3" placeholder="Outline the next steps or action items"></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Attachments</label>
                                <input type="file" class="form-control" name="attachments[]" multiple>
                                <small class="text-muted">You can attach multiple files (images, documents, etc.)</small>
                            </div>

                            <div class="text-end">
                                <button type="button" class="btn btn-secondary me-2">Save Draft</button>
                                <button type="submit" name="submit_report" class="btn btn-submit">
                                    <i class="fas fa-paper-plane me-2"></i>Submit Report
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Recent Reports -->
                    <div class="report-card">
                        <h5 class="mb-4"><i class="fas fa-history me-2"></i>Recent Reports</h5>
                        
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Report Title</th>
                                        <th>Type</th>
                                        <th>Date Submitted</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>March 2024 Monthly Activity Report</td>
                                        <td><span class="report-type">Monthly</span></td>
                                        <td>March 25, 2024</td>
                                        <td><span class="status-badge status-approved">Approved</span></td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary" onclick="viewReport(1)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="btn btn-sm btn-outline-info" onclick="downloadReport(1)">
                                                <i class="fas fa-download"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Water Quality Assessment - Brgy. San Antonio</td>
                                        <td><span class="report-type">Water Quality</span></td>
                                        <td>March 22, 2024</td>
                                        <td><span class="status-badge status-pending">Pending</span></td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary" onclick="viewReport(2)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="btn btn-sm btn-outline-warning" onclick="editReport(2)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Sanitation Incident Report</td>
                                        <td><span class="report-type">Incident</span></td>
                                        <td>March 20, 2024</td>
                                        <td><span class="status-badge status-approved">Approved</span></td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary" onclick="viewReport(3)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="btn btn-sm btn-outline-info" onclick="downloadReport(3)">
                                                <i class="fas fa-download"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Weekly Summary - Week 12</td>
                                        <td><span class="report-type">Weekly</span></td>
                                        <td>March 18, 2024</td>
                                        <td><span class="status-badge status-rejected">Rejected</span></td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary" onclick="viewReport(4)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="btn btn-sm btn-outline-warning" onclick="editReport(4)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- New Report Modal -->
    <div class="modal fade" id="newReportModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Create New Report</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <div class="report-template" onclick="selectTemplate('monthly')">
                                <i class="fas fa-calendar-alt"></i>
                                <h6>Monthly Report</h6>
                                <small class="text-muted">Monthly summary of activities</small>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="report-template" onclick="selectTemplate('weekly')">
                                <i class="fas fa-calendar-week"></i>
                                <h6>Weekly Report</h6>
                                <small class="text-muted">Weekly activity summary</small>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="report-template" onclick="selectTemplate('incident')">
                                <i class="fas fa-exclamation-triangle"></i>
                                <h6>Incident Report</h6>
                                <small class="text-muted">Report incidents or issues</small>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="report-template" onclick="selectTemplate('custom')">
                                <i class="fas fa-edit"></i>
                                <h6>Custom Report</h6>
                                <small class="text-muted">Create custom report</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <script>
        function selectTemplate(type) {
            const templates = {
                'monthly': {
                    title: 'Monthly Activity Report',
                    type: 'monthly',
                    summary: 'Monthly summary of BHW activities including water quality tests, household visits, and community health assessments.'
                },
                'weekly': {
                    title: 'Weekly Summary Report',
                    type: 'weekly',
                    summary: 'Weekly summary of activities conducted, challenges faced, and accomplishments achieved.'
                },
                'incident': {
                    title: 'Incident Report',
                    type: 'incident',
                    summary: 'Report of any incidents, issues, or emergencies encountered during field work.'
                },
                'custom': {
                    title: 'Custom Report',
                    type: 'custom',
                    summary: 'Custom report template for specific needs or requirements.'
                }
            };

            const template = templates[type];
            if (template) {
                $('select[name="report_type"]').val(template.type);
                $('input[name="report_title"]').val(template.title);
                $('textarea[name="executive_summary"]').val(template.summary);
                $('#newReportModal').modal('hide');
            }
        }

        function viewReport(id) {
            alert('Viewing report #' + id);
        }

        function editReport(id) {
            alert('Editing report #' + id);
        }

        function downloadReport(id) {
            alert('Downloading report #' + id);
        }
    </script>
</body>
</html>
