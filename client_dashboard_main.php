<?php
require_once 'includes/auth_middleware.php';
require_once 'db.php';

// Initialize dashboard protection for clients
initDashboardProtection('client');

$client_id = $_SESSION['client_id'];

// CSRF Token
if (empty($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Process form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
  if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    $_SESSION['error_message'] = 'Invalid CSRF token.';
    header('Location: client_appointments.php');
    exit;
  }

  if ($_POST['action'] === 'schedule_appointment') {
    // Validate and schedule new appointment
    $date = $_POST['appointment_date'];
    $time = $_POST['appointment_time'];
    $location_id = $_POST['location_id'];
    $reason = $_POST['test_type'];
    $concerns = $_POST['concerns'] ?? '';

    // Validate date is a weekday
    $dayOfWeek = date('N', strtotime($date));
    if ($dayOfWeek >= 6) { // 6=Saturday, 7=Sunday
      $_SESSION['error_message'] = 'Appointments can only be scheduled on weekdays (Monday-Friday).';
      header('Location: client_appointments.php');
      exit;
    }

    // Validate time is within office hours (8:30 AM - 4:30 PM)
    $time_obj = new DateTime($time);
    $start_time = new DateTime('08:30:00');
    $end_time = new DateTime('16:30:00');
    
    if ($time_obj < $start_time || $time_obj > $end_time) {
      $_SESSION['error_message'] = 'Appointments must be between 8:30 AM and 4:30 PM.';
      header('Location: client_appointments.php');
      exit;
    }

    // Insert new appointment
    $stmt = $conn->prepare("INSERT INTO appointments (client_id, appointment_date, appointment_time, location_id, reason, status) VALUES (?, ?, ?, ?, ?, 'pending')");
    $stmt->bind_param("issis", $client_id, $date, $time, $location_id, $reason);

    if ($stmt->execute()) {
      $_SESSION['success_message'] = 'Appointment request submitted successfully. Waiting for admin approval.';
    } else {
      $_SESSION['error_message'] = 'Failed to schedule appointment. Please try again.';
    }

    header('Location: client_appointments.php');
    exit;
  }

  if ($_POST['action'] === 'cancel_appointment') {
    $appointment_id = $_POST['appointment_id'];

    $stmt = $conn->prepare("UPDATE appointments SET status = 'cancelled' WHERE appointment_id = ? AND client_id = ?");
    $stmt->bind_param("ii", $appointment_id, $client_id);

    if ($stmt->execute()) {
      $_SESSION['success_message'] = 'Appointment cancelled successfully.';
    } else {
      $_SESSION['error_message'] = 'Failed to cancel appointment. Please try again.';
    }

    header('Location: client_appointments.php');
    exit;
  }

}

// Fetch data
$clientProfile = $conn->query("SELECT * FROM clients WHERE client_id = $client_id")->fetch_assoc();
$allAppointments = $conn->query("SELECT a.*, l.location_name, u.name AS worker_name FROM appointments a LEFT JOIN location l ON a.location_id = l.location_id LEFT JOIN sanitation_task t ON a.appointment_id = t.appointment_id LEFT JOIN users u ON t.field_worker = u.id WHERE a.client_id = $client_id ORDER BY a.created_at DESC")->fetch_all(MYSQLI_ASSOC);
$locations = $conn->query("SELECT * FROM location")->fetch_all(MYSQLI_ASSOC);

// Fetch latest water quality data for this client (verified or unverified)
$latest_water_quality_query = "
    SELECT 
        wq.*,
        fw.username as field_worker_name,
        fw.name as field_worker_full_name,
        u.username as verified_by_name
    FROM water_quality wq
    LEFT JOIN users fw ON wq.field_worker_id = fw.id
    LEFT JOIN users u ON wq.verified_by = u.id
    WHERE wq.client_id = ? 
        AND wq.verified_by IS NOT NULL
        AND wq.status IN ('Safe', 'Unsafe')
    ORDER BY wq.recorded_at DESC
    LIMIT 1
";
$stmt = $conn->prepare($latest_water_quality_query);
$stmt->bind_param("i", $client_id);
$stmt->execute();
$latest_water_quality = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Fetch water quality statistics (last 30 days)
$wq_stats_query = "
    SELECT 
        COUNT(*) as total_tests,
        AVG(tds_value) as avg_tds,
        AVG(turbidity_value) as avg_turbidity,
        SUM(CASE WHEN status = 'Safe' THEN 1 ELSE 0 END) as safe_count,
        SUM(CASE WHEN status = 'Unsafe' THEN 1 ELSE 0 END) as unsafe_count
    FROM water_quality
    WHERE client_id = ? 
        AND verified_by IS NOT NULL
        AND status IN ('Safe', 'Unsafe')
        AND recorded_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
";
$stmt = $conn->prepare($wq_stats_query);
$stmt->bind_param("i", $client_id);
$stmt->execute();
$wq_stats = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Check for pending verification data (not shown to client but for notification)
$pending_verification_query = "
    SELECT COUNT(*) as pending_count
    FROM water_quality 
    WHERE client_id = ? 
        AND verified_by IS NULL
        AND recorded_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
";
$stmt = $conn->prepare($pending_verification_query);
$stmt->bind_param("i", $client_id);
$stmt->execute();
$pending_result = $stmt->get_result()->fetch_assoc();
$pending_verification_count = $pending_result['pending_count'];
$stmt->close();

