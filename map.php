<?php
session_start();
if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit();
}

$role = $_SESSION['role'];
$username = $_SESSION['username'];

include 'db.php';

// Fetch field workers for dropdowns and JavaScript
$field_workers_query = "SELECT id, username, name as full_name, email, is_active FROM users WHERE role = 'field_worker' ORDER BY name, username";
$field_workers_result = $conn->query($field_workers_query);
$field_workers = [];
if ($field_workers_result && $field_workers_result->num_rows > 0) {
    while ($row = $field_workers_result->fetch_assoc()) {
        $field_workers[] = $row;
    }
}

// Create field workers map for JavaScript
$fieldWorkersMap = [];
if (!empty($field_workers)) {
    foreach ($field_workers as $worker) {
        $fieldWorkersMap[$worker['id']] = $worker['full_name'] ?: $worker['username'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Map View | Admin Dashboard</title>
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

        /* Marquee Styles */
        .top-banner-marquee {
            display: flex;
            justify-content: center;
            overflow: hidden;
            white-space: nowrap;
            gap: 20px;
            position: fixed;
            width: 100%;
            padding: 4px;
            background-color: #007bff;
            z-index: 999;
            bottom: 0;
        }

        .banner-items {
            display: flex;
            gap: 35px;
            align-items: center;
            animation: marquee 60s linear infinite;
        }

        @keyframes marquee {
            0% {
                transform: translateX(100%);
            }

            100% {
                transform: translateX(-100%);
            }
        }

        .banner-inner-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .banner-inner-item h4 {
            font-size: 20px;
            line-height: 26px;
            color: #fff;
            font-weight: 400;
            margin: 0 !important;
            text-transform: uppercase;
        }

        .banner-inner-item img {
            width: 15px;
        }

        .page-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            border-radius: var(--border-radius-lg);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-md);
        }

        .content-card {
            background: var(--card-bg);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-sm);
            margin-bottom: 2rem;
            border: 1px solid var(--border-color);
        }

        .card-header {
            background: var(--light-bg);
            border-bottom: 1px solid var(--border-color);
            padding: 1.25rem 1.5rem;
            border-radius: var(--border-radius-lg) var(--border-radius-lg) 0 0;
        }

        .card-body {
            padding: 1.5rem;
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

        .btn-success {
            background: linear-gradient(135deg, var(--success-color) 0%, #059669 100%);
        }

        .btn-warning {
            background: linear-gradient(135deg, var(--warning-color) 0%, #d97706 100%);
        }

        .btn-danger {
            background: linear-gradient(135deg, var(--danger-color) 0%, #dc2626 100%);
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
            background-color: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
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
            transition: all 0.3s ease;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        /* Alert Styles */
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

        .alert i {
            font-size: 1.25rem;
            margin-right: 0.75rem;
        }

        /* Table Styles */
        .table {
            border-collapse: separate;
            border-spacing: 0;
            width: 100%;
        }

        .table th {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            font-weight: 600;
            padding: 1rem 1.25rem;
            text-align: left;
            border: none;
        }

        .table td {
            padding: 1rem 1.25rem;
            border-bottom: 1px solid var(--border-color);
            vertical-align: middle;
        }

        .table tr:hover {
            background-color: #f8fafc;
        }

        .table-hover tbody tr:hover {
            background-color: rgba(59, 130, 246, 0.05);
        }

        /* Toast Styles */
        .toast {
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-md);
            border: none;
        }

        .toast-header {
            background: transparent;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        /* Nav Tabs */
        .nav-tabs {
            border-bottom: 2px solid var(--border-color);
        }

        .nav-tabs .nav-link {
            border: none;
            color: var(--text-muted);
            font-weight: 500;
            padding: 1rem 1.5rem;
            border-radius: 0;
        }

        .nav-tabs .nav-link.active {
            color: var(--primary-color);
            background: transparent;
            border-bottom: 3px solid var(--primary-color);
        }

        .nav-tabs .nav-link:hover {
            color: var(--primary-dark);
            border-color: transparent;
        }

        /* Action Buttons */
        .btn-action {
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
        }

        /* Bubble animation inside header */
        .page-header {
            position: relative;
            overflow: hidden;
        }

        .page-header .bubble {
            position: absolute;
            bottom: -100px;
            background: rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            animation: rise 10s infinite ease-in;
        }

        @keyframes rise {
            0% {
                transform: translateY(0) scale(1);
                opacity: 0.7;
            }

            50% {
                opacity: 1;
            }

            100% {
                transform: translateY(-600px) scale(1.5);
                opacity: 0;
            }
        }

        @media (max-width: 992px) {
            .sidebar {
                position: fixed;
                top: 76px;
                left: 0;
                z-index: 1000;
                transform: translateX(-100%);
                height: calc(100vh - 76px);
                box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
            }

            .sidebar.show {
                transform: translateX(0);
            }
            
            .sidebar-link {
                padding: 1rem;
                font-size: 1.1rem;
            }
            
            .sidebar-link i {
                font-size: 1.5rem;
                margin-right: 1rem;
            }

            .main-content {
                margin-left: 0;
                padding: 1.5rem;
            }

            .overlay {
                display: none;
                position: fixed;
                top: 76px;
                left: 0;
                right: 0;
                bottom: 0;
                background-color: rgba(0, 0, 0, 0.5);
                z-index: 999;
            }

            .overlay.show {
                display: block;
            }
        }

        @media (max-width: 768px) {
            body {
                padding-top: 70px;
            }

            .navbar {
                padding: 0.5rem 1rem;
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

            .modal-body {
                padding: 1.5rem;
            }
        }

        /* Map specific styles */
        #map {
            height: calc(100vh - 200px);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-sm);
        }

        .footer {
            display: none;
        }

        /* Print Styles for Water Survey Form */
        @media print {
            body * {
                visibility: hidden;
            }
            
            .printable-survey, .printable-survey * {
                visibility: visible;
            }
            
            .printable-survey {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                background: white;
                padding: 20px;
                font-size: 12px;
                line-height: 1.4;
            }
            
            .printable-survey .form-label {
                font-weight: bold;
                margin-bottom: 2px;
            }
            
            .printable-survey .form-control {
                border: 1px solid #000;
                padding: 4px;
                margin-bottom: 8px;
                background: white;
            }
            
            .printable-survey .row {
                margin-bottom: 10px;
            }
            
            .printable-survey h5 {
                color: #000;
                border-bottom: 2px solid #000;
                padding-bottom: 5px;
                margin-bottom: 15px;
            }
            
            .printable-survey .alert {
                border: 1px solid #000;
                background: #f8f9fa;
                padding: 10px;
                margin-bottom: 15px;
            }
            
            .printable-survey .btn {
                display: none;
            }
            
            .printable-survey .modal-header,
            .printable-survey .modal-footer {
                border: none;
                padding: 0;
                margin: 0;
            }
            
            .printable-survey .modal-body {
                padding: 0;
            }
            
            .printable-survey .table {
                font-size: 10px;
            }
            
            .printable-survey .table th,
            .printable-survey .table td {
                border: 1px solid #000;
                padding: 4px;
            }
        }

        /* Splash Screen Styles */
        #splash {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .water-fill {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
        }

        .wave {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 100%;
            animation: wave 3s ease-in-out infinite;
        }

        .wave-back {
            animation-delay: 0s;
        }

        .wave-middle {
            animation-delay: 1s;
        }

        .wave-front {
            animation-delay: 2s;
        }

        @keyframes wave {

            0%,
            100% {
                transform: translateY(0);
            }

            50% {
                transform: translateY(-20px);
            }
        }

        .splash-content {
            position: relative;
            z-index: 10;
            opacity: 0;
            transform: scale(0.8);
        }

        /* Marker Styles */
        .pulse-marker,
        .normal-marker {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
            border: 3px solid white;
        }

        .pulse-marker {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(255, 193, 7, 0.7);
            }

            70% {
                box-shadow: 0 0 0 10px rgba(255, 193, 7, 0);
            }

            100% {
                box-shadow: 0 0 0 0 rgba(255, 193, 7, 0);
            }
        }

        .marker-div,
        .marker-div-pm,
        .marker-div-admin {
            text-align: center;
            cursor: pointer;
        }

        .marker-div h6,
        .marker-div-pm h6,
        .marker-div-admin h6 {
            margin: 5px 0 0 0;
            font-size: 10px;
            font-weight: 600;
            color: #333;
            background: white;
            padding: 2px 6px;
            border-radius: 10px;
            white-space: nowrap;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .blur-marker {
            filter: blur(2px);
            opacity: 0.3;
        }

        .match-found-animation {
            animation: bounce 0.6s ease-in-out;
        }

        @keyframes bounce {

            0%,
            20%,
            50%,
            80%,
            100% {
                transform: translateY(0);
            }

            40% {
                transform: translateY(-10px);
            }

            60% {
                transform: translateY(-5px);
            }
        }

        .custom-user-location {
            width: 20px;
            height: 20px;
            background: #dc3545;
            border-radius: 50%;
            border: 3px solid white;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
            animation: userPulse 2s infinite;
        }

        @keyframes userPulse {
            0% {
                box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.7);
            }

            70% {
                box-shadow: 0 0 0 10px rgba(220, 53, 69, 0);
            }

            100% {
                box-shadow: 0 0 0 0 rgba(220, 53, 69, 0);
            }
        }

        /* Consistent badge for worker name */
        .worker-badge {
            display: inline-block;
            background: rgba(0, 0, 0, 0.8);
            color: #fff;
            padding: 6px 10px;
            border-radius: 12px;
            line-height: 1.1;
            font-size: 14px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.35);
            white-space: nowrap;
        }

        .worker-label {
            display: inline-block;
            background: rgba(0, 0, 0, 0.8);
            color: #fff;
            padding: 6px 10px;
            border-radius: 12px;
            line-height: 1.1;
            font-size: 12px;
            margin-right: 6px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.35);
            white-space: nowrap;
        }

        .marker-text .status-line {
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.35);
        }

        /* Water Survey Modal Styles */
        #existingSurveysTable tbody tr:hover {
            background-color: rgba(0, 123, 255, 0.1) !important;
            cursor: pointer;
        }

        #existingSurveysTable tbody tr:hover td {
            border-color: rgba(0, 123, 255, 0.2);
        }

        .edit-survey {
            transition: all 0.2s ease;
        }

        .edit-survey:hover {
            transform: scale(1.1);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }

        #existingSurveysTable {
            font-size: 0.85rem;
        }

        #existingSurveysTable th {
            font-size: 0.8rem;
            font-weight: 600;
            white-space: nowrap;
        }

        #existingSurveysTable td {
            vertical-align: middle;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 100px;
        }

        /* Ensure table headers stay visible when scrolling */
        #existingSurveysTable thead.sticky-top th {
            background-color: #f8f9fa;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        /* Improve table responsiveness */
        #existingSurveysTable {
            font-size: 0.75rem;
        }

        #existingSurveysTable th {
            font-size: 0.7rem;
            font-weight: 600;
            white-space: nowrap;
        }

        #existingSurveysTable td {
            vertical-align: middle;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 80px;
        }

        /* Smooth transitions for layout changes */
        #surveyFormColumn,
        #surveyListColumn {
            transition: all 0.3s ease;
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

    <!-- Add this modal for logout confirmation -->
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
                    <a href="map.php" class="sidebar-link active">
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
                    <!-- <li>
                        <a href="#" class="sidebar-link" onclick="toggleFieldWorkerSubmenu()">
                            <i class="bi bi-people"></i>
                            <span>Field Workers</span>
                            <i class="bi bi-chevron-down ms-auto" id="fieldWorkerChevron"></i>
                        </a>
                        <ul class="list-unstyled ms-3 mt-2" style="display: none;" id="fieldWorkerSubmenu">
                            <li>
                                <a href="client_dashboard_main.php?section=fieldworkers" class="sidebar-link" style="font-size: 0.9rem; padding: 0.5rem 1rem;">
                                    <i class="bi bi-list-ul me-2"></i>
                                    <span>Manage Field Workers</span>
                                </a>
                            </li>
                            <li>
                                <a href="client_dashboard_main.php?section=fieldworkers&action=add" class="sidebar-link" style="font-size: 0.9rem; padding: 0.5rem 1rem;">
                                    <i class="bi bi-person-plus me-2"></i>
                                    <span>Add New Field Worker</span>
                                </a>
                            </li>
                        </ul>
                    </li> -->
                    <li>
                        <a href="settings.php" class="sidebar-link">
                            <i class="bi bi-gear"></i>
                            <span>Settings</span>
                        </a>
                    </li>
                    <li>
                        <a href="#" class="sidebar-link" onclick="showFHSISReportSection()">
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
                <div class="bubble" style="left: 5%; width: 80px; height: 80px; animation-delay: 0s;"></div>
                <div class="bubble" style="left: 35%; width: 60px; height: 60px; animation-delay: 2s;"></div>
                <div class="bubble" style="left: 70%; width: 100px; height: 100px; animation-delay: 4s;"></div>
                <div class="bubble" style="left: 90%; width: 50px; height: 50px; animation-delay: 6s;"></div>

                <h1 class="mb-2">Map View</h1>
                <p class="mb-0">Interactive map showing all client locations and field worker assignments</p>
            </div>

            <!-- Content Card -->
            <div class="content-card">
                <div class="card-header">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <h5 class="mb-0">Geographic Distribution</h5>
                        </div>
                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="bi bi-search"></i>
                                </span>
                                <input type="text" class="form-control" id="searchInput" placeholder="Search markers by name, address, or assignee...">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div id="map"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Marquee Banner -->
    <div class="top-banner-marquee">
        <div class="banner-items">
            <div class="banner-inner-item">
                <h4>Real Time Water Monitoring System</h4>
            </div>
            <div class="banner-inner-item">
                <h4>Using IoT Sensor & Digital Sanitation Management</h4>
            </div>
            <div class="banner-inner-item">
                <h4>Geo Mapping</h4>
            </div>
            <div class="banner-inner-item">
                <h4>Use cntrl + scroll to zoom the map</h4>
            </div>
        </div>
        <div class="banner-items">
            <div class="banner-inner-item">
                <h4>Real Time Water Monitoring System</h4>
            </div>
            <div class="banner-inner-item">
                <h4>Using IoT Sensor & Digital Sanitation Management</h4>
            </div>
            <div class="banner-inner-item">
                <h4>Geo Mapping</h4>
            </div>
            <div class="banner-inner-item">
                <h4>Use cntrl + scroll to zoom the map</h4>
            </div>
        </div>
    </div>

    <!-- Splash Screen -->
    <div id="splash">
        <div class="water-fill">
            <svg class="wave wave-back" viewBox="0 0 1440 320" preserveAspectRatio="none">
                <path d="M0,160 C480,240 960,40 1440,160 L1440,320 L0,320 Z" fill="#4fc3f7" />
            </svg>
            <svg class="wave wave-middle" viewBox="0 0 1440 320" preserveAspectRatio="none">
                <path d="M0,160 C600,280 840,60 1440,160 L1440,320 L0,320 Z" fill="#81d4fa" />
            </svg>
            <svg class="wave wave-front" viewBox="0 0 1920 320" preserveAspectRatio="none">
                <path d="M0,160 C640,240 1280,80 1920,160 L1920,320 L0,320 Z" fill="#29b6f6" />
            </svg>
        </div>
        <div class="splash-content text-white text-center">
            <h5 class="splash-header font-weight-bold"> <?= htmlspecialchars($username) ?></h5>
            <h3 class="display-6 fw-bold">Welcome to Geo-Location App</h3>
            <p class="lead">Please allow location to continue</p>
            <button class="btn btn-light mt-3" onclick="handleSplashContinue()">Allow Location</button>
            <div id="loadingSpinner" class="mt-4 d-none">
                <div class="spinner-border text-light" role="status"><span class="visually-hidden">Loading...</span></div>
                <p class="mt-2">Loading map...</p>
            </div>
        </div>
    </div>

    <!-- Water Sanitation Modal -->
    <div class="modal fade" id="sanitationModal" tabindex="-1" aria-labelledby="sanitationModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content printable-survey">
                <div class="modal-header">
                    <h5 class="modal-title d-flex align-items-center" id="sanitationModalLabel">
                        <img src="includes/doh.png" alt="DOH Logo" class="me-2" style="height: 30px; width: auto;">
                        Water Supply & Sanitation Survey
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <!-- Location Information Display -->
                    <div class="alert alert-info mb-3" id="locationInfoAlert" style="display: none;">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h6 class="mb-1"><i class="bi bi-geo-alt-fill me-2"></i>Survey Location</h6>
                                <p class="mb-0" id="surveyLocationText">Location information will be loaded...</p>
                            </div>
                            <div class="col-md-4 text-end">
                                <span class="badge bg-primary" id="locationStatusBadge">Ready</span>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="toggleSurveyListBtn">
                            View Existing Surveys
                        </button>
                    </div>

                    <div class="row g-4">
                        <!-- Left Column: Survey Form (Initially full width) -->
                        <div class="col-lg-12" id="surveyFormColumn">
                            <h5 id="formTitle">Add New Survey Entry</h5>
                            <form id="waterSanitationForm">
                                <div class="row g-3">
                                    <!-- Personal Info -->
                                    <div class="col-md-4">
                                        <label for="purok_name" class="form-label">Purok Name</label>
                                        <input type="text" class="form-control form-control-sm" id="purok_name">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="first_name" class="form-label">First Name</label>
                                        <input type="text" class="form-control form-control-sm" id="first_name">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="last_name" class="form-label">Last Name</label>
                                        <input type="text" class="form-control form-control-sm" id="last_name">
                                    </div>

                                    <!-- Water Source Group -->
                                    <div class="col-md-12 mt-3">
                                        <label class="form-label fw-bold">Water Source</label>
                                        <div class="row">
                                            <div class="col-md-4">
                                                <label for="level1_point_source" class="form-label">Level 1</label>
                                                <input type="number" class="form-control form-control-sm" id="level1_point_source" min="0" step="1" placeholder="Count">
                                            </div>
                                            <div class="col-md-4">
                                                <label for="level2_communal_faucet" class="form-label">Level 2</label>
                                                <input type="number" class="form-control form-control-sm" id="level2_communal_faucet" min="0" step="1" placeholder="Count">
                                            </div>
                                            <div class="col-md-4">
                                                <label for="level3_individual_connection" class="form-label">Level 3</label>
                                                <input type="number" class="form-control form-control-sm" id="level3_individual_connection" min="0" step="1" placeholder="Count">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-12">
                                        <label for="others_specify" class="form-label">Others (Specify)</label>
                                        <input type="text" class="form-control form-control-sm" id="others_specify">
                                    </div>

                                    <!-- Additional Water Fields Group -->
                                    <div class="col-md-12 mt-3">
                                        <label class="form-label fw-bold">Water Access Details</label>
                                        <div class="row">
                                            <div class="col-md-4">
                                                <label for="has_access_basic_water" class="form-label">Has Basic Access? (Number)</label>
                                                <input type="number" class="form-control form-control-sm" id="has_access_basic_water" min="0" placeholder="Value">
                                            </div>
                                            <div class="col-md-4">
                                                <label for="within_premises" class="form-label">Within Premises? (Number)</label>
                                                <input type="number" class="form-control form-control-sm" id="within_premises" min="0" placeholder="Value">
                                            </div>
                                            <div class="col-md-4">
                                                <label for="available_24_7" class="form-label">Available 24/7? (Number)</label>
                                                <input type="number" class="form-control form-control-sm" id="available_24_7" min="0" placeholder="Value">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Test and Validation Group -->
                                    <div class="col-md-12 mt-3">
                                        <label class="form-label fw-bold">Testing & Validation</label>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <label for="validation_date" class="form-label">Validation Date</label>
                                                <input type="date" class="form-control form-control-sm" id="validation_date">
                                            </div>
                                            <div class="col-md-6">
                                                <label for="test_date" class="form-label">Test Date</label>
                                                <input type="date" class="form-control form-control-sm" id="test_date">
                                            </div>
                                            <div class="col-md-6">
                                                <label for="e_coli_result" class="form-label">E. Coli Result (Number)</label>
                                                <input type="number" class="form-control form-control-sm" id="e_coli_result" step="any" placeholder="Value">
                                            </div>
                                            <div class="col-md-6">
                                                <label for="test_result" class="form-label">Overall Test Result (Number)</label>
                                                <input type="number" class="form-control form-control-sm" id="test_result" step="any" placeholder="Value">
                                            </div>
                                            <div class="col-md-12">
                                                <label for="safely_managed_service" class="form-label">Safely Managed Service? (Number)</label>
                                                <input type="number" class="form-control form-control-sm" id="safely_managed_service" min="0" placeholder="Value">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Sanitation Facilities Group -->
                                    <div class="col-md-12 mt-3">
                                        <label class="form-label fw-bold">Sanitation Facilities</label>
                                        <div class="row">
                                            <div class="col-md-4">
                                                <label for="flush_septic_tank" class="form-label">Flush/Septic</label>
                                                <input type="number" class="form-control form-control-sm" id="flush_septic_tank" min="0" step="1" placeholder="Count">
                                            </div>
                                            <div class="col-md-4">
                                                <label for="septic_sewerage_connected" class="form-label">Septic/Sewer</label>
                                                <input type="number" class="form-control form-control-sm" id="septic_sewerage_connected" min="0" step="1" placeholder="Count">
                                            </div>
                                            <div class="col-md-4">
                                                <label for="ventilated_pit_latrine" class="form-label">Vent. Pit Latrine</label>
                                                <input type="number" class="form-control form-control-sm" id="ventilated_pit_latrine" min="0" step="1" placeholder="Count">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Additional Info Group -->
                                    <div class="col-md-12 mt-3">
                                        <label class="form-label fw-bold">Household Info</label>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <label for="nhts_number" class="form-label">NHTS Households</label>
                                                <input type="number" class="form-control form-control-sm" id="nhts_number" min="0" step="1" placeholder="Count">
                                            </div>
                                            <div class="col-md-6">
                                                <label for="non_nhts_number" class="form-label">Non-NHTS Households</label>
                                                <input type="number" class="form-control form-control-sm" id="non_nhts_number" min="0" step="1" placeholder="Count">
                                            </div>
                                            <div class="col-md-12">
                                                <label for="marker_address" class="form-label">Address (General Location)</label>
                                                <input type="text" class="form-control form-control-sm" id="marker_address" readonly>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <input type="hidden" id="marker_id" name="id" />
                                <input type="hidden" id="editIndex" value="-1">

                                <div class="mt-4">
                                    <button type="submit" class="btn btn-primary" id="saveSurveyBtn">Add Entry</button>
                                    <button type="button" class="btn btn-outline-primary ms-2" id="printSurveyBtn" title="Print Survey Form">
                                        <i class="bi bi-printer-fill"></i> Print
                                    </button>
                                    <button type="button" class="btn btn-secondary" id="cancelEditBtn" style="display: none;">Cancel Edit</button>
                                </div>
                            </form>
                        </div>

                        <!-- Right Column: Existing Surveys Table (Initially Hidden) -->
                        <div class="col-lg-6 d-none" id="surveyListColumn">
                            <div id="surveyListColumnContent">
                                <h5>Existing Survey Entries</h5>
                                <div class="table-responsive" style="max-height: 60vh; overflow-y: auto;">
                                    <table class="table table-striped table-bordered table-sm" id="existingSurveysTable">
                                        <thead class="table-light sticky-top">
                                            <tr>
                                                <th>Purok</th>
                                                <th>First Name</th>
                                                <th>Last Name</th>
                                                <th>Lvl 1</th>
                                                <th>Lvl 2</th>
                                                <th>Lvl 3</th>
                                                <th>Other Src</th>
                                                <th>Basic Access</th>
                                                <th>Premises</th>
                                                <th>24/7</th>
                                                <th>Valid Date</th>
                                                <th>Test Date</th>
                                                <th>E. Coli</th>
                                                <th>Test Result</th>
                                                <th>Managed Svc</th>
                                                <th>Flush/Septic</th>
                                                <th>Septic/Sewer</th>
                                                <th>Vent Latrine</th>
                                                <th>NHTS HH</th>
                                                <th>Non-NHTS HH</th>
                                                <th style="min-width: 60px;">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <!-- Rows populated by JS -->
                                        </tbody>
                                    </table>
                                </div>
                                <div id="noSurveysMessage" class="text-muted mt-3" style="display: none;">
                                    No existing survey entries found for this location.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Custom Popup Modal for Marker Click -->
    <div class="modal fade" id="markerPopupModal" tabindex="-1" aria-labelledby="markerPopupLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content shadow rounded-4">
                <!-- Address -->
                <div class="text-center mt-2">
                    <h3 class="text-muted mb-0">
                        <i class="bi bi-geo-alt-fill text-danger me-1"></i>
                        <span id="popupMarkerAddress">Loading location...</span>
                    </h3>
                </div>

                <div class="modal-body text-center">
                    <!-- Water Survey Form -->
                    <div class="row g-3">
                        <div class="col-12">
                            <h4 class="fw-bold text-primary mt-3 d-flex align-items-center justify-content-center">
                                <img src="includes/doh.png" alt="DOH Logo" class="me-2" style="height: 25px; width: auto;">
                                Water Survey Form
                            </h4>
                            <p class="text-muted mb-4">Please select the appropriate survey for this location.</p>
                            <!-- Embedded Video -->
                            <!-- <div class="ratio ratio-16x9 mb-2">
                                <iframe width="1920" height="778"
                                    src="https://www.youtube.com/embed/lY5jIjGMXD4?autoplay=1&controls=0&mute=1"
                                    title="Bagonhon Excellence in the Frontlines - Local Public Healthcare" frameborder="0"
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                    referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
                            </div> -->
                            <!-- Buttons -->
                            <div class="row g-2">
                                <div class="col-12">
                                    <button id="btnWaterSanitation" class="btn btn-primary w-100 py-2 rounded-pill">
                                        <i class="bi bi-droplet-fill me-2"></i> Water Survey
                                    </button>
                                </div>
                                <?php if ($role === 'admin'): ?>
                                <div class="col-12">
                                    <button id="btnViewFieldWorkerData" class="btn btn-success w-100 py-2 rounded-pill">
                                        <i class="bi bi-person-gear me-2"></i> View Field Worker Data
                                    </button>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-0 justify-content-center align-items-center">
                    <div class="row w-100 align-items-center">
                        <div class="col-7 text-start fw-bold">
                            <h5 class="text-muted mb-2">Please update status</h5>
                        </div>
                        <div class="col-5 text-end">
                            <div id="markerStatusContainer" class="small text-muted">
                                Loading Status...
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Status Update Modal -->
    <div class="modal fade" id="statusUpdateModal" tabindex="-1" aria-labelledby="statusUpdateModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="statusUpdateModalLabel">Update Location Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="statusUpdateForm">
                        <input type="hidden" id="updateMarkerId" name="marker_id">

                        <div class="row g-3">
                            <div class="col-md-12">
                                <label for="updateAddress" class="form-label">Address *</label>
                                <input type="text" class="form-control" id="updateAddress" name="address" required readonly>
                                <div class="form-text">Selected address in Bago City</div>
                            </div>

                            <div class="col-md-6">
                                <label for="updateLatitude" class="form-label">Latitude</label>
                                <input type="text" class="form-control" id="updateLatitude" name="latitude" readonly>
                            </div>

                            <div class="col-md-6">
                                <label for="updateLongitude" class="form-label">Longitude</label>
                                <input type="text" class="form-control" id="updateLongitude" name="longitude" readonly>
                                <div class="form-text">Precise coordinates within Bago City</div>
                            </div>

                            <div class="col-md-12">
                                <label for="updateFieldWorker" class="form-label">Assign Field Worker *</label>
                                <select class="form-select" id="updateFieldWorker" name="field_worker_id" required>
                                    <option value="">Select Field Worker</option>
                                    <?php foreach ($field_workers as $worker): ?>
                                        <option value="<?= $worker['id'] ?>"><?= htmlspecialchars($worker['full_name'] ?: $worker['username']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label for="updateStatus" class="form-label">Inspection Status *</label>
                                <select class="form-select" id="updateStatus" name="status" required>
                                    <option value="pending">Pending</option>
                                    <option value="in-progress">In Progress</option>
                                    <option value="completed">Completed</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label for="updateInspectionDate" class="form-label">Scheduled Inspection Date *</label>
                                <input type="date" class="form-control" id="updateInspectionDate" name="scheduled_date" required>
                            </div>

                            <div class="col-md-12">
                                <label for="updateRemarks" class="form-label">Remarks for Assignee *</label>
                                <textarea class="form-control" id="updateRemarks" name="remarks" rows="3" required placeholder="Enter task instructions, comments, or observations..."></textarea>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="saveStatusUpdate">
                        <i class="bi bi-check-circle me-1"></i>Save Changes
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Field Worker Survey Data Modal (Admin View) -->
    <div class="modal fade" id="fieldWorkerSurveyModal" tabindex="-1" aria-labelledby="fieldWorkerSurveyModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title d-flex align-items-center" id="fieldWorkerSurveyModalLabel">
                        <img src="includes/doh.png" alt="DOH Logo" class="me-2" style="height: 30px; width: auto;">
                        Field Worker Survey Data - Admin View
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <!-- Location Information -->
                    <div class="alert alert-info mb-3">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h6 class="mb-1"><i class="bi bi-geo-alt-fill me-2"></i>Location Details</h6>
                                <p class="mb-0" id="adminSurveyLocationText">Loading location information...</p>
                            </div>
                            <div class="col-md-4 text-end">
                                <span class="badge bg-primary" id="adminLocationStatusBadge">Ready</span>
                            </div>
                        </div>
                    </div>

                    <!-- Field Worker Information -->
                    <div class="alert alert-success mb-3">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h6 class="mb-1"><i class="bi bi-person-fill me-2"></i>Assigned Field Worker</h6>
                                <p class="mb-0" id="adminFieldWorkerInfo">Loading field worker information...</p>
                            </div>
                            <div class="col-md-4 text-end">
                                <span class="badge bg-success" id="adminWorkerStatusBadge">Active</span>
                            </div>
                        </div>
                    </div>

                    <!-- Survey Statistics -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="card text-center">
                                <div class="card-body">
                                    <h5 class="card-title text-primary" id="totalSurveysCount">0</h5>
                                    <p class="card-text">Total Surveys</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card text-center">
                                <div class="card-body">
                                    <h5 class="card-title text-success" id="completedSurveysCount">0</h5>
                                    <p class="card-text">Completed</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card text-center">
                                <div class="card-body">
                                    <h5 class="card-title text-warning" id="pendingSurveysCount">0</h5>
                                    <p class="card-text">Pending</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card text-center">
                                <div class="card-body">
                                    <h5 class="card-title text-info" id="lastSurveyDate">N/A</h5>
                                    <p class="card-text">Last Survey</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Survey Data Table -->
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h6 class="mb-0"><i class="bi bi-table me-2"></i>Survey Data</h6>
                            <div>
                                <button type="button" class="btn btn-sm btn-outline-primary" id="refreshSurveyData">
                                    <i class="bi bi-arrow-clockwise me-1"></i>Refresh
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-success" id="exportSurveyData">
                                    <i class="bi bi-download me-1"></i>Export
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                                <table class="table table-striped table-bordered table-sm" id="adminSurveyDataTable">
                                    <thead class="table-light sticky-top">
                                        <tr>
                                            <th>Survey #</th>
                                            <th>Purok</th>
                                            <th>Name</th>
                                            <th>Water Source</th>
                                            <th>Access Level</th>
                                            <th>Test Results</th>
                                            <th>Sanitation</th>
                                            <th>Households</th>
                                            <th>Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="adminSurveyTableBody">
                                        <!-- Survey data will be populated here -->
                                    </tbody>
                                </table>
                            </div>
                            <div id="noSurveyDataMessage" class="text-muted text-center mt-3" style="display: none;">
                                <i class="bi bi-inbox" style="font-size: 2rem;"></i>
                                <p>No survey data available for this location.</p>
                            </div>
                        </div>
                    </div>

                    <!-- Admin Actions -->
                    <div class="card mt-3">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="bi bi-gear me-2"></i>Admin Actions</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <button type="button" class="btn btn-primary w-100" id="adminAddSurveyBtn">
                                        <i class="bi bi-plus-circle me-2"></i>Add New Survey
                                    </button>
                                </div>
                                <div class="col-md-6">
                                    <button type="button" class="btn btn-info w-100" id="adminViewWorkerProfileBtn">
                                        <i class="bi bi-person-lines-fill me-2"></i>View Worker Profile
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" id="adminManageLocationBtn">
                        <i class="bi bi-gear me-1"></i>Manage Location
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- OpenStreetMap and Leaflet -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <script>
        // Global variables
        let map;
        let markersArray = [];
        window.selectedMarkerData = null;
        window.selectedGMarker = null;
        const loggedInUsername = <?= json_encode($username ?? 'Unknown User') ?>;
        const loggedInRole = <?= json_encode($role ?? 'guest') ?>;
        
        // Field workers data for JavaScript
        const fieldWorkersMap = <?= json_encode($fieldWorkersMap ?? []) ?>;
        window.fieldWorkers = <?= json_encode($field_workers ?? []) ?>;

        // Water Survey Variables
        let currentMarkerId = null;
        let currentSurveys = [];

        // Sidebar toggle functionality
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('overlay');
            const mainContent = document.querySelector('.main-content');

            console.log('Sidebar toggle clicked, sidebar element:', sidebar);
            
            // Prevent multiple rapid clicks
            if (sidebar.dataset.toggling === 'true') return;
            sidebar.dataset.toggling = 'true';
            
            sidebar.classList.toggle('collapsed');
            mainContent.classList.toggle('sidebar-collapsed');

            if (window.innerWidth <= 992) {
                sidebar.classList.toggle('show');
                overlay.classList.toggle('show');
            }
            
            // Reset toggle flag after animation
            setTimeout(() => {
                sidebar.dataset.toggling = 'false';
            }, 300);
        });

        // Overlay click to close sidebar on mobile
        document.getElementById('overlay').addEventListener('click', function() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('overlay');

            sidebar.classList.remove('show');
            overlay.classList.remove('show');
        });

        // Handle window resize to ensure sidebar behaves correctly
        window.addEventListener('resize', function() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('overlay');
            const mainContent = document.querySelector('.main-content');
            
            if (window.innerWidth > 992) {
                // Desktop view - remove mobile-specific classes
                sidebar.classList.remove('show');
                overlay.classList.remove('show');
                overlay.style.display = 'none';
            } else {
                // Mobile view - ensure overlay is available
                overlay.style.display = 'block';
            }
        });

        // Logout button functionality
        document.getElementById('logoutBtn').addEventListener('click', function(e) {
            e.preventDefault();
            const logoutModal = new bootstrap.Modal(document.getElementById('logoutConfirmModal'));
            logoutModal.show();
        });

        // Field Worker Submenu Toggle
        window.toggleFieldWorkerSubmenu = function() {
            const submenu = document.getElementById('fieldWorkerSubmenu');
            const chevron = document.getElementById('fieldWorkerChevron');

            if (submenu.style.display === 'none' || submenu.style.display === '') {
                submenu.style.display = 'block';
                chevron.classList.remove('bi-chevron-down');
                chevron.classList.add('bi-chevron-up');
            } else {
                submenu.style.display = 'none';
                chevron.classList.remove('bi-chevron-up');
                chevron.classList.add('bi-chevron-down');
            }
        };

        // Handle splash screen continue
        function handleSplashContinue() {
            const loadingSpinner = document.getElementById('loadingSpinner');
            const continueBtn = document.querySelector('#splash .btn');

            loadingSpinner.classList.remove('d-none');
            continueBtn.style.display = 'none';

            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        setTimeout(() => {
                            splashComplete();
                        }, 1000);
                    },
                    function(error) {
                        console.error('Geolocation error:', error);
                        setTimeout(() => {
                            splashComplete();
                        }, 1000);
                    }, {
                        enableHighAccuracy: true,
                        timeout: 10000,
                        maximumAge: 60000
                    }
                );
            } else {
                setTimeout(() => {
                    splashComplete();
                }, 1000);
            }
        }

        // Splash screen logic
        document.addEventListener("DOMContentLoaded", function() {
            // Debug: Check if Dashboard link exists
            const dashboardLink = document.querySelector('a[href="client_dashboard_main.php"]');
            console.log('Dashboard link found:', dashboardLink);
            if (dashboardLink) {
                console.log('Dashboard link text:', dashboardLink.textContent.trim());
                console.log('Dashboard link visible:', dashboardLink.offsetParent !== null);
            }
            
            const splashShown = sessionStorage.getItem('splashShown');
            if (splashShown) {
                document.getElementById('splash').style.display = 'none';
                loadMapApiAndInit();
            } else {
                if (typeof gsap !== 'undefined') {
                    gsap.to(".splash-content", {
                        opacity: 1,
                        scale: 1,
                        duration: 1,
                        ease: "power2.out",
                        onComplete: () => {
                            setTimeout(() => {
                                splashComplete();
                            }, 1000);
                        }
                    });
                } else {
                    const splashContent = document.querySelector(".splash-content");
                    if (splashContent) splashContent.style.opacity = 1;
                    setTimeout(() => {
                        splashComplete();
                    }, 1500);
                }
            }
        });

        function splashComplete() {
            sessionStorage.setItem('splashShown', 'true');
            const splashEl = document.getElementById('splash');
            if (typeof gsap !== 'undefined') {
                gsap.to(splashEl, {
                    opacity: 0,
                    duration: 1,
                    onComplete: () => {
                        if (splashEl) splashEl.style.display = 'none';
                        loadMapApiAndInit();
                    }
                });
            } else {
                if (splashEl) splashEl.style.display = 'none';
                loadMapApiAndInit();
            }
        }

        function loadMapApiAndInit() {
            if (typeof google === 'object' && typeof google.maps === 'object') {
                initMap();
            } else {
                console.error("Google Maps API not loaded. Check API key and script tag.");
                const initInterval = setInterval(() => {
                    if (typeof google === 'object' && typeof google.maps === 'object') {
                        clearInterval(initInterval);
                        initMap();
                    }
                }, 500);
                setTimeout(() => {
                    clearInterval(initInterval);
                }, 10000);
            }
        }

        // Initialize tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });

        // Map initialization function with OpenStreetMap
        function initMap() {
            const bagoCity = [10.5376, 122.8380];
            map = L.map('map').setView(bagoCity, 13);

            // Add OpenStreetMap tiles
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors'
            }).addTo(map);

            // Set map bounds for Bago City
            const bagoBounds = [
                [10.41, 122.72], // Southwest
                [10.68, 123.1] // Northeast
            ];
            map.setMaxBounds(bagoBounds);

            // Check for URL parameters
            const urlParams = new URLSearchParams(window.location.search);
            const highlightMarkerId = urlParams.get('highlight_marker');
            const assignedWorkerId = urlParams.get('assigned_worker');

            // Show filter info if assigned worker is specified
            if (assignedWorkerId) {
                showWorkerFilterInfo(assignedWorkerId);
            }

            // Add layer controls for different map views
            const overlays = {
                "Sanitation Tasks": L.layerGroup(),
                "Water Quality": L.layerGroup(),
                "Field Workers": L.layerGroup()
            };

            L.control.layers(null, overlays).addTo(map);

            // Store layer groups globally
            window.taskLayer = overlays["Sanitation Tasks"];
            window.waterQualityLayer = overlays["Water Quality"];
            window.workerLayer = overlays["Field Workers"];

            // Fetch and display markers
            fetch("get_enhanced_markers.php")
                .then((res) => res.json())
                .then((data) => {

                    // Also fetch water quality data
                    fetchWaterQualityData();
                    if (!data || !Array.isArray(data.markers)) {
                        console.error("No markers data available or invalid format");
                        return;
                    }

                    // Display accuracy statistics
                    if (data.accuracy_stats) {
                        displayAccuracyStatistics(data.accuracy_stats, data.accuracy_summary);
                    }

                    // Clear previous markers
                    markersArray.forEach((marker) => map.removeLayer(marker));
                    markersArray = [];

                    data.markers.forEach((markerData) => {
                        const lat = parseFloat(markerData.lat);
                        const lng = parseFloat(markerData.lng);

                        // Create custom marker icon
                        const markerIcon = L.divIcon({
                            className: 'custom-marker',
                            html: createMarkerContent(markerData.status, markerData.field_worker_username),
                            iconSize: [40, 40],
                            iconAnchor: [20, 40]
                        });

                        const marker = L.marker([lat, lng], {
                            icon: markerIcon
                        }).addTo(map);

                        // Store marker data
                        marker.markerData = markerData;
                        markersArray.push(marker);

                        // Check if this marker should be highlighted
                        if (highlightMarkerId && markerData.id == highlightMarkerId) {
                            // Highlight the marker
                            marker.setZIndexOffset(1000);
                            marker.getElement().style.filter = 'drop-shadow(0 0 10px #ff0000)';

                            // Center map on this marker
                            map.setView([lat, lng], 15);

                            // Show popup automatically
                            marker.openPopup();

                            // Show assigned worker info
                            if (assignedWorkerId && markerData.field_worker_id == assignedWorkerId) {
                                showAssignedWorkerInfo(markerData);
                            }
                        }

                        // Add click event
                        marker.on('click', () => {
                            const currentUser = loggedInUsername.trim().toLowerCase();
                            const userRole = loggedInRole.trim().toLowerCase();
                            const assignedUser = (markerData.field_worker_username || '').trim().toLowerCase();

                            console.log('Access Check:', { currentUser, userRole, assignedUser, markerData });

                            const isAdmin = userRole === "admin";
                            const isAssignedFieldworker = userRole === "field_worker" && currentUser === assignedUser;
                            const isUnassignedMarker = !assignedUser || assignedUser === 'unassigned';

                            // Allow access for: Admin, Assigned Field Worker, or Field Worker for unassigned markers
                            if (isAdmin || isAssignedFieldworker || (userRole === "field_worker" && isUnassignedMarker)) {
                                openMarkerModal(markerData);
                            } else {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Access Denied',
                                    text: 'This location is assigned to another field worker.',
                                    timer: 3000,
                                    showConfirmButton: true
                                });
                            }
                        });
                    });
                })
                .catch((err) => {
                    console.error("Error fetching markers:", err);
                    Swal.fire('Error', 'Failed to load markers.', 'error');
                });
        }

        // Create marker content for OSM
        function createMarkerContent(status, assignedUsername) {
            const currentUser = loggedInUsername.trim();
            const userRole = loggedInRole.trim().toLowerCase();
            const isFieldworker = userRole === "field_worker";
            const isAdmin = userRole === "admin";
            const isAssigned = assignedUsername === currentUser;

            const statusText = getMarkerText(status);
            const workerName = assignedUsername || 'Unassigned';

            const successMessages = ["Great Job!", "Excellent!", "Awesome!"];
            const randomMessage = successMessages[Math.floor(Math.random() * successMessages.length)];

            let markerClass = "normal-marker";
            let textContent = `
                <div class=\"status-line\" style=\"font-size: 10px; color:#e5e7eb; margin-bottom: 4px;\">${statusText}</div>
                <div class=\"name-line\"><span class=\"worker-label\">Assigned Worker:</span><span class=\"worker-badge\">${workerName}</span></div>
            `;

            if (isFieldworker && isAssigned) {
                markerClass = "pulse-marker";
                if (status?.toLowerCase() === "done" || status?.toLowerCase() === "completed") {
                    textContent = `
                        <div class=\"status-line\" style=\"font-size: 10px; color:#e5e7eb; margin-bottom: 4px;\">${statusText}</div>
                        <div class=\"name-line\"><span class=\"worker-label\">Assigned Worker:</span><span class=\"worker-badge\">${randomMessage}</span></div>
                    `;
                } else {
                    textContent = `
                        <div class=\"status-line\" style=\"font-size: 10px; color:#e5e7eb; margin-bottom: 4px;\">${statusText}</div>
                        <div class=\"name-line\"><span class=\"worker-label\">Assigned Worker:</span><span class=\"worker-badge\">Assigned to you</span></div>
                    `;
                }
            }

            return `
                <div class="${markerClass} d-flex align-items-center justify-content-center text-white" 
                     style="background-color: ${getMarkerColor(status)}; width: 40px; height: 40px; border-radius: 50%; border: 3px solid white; box-shadow: 0 4px 8px rgba(0,0,0,0.3);">
                    ${getMarkerIcon(status)}
                </div>
                <div class="marker-text" style="text-align: center; margin-top: 5px; color:#fff;">
                    ${textContent}
                </div>
            `;
        }

        // Add this debug function to check field worker access
        function debugFieldWorkerAccess(markerData) {
            const currentUser = loggedInUsername.trim().toLowerCase();
            const userRole = loggedInRole.trim().toLowerCase();
            const assignedUser = (markerData.field_worker_username || '').trim().toLowerCase();
            
            console.log('=== FIELD WORKER ACCESS DEBUG ===');
            console.log('Current User:', currentUser);
            console.log('User Role:', userRole);
            console.log('Assigned User:', assignedUser);
            console.log('Marker Data:', markerData);
            console.log('Is Admin:', userRole === "admin");
            console.log('Is Assigned Fieldworker:', userRole === "field_worker" && currentUser === assignedUser);
            console.log('Is Unassigned Marker:', !assignedUser || assignedUser === 'unassigned');
            console.log('Should Have Access:', 
                userRole === "admin" || 
                (userRole === "field_worker" && currentUser === assignedUser) ||
                (userRole === "field_worker" && (!assignedUser || assignedUser === 'unassigned'))
            );
            console.log('=== END DEBUG ===');
        }

        function getMarkerColor(status) {
            switch (status?.toLowerCase()) {
                case 'done':
                case 'completed':
                    return '#28a745'; // Green for completed
                case 'in-progress':
                    return '#007bff'; // Blue for in-progress
                case 'pending':
                    return '#ffc107'; // Yellow for pending
                default:
                    return '#6c757d'; // Gray for unknown
            }
        }

        function getMarkerIcon(status) {
            switch (status?.toLowerCase()) {
                case 'done':
                case 'completed':
                    return '<i class="bi bi-check-circle-fill"></i>';
                case 'in-progress':
                    return '<i class="bi bi-arrow-repeat"></i>';
                case 'pending':
                    return '<i class="bi bi-hourglass-split"></i>';
                default:
                    return '<i class="bi bi-tools"></i>';
            }
        }

        // Function to display accuracy statistics
        function displayAccuracyStatistics(stats, summary) {
            // Create accuracy statistics panel
            const accuracyPanel = document.createElement('div');
            accuracyPanel.id = 'accuracyStatisticsPanel';
            accuracyPanel.className = 'position-fixed';
            accuracyPanel.style.cssText = `
                top: 100px;
                right: 20px;
                background: white;
                padding: 15px;
                border-radius: 10px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                z-index: 1000;
                min-width: 250px;
                border: 1px solid #e0e0e0;
            `;
            
            accuracyPanel.innerHTML = `
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="mb-0 text-primary">
                        <i class="bi bi-geo-alt-fill me-1"></i>Coordinate Accuracy
                    </h6>
                    <button type="button" class="btn-close btn-sm" onclick="this.closest('.position-fixed').remove()"></button>
                </div>
                <div class="mb-2">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Accuracy Rate:</span>
                        <span class="fw-bold text-success">${summary.percentage_accurate}%</span>
                    </div>
                    <div class="progress" style="height: 6px;">
                        <div class="progress-bar bg-success" style="width: ${summary.percentage_accurate}%"></div>
                    </div>
                </div>
                <div class="row g-2 text-center">
                    <div class="col-4">
                        <div class="p-2 bg-light rounded">
                            <div class="fw-bold text-primary">${stats.total}</div>
                            <small class="text-muted">Total</small>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 bg-light rounded">
                            <div class="fw-bold text-success">${stats.accurate_coordinates}</div>
                            <small class="text-muted">Accurate</small>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 bg-light rounded">
                            <div class="fw-bold text-warning">${stats.coordinate_corrections}</div>
                            <small class="text-muted">Corrected</small>
                        </div>
                    </div>
                </div>
                <div class="mt-2 text-center">
                    <small class="text-muted">
                        <i class="bi bi-info-circle me-1"></i>
                        Using verified land-based coordinates
                    </small>
                </div>
            `;
            
            // Add to page
            document.body.appendChild(accuracyPanel);
            
            // Auto-hide after 10 seconds
            setTimeout(() => {
                if (accuracyPanel.parentNode) {
                    accuracyPanel.style.transition = 'opacity 0.5s ease-out';
                    accuracyPanel.style.opacity = '0';
                    setTimeout(() => {
                        if (accuracyPanel.parentNode) {
                            accuracyPanel.remove();
                        }
                    }, 500);
                }
            }, 10000);
        }

        // Function to fetch and display water quality data
        function fetchWaterQualityData() {
            fetch('sensor_data_manager.php?action=get_latest_readings')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.data) {
                        displayWaterQualityMarkers(data.data);
                    }
                })
                .catch(error => {
                    console.error('Error fetching water quality data:', error);
                });
        }

        // Function to display water quality markers
        function displayWaterQualityMarkers(waterData) {
            // Clear existing water quality markers
            if (window.waterQualityLayer) {
                window.waterQualityLayer.clearLayers();
            }

            waterData.forEach(source => {
                if (source.latitude && source.longitude) {
                    const lat = parseFloat(source.latitude);
                    const lng = parseFloat(source.longitude);

                    // Create water quality marker
                    const waterIcon = L.divIcon({
                        className: 'water-quality-marker',
                        html: createWaterQualityMarker(source),
                        iconSize: [35, 35],
                        iconAnchor: [17, 35]
                    });

                    const waterMarker = L.marker([lat, lng], {
                            icon: waterIcon
                        })
                        .addTo(window.waterQualityLayer);

                    // Add popup with water quality details
                    const popupContent = createWaterQualityPopup(source);
                    waterMarker.bindPopup(popupContent);

                    // Add click event for water quality details
                    waterMarker.on('click', () => {
                        showWaterQualityDetails(source);
                    });
                }
            });
        }

        // Function to create water quality marker content
        function createWaterQualityMarker(source) {
            const status = source.water_quality || {
                status: 'unknown',
                color: 'gray'
            };
            const statusColors = {
                'excellent': '#28a745',
                'good': '#007bff',
                'fair': '#fd7e14',
                'warning': '#ffc107',
                'unsafe': '#dc3545',
                'unknown': '#6c757d'
            };

            return `
                <div style="
                    width: 35px; 
                    height: 35px; 
                    background: ${statusColors[status.status] || statusColors.unknown};
                    border: 3px solid white;
                    border-radius: 50%;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    color: white;
                    font-weight: bold;
                    font-size: 12px;
                    box-shadow: 0 2px 5px rgba(0,0,0,0.3);
                    cursor: pointer;
                ">
                    💧
                </div>
            `;
        }

        // Function to create water quality popup
        function createWaterQualityPopup(source) {
            const status = source.water_quality || {
                status: 'unknown',
                color: 'gray'
            };
            const statusIcons = {
                'excellent': '🟢',
                'good': '🔵',
                'fair': '🟠',
                'warning': '🟡',
                'unsafe': '🔴',
                'unknown': '⚪'
            };

            return `
                <div style="min-width: 250px;">
                    <h6><i class="bi bi-droplet-fill"></i> ${source.location_name}</h6>
                    <div class="mb-2">
                        <strong>Status:</strong> ${statusIcons[status.status]} ${status.status.toUpperCase()}<br>
                        <strong>TDS:</strong> ${source.tds_level} mg/L<br>
                        <strong>Turbidity:</strong> ${source.turbidity} NTU<br>
                        <strong>Temperature:</strong> ${source.temperature}°C<br>
                        <strong>pH:</strong> ${source.ph_level}
                    </div>
                    <small class="text-muted">
                        Last updated: ${new Date(source.recorded_datetime).toLocaleString()}
                    </small>
                </div>
            `;
        }

        // Function to show water quality details modal
        function showWaterQualityDetails(source) {
            const status = source.water_quality || {
                status: 'unknown',
                color: 'gray'
            };

            Swal.fire({
                title: `Water Quality - ${source.location_name}`,
                html: `
                    <div class="text-start">
                        <div class="row">
                            <div class="col-6">
                                <h6>Current Readings</h6>
                                <p><strong>TDS:</strong> ${source.tds_level} mg/L</p>
                                <p><strong>Turbidity:</strong> ${source.turbidity} NTU</p>
                                <p><strong>Temperature:</strong> ${source.temperature}°C</p>
                                <p><strong>pH:</strong> ${source.ph_level}</p>
                            </div>
                            <div class="col-6">
                                <h6>Quality Assessment</h6>
                                <p><strong>Status:</strong> <span class="badge bg-${status.color}">${status.status.toUpperCase()}</span></p>
                                <p><strong>TDS Level:</strong> ${source.tds_level > 1200 ? 'Unsafe' : (source.tds_level > 900 ? 'Warning' : 'Acceptable')}</p>
                                <p><strong>Turbidity Level:</strong> ${source.turbidity > 25 ? 'Unsafe' : (source.turbidity > 10 ? 'Warning' : 'Acceptable')}</p>
                            </div>
                        </div>
                        <hr>
                        <small class="text-muted">
                            Last updated: ${new Date(source.recorded_datetime).toLocaleString()}
                        </small>
                    </div>
                `,
                icon: status.status === 'unsafe' ? 'error' : (status.status === 'warning' ? 'warning' : 'info'),
                showCancelButton: true,
                confirmButtonText: 'View History',
                cancelButtonText: 'Close',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    viewWaterQualityHistory(source.location_id);
                }
            });
        }

        // Function to view water quality history
        function viewWaterQualityHistory(locationId) {
            fetch(`sensor_data_manager.php?action=get_historical_data&location_id=${locationId}&days=7`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Create chart data
                        const historicalData = data.data;
                        const labels = historicalData.map(item => new Date(item.recorded_datetime).toLocaleDateString());
                        const tdsData = historicalData.map(item => item.tds_level);
                        const turbidityData = historicalData.map(item => item.turbidity);

                        // Show chart in modal
                        Swal.fire({
                            title: 'Water Quality History (7 Days)',
                            html: `
                                <canvas id="waterQualityChart" width="400" height="200"></canvas>
                            `,
                            width: 600,
                            didOpen: () => {
                                const ctx = document.getElementById('waterQualityChart').getContext('2d');
                                new Chart(ctx, {
                                    type: 'line',
                                    data: {
                                        labels: labels,
                                        datasets: [{
                                            label: 'TDS (mg/L)',
                                            data: tdsData,
                                            borderColor: '#007bff',
                                            backgroundColor: 'rgba(0, 123, 255, 0.1)'
                                        }, {
                                            label: 'Turbidity (NTU)',
                                            data: turbidityData,
                                            borderColor: '#28a745',
                                            backgroundColor: 'rgba(40, 167, 69, 0.1)'
                                        }]
                                    },
                                    options: {
                                        responsive: true,
                                        scales: {
                                            y: {
                                                beginAtZero: true
                                            }
                                        }
                                    }
                                });
                            }
                        });
                    }
                });
        }

        function getMarkerText(status) {
            switch (status?.toLowerCase()) {
                case 'done':
                    return 'Done';
                case 'pending':
                    return 'Pending';
                default:
                    return 'Ongoing';
            }
        }

        function openMarkerModal(markerData) {
            window.selectedMarkerData = markerData;

            // Update modal content with accurate location
            const addressElement = document.getElementById('popupMarkerAddress');
            if (markerData.address && markerData.address !== 'Location not specified') {
                addressElement.textContent = markerData.address;
            } else if (markerData.location_name && markerData.location_name !== 'Location not specified') {
                addressElement.textContent = markerData.location_name;
            } else {
                // Use a more descriptive name instead of coordinates
                addressElement.textContent = `Survey Location ${markerData.id}`;
            }

            // Load and display status
            loadMarkerStatus(markerData);

            // Show the modal
            const modal = new bootstrap.Modal(document.getElementById('markerPopupModal'));
            modal.show();
        }

        function loadMarkerStatus(markerData) {
            const statusContainer = document.getElementById('markerStatusContainer');

            // Show loading state
            statusContainer.innerHTML = '<span class="text-muted">Loading Status...</span>';

            // Simulate loading delay for better UX
            setTimeout(() => {
                const status = markerData.status || 'pending';
                const statusColor = getStatusColor(status);
                const statusText = getStatusText(status);

                statusContainer.innerHTML = `
                    <span class="badge bg-${statusColor} px-3 py-2">
                        <i class="bi bi-circle-fill me-1"></i>${statusText}
                    </span>
                `;

                // Add additional status information
                if (markerData.assigned_worker_username && markerData.assigned_worker_username !== 'Unassigned') {
                    statusContainer.innerHTML += `
                        <div class="mt-2 small text-muted">
                            <i class="bi bi-person me-1"></i>Assigned to: ${markerData.assigned_worker_username}
                        </div>
                    `;
                }

                if (markerData.start_date) {
                    statusContainer.innerHTML += `
                        <div class="small text-muted">
                            <i class="bi bi-calendar me-1"></i>Start: ${new Date(markerData.start_date).toLocaleDateString()}
                        </div>
                    `;
                }

                if (markerData.end_date) {
                    statusContainer.innerHTML += `
                        <div class="small text-muted">
                            <i class="bi bi-calendar-check me-1"></i>Due: ${new Date(markerData.end_date).toLocaleDateString()}
                        </div>
                    `;
                }
            }, 500);
        }

        function getStatusText(status) {
            switch (status?.toLowerCase()) {
                case 'done':
                case 'completed':
                    return 'Completed';
                case 'ongoing':
                case 'in_progress':
                    return 'In Progress';
                case 'pending':
                    return 'Pending';
                default:
                    return 'Pending';
            }
        }

        function showAssignedWorkerInfo(markerData) {
            // Create a custom popup with assigned worker information
            const popupContent = `
                <div class="text-center p-3">
                    <h6 class="fw-bold text-primary mb-2">Assigned Field Worker Task</h6>
                    <div class="mb-2">
                        <strong>Location:</strong> ${markerData.address}<br>
                        <strong>Status:</strong> <span class="badge bg-${getStatusColor(markerData.status)}">${markerData.status}</span><br>
                        <strong>Start Date:</strong> ${markerData.start_date}<br>
                        <strong>Due Date:</strong> ${markerData.end_date}<br>
                        <strong>Details:</strong> ${markerData.details || 'No details provided'}
                    </div>
                    <div class="mt-3">
                        <button class="btn btn-sm btn-primary me-2" onclick="openMarkerModal(${JSON.stringify(markerData).replace(/"/g, '&quot;')})">
                            <i class="bi bi-pencil"></i> Update Task
                        </button>
                        <button class="btn btn-sm btn-success" onclick="openWaterSurvey(${markerData.id})">
                            <i class="bi bi-droplet"></i> Water Survey
                        </button>
                    </div>
                </div>
            `;

            // Find the marker and show popup
            const marker = markersArray.find(m => m.markerData.id == markerData.id);
            if (marker) {
                marker.bindPopup(popupContent).openPopup();
            }
        }

        function getStatusColor(status) {
            switch (status?.toLowerCase()) {
                case 'done':
                case 'completed':
                    return 'success';
                case 'ongoing':
                case 'in_progress':
                case 'inprogress':
                    return 'primary';
                case 'pending':
                    return 'warning';
                default:
                    return 'secondary';
            }
        }

        function openWaterSurvey(markerId) {
            // Trigger water survey modal
            const marker = markersArray.find(m => m.markerData.id == markerId);
            if (marker) {
                window.selectedMarkerData = marker.markerData;
                const waterSurveyBtn = document.getElementById('btnWaterSanitation');
                if (waterSurveyBtn) {
                    waterSurveyBtn.click();
                }
            }
        }

        function showWorkerFilterInfo(workerId) {
            // Create a notification banner for filtered view
            const banner = document.createElement('div');
            banner.className = 'alert alert-info alert-dismissible fade show position-fixed';
            banner.style.cssText = 'top: 20px; left: 50%; transform: translateX(-50%); z-index: 9999; min-width: 400px;';
            banner.innerHTML = `
                <i class="bi bi-funnel"></i>
                <strong>Filtered View:</strong> Showing tasks for assigned field worker (ID: ${workerId})
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;

            document.body.appendChild(banner);

            setTimeout(() => {
                if (banner.parentNode) {
                    banner.remove();
                }
            }, 5000);
        }

        // ========== WATER SURVEY FUNCTIONALITY ==========

        function resetForm() {
            $('#waterSanitationForm')[0].reset();
            $('#editIndex').val('-1');
            $('#formTitle').text('Add New Survey Entry');
            $('#saveSurveyBtn').text('Add Entry');
            $('#cancelEditBtn').hide();
            
            // Remove any history info that was added during editing
            $('.alert-info').remove();
        }

        function populateFormForEdit(survey, index) {
            $('#editIndex').val(index);
            $('#formTitle').text('Edit Survey Entry');
            $('#saveSurveyBtn').text('Update Entry');
            $('#cancelEditBtn').show();

            // Populate fields
            $('#purok_name').val(survey.purok_name ?? '');
            $('#first_name').val(survey.first_name ?? '');
            $('#last_name').val(survey.last_name ?? '');
            $('#level1_point_source').val(survey.level1_point_source ?? '');
            $('#level2_communal_faucet').val(survey.level2_communal_faucet ?? '');
            $('#level3_individual_connection').val(survey.level3_individual_connection ?? '');
            $('#others_specify').val(survey.others_specify ?? '');
            $('#has_access_basic_water').val(survey.has_access_basic_water ?? '');
            $('#within_premises').val(survey.within_premises ?? '');
            $('#available_24_7').val(survey.available_24_7 ?? '');
            $('#validation_date').val(survey.validation_date ?? '');
            $('#e_coli_result').val(survey.e_coli_result ?? '');
            $('#test_result').val(survey.test_result ?? '');
            $('#safely_managed_service').val(survey.safely_managed_service ?? '');
            $('#flush_septic_tank').val(survey.flush_septic_tank ?? '');
            $('#septic_sewerage_connected').val(survey.septic_sewerage_connected ?? '');
            $('#ventilated_pit_latrine').val(survey.ventilated_pit_latrine ?? '');
            $('#nhts_number').val(survey.nhts_number ?? '');
            $('#non_nhts_number').val(survey.non_nhts_number ?? '');
            $('#test_date').val(survey.test_date ?? '');
            
            // Show edit history information if available
            if (survey.created_at || survey.created_by) {
                const historyInfo = `
                    <div class="alert alert-info mt-2">
                        <small>
                            <strong>Edit History:</strong><br>
                            Created: ${survey.created_at || 'Unknown'} by ${survey.created_by || 'Unknown'}<br>
                            ${survey.updated_at ? `Last Updated: ${survey.updated_at} by ${survey.updated_by || 'Unknown'}` : ''}
                        </small>
                    </div>
                `;
                $('#formTitle').after(historyInfo);
            }
        }

        function renderSurveyTable(surveys) {
            const tableBody = $('#existingSurveysTable tbody');
            const noSurveysMessage = $('#noSurveysMessage');
            tableBody.empty();

            if (!Array.isArray(surveys)) {
                console.error("renderSurveyTable received non-array:", surveys);
                noSurveysMessage.text("Error: Invalid survey data received.").show();
                return;
            }

            if (surveys && surveys.length > 0) {
                let hasValidSurveys = false;

                surveys.forEach((survey, index) => {
                    if (survey === null || typeof survey !== 'object') {
                        console.warn(`Skipping invalid survey data at index ${index}:`, survey);
                        return;
                    }

                    hasValidSurveys = true;

                    const row = `
                        <tr data-index="${index}" style="cursor: pointer;">
                            <td>${survey.purok_name ?? '-'}</td>
                            <td>${survey.first_name ?? '-'}</td>
                            <td>${survey.last_name ?? '-'}</td>
                            <td>${survey.level1_point_source ?? '0'}</td>
                            <td>${survey.level2_communal_faucet ?? '0'}</td>
                            <td>${survey.level3_individual_connection ?? '0'}</td>
                            <td>${survey.others_specify || '-'}</td>
                            <td>${survey.has_access_basic_water ?? 'N/A'}</td>
                            <td>${survey.within_premises ?? 'N/A'}</td>
                            <td>${survey.available_24_7 ?? 'N/A'}</td>
                            <td>${survey.validation_date || '-'}</td>
                            <td>${survey.test_date || '-'}</td>
                            <td>${survey.e_coli_result ?? 'N/A'}</td>
                            <td>${survey.test_result ?? 'N/A'}</td>
                            <td>${survey.safely_managed_service ?? 'N/A'}</td>
                            <td>${survey.flush_septic_tank ?? '0'}</td>
                            <td>${survey.septic_sewerage_connected ?? '0'}</td>
                            <td>${survey.ventilated_pit_latrine ?? '0'}</td>
                            <td>${survey.nhts_number ?? '0'}</td>
                            <td>${survey.non_nhts_number ?? '0'}</td>
                            <td>
                                <button class="btn btn-primary btn-sm edit-survey" data-index="${index}" title="Edit this entry">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                            </td>
                        </tr>
                    `;
                    tableBody.append(row);
                });

                if (hasValidSurveys) {
                    noSurveysMessage.hide();
                } else {
                    noSurveysMessage.text("No valid survey entries found.").show();
                }

            } else {
                noSurveysMessage.text("No survey entries yet.").show();
            }
        }

        function saveAllSurveys(markerId, surveysArray, callback) {
            if (!markerId) {
                console.error("Save Error: markerId is missing.");
                Swal.fire('Save Error', 'Cannot save data: Marker ID is missing.', 'error');
                if (callback) callback(false, 'Marker ID missing');
                return;
            }

            $.ajax({
                url: 'save_survey_data.php',
                type: 'POST',
                data: {
                    marker_id: markerId,
                    survey_data: JSON.stringify(surveysArray)
                },
                dataType: 'json',
                success: function(response) {
                    if (response && response.success) {
                        if (callback) callback(true, null);
                    } else {
                        const errorMsg = response?.message || 'Failed to save survey data on the server.';
                        console.error("Save Failed:", errorMsg, response);
                        Swal.fire('Save Failed', errorMsg, 'error');
                        if (callback) callback(false, errorMsg);
                    }
                },
                error: function(xhr, status, error) {
                    console.error("AJAX Save Error:", status, error, xhr.responseText);
                    const errorMsg = `Could not save data to the server. Status: ${status}, Error: ${error}`;
                    Swal.fire('AJAX Error', errorMsg, 'error');
                    if (callback) callback(false, 'AJAX error: ' + error);
                }
            });
        }

        function toggleSurveyList(show) {
            const listCol = $('#surveyListColumn');
            const formCol = $('#surveyFormColumn');
            const btn = $('#toggleSurveyListBtn');

            if (!listCol.length || !formCol.length || !btn.length) {
                console.error("Toggle elements not found (listCol, formCol, or btn).");
                return;
            }

            if (show) {
                listCol.removeClass('d-none');
                formCol.removeClass('col-lg-12').addClass('col-lg-6');
                btn.text('Hide Existing Surveys');
                btn.removeClass('btn-outline-secondary').addClass('btn-secondary');

                setTimeout(() => {
                    renderSurveyTable(currentSurveys);
                }, 100);
            } else {
                listCol.addClass('d-none');
                formCol.removeClass('col-lg-6').addClass('col-lg-12');
                btn.text('View Existing Surveys');
                btn.removeClass('btn-secondary').addClass('btn-outline-secondary');
            }
        }

        function populateLocationInfo() {
            if (window.selectedMarkerData) {
                const markerData = window.selectedMarkerData;
                const locationAlert = document.getElementById('locationInfoAlert');
                const locationText = document.getElementById('surveyLocationText');
                const statusBadge = document.getElementById('locationStatusBadge');

                if (locationAlert && locationText && statusBadge) {
                    locationAlert.style.display = 'block';

                    let locationInfo = '';
                    if (markerData.address && markerData.address !== 'Location not specified') {
                        locationInfo = markerData.address;
                    } else if (markerData.location_name && markerData.location_name !== 'Location not specified') {
                        locationInfo = markerData.location_name;
                    } else {
                        // Try to get a more descriptive name from the database or use a generic name
                        locationInfo = `Survey Location ${markerData.id}`;
                    }

                    locationText.textContent = locationInfo;

                    const status = markerData.status || 'pending';
                    const statusColor = getStatusColorForBadge(status);
                    statusBadge.textContent = getStatusTextForBadge(status);
                    statusBadge.className = `badge ${statusColor}`;

                    const purokInput = document.getElementById('purok_name');
                    if (purokInput && !purokInput.value && markerData.address && markerData.address !== 'Location not specified') {
                        purokInput.value = markerData.address;
                    }
                }
            }
        }

        function getStatusColorForBadge(status) {
            switch (status?.toLowerCase()) {
                case 'done':
                case 'completed':
                    return 'bg-success';
                case 'ongoing':
                case 'in_progress':
                case 'inprogress':
                    return 'bg-primary';
                case 'pending':
                    return 'bg-warning';
                default:
                    return 'bg-secondary';
            }
        }

        function getStatusTextForBadge(status) {
            switch (status?.toLowerCase()) {
                case 'done':
                case 'completed':
                    return 'Completed';
                case 'ongoing':
                case 'in_progress':
                    return 'In Progress';
                case 'pending':
                    return 'Pending';
                default:
                    return 'Unknown';
            }
        }

        // Initialize water survey functionality when DOM is ready
        $(document).ready(function() {
            // Button to toggle the visibility of the existing surveys list
            $('#toggleSurveyListBtn').on('click', function() {
                const isListHidden = $('#surveyListColumn').hasClass('d-none');
                toggleSurveyList(isListHidden);
            });

            // Water survey button event listener
            $('#btnWaterSanitation').on('click', function() {
                const markerData = window.selectedMarkerData;
                if (!markerData || !markerData.id) {
                    Swal.fire("Error", "No marker selected or marker data is invalid.", "warning");
                    return;
                }

                const currentUser = loggedInUsername.trim().toLowerCase();
                const userRole = loggedInRole.trim().toLowerCase();
                const assignedUser = (markerData.field_worker_username || '').trim().toLowerCase();

                const hasAccess = userRole === "admin" || 
                                 (userRole === "field_worker" && currentUser === assignedUser) ||
                                 (userRole === "field_worker" && (!assignedUser || assignedUser === 'unassigned'));

                if (!hasAccess) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Access Denied',
                        text: 'This location is assigned to another field worker.',
                        timer: 3000,
                        showConfirmButton: true
                    });
                    return;
                }

                currentMarkerId = markerData.id;
                $('#marker_id').val(currentMarkerId);
                $('#marker_address').val(markerData.address || 'N/A');

                // Reset state BEFORE fetching new data
                resetForm();
                toggleSurveyList(false);
                currentSurveys = [];
                renderSurveyTable([]);
                $('#noSurveysMessage').hide();

                // Fetch existing survey data for this marker
                $.ajax({
                    url: 'fetch_survey_data.php',
                    type: 'GET',
                    data: {
                        marker_id: currentMarkerId
                    },
                    dataType: 'json',
                    success: function(data) {
                        if (data && data.success && data.data) {
                            $('#marker_address').val(data.data.address || markerData.address || 'N/A');

                            let fetchedSurveys = [];
                            const surveyDataField = data.data.water_supply_survey;

                            if (surveyDataField) {
                                if (typeof surveyDataField === 'string') {
                                    try {
                                        fetchedSurveys = JSON.parse(surveyDataField);
                                        if (!Array.isArray(fetchedSurveys)) {
                                            console.warn("Parsed survey data is not an array, resetting.", fetchedSurveys);
                                            fetchedSurveys = [];
                                        }
                                    } catch (e) {
                                        console.error("Error parsing survey JSON:", e, surveyDataField);
                                        Swal.fire('Data Error', 'Could not parse existing survey data. Please check the data format.', 'warning');
                                        fetchedSurveys = [];
                                    }
                                } else if (Array.isArray(surveyDataField)) {
                                    fetchedSurveys = surveyDataField;
                                } else {
                                    console.warn("Received survey data is not a string or array:", surveyDataField);
                                    fetchedSurveys = [];
                                }
                            }
                            currentSurveys = fetchedSurveys;
                            renderSurveyTable(currentSurveys);
                        } else {
                            console.log("No survey data found or fetch failed:", data ? data.message : "No response message");
                            currentSurveys = [];
                            renderSurveyTable(currentSurveys);
                        }

                        const sanitationModal = new bootstrap.Modal(document.getElementById("sanitationModal"));
                        if (sanitationModal) {
                            sanitationModal.show();
                        } else {
                            console.error("Sanitation Modal element not found!");
                            Swal.fire("UI Error", "Could not find the sanitation modal element.", "error");
                            currentMarkerId = null;
                            return;
                        }

                        const markerPopupModalEl = document.getElementById("markerPopupModal");
                        if (markerPopupModalEl) {
                            const markerPopupModal = bootstrap.Modal.getInstance(markerPopupModalEl);
                            if (markerPopupModal && markerPopupModal._isShown) {
                                markerPopupModal.hide();
                            }
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error("AJAX Error fetching data:", status, error, xhr.responseText);
                        Swal.fire("AJAX Error", "Failed to load survey data. Please check connection or try again.", "error");
                        currentMarkerId = null;
                    }
                });
            });

            // Show location info when modal is shown
            $('#sanitationModal').on('shown.bs.modal', function() {
                populateLocationInfo();
            });

            // Form Submission (Handles both Add and Update)
            $('#waterSanitationForm').on('submit', function(e) {
                e.preventDefault();

                const editIndex = parseInt($('#editIndex').val(), 10);

                const surveyEntry = {
                    location_id: window.selectedMarkerData ? window.selectedMarkerData.id : null,
                    location_address: window.selectedMarkerData ? window.selectedMarkerData.address : null,
                    location_coordinates: window.selectedMarkerData ? {
                        lat: window.selectedMarkerData.lat,
                        lng: window.selectedMarkerData.lng
                    } : null,
                    purok_name: $('#purok_name').val().trim(),
                    first_name: $('#first_name').val().trim(),
                    last_name: $('#last_name').val().trim(),
                    level1_point_source: $('#level1_point_source').val() || null,
                    level2_communal_faucet: $('#level2_communal_faucet').val() || null,
                    level3_individual_connection: $('#level3_individual_connection').val() || null,
                    others_specify: $('#others_specify').val().trim(),
                    has_access_basic_water: $('#has_access_basic_water').val() || null,
                    within_premises: $('#within_premises').val() || null,
                    available_24_7: $('#available_24_7').val() || null,
                    validation_date: $('#validation_date').val(),
                    e_coli_result: $('#e_coli_result').val() || null,
                    test_result: $('#test_result').val() || null,
                    safely_managed_service: $('#safely_managed_service').val() || null,
                    flush_septic_tank: $('#flush_septic_tank').val() || null,
                    septic_sewerage_connected: $('#septic_sewerage_connected').val() || null,
                    ventilated_pit_latrine: $('#ventilated_pit_latrine').val() || null,
                    nhts_number: $('#nhts_number').val() || null,
                    non_nhts_number: $('#non_nhts_number').val() || null,
                    test_date: $('#test_date').val()
                };

                // Basic Client-Side Validation
                if (!surveyEntry.purok_name || !surveyEntry.first_name || !surveyEntry.last_name) {
                    Swal.fire('Missing Information', 'Purok, First Name, and Last Name are required.', 'warning');
                    return;
                }

                let surveysBeforeSave = [...currentSurveys];

                if (editIndex >= 0) {
                    currentSurveys[editIndex] = surveyEntry;
                } else {
                    currentSurveys.push(surveyEntry);
                }

                saveAllSurveys(currentMarkerId, currentSurveys, (success, errorMsg) => {
                    if (success) {
                        renderSurveyTable(currentSurveys);
                        resetForm();
                        Swal.fire({
                            title: editIndex >= 0 ? 'Updated!' : 'Added!',
                            text: `Survey entry ${editIndex >= 0 ? 'updated' : 'added'} successfully.`,
                            icon: 'success',
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 3000,
                            timerProgressBar: true
                        });
                    } else {
                        currentSurveys = surveysBeforeSave;
                        Swal.fire('Save Error', `Could not save changes: ${errorMsg || 'Unknown server error'}`, 'error');
                        if (editIndex < 0) {
                            resetForm();
                        }
                    }
                });
            });

            // Edit Button Click (Event Delegation)
            $('#existingSurveysTable tbody').on('click', '.edit-survey', function(e) {
                e.stopPropagation();
                const indexToEdit = $(this).data('index');

                if (typeof indexToEdit !== 'undefined' && currentSurveys[indexToEdit]) {
                    const surveyToEdit = currentSurveys[indexToEdit];
                    populateFormForEdit(surveyToEdit, indexToEdit);
                    toggleSurveyList(false);

                    const formElement = document.getElementById('waterSanitationForm');
                    if (formElement) {
                        formElement.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }

                    Swal.fire({
                        title: 'Edit Mode',
                        text: 'Survey entry loaded for editing. Make your changes and click Update Entry.',
                        icon: 'info',
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 3000
                    });
                } else {
                    console.error("Could not find survey data for index:", indexToEdit);
                    Swal.fire("Error", "Could not load survey data for editing. The list might be out of sync.", "error");
                }
            });

            // Row Click to Edit (Alternative way to edit)
            $('#existingSurveysTable tbody').on('click', 'tr', function(e) {
                if ($(e.target).closest('.edit-survey').length > 0) {
                    return;
                }

                const indexToEdit = $(this).data('index');
                if (typeof indexToEdit !== 'undefined' && currentSurveys[indexToEdit]) {
                    const surveyToEdit = currentSurveys[indexToEdit];
                    populateFormForEdit(surveyToEdit, indexToEdit);
                    toggleSurveyList(false);

                    const formElement = document.getElementById('waterSanitationForm');
                    if (formElement) {
                        formElement.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }

                    Swal.fire({
                        title: 'Edit Mode',
                        text: 'Survey entry loaded for editing. Make your changes and click Update Entry.',
                        icon: 'info',
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 3000
                    });
                }
            });

            // Cancel Edit Button Click
            $('#cancelEditBtn').on('click', function() {
                resetForm();
            });

            // Modal Hidden Event: Clean up state
            $('#sanitationModal').on('hidden.bs.modal', function() {
                resetForm();
                $('#existingSurveysTable tbody').empty();
                $('#noSurveysMessage').hide();
                toggleSurveyList(false);
                currentSurveys = [];
                currentMarkerId = null;
            });
        });

        // Enhanced marker creation with accurate positioning
        function createMarker(location) {
            const lat = parseFloat(location.lat);
            const lng = parseFloat(location.lng);

            // Validate coordinates are within Bago City bounds
            if (!isValidBagoCityLocation(lat, lng)) {
                console.warn(`Marker ${location.id} has coordinates outside Bago City: ${lat}, ${lng}`);
                // You might want to handle this case differently
            }

            const statusColors = {
                'pending': '#ffc107',     // Yellow for pending
                'in-progress': '#007bff', // Blue for in-progress
                'completed': '#28a745',   // Green for completed
                'done': '#28a745'         // Green for done
            };

            const markerIcon = L.divIcon({
                className: 'custom-marker',
                html: `
            <div class="marker-div" style="text-align: center;">
                <div class="${location.status === 'pending' ? 'pulse-marker' : 'normal-marker'}" 
                     style="background-color: ${statusColors[location.status] || '#6c757d'}; 
                            color: white; 
                            width: 40px; 
                            height: 40px; 
                            border-radius: 50%; 
                            border: 3px solid white; 
                            display: flex; 
                            align-items: center; 
                            justify-content: center;
                            font-size: 18px;">
                    ${getStatusIcon(location.status)}
                </div>
                <h6 class="worker-badge">${location.field_worker_username || 'Unassigned'}</h6>
            </div>
        `,
                iconSize: [40, 55],
                iconAnchor: [20, 50]
            });

            const marker = L.marker([lat, lng], {
                icon: markerIcon
            }).addTo(map);

            // Enhanced popup with status update functionality and accuracy indicators
            let accuracyIndicator = '';
            if (location.coordinate_accuracy) {
                const accuracy = location.coordinate_accuracy;
                const accuracyIcon = accuracy.accurate_coordinates_used ? '🎯' : '📍';
                const accuracyText = accuracy.accurate_coordinates_used ? 'High Accuracy' : 'Standard';
                const accuracyColor = accuracy.accurate_coordinates_used ? 'success' : 'info';
                
                accuracyIndicator = `
                    <p class="mb-1"><strong>Accuracy:</strong> 
                        <span class="badge bg-${accuracyColor}">${accuracyIcon} ${accuracyText}</span>
                    </p>
                `;
                
                if (accuracy.coordinates_corrected) {
                    accuracyIndicator += `
                        <p class="mb-1 text-success"><strong>Note:</strong> ✨ Coordinates corrected for accuracy</p>
                    `;
                }
            }
            
            const popupContent = `
        <div class="text-center p-2" style="min-width: 250px;">
            <h6 class="fw-bold text-primary mb-2">
                <i class="bi bi-geo-alt-fill me-1"></i>Location Details
            </h6>
            <div class="text-start mb-3">
                <p class="mb-1"><strong>Address:</strong> ${location.address || 'Not specified'}</p>
                <p class="mb-1"><strong>Status:</strong> 
                    <span class="badge bg-${getStatusBadgeColor(location.status)}">${getStatusText(location.status)}</span>
                </p>
                <p class="mb-1"><strong>Field Worker:</strong> ${location.field_worker_username || 'Unassigned'}</p>
                <p class="mb-1"><strong>Coordinates:</strong> ${lat.toFixed(6)}, ${lng.toFixed(6)}</p>
                ${accuracyIndicator}
                ${location.remarks ? `<p class="mb-1"><strong>Remarks:</strong> ${location.remarks}</p>` : ''}
            </div>
            <div class="d-grid gap-2">
                <button class="btn btn-sm btn-primary" onclick="openStatusUpdateModal(${location.id})">
                    <i class="bi bi-pencil-square me-1"></i>Update Status
                </button>
                <button class="btn btn-sm btn-outline-primary" onclick="openWaterSurvey(${location.id})">
                    <i class="bi bi-droplet me-1"></i>Water Survey
                </button>
            </div>
        </div>
    `;

            marker.bindPopup(popupContent);
            return marker;
        }

        // Validate if location is within Bago City bounds
        function isValidBagoCityLocation(lat, lng) {
            const bagoBounds = {
                north: 10.68,
                south: 10.41,
                east: 123.1,
                west: 122.72
            };

            return lat >= bagoBounds.south && lat <= bagoBounds.north &&
                lng >= bagoBounds.west && lng <= bagoBounds.east;
        }

        function getStatusIcon(status) {
            switch (status) {
                case 'completed':
                case 'done':
                    return '<i class="bi bi-check-circle-fill"></i>';
                case 'in-progress':
                    return '<i class="bi bi-arrow-repeat"></i>';
                case 'pending':
                    return '<i class="bi bi-clock-fill"></i>';
                default:
                    return '<i class="bi bi-geo-alt-fill"></i>';
            }
        }

        function getStatusBadgeColor(status) {
            switch (status) {
                case 'completed':
                case 'done':
                    return 'success';
                case 'in-progress':
                    return 'info';
                case 'pending':
                    return 'warning';
                default:
                    return 'secondary';
            }
        }

        function getStatusText(status) {
            switch (status) {
                case 'completed':
                case 'done':
                    return 'Completed';
                case 'in-progress':
                    return 'In Progress';
                case 'pending':
                    return 'Pending';
                default:
                    return status;
            }
        }

        // Enhanced status update modal functionality
        function openStatusUpdateModal(markerId) {
            // Find marker data
            const marker = markersArray.find(m => m.markerData && m.markerData.id == markerId);
            if (!marker || !marker.markerData) {
                Swal.fire('Error', 'Marker data not found', 'error');
                return;
            }

            const markerData = marker.markerData;

            // Populate form with current data
            document.getElementById('updateMarkerId').value = markerData.id;
            document.getElementById('updateAddress').value = markerData.address || 'Location in Bago City';
            document.getElementById('updateLatitude').value = markerData.lat || '';
            document.getElementById('updateLongitude').value = markerData.lng || '';
            document.getElementById('updateFieldWorker').value = markerData.field_worker_id || '';
            document.getElementById('updateStatus').value = markerData.status || 'pending';

            // Set scheduled date to today if not set
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('updateInspectionDate').value = markerData.scheduled_date || today;
            document.getElementById('updateRemarks').value = markerData.remarks || '';

            // Show modal
            const modal = new bootstrap.Modal(document.getElementById('statusUpdateModal'));
            modal.show();
        }

        // Save status update
        document.addEventListener('DOMContentLoaded', function() {
            const saveStatusBtn = document.getElementById('saveStatusUpdate');
            if (saveStatusBtn) {
                saveStatusBtn.addEventListener('click', function() {
                    const form = document.getElementById('statusUpdateForm');
                    const formData = new FormData(form);

                    // Show loading state
                    const originalText = saveStatusBtn.innerHTML;
                    saveStatusBtn.innerHTML = '<i class="bi bi-arrow-repeat spinner"></i> Saving...';
                    saveStatusBtn.disabled = true;

                    fetch('update_marker_status.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                // Close modal
                                const modal = bootstrap.Modal.getInstance(document.getElementById('statusUpdateModal'));
                                modal.hide();

                                // Show success message
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Success!',
                                    text: 'Status updated successfully',
                                    toast: true,
                                    position: 'top-end',
                                    showConfirmButton: false,
                                    timer: 3000
                                });

                                // Reload markers to reflect changes
                                setTimeout(() => {
                                    loadMarkers();
                                }, 1000);

                            } else {
                                Swal.fire('Error', data.message || 'Failed to update status', 'error');
                            }
                        })
                        .catch(error => {
                            console.error('Error updating status:', error);
                            Swal.fire('Error', 'Network error occurred', 'error');
                        })
                        .finally(() => {
                            // Restore button state
                            saveStatusBtn.innerHTML = originalText;
                            saveStatusBtn.disabled = false;
                        });
                });
            }
        });

        // Enhanced marker loading with accurate positioning
        function loadMarkers() {
            // Clear existing markers
            markersArray.forEach(marker => map.removeLayer(marker));
            markersArray = [];

            fetch("get_enhanced_markers.php")
                .then(response => response.json())
                .then(data => {
                    if (!data || !Array.isArray(data.markers)) {
                        console.error("Invalid markers data");
                        return;
                    }

                    data.markers.forEach(markerData => {
                        const lat = parseFloat(markerData.lat);
                        const lng = parseFloat(markerData.lng);

                        // Only create marker if coordinates are valid
                        if (!isNaN(lat) && !isNaN(lng)) {
                            const marker = createMarker(markerData);
                            marker.markerData = markerData;
                            markersArray.push(marker);

                            // Add click event for status updates
                            marker.on('click', function() {
                                const currentUser = loggedInUsername.trim().toLowerCase();
                                const userRole = loggedInRole.trim().toLowerCase();
                                const assignedUser = (markerData.field_worker_username || '').trim().toLowerCase();

                                console.log('Access Check:', { currentUser, userRole, assignedUser, markerData });

                                const isAdmin = userRole === "admin";
                                const isAssignedFieldworker = userRole === "field_worker" && currentUser === assignedUser;
                                const isUnassignedMarker = !assignedUser || assignedUser === 'unassigned';

                                // Allow access for: Admin, Assigned Field Worker, or Field Worker for unassigned markers
                                if (isAdmin || isAssignedFieldworker || (userRole === "field_worker" && isUnassignedMarker)) {
                                    // Show both options - status update and water survey
                                    marker.openPopup();
                                } else {
                                    Swal.fire({
                                        icon: 'warning',
                                        title: 'Access Denied',
                                        text: 'This location is assigned to another field worker.',
                                        timer: 3000,
                                        showConfirmButton: true
                                    });
                                }
                            });
                        } else {
                            console.warn('Invalid coordinates for marker:', markerData.id, markerData.lat, markerData.lng);
                        }
                    });
                })
                .catch(error => {
                    console.error("Error loading markers:", error);
                    Swal.fire('Error', 'Failed to load markers', 'error');
                });
        }

        // Print functionality for Water Survey Form
        document.addEventListener('DOMContentLoaded', function() {
            const printBtn = document.getElementById('printSurveyBtn');
            if (printBtn) {
                printBtn.addEventListener('click', function() {
                    // Get the current form data to populate the printable version
                    const formData = {
                        purok_name: document.getElementById('purok_name').value,
                        first_name: document.getElementById('first_name').value,
                        last_name: document.getElementById('last_name').value,
                        level1_point_source: document.getElementById('level1_point_source').value,
                        level2_communal_faucet: document.getElementById('level2_communal_faucet').value,
                        level3_individual_connection: document.getElementById('level3_individual_connection').value,
                        others_specify: document.getElementById('others_specify').value,
                        has_access_basic_water: document.getElementById('has_access_basic_water').value,
                        within_premises: document.getElementById('within_premises').value,
                        available_24_7: document.getElementById('available_24_7').value,
                        validation_date: document.getElementById('validation_date').value,
                        test_date: document.getElementById('test_date').value,
                        e_coli_result: document.getElementById('e_coli_result').value,
                        test_result: document.getElementById('test_result').value,
                        safely_managed_service: document.getElementById('safely_managed_service').value,
                        flush_septic_tank: document.getElementById('flush_septic_tank').value,
                        septic_sewerage_connected: document.getElementById('septic_sewerage_connected').value,
                        ventilated_pit_latrine: document.getElementById('ventilated_pit_latrine').value,
                        nhts_number: document.getElementById('nhts_number').value,
                        non_nhts_number: document.getElementById('non_nhts_number').value,
                        marker_address: document.getElementById('marker_address').value
                    };

                    // Create a new window for printing
                    const printWindow = window.open('', '_blank', 'width=800,height=600');
                    
                    // Get the current date and time
                    const now = new Date();
                    const printDate = now.toLocaleDateString('en-US', {
                        year: 'numeric',
                        month: 'long',
                        day: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit'
                    });

                    // Create the printable HTML content
                    const printContent = `
                        <!DOCTYPE html>
                        <html>
                        <head>
                            <title>Water Supply & Sanitation Survey - Print</title>
                            <style>
                                body {
                                    font-family: Arial, sans-serif;
                                    font-size: 12px;
                                    line-height: 1.4;
                                    margin: 20px;
                                    color: #000;
                                }
                                .header {
                                    text-align: center;
                                    border-bottom: 2px solid #000;
                                    padding-bottom: 10px;
                                    margin-bottom: 20px;
                                }
                                .header h1 {
                                    margin: 0;
                                    font-size: 18px;
                                    color: #000;
                                }
                                .header p {
                                    margin: 5px 0 0 0;
                                    font-size: 10px;
                                }
                                .form-section {
                                    margin-bottom: 15px;
                                }
                                .form-section h3 {
                                    background: #f0f0f0;
                                    padding: 5px;
                                    margin: 0 0 10px 0;
                                    font-size: 14px;
                                    border: 1px solid #000;
                                }
                                .form-row {
                                    display: flex;
                                    margin-bottom: 8px;
                                }
                                .form-field {
                                    flex: 1;
                                    margin-right: 10px;
                                }
                                .form-field:last-child {
                                    margin-right: 0;
                                }
                                .form-label {
                                    font-weight: bold;
                                    display: block;
                                    margin-bottom: 2px;
                                }
                                .form-value {
                                    border: 1px solid #000;
                                    padding: 4px;
                                    min-height: 20px;
                                    background: white;
                                }
                                .full-width {
                                    width: 100%;
                                }
                                .signature-section {
                                    margin-top: 30px;
                                    display: flex;
                                    justify-content: space-between;
                                }
                                .signature-box {
                                    width: 200px;
                                    text-align: center;
                                }
                                .signature-line {
                                    border-bottom: 1px solid #000;
                                    height: 40px;
                                    margin-bottom: 5px;
                                }
                                @media print {
                                    body { margin: 0; }
                                    .no-print { display: none; }
                                }
                            </style>
                        </head>
                        <body>
                            <div class="header">
                                <div style="display: flex; align-items: center; justify-content: center; margin-bottom: 10px;">
                                    <img src="includes/doh.png" alt="DOH Logo" style="height: 40px; width: auto; margin-right: 15px;">
                                    <h1 style="margin: 0;">WATER SUPPLY & SANITATION SURVEY</h1>
                                </div>
                                <p>Bago City Health Office</p>
                                <p>Printed on: ${printDate}</p>
                            </div>

                            <div class="form-section">
                                <h3>Personal Information</h3>
                                <div class="form-row">
                                    <div class="form-field">
                                        <label class="form-label">Purok Name:</label>
                                        <div class="form-value">${formData.purok_name || ''}</div>
                                    </div>
                                    <div class="form-field">
                                        <label class="form-label">First Name:</label>
                                        <div class="form-value">${formData.first_name || ''}</div>
                                    </div>
                                    <div class="form-field">
                                        <label class="form-label">Last Name:</label>
                                        <div class="form-value">${formData.last_name || ''}</div>
                                    </div>
                                </div>
                            </div>

                            <div class="form-section">
                                <h3>Water Source</h3>
                                <div class="form-row">
                                    <div class="form-field">
                                        <label class="form-label">Level 1 (Point Source):</label>
                                        <div class="form-value">${formData.level1_point_source || ''}</div>
                                    </div>
                                    <div class="form-field">
                                        <label class="form-label">Level 2 (Communal Faucet):</label>
                                        <div class="form-value">${formData.level2_communal_faucet || ''}</div>
                                    </div>
                                    <div class="form-field">
                                        <label class="form-label">Level 3 (Individual Connection):</label>
                                        <div class="form-value">${formData.level3_individual_connection || ''}</div>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-field full-width">
                                        <label class="form-label">Others (Specify):</label>
                                        <div class="form-value">${formData.others_specify || ''}</div>
                                    </div>
                                </div>
                            </div>

                            <div class="form-section">
                                <h3>Water Access Details</h3>
                                <div class="form-row">
                                    <div class="form-field">
                                        <label class="form-label">Has Basic Access:</label>
                                        <div class="form-value">${formData.has_access_basic_water || ''}</div>
                                    </div>
                                    <div class="form-field">
                                        <label class="form-label">Within Premises:</label>
                                        <div class="form-value">${formData.within_premises || ''}</div>
                                    </div>
                                    <div class="form-field">
                                        <label class="form-label">Available 24/7:</label>
                                        <div class="form-value">${formData.available_24_7 || ''}</div>
                                    </div>
                                </div>
                            </div>

                            <div class="form-section">
                                <h3>Testing & Validation</h3>
                                <div class="form-row">
                                    <div class="form-field">
                                        <label class="form-label">Validation Date:</label>
                                        <div class="form-value">${formData.validation_date || ''}</div>
                                    </div>
                                    <div class="form-field">
                                        <label class="form-label">Test Date:</label>
                                        <div class="form-value">${formData.test_date || ''}</div>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-field">
                                        <label class="form-label">E. Coli Result:</label>
                                        <div class="form-value">${formData.e_coli_result || ''}</div>
                                    </div>
                                    <div class="form-field">
                                        <label class="form-label">Overall Test Result:</label>
                                        <div class="form-value">${formData.test_result || ''}</div>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-field full-width">
                                        <label class="form-label">Safely Managed Service:</label>
                                        <div class="form-value">${formData.safely_managed_service || ''}</div>
                                    </div>
                                </div>
                            </div>

                            <div class="form-section">
                                <h3>Sanitation Facilities</h3>
                                <div class="form-row">
                                    <div class="form-field">
                                        <label class="form-label">Flush/Septic Tank:</label>
                                        <div class="form-value">${formData.flush_septic_tank || ''}</div>
                                    </div>
                                    <div class="form-field">
                                        <label class="form-label">Septic/Sewer Connected:</label>
                                        <div class="form-value">${formData.septic_sewerage_connected || ''}</div>
                                    </div>
                                    <div class="form-field">
                                        <label class="form-label">Ventilated Pit Latrine:</label>
                                        <div class="form-value">${formData.ventilated_pit_latrine || ''}</div>
                                    </div>
                                </div>
                            </div>

                            <div class="form-section">
                                <h3>Household Information</h3>
                                <div class="form-row">
                                    <div class="form-field">
                                        <label class="form-label">NHTS Households:</label>
                                        <div class="form-value">${formData.nhts_number || ''}</div>
                                    </div>
                                    <div class="form-field">
                                        <label class="form-label">Non-NHTS Households:</label>
                                        <div class="form-value">${formData.non_nhts_number || ''}</div>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-field full-width">
                                        <label class="form-label">Address (General Location):</label>
                                        <div class="form-value">${formData.marker_address || ''}</div>
                                    </div>
                                </div>
                            </div>

                            <div class="signature-section">
                                <div class="signature-box">
                                    <div class="signature-line"></div>
                                    <label>Surveyor Signature</label>
                                </div>
                                <div class="signature-box">
                                    <div class="signature-line"></div>
                                    <label>Date</label>
                                </div>
                            </div>
                        </body>
                        </html>
                    `;

                    // Write content to print window
                    printWindow.document.write(printContent);
                    printWindow.document.close();

                    // Wait for content to load, then print
                    printWindow.onload = function() {
                        setTimeout(function() {
                            printWindow.print();
                            printWindow.close();
                        }, 250);
                    };
                });
            }
        });

        // ========== ADMIN FIELD WORKER SURVEY FUNCTIONALITY ==========
        
        // Admin button to view field worker data
        $('#btnViewFieldWorkerData').on('click', function() {
            const markerData = window.selectedMarkerData;
            if (!markerData || !markerData.id) {
                Swal.fire("Error", "No marker selected or marker data is invalid.", "warning");
                return;
            }

            // Populate admin modal with marker data
            populateAdminSurveyModal(markerData);
            
            // Show the admin survey modal
            const adminModal = new bootstrap.Modal(document.getElementById("fieldWorkerSurveyModal"));
            adminModal.show();
        });

        // Function to populate admin survey modal
        function populateAdminSurveyModal(markerData) {
            // Update location information
            document.getElementById('adminSurveyLocationText').textContent = 
                `${markerData.address || markerData.location_name || 'Unknown Location'} (ID: ${markerData.id})`;
            
            // Update location status badge
            const statusBadge = document.getElementById('adminLocationStatusBadge');
            statusBadge.textContent = markerData.status || 'Unknown';
            statusBadge.className = `badge bg-${getStatusBadgeColor(markerData.status)}`;

            // Update field worker information
            const workerInfo = document.getElementById('adminFieldWorkerInfo');
            const workerId = markerData.field_worker_id || markerData.assigned_worker;
            
            if (workerId) {
                // Get worker name from map or fallback to existing data
                const workerName = fieldWorkersMap[workerId] || 
                                 markerData.field_worker_fullname || 
                                 markerData.field_worker_username || 
                                 'Unknown Worker';
                workerInfo.textContent = workerName;
                document.getElementById('adminWorkerStatusBadge').textContent = 'Assigned';
                document.getElementById('adminWorkerStatusBadge').className = 'badge bg-success';
            } else {
                workerInfo.textContent = 'No field worker assigned';
                document.getElementById('adminWorkerStatusBadge').textContent = 'Unassigned';
                document.getElementById('adminWorkerStatusBadge').className = 'badge bg-warning';
            }

            // Load and display survey data
            loadAdminSurveyData(markerData.id);
        }

        // Function to load survey data for admin view
        function loadAdminSurveyData(markerId) {
            // Show loading state
            const tbody = document.getElementById('adminSurveyTableBody');
            tbody.innerHTML = '<tr><td colspan="10" class="text-center"><div class="spinner-border spinner-border-sm me-2"></div>Loading survey data...</td></tr>';
            
            fetch(`api/admin_survey_management.php?action=get_surveys&marker_id=${markerId}`)
                .then(response => response.json())
                .then(data => {
                    console.log('Admin survey data loaded:', data);
                    if (data.success && data.surveys) {
                        window.currentAdminSurveys = data.surveys; // Store for later use
                        renderAdminSurveyTable(data.surveys);
                        updateSurveyStatistics(data.surveys);
                    } else {
                        window.currentAdminSurveys = [];
                        renderAdminSurveyTable([]);
                        updateSurveyStatistics([]);
                        if (data.error) {
                            console.error('Error loading surveys:', data.error);
                        }
                    }
                })
                .catch(error => {
                    console.error('Error loading survey data:', error);
                    window.currentAdminSurveys = [];
                    renderAdminSurveyTable([]);
                    updateSurveyStatistics([]);
                    Swal.fire('Error', 'Failed to load survey data. Please try again.', 'error');
                });
        }

        // Function to render survey data in admin table
        function renderAdminSurveyTable(surveys) {
            const tbody = document.getElementById('adminSurveyTableBody');
            const noDataMessage = document.getElementById('noSurveyDataMessage');
            
            tbody.innerHTML = '';

            if (!surveys || surveys.length === 0) {
                noDataMessage.style.display = 'block';
                return;
            }

            noDataMessage.style.display = 'none';

            surveys.forEach((survey, index) => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>${index + 1}</td>
                    <td>${survey.purok_name || 'N/A'}</td>
                    <td>${survey.first_name || 'N/A'} ${survey.last_name || 'N/A'}</td>
                    <td>
                        <small>
                            L1: ${survey.level1_point_source || 0}<br>
                            L2: ${survey.level2_communal_faucet || 0}<br>
                            L3: ${survey.level3_individual_connection || 0}
                        </small>
                    </td>
                    <td>
                        <small>
                            Basic: ${survey.has_access_basic_water || 0}<br>
                            Premises: ${survey.within_premises || 0}<br>
                            24/7: ${survey.available_24_7 || 0}
                        </small>
                    </td>
                    <td>
                        <small>
                            E.Coli: ${survey.e_coli_result || 'N/A'}<br>
                            Result: ${survey.test_result || 'N/A'}<br>
                            Date: ${survey.test_date || 'N/A'}
                        </small>
                    </td>
                    <td>
                        <small>
                            Flush: ${survey.flush_septic_tank || 0}<br>
                            Septic: ${survey.septic_sewerage_connected || 0}<br>
                            Vent: ${survey.ventilated_pit_latrine || 0}
                        </small>
                    </td>
                    <td>
                        <small>
                            NHTS: ${survey.nhts_number || 0}<br>
                            Non-NHTS: ${survey.non_nhts_number || 0}
                        </small>
                    </td>
                    <td>
                        <small>
                            ${survey.validation_date || 'N/A'}
                        </small>
                    </td>
                    <td>
                        <div class="btn-group" role="group">
                            <button class="btn btn-sm btn-outline-primary" onclick="viewSurveyDetails(${index})" title="View Details">
                                <i class="bi bi-eye"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-warning" onclick="editSurveyFromAdmin(${index})" title="Edit Survey">
                                <i class="bi bi-pencil"></i>
                            </button>
                        </div>
                    </td>
                `;
                tbody.appendChild(row);
            });
        }

        // Function to update survey statistics
        function updateSurveyStatistics(surveys) {
            const total = surveys.length;
            const completed = surveys.filter(s => s.validation_date).length;
            const pending = total - completed;
            const lastDate = surveys.length > 0 ? 
                surveys.reduce((latest, survey) => {
                    const date = new Date(survey.validation_date || survey.test_date || '1900-01-01');
                    const latestDate = new Date(latest);
                    return date > latestDate ? survey.validation_date || survey.test_date : latest;
                }, '1900-01-01') : 'N/A';

            document.getElementById('totalSurveysCount').textContent = total;
            document.getElementById('completedSurveysCount').textContent = completed;
            document.getElementById('pendingSurveysCount').textContent = pending;
            document.getElementById('lastSurveyDate').textContent = lastDate === '1900-01-01' ? 'N/A' : lastDate;
        }

        // Admin action button handlers
        $('#refreshSurveyData').on('click', function() {
            const markerData = window.selectedMarkerData;
            if (markerData && markerData.id) {
                loadAdminSurveyData(markerData.id);
                Swal.fire("Refreshed", "Survey data has been refreshed.", "success");
            }
        });

        $('#exportSurveyData').on('click', function() {
            const markerData = window.selectedMarkerData;
            if (markerData && markerData.id) {
                exportSurveyDataToCSV(markerData);
            }
        });

        $('#adminAddSurveyBtn').on('click', function() {
            const markerData = window.selectedMarkerData;
            if (markerData && markerData.id) {
                // Show confirmation dialog
                Swal.fire({
                    title: 'Add New Survey',
                    text: `Add a new water survey for ${markerData.location_name || 'this location'}?`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#007bff',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, Add Survey',
                    cancelButtonText: 'Cancel'
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Close admin modal and open water survey modal
                        bootstrap.Modal.getInstance(document.getElementById('fieldWorkerSurveyModal')).hide();
                        
                        // Open water survey modal
                        const waterSurveyBtn = document.getElementById('btnWaterSanitation');
                        if (waterSurveyBtn) {
                            waterSurveyBtn.click();
                        }
                        
                        // Show success message
                        Swal.fire({
                            title: 'Survey Form Opened',
                            text: 'Please fill out the water survey form for this location.',
                            icon: 'success',
                            timer: 2000,
                            showConfirmButton: false
                        });
                    }
                });
            } else {
                Swal.fire("No Location Selected", "Please select a location first.", "warning");
            }
        });


        $('#adminViewWorkerProfileBtn').on('click', function() {
            const markerData = window.selectedMarkerData;
            if (markerData && markerData.field_worker_id) {
                // Show comprehensive worker profile
                showWorkerProfileModal(markerData);
            } else {
                Swal.fire("No Worker", "No field worker is assigned to this location.", "warning");
            }
        });

        $('#adminGenerateReportBtn').on('click', function() {
            const markerData = window.selectedMarkerData;
            if (markerData && markerData.id) {
                // Show report options modal
                showReportOptionsModal(markerData);
            } else {
                Swal.fire("No Location Selected", "Please select a location first.", "warning");
            }
        });

        $('#adminManageLocationBtn').on('click', function() {
            const markerData = window.selectedMarkerData;
            if (markerData && markerData.id) {
                // Close admin modal and open update modal
                bootstrap.Modal.getInstance(document.getElementById('fieldWorkerSurveyModal')).hide();
                openUpdateModal(markerData);
            }
        });

        // Helper functions for admin actions
        function viewSurveyDetails(index) {
            const surveys = window.currentAdminSurveys || [];
            if (surveys[index]) {
                showSurveyDetailsModal(surveys[index], index + 1);
            } else {
                Swal.fire("Error", "Survey not found.", "error");
            }
        }

        function editSurveyFromAdmin(index) {
            const markerData = window.selectedMarkerData;
            const surveys = window.currentAdminSurveys || [];
            
            if (!markerData || !markerData.id) {
                Swal.fire("Error", "No marker selected.", "error");
                return;
            }
            
            if (!surveys[index]) {
                Swal.fire("Error", "Survey not found.", "error");
                return;
            }
            
            // Close admin modal
            const adminModal = bootstrap.Modal.getInstance(document.getElementById('fieldWorkerSurveyModal'));
            if (adminModal) {
                adminModal.hide();
            }
            
            // Open water survey modal and populate for editing
            setTimeout(() => {
                const waterSurveyBtn = document.getElementById('btnWaterSanitation');
                if (waterSurveyBtn) {
                    waterSurveyBtn.click();
                    
                    // Wait for modal to open, then populate the form
                    setTimeout(() => {
                        populateFormForEdit(surveys[index], index);
                        toggleSurveyList(false);
                        
                        // Scroll to form
                        const formElement = document.getElementById('waterSanitationForm');
                        if (formElement) {
                            formElement.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        }
                    }, 500);
                }
            }, 300);
        }

        function deleteSurveyFromAdmin(index) {
            const markerData = window.selectedMarkerData;
            const surveys = window.currentAdminSurveys || [];
            
            
            if (!markerData || !markerData.id) {
                Swal.fire("Error", "No marker selected.", "error");
                return;
            }
            
            if (!surveys[index]) {
                Swal.fire("Error", "Survey not found.", "error");
                return;
            }
            
            // Show confirmation dialog
            const survey = surveys[index];
            const purokName = survey.purok_name || survey.address || 'N/A';
            const firstName = survey.first_name || 'N/A';
            const lastName = survey.last_name || 'N/A';
            const date = survey.validation_date || survey.test_date || survey.created_at || 'N/A';
            
            
            // Create a more detailed confirmation dialog
            let surveyDetailsHtml = `
                <div class="text-start alert alert-warning mt-3">
                    <strong>Survey Details:</strong><br>
                    Purok: ${purokName}<br>
                    Name: ${firstName} ${lastName}<br>
                    Date: ${date}
            `;
            
            // Add additional survey information if available
            if (survey.level1_point_source || survey.level2_communal_faucet || survey.level3_individual_connection) {
                surveyDetailsHtml += `<br>Water Sources: L1(${survey.level1_point_source || 0}) L2(${survey.level2_communal_faucet || 0}) L3(${survey.level3_individual_connection || 0})`;
            }
            
            if (survey.e_coli_result || survey.test_result) {
                surveyDetailsHtml += `<br>Test Results: E.Coli(${survey.e_coli_result || 'N/A'}) Result(${survey.test_result || 'N/A'})`;
            }
            
            surveyDetailsHtml += `</div>`;
            
            Swal.fire({
                title: 'Delete Survey?',
                html: `
                    <p>Are you sure you want to delete this survey entry?</p>
                    ${surveyDetailsHtml}
                    <p class="text-danger"><strong>This action cannot be undone!</strong></p>
                `,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Show loading
                    Swal.fire({
                        title: 'Deleting...',
                        text: 'Please wait while we delete the survey.',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    
                    // Send delete request
                    const formData = new FormData();
                    formData.append('action', 'delete_survey');
                    formData.append('marker_id', markerData.id);
                    formData.append('survey_index', index);
                    
                    fetch('api/admin_survey_management.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => {
                        if (!response.ok) {
                            throw new Error(`HTTP error! status: ${response.status}`);
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.success) {
                            // Update local data
                            window.currentAdminSurveys = data.surveys;
                            
                            // Refresh table
                            renderAdminSurveyTable(data.surveys);
                            updateSurveyStatistics(data.surveys);
                            
                            Swal.fire(
                                'Deleted!',
                                'The survey has been deleted successfully.',
                                'success'
                            );
                        } else {
                            Swal.fire('Error', data.error || 'Failed to delete survey.', 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error deleting survey:', error);
                        Swal.fire('Error', 'An error occurred while deleting the survey.', 'error');
                    });
                }
            });
        }

        function showSurveyDetailsModal(survey, surveyNumber) {
            const createdInfo = survey.created_by ? 
                `<p class="text-muted small"><em>Created by: ${survey.created_by} (${survey.created_by_role || 'Unknown'}) on ${survey.created_at || 'Unknown date'}</em></p>` : '';
            const updatedInfo = survey.updated_by ? 
                `<p class="text-muted small"><em>Last updated by: ${survey.updated_by} (${survey.updated_by_role || 'Unknown'}) on ${survey.updated_at || 'Unknown date'}</em></p>` : '';
            
            Swal.fire({
                title: `Survey Details #${surveyNumber}`,
                html: `
                    <div class="text-start" style="max-height: 500px; overflow-y: auto;">
                        ${createdInfo}
                        ${updatedInfo}
                        
                        <div class="card mb-2">
                            <div class="card-header bg-primary text-white">
                                <h6 class="mb-0">Personal Information</h6>
                            </div>
                            <div class="card-body">
                                <p class="mb-1"><strong>Purok:</strong> ${survey.purok_name || 'N/A'}</p>
                                <p class="mb-1"><strong>First Name:</strong> ${survey.first_name || 'N/A'}</p>
                                <p class="mb-0"><strong>Last Name:</strong> ${survey.last_name || 'N/A'}</p>
                            </div>
                        </div>
                        
                        <div class="card mb-2">
                            <div class="card-header bg-info text-white">
                                <h6 class="mb-0">Water Source</h6>
                            </div>
                            <div class="card-body">
                                <p class="mb-1"><strong>Level 1 (Point Source):</strong> ${survey.level1_point_source || 0}</p>
                                <p class="mb-1"><strong>Level 2 (Communal Faucet):</strong> ${survey.level2_communal_faucet || 0}</p>
                                <p class="mb-1"><strong>Level 3 (Individual Connection):</strong> ${survey.level3_individual_connection || 0}</p>
                                <p class="mb-0"><strong>Others (Specify):</strong> ${survey.others_specify || 'N/A'}</p>
                            </div>
                        </div>
                        
                        <div class="card mb-2">
                            <div class="card-header bg-success text-white">
                                <h6 class="mb-0">Water Access Details</h6>
                            </div>
                            <div class="card-body">
                                <p class="mb-1"><strong>Has Basic Access:</strong> ${survey.has_access_basic_water || 0}</p>
                                <p class="mb-1"><strong>Within Premises:</strong> ${survey.within_premises || 0}</p>
                                <p class="mb-0"><strong>Available 24/7:</strong> ${survey.available_24_7 || 0}</p>
                            </div>
                        </div>
                        
                        <div class="card mb-2">
                            <div class="card-header bg-warning text-dark">
                                <h6 class="mb-0">Testing & Validation</h6>
                            </div>
                            <div class="card-body">
                                <p class="mb-1"><strong>Validation Date:</strong> ${survey.validation_date || 'N/A'}</p>
                                <p class="mb-1"><strong>Test Date:</strong> ${survey.test_date || 'N/A'}</p>
                                <p class="mb-1"><strong>E. Coli Result:</strong> ${survey.e_coli_result || 'N/A'}</p>
                                <p class="mb-1"><strong>Overall Test Result:</strong> ${survey.test_result || 'N/A'}</p>
                                <p class="mb-0"><strong>Safely Managed Service:</strong> ${survey.safely_managed_service || 'N/A'}</p>
                            </div>
                        </div>
                        
                        <div class="card mb-2">
                            <div class="card-header bg-danger text-white">
                                <h6 class="mb-0">Sanitation Facilities</h6>
                            </div>
                            <div class="card-body">
                                <p class="mb-1"><strong>Flush/Septic Tank:</strong> ${survey.flush_septic_tank || 0}</p>
                                <p class="mb-1"><strong>Septic/Sewerage Connected:</strong> ${survey.septic_sewerage_connected || 0}</p>
                                <p class="mb-0"><strong>Ventilated Pit Latrine:</strong> ${survey.ventilated_pit_latrine || 0}</p>
                            </div>
                        </div>
                        
                        <div class="card mb-2">
                            <div class="card-header bg-secondary text-white">
                                <h6 class="mb-0">Household Information</h6>
                            </div>
                            <div class="card-body">
                                <p class="mb-1"><strong>NHTS Households:</strong> ${survey.nhts_number || 0}</p>
                                <p class="mb-0"><strong>Non-NHTS Households:</strong> ${survey.non_nhts_number || 0}</p>
                            </div>
                        </div>
                    </div>
                `,
                width: '700px',
                confirmButtonText: 'Close',
                customClass: {
                    popup: 'survey-details-modal'
                }
            });
        }

        function exportSurveyDataToCSV(markerData) {
            // Show loading
            Swal.fire({
                title: 'Exporting...',
                text: 'Preparing CSV file for download.',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            fetch(`api/admin_survey_management.php?action=export_data&marker_id=${markerData.id}`)
                .then(response => response.json())
                .then(data => {
                    Swal.close();
                    if (data.success && data.surveys && data.surveys.length > 0) {
                        const csvContent = generateCSVContent(data.surveys, data);
                        downloadCSV(csvContent, `survey_data_${markerData.id}_${new Date().toISOString().split('T')[0]}.csv`);
                        Swal.fire('Success', 'Survey data exported successfully!', 'success');
                    } else {
                        Swal.fire("No Data", "No survey data available to export.", "warning");
                    }
                })
                .catch(error => {
                    Swal.close();
                    console.error('Error exporting data:', error);
                    Swal.fire("Export Error", "Could not export survey data.", "error");
                });
        }

        function generateCSVContent(surveys, markerData) {
            const headers = [
                'Survey #', 'Location', 'Purok', 'First Name', 'Last Name',
                'Level 1', 'Level 2', 'Level 3', 'Others', 'Basic Access',
                'Within Premises', 'Available 24/7', 'Validation Date', 'Test Date',
                'E. Coli Result', 'Test Result', 'Safely Managed', 'Flush/Septic',
                'Septic/Sewer', 'Ventilated Pit', 'NHTS HH', 'Non-NHTS HH'
            ];
            
            let csvContent = headers.join(',') + '\n';
            
            surveys.forEach((survey, index) => {
                const row = [
                    index + 1,
                    markerData.location_name || '',
                    survey.purok_name || '',
                    survey.first_name || '',
                    survey.last_name || '',
                    survey.level1_point_source || 0,
                    survey.level2_communal_faucet || 0,
                    survey.level3_individual_connection || 0,
                    survey.others_specify || '',
                    survey.has_access_basic_water || 0,
                    survey.within_premises || 0,
                    survey.available_24_7 || 0,
                    survey.validation_date || '',
                    survey.test_date || '',
                    survey.e_coli_result || '',
                    survey.test_result || '',
                    survey.safely_managed_service || '',
                    survey.flush_septic_tank || 0,
                    survey.septic_sewerage_connected || 0,
                    survey.ventilated_pit_latrine || 0,
                    survey.nhts_number || 0,
                    survey.non_nhts_number || 0
                ];
                csvContent += row.join(',') + '\n';
            });
            
            return csvContent;
        }

        function downloadCSV(content, filename) {
            const blob = new Blob([content], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            const url = URL.createObjectURL(blob);
            link.setAttribute('href', url);
            link.setAttribute('download', filename);
            link.style.visibility = 'hidden';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }

        function generateLocationReport(markerData) {
            // Show loading
            Swal.fire({
                title: 'Generating Report...',
                text: 'Please wait while we prepare the report.',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            fetch(`api/admin_survey_management.php?action=export_data&marker_id=${markerData.id}`)
                .then(response => response.json())
                .then(data => {
                    Swal.close();
                    if (data.success && data.surveys) {
                        const reportContent = generateReportContent(data.surveys, data);
                        
                        // Open report in new window
                        const reportWindow = window.open('', '_blank', 'width=900,height=700');
                        reportWindow.document.write(reportContent);
                        reportWindow.document.close();
                        
                        // Auto-print after a short delay
                        setTimeout(() => {
                            reportWindow.print();
                        }, 500);
                        
                        Swal.fire('Success', 'Report generated successfully!', 'success');
                    } else {
                        Swal.fire("No Data", "No survey data available to generate report.", "warning");
                    }
                })
                .catch(error => {
                    Swal.close();
                    console.error('Error generating report:', error);
                    Swal.fire("Report Error", "Could not generate location report.", "error");
                });
        }

        function generateReportContent(surveys, data) {
            const totalSurveys = surveys.length;
            const completedSurveys = surveys.filter(s => s.validation_date).length;
            const lastSurveyDate = surveys.length > 0 ? 
                surveys.reduce((latest, survey) => {
                    const date = new Date(survey.validation_date || survey.test_date || '1900-01-01');
                    const latestDate = new Date(latest);
                    return date > latestDate ? survey.validation_date || survey.test_date : latest;
                }, '1900-01-01') : 'N/A';

            return `
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Location Survey Report - ${data.location || 'Unknown Location'}</title>
                    <style>
                        body { 
                            font-family: Arial, sans-serif; 
                            margin: 20px; 
                            background: #fff;
                        }
                        .header { 
                            text-align: center; 
                            margin-bottom: 30px; 
                            border-bottom: 3px solid #007bff;
                            padding-bottom: 20px;
                        }
                        .logo { 
                            width: 80px; 
                            margin-bottom: 10px; 
                        }
                        .summary { 
                            background: #f8f9fa; 
                            padding: 20px; 
                            border-radius: 5px; 
                            margin-bottom: 20px; 
                            border-left: 4px solid #007bff;
                        }
                        .table { 
                            width: 100%; 
                            border-collapse: collapse; 
                            margin-top: 20px; 
                            font-size: 12px;
                        }
                        .table th, .table td { 
                            border: 1px solid #ddd; 
                            padding: 8px; 
                            text-align: left; 
                        }
                        .table th { 
                            background-color: #007bff; 
                            color: white;
                            font-weight: bold;
                        }
                        .table tr:nth-child(even) {
                            background-color: #f8f9fa;
                        }
                        .footer {
                            margin-top: 30px;
                            text-align: center;
                            font-size: 11px;
                            color: #6c757d;
                            border-top: 2px solid #dee2e6;
                            padding-top: 10px;
                        }
                        @media print {
                            .no-print { display: none; }
                        }
                    </style>
                </head>
                <body>
                    <div class="header">
                        <h1 style="color: #007bff; margin: 0;">Water Supply & Sanitation Survey Report</h1>
                        <h2 style="color: #495057; margin: 10px 0;">${data.location || 'Unknown Location'}</h2>
                        <p style="color: #6c757d; margin: 5px 0;">Generated on: ${new Date().toLocaleString()}</p>
                    </div>
                    
                    <div class="summary">
                        <h3 style="margin-top: 0; color: #007bff;">Summary</h3>
                        <table style="width: 100%; border: none;">
                            <tr>
                                <td style="border: none; padding: 5px;"><strong>Total Surveys:</strong></td>
                                <td style="border: none; padding: 5px;">${totalSurveys}</td>
                                <td style="border: none; padding: 5px;"><strong>Completed Surveys:</strong></td>
                                <td style="border: none; padding: 5px;">${completedSurveys}</td>
                            </tr>
                            <tr>
                                <td style="border: none; padding: 5px;"><strong>Pending Surveys:</strong></td>
                                <td style="border: none; padding: 5px;">${totalSurveys - completedSurveys}</td>
                                <td style="border: none; padding: 5px;"><strong>Last Survey Date:</strong></td>
                                <td style="border: none; padding: 5px;">${lastSurveyDate === '1900-01-01' ? 'N/A' : lastSurveyDate}</td>
                            </tr>
                            <tr>
                                <td style="border: none; padding: 5px;"><strong>Location Status:</strong></td>
                                <td style="border: none; padding: 5px;">${data.status || 'Unknown'}</td>
                                <td style="border: none; padding: 5px;"><strong>Assigned Worker:</strong></td>
                                <td style="border: none; padding: 5px;">${data.field_worker || 'Unassigned'} ${data.field_worker_fullname ? '(' + data.field_worker_fullname + ')' : ''}</td>
                            </tr>
                        </table>
                    </div>
                    
                    <h3 style="color: #007bff;">Survey Details</h3>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Purok</th>
                                <th>Name</th>
                                <th>Water Source<br>(L1/L2/L3)</th>
                                <th>Access<br>(Basic/Prem/24-7)</th>
                                <th>Test Results</th>
                                <th>Sanitation<br>(F/S/V)</th>
                                <th>Households<br>(NHTS/Non)</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${surveys.length > 0 ? surveys.map((survey, index) => `
                                <tr>
                                    <td>${index + 1}</td>
                                    <td>${survey.purok_name || 'N/A'}</td>
                                    <td>${survey.first_name || 'N/A'} ${survey.last_name || 'N/A'}</td>
                                    <td>${survey.level1_point_source || 0}/${survey.level2_communal_faucet || 0}/${survey.level3_individual_connection || 0}</td>
                                    <td>${survey.has_access_basic_water || 0}/${survey.within_premises || 0}/${survey.available_24_7 || 0}</td>
                                    <td>E.Coli: ${survey.e_coli_result || 'N/A'}<br>Result: ${survey.test_result || 'N/A'}</td>
                                    <td>${survey.flush_septic_tank || 0}/${survey.septic_sewerage_connected || 0}/${survey.ventilated_pit_latrine || 0}</td>
                                    <td>${survey.nhts_number || 0}/${survey.non_nhts_number || 0}</td>
                                    <td>${survey.validation_date || survey.test_date || 'N/A'}</td>
                                </tr>
                            `).join('') : '<tr><td colspan="9" style="text-align: center; padding: 20px;">No survey data available</td></tr>'}
                        </tbody>
                    </table>
                    
                    <div class="footer">
                        <p>This report was generated by the Water Supply & Sanitation Management System</p>
                        <p>© ${new Date().getFullYear()} - All Rights Reserved</p>
                    </div>
                </body>
                </html>
            `;
        }

        // Helper function to get status badge color
        function getStatusBadgeColor(status) {
            switch(status) {
                case 'completed': return 'success';
                case 'ongoing': return 'warning';
                case 'pending': return 'secondary';
                default: return 'primary';
            }
        }


        // Helper function to get field workers options for dropdowns
        function getFieldWorkersOptions(selectedId) {
            if (!window.fieldWorkers || window.fieldWorkers.length === 0) {
                return '<option value="">No field workers available</option>';
            }
            
            return window.fieldWorkers.map(worker => 
                `<option value="${worker.id}" ${worker.id == selectedId ? 'selected' : ''}>${worker.full_name || worker.username}</option>`
            ).join('');
        }


        // Worker Profile Modal
        function showWorkerProfileModal(markerData) {
            // Show loading
            Swal.fire({
                title: 'Loading Profile...',
                text: 'Please wait while we fetch worker details.',
                allowOutsideClick: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            // Fetch detailed worker information
            fetch(`api/get_worker_details.php?worker_id=${markerData.field_worker_id}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.worker) {
                        const worker = data.worker;
                        const assignments = data.assignments || [];
                        const performance = data.performance || {};
                        const recentActivity = data.recent_activity || [];
                        
                        // Format dates
                        const formatDate = (dateStr) => {
                            if (!dateStr) return 'N/A';
                            return new Date(dateStr).toLocaleDateString('en-US', {
                                year: 'numeric',
                                month: 'short',
                                day: 'numeric',
                                hour: '2-digit',
                                minute: '2-digit'
                            });
                        };

                        // Profile picture display - Use DOH seal for placeholder
                        const profilePicHtml = worker.profile_pic && worker.profile_pic !== 'profile-pic-placeholder.jpg' 
                            ? `<img src="uploads/profiles/${worker.profile_pic}" alt="Profile Picture" class="worker-profile-pic">`
                            : `<div class="worker-profile-pic-placeholder" style="background: linear-gradient(135deg, #1e3a8a, #3b82f6);">
                                <img src="includes/doh.png" alt="DOH Logo" style="width: 60px; height: 60px; border-radius: 50%; object-fit: contain;">
                               </div>`;

                        // Recent activity display
                        const activityHtml = recentActivity.length > 0 
                            ? recentActivity.slice(0, 5).map(activity => `
                                <div class="activity-item">
                                    <div class="activity-icon">
                                        <i class="bi bi-clock-history"></i>
                                    </div>
                                    <div class="activity-content">
                                        <div class="activity-action">${activity.action || 'Activity'}</div>
                                        <div class="activity-time">${formatDate(activity.created_at)}</div>
                                    </div>
                                </div>
                            `).join('')
                            : '<div class="text-muted text-center py-3">No recent activity</div>';

                        Swal.fire({
                            title: '',
                            width: '900px',
                            html: `
                                <style>
                                    .worker-profile-container {
                                        max-height: 70vh;
                                        overflow-y: auto;
                                        background: #f8f9fa;
                                        border-radius: 12px;
                                        padding: 0;
                                    }
                                    .modal-header-custom {
                                        text-align: center;
                                        padding: 20px;
                                        background: white;
                                        border-radius: 12px 12px 0 0;
                                        border-bottom: 1px solid #e9ecef;
                                        margin-bottom: 20px;
                                    }
                                    .modal-header-custom h2 {
                                        font-size: 24px;
                                        font-weight: 600;
                                        color: #2c3e50;
                                        margin: 0;
                                        display: flex;
                                        align-items: center;
                                        justify-content: center;
                                        gap: 10px;
                                    }
                                    .doh-logo {
                                        height: 35px;
                                        width: auto;
                                    }
                                    .worker-profile-pic {
                                        width: 100px;
                                        height: 100px;
                                        border-radius: 50%;
                                        object-fit: cover;
                                        border: 4px solid #007bff;
                                        margin: 0 auto;
                                        display: block;
                                    }
                                    .worker-profile-pic-placeholder {
                                        width: 100px;
                                        height: 100px;
                                        border-radius: 50%;
                                        background: linear-gradient(135deg, #007bff, #0056b3);
                                        color: white;
                                        display: flex;
                                        align-items: center;
                                        justify-content: center;
                                        font-size: 40px;
                                        font-weight: bold;
                                        margin: 0 auto;
                                        border: 4px solid #007bff;
                                    }
                                    .profile-header {
                                        text-align: center;
                                        margin-bottom: 25px;
                                        padding: 20px;
                                        background: white;
                                        border-radius: 12px;
                                        margin: 0 20px 20px 20px;
                                    }
                                    .profile-name {
                                        font-size: 28px;
                                        font-weight: 700;
                                        color: #2c3e50;
                                        margin: 15px 0 8px 0;
                                    }
                                    .profile-username {
                                        color: #6c757d;
                                        font-size: 18px;
                                        margin-bottom: 15px;
                                    }
                                    .info-card {
                                        background: white;
                                        border-radius: 12px;
                                        padding: 25px;
                                        margin-bottom: 20px;
                                        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
                                        border: 1px solid #e9ecef;
                                    }
                                    .info-card h6 {
                                        color: #2c3e50;
                                        font-weight: 600;
                                        margin-bottom: 20px;
                                        display: flex;
                                        align-items: center;
                                        font-size: 16px;
                                    }
                                    .info-card h6 i {
                                        margin-right: 10px;
                                        color: #007bff;
                                        font-size: 18px;
                                    }
                                    .info-table {
                                        margin: 0;
                                    }
                                    .info-table td {
                                        border: none;
                                        padding: 8px 0;
                                        vertical-align: middle;
                                    }
                                    .info-table td:first-child {
                                        font-weight: 600;
                                        color: #495057;
                                        width: 40%;
                                    }
                                    .performance-metrics {
                                        display: grid;
                                        grid-template-columns: repeat(2, 1fr);
                                        gap: 15px;
                                        margin-top: 15px;
                                    }
                                    .metric-card {
                                        background: white;
                                        border-radius: 12px;
                                        padding: 20px;
                                        text-align: center;
                                        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
                                        border: 1px solid #e9ecef;
                                        transition: transform 0.2s ease;
                                    }
                                    .metric-card:hover {
                                        transform: translateY(-2px);
                                    }
                                    .metric-value {
                                        font-size: 28px;
                                        font-weight: bold;
                                        color: #007bff;
                                        margin-bottom: 8px;
                                    }
                                    .metric-label {
                                        font-size: 14px;
                                        color: #6c757d;
                                        text-transform: uppercase;
                                        font-weight: 500;
                                    }
                                    .assignments-table {
                                        max-height: 300px;
                                        overflow-y: auto;
                                        border: 1px solid #dee2e6;
                                        border-radius: 8px;
                                    }
                                    .activity-item {
                                        display: flex;
                                        align-items: center;
                                        padding: 10px 0;
                                        border-bottom: 1px solid #f1f3f4;
                                    }
                                    .activity-item:last-child {
                                        border-bottom: none;
                                    }
                                    .activity-icon {
                                        width: 35px;
                                        height: 35px;
                                        border-radius: 50%;
                                        background: #e3f2fd;
                                        display: flex;
                                        align-items: center;
                                        justify-content: center;
                                        margin-right: 12px;
                                        color: #1976d2;
                                    }
                                    .activity-content {
                                        flex: 1;
                                    }
                                    .activity-action {
                                        font-weight: 500;
                                        color: #333;
                                        margin-bottom: 2px;
                                    }
                                    .activity-time {
                                        font-size: 12px;
                                        color: #666;
                                    }
                                    .contact-actions {
                                        margin-top: 20px;
                                    }
                                    .contact-btn {
                                        width: 100%;
                                        padding: 12px 20px;
                                        border: none;
                                        border-radius: 8px;
                                        font-size: 14px;
                                        font-weight: 600;
                                        cursor: pointer;
                                        transition: all 0.3s ease;
                                        display: flex;
                                        align-items: center;
                                        justify-content: center;
                                        gap: 8px;
                                        text-transform: uppercase;
                                    }
                                    .contact-btn:hover {
                                        transform: translateY(-2px);
                                        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                                    }
                                    .btn-email {
                                        background: #dc3545;
                                        color: white;
                                    }
                                    .btn-phone {
                                        background: #28a745;
                                        color: white;
                                    }
                                    .status-badge {
                                        padding: 8px 16px;
                                        border-radius: 25px;
                                        font-size: 12px;
                                        font-weight: 600;
                                        text-transform: uppercase;
                                        display: inline-block;
                                        margin-top: 10px;
                                    }
                                    .badge-pending { background: #ffc107; color: #212529; }
                                    .badge-ongoing { background: #17a2b8; color: white; }
                                    .badge-completed { background: #28a745; color: white; }
                                    .badge-inactive { background: #6c757d; color: white; }
                                </style>
                                <div class="worker-profile-container">
                                    <div class="modal-header-custom">
                                        <h2>
                                            <img src="includes/doh.png" alt="DOH Logo" class="doh-logo">
                                            Field Worker Profile
                                        </h2>
                                    </div>
                                    
                                    <div class="profile-header">
                                        ${profilePicHtml}
                                        <div class="profile-name">${worker.fullname || 'Unknown Worker'}</div>
                                        <div class="profile-username">@${worker.username || 'unknown'}</div>
                                        <span class="status-badge ${worker.is_active ? 'badge-ongoing' : 'badge-inactive'}">
                                            ${worker.is_active ? 'Active' : 'Inactive'}
                                        </span>
                                    </div>

                                    <div style="padding: 0 20px;">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="info-card">
                                                    <h6><i class="bi bi-person-circle"></i>Personal Information</h6>
                                                    <table class="table table-sm info-table">
                                                        <tr><td>Username:</td><td>${worker.username || 'N/A'}</td></tr>
                                                        <tr><td>Full Name:</td><td>${worker.fullname || 'N/A'}</td></tr>
                                                        <tr><td>Email:</td><td>${worker.email || 'N/A'}</td></tr>
                                                        <tr><td>Member Since:</td><td>${formatDate(worker.worker_since)}</td></tr>
                                                        ${worker.bio ? `<tr><td>Bio:</td><td style="font-style: italic;">"${worker.bio}"</td></tr>` : ''}
                                                    </table>
                                                    ${worker.email ? `
                                                    <div class="contact-actions">
                                                        <button class="contact-btn btn-email" onclick="window.open('mailto:${worker.email}', '_blank')">
                                                            <i class="bi bi-envelope"></i> Email
                                                        </button>
                                                    </div>
                                                    ` : ''}
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="info-card">
                                                    <h6><i class="bi bi-graph-up"></i>Performance Metrics</h6>
                                                    <div class="performance-metrics">
                                                        <div class="metric-card">
                                                            <div class="metric-value">${performance.total_assignments || 0}</div>
                                                            <div class="metric-label">Total Tasks</div>
                                                        </div>
                                                        <div class="metric-card">
                                                            <div class="metric-value">${performance.completed_tasks || 0}</div>
                                                            <div class="metric-label">Completed</div>
                                                        </div>
                                                        <div class="metric-card">
                                                            <div class="metric-value">${performance.pending_tasks || 0}</div>
                                                            <div class="metric-label">Pending</div>
                                                        </div>
                                                        <div class="metric-card">
                                                            <div class="metric-value">${performance.completion_rate || 0}%</div>
                                                            <div class="metric-label">Success Rate</div>
                                                        </div>
                                                    </div>
                                                    <div class="mt-3">
                                                        <small class="text-muted">
                                                            <i class="bi bi-clock me-1"></i>
                                                            Last Activity: ${formatDate(performance.last_activity)}
                                                        </small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            `,
                            showConfirmButton: true,
                            confirmButtonText: 'Close',
                            confirmButtonColor: '#007bff',
                            showCancelButton: false,
                            allowOutsideClick: true,
                            customClass: {
                                popup: 'swal-wide'
                            }
                        });
                    } else {
                        Swal.fire("Error", data.error || "Could not load worker details.", "error");
                    }
                })
                .catch(error => {
                    console.error('Error loading worker details:', error);
                    Swal.fire("Error", "Could not load worker details. Please try again.", "error");
                });
        }

        // Worker Status Update Modal - REMOVED (View-only profile)

        // Update Worker Status Function - REMOVED (View-only profile)

        // Report Options Modal
        function showReportOptionsModal(markerData) {
            Swal.fire({
                title: 'Generate Report',
                html: `
                    <div class="text-start">
                        <p><strong>Location:</strong> ${markerData.location_name || 'N/A'}</p>
                        <hr>
                        <h6>Select Report Type:</h6>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="reportType" id="summaryReport" value="summary" checked>
                            <label class="form-check-label" for="summaryReport">
                                <strong>Summary Report</strong> - Overview with key metrics
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="reportType" id="detailedReport" value="detailed">
                            <label class="form-check-label" for="detailedReport">
                                <strong>Detailed Report</strong> - Complete survey data with charts
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="reportType" id="exportReport" value="export">
                            <label class="form-check-label" for="exportReport">
                                <strong>Export Data</strong> - CSV/Excel format for analysis
                            </label>
                        </div>
                        <hr>
                        <div class="row">
                            <div class="col-md-6">
                                <label for="dateFrom" class="form-label">From Date:</label>
                                <input type="date" id="dateFrom" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label for="dateTo" class="form-label">To Date:</label>
                                <input type="date" id="dateTo" class="form-control">
                            </div>
                        </div>
                    </div>
                `,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Generate Report',
                cancelButtonText: 'Cancel',
                preConfirm: () => {
                    const reportType = document.querySelector('input[name="reportType"]:checked').value;
                    const dateFrom = document.getElementById('dateFrom').value;
                    const dateTo = document.getElementById('dateTo').value;
                    
                    return {
                        reportType: reportType,
                        dateFrom: dateFrom,
                        dateTo: dateTo
                    };
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    generateAdvancedReport(markerData, result.value);
                }
            });
        }

        // Generate Advanced Report
        function generateAdvancedReport(markerData, options) {
            Swal.fire({
                title: 'Generating Report...',
                text: 'Please wait while we prepare your report.',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            const params = new URLSearchParams({
                action: 'export_data',
                marker_id: markerData.id,
                report_type: options.reportType,
                date_from: options.dateFrom,
                date_to: options.dateTo
            });

            fetch(`api/admin_survey_management.php?${params}`)
                .then(response => response.json())
                .then(data => {
                    Swal.close();
                    if (data.success && data.surveys) {
                        switch(options.reportType) {
                            case 'summary':
                                generateSummaryReport(data, markerData);
                                break;
                            case 'detailed':
                                generateDetailedReport(data, markerData);
                                break;
                            case 'export':
                                exportReportData(data, markerData);
                                break;
                        }
                    } else {
                        Swal.fire("No Data", "No survey data available for the selected criteria.", "warning");
                    }
                })
                .catch(error => {
                    Swal.close();
                    console.error('Error generating report:', error);
                    Swal.fire("Report Error", "Could not generate report.", "error");
                });
        }

        // Generate Summary Report
        function generateSummaryReport(data, markerData) {
            const reportContent = generateSummaryReportContent(data.surveys, data, markerData);
            const reportWindow = window.open('', '_blank', 'width=900,height=700');
            reportWindow.document.write(reportContent);
            reportWindow.document.close();
            setTimeout(() => reportWindow.print(), 500);
            Swal.fire('Success', 'Summary report generated successfully!', 'success');
        }

        // Generate Detailed Report
        function generateDetailedReport(data, markerData) {
            const reportContent = generateDetailedReportContent(data.surveys, data, markerData);
            const reportWindow = window.open('', '_blank', 'width=1200,height=800');
            reportWindow.document.write(reportContent);
            reportWindow.document.close();
            setTimeout(() => reportWindow.print(), 500);
            Swal.fire('Success', 'Detailed report generated successfully!', 'success');
        }

        // Export Report Data
        function exportReportData(data, markerData) {
            const csvContent = generateCSVContent(data.surveys);
            const filename = `water_survey_${markerData.location_name || 'location'}_${new Date().toISOString().split('T')[0]}.csv`;
            downloadCSV(csvContent, filename);
            Swal.fire('Success', 'Data exported successfully!', 'success');
        }

        // Generate Summary Report Content
        function generateSummaryReportContent(surveys, data, markerData) {
            const totalSurveys = surveys.length;
            const completedSurveys = surveys.filter(s => s.validation_date).length;
            const pendingSurveys = totalSurveys - completedSurveys;
            
            // Calculate key metrics
            const totalHouseholds = surveys.reduce((sum, s) => sum + (parseInt(s.nhts_number) || 0) + (parseInt(s.non_nhts_number) || 0), 0);
            const totalWaterSources = surveys.reduce((sum, s) => sum + (parseInt(s.level1_point_source) || 0) + (parseInt(s.level2_communal_faucet) || 0) + (parseInt(s.level3_individual_connection) || 0), 0);
            const totalSanitation = surveys.reduce((sum, s) => sum + (parseInt(s.flush_septic_tank) || 0) + (parseInt(s.septic_sewerage_connected) || 0) + (parseInt(s.ventilated_pit_latrine) || 0), 0);
            
            return `
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Water Survey Summary Report - ${markerData.location_name || 'Unknown Location'}</title>
                    <style>
                        body { font-family: Arial, sans-serif; margin: 20px; background: #fff; }
                        .header { text-align: center; margin-bottom: 30px; border-bottom: 3px solid #007bff; padding-bottom: 20px; }
                        .logo { width: 80px; margin-bottom: 10px; }
                        .summary { background: #f8f9fa; padding: 20px; border-radius: 5px; margin-bottom: 20px; border-left: 4px solid #007bff; }
                        .metrics { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin: 20px 0; }
                        .metric-card { background: #fff; border: 1px solid #dee2e6; border-radius: 5px; padding: 15px; text-align: center; }
                        .metric-value { font-size: 24px; font-weight: bold; color: #007bff; }
                        .metric-label { color: #6c757d; font-size: 14px; }
                        .chart-placeholder { background: #f8f9fa; border: 2px dashed #dee2e6; padding: 40px; text-align: center; margin: 20px 0; color: #6c757d; }
                        .footer { margin-top: 30px; padding-top: 20px; border-top: 1px solid #dee2e6; text-align: center; color: #6c757d; font-size: 12px; }
                    </style>
                </head>
                <body>
                    <div class="header">
                        <h1 style="color: #007bff; margin: 0;">Water Survey Summary Report</h1>
                        <h2 style="color: #495057; margin: 10px 0;">${markerData.location_name || 'Unknown Location'}</h2>
                        <p style="color: #6c757d; margin: 5px 0;">Generated on: ${new Date().toLocaleString()}</p>
                    </div>
                    
                    <div class="summary">
                        <h3 style="margin-top: 0; color: #007bff;">Executive Summary</h3>
                        <p>This report provides a comprehensive overview of water supply and sanitation survey data for <strong>${markerData.location_name || 'the selected location'}</strong>. The data includes information about water sources, access levels, testing results, and sanitation facilities.</p>
                    </div>
                    
                    <div class="metrics">
                        <div class="metric-card">
                            <div class="metric-value">${totalSurveys}</div>
                            <div class="metric-label">Total Surveys</div>
                        </div>
                        <div class="metric-card">
                            <div class="metric-value">${completedSurveys}</div>
                            <div class="metric-label">Completed Surveys</div>
                        </div>
                        <div class="metric-card">
                            <div class="metric-value">${pendingSurveys}</div>
                            <div class="metric-label">Pending Surveys</div>
                        </div>
                        <div class="metric-card">
                            <div class="metric-value">${totalHouseholds}</div>
                            <div class="metric-label">Total Households</div>
                        </div>
                        <div class="metric-card">
                            <div class="metric-value">${totalWaterSources}</div>
                            <div class="metric-label">Water Sources</div>
                        </div>
                        <div class="metric-card">
                            <div class="metric-value">${totalSanitation}</div>
                            <div class="metric-label">Sanitation Facilities</div>
                        </div>
                    </div>
                    
                    <div class="chart-placeholder">
                        <h4>Survey Completion Rate</h4>
                        <div style="font-size: 48px; color: #007bff; margin: 20px 0;">
                            ${totalSurveys > 0 ? Math.round((completedSurveys / totalSurveys) * 100) : 0}%
                        </div>
                        <p>${completedSurveys} out of ${totalSurveys} surveys completed</p>
                    </div>
                    
                    <div class="footer">
                        <p>This report was generated by the Water Supply & Sanitation Management System</p>
                        <p>© ${new Date().getFullYear()} - All Rights Reserved</p>
                    </div>
                </body>
                </html>
            `;
        }

        // Generate Detailed Report Content
        function generateDetailedReportContent(surveys, data, markerData) {
            const totalSurveys = surveys.length;
            const completedSurveys = surveys.filter(s => s.validation_date).length;
            
            return `
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Water Survey Detailed Report - ${markerData.location_name || 'Unknown Location'}</title>
                    <style>
                        body { font-family: Arial, sans-serif; margin: 20px; background: #fff; }
                        .header { text-align: center; margin-bottom: 30px; border-bottom: 3px solid #007bff; padding-bottom: 20px; }
                        .summary { background: #f8f9fa; padding: 20px; border-radius: 5px; margin-bottom: 20px; border-left: 4px solid #007bff; }
                        .table { width: 100%; border-collapse: collapse; margin: 20px 0; }
                        .table th, .table td { border: 1px solid #dee2e6; padding: 8px; text-align: left; }
                        .table th { background-color: #f8f9fa; font-weight: bold; }
                        .table tr:nth-child(even) { background-color: #f8f9fa; }
                        .footer { margin-top: 30px; padding-top: 20px; border-top: 1px solid #dee2e6; text-align: center; color: #6c757d; font-size: 12px; }
                        .section { margin: 30px 0; }
                        .section h3 { color: #007bff; border-bottom: 2px solid #007bff; padding-bottom: 5px; }
                    </style>
                </head>
                <body>
                    <div class="header">
                        <h1 style="color: #007bff; margin: 0;">Water Survey Detailed Report</h1>
                        <h2 style="color: #495057; margin: 10px 0;">${markerData.location_name || 'Unknown Location'}</h2>
                        <p style="color: #6c757d; margin: 5px 0;">Generated on: ${new Date().toLocaleString()}</p>
                    </div>
                    
                    <div class="summary">
                        <h3 style="margin-top: 0; color: #007bff;">Report Summary</h3>
                        <p><strong>Total Surveys:</strong> ${totalSurveys} | <strong>Completed:</strong> ${completedSurveys} | <strong>Completion Rate:</strong> ${totalSurveys > 0 ? Math.round((completedSurveys / totalSurveys) * 100) : 0}%</p>
                    </div>
                    
                    <div class="section">
                        <h3>Survey Data Details</h3>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Purok</th>
                                    <th>Name</th>
                                    <th>Water Sources<br>(L1/L2/L3)</th>
                                    <th>Access<br>(Basic/Prem/24-7)</th>
                                    <th>Test Results</th>
                                    <th>Sanitation<br>(F/S/V)</th>
                                    <th>Households<br>(NHTS/Non)</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${surveys.length > 0 ? surveys.map((survey, index) => `
                                    <tr>
                                        <td>${index + 1}</td>
                                        <td>${survey.purok_name || 'N/A'}</td>
                                        <td>${survey.first_name || 'N/A'} ${survey.last_name || 'N/A'}</td>
                                        <td>${survey.level1_point_source || 0}/${survey.level2_communal_faucet || 0}/${survey.level3_individual_connection || 0}</td>
                                        <td>${survey.has_access_basic_water || 0}/${survey.within_premises || 0}/${survey.available_24_7 || 0}</td>
                                        <td>E.Coli: ${survey.e_coli_result || 'N/A'}<br>Result: ${survey.test_result || 'N/A'}</td>
                                        <td>${survey.flush_septic_tank || 0}/${survey.septic_sewerage_connected || 0}/${survey.ventilated_pit_latrine || 0}</td>
                                        <td>${survey.nhts_number || 0}/${survey.non_nhts_number || 0}</td>
                                        <td>${survey.validation_date || survey.test_date || 'N/A'}</td>
                                    </tr>
                                `).join('') : '<tr><td colspan="9" style="text-align: center; padding: 20px;">No survey data available</td></tr>'}
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="section">
                        <h3>Data Analysis</h3>
                        <table class="table">
                            <tr>
                                <td><strong>Total Water Sources:</strong></td>
                                <td>${surveys.reduce((sum, s) => sum + (parseInt(s.level1_point_source) || 0) + (parseInt(s.level2_communal_faucet) || 0) + (parseInt(s.level3_individual_connection) || 0), 0)}</td>
                            </tr>
                            <tr>
                                <td><strong>Total Sanitation Facilities:</strong></td>
                                <td>${surveys.reduce((sum, s) => sum + (parseInt(s.flush_septic_tank) || 0) + (parseInt(s.septic_sewerage_connected) || 0) + (parseInt(s.ventilated_pit_latrine) || 0), 0)}</td>
                            </tr>
                            <tr>
                                <td><strong>Total Households:</strong></td>
                                <td>${surveys.reduce((sum, s) => sum + (parseInt(s.nhts_number) || 0) + (parseInt(s.non_nhts_number) || 0), 0)}</td>
                            </tr>
                            <tr>
                                <td><strong>Average E.Coli Results:</strong></td>
                                <td>${surveys.filter(s => s.e_coli_result).length > 0 ? 
                                    (surveys.reduce((sum, s) => sum + (parseInt(s.e_coli_result) || 0), 0) / surveys.filter(s => s.e_coli_result).length).toFixed(2) : 'N/A'}</td>
                            </tr>
                        </table>
                    </div>
                    
                    <div class="footer">
                        <p>This report was generated by the Water Supply & Sanitation Management System</p>
                        <p>© ${new Date().getFullYear()} - All Rights Reserved</p>
                    </div>
                </body>
                </html>
            `;
        }
    </script>

    <?php include 'footer.php'; ?>
</body>

</html> 