<?php
session_start();
require_once 'db.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$admin_id = $_SESSION['user_id'];
$admin_name = $_SESSION['name'] ?? $_SESSION['username'] ?? 'Admin';
$username = $_SESSION['username'] ?? 'Admin';

// Handle verification action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'verify') {
        $test_id = intval($_POST['test_id']);
        $admin_remarks = $_POST['admin_remarks'] ?? '';
        
        $stmt = $conn->prepare("UPDATE water_quality SET verified_by = ?, verified_at = NOW(), admin_remarks = ? WHERE id = ?");
        $stmt->bind_param("isi", $admin_id, $admin_remarks, $test_id);
        
        if ($stmt->execute()) {
            // Get test details for notification
            $test_query = $conn->query("SELECT client_id, status, location FROM water_quality WHERE id = $test_id");
            $test_data = $test_query->fetch_assoc();
            
            // Create notification for client
            $notif_message = "Your water quality test for location '{$test_data['location']}' has been verified. Status: {$test_data['status']}";
            $notif_stmt = $conn->prepare("INSERT INTO water_quality_notifications (client_id, water_quality_id, notification_type, message, sent_via) VALUES (?, ?, 'verification', ?, 'in_app')");
            $notif_stmt->bind_param("iis", $test_data['client_id'], $test_id, $notif_message);
            $notif_stmt->execute();
            
            $_SESSION['success_message'] = "Water quality test verified successfully!";
        } else {
            $_SESSION['error_message'] = "Error verifying test.";
        }
        $stmt->close();
    } elseif ($_POST['action'] === 'update_status') {
        $test_id = intval($_POST['test_id']);
        $new_status = $_POST['status'];
        $admin_remarks = $_POST['admin_remarks'] ?? '';
        
        $stmt = $conn->prepare("UPDATE water_quality SET status = ?, verified_by = ?, verified_at = NOW(), admin_remarks = ? WHERE id = ?");
        $stmt->bind_param("sisi", $new_status, $admin_id, $admin_remarks, $test_id);
        
        if ($stmt->execute()) {
            $_SESSION['success_message'] = "Water quality status updated successfully!";
        } else {
            $_SESSION['error_message'] = "Error updating status.";
        }
        $stmt->close();
    }
    header("Location: admin_water_quality_monitoring.php");
    exit();
}

// Get filters
$filter_client = $_GET['client_id'] ?? '';
$filter_status = $_GET['status'] ?? '';
$filter_verified = $_GET['verified'] ?? '';
$filter_date_from = $_GET['date_from'] ?? '';
$filter_date_to = $_GET['date_to'] ?? '';
$search = $_GET['search'] ?? '';

// Build query with filters
$query = "
    SELECT 
        wq.*,
        c.name as client_name,
        c.email as client_email,
        fw.name as field_worker_name,
        fw.username as field_worker_username,
        v.name as verified_by_name
    FROM water_quality wq
    LEFT JOIN clients c ON wq.client_id = c.client_id
    LEFT JOIN users fw ON wq.field_worker_id = fw.id
    LEFT JOIN users v ON wq.verified_by = v.id
    WHERE 1=1
";

$params = [];
$types = '';

if ($filter_client) {
    $query .= " AND wq.client_id = ?";
    $params[] = $filter_client;
    $types .= 'i';
}

if ($filter_status) {
    $query .= " AND wq.status = ?";
    $params[] = $filter_status;
    $types .= 's';
}

if ($filter_verified === 'verified') {
    $query .= " AND wq.verified_by IS NOT NULL";
} elseif ($filter_verified === 'pending') {
    $query .= " AND wq.verified_by IS NULL";
}

if ($filter_date_from) {
    $query .= " AND DATE(wq.recorded_at) >= ?";
    $params[] = $filter_date_from;
    $types .= 's';
}

if ($filter_date_to) {
    $query .= " AND DATE(wq.recorded_at) <= ?";
    $params[] = $filter_date_to;
    $types .= 's';
}

if ($search) {
    $query .= " AND (c.name LIKE ? OR wq.location LIKE ? OR fw.name LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'sss';
}

$query .= " ORDER BY wq.verified_by IS NOT NULL ASC, wq.recorded_at DESC LIMIT 100";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Get clients for filter dropdown
$clients = $conn->query("SELECT client_id, name FROM clients WHERE status = 'active' ORDER BY name")->fetch_all(MYSQLI_ASSOC);