// Check for unread water quality notifications
$unread_wq_notifications = 0;
if ($conn->query("SHOW TABLES LIKE 'water_quality_notifications'")->num_rows > 0) {
    $notif_query = "SELECT COUNT(*) as count FROM water_quality_notifications WHERE client_id = ? AND is_read = 0";
    $stmt = $conn->prepare($notif_query);
    $stmt->bind_param("i", $client_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $unread_wq_notifications = $result['count'];
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Appointments - Water Sanitation Services</title>
  <?= getCacheControlMetaTags() ?>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <link rel="stylesheet" href="includes/client_sidebar.css">

  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Water Quality Monitoring System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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


      .main-content {
        flex: 1;
        padding: 2rem;
        transition: margin-left 0.3s ease;
      }

      .page-header {
        background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
        color: white;
        border-radius: 16px;
        padding: 2rem;
        margin-bottom: 2rem;
      }

      .page-header {
        position: relative;
        overflow: hidden;
        background: linear-gradient(135deg, #2196f3, #21cbf3);
        border-radius: 15px;
        padding: 40px 20px;
        color: white;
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

      .content-card {
        background: white;
        border-radius: 16px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        margin-bottom: 2rem;
      }

      .card-header {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 1.25rem 1.5rem;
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

      .stat-appointments .stat-icon {
        color: var(--primary-color);
      }

      .stat-appointments .stat-number {
        color: var(--primary-color);
      }

      .stat-requests .stat-icon {
        color: var(--success-color);
      }

      .stat-requests .stat-number {
        color: var(--success-color);
      }


      .activity-item {
        padding: 1rem 0;
        border-bottom: 1px solid var(--border-color);
        display: flex;
        align-items: center;
      }

      .activity-item:last-child {
        border-bottom: none;
      }

      .activity-item .activity-icon {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-right: 1rem;
        flex-shrink: 0;
      }

      .activity-item .activity-content {
        flex-grow: 1;
      }

      .activity-item .activity-content h6 {
        margin-bottom: 0.25rem;
        color: var(--text-primary);
      }

      .activity-item .activity-content p {
        margin-bottom: 0;
        color: var(--text-muted);
        font-size: 0.9rem;
      }

      .activity-appointment .activity-icon {
        background: #dbeafe;
        color: var(--primary-color);
      }

      .activity-request .activity-icon {
        background: #d1fae5;
        color: var(--success-color);
      }


      .quick-action {
        background: var(--card-bg);
        border-radius: var(--border-radius-lg);
        padding: 1.5rem;
        box-shadow: var(--shadow-sm);
        text-align: center;
        transition: all 0.3s ease;
        border: 1px solid var(--border-color);
        height: 100%;
      }

      .quick-action:hover {
        transform: translateY(-5px);
        box-shadow: var(--shadow-md);
        border-color: var(--primary-color);
      }

      .quick-action .action-icon {
        font-size: 2.5rem;
        margin-bottom: 1rem;
      }

      .quick-action h5 {
        margin-bottom: 0.5rem;
        color: var(--text-primary);
      }

      .quick-action p {
        color: var(--text-muted);
        font-size: 0.9rem;
        margin-bottom: 1rem;
      }

      .status-badge {
        padding: 0.5rem 1rem;
        border-radius: 50px;
        font-size: 0.8rem;
        font-weight: 600;
        text-transform: uppercase;
        display: inline-block;
        text-align: center;
        min-width: 90px;
      }

      .status-pending {
        background: var(--warning-color);
        color: white;
      }

      .status-confirmed {
        background: var(--success-color);
        color: white;
      }

      .status-completed {
        background: var(--success-color);
        color: white;
      }

      .status-cancelled {
        background: var(--danger-color);
        color: white;
      }

      .status-open {
        background: var(--warning-color);
        color: white;
      }

      .status-in-progress {
        background: var(--primary-color);
        color: white;
      }

      .status-resolved {
        background: var(--success-color);
        color: white;
      }

      .status-closed {
        background: var(--secondary-color);
        color: white;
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

      /* Alert Styles - Cleaner Design */
      .alert {
        border: none;
        border-radius: 12px;
        padding: 1rem 1.25rem;
        margin-bottom: 1.25rem;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        display: flex;
        align-items: center;
        font-size: 0.9rem;
        backdrop-filter: blur(10px);
      }

      .alert-success {
        background: linear-gradient(135deg, rgba(16, 185, 129, 0.1) 0%, rgba(16, 185, 129, 0.05) 100%);
        color: #065f46;
        border: 1px solid rgba(16, 185, 129, 0.2);
      }

      .alert-danger {
        background: linear-gradient(135deg, rgba(239, 68, 68, 0.1) 0%, rgba(239, 68, 68, 0.05) 100%);
        color: #991b1b;
        border: 1px solid rgba(239, 68, 68, 0.2);
      }

      .alert-info {
        background: linear-gradient(135deg, rgba(59, 130, 246, 0.1) 0%, rgba(59, 130, 246, 0.05) 100%);
        color: #1e40af;
        border: 1px solid rgba(59, 130, 246, 0.2);
      }

      .alert i {
        font-size: 1.1rem;
        margin-right: 0.75rem;
        opacity: 0.8;
      }

      /* Water Quality Status Indicators */
      .quality-indicator {
        display: flex;
        align-items: center;
        margin-bottom: 1rem;
        padding: 1rem;
        border-radius: var(--border-radius);
        background-color: var(--light-bg);
      }

      .quality-indicator.safe {
        border-left: 4px solid var(--success-color);
      }

      .quality-indicator.warning {
        border-left: 4px solid var(--warning-color);
      }

      .quality-indicator.danger {
        border-left: 4px solid var(--danger-color);
      }

      .quality-icon {
        font-size: 2rem;
        margin-right: 1rem;
      }

      .quality-content h6 {
        margin-bottom: 0.25rem;
      }

      .quality-content p {
        margin-bottom: 0;
        color: var(--text-muted);
        font-size: 0.9rem;
      }

      /* Safety Tips */
      .safety-tip {
        display: flex;
        align-items: flex-start;
        padding: 1rem;
        border-radius: var(--border-radius);
        margin-bottom: 1rem;
        background-color: var(--light-bg);
      }

      .tip-icon {
        font-size: 1.5rem;
        margin-right: 1rem;
        flex-shrink: 0;
      }

      .tip-content h6 {
        margin-bottom: 0.5rem;
        color: var(--text-primary);
      }

      .tip-content p {
        margin-bottom: 0;
        color: var(--text-muted);
        font-size: 0.9rem;
      }

      /* Parameter Cards */
      .parameter-card {
        text-align: center;
        padding: 1rem;
        border-radius: var(--border-radius);
        background-color: var(--light-bg);
        margin-bottom: 1rem;
        height: 100%;
      }

      .parameter-value {
        font-size: 1.5rem;
        font-weight: bold;
        margin-bottom: 0.25rem;
      }

      .parameter-label {
        color: var(--text-muted);
        font-size: 0.9rem;
        margin-bottom: 0.25rem;
      }

      .parameter-status {
        font-size: 0.8rem;
        font-weight: 600;
        padding: 0.25rem 0.5rem;
        border-radius: 50px;
        display: inline-block;
      }

      .status-safe {
        background-color: #d1fae5;
        color: #065f46;
      }

      .status-warning {
        background-color: #fef3c7;
        color: #92400e;
      }

      .status-danger {
        background-color: #fee2e2;
        color: #991b1b;
      }

      .status-info {
        background-color: #dbeafe;
        color: #1e40af;
      }

      /* Device Status */
      .device-status {
        display: flex;
        align-items: center;
        padding: 1rem;
        border-radius: var(--border-radius);
        background-color: var(--light-bg);
        margin-bottom: 1rem;
      }

      .device-icon {
        font-size: 2rem;
        margin-right: 1rem;
      }

      .device-content h6 {
        margin-bottom: 0.25rem;
      }

      .device-content p {
        margin-bottom: 0;
        color: var(--text-muted);
        font-size: 0.9rem;
      }

      /* Chart Container */
      .chart-container {
        position: relative;
        height: 250px;
        margin-top: 1rem;
      }

      /* Water Quality Status Banner - Cleaner Design */
      .quality-banner {
        padding: 1.75rem 2rem;
        border-radius: 16px;
        margin-bottom: 1.5rem;
        text-align: center;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        backdrop-filter: blur(10px);
        position: relative;
        overflow: hidden;
      }

      .quality-banner::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, transparent, currentColor, transparent);
        opacity: 0.3;
      }

      .quality-banner.safe {
        background: linear-gradient(135deg, rgba(16, 185, 129, 0.15) 0%, rgba(16, 185, 129, 0.08) 100%);
        border: 1px solid rgba(16, 185, 129, 0.25);
        color: #065f46;
      }

      .quality-banner.warning {
        background: linear-gradient(135deg, rgba(245, 158, 11, 0.15) 0%, rgba(245, 158, 11, 0.08) 100%);
        border: 1px solid rgba(245, 158, 11, 0.25);
        color: #92400e;
      }

      .quality-banner.danger {
        background: linear-gradient(135deg, rgba(220, 53, 69, 0.12) 0%, rgba(220, 53, 69, 0.06) 100%);
        border: 2px solid rgba(220, 53, 69, 0.3);
        color: #721c24;
        box-shadow: 0 8px 32px rgba(220, 53, 69, 0.15);
        position: relative;
        overflow: hidden;
      }

      .quality-banner.danger::after {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, #dc3545 0%, #c82333 50%, #dc3545 100%);
        animation: pulse-border 2s ease-in-out infinite;
      }

      @keyframes pulse-border {
        0%, 100% { opacity: 0.6; }
        50% { opacity: 1; }
      }

      .quality-banner-icon {
        font-size: 2.5rem;
        margin-bottom: 0.75rem;
        opacity: 0.9;
      }

      .quality-banner h3 {
        margin-bottom: 0.5rem;
        font-weight: 600;
        font-size: 1.4rem;
      }

      .quality-banner p {
        margin-bottom: 0;
        color: inherit;
        opacity: 0.8;
        font-size: 0.9rem;
        line-height: 1.5;
      }

      /* Alert items */
      .alert-item {
        display: flex;
        align-items: flex-start;
        padding: 1rem;
        border-bottom: 1px solid var(--border-color);
      }

      .alert-item:last-child {
        border-bottom: none;
      }

      .alert-icon {
        font-size: 1.5rem;
        margin-right: 1rem;
        flex-shrink: 0;
      }

      .alert-content {
        flex-grow: 1;
      }

      .alert-content h6 {
        margin-bottom: 0.25rem;
        color: var(--text-primary);
      }

      .alert-content p {
        margin-bottom: 0;
        color: var(--text-muted);
        font-size: 0.9rem;
      }

      /* Data export cards */
      .data-export-card {
        display: flex;
        align-items: center;
        padding: 1.5rem;
        border-radius: var(--border-radius);
        background-color: var(--light-bg);
        margin-bottom: 1rem;
        height: 100%;
      }

      .data-export-icon {
        font-size: 2.5rem;
        margin-right: 1rem;
        flex-shrink: 0;
      }

      .data-export-content h5 {
        margin-bottom: 0.5rem;
        color: var(--text-primary);
      }

      .data-export-content p {
        margin-bottom: 1rem;
        color: var(--text-muted);
        font-size: 0.9rem;
      }

      @media (max-width: 992px) {
        .main-content {
          margin-left: 0;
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


        .stat-card {
          padding: 1.25rem;
        }

        .stat-card .stat-icon {
          font-size: 2rem;
        }

        .stat-card .stat-number {
          font-size: 1.75rem;
        }

        .quick-action {
          padding: 1.25rem;
        }

        .quick-action .action-icon {
          font-size: 2rem;
        }

        .modal-body {
          padding: 1.5rem;
        }

        .data-export-card {
          flex-direction: column;
          text-align: center;
        }

        .data-export-icon {
          margin-right: 0;
          margin-bottom: 1rem;
        }
      }

      /* Bubble animation inside header */


      body {
        background-color: #f8f9fa;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        padding: 20px;
      }

      .dashboard-container {
        max-width: 1200px;
        margin: 0 auto;
        background: white;
        border-radius: 15px;
        box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
        padding: 25px;
      }

      .header {
        text-align: center;
        margin-bottom: 30px;
        padding-bottom: 15px;
        border-bottom: 1px solid #eaeaea;
      }

      .header h1 {
        color: #2c7873;
        font-weight: 700;
      }

      .header p {
        color: #6c757d;
        font-size: 1.1rem;
      }

      .stat-card {
        background: white;
        border-radius: 12px;
        padding: 25px;
        text-align: center;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        transition: transform 0.3s, box-shadow 0.3s;
        height: 100%;
      }

      .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
      }

      .stat-appointments {
        border-top: 4px solid #4b7bec;
      }

      .stat-requests {
        border-top: 4px solid #a55eea;
      }

      .stat-icon {
        font-size: 2.5rem;
        margin-bottom: 15px;
        color: #4b7bec;
      }

      .stat-requests .stat-icon {
        color: #a55eea;
      }

      .stat-number {
        font-size: 2.8rem;
        font-weight: 700;
        margin: 10px 0;
      }

      .stat-label {
        font-size: 1.1rem;
        color: #6c757d;
        font-weight: 500;
      }

      .status-indicator {
        display: inline-block;
        width: 12px;
        height: 12px;
        border-radius: 50%;
        margin-right: 8px;
      }

      .status-excellent {
        background-color: #2ecc71;
      }

      .status-good {
        background-color: #3498db;
      }

      .status-fair {
        background-color: #f1c40f;
      }

      .status-poor {
        background-color: #e74c3c;
      }

      .refresh-btn {
        transition: all 0.3s;
      }

      .refresh-btn:active {
        transform: rotate(180deg);
      }

      .last-updated {
        font-size: 0.9rem;
        color: #6c757d;
        margin-top: 5px;
      }

      .chart-container {
        background: white;
        border-radius: 12px;
        padding: 20px;
        margin-top: 30px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
      }

      .info-section {
        margin-top: 30px;
        padding: 20px;
        background: #f8f9fa;
        border-radius: 12px;
      }

      .navbar {
        background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
      }





      .card-body {
        padding: 1.5rem;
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

      .status-pending {
        background: #f59e0b;
        color: white;
      }

      .status-confirmed {
        background: #10b981;
        color: white;
      }

      .status-completed {
        background: #10b981;
        color: white;
      }

      .status-cancelled {
        background: #ef4444;
        color: white;
      }

      .status-rescheduled {
        background: #8b5cf6;
        color: white;
      }

      .btn {
        border-radius: 12px;
        font-weight: 600;
        padding: 0.75rem 1.5rem;
      }

      .btn-primary {
        background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
        border: none;
      }

      .empty-state {
        text-align: center;
        padding: 3rem 2rem;
        color: #64748b;
      }

      .empty-state i {
        font-size: 3.5rem;
        margin-bottom: 1rem;
        opacity: 0.5;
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
        border-radius: 12px;
        margin-right: 1rem;
      }

      .sidebar-toggle:hover {
        background-color: rgba(255, 255, 255, 0.1);
      }



      /* Bubble animation inside header */


      body {
        font-family: 'Inter', sans-serif;
        background-color: #f8fafc;
        padding-top: 76px;
      }
    </style>
  </head>

<body>
  <?php include 'includes/client_navbar.php'; ?>

  <!-- Main Container -->
  <div class="main-container">
    <!-- Sidebar -->
    <?php include 'includes/client_sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
      <!-- Success/Error Alerts -->
      <?php if (isset($_SESSION['success_message'])): ?>
        <div id="successMessage" style="display: none;"><?= htmlspecialchars($_SESSION['success_message']) ?></div>
        <?php unset($_SESSION['success_message']); ?>
      <?php endif; ?>

      <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <i class="bi bi-exclamation-triangle-fill me-2"></i>
          <?= $_SESSION['error_message'] ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['error_message']); ?>
      <?php endif; ?>

      <!-- Page Header -->
      <div class="page-header">
        <h1 class="mb-2">Welcome back, <?= htmlspecialchars($clientProfile['name']) ?>!</h1>
        <p class="mb-0">Monitor your water quality and ensure safe drinking water for your household.</p>

        <!-- Bubble Elements -->
        <div class="bubble" style="left: 85%; width: 100px; height: 100px; animation-duration: 9s;"></div>
        <div class="bubble" style="left: 30%; width: 15px; height: 15px; animation-duration: 12s;"></div>
        <div class="bubble" style="left: 85%; width: 100px; height: 100px; animation-duration: 9s;"></div>
        <div class="bubble" style="left: 70%; width: 18px; height: 18px; animation-duration: 14s;"></div>
        <div class="bubble" style="left: 85%; width: 22px; height: 22px; animation-duration: 9s;"></div>
        <div class="bubble" style="left: 85%; width: 100px; height: 100px; animation-duration: 9s;"></div>
        <div class="bubble" style="left: 85%; width: 22px; height: 22px; animation-duration: 9s;"></div>
        <div class="bubble" style="left: 85%; width: 22px; height: 22px; animation-duration: 9s;"></div>
        <div class="bubble" style="left: 85%; width: 100px; height: 100px; animation-duration: 9s;"></div>
        <div class="bubble" style="left: 30%; width: 100px; height: 100px; animation-duration: 12;"></div>
      </div>

      <!-- Pending Verification Notice -->
      <?php if ($pending_verification_count > 0): ?>
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
          <i class="bi bi-clock-fill me-2"></i>
          <strong>Water Quality Test Pending Verification</strong> 
          You have <?= $pending_verification_count ?> water quality test(s) awaiting admin verification. 
          Results will be displayed once verified and approved.
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>

      <!-- Unsafe Water Alert (if applicable) -->
      <?php if ($latest_water_quality && $latest_water_quality['status'] === 'Unsafe'): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <i class="bi bi-exclamation-triangle-fill me-2"></i>
          <strong>Water Quality Alert!</strong> Your latest verified water test shows unsafe levels. Please avoid drinking until further notice.
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>
      
      <?php if ($unread_wq_notifications > 0): ?>
        <div class="alert alert-info alert-dismissible fade show" role="alert">
          <i class="bi bi-bell-fill me-2"></i>
          You have <?= $unread_wq_notifications ?> new verified water quality update(s). 
          <a href="#water-quality-section" class="alert-link">View details</a>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>

      <!-- Water Quality Status Banner - Dynamic based on readings -->
      <div class="quality-banner <?= $latest_water_quality && $latest_water_quality['status'] === 'Unsafe' ? 'bg-danger' : '' ?>" id="qualityBanner">
        <div class="quality-banner-icon <?= $latest_water_quality && $latest_water_quality['status'] === 'Safe' ? 'text-success' : 'text-danger' ?>" id="qualityBannerIcon">
          <i class="bi bi-<?= $latest_water_quality && $latest_water_quality['status'] === 'Safe' ? 'check-circle-fill' : 'exclamation-triangle-fill' ?>"></i>
        </div>
        <h3 id="qualityStatusTitle">
          Water Quality: <?php 
            if ($latest_water_quality) {
              echo $latest_water_quality['status'];
            } else {
              echo 'No Verified Data';
            }
          ?>
        </h3>
        <p id="qualityStatusDescription">
          <?php 
            if ($latest_water_quality) {
              if ($latest_water_quality['status'] === 'Safe') {
                echo 'Your water is safe for drinking and all household uses (Admin Verified)';
              } else {
                echo 'Unsafe water detected. Please avoid drinking until further notice (Admin Verified)';
              }
            } else {
              if ($pending_verification_count > 0) {
                echo 'Water quality tests are pending admin verification. Results will be displayed once approved.';
              } else {
                echo 'No recent water quality data available. Contact us to schedule a test.';
              }
            }
          ?>
        </p>
        <div class="mt-3">
          <small class="text-muted" id="lastUpdateTime">
            <?php 
              if ($latest_water_quality) {
                echo 'Last verified: ' . date('F d, Y h:i A', strtotime($latest_water_quality['recorded_at']));
                echo ' (Admin Verified)';
              } else {
                if ($pending_verification_count > 0) {
                  echo 'Tests pending verification';
                } else {
                  echo 'No recent tests available';
                }
              }
            ?>
          </small>
          <?php if ($latest_water_quality && $latest_water_quality['field_worker_name']): ?>
            <br><small class="text-muted">Tested by: <?= htmlspecialchars($latest_water_quality['field_worker_name']) ?></small>
          <?php endif; ?>
          
          <?php if ($latest_water_quality && $latest_water_quality['admin_remarks']): ?>
            <div class="mt-3">
              <button class="btn btn-outline-light btn-sm" data-bs-toggle="modal" data-bs-target="#adminRemarksModal" style="border-color: rgba(255, 255, 255, 0.3); color: rgba(255, 255, 255, 0.9);">
                <i class="bi bi-chat-quote me-2"></i>View Admin Remarks
              </button>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Statistics Cards -->
      <div class="row mb-4">
        <div class="col-md-4 mb-3">
          <div class="stat-card stat-appointments">
            <div class="stat-icon">
              <i class="bi bi-droplet"></i>
            </div>
            <div class="stat-number" id="currentTds">
              <?= $latest_water_quality ? number_format($latest_water_quality['tds_value'], 2) : '--' ?>
            </div>
            <div class="stat-label">TDS (ppm)</div>
            <div class="mt-2">
              <small class="text-muted" id="tdsStatusText">
                <?php 
                  if ($latest_water_quality) {
                    $tds = $latest_water_quality['tds_value'];
                    if ($tds < 150) echo 'Excellent Quality';
                    elseif ($tds < 300) echo 'Good Quality';
                    elseif ($tds < 500) echo 'Fair Quality';
                    else echo 'Poor Quality';
                  } else {
                    echo 'No data';
                  }
                ?>
              </small>
            </div>
          </div>
        </div>
        <div class="col-md-4 mb-3">
          <div class="stat-card stat-requests">
            <div class="stat-icon">
              <i class="bi bi-speedometer2"></i>
            </div>
            <div class="stat-number" id="currentTurbidity">
              <?= $latest_water_quality ? number_format($latest_water_quality['turbidity_value'], 2) : '--' ?>
            </div>
            <div class="stat-label">Turbidity (NTU)</div>
            <div class="mt-2">
              <small class="text-muted" id="turbidityStatusText">
                <?php 
                  if ($latest_water_quality) {
                    $turb = $latest_water_quality['turbidity_value'];
                    if ($turb < 1) echo 'Excellent - Very Clear';
                    elseif ($turb < 5) echo 'Acceptable';
                    elseif ($turb < 50) echo 'Concerning';
                    else echo 'Unsafe';
                  } else {
                    echo 'No data';
                  }
                ?>
              </small>
            </div>
          </div>
        </div>
        <div class="col-md-4 mb-3">
          <div class="stat-card">
            <div class="stat-icon text-info">
              <i class="bi bi-activity"></i>
            </div>
            <div class="stat-number text-info" id="lastUpdated" style="font-size: 0.85rem; line-height: 1.2;">
              <?php 
                if ($latest_water_quality) {
                  $datetime = new DateTime($latest_water_quality['recorded_at']);
                  echo $datetime->format('M d, Y') . '<br>' . $datetime->format('h:i A');
                } else {
                  echo 'Never';
                }
              ?>
            </div>
            <div class="stat-label">Last Reading</div>
            <div class="mt-2">
              <button class="btn btn-sm btn-outline-info" onclick="window.location.reload()">
                <i class="bi bi-arrow-clockwise"></i> Refresh
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Water Quality Status -->
      <div class="content-card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h2 class="mb-0"><i class="bi bi-droplet me-2"></i>Water Quality Status</h2>
          <div class="btn-group" role="group">
            <button type="button" class="btn btn-outline-primary btn-sm active" data-timeframe="day">
              Today
            </button>
            <button type="button" class="btn btn-outline-primary btn-sm" data-timeframe="week">
              This Week
            </button>
            <button type="button" class="btn btn-outline-primary btn-sm" data-timeframe="month">
              This Month
            </button>
          </div>
        </div>
        <div class="card-body">
          <div class="quality-indicator <?= $latest_water_quality && $latest_water_quality['status'] === 'Safe' ? 'safe' : 'unsafe' ?>" id="qualityIndicator">
            <div class="quality-icon <?= $latest_water_quality && $latest_water_quality['status'] === 'Safe' ? 'text-success' : 'text-danger' ?>">
              <i class="bi bi-<?= $latest_water_quality && $latest_water_quality['status'] === 'Safe' ? 'check-circle' : 'exclamation-triangle' ?>"></i>
            </div>
            <div class="quality-content">
              <h6 id="qualitySummaryTitle">
                <?php 
                  if ($latest_water_quality) {
                    echo $latest_water_quality['status'] === 'Safe' ? 'Water is Safe to Drink (Verified)' : 'Water Quality Alert (Verified)';
                  } else {
                    if ($pending_verification_count > 0) {
                      echo 'Tests Pending Verification';
                    } else {
                      echo 'No Recent Water Quality Data';
                    }
                  }
                ?>
              </h6>
              <p id="qualitySummaryText">
                <?php 
                  if ($latest_water_quality) {
                    if ($latest_water_quality['status'] === 'Safe') {
                      echo 'All parameters are within acceptable limits for drinking water (Admin Verified)';
                    } else {
                      echo 'Some parameters exceed safe limits. Please avoid drinking until re-tested (Admin Verified)';
                    }
                    if ($latest_water_quality['remarks']) {
                      echo '<br><small class="text-muted">Field Worker Note: ' . htmlspecialchars($latest_water_quality['remarks']) . '</small>';
                    }
                    if ($latest_water_quality['admin_remarks']) {
                      echo '<br><button class="btn btn-link p-0 text-primary fw-semibold" data-bs-toggle="modal" data-bs-target="#adminRemarksModal" style="text-decoration: none; font-size: 0.9rem;">Admin Note: Click to view remarks</button>';
                    }
                  } else {
                    if ($pending_verification_count > 0) {
                      echo 'Water quality tests are awaiting admin verification. Results will be displayed once approved.';
                    } else {
                      echo 'No verified water quality tests available yet. Data will appear here once field workers submit and admin verifies test results.';
                    }
                  }
                ?>
              </p>
            </div>
          </div>

          <div class="row mt-4" id="water-quality-section">
            <div class="col-md-4 mb-3">
              <div class="parameter-card">
                <div class="parameter-value <?= $latest_water_quality && $latest_water_quality['tds_value'] < 500 ? 'text-success' : 'text-danger' ?>" id="paramTds">
                  <?= $latest_water_quality ? number_format($latest_water_quality['tds_value'], 2) : '--' ?>
                </div>
                <div class="parameter-label">TDS (ppm)</div>
                <span class="parameter-status status-safe" id="paramTdsStatus">
                  <?php 
                    if ($latest_water_quality) {
                      $tds = $latest_water_quality['tds_value'];
                      if ($tds < 150) echo 'Excellent';
                      elseif ($tds < 300) echo 'Good';
                      elseif ($tds < 500) echo 'Fair';
                      else echo 'Poor';
                    } else {
                      echo '--';
                    }
                  ?>
                </span>
                <div class="mt-2">
                  <small class="text-muted">WHO Limit: <500 ppm</small>
                </div>
              </div>
            </div>
            <div class="col-md-4 mb-3">
              <div class="parameter-card">
                <div class="parameter-value <?= $latest_water_quality && $latest_water_quality['turbidity_value'] < 5 ? 'text-success' : 'text-warning' ?>" id="paramTurbidity">
                  <?= $latest_water_quality ? number_format($latest_water_quality['turbidity_value'], 2) : '--' ?>
                </div>
                <div class="parameter-label">Turbidity (NTU)</div>
                <span class="parameter-status status-warning" id="paramTurbidityStatus">
                  <?php 
                    if ($latest_water_quality) {
                      $turb = $latest_water_quality['turbidity_value'];
                      if ($turb < 1) echo 'Excellent';
                      elseif ($turb < 5) echo 'Acceptable';
                      else echo 'High';
                    } else {
                      echo '--';
                    }
                  ?>
                </span>
                <div class="mt-2">
                  <small class="text-muted">WHO Limit: <5 NTU</small>
                </div>
              </div>
            </div>
            <div class="col-md-4 mb-3">
              <div class="parameter-card">
                <div class="parameter-value text-info" id="readingCount">
                  <?= $wq_stats['total_tests'] ?? 0 ?>
                </div>
                <div class="parameter-label">Total Tests (30d)</div>
                <span class="parameter-status status-info">Active</span>
                <div class="mt-2">
                  <small class="text-muted">
                    <?php 
                      if ($latest_water_quality) {
                        echo 'Location: ' . htmlspecialchars($latest_water_quality['location']);
                      } else {
                        echo 'No data available';
                      }
                    ?>
                  </small>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>


      <!-- Quick Actions -->
      <div class="content-card">
        <div class="card-header">
          <h2 class="mb-0"><i class="bi bi-lightning me-2"></i>Quick Actions</h2>
        </div>
        <div class="card-body">
          <div class="row">
            <div class="col-md-4 mb-4">
              <div class="quick-action">
                <div class="action-icon text-primary">
                  <i class="bi bi-calendar-plus"></i>
                </div>
                <h5>Appointment</h5>
                <p>Book an Appointment to the Office</p>
                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#scheduleAppointmentModal">
                  <i class="bi bi-plus me-2"></i>Schedule
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Water Safety Tips -->
      <div class="content-card" style="border: 2px solid #10b981; box-shadow: 0 8px 25px rgba(16, 185, 129, 0.15);">
        <div class="card-header" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; border-bottom: none;">
          <h2 class="mb-0" style="font-size: 1.75rem; font-weight: 700;">
            <i class="bi bi-shield-check me-3" style="font-size: 2rem;"></i>Water Safety Tips from Sanitary Team
          </h2>
          <p class="mb-0 mt-2 opacity-90" style="font-size: 1.1rem;">Essential guidelines for maintaining water health and safety</p>
        </div>
        <div class="card-body" style="background: linear-gradient(135deg, #f0fdf4 0%, #ecfdf5 100%); padding: 2rem;">
          <div class="row">
            <div class="col-md-6 mb-4">
              <div class="safety-tip-item" style="background: white; border-radius: 12px; padding: 1.5rem; box-shadow: 0 4px 12px rgba(0,0,0,0.1); border-left: 5px solid #3b82f6; transition: transform 0.2s ease;">
                <div class="d-flex align-items-start">
                  <div class="me-3" style="background: linear-gradient(135deg, #3b82f6, #1d4ed8); color: white; width: 60px; height: 60px; border-radius: 15px; display: flex; align-items: center; justify-content: center; font-size: 1.8rem;">
                    <i class="bi bi-filter"></i>
                  </div>
                  <div>
                    <h5 class="fw-bold mb-2 text-primary" style="font-size: 1.2rem;">Regular Filter Maintenance</h5>
                    <p class="mb-0" style="color: #374151; font-size: 1rem; line-height: 1.5;">Replace water filters every 3-6 months for optimal performance</p>
                  </div>
                </div>
              </div>
            </div>
            <div class="col-md-6 mb-4">
              <div class="safety-tip-item" style="background: white; border-radius: 12px; padding: 1.5rem; box-shadow: 0 4px 12px rgba(0,0,0,0.1); border-left: 5px solid #10b981; transition: transform 0.2s ease;">
                <div class="d-flex align-items-start">
                  <div class="me-3" style="background: linear-gradient(135deg, #10b981, #059669); color: white; width: 60px; height: 60px; border-radius: 15px; display: flex; align-items: center; justify-content: center; font-size: 1.8rem;">
                    <i class="bi bi-droplet"></i>
                  </div>
                  <div>
                    <h5 class="fw-bold mb-2 text-success" style="font-size: 1.2rem;">Stay Hydrated</h5>
                    <p class="mb-0" style="color: #374151; font-size: 1rem; line-height: 1.5;">Drink at least 8 glasses of clean water daily for good health</p>
                  </div>
                </div>
              </div>
            </div>
            <div class="col-md-6 mb-4">
              <div class="safety-tip-item" style="background: white; border-radius: 12px; padding: 1.5rem; box-shadow: 0 4px 12px rgba(0,0,0,0.1); border-left: 5px solid #f59e0b; transition: transform 0.2s ease;">
                <div class="d-flex align-items-start">
                  <div class="me-3" style="background: linear-gradient(135deg, #f59e0b, #d97706); color: white; width: 60px; height: 60px; border-radius: 15px; display: flex; align-items: center; justify-content: center; font-size: 1.8rem;">
                    <i class="bi bi-thermometer"></i>
                  </div>
                  <div>
                    <h5 class="fw-bold mb-2 text-warning" style="font-size: 1.2rem;">Check Water Temperature</h5>
                    <p class="mb-0" style="color: #374151; font-size: 1rem; line-height: 1.5;">Store drinking water at room temperature for best taste</p>
                  </div>
                </div>
              </div>
            </div>
            <div class="col-md-6 mb-4">
              <div class="safety-tip-item" style="background: white; border-radius: 12px; padding: 1.5rem; box-shadow: 0 4px 12px rgba(0,0,0,0.1); border-left: 5px solid #8b5cf6; transition: transform 0.2s ease;">
                <div class="d-flex align-items-start">
                  <div class="me-3" style="background: linear-gradient(135deg, #8b5cf6, #7c3aed); color: white; width: 60px; height: 60px; border-radius: 15px; display: flex; align-items: center; justify-content: center; font-size: 1.8rem;">
                    <i class="bi bi-clipboard-check"></i>
                  </div>
                  <div>
                    <h5 class="fw-bold mb-2 text-info" style="font-size: 1.2rem;">Regular Testing</h5>
                    <p class="mb-0" style="color: #374151; font-size: 1rem; line-height: 1.5;">Test your water quality monthly to ensure safety standards</p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Schedule Appointment Modal -->
  <div class="modal fade" id="scheduleAppointmentModal" tabindex="-1" aria-labelledby="scheduleAppointmentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="scheduleAppointmentModalLabel"><i class="bi bi-calendar-plus me-2"></i> Schedule an Appointment to Office</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form method="POST">
          <div class="modal-body">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="action" value="schedule_appointment">

            <!-- Office Hours Warning -->
            <div class="alert alert-warning text-center">
              <i class="bi bi-info-circle me-2"></i>
              Office hours: Monday to Friday, 9:00 AM – 4:30 PM
            </div>

            <div class="row">
              <div class="col-md-6 mb-3">
                <label for="appointment_date" class="form-label">Date *</label>
                <input type="date" class="form-control" id="appointment_date" name="appointment_date"
                  min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
              </div>
              <div class="col-md-6 mb-3">
                <label for="appointment_time" class="form-label">Time *</label>
                <select class="form-select" id="appointment_time" name="appointment_time" required>
                  <option value="">Select Time</option>
                  <option value="08:30:00">8:30 AM</option>
                  <option value="09:00:00">9:00 AM</option>
                  <option value="09:30:00">9:30 AM</option>
                  <option value="10:00:00">10:00 AM</option>
                  <option value="10:30:00">10:30 AM</option>
                  <option value="11:00:00">11:00 AM</option>
                  <option value="11:30:00">11:30 AM</option>
                  <option value="12:00:00">12:00 PM</option>
                  <option value="12:30:00">12:30 PM</option>
                  <option value="13:00:00">1:00 PM</option>
                  <option value="13:30:00">1:30 PM</option>
                  <option value="14:00:00">2:00 PM</option>
                  <option value="14:30:00">2:30 PM</option>
                  <option value="15:00:00">3:00 PM</option>
                  <option value="15:30:00">3:30 PM</option>
                  <option value="16:00:00">4:00 PM</option>
                  <option value="16:30:00">4:30 PM</option>
                </select>
                <div class="form-text">
                  <i class="bi bi-info-circle me-1"></i>
                  Office hours: 8:30 AM - 4:30 PM (Weekdays only)
                </div>
              </div>
            </div>

            <div class="mb-3">
              <label for="location_id" class="form-label">Location *</label>
              <select class="form-select" id="location_id" name="location_id" required>
                <option value="">Select Location</option>
                <?php foreach ($locations as $location): ?>
                  <option value="<?= $location['location_id'] ?>"><?= htmlspecialchars($location['location_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="mb-3">
              <label for="test_type" class="form-label">Test Type *</label>
              <select class="form-select" id="test_type" name="test_type" required>
                <option value="">Select Test Type</option>
                <option value="routine">Routine Water Quality Check</option>
                <option value="contamination">Contamination Investigation</option>
                <option value="installation">Filter Installation Consultation</option>
                <option value="emergency">Emergency Water Testing</option>
              </select>
            </div>

            <div class="mb-3">
              <label for="concerns" class="form-label">Specific Concerns</label>
              <textarea class="form-control" id="concerns" name="concerns" rows="3"
                placeholder="Please describe any specific water quality issues you've noticed..."></textarea>
            </div>

            <div class="mb-3">
              <label for="contact_preference" class="form-label">Contact Preference</label>
              <select class="form-select" id="contact_preference" name="contact_preference">
                <option value="phone">Phone Call</option>
                <option value="email" selected>Email</option>
                <option value="text">Text Message</option>
              </select>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary">Schedule Appointment</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Cancel Appointment Modal -->
  <div class="modal fade" id="cancelAppointmentModal" tabindex="-1" aria-labelledby="cancelAppointmentModalLabel" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="cancelAppointmentModalLabel"><i class="bi bi-calendar-x me-2"></i> Cancel Appointment</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form method="POST">
          <div class="modal-body">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="action" value="cancel_appointment">
            <input type="hidden" name="appointment_id" id="cancel_appointment_id">

            <div class="alert alert-warning">
              <i class="bi bi-exclamation-triangle-fill me-2"></i>
              Are you sure you want to cancel this appointment?
            </div>

            <div class="appointment-details">
              <p><strong>Date:</strong> <span id="cancel_appointment_date"></span></p>
              <p><strong>Time:</strong> <span id="cancel_appointment_time"></span></p>
              <p><strong>Location:</strong> <span id="cancel_appointment_location"></span></p>
              <p><strong>Test Type:</strong> <span id="cancel_appointment_type"></span></p>
            </div>

            <div class="mb-3">
              <label for="cancellation_reason" class="form-label">Reason for Cancellation (Optional)</label>
              <textarea class="form-control" id="cancellation_reason" name="cancellation_reason" rows="3" placeholder="Please provide a reason for cancellation..."></textarea>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Keep Appointment</button>
            <button type="submit" class="btn btn-danger">Confirm Cancellation</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Add this JavaScript to handle the cancel modal -->
  <script>
    // Function to populate cancel modal with appointment data
    function setupCancelModal(appointmentId, date, time, location, type) {
      document.getElementById('cancel_appointment_id').value = appointmentId;
      document.getElementById('cancel_appointment_date').textContent = date;
      document.getElementById('cancel_appointment_time').textContent = time;
      document.getElementById('cancel_appointment_location').textContent = location;
      document.getElementById('cancel_appointment_type').textContent = type;

      // Show the modal
      const cancelModal = new bootstrap.Modal(document.getElementById('cancelAppointmentModal'));
      cancelModal.show();
    }

    // Add event listeners to all cancel buttons
    document.addEventListener('DOMContentLoaded', function() {
      // This would be added to any cancel buttons in your appointments list
      // Example: <button class="btn btn-danger btn-sm" onclick="setupCancelModal('1', '2023-12-15', '10:00 AM', 'Main Office', 'Routine Check')">Cancel</button>
    });


    // Show success/error messages
    <?php if (isset($_SESSION['success_message'])): ?>
      // Show success message
      setTimeout(() => {
        const alertDiv = document.createElement('div');
        alertDiv.className = 'alert alert-success alert-dismissible fade show position-fixed';
        alertDiv.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
        alertDiv.innerHTML = `
          <i class="bi bi-check-circle me-2"></i><?= addslashes($_SESSION['success_message']) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        document.body.appendChild(alertDiv);
        
        // Auto-remove after 5 seconds
        setTimeout(() => {
          if (alertDiv.parentNode) {
            alertDiv.remove();
          }
        }, 5000);
      }, 500);
    <?php unset($_SESSION['success_message']); endif; ?>

    <?php if (isset($_SESSION['error_message'])): ?>
      // Show error message
      setTimeout(() => {
        const alertDiv = document.createElement('div');
        alertDiv.className = 'alert alert-danger alert-dismissible fade show position-fixed';
        alertDiv.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
        alertDiv.innerHTML = `
          <i class="bi bi-exclamation-triangle me-2"></i><?= addslashes($_SESSION['error_message']) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        document.body.appendChild(alertDiv);
        
        // Auto-remove after 5 seconds
        setTimeout(() => {
          if (alertDiv.parentNode) {
            alertDiv.remove();
          }
        }, 5000);
      }, 500);
    <?php unset($_SESSION['error_message']); endif; ?>
  </script>



  <!-- Admin Remarks Modal -->
  <div class="modal fade" id="adminRemarksModal" tabindex="-1" aria-labelledby="adminRemarksModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header" style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); color: white;">
          <h5 class="modal-title" id="adminRemarksModalLabel">
            <i class="bi bi-chat-quote me-2"></i>Admin Remarks
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="alert alert-warning" role="alert">
            <i class="bi bi-exclamation-triangle me-2"></i>
            <strong>Important Notice:</strong> The following remarks are from the water quality administrator regarding your test results.
          </div>
          
          <div class="remarks-container">
            <div class="remarks-header">
              <h6 class="text-muted mb-3">
                <i class="bi bi-person-check me-2"></i>Administrator Feedback
              </h6>
            </div>
            
            <div class="remarks-content">
              <div class="card border-0" style="background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);">
                <div class="card-body p-4">
                  <div class="d-flex align-items-start">
                    <div class="flex-shrink-0 me-3">
                      <div class="avatar bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                        <i class="bi bi-person-fill"></i>
                      </div>
                    </div>
                    <div class="flex-grow-1">
                      <div class="remarks-text">
                        <p class="mb-0 fw-medium text-dark" style="font-size: 1.1rem; line-height: 1.6;">
                          <?= htmlspecialchars($latest_water_quality['admin_remarks']) ?>
                        </p>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            
            <div class="remarks-footer mt-4">
              <div class="row">
                <div class="col-md-6">
                  <small class="text-muted">
                    <i class="bi bi-calendar-check me-1"></i>
                    Verified: <?= date('M j, Y \a\t g:i A', strtotime($latest_water_quality['verified_at'] ?? $latest_water_quality['recorded_at'])) ?>
                  </small>
                </div>
                <div class="col-md-6 text-md-end">
                  <small class="text-muted">
                    <i class="bi bi-shield-check me-1"></i>
                    Admin Verified
                  </small>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
            <i class="bi bi-x-circle me-1"></i>Close
          </button>
          <button type="button" class="btn btn-primary" data-bs-dismiss="modal">
            <i class="bi bi-check-circle me-1"></i>Understood
          </button>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <?= getClientSideProtectionScript() ?>
  <script>
    // Sidebar toggle functionality
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const mainContent = document.querySelector('.main-content');
    const overlay = document.getElementById('overlay');

    // Initialize sidebar state
    function initSidebar() {
      const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';

      if (window.innerWidth >= 992) {
        // Desktop view
        if (isCollapsed) {
          sidebar.classList.add('collapsed');
          mainContent.classList.add('sidebar-collapsed');
        } else {
          sidebar.classList.remove('collapsed');
          mainContent.classList.remove('sidebar-collapsed');
        }
        // Always show sidebar on desktop
        sidebar.classList.remove('show');
        overlay.classList.remove('show');
      } else {
        // Mobile view - always start with sidebar hidden
        sidebar.classList.remove('show');
        sidebar.classList.remove('collapsed');
        mainContent.classList.remove('sidebar-collapsed');
        overlay.classList.remove('show');
      }
    }

    // Toggle sidebar
    sidebarToggle.addEventListener('click', function() {
      if (window.innerWidth >= 992) {
        // Desktop: toggle collapsed state
        const willBeCollapsed = !sidebar.classList.contains('collapsed');
        sidebar.classList.toggle('collapsed');
        mainContent.classList.toggle('sidebar-collapsed');
        localStorage.setItem('sidebarCollapsed', willBeCollapsed);
      } else {
        // Mobile: toggle show/hide
        sidebar.classList.toggle('show');
        overlay.classList.toggle('show');
      }
    });

    // Close sidebar when clicking on overlay (mobile)
    overlay.addEventListener('click', function() {
      sidebar.classList.remove('show');
      overlay.classList.remove('show');
    });

    // Close sidebar when clicking on a link (mobile)
    document.querySelectorAll('.sidebar-link').forEach(link => {
      link.addEventListener('click', function() {
        if (window.innerWidth < 992) {
          sidebar.classList.remove('show');
          overlay.classList.remove('show');
        }
      });
    });

    // Initialize sidebar on page load
    document.addEventListener('DOMContentLoaded', initSidebar);

    // Handle window resize
    window.addEventListener('resize', function() {
      initSidebar();

      // If resizing to desktop, ensure sidebar is visible
      if (window.innerWidth >= 992) {
        sidebar.classList.remove('show');
        overlay.classList.remove('show');
      }
    });

    // View request modal
    document.getElementById('viewRequestModal').addEventListener('show.bs.modal', function(event) {
      const button = event.relatedTarget;
      const request = JSON.parse(button.getAttribute('data-request'));
      const modalBody = this.querySelector('.modal-body');

      modalBody.innerHTML = `
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3"><strong>Service Type:</strong> ${request.service_type}</div>
                    <div class="mb-3"><strong>Location:</strong> ${request.location_name}</div>
                    <div class="mb-3"><strong>Preferred Date:</strong> ${new Date(request.preferred_date).toLocaleDateString()}</div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3"><strong>Status:</strong> <span class="status-badge status-${request.status}">${request.status.charAt(0).toUpperCase() + request.status.slice(1)}</span></div>
                    <div class="mb-3"><strong>Assigned Worker:</strong> ${request.assigned_worker || 'Not assigned yet'}</div>
                    <div class="mb-3"><strong>Urgency Level:</strong> ${request.urgency_level}</div>
                    <div class="mb-3"><strong>Created:</strong> ${new Date(request.created_at).toLocaleString()}</div>
                </div>
            </div>
            <div class="mb-3">
                <strong>Description:</strong><br>
                <p class="mt-2">${request.description}</p>
            </div>
            <div class="mb-3">
                <strong>Contact Number:</strong> ${request.contact_number}
            </div>
        `;
    });


    // Timeframe buttons
    document.querySelectorAll('[data-timeframe]').forEach(button => {
      button.addEventListener('click', function() {
        // Remove active class from all buttons
        document.querySelectorAll('[data-timeframe]').forEach(btn => {
          btn.classList.remove('active');
        });

        // Add active class to clicked button
        this.classList.add('active');

        // Update charts based on timeframe
        const timeframe = this.getAttribute('data-timeframe');
        updateCharts(timeframe);
      });
    });

    // Refresh readings button
    document.getElementById('refreshReadings').addEventListener('click', function() {
      this.disabled = true;
      this.innerHTML = '<i class="bi bi-arrow-clockwise"></i> Refreshing...';

      // Simulate API call
      setTimeout(() => {
        updateReadings();
        this.disabled = false;
        this.innerHTML = '<i class="bi bi-arrow-clockwise"></i> Refresh';
      }, 1500);
    });

    // Modal form submissions
    document.getElementById('submitAppointment').addEventListener('click', function() {
      // Validate and submit appointment form
      const form = document.getElementById('appointmentForm');
      if (form.checkValidity()) {
        // Simulate form submission
        this.disabled = true;
        this.innerHTML = 'Scheduling...';

        setTimeout(() => {
          alert('Appointment scheduled successfully!');
          bootstrap.Modal.getInstance(document.getElementById('scheduleAppointmentModal')).hide();
          this.disabled = false;
          this.innerHTML = 'Schedule Appointment';
        }, 1000);
      } else {
        form.reportValidity();
      }
    });

    // Form validation and submission is now handled by PHP POST processing

    // Data export buttons
    document.getElementById('exportCSV').addEventListener('click', function() {
      alert('CSV export functionality would be implemented here');
    });

    document.getElementById('exportPDF').addEventListener('click', function() {
      alert('PDF export functionality would be implemented here');
    });

    document.getElementById('generateReport').addEventListener('click', function() {
      alert('Report generation functionality would be implemented here');
    });


    // Initialize charts
    function initializeCharts() {
      // TDS Chart with real data
      const tdsCtx = document.getElementById('tdsChart').getContext('2d');
      const tdsChart = new Chart(tdsCtx, {
        type: 'line',
        data: {
          labels: chartLabels.length > 0 ? chartLabels : ['No Data'],
          datasets: [{
            label: 'TDS (ppm)',
            data: tdsData.length > 0 ? tdsData : [0],
            borderColor: '#3b82f6',
            backgroundColor: 'rgba(59, 130, 246, 0.1)',
            borderWidth: 2,
            fill: true,
            tension: 0.4
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: {
              display: false
            },
            tooltip: {
              callbacks: {
                label: function(context) {
                  return 'TDS: ' + context.parsed.y.toFixed(2) + ' ppm';
                }
              }
            }
          },
          scales: {
            y: {
              beginAtZero: false,
              title: {
                display: true,
                text: 'TDS (ppm)'
              }
            }
          }
        }
      });

      // Turbidity Chart with real data
      const turbidityCtx = document.getElementById('turbidityChart').getContext('2d');
      const turbidityChart = new Chart(turbidityCtx, {
        type: 'line',
        data: {
          labels: chartLabels.length > 0 ? chartLabels : ['No Data'],
          datasets: [{
            label: 'Turbidity (NTU)',
            data: turbidityData.length > 0 ? turbidityData : [0],
            borderColor: '#f59e0b',
            backgroundColor: 'rgba(245, 158, 11, 0.1)',
            borderWidth: 2,
            fill: true,
            tension: 0.4
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: {
              display: false
            },
            tooltip: {
              callbacks: {
                label: function(context) {
                  return 'Turbidity: ' + context.parsed.y.toFixed(2) + ' NTU';
                }
              }
            }
          },
          scales: {
            y: {
              beginAtZero: true,
              title: {
                display: true,
                text: 'Turbidity (NTU)'
              }
            }
          }
        }
      });

      return {
        tdsChart,
        turbidityChart
      };
    }

    // Update readings with random data for demo
    function updateReadings() {
      // Generate random values within acceptable ranges
      const newTds = Math.floor(Math.random() * 100) + 200; // 200-300 ppm
      const newTurbidity = (Math.random() * 0.5 + 0.5).toFixed(1); // 0.5-1.0 NTU

      // Update display values
      document.getElementById('currentTds').textContent = newTds;
      document.getElementById('currentTurbidity').textContent = newTurbidity;
      document.getElementById('paramTds').textContent = newTds;
      document.getElementById('paramTurbidity').textContent = newTurbidity;
      document.getElementById('tdsCurrentValue').textContent = newTds + ' ppm';
      document.getElementById('turbidityCurrentValue').textContent = newTurbidity + ' NTU';

      // Update status texts
      const tdsStatus = newTds < 250 ? 'Excellent Quality' : newTds < 300 ? 'Good Quality' : 'Fair Quality';
      const turbidityStatus = newTurbidity < 0.5 ? 'Clear' : newTurbidity < 1.0 ? 'Slightly Cloudy' : 'Cloudy';

      document.getElementById('tdsStatusText').textContent = tdsStatus;
      document.getElementById('turbidityStatusText').textContent = turbidityStatus;
      document.getElementById('tdsStatusBadge').textContent = tdsStatus;
      document.getElementById('turbidityStatusBadge').textContent = turbidityStatus;

      // Update parameter status badges
      document.getElementById('paramTdsStatus').textContent = newTds < 250 ? 'Excellent' : newTds < 300 ? 'Good' : 'Fair';
      document.getElementById('paramTdsStatus').className = newTds < 250 ? 'parameter-status status-safe' :
        newTds < 300 ? 'parameter-status status-info' :
        'parameter-status status-warning';

      document.getElementById('paramTurbidityStatus').textContent = newTurbidity < 0.5 ? 'Excellent' :
        newTurbidity < 1.0 ? 'Good' : 'Fair';
      document.getElementById('paramTurbidityStatus').className = newTurbidity < 0.5 ? 'parameter-status status-safe' :
        newTurbidity < 1.0 ? 'parameter-status status-info' :
        'parameter-status status-warning';

      // Update last updated time
      document.getElementById('lastUpdated').textContent = 'Now';
      document.getElementById('lastReadingTime').textContent = 'Just now';

      // Update overall quality status if needed
      updateQualityStatus(newTds, newTurbidity);
    }

    // Update overall water quality status
    function updateQualityStatus(tds, turbidity) {
      let qualityStatus, qualityTitle, qualityDescription, qualityClass;

      if (tds < 300 && turbidity < 1.0) {
        qualityStatus = 'Excellent';
        qualityTitle = 'Water Quality: Excellent';
        qualityDescription = 'Your water is safe for drinking and all household uses';
        qualityClass = 'safe';
      } else if (tds < 500 && turbidity < 5.0) {
        qualityStatus = 'Good';
        qualityTitle = 'Water Quality: Good';
        qualityDescription = 'Your water is generally safe but may need filtration for drinking';
        qualityClass = 'warning';
      } else {
        qualityStatus = 'Poor';
        qualityTitle = 'Water Quality: Poor';
        qualityDescription = 'Your water may not be safe for drinking without treatment';
        qualityClass = 'danger';
      }

      // Update banner
      const banner = document.getElementById('qualityBanner');
      banner.className = `quality-banner ${qualityClass}`;
      document.getElementById('qualityStatusTitle').textContent = qualityTitle;
      document.getElementById('qualityStatusDescription').textContent = qualityDescription;

      // Update quality indicator
      const indicator = document.getElementById('qualityIndicator');
      indicator.className = `quality-indicator ${qualityClass}`;
      document.getElementById('qualitySummaryTitle').textContent = `Water is ${qualityStatus} Quality`;

      if (qualityStatus === 'Excellent') {
        document.getElementById('qualitySummaryText').textContent = 'All parameters are within acceptable limits for drinking water';
        indicator.querySelector('.quality-icon').innerHTML = '<i class="bi bi-check-circle"></i>';
        indicator.querySelector('.quality-icon').className = 'quality-icon text-success';
      } else if (qualityStatus === 'Good') {
        document.getElementById('qualitySummaryText').textContent = 'Some parameters are slightly elevated. Consider filtration for drinking.';
        indicator.querySelector('.quality-icon').innerHTML = '<i class="bi bi-exclamation-triangle"></i>';
        indicator.querySelector('.quality-icon').className = 'quality-icon text-warning';
      } else {
        document.getElementById('qualitySummaryText').textContent = 'Water quality parameters exceed recommended limits. Avoid drinking without treatment.';
        indicator.querySelector('.quality-icon').innerHTML = '<i class="bi bi-x-circle"></i>';
        indicator.querySelector('.quality-icon').className = 'quality-icon text-danger';
      }
    }



    async function loadWaterQualityData() {
      try {
        const response = await fetch('api/client_water_quality_data.php?action=get_latest_reading');
        const result = await response.json();
        
        if (result.success && result.data) {
          updateWaterQualityDisplay(result.data);
        } else {
          showNoDataState();
        }
      } catch (error) {
        console.error('Error loading water quality data:', error);
        showErrorState();
      }
    }

    function updateWaterQualityDisplay(data) {
      const classification = data.classification;
      
      // Update banner
      const banner = document.getElementById('qualityBanner');
      const bannerIcon = document.getElementById('qualityBannerIcon');
      const statusTitle = document.getElementById('qualityStatusTitle');
      const statusDescription = document.getElementById('qualityStatusDescription');
      const lastUpdateTime = document.getElementById('lastUpdateTime');
      
      // Update banner colors and icons
      banner.className = `quality-banner ${classification.color}`;
      bannerIcon.className = `quality-banner-icon text-${classification.color}`;
      bannerIcon.innerHTML = `<i class="bi bi-${classification.icon}"></i>`;
      
      statusTitle.textContent = `Water Quality: ${classification.status}`;
      statusDescription.textContent = classification.description;
      lastUpdateTime.textContent = `Last updated: ${formatDateTime(data.recorded_at)}`;
      
      // Update statistics cards
      document.getElementById('currentTds').textContent = data.tds_value.toFixed(0);
      document.getElementById('currentTurbidity').textContent = data.turbidity_value.toFixed(1);
      document.getElementById('tdsStatusText').textContent = data.tds_status;
      document.getElementById('turbidityStatusText').textContent = data.turbidity_status;
      document.getElementById('lastUpdated').textContent = 'Now';
      
      // Update quality indicator
      const qualityIndicator = document.getElementById('qualityIndicator');
      const qualitySummaryTitle = document.getElementById('qualitySummaryTitle');
      const qualitySummaryText = document.getElementById('qualitySummaryText');
      
      qualityIndicator.className = `quality-indicator ${classification.color}`;
      qualitySummaryTitle.textContent = classification.status === 'Excellent' ? 'Water is Safe to Drink' : 
                                       classification.status === 'Good' ? 'Water is Usable' : 'Water Quality Issues Detected';
      qualitySummaryText.textContent = classification.description;
      
      // Update parameter cards
      document.getElementById('paramTds').textContent = data.tds_value.toFixed(0);
      document.getElementById('paramTurbidity').textContent = data.turbidity_value.toFixed(1);
      document.getElementById('paramTdsStatus').textContent = data.tds_status;
      document.getElementById('paramTurbidityStatus').textContent = data.turbidity_status;
      
      // Update chart current values
      document.getElementById('tdsCurrentValue').textContent = `${data.tds_value.toFixed(0)} ppm`;
      document.getElementById('turbidityCurrentValue').textContent = `${data.turbidity_value.toFixed(1)} NTU`;
      document.getElementById('tdsStatusBadge').textContent = data.tds_status;
      document.getElementById('turbidityStatusBadge').textContent = data.turbidity_status;
      
      // Load chart data
      loadChartData(7);
    }

    function showNoDataState() {
      const statusTitle = document.getElementById('qualityStatusTitle');
      const statusDescription = document.getElementById('qualityStatusDescription');
      const lastUpdateTime = document.getElementById('lastUpdateTime');
      
      statusTitle.textContent = 'Water Quality: No Data';
      statusDescription.textContent = 'No water quality readings available yet. Contact your field worker for testing.';
      lastUpdateTime.textContent = 'No recent readings';
      
      // Update statistics with placeholder
      document.getElementById('currentTds').textContent = 'N/A';
      document.getElementById('currentTurbidity').textContent = 'N/A';
      document.getElementById('tdsStatusText').textContent = 'No data';
      document.getElementById('turbidityStatusText').textContent = 'No data';
    }

    function showErrorState() {
      const statusTitle = document.getElementById('qualityStatusTitle');
      const statusDescription = document.getElementById('qualityStatusDescription');
      const lastUpdateTime = document.getElementById('lastUpdateTime');
      
      statusTitle.textContent = 'Water Quality: Error';
      statusDescription.textContent = 'Unable to load water quality data. Please try again later.';
      lastUpdateTime.textContent = 'Connection error';
    }

    async function loadChartData(days = 7) {
      try {
        const response = await fetch(`api/client_water_quality_data.php?action=get_chart_data&days=${days}`);
        const result = await response.json();
        
        if (result.success) {
          updateCharts(result.data);
        }
      } catch (error) {
        console.error('Error loading chart data:', error);
      }
    }

    function updateCharts(chartData) {
      if (!chartData || chartData.labels.length === 0) {
        return;
      }
      
      // Update TDS Chart
      if (tdsChart) {
        tdsChart.destroy();
      }
      const tdsCtx = document.getElementById('tdsChart').getContext('2d');
      tdsChart = new Chart(tdsCtx, {
        type: 'line',
        data: {
          labels: chartData.labels,
          datasets: [{
            label: 'TDS (ppm)',
            data: chartData.tds,
            borderColor: '#10b981',
            backgroundColor: 'rgba(16, 185, 129, 0.1)',
            tension: 0.4,
            fill: true
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          scales: {
            y: {
              beginAtZero: true,
              title: {
                display: true,
                text: 'TDS (ppm)'
              }
            }
          },
          plugins: {
            legend: {
              display: false
            }
          }
        }
      });
      
      // Update Turbidity Chart
      if (turbidityChart) {
        turbidityChart.destroy();
      }
      const turbidityCtx = document.getElementById('turbidityChart').getContext('2d');
      turbidityChart = new Chart(turbidityCtx, {
        type: 'line',
        data: {
          labels: chartData.labels,
          datasets: [{
            label: 'Turbidity (NTU)',
            data: chartData.turbidity,
            borderColor: '#f59e0b',
            backgroundColor: 'rgba(245, 158, 11, 0.1)',
            tension: 0.4,
            fill: true
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          scales: {
            y: {
              beginAtZero: true,
              title: {
                display: true,
                text: 'Turbidity (NTU)'
              }
            }
          },
          plugins: {
            legend: {
              display: false
            }
          }
        }
      });
      
      // Update Quality Overview Chart
      if (qualityOverviewChart) {
        qualityOverviewChart.destroy();
      }
      const overviewCtx = document.getElementById('qualityOverviewChart').getContext('2d');
      qualityOverviewChart = new Chart(overviewCtx, {
        type: 'line',
        data: {
          labels: chartData.labels,
          datasets: [
            {
              label: 'TDS (ppm)',
              data: chartData.tds,
              borderColor: '#10b981',
              backgroundColor: 'rgba(16, 185, 129, 0.1)',
              yAxisID: 'y'
            },
            {
              label: 'Turbidity (NTU)',
              data: chartData.turbidity,
              borderColor: '#f59e0b',
              backgroundColor: 'rgba(245, 158, 11, 0.1)',
              yAxisID: 'y1'
            }
          ]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          interaction: {
            mode: 'index',
            intersect: false,
          },
          scales: {
            x: {
              display: true,
              title: {
                display: true,
                text: 'Date'
              }
            },
            y: {
              type: 'linear',
              display: true,
              position: 'left',
              title: {
                display: true,
                text: 'TDS (ppm)'
              }
            },
            y1: {
              type: 'linear',
              display: true,
              position: 'right',
              title: {
                display: true,
                text: 'Turbidity (NTU)'
              },
              grid: {
                drawOnChartArea: false,
              },
            }
          }
        }
      });
    }

    function formatDateTime(dateString) {
      const date = new Date(dateString);
      return date.toLocaleString('en-US', {
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
      });
    }

    // Initialize the dashboard
    document.addEventListener('DOMContentLoaded', function() {
      // Show SweetAlert for success messages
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
      
      // Initialize water quality data
      loadWaterQualityData();
      
      // Set up refresh button
      const refreshBtn = document.getElementById('refreshReadings');
      if (refreshBtn) {
        refreshBtn.addEventListener('click', loadWaterQualityData);
      }
      
      // Set up chart timeframe buttons
      document.querySelectorAll('[data-days]').forEach(btn => {
        btn.addEventListener('click', function() {
          document.querySelectorAll('[data-days]').forEach(b => b.classList.remove('active'));
          this.classList.add('active');
          loadChartData(parseInt(this.dataset.days));
        });
      });

      // Set up live updates if toggle is on
      const liveUpdateToggle = document.getElementById('liveUpdateToggle');
      let updateInterval;

      function startLiveUpdates() {
        updateInterval = setInterval(updateReadings, 30000); // Update every 30 seconds
      }

      function stopLiveUpdates() {
        clearInterval(updateInterval);
      }

      liveUpdateToggle.addEventListener('change', function() {
        if (this.checked) {
          startLiveUpdates();
        } else {
          stopLiveUpdates();
        }
      });

      // Start live updates initially
      if (liveUpdateToggle.checked) {
        startLiveUpdates();
      }

      // Set current date for appointment and concern forms
      const today = new Date().toISOString().split('T')[0];
      document.getElementById('appointmentDate').min = today;
      document.getElementById('firstNoticed').max = today;

      // Set default appointment date to tomorrow
      const tomorrow = new Date();
      tomorrow.setDate(tomorrow.getDate() + 1);
      document.getElementById('appointmentDate').value = tomorrow.toISOString().split('T')[0];

      // Set default first noticed date to today
      document.getElementById('firstNoticed').value = today;
    });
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