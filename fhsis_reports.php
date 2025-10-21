<?php
require_once 'includes/auth_middleware.php';
include('db.php');

// Initialize dashboard protection for admins
initDashboardProtection('admin');

$role = $_SESSION['role'];
$username = $_SESSION['username'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate required fields
        $required_fields = ['quarter', 'year', 'projected_population', 'projected_households'];
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("Please fill in all required fields.");
            }
        }

        // Insert report into database
        $stmt = $conn->prepare("
            INSERT INTO fhsis_reports (
                quarter, year, projected_population, projected_households,
                basic_water_supply_total, basic_water_supply_percentage,
                level1_water_total, level1_water_percentage,
                level2_water_total, level2_water_percentage,
                level3_water_total, level3_water_percentage,
                safe_drinking_water_total, safe_drinking_water_percentage,
                basic_sanitation_total, basic_sanitation_percentage,
                septic_tank_total, septic_tank_percentage,
                sewer_system_total, sewer_system_percentage,
                vip_latrine_total, vip_latrine_percentage,
                safe_sanitation_total, safe_sanitation_percentage,
                solid_waste_total, solid_waste_percentage,
                complete_sanitation_total, complete_sanitation_percentage,
                total_barangays, zod_barangays, zod_barangays_percentage,
                total_municipalities, zod_municipalities, zod_municipalities_percentage,
                submitted_by, status, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");

        // Assign values to variables for bind_param
        $quarter = $_POST['quarter'];
        $year = $_POST['year'];
        $projected_population = $_POST['projected_population'];
        $projected_households = $_POST['projected_households'];
        $basic_water_supply_total = $_POST['basic_water_supply_total'];
        $basic_water_supply_percentage = $_POST['basic_water_supply_percentage'];
        $level1_water_total = $_POST['level1_water_total'];
        $level1_water_percentage = $_POST['level1_water_percentage'];
        $level2_water_total = $_POST['level2_water_total'];
        $level2_water_percentage = $_POST['level2_water_percentage'];
        $level3_water_total = $_POST['level3_water_total'];
        $level3_water_percentage = $_POST['level3_water_percentage'];
        $safe_drinking_water_total = $_POST['safe_drinking_water_total'];
        $safe_drinking_water_percentage = $_POST['safe_drinking_water_percentage'];
        $basic_sanitation_total = $_POST['basic_sanitation_total'];
        $basic_sanitation_percentage = $_POST['basic_sanitation_percentage'];
        $septic_tank_total = $_POST['septic_tank_total'];
        $septic_tank_percentage = $_POST['septic_tank_percentage'];
        $sewer_system_total = $_POST['sewer_system_total'];
        $sewer_system_percentage = $_POST['sewer_system_percentage'];
        $vip_latrine_total = $_POST['vip_latrine_total'];
        $vip_latrine_percentage = $_POST['vip_latrine_percentage'];
        $safe_sanitation_total = $_POST['safe_sanitation_total'];
        $safe_sanitation_percentage = $_POST['safe_sanitation_percentage'];
        $solid_waste_total = $_POST['solid_waste_total'];
        $solid_waste_percentage = $_POST['solid_waste_percentage'];
        $complete_sanitation_total = $_POST['complete_sanitation_total'];
        $complete_sanitation_percentage = $_POST['complete_sanitation_percentage'];
        $total_barangays = $_POST['total_barangays'];
        $zod_barangays = $_POST['zod_barangays'];
        $zod_barangays_percentage = $_POST['zod_barangays_percentage'];
        $total_municipalities = $_POST['total_municipalities'];
        $zod_municipalities = $_POST['zod_municipalities'];
        $zod_municipalities_percentage = $_POST['zod_municipalities_percentage'];
        $status = 'pending';

        $stmt->bind_param("siiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiss", 
            $quarter,
            $year,
            $projected_population,
            $projected_households,
            $basic_water_supply_total,
            $basic_water_supply_percentage,
            $level1_water_total,
            $level1_water_percentage,
            $level2_water_total,
            $level2_water_percentage,
            $level3_water_total,
            $level3_water_percentage,
            $safe_drinking_water_total,
            $safe_drinking_water_percentage,
            $basic_sanitation_total,
            $basic_sanitation_percentage,
            $septic_tank_total,
            $septic_tank_percentage,
            $sewer_system_total,
            $sewer_system_percentage,
            $vip_latrine_total,
            $vip_latrine_percentage,
            $safe_sanitation_total,
            $safe_sanitation_percentage,
            $solid_waste_total,
            $solid_waste_percentage,
            $complete_sanitation_total,
            $complete_sanitation_percentage,
            $total_barangays,
            $zod_barangays,
            $zod_barangays_percentage,
            $total_municipalities,
            $zod_municipalities,
            $zod_municipalities_percentage,
            $username,
            $status
        );

        if ($stmt->execute()) {
            $success_message = "FHSIS Report submitted successfully!";
        } else {
            throw new Exception("Error submitting report: " . $stmt->error);
        }
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FHSIS Reports | Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #3b82f6;
            --primary-dark: #2563eb;
            --secondary-color: #64748b;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --light-bg: #f8fafc;
            --card-bg: #ffffff;
            --border-color: #e2e8f0;
            --text-primary: #1e293b;
            --text-secondary: #475569;
            --text-muted: #64748b;
            --shadow-sm: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px -1px rgba(0, 0, 0, 0.1);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -2px rgba(0, 0, 0, 0.1);
            --border-radius: 12px;
            --border-radius-lg: 16px;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: var(--light-bg);
            color: var(--text-primary);
            padding-top: 76px;
            min-height: 100vh;
        }

        .navbar {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
        }

        .sidebar {
            width: 260px;
            background: var(--card-bg);
            border-right: 1px solid var(--border-color);
            height: calc(100vh - 76px);
            position: fixed;
            top: 76px;
            left: 0;
            transition: all 0.3s ease;
            overflow-y: auto;
            z-index: 1000;
        }

        .sidebar.collapsed {
            width: 70px;
        }

        .sidebar.collapsed .sidebar-link span {
            display: none;
        }

        .sidebar.collapsed .sidebar-link {
            justify-content: center;
            padding: 0.75rem;
        }

        .sidebar.collapsed .sidebar-link i {
            margin-right: 0;
            font-size: 1.5rem;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            padding: 0.75rem 1rem;
            color: var(--text-secondary);
            text-decoration: none;
            border-radius: var(--border-radius);
            transition: all 0.3s ease;
            margin-bottom: 0.5rem;
            position: relative;
            overflow: hidden;
        }

        .sidebar-link:hover,
        .sidebar-link.active {
            background-color: var(--primary-color);
            color: white;
            transform: translateX(5px);
            box-shadow: 0 2px 8px rgba(59, 130, 246, 0.3);
        }

        .sidebar-link i {
            margin-right: 0.75rem;
            font-size: 1.25rem;
        }

        .main-content {
            flex: 1;
            padding: 2rem;
            transition: all 0.3s ease;
            margin-left: 260px;
        }

        .main-content.sidebar-collapsed {
            margin-left: 70px;
        }

        .main-container {
            display: flex;
            flex: 1;
        }

        .sidebar-toggle {
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: var(--border-radius);
            margin-right: 1rem;
            transition: all 0.3s ease;
        }

        .sidebar-toggle:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }

        .overlay {
            display: none;
            position: fixed;
            top: 76px;
            left: 0;
            width: 100%;
            height: calc(100vh - 76px);
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
        }

        .overlay.active {
            display: block;
        }

        .page-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            border-radius: var(--border-radius-lg);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-md);
        }

        .content-wrapper {
            background: var(--card-bg);
            border-radius: var(--border-radius-lg);
            padding: 2rem;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-color);
        }

        .report-header {
            background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%);
            color: white;
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
        }
        .form-section {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .form-section h4 {
            color: #0d6efd;
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 0.5rem;
            margin-bottom: 1.5rem;
        }
        .form-control:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.25);
        }
        .btn-primary {
            background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%);
            border: none;
            padding: 0.75rem 2rem;
            font-weight: 600;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }
        .alert {
            border-radius: 10px;
            border: none;
        }
        .table-responsive {
            border-radius: 10px;
            overflow: hidden;
        }
        .table th {
            background-color: #f8f9fa;
            border-bottom: 2px solid #dee2e6;
            font-weight: 600;
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }

            .main-content.sidebar-collapsed {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand text-white fw-bold" href="client_dashboard_main.php">
                <i class="bi bi-droplet-half"></i> Water Quality System - Admin
            </a>
            <button class="sidebar-toggle" id="sidebarToggle">
                <i class="bi bi-list"></i>
            </button>
            <div class="navbar-nav ms-auto">
                <div class="d-flex align-items-center text-white">
                    <a href="#" class="btn btn-outline-light btn-sm" id="logoutBtn">
                        <i class="bi bi-box-arrow-right me-1"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Logout Confirmation Modal -->
    <div class="modal fade" id="logoutConfirmModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Logout</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to logout from your account?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <a href="logout.php" class="btn btn-primary">Yes, Logout</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Overlay for mobile -->
    <div class="overlay" id="overlay"></div>

    <!-- Main Container -->
    <div class="main-container">
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar" style="display: block !important; visibility: visible !important;">
            <ul class="list-unstyled p-3">
                <li>
                    <a href="client_dashboard_main.php" class="sidebar-link" style="display: flex !important; visibility: visible !important;">
                        <i class="bi bi-speedometer2"></i>
                        <span style="display: inline !important;">Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="map.php" class="sidebar-link">
                        <i class="bi bi-map"></i>
                        <span>Map View</span>
                    </a>
                </li>
                
                <?php if ($role === 'admin'): ?>
                    <!-- Admin-only links -->
                    <li>
                        <a href="admin_water_quality_monitoring.php" class="sidebar-link">
                            <i class="bi bi-droplet-fill"></i>
                            <span>Water Quality</span>
                        </a>
                    </li>
                    <li>
                        <a href="client.php" class="sidebar-link">
                            <i class="bi bi-geo-alt"></i>
                            <span>Clients</span>
                        </a>
                    </li>
                    <li>
                        <a href="settings.php" class="sidebar-link">
                            <i class="bi bi-gear"></i>
                            <span>Settings</span>
                        </a>
                    </li>
                    <li>
                        <a href="fhsis_reports.php" class="sidebar-link active">
                            <i class="bi bi-file-earmark-text"></i>
                            <span>FHSIS Reports</span>
                        </a>
                    </li>
                <?php else: ?>
                    <!-- Field Worker simplified links -->
                    <li>
                        <a href="my_assignments.php" class="sidebar-link">
                            <i class="bi bi-clipboard-check"></i>
                            <span>My Assignments</span>
                        </a>
                    </li>
                    <li>
                        <a href="my_reports.php" class="sidebar-link">
                            <i class="bi bi-file-text"></i>
                            <span>My Reports</span>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Page Header -->
            <div class="page-header">
                <h1 class="mb-2"><i class="bi bi-file-earmark-text me-3"></i>FHSIS Reports</h1>
                <p class="mb-0">Field Health Services Information System - Environmental Health and Sanitation Services Report</p>
            </div>

            <!-- Content Wrapper -->
            <div class="content-wrapper">
        <!-- Alerts -->
        <?php if (isset($success_message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($success_message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($error_message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <!-- Basic Information Section -->
            <div class="form-section">
                <h4><i class="bi bi-info-circle me-2"></i>Basic Information</h4>
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label for="quarter" class="form-label">Quarter <span class="text-danger">*</span></label>
                        <select class="form-select" id="quarter" name="quarter" required>
                            <option value="">Select Quarter</option>
                            <option value="Q1">Q1 (January - March)</option>
                            <option value="Q2">Q2 (April - June)</option>
                            <option value="Q3">Q3 (July - September)</option>
                            <option value="Q4">Q4 (October - December)</option>
                            <option value="Annual">Annual</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="year" class="form-label">Year <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="year" name="year" value="<?= date('Y') ?>" required>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="projected_population" class="form-label">Projected Population <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="projected_population" name="projected_population" required>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="projected_households" class="form-label">Projected Households <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="projected_households" name="projected_households" required>
                    </div>
                </div>
            </div>

            <!-- Water Supply Section -->
            <div class="form-section">
                <h4><i class="bi bi-droplet me-2"></i>Water Supply Services</h4>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th style="width: 40%;">Indicators</th>
                                <th style="width: 20%;">Projected Households</th>
                                <th style="width: 20%;">No.</th>
                                <th style="width: 20%;">%</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>1. HH with access to basic safe water supply</strong></td>
                                <td><input type="number" class="form-control" name="basic_water_supply_households" placeholder="Households"></td>
                                <td><input type="number" class="form-control" name="basic_water_supply_total" placeholder="Total" required></td>
                                <td><input type="number" step="0.01" class="form-control" name="basic_water_supply_percentage" placeholder="%" required></td>
                            </tr>
                            <tr>
                                <td style="padding-left: 2rem;">Level I</td>
                                <td></td>
                                <td><input type="number" class="form-control" name="level1_water_total" placeholder="Total" required></td>
                                <td><input type="number" step="0.01" class="form-control" name="level1_water_percentage" placeholder="%" required></td>
                            </tr>
                            <tr>
                                <td style="padding-left: 2rem;">Level II</td>
                                <td></td>
                                <td><input type="number" class="form-control" name="level2_water_total" placeholder="Total" required></td>
                                <td><input type="number" step="0.01" class="form-control" name="level2_water_percentage" placeholder="%" required></td>
                            </tr>
                            <tr>
                                <td style="padding-left: 2rem;">Level III</td>
                                <td></td>
                                <td><input type="number" class="form-control" name="level3_water_total" placeholder="Total" required></td>
                                <td><input type="number" step="0.01" class="form-control" name="level3_water_percentage" placeholder="%" required></td>
                            </tr>
                            <tr>
                                <td><strong>2. HH using safely managed drinking water services</strong></td>
                                <td><input type="number" class="form-control" name="safe_drinking_water_households" placeholder="Households"></td>
                                <td><input type="number" class="form-control" name="safe_drinking_water_total" placeholder="Total" required></td>
                                <td><input type="number" step="0.01" class="form-control" name="safe_drinking_water_percentage" placeholder="%" required></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Sanitation Section -->
            <div class="form-section">
                <h4><i class="bi bi-house-check me-2"></i>Sanitation Services</h4>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th style="width: 40%;">Indicators</th>
                                <th style="width: 20%;">Projected Households</th>
                                <th style="width: 20%;">No.</th>
                                <th style="width: 20%;">%</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>3. HH w/ basic sanitation facility</strong></td>
                                <td><input type="number" class="form-control" name="basic_sanitation_households" placeholder="Households"></td>
                                <td><input type="number" class="form-control" name="basic_sanitation_total" placeholder="Total" required></td>
                                <td><input type="number" step="0.01" class="form-control" name="basic_sanitation_percentage" placeholder="%" required></td>
                            </tr>
                            <tr>
                                <td style="padding-left: 2rem;">Pourflush toilet connected to septic tank</td>
                                <td></td>
                                <td><input type="number" class="form-control" name="septic_tank_total" placeholder="Total" required></td>
                                <td><input type="number" step="0.01" class="form-control" name="septic_tank_percentage" placeholder="%" required></td>
                            </tr>
                            <tr>
                                <td style="padding-left: 2rem;">Pourflush toilet connected to community sewer/sewerage system</td>
                                <td></td>
                                <td><input type="number" class="form-control" name="sewer_system_total" placeholder="Total" required></td>
                                <td><input type="number" step="0.01" class="form-control" name="sewer_system_percentage" placeholder="%" required></td>
                            </tr>
                            <tr>
                                <td style="padding-left: 2rem;">Ventilated improved pit latrine (VIP)</td>
                                <td></td>
                                <td><input type="number" class="form-control" name="vip_latrine_total" placeholder="Total" required></td>
                                <td><input type="number" step="0.01" class="form-control" name="vip_latrine_percentage" placeholder="%" required></td>
                            </tr>
                            <tr>
                                <td><strong>4. HHs using safely managed sanitation services</strong></td>
                                <td></td>
                                <td><input type="number" class="form-control" name="safe_sanitation_total" placeholder="Total" required></td>
                                <td><input type="number" step="0.01" class="form-control" name="safe_sanitation_percentage" placeholder="%" required></td>
                            </tr>
                            <tr>
                                <td><strong>5. HHs with satisfactory solid waste management</strong></td>
                                <td><input type="number" class="form-control" name="solid_waste_households" placeholder="Households"></td>
                                <td><input type="number" class="form-control" name="solid_waste_total" placeholder="Total" required></td>
                                <td><input type="number" step="0.01" class="form-control" name="solid_waste_percentage" placeholder="%" required></td>
                            </tr>
                            <tr>
                                <td><strong>6. HHs with complete sanitation facilities</strong></td>
                                <td></td>
                                <td><input type="number" class="form-control" name="complete_sanitation_total" placeholder="Total" required></td>
                                <td><input type="number" step="0.01" class="form-control" name="complete_sanitation_percentage" placeholder="%" required></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ZOD Section -->
            <div class="form-section">
                <h4><i class="bi bi-award me-2"></i>Zero Open Defecation (ZOD) Status</h4>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th style="width: 40%;">Indicators</th>
                                <th style="width: 20%;">Projected</th>
                                <th style="width: 20%;">No.</th>
                                <th style="width: 20%;">%</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>9.1. Total No. of Barangays</strong></td>
                                <td></td>
                                <td><input type="number" class="form-control" name="total_barangays" placeholder="Total" required></td>
                                <td></td>
                            </tr>
                            <tr>
                                <td><strong>9.2. Barangays declared ZOD</strong></td>
                                <td></td>
                                <td><input type="number" class="form-control" name="zod_barangays" placeholder="Total" required></td>
                                <td><input type="number" step="0.01" class="form-control" name="zod_barangays_percentage" placeholder="%" required></td>
                            </tr>
                            <tr>
                                <td><strong>10.1. Total No. of Municipalities</strong></td>
                                <td></td>
                                <td><input type="number" class="form-control" name="total_municipalities" placeholder="Total" required></td>
                                <td></td>
                            </tr>
                            <tr>
                                <td><strong>10.2. Municipalities declared ZOD</strong></td>
                                <td></td>
                                <td><input type="number" class="form-control" name="zod_municipalities" placeholder="Total" required></td>
                                <td><input type="number" step="0.01" class="form-control" name="zod_municipalities_percentage" placeholder="%" required></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Submit Button -->
            <div class="text-center">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="bi bi-send me-2"></i>Submit FHSIS Report
                </button>
            </div>
        </form>
            </div>
        </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sidebar toggle functionality
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('sidebar');
            const sidebarToggle = document.getElementById('sidebarToggle');
            const mainContent = document.querySelector('.main-content');
            const overlay = document.getElementById('overlay');

            sidebarToggle.addEventListener('click', function() {
                if (window.innerWidth <= 768) {
                    sidebar.classList.toggle('active');
                    overlay.classList.toggle('active');
                } else {
                    sidebar.classList.toggle('collapsed');
                    mainContent.classList.toggle('sidebar-collapsed');
                }
            });

            overlay.addEventListener('click', function() {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
            });

            // Handle window resize
            window.addEventListener('resize', function() {
                if (window.innerWidth > 768) {
                    sidebar.classList.remove('active');
                    overlay.classList.remove('active');
                }
            });

            // Logout button functionality
            const logoutBtn = document.getElementById('logoutBtn');
            if (logoutBtn) {
                logoutBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const logoutModal = new bootstrap.Modal(document.getElementById('logoutConfirmModal'));
                    logoutModal.show();
                });
            }

            // Auto-calculate percentages based on totals and projected households
            const form = document.querySelector('form');
            
            // Add event listeners for auto-calculation
            const inputs = form.querySelectorAll('input[type="number"]');
            inputs.forEach(input => {
                input.addEventListener('input', autoCalculatePercentages);
            });
        });

        function autoCalculatePercentages() {
            // This function can be enhanced to auto-calculate percentages
            // based on the projected households and totals entered
        }
    </script>
</body>
</html>