// Get statistics
$stats_query = "
    SELECT 
        COUNT(*) as total_tests,
        SUM(CASE WHEN status = 'Safe' THEN 1 ELSE 0 END) as safe_count,
        SUM(CASE WHEN status = 'Unsafe' THEN 1 ELSE 0 END) as unsafe_count,
        SUM(CASE WHEN verified_by IS NULL THEN 1 ELSE 0 END) as pending_verification,
        SUM(CASE WHEN verified_by IS NOT NULL THEN 1 ELSE 0 END) as verified_count,
        AVG(tds_value) as avg_tds,
        AVG(turbidity_value) as avg_turbidity
    FROM water_quality
    WHERE DATE(recorded_at) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
";
$stats = $conn->query($stats_query)->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Water Quality Monitoring | Admin Dashboard</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        :root {
            --primary-color: #3b82f6;
            --primary-dark: #2563eb;
            --secondary-color: #64748b;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --info-color: #0ea5e9;
            --light-bg: #f8fafc;
            --card-bg: #ffffff;
            --border-color: #e2e8f0;
            --text-primary: #1e293b;
            --text-secondary: #475569;
            --text-muted: #64748b;
            --shadow-sm: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px -1px rgba(0, 0, 0, 0.1);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -2px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --border-radius: 12px;
            --border-radius-lg: 16px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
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
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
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
            box-shadow: var(--shadow-sm);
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

        .sidebar-link .ms-auto {
            margin-left: auto;
        }

        #fieldWorkerSubmenu {
            transition: all 0.3s ease;
        }

        #fieldWorkerSubmenu .sidebar-link {
            padding: 0.5rem 1rem;
            font-size: 0.9rem;
            margin-bottom: 0.25rem;
        }

        #fieldWorkerSubmenu .sidebar-link:hover {
            background-color: rgba(59, 130, 246, 0.1);
            color: var(--primary-color);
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

        .content-card {
            background: var(--card-bg);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            margin-bottom: 2rem;
            border: 1px solid var(--border-color);
            transition: var(--transition);
            overflow: hidden;
        }

        .content-card:hover {
            box-shadow: var(--shadow-lg);
        }

        .card-header {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border-bottom: 2px solid var(--border-color);
            padding: 1.5rem 2rem;
            border-radius: var(--border-radius-lg) var(--border-radius-lg) 0 0;
        }

        .card-header h3 {
            margin: 0;
            font-weight: 700;
            font-size: 1.25rem;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .card-header h3 i {
            color: var(--primary-color);
            font-size: 1.5rem;
        }

        .card-body {
            padding: 2rem;
        }

        .page-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            border-radius: var(--border-radius-lg);
            padding: 2.5rem 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-lg);
            position: relative;
            overflow: hidden;
        }

        .page-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
            border-radius: 50%;
        }

        .page-header::after {
            content: '';
            position: absolute;
            bottom: -30%;
            left: -5%;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.05) 0%, transparent 70%);
            border-radius: 50%;
        }

        .page-header h1 {
            position: relative;
            z-index: 1;
            font-weight: 800;
            font-size: 2rem;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .page-header p {
            position: relative;
            z-index: 1;
            opacity: 0.95;
        }

        .stat-card {
            background: var(--card-bg);
            border-radius: var(--border-radius-lg);
            padding: 2rem 1.5rem;
            box-shadow: var(--shadow-sm);
            text-align: center;
            transition: var(--transition);
            border: 2px solid transparent;
            height: 100%;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), var(--primary-dark));
            transform: scaleX(0);
            transition: var(--transition);
        }

        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-lg);
            border-color: var(--border-color);
        }

        .stat-card:hover::before {
            transform: scaleX(1);
        }

        .stat-card .stat-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.9;
            transition: var(--transition);
        }

        .stat-card:hover .stat-icon {
            transform: scale(1.1);
            opacity: 1;
        }

        .stat-card .stat-number {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
            line-height: 1;
        }

        .stat-card .stat-label {
            color: var(--text-muted);
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-badge {
            padding: 0.4rem 1rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            transition: var(--transition);
        }

        .status-badge i {
            font-size: 0.875rem;
        }

        .status-safe {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            color: #155724;
            border: 1px solid #28a745;
        }

        .status-unsafe {
            background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
            color: #721c24;
            border: 1px solid #dc3545;
        }

        .verified-badge {
            background: linear-gradient(135deg, #d1ecf1 0%, #bee5eb 100%);
            color: #0c5460;
            border: 1px solid #17a2b8;
        }

        .pending-badge {
            background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
            color: #856404;
            border: 1px solid #ffc107;
        }

        .status-badge:hover {
            transform: scale(1.05);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
        }

        .quality-value {
            font-weight: 700;
            font-size: 1rem;
            padding: 0.375rem 0.75rem;
            border-radius: 0.5rem;
            display: inline-block;
        }

        .quality-good {
            color: #155724;
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            border: 1px solid #28a745;
        }

        .quality-warning {
            color: #856404;
            background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
            border: 1px solid #ffc107;
        }

        .quality-danger {
            color: #721c24;
            background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
            border: 1px solid #dc3545;
        }

        .client-info strong {
            color: var(--primary-color);
            font-weight: 700;
        }

        .client-info small {
            display: block;
            margin-top: 0.25rem;
        }

        .client-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 12px;
            background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
            border: 1px solid #3b82f6;
            border-radius: 8px;
            font-weight: 600;
            color: #1e40af;
        }

        .client-id {
            background: #3b82f6;
            color: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 700;
        }

        .worker-info {
            font-size: 0.875rem;
        }

        .worker-info strong {
            color: var(--text-primary);
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
        }

        .empty-state i {
            font-size: 4rem;
            color: var(--text-muted);
            opacity: 0.5;
            margin-bottom: 1rem;
        }

        .empty-state p {
            color: var(--text-muted);
            font-size: 1.125rem;
            margin: 0;
        }

        .filter-summary {
            background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
            border: 1px solid #3b82f6;
            border-radius: var(--border-radius);
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .filter-summary i {
            color: var(--primary-color);
            font-size: 1.25rem;
        }

        .filter-summary strong {
            color: var(--primary-color);
        }

        .action-buttons {
            display: flex;
            gap: 0.375rem;
            justify-content: center;
        }

        .action-buttons .btn {
            padding: 0.5rem 0.75rem;
            font-size: 0.875rem;
            border-radius: 0.5rem;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 2.5rem;
        }

        .action-buttons .btn:hover {
            transform: translateY(-2px) scale(1.05);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .action-buttons .btn i {
            font-size: 1rem;
        }

        .table-responsive {
            border-radius: var(--border-radius);
            box-shadow: 0 0 0 1px var(--border-color);
        }

        .table {
            margin-bottom: 0;
        }

        .table thead {
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .table th {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            font-weight: 700;
            color: var(--text-primary);
            padding: 1.25rem 1rem;
            border: none;
            font-size: 0.8125rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            white-space: nowrap;
        }

        .table td {
            padding: 1.25rem 1rem;
            border-bottom: 1px solid var(--border-color);
            vertical-align: middle;
            font-size: 0.9375rem;
        }

        .table tbody tr {
            transition: var(--transition);
        }

        .table tbody tr:hover {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            transform: scale(1.01);
        }

        .table tbody tr:last-child td {
            border-bottom: none;
        }

        /* Modal Styles */
        .modal-content {
            border: none;
            border-radius: 20px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .modal-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            border-radius: 20px 20px 0 0;
            border-bottom: none;
            padding: 1.5rem 2rem;
        }

        .modal-header.bg-success {
            background: linear-gradient(135deg, var(--success-color) 0%, #059669 100%);
        }

        .modal-header.bg-warning {
            background: linear-gradient(135deg, var(--warning-color) 0%, #d97706 100%);
        }

        .modal-title {
            font-weight: 600;
            display: flex;
            align-items: center;
        }

        .modal-title i {
            margin-right: 0.75rem;
        }

        .modal-header .btn-close {
            filter: invert(1);
            opacity: 0.8;
        }

        .modal-header .btn-close:hover {
            opacity: 1;
        }

        .modal-body {
            padding: 2rem;
        }

        .modal-footer {
            border-top: 1px solid var(--border-color);
            padding: 1.5rem 2rem;
            border-radius: 0 0 20px 20px;
        }

        .form-label {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .form-control,
        .form-select {
            border: 2px solid var(--border-color);
            border-radius: var(--border-radius);
            padding: 0.875rem 1rem;
            transition: var(--transition);
            font-size: 0.9375rem;
            background-color: #fff;
        }

        .form-control:hover,
        .form-select:hover {
            border-color: #cbd5e1;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
            outline: none;
        }

        .form-label {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-label i {
            color: var(--primary-color);
        }

        .alert {
            border: none;
            border-radius: var(--border-radius);
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow-sm);
            display: flex;
            align-items: center;
        }

        .alert-success {
            background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
            color: #065f46;
            border-left: 4px solid var(--success-color);
        }

        .alert-danger {
            background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);
            color: #991b1b;
            border-left: 4px solid var(--danger-color);
        }

        .btn {
            border-radius: var(--border-radius);
            font-weight: 600;
            padding: 0.75rem 1.5rem;
            border: none;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.2);
            transition: var(--transition);
        }

        .btn:hover::before {
            left: 100%;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            box-shadow: 0 4px 6px rgba(59, 130, 246, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 16px rgba(59, 130, 246, 0.4);
        }

        .btn-success {
            background: linear-gradient(135deg, var(--success-color) 0%, #059669 100%);
            box-shadow: 0 4px 6px rgba(16, 185, 129, 0.3);
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 16px rgba(16, 185, 129, 0.4);
        }

        .btn-warning {
            background: linear-gradient(135deg, var(--warning-color) 0%, #d97706 100%);
            box-shadow: 0 4px 6px rgba(245, 158, 11, 0.3);
        }

        .btn-warning:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 16px rgba(245, 158, 11, 0.4);
        }

        .btn-danger {
            background: linear-gradient(135deg, var(--danger-color) 0%, #dc2626 100%);
            box-shadow: 0 4px 6px rgba(239, 68, 68, 0.3);
        }

        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 16px rgba(239, 68, 68, 0.4);
        }

        .btn-secondary {
            background: linear-gradient(135deg, var(--secondary-color) 0%, #475569 100%);
            box-shadow: 0 4px 6px rgba(100, 116, 139, 0.3);
        }

        .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 16px rgba(100, 116, 139, 0.4);
        }

        .stat-total .stat-icon, .stat-total .stat-number {
            color: var(--primary-color);
        }

        .stat-safe .stat-icon, .stat-safe .stat-number {
            color: var(--success-color);
        }

        .stat-pending .stat-icon, .stat-pending .stat-number {
            color: var(--warning-color);
        }

        .stat-unsafe .stat-icon, .stat-unsafe .stat-number {
            color: var(--danger-color);
        }

        @media (max-width: 992px) {
            .sidebar {
                position: fixed;
                transform: translateX(-100%);
            }

            .sidebar.show {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
                padding: 1.5rem;
            }
        }

        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.95);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 9999;
        }

        .loading-overlay.show {
            display: flex;
        }

        .loading-spinner {
            text-align: center;
        }

        .loading-spinner .spinner {
            width: 60px;
            height: 60px;
            border: 4px solid #e2e8f0;
            border-top-color: var(--primary-color);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .tooltip-custom {
            position: relative;
            display: inline-block;
        }

        .tooltip-custom .tooltiptext {
            visibility: hidden;
            width: 200px;
            background-color: var(--text-primary);
            color: #fff;
            text-align: center;
            border-radius: 6px;
            padding: 8px;
            position: absolute;
            z-index: 1;
            bottom: 125%;
            left: 50%;
            margin-left: -100px;
            opacity: 0;
            transition: opacity 0.3s;
            font-size: 0.75rem;
        }

        .tooltip-custom:hover .tooltiptext {
            visibility: visible;
            opacity: 1;
        }

        @media (max-width: 768px) {
            body {
                padding-top: 70px;
            }

            .main-content {
                padding: 1rem;
            }

            .page-header {
                padding: 1.5rem;
            }

            .page-header h1 {
                font-size: 1.75rem;
            }

            .stat-card {
                margin-bottom: 1rem;
            }

            .table {
                font-size: 0.875rem;
            }

            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand text-white fw-bold" href="dashboard.php">
                <i class="bi bi-droplet-half"></i> Water Quality System - Admin
            </a>
            <button class="sidebar-toggle" id="sidebarToggle">
                <i class="bi bi-list"></i>
            </button>
            <div class="navbar-nav ms-auto">
                <div class="d-flex align-items-center text-white">
                    <span class="me-3">Welcome, <?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?></span>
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
        <div class="sidebar" id="sidebar">
            <ul class="list-unstyled p-3">
                <li>
                    <a href="dashboard.php" class="sidebar-link">
                        <i class="bi bi-speedometer2"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="map.php" class="sidebar-link">
                        <i class="bi bi-map"></i>
                        <span>Map View</span>
                    </a>
                </li>
                <li>
                    <a href="admin_water_quality_monitoring.php" class="sidebar-link active">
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
                    <a href="fhsis_reports.php" class="sidebar-link">
                        <i class="bi bi-file-earmark-text"></i>
                        <span>FHSIS Reports</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content" id="mainContent">
            <!-- Page Header -->
            <div class="page-header">
                <h1 class="mb-2"><i class="bi bi-flask me-2"></i> Water Quality Monitoring</h1>
                <p class="mb-0">Monitor and verify water quality test results submitted by field workers</p>
            </div>

            <?php if (isset($_SESSION['success_message'])): ?>
            <div id="successMessage" style="display: none;"><?php echo htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?></div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle me-2"></i>
                <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <!-- Statistics Row -->
            <div class="row mb-4">
                <div class="col-lg-4 col-md-6 mb-3">
                    <div class="stat-card stat-pending">
                        <div class="stat-icon"><i class="bi bi-clock"></i></div>
                        <div class="stat-number"><?php echo number_format($stats['pending_verification']); ?></div>
                        <div class="stat-label">Pending Verification</div>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6 mb-3">
                    <div class="stat-card stat-safe">
                        <div class="stat-icon"><i class="bi bi-check-circle"></i></div>
                        <div class="stat-number"><?php echo number_format($stats['safe_count']); ?></div>
                        <div class="stat-label">Safe Water</div>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6 mb-3">
                    <div class="stat-card stat-unsafe">
                        <div class="stat-icon"><i class="bi bi-exclamation-triangle"></i></div>
                        <div class="stat-number"><?php echo number_format($stats['unsafe_count']); ?></div>
                        <div class="stat-label">Unsafe Water</div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="content-card">
                <div class="card-header">
                    <h3 class="mb-0"><i class="bi bi-filter me-2"></i> Filters</h3>
                </div>
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label"><i class="bi bi-person"></i> Client</label>
                            <select name="client_id" class="form-select">
                                <option value="">All Clients</option>
                                <?php foreach ($clients as $client): ?>
                                <option value="<?php echo $client['client_id']; ?>" <?php echo $filter_client == $client['client_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($client['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label"><i class="bi bi-shield-check"></i> Status</label>
                            <select name="status" class="form-select">
                                <option value="">All Status</option>
                                <option value="Safe" <?php echo $filter_status === 'Safe' ? 'selected' : ''; ?>>✓ Safe</option>
                                <option value="Unsafe" <?php echo $filter_status === 'Unsafe' ? 'selected' : ''; ?>>⚠ Unsafe</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label"><i class="bi bi-patch-check"></i> Verification</label>
                            <select name="verified" class="form-select">
                                <option value="">All</option>
                                <option value="verified" <?php echo $filter_verified === 'verified' ? 'selected' : ''; ?>>✓ Verified</option>
                                <option value="pending" <?php echo $filter_verified === 'pending' ? 'selected' : ''; ?>>⏳ Pending</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label"><i class="bi bi-calendar"></i> Date From</label>
                            <input type="date" name="date_from" class="form-control" value="<?php echo htmlspecialchars($filter_date_from); ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label"><i class="bi bi-calendar-check"></i> Date To</label>
                            <input type="date" name="date_to" class="form-control" value="<?php echo htmlspecialchars($filter_date_to); ?>">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label"><i class="bi bi-search"></i> Search</label>
                            <input type="text" name="search" class="form-control" placeholder="🔍 Search by client name, location, or field worker..." value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-12">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-search me-1"></i> Apply Filters</button>
                            <a href="admin_water_quality_monitoring.php" class="btn btn-secondary"><i class="bi bi-arrow-clockwise me-1"></i> Reset</a>
                            <a href="export_water_quality.php?<?php echo http_build_query($_GET); ?>" class="btn btn-success float-end"><i class="bi bi-file-earmark-excel me-1"></i> Export to Excel</a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Water Quality Tests Table -->
            <div class="content-card">
                <div class="card-header">
                    <h3 class="mb-0"><i class="bi bi-table me-2"></i> Water Quality Test Results</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Client</th>
                                    <th>Location</th>
                                    <th>TDS (ppm)</th>
                                    <th>Turbidity (NTU)</th>
                                    <th>Status</th>
                                    <th>Field Worker</th>
                                    <th>Recorded At</th>
                                    <th>Verification</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($result->num_rows > 0): ?>
                                    <?php while ($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><strong>#<?php echo $row['id']; ?></strong></td>
                                        <td>
                                            <div class="client-badge">
                                                <span class="client-id">ID: <?php echo $row['client_id']; ?></span>
                                                <span><?php echo htmlspecialchars($row['client_name']); ?></span>
                                            </div>
                                            <small class="text-muted d-block mt-1">
                                                <i class="bi bi-envelope me-1"></i><?php echo htmlspecialchars($row['client_email']); ?>
                                            </small>
                                        </td>
                                        <td><i class="bi bi-geo-alt text-primary me-1"></i><?php echo htmlspecialchars($row['location']); ?></td>
                                        <td class="text-center">
                                            <span class="quality-value <?php echo $row['tds_value'] <= 300 ? 'quality-good' : ($row['tds_value'] <= 600 ? 'quality-warning' : 'quality-danger'); ?>">
                                                <?php echo number_format($row['tds_value'], 2); ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <span class="quality-value <?php echo $row['turbidity_value'] <= 5 ? 'quality-good' : ($row['turbidity_value'] <= 25 ? 'quality-warning' : 'quality-danger'); ?>">
                                                <?php echo number_format($row['turbidity_value'], 2); ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <span class="status-badge status-<?php echo strtolower($row['status']); ?>">
                                                <i class="bi bi-<?php echo $row['status'] === 'Safe' ? 'shield-check' : 'exclamation-triangle'; ?>"></i>
                                                <?php echo $row['status']; ?>
                                            </span>
                                        </td>
                                        <td class="worker-info">
                                            <strong><i class="bi bi-person-badge me-1"></i><?php echo htmlspecialchars($row['field_worker_name'] ?? 'N/A'); ?></strong>
                                            <?php if ($row['field_worker_username']): ?>
                                            <small class="text-muted d-block">@<?php echo htmlspecialchars($row['field_worker_username']); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <i class="bi bi-calendar3 text-muted me-1"></i><?php echo date('M d, Y', strtotime($row['recorded_at'])); ?><br>
                                            <small class="text-muted"><i class="bi bi-clock me-1"></i><?php echo date('h:i A', strtotime($row['recorded_at'])); ?></small>
                                        </td>
                                        <td class="text-center">
                                            <?php if ($row['verified_by']): ?>
                                            <span class="status-badge verified-badge">
                                                <i class="bi bi-patch-check-fill"></i> Verified
                                            </span>
                                            <small class="text-muted d-block mt-1">by <?php echo htmlspecialchars($row['verified_by_name']); ?></small>
                                            <small class="text-muted"><?php echo date('M d, Y', strtotime($row['verified_at'])); ?></small>
                                            <?php else: ?>
                                            <span class="status-badge pending-badge">
                                                <i class="bi bi-hourglass-split"></i> Pending
                                            </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="action-buttons">
                                            <button class="btn btn-sm btn-primary" onclick="viewDetails(<?php echo $row['id']; ?>)" title="View Details">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                            <?php if (!$row['verified_by']): ?>
                                            <button class="btn btn-sm btn-success" onclick="verifyTest(<?php echo $row['id']; ?>)" title="Verify">
                                                <i class="bi bi-check"></i>
                                            </button>
                                            <?php endif; ?>
                                            <button class="btn btn-sm btn-warning" onclick="updateStatus(<?php echo $row['id']; ?>, '<?php echo $row['status']; ?>')" title="Update Status">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="12">
                                            <div class="empty-state">
                                                <i class="bi bi-inbox"></i>
                                                <p>No water quality test results found</p>
                                                <small class="text-muted">Try adjusting your filters or check back later for new test results</small>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div> <!-- End main-content -->
    </div> <!-- End main-container -->

<!-- View Details Modal -->
<div class="modal fade" id="detailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-info-circle"></i> Water Quality Test Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detailsContent">
                <div class="text-center">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2">Loading...</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Verify Modal -->
<div class="modal fade" id="verifyModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header bg-success">
                    <h5 class="modal-title"><i class="bi bi-check-circle"></i> Verify Water Quality Test</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="verify">
                    <input type="hidden" name="test_id" id="verify_test_id">
                    <div class="mb-3">
                        <label class="form-label">Admin Remarks (Optional)</label>
                        <textarea name="admin_remarks" class="form-control" rows="3" placeholder="Add any remarks or notes..."></textarea>
                    </div>
                    <div class="alert alert-success">
                        <i class="bi bi-info-circle me-2"></i> Verifying this test will notify the client that their water quality results have been reviewed and confirmed.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success"><i class="bi bi-check"></i> Verify Test</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Update Status Modal -->
<div class="modal fade" id="statusModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title"><i class="bi bi-pencil"></i> Update Water Quality Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="test_id" id="status_test_id">
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" id="status_value" class="form-select" required>
                            <option value="Safe">Safe</option>
                            <option value="Unsafe">Unsafe</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Admin Remarks</label>
                        <textarea name="admin_remarks" class="form-control" rows="3" placeholder="Explain reason for status change..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning"><i class="bi bi-save"></i> Update Status</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Loading Overlay -->
<div class="loading-overlay" id="loadingOverlay">
    <div class="loading-spinner">
        <div class="spinner"></div>
        <p class="mt-3 text-muted">Loading...</p>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Show SweetAlert for success messages
document.addEventListener('DOMContentLoaded', function() {
    const successMessage = document.getElementById('successMessage');
    if (successMessage && successMessage.textContent.trim()) {
        Swal.fire({
            icon: 'success',
            title: 'Success!',
            text: successMessage.textContent,
            confirmButtonText: 'OK',
            confirmButtonColor: '#10b981',
            timer: 5000,
            timerProgressBar: true,
            showConfirmButton: true
        });
    }
});

// Show loading overlay
function showLoading() {
    document.getElementById('loadingOverlay').classList.add('show');
}

// Hide loading overlay
function hideLoading() {
    document.getElementById('loadingOverlay').classList.remove('show');
}

// Sidebar toggle functionality
document.getElementById('sidebarToggle').addEventListener('click', function() {
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.getElementById('mainContent');
    sidebar.classList.toggle('collapsed');
    mainContent.classList.toggle('sidebar-collapsed');
});

// Logout button
document.getElementById('logoutBtn').addEventListener('click', function(e) {
    e.preventDefault();
    const logoutModal = new bootstrap.Modal(document.getElementById('logoutConfirmModal'));
    logoutModal.show();
});

function viewDetails(testId) {
    const modal = new bootstrap.Modal(document.getElementById('detailsModal'));
    modal.show();
    
    const detailsContent = document.getElementById('detailsContent');
    detailsContent.innerHTML = `
        <div class="text-center py-5">
            <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-3 text-muted fw-semibold">Loading test details...</p>
        </div>
    `;
    
    fetch(`api/get_water_quality_details.php?test_id=${testId}`)
        .then(response => response.json())
        .then(response => {
            if (response.success) {
                const data = response.data;
                let html = `
                    <!-- Enhanced Header Section -->
                    <div class="text-center mb-4 pb-3 border-bottom">
                        <h4 class="fw-bold text-primary mb-2">
                            <i class="bi bi-droplet-half me-2"></i>Water Quality Test Report
                        </h4>
                        <p class="text-muted mb-0">Test ID: #${data.id} | Recorded: ${data.recorded_at}</p>
                    </div>

                    <!-- Client & Field Worker Information -->
                    <div class="row mb-4">
                        <div class="col-md-6 mb-3">
                            <div class="p-4 border rounded-3 shadow-sm" style="background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%); border-left: 4px solid #3b82f6 !important;">
                                <h6 class="fw-bold mb-3 text-primary">
                                    <i class="bi bi-person-circle me-2"></i>Client Information
                                </h6>
                                <div class="mb-3">
                                    <small class="text-muted d-block mb-1">Client Name</small>
                                    <strong class="fs-6">${data.client_name}</strong>
                                </div>
                                <div class="mb-3">
                                    <small class="text-muted d-block mb-1">Email Address</small>
                                    <strong class="fs-6 text-break">${data.client_email}</strong>
                                </div>
                                <div>
                                    <small class="text-muted d-block mb-1">Test Location</small>
                                    <strong class="fs-6">
                                        <i class="bi bi-geo-alt text-primary me-1"></i>${data.location}
                                    </strong>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="p-4 border rounded-3 shadow-sm" style="background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%); border-left: 4px solid #10b981 !important;">
                                <h6 class="fw-bold mb-3 text-success">
                                    <i class="bi bi-person-badge me-2"></i>Field Worker
                                </h6>
                                <div class="mb-3">
                                    <small class="text-muted d-block mb-1">Worker Name</small>
                                    <strong class="fs-6">${data.field_worker_name || 'Not Assigned'}</strong>
                                </div>
                                <div class="mb-3">
                                    <small class="text-muted d-block mb-1">Username</small>
                                    <strong class="fs-6 text-muted">${data.field_worker_username ? '@' + data.field_worker_username : 'N/A'}</strong>
                                </div>
                                <div>
                                    <small class="text-muted d-block mb-1">Test Date & Time</small>
                                    <strong class="fs-6">
                                        <i class="bi bi-calendar-check text-success me-1"></i>${data.recorded_at}
                                    </strong>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Water Quality Measurements -->
                    <div class="mb-4">
                        <h6 class="fw-bold mb-3 text-primary">
                            <i class="bi bi-flask me-2"></i>Water Quality Measurements
                        </h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="stat-card p-4 text-center border rounded-3 shadow-sm" style="border: 2px solid #0ea5e9; background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);">
                                    <div class="stat-icon mb-2" style="color: #0ea5e9; font-size: 2rem;">
                                        <i class="bi bi-water"></i>
                                    </div>
                                    <div class="stat-label mb-1 fw-semibold" style="color: #0369a1; font-size: 0.9rem;">TOTAL DISSOLVED SOLIDS</div>
                                    <div class="stat-number fw-bold" style="font-size: 2rem; color: #0ea5e9;">${data.tds_value}</div>
                                    <small class="text-muted fw-semibold">ppm</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="stat-card p-4 text-center border rounded-3 shadow-sm" style="border: 2px solid #8b5cf6; background: linear-gradient(135deg, #faf5ff 0%, #f3e8ff 100%);">
                                    <div class="stat-icon mb-2" style="color: #8b5cf6; font-size: 2rem;">
                                        <i class="bi bi-droplet-half"></i>
                                    </div>
                                    <div class="stat-label mb-1 fw-semibold" style="color: #6d28d9; font-size: 0.9rem;">TURBIDITY</div>
                                    <div class="stat-number fw-bold" style="font-size: 2rem; color: #8b5cf6;">${data.turbidity_value}</div>
                                    <small class="text-muted fw-semibold">NTU</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Status & Verification Section -->
                    <div class="mb-4">
                        <h6 class="fw-bold mb-3 text-primary">
                            <i class="bi bi-clipboard-check me-2"></i>Status & Verification
                        </h6>
                        <div class="p-4 border rounded-3 shadow-sm" style="background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="p-3 border rounded-2" style="background: white;">
                                        <small class="text-muted d-block mb-2 fw-semibold">Water Quality Status</small>
                                        <span class="status-badge status-${data.status.toLowerCase()} fs-6">
                                            <i class="bi bi-${data.status === 'Safe' ? 'shield-check' : 'exclamation-triangle'} me-1"></i>
                                            ${data.status}
                                        </span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="p-3 border rounded-2" style="background: white;">
                                        <small class="text-muted d-block mb-2 fw-semibold">Verification Status</small>
                                        ${data.verified_by ? 
                                            '<span class="status-badge verified-badge fs-6"><i class="bi bi-patch-check-fill me-1"></i>Verified by ' + data.verified_by_name + '</span>' : 
                                            '<span class="status-badge pending-badge fs-6"><i class="bi bi-hourglass-split me-1"></i>Pending Verification</span>'
                                        }
                                    </div>
                                </div>
                                ${data.verified_at ? `
                                <div class="col-md-12">
                                    <div class="p-3 border rounded-2" style="background: white;">
                                        <small class="text-muted d-block mb-2 fw-semibold">Verification Date</small>
                                        <strong class="text-success">
                                            <i class="bi bi-calendar-check me-1"></i>${data.verified_at}
                                        </strong>
                                    </div>
                                </div>
                                ` : ''}
                                ${data.remarks ? `
                                <div class="col-md-12">
                                    <div class="p-3 border rounded-2" style="background: white;">
                                        <small class="text-muted d-block mb-2 fw-semibold">Field Worker Remarks</small>
                                        <p class="mb-0 text-dark lh-base">${data.remarks}</p>
                                    </div>
                                </div>
                                ` : ''}
                                ${data.admin_remarks ? `
                                <div class="col-md-12">
                                    <div class="p-3 border rounded-2" style="background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);">
                                        <small class="text-muted d-block mb-2 fw-semibold">Admin Remarks</small>
                                        <p class="mb-0 text-primary fw-semibold lh-base">${data.admin_remarks}</p>
                                    </div>
                                </div>
                                ` : ''}
                            </div>
                        </div>
                    </div>
                `;
                detailsContent.innerHTML = html;
            } else {
                detailsContent.innerHTML = '<div class="alert alert-danger">Error loading details: ' + response.error + '</div>';
            }
        })
        .catch(error => {
            detailsContent.innerHTML = '<div class="alert alert-danger">Error loading test details.</div>';
        });
}

function verifyTest(testId) {
    document.getElementById('verify_test_id').value = testId;
    const modal = new bootstrap.Modal(document.getElementById('verifyModal'));
    modal.show();
}

function updateStatus(testId, currentStatus) {
    document.getElementById('status_test_id').value = testId;
    document.getElementById('status_value').value = currentStatus;
    const modal = new bootstrap.Modal(document.getElementById('statusModal'));
    modal.show();
}
</script>

<!-- Prevent Browser Warning Script -->
<script>
// Prevent form resubmission warning
if (window.history.replaceState) {
    window.history.replaceState(null, null, window.location.href);
}

// Handle page show event (when navigating back from cache)
window.addEventListener('pageshow', function(event) {
    if (event.persisted) {
        window.location.reload();
    }
});

// Prevent back button issues on form submission pages
window.addEventListener('load', function() {
    if (typeof window.history.pushState === 'function') {
        window.history.pushState('forward', null, window.location.href);
    }
});

// Handle back button navigation
window.addEventListener('popstate', function(event) {
    if (event.state === 'forward') {
        window.location.href = window.location.href;
    }
});
</script>
</body>
</html>
<?php $conn->close(); ?>
