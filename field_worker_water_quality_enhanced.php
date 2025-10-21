<?php
session_start();

// Check if user is logged in and is a field worker
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'field_worker') {
    header('Location: index.php');
    exit();
}

include 'db.php';

$worker_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$role = $_SESSION['role'];
$full_name = $_SESSION['full_name'] ?? $_SESSION['username'];

// Handle form submission
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_water_quality'])) {
    $client_id = $_POST['client_id'] ?? null;
    $location = $_POST['location'] ?? '';
    $tds_value = $_POST['tds_value'] ?? 0;
    $turbidity_value = $_POST['turbidity_value'] ?? 0;
    $temperature = $_POST['temperature'] ?? null;
    $remarks = $_POST['remarks'] ?? '';
    
    // Validate required fields
    if (empty($client_id) || empty($location) || empty($tds_value) || empty($turbidity_value)) {
        $error_message = "Please fill in all required fields.";
    } else {
        // Determine water safety status
        $status = 'Safe';
        if ($tds_value > 500 || $turbidity_value > 5) {
            $status = 'Unsafe';
        }
        
        $insert_query = "
            INSERT INTO water_quality 
            (client_id, field_worker_id, location, tds_value, turbidity_value, 
             temperature, status, remarks, recorded_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
        ";
        
        $stmt = $conn->prepare($insert_query);
        $stmt->bind_param("iisddss", 
            $client_id, $worker_id, $location, $tds_value, $turbidity_value, 
            $temperature, $status, $remarks
        );
        
        if ($stmt->execute()) {
            $success_message = "Water quality data submitted successfully!";
            
            // Create notification for admin
            $notification_message = "New water quality test submitted by field worker for client ID: " . $client_id . " at location: " . $location . ". Status: " . $status;
            
            // Try to create notification with error handling
            try {
                $notif_stmt = $conn->prepare("
                    INSERT INTO notifications 
                    (user_id, type, title, message, created_at) 
                    VALUES (1, 'water_quality_test', 'New Water Quality Test', ?, NOW())
                ");
                
                $notif_stmt->bind_param("s", $notification_message);
                $notif_stmt->execute();
                $notif_stmt->close();
            } catch (Exception $e) {
                // Log error but don't stop the process
                error_log("Notification creation failed: " . $e->getMessage());
            }
            
            // Create notification for client
            $client_notif_message = "New water quality test results available for location: " . $location . ". Status: " . $status . " (Pending verification)";
            
            $client_notif_stmt = $conn->prepare("
                INSERT INTO water_quality_notifications 
                (client_id, water_quality_id, notification_type, message, sent_via) 
                VALUES (?, LAST_INSERT_ID(), 'new_result', ?, 'in_app')
            ");
            
            $client_notif_stmt->bind_param("is", $client_id, $client_notif_message);
            $client_notif_stmt->execute();
            $client_notif_stmt->close();
            
        } else {
            $error_message = "Error submitting data: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Fetch clients with their addresses
$clients = $conn->query("SELECT client_id, name, email, address FROM clients WHERE status = 'active' ORDER BY name")->fetch_all(MYSQLI_ASSOC);

// Fetch field worker's assigned locations
$locations_query = "SELECT DISTINCT l.location_id, l.location_name, l.address 
                   FROM location l
                   JOIN markers m ON l.location_id = m.id
                   WHERE m.assigned_worker = ? OR m.field_worker_id = ?
                   ORDER BY l.location_name";
$stmt = $conn->prepare($locations_query);
$stmt->bind_param("ii", $worker_id, $worker_id);
$stmt->execute();
$locations_result = $stmt->get_result();
$locations = [];
while ($row = $locations_result->fetch_assoc()) {
    $locations[] = $row;
}
$stmt->close();

// Fetch recent water quality readings from sensor_data
$readings_query = "SELECT 
                    sd.data_id as id,
                    sd.tds_level as tds_value,
                    sd.turbidity as turbidity_value,
                    sd.recorded_datetime as recorded_at,
                    l.location_name,
                    'Sensor Data' as source,
                    CASE 
                        WHEN sd.tds_level > 1000 OR sd.turbidity > 5 THEN 'Unsafe'
                        ELSE 'Safe'
                    END as status
                   FROM sensor_data sd
                   JOIN location l ON sd.location_id = l.location_id
                   WHERE l.location_id IN (
                       SELECT DISTINCT l2.location_id 
                       FROM location l2
                       JOIN markers m ON l2.location_id = m.id
                       WHERE m.assigned_worker = ? OR m.field_worker_id = ?
                   )
                   ORDER BY sd.recorded_datetime DESC
                   LIMIT 50";
$stmt = $conn->prepare($readings_query);
$stmt->bind_param("ii", $worker_id, $worker_id);
$stmt->execute();
$readings_result = $stmt->get_result();
$readings = [];
while ($row = $readings_result->fetch_assoc()) {
    $readings[] = $row;
}
$stmt->close();

// Get statistics from sensor_data
$stats_query = "SELECT 
                  COUNT(*) as total_readings,
                  SUM(CASE WHEN (sd.tds_level <= 1000 AND sd.turbidity <= 5) THEN 1 ELSE 0 END) as safe_readings,
                  SUM(CASE WHEN (sd.tds_level > 1000 OR sd.turbidity > 5) THEN 1 ELSE 0 END) as unsafe_readings,
                  AVG(CASE WHEN (sd.tds_level <= 1000 AND sd.turbidity <= 5) THEN sd.tds_level END) as avg_tds,
                  AVG(CASE WHEN (sd.tds_level <= 1000 AND sd.turbidity <= 5) THEN sd.turbidity END) as avg_turbidity
                FROM sensor_data sd
                JOIN location l ON sd.location_id = l.location_id
                WHERE l.location_id IN (
                    SELECT DISTINCT l2.location_id 
                    FROM location l2
                    JOIN markers m ON l2.location_id = m.id
                    WHERE m.assigned_worker = ? OR m.field_worker_id = ?
                ) AND sd.recorded_datetime >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
$stmt = $conn->prepare($stats_query);
$stmt->bind_param("ii", $worker_id, $worker_id);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Get latest TDS and Turbidity readings
$latest_tds_query = "SELECT tds_value, analog_value, voltage, reading_time FROM tds_readings ORDER BY reading_time DESC LIMIT 1";
$latest_tds = $conn->query($latest_tds_query)->fetch_assoc();

$latest_turbidity_query = "SELECT ntu_value, analog_value, voltage, water_quality, reading_time FROM turbidity_readings ORDER BY reading_time DESC LIMIT 1";
$latest_turbidity = $conn->query($latest_turbidity_query)->fetch_assoc();

// Fetch worker's recent submissions
$submissions_query = "
    SELECT wq.*, c.name as client_name, u.username as verified_by_name
    FROM water_quality wq
    LEFT JOIN clients c ON wq.client_id = c.client_id
    LEFT JOIN users u ON wq.verified_by = u.id
    WHERE wq.field_worker_id = ?
    ORDER BY wq.recorded_at DESC
    LIMIT 10
";
$stmt = $conn->prepare($submissions_query);
$stmt->bind_param("i", $worker_id);
$stmt->execute();
$submissions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enhanced Water Quality Management | Field Worker Dashboard</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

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
        }

        .sidebar-link:hover,
        .sidebar-link.active {
            background-color: var(--primary-color);
            color: white;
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

        .page-header {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
            border-radius: var(--border-radius-lg);
            padding: 2rem;
            margin-bottom: 2rem;
        }

        .content-card {
            background: var(--card-bg);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-sm);
            margin-bottom: 2rem;
            border: 1px solid var(--border-color);
        }

        .card-header {
            background: #f8fafc;
            border-bottom: 1px solid var(--border-color);
            padding: 1.25rem 1.5rem;
            border-radius: var(--border-radius-lg) var(--border-radius-lg) 0 0;
        }

        .card-body {
            padding: 1.5rem;
        }

        .stat-card {
            background: var(--card-bg);
            border-radius: var(--border-radius-lg);
            padding: 1.5rem;
            box-shadow: var(--shadow-sm);
            text-align: center;
            transition: all 0.3s ease;
            border: 1px solid var(--border-color);
            height: 100%;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
        }

        .stat-card .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .stat-card .stat-number {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .stat-card .stat-label {
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        .sensor-reading-card {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            text-align: center;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
            height: 100%;
        }

        .sensor-reading-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-md);
        }

        .sensor-reading-card.live {
            border-left: 4px solid var(--success-color);
        }

        .sensor-reading-card.danger {
            border-left: 4px solid var(--danger-color);
        }

        .sensor-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .sensor-value {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .sensor-label {
            color: var(--text-muted);
            font-size: 0.9rem;
            margin-bottom: 0.25rem;
        }

        .sensor-unit {
            font-size: 0.8rem;
            color: var(--text-secondary);
        }

        .chart-container {
            position: relative;
            height: 300px;
            margin-top: 1rem;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
            font-weight: 600;
            padding: 1rem 1.25rem;
            text-align: left;
        }

        .data-table td {
            padding: 1rem 1.25rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .data-table tr:hover {
            background-color: #f8fafc;
        }

        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-safe {
            background: var(--success-color);
            color: white;
        }

        .status-unsafe {
            background: var(--danger-color);
            color: white;
        }

        .btn {
            border-radius: var(--border-radius);
            font-weight: 600;
            padding: 0.75rem 1.5rem;
            border: none;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .prediction-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: var(--border-radius-lg);
            padding: 1.5rem;
            margin-bottom: 1rem;
        }

        .prediction-value {
            font-size: 1.5rem;
            font-weight: 700;
        }

        .trend-indicator {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.75rem;
            border-radius: 50px;
            font-size: 0.85rem;
            margin-left: 0.5rem;
        }

        .trend-up {
            background-color: rgba(239, 68, 68, 0.2);
        }

        .trend-down {
            background-color: rgba(16, 185, 129, 0.2);
        }

        .trend-stable {
            background-color: rgba(251, 191, 36, 0.2);
        }

        .nav-tabs .nav-link {
            color: var(--text-secondary);
            border: none;
            border-bottom: 3px solid transparent;
            transition: all 0.3s ease;
        }

        .nav-tabs .nav-link.active {
            color: var(--primary-color);
            border-bottom-color: var(--primary-color);
            background: transparent;
        }

        .alert-card {
            border-left: 4px solid;
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: var(--border-radius);
        }

        .alert-critical {
            border-color: var(--danger-color);
            background-color: #fee2e2;
        }

        .alert-warning {
            border-color: var(--warning-color);
            background-color: #fef3c7;
        }

        .alert-info {
            border-color: var(--primary-color);
            background-color: #dbeafe;
        }

        .status-pending {
            background: var(--warning-color);
            color: white;
        }

        .form-control {
            border-radius: var(--border-radius);
            border: 2px solid #e2e8f0;
            padding: 0.75rem 1rem;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(59, 130, 246, 0.25);
        }

        .form-label {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        @media (max-width: 992px) {
            .main-content {
                margin-left: 0;
                padding: 1rem;
            }

            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.show {
                transform: translateX(0);
            }
        }
    </style>
</head>

<body>
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand text-white fw-bold" href="field_worker_dashboard.php">
                <i class="bi bi-hard-hat"></i> Field Worker Dashboard
            </a>
            <button class="sidebar-toggle" id="sidebarToggle">
                <i class="bi bi-list"></i>
            </button>
            <div class="navbar-nav ms-auto">
                <div class="d-flex align-items-center text-white">
                    <span class="me-3"><?php echo htmlspecialchars($full_name); ?></span>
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

   <!-- Main Container -->
   <div class="main-container">
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <ul class="list-unstyled p-3">
                <li>
                    <a href="field_worker_dashboard.php" class="sidebar-link">
                        <i class="bi bi-speedometer2"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="#mapSection" class="sidebar-link">
                        <i class="bi bi-map"></i>
                        <span>Location Map</span>
                    </a>
                </li>
                <li>
                    <a href="#tasksSection" class="sidebar-link">
                        <i class="bi bi-clipboard-check"></i>
                        <span>My Assignments</span>
                    </a>
                </li>
                <li>
                    <a href="field_worker_water_quality_enhanced.php" class="sidebar-link active">
                        <i class="bi bi-droplet-half"></i>
                        <span>Water Quality</span>
                    </a>
                </li>
                <li>
                    <a href="sensor/device/tds/dashboard.php" class="sidebar-link">
                        <i class="bi bi-activity"></i>
                        <span>Water Sensor</span>
                    </a>
                </li>
                <!-- <li>
                    <a href="field_worker_water_quality_submit.php" class="sidebar-link">
                        <i class="bi bi-plus-circle"></i>
                        <span>Submit Water Test</span>
                    </a>
                </li> -->
                <li>
                    <a href="field_worker_profile.php" class="sidebar-link">
                        <i class="bi bi-person"></i>
                        <span>My Profile</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Page Header -->
            <div class="page-header">
                <h1 class="mb-2"><i class="bi bi-droplet-half me-2"></i>Water Quality Management</h1>
                <p class="mb-0">Real-time monitoring, analytics, and predictive insights for your assigned locations</p>
            </div>

            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="stat-card">
                        <div class="stat-icon text-primary">
                            <i class="bi bi-clipboard-data"></i>
                        </div>
                        <div class="stat-number text-primary"><?= $stats['total_readings'] ?? 0 ?></div>
                        <div class="stat-label">Total Readings</div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="stat-card">
                        <div class="stat-icon text-success">
                            <i class="bi bi-check-circle"></i>
                        </div>
                        <div class="stat-number text-success"><?= $stats['safe_readings'] ?? 0 ?></div>
                        <div class="stat-label">Safe Readings</div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="stat-card">
                        <div class="stat-icon text-danger">
                            <i class="bi bi-exclamation-triangle"></i>
                        </div>
                        <div class="stat-number text-danger"><?= $stats['unsafe_readings'] ?? 0 ?></div>
                        <div class="stat-label">Unsafe Readings</div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="stat-card">
                        <div class="stat-icon text-info">
                            <i class="bi bi-geo-alt"></i>
                        </div>
                        <div class="stat-number text-info"><?= count($locations) ?></div>
                        <div class="stat-label">Assigned Locations</div>
                    </div>
                </div>
            </div>

            <!-- Tabs Navigation -->
            <ul class="nav nav-tabs mb-4" id="mainTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="submit-tab" data-bs-toggle="tab" data-bs-target="#submit" type="button" role="tab">
                        <i class="bi bi-plus-circle me-2"></i>Submit Water Quality Data
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="live-tab" data-bs-toggle="tab" data-bs-target="#live" type="button" role="tab">
                        <i class="bi bi-activity me-2"></i>Live Monitoring
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="analytics-tab" data-bs-toggle="tab" data-bs-target="#analytics" type="button" role="tab">
                        <i class="bi bi-graph-up me-2"></i>Analytics
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="predictions-tab" data-bs-toggle="tab" data-bs-target="#predictions" type="button" role="tab">
                        <i class="bi bi-cpu me-2"></i>Predictions
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="history-tab" data-bs-toggle="tab" data-bs-target="#history" type="button" role="tab">
                        <i class="bi bi-clock-history me-2"></i>History
                    </button>
                </li>
            </ul>

            <!-- Tab Content -->
            <div class="tab-content" id="mainTabContent">
                <!-- Submit Water Quality Data Tab -->
                <div class="tab-pane fade show active" id="submit" role="tabpanel">
                    <div class="content-card">
                        <div class="card-header">
                            <h2 class="mb-0"><i class="bi bi-plus-circle me-2"></i>Submit Water Quality Data</h2>
                        </div>
                        <div class="card-body">
                            <?php if ($success_message): ?>
                                <div class="alert alert-success alert-dismissible fade show" role="alert">
                                    <i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($success_message) ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($error_message): ?>
                                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                    <i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($error_message) ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>
                            
                            <form method="POST" action="">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="client_id" class="form-label"><i class="bi bi-person me-2"></i>Client *</label>
                                        <select class="form-control" id="client_id" name="client_id" required>
                                            <option value="">Select a client</option>
                                            <?php foreach ($clients as $client): ?>
                                                <option value="<?= $client['client_id'] ?>" data-address="<?= htmlspecialchars($client['address']) ?>">
                                                    <?= htmlspecialchars($client['name']) ?> (<?= htmlspecialchars($client['email']) ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <small class="form-text text-muted">Select a client to auto-fill their location</small>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="location" class="form-label"><i class="bi bi-geo-alt me-2"></i>Location *</label>
                                        <input type="text" class="form-control" id="location" name="location" required placeholder="e.g., Barangay Poblacion">
                                        <small class="form-text text-muted">Auto-filled from client address (editable)</small>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label for="tds_value" class="form-label"><i class="bi bi-droplet-half me-2"></i>TDS (ppm) *</label>
                                        <input type="number" class="form-control" id="tds_value" name="tds_value" step="0.01" min="0" max="2000" required placeholder="0.00">
                                        <div class="form-text">Total Dissolved Solids</div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label for="turbidity_value" class="form-label"><i class="bi bi-eye me-2"></i>Turbidity (NTU) *</label>
                                        <input type="number" class="form-control" id="turbidity_value" name="turbidity_value" step="0.01" min="0" max="100" required placeholder="0.00">
                                        <div class="form-text">Water Clarity</div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="remarks" class="form-label"><i class="bi bi-chat-text me-2"></i>Remarks</label>
                                        <textarea class="form-control" id="remarks" name="remarks" rows="3" placeholder="Additional notes or observations..."></textarea>
                                    </div>
                                </div>
                                
                                <div class="text-center mt-4">
                                    <button type="submit" name="submit_water_quality" class="btn btn-primary btn-lg">
                                        <i class="bi bi-paper-plane me-2"></i>Submit Water Quality Data
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Recent Submissions -->
                    <div class="content-card">
                        <div class="card-header">
                            <h5><i class="bi bi-history me-2"></i>Recent Submissions</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($submissions)): ?>
                                <p class="text-muted text-center">No submissions yet.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="data-table">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Client</th>
                                                <th>Location</th>
                                                <th>TDS</th>
                                                <th>Turbidity</th>
                                                <th>Status</th>
                                                <th>Verified</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($submissions as $submission): ?>
                                                <tr>
                                                    <td><?= date('M d, Y H:i', strtotime($submission['recorded_at'])) ?></td>
                                                    <td><?= htmlspecialchars($submission['client_name']) ?></td>
                                                    <td><?= htmlspecialchars($submission['location']) ?></td>
                                                    <td><?= number_format($submission['tds_value'], 2) ?></td>
                                                    <td><?= number_format($submission['turbidity_value'], 2) ?></td>
                                                    <td>
                                                        <span class="status-badge status-<?= strtolower($submission['status']) ?>">
                                                            <?= $submission['status'] ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php if ($submission['verified_by']): ?>
                                                            <span class="status-badge status-safe">Verified</span>
                                                        <?php else: ?>
                                                            <span class="status-badge status-pending">Pending</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Live Monitoring Tab -->
                <div class="tab-pane fade" id="live" role="tabpanel">
                    <!-- Current Sensor Data -->
                    <div class="content-card mb-4">
                        <div class="card-header">
                            <h2 class="mb-0"><i class="bi bi-activity me-2"></i>Live Sensor Data</h2>
                        </div>
                        <div class="card-body">
                            <div class="row" id="sensorDataContainer">
                                <?php if ($latest_tds && $latest_turbidity): ?>
                                    <div class="col-lg-3 col-md-6 mb-3">
                                        <div class="sensor-reading-card <?= ($latest_tds['tds_value'] > 1000) ? 'danger' : 'live' ?>">
                                            <div class="sensor-icon text-<?= ($latest_tds['tds_value'] > 1000) ? 'danger' : 'success' ?>">
                                                <i class="bi bi-droplet-half"></i>
                                            </div>
                                            <div class="sensor-value text-<?= ($latest_tds['tds_value'] > 1000) ? 'danger' : 'success' ?>">
                                                <?= number_format($latest_tds['tds_value'], 1) ?>
                                            </div>
                                            <div class="sensor-label">TDS Level</div>
                                            <div class="sensor-unit"><?= number_format($latest_tds['tds_value'], 1) ?> ppm</div>
                                            <div class="sensor-unit">Last: <?= date('H:i:s', strtotime($latest_tds['reading_time'])) ?></div>
                                        </div>
                                    </div>
                                    <div class="col-lg-3 col-md-6 mb-3">
                                        <div class="sensor-reading-card <?= ($latest_turbidity['ntu_value'] > 5) ? 'danger' : 'live' ?>">
                                            <div class="sensor-icon text-<?= ($latest_turbidity['ntu_value'] > 5) ? 'danger' : 'success' ?>">
                                                <i class="bi bi-eye"></i>
                                            </div>
                                            <div class="sensor-value text-<?= ($latest_turbidity['ntu_value'] > 5) ? 'danger' : 'success' ?>">
                                                <?= number_format($latest_turbidity['ntu_value'], 2) ?>
                                            </div>
                                            <div class="sensor-label">Turbidity</div>
                                            <div class="sensor-unit"><?= number_format($latest_turbidity['ntu_value'], 2) ?> NTU</div>
                                            <div class="sensor-unit">Last: <?= date('H:i:s', strtotime($latest_turbidity['reading_time'])) ?></div>
                                        </div>
                                    </div>
                                    <div class="col-lg-3 col-md-6 mb-3">
                                        <div class="sensor-reading-card live">
                                            <div class="sensor-icon text-info">
                                                <i class="bi bi-thermometer-half"></i>
                                            </div>
                                            <div class="sensor-value text-info">
                                                <?= number_format($latest_tds['voltage'], 2) ?>
                                            </div>
                                            <div class="sensor-label">TDS Voltage</div>
                                            <div class="sensor-unit"><?= number_format($latest_tds['voltage'], 2) ?> V</div>
                                            <div class="sensor-unit">Analog: <?= $latest_tds['analog_value'] ?></div>
                                        </div>
                                    </div>
                                    <div class="col-lg-3 col-md-6 mb-3">
                                        <div class="sensor-reading-card <?= ($latest_turbidity['water_quality'] == 'bad') ? 'danger' : 'live' ?>">
                                            <div class="sensor-icon text-<?= ($latest_turbidity['water_quality'] == 'bad') ? 'danger' : 'success' ?>">
                                                <i class="bi bi-shield-check"></i>
                                            </div>
                                            <div class="sensor-value text-<?= ($latest_turbidity['water_quality'] == 'bad') ? 'danger' : 'success' ?>">
                                                <?= ucfirst($latest_turbidity['water_quality']) ?>
                                            </div>
                                            <div class="sensor-label">Water Quality</div>
                                            <div class="sensor-unit">Last Updated:</div>
                                            <div class="sensor-unit"><?= date('H:i:s', strtotime($latest_turbidity['reading_time'])) ?></div>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="col-12">
                                        <div class="alert alert-warning text-center">
                                            <i class="bi bi-exclamation-triangle me-2"></i>
                                            No live sensor data available. Check your sensor connections.
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="content-card mb-4">
                        <div class="card-header">
                            <h2 class="mb-0"><i class="bi bi-lightning me-2"></i>Quick Actions</h2>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3 mb-3">
                                    <button class="btn btn-primary w-100" onclick="openWaterTestModal()">
                                        <i class="bi bi-plus-circle me-2"></i>
                                        Submit New Reading
                                    </button>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <button class="btn btn-success w-100" onclick="syncSensorData()">
                                        <i class="bi bi-arrow-clockwise me-2"></i>
                                        Refresh Data
                                    </button>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <button class="btn btn-info w-100" onclick="viewPredictions()">
                                        <i class="bi bi-cpu me-2"></i>
                                        View Predictions
                                    </button>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <button class="btn btn-warning w-100" onclick="exportData()">
                                        <i class="bi bi-download me-2"></i>
                                        Export Data
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Analytics Tab -->
                <div class="tab-pane fade" id="analytics" role="tabpanel">
                    <div class="content-card mb-4">
                        <div class="card-header">
                            <h2 class="mb-0"><i class="bi bi-graph-up me-2"></i>Water Quality Trends</h2>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-lg-6 mb-4">
                                    <h5>TDS Levels - Last 24 Hours</h5>
                                    <div class="chart-container">
                                        <canvas id="tdsChart"></canvas>
                                    </div>
                                </div>
                                <div class="col-lg-6 mb-4">
                                    <h5>Turbidity Levels - Last 24 Hours</h5>
                                    <div class="chart-container">
                                        <canvas id="turbidityChart"></canvas>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-lg-6 mb-4">
                                    <h5>Water Quality Distribution</h5>
                                    <div class="chart-container">
                                        <canvas id="qualityChart"></canvas>
                                    </div>
                                </div>
                                <div class="col-lg-6 mb-4">
                                    <h5>Average TDS by Hour</h5>
                                    <div class="chart-container">
                                        <canvas id="hourlyTdsChart"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Predictions Tab -->
                <div class="tab-pane fade" id="predictions" role="tabpanel">
                    <div class="content-card mb-4">
                        <div class="card-header">
                            <h2 class="mb-0"><i class="bi bi-cpu me-2"></i>Predictive Analytics</h2>
                        </div>
                        <div class="card-body">
                            <div class="row" id="predictionsContainer">
                                <div class="col-12 text-center py-4">
                                    <div class="spinner-border text-primary" role="status">
                                        <span class="visually-hidden">Loading predictions...</span>
                                    </div>
                                    <p class="mt-2 text-muted">Loading predictive analytics...</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- History Tab -->
                <div class="tab-pane fade" id="history" role="tabpanel">
                    <div class="content-card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h2 class="mb-0"><i class="bi bi-list-ul me-2"></i>Recent Water Quality Readings</h2>
                            <div class="btn-group" role="group">
                                <button type="button" class="btn btn-outline-primary btn-sm active" data-filter="all">
                                    All
                                </button>
                                <button type="button" class="btn btn-outline-primary btn-sm" data-filter="safe">
                                    Safe
                                </button>
                                <button type="button" class="btn btn-outline-primary btn-sm" data-filter="unsafe">
                                    Unsafe
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="data-table" id="readingsTable">
                                    <thead>
                                        <tr>
                                            <th>Date & Time</th>
                                            <th>Location</th>
                                            <th>Source</th>
                                            <th>TDS (ppm)</th>
                                            <th>Turbidity (NTU)</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($readings)): ?>
                                            <?php foreach ($readings as $reading): ?>
                                                <tr data-status="<?= strtolower($reading['status']) ?>">
                                                    <td><?= date('M j, Y H:i', strtotime($reading['recorded_at'])) ?></td>
                                                    <td><?= htmlspecialchars($reading['location_name']) ?></td>
                                                    <td><?= htmlspecialchars($reading['source']) ?></td>
                                                    <td><?= number_format($reading['tds_value'], 1) ?></td>
                                                    <td><?= number_format($reading['turbidity_value'], 2) ?></td>
                                                    <td>
                                                        <span class="status-badge status-<?= strtolower($reading['status']) ?>">
                                                            <?= $reading['status'] ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <button class="btn btn-sm btn-outline-primary" onclick="viewReadingDetails(<?= $reading['id'] ?>)">
                                                            <i class="bi bi-eye"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="8" class="text-center py-4 text-muted">
                                                    <i class="bi bi-inbox display-4 d-block mb-2"></i>
                                                    No water quality readings found
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        // Sidebar functionality
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.querySelector('.main-content');

            sidebar.classList.toggle('collapsed');
            mainContent.classList.toggle('sidebar-collapsed');

            if (window.innerWidth <= 992) {
                sidebar.classList.toggle('show');
            }
        });

        // Logout button functionality
        document.getElementById('logoutBtn').addEventListener('click', function(e) {
            e.preventDefault();
            const logoutModal = new bootstrap.Modal(document.getElementById('logoutConfirmModal'));
            logoutModal.show();
        });

        // Filter buttons
        document.querySelectorAll('[data-filter]').forEach(button => {
            button.addEventListener('click', function() {
                document.querySelectorAll('[data-filter]').forEach(btn => btn.classList.remove('active'));
                this.classList.add('active');
                
                const filter = this.dataset.filter;
                const rows = document.querySelectorAll('#readingsTable tbody tr');
                
                rows.forEach(row => {
                    if (filter === 'all' || row.dataset.status === filter) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });
        });

        // Load TDS and Turbidity data from API
        function loadSensorCharts() {
            // Fetch TDS data
            fetch('sensor/device/tds/get_latest_data.php')
                .then(response => response.json())
                .then(data => {
                    if (data.readings) {
                        createTDSChart(data.readings);
                    }
                })
                .catch(error => console.error('Error loading TDS data:', error));

            // Fetch Turbidity data
            fetch('sensor/device/tds/get_turbidity_data.php')
                .then(response => response.json())
                .then(data => {
                    if (data.readings) {
                        createTurbidityChart(data.readings);
                        createQualityChart(data.readings);
                    }
                })
                .catch(error => console.error('Error loading turbidity data:', error));
        }

        // Create TDS Chart
        function createTDSChart(readings) {
            const ctx = document.getElementById('tdsChart');
            if (!ctx) return;

            const last24Hours = readings.slice(0, 50).reverse();
            const labels = last24Hours.map(r => new Date(r.reading_time).toLocaleTimeString());
            const data = last24Hours.map(r => r.tds_value);

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'TDS (ppm)',
                        data: data,
                        borderColor: '#3b82f6',
                        backgroundColor: 'rgba(59, 130, 246, 0.1)',
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        }

        // Create Turbidity Chart
        function createTurbidityChart(readings) {
            const ctx = document.getElementById('turbidityChart');
            if (!ctx) return;

            const last24Hours = readings.slice(0, 50).reverse();
            const labels = last24Hours.map(r => new Date(r.reading_time).toLocaleTimeString());
            const data = last24Hours.map(r => r.ntu_value);

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Turbidity (NTU)',
                        data: data,
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 129, 0.1)',
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        }

        // Create Quality Distribution Chart
        function createQualityChart(readings) {
            const ctx = document.getElementById('qualityChart');
            if (!ctx) return;

            const qualityCounts = {
                good: 0,
                warning: 0,
                bad: 0
            };

            readings.forEach(r => {
                qualityCounts[r.water_quality]++;
            });

            new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['Good', 'Warning', 'Poor'],
                    datasets: [{
                        data: [qualityCounts.good, qualityCounts.warning, qualityCounts.bad],
                        backgroundColor: ['#10b981', '#f59e0b', '#ef4444']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
        }

        // Load predictions
        function loadPredictions() {
            fetch('sensor/predict_water_quality_online.php?horizon=6')
                .then(response => response.json())
                .then(data => {
                    displayPredictions(data);
                })
                .catch(error => {
                    console.error('Error loading predictions:', error);
                    document.getElementById('predictionsContainer').innerHTML = `
                        <div class="col-12">
                            <div class="alert alert-danger">
                                <i class="bi bi-exclamation-triangle me-2"></i>
                                Failed to load predictions. Please try again later.
                            </div>
                        </div>
                    `;
                });
        }

        // Display predictions
        function displayPredictions(data) {
            if (!data.predictions) {
                return;
            }

            const { tds, turbidity, quality_risk } = data.predictions;
            const alerts = data.alerts || [];

            let html = `
                <div class="col-lg-6 mb-4">
                    <div class="prediction-card">
                        <h4><i class="bi bi-droplet-half me-2"></i>TDS Prediction</h4>
                        <div class="prediction-value">
                            ${tds.predicted} ppm
                            <span class="trend-indicator trend-${tds.trend}">
                                <i class="bi bi-arrow-${tds.trend === 'increasing' ? 'up' : tds.trend === 'decreasing' ? 'down' : 'right'}"></i>
                                ${tds.trend}
                            </span>
                        </div>
                        <p class="mb-1">Current: ${tds.current} ppm</p>
                        <p class="mb-0">Range: ${tds.confidence_lower} - ${tds.confidence_upper} ppm</p>
                        <p class="mb-0">Forecast: Next ${tds.horizon_hours} hours</p>
                    </div>
                </div>
                <div class="col-lg-6 mb-4">
                    <div class="prediction-card">
                        <h4><i class="bi bi-eye me-2"></i>Turbidity Prediction</h4>
                        <div class="prediction-value">
                            ${turbidity.predicted} NTU
                            <span class="trend-indicator trend-${turbidity.trend}">
                                <i class="bi bi-arrow-${turbidity.trend === 'increasing' ? 'up' : turbidity.trend === 'decreasing' ? 'down' : 'right'}"></i>
                                ${turbidity.trend}
                            </span>
                        </div>
                        <p class="mb-1">Current: ${turbidity.current} NTU</p>
                        <p class="mb-0">Range: ${turbidity.confidence_lower} - ${turbidity.confidence_upper} NTU</p>
                        <p class="mb-0">Forecast: Next ${turbidity.horizon_hours} hours</p>
                    </div>
                </div>
                <div class="col-12">
                    <h4>Quality Risk Assessment</h4>
                    <div class="alert alert-${quality_risk.risk_score > 40 ? 'danger' : quality_risk.risk_score > 20 ? 'warning' : 'success'}">
                        <strong>Predicted Quality:</strong> ${quality_risk.predicted_quality}<br>
                        <strong>Risk Score:</strong> ${quality_risk.risk_score}%<br>
                        <strong>Confidence:</strong> ${(quality_risk.confidence * 100).toFixed(0)}%
                    </div>
                </div>
            `;

            if (alerts.length > 0) {
                html += '<div class="col-12"><h4>Alerts</h4>';
                alerts.forEach(alert => {
                    html += `
                        <div class="alert-card alert-${alert.type}">
                            <strong><i class="bi bi-exclamation-triangle me-2"></i>${alert.type.toUpperCase()}</strong>
                            <p class="mb-0">${alert.message}</p>
                        </div>
                    `;
                });
                html += '</div>';
            }

            document.getElementById('predictionsContainer').innerHTML = html;
        }

        function syncSensorData() {
            Swal.fire({
                title: 'Syncing...',
                text: 'Refreshing sensor data',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            setTimeout(() => {
                location.reload();
            }, 1000);
        }

        function viewPredictions() {
            document.querySelector('#predictions-tab').click();
        }

        function exportData() {
            Swal.fire({
                title: 'Export Data',
                text: 'This feature will export all water quality data to CSV format.',
                icon: 'info',
                confirmButtonText: 'OK'
            });
        }

        function openWaterTestModal() {
            Swal.fire({
                title: 'Submit Water Quality Reading',
                html: `
                    <div class="mb-3">
                        <label class="form-label">Location</label>
                        <select class="form-select" id="testLocation">
                            <option value="">Select Location</option>
                            <?php foreach ($locations as $location): ?>
                                <option value="<?= $location['location_id'] ?>"><?= htmlspecialchars($location['location_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">TDS Level (ppm)</label>
                        <input type="number" class="form-control" id="tdsLevel" placeholder="Enter TDS level">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Turbidity (NTU)</label>
                        <input type="number" class="form-control" id="turbidityLevel" step="0.1" placeholder="Enter turbidity level">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Remarks</label>
                        <textarea class="form-control" id="remarks" rows="3" placeholder="Enter any remarks..."></textarea>
                    </div>
                `,
                showCancelButton: true,
                confirmButtonText: 'Submit Reading',
                cancelButtonText: 'Cancel',
                preConfirm: () => {
                    const location = document.getElementById('testLocation').value;
                    const tds = document.getElementById('tdsLevel').value;
                    const turbidity = document.getElementById('turbidityLevel').value;

                    if (!location || !tds || !turbidity) {
                        Swal.showValidationMessage('Please fill in all required fields');
                        return false;
                    }

                    return {
                        location_id: location,
                        tds_value: parseFloat(tds),
                        turbidity_value: parseFloat(turbidity)
                    };
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Success!',
                        text: 'Reading submitted successfully.',
                        icon: 'success'
                    }).then(() => location.reload());
                }
            });
        }

        function viewReadingDetails(id) {
            Swal.fire({
                title: 'Reading Details',
                text: 'Detailed reading information would be displayed here.',
                icon: 'info',
                confirmButtonText: 'OK'
            });
        }

        // Auto-populate location when client is selected
        const clientSelect = document.getElementById('client_id');
        const locationInput = document.getElementById('location');
        
        if (clientSelect && locationInput) {
            clientSelect.addEventListener('change', function() {
                const selectedOption = this.options[this.selectedIndex];
                const clientAddress = selectedOption.getAttribute('data-address');
                
                if (clientAddress && clientAddress !== 'null' && clientAddress !== '') {
                    locationInput.value = clientAddress;
                    // Add a subtle animation to show the field was updated
                    locationInput.style.transition = 'background-color 0.3s ease';
                    locationInput.style.backgroundColor = '#d1fae5';
                    setTimeout(() => {
                        locationInput.style.backgroundColor = '';
                    }, 1000);
                } else {
                    locationInput.value = '';
                }
            });
        }

        // Initialize the page
        document.addEventListener('DOMContentLoaded', function() {
            // Load charts when Analytics tab is shown
            document.querySelector('#analytics-tab').addEventListener('shown.bs.tab', function() {
                loadSensorCharts();
            });

            // Load predictions when Predictions tab is shown
            document.querySelector('#predictions-tab').addEventListener('shown.bs.tab', function() {
                loadPredictions();
            });

            // Auto-refresh sensor data every 30 seconds (only on live tab)
            setInterval(() => {
                if (document.querySelector('#live-tab').classList.contains('active')) {
                    // Silently refresh data
                    location.reload();
                }
            }, 30000);
        });
    </script>
</body>
</html>

