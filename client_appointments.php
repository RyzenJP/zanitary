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
    $appointment_date = $_POST['scheduled_date'] ?? '';
    $appointment_time = $_POST['scheduled_time'] ?? '';
    $reason = $_POST['reason'] ?? '';
    $purok = $_POST['purok'] ?? '';
    $barangay = $_POST['barangay'] ?? '';

    // Validate required fields
    if (empty($appointment_date) || empty($appointment_time) || empty($reason) || empty($barangay)) {
      $_SESSION['error_message'] = 'All required fields must be filled.';
      header('Location: client_appointments.php');
      exit;
    }

    // Validate date is in the future
    $today = date('Y-m-d');
    if ($appointment_date <= $today) {
      $_SESSION['error_message'] = 'Appointment date must be in the future.';
      header('Location: client_appointments.php');
      exit;
    }

    // Validate it's a weekday (Monday = 1, Sunday = 7)
    $dayOfWeek = date('N', strtotime($appointment_date));
    if ($dayOfWeek >= 6) {
      $_SESSION['error_message'] = 'Appointments can only be scheduled on weekdays (Monday-Friday).';
      header('Location: client_appointments.php');
      exit;
    }

    // Validate time is within office hours (8:30 AM - 4:30 PM)
    $appointment_time_obj = new DateTime($appointment_time);
    $start_time = new DateTime('08:30:00');
    $end_time = new DateTime('16:30:00');

    if ($appointment_time_obj < $start_time || $appointment_time_obj > $end_time) {
      $_SESSION['error_message'] = 'Appointments must be between 8:30 AM and 4:30 PM.';
      header('Location: client_appointments.php');
      exit;
    }

    // Check for existing appointments on the same date and time
    $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM appointments WHERE appointment_date = ? AND appointment_time = ? AND status IN ('pending', 'approved', 'rescheduled')");
    $check_stmt->bind_param("ss", $appointment_date, $appointment_time);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    $existing_count = $check_result->fetch_assoc()['count'];
    $check_stmt->close();

    if ($existing_count > 0) {
      $_SESSION['error_message'] = 'This time slot is already booked. Please select a different time.';
      header('Location: client_appointments.php');
      exit;
    }

    // Check if client already has an appointment on the same date
    $client_check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM appointments WHERE client_id = ? AND appointment_date = ? AND status IN ('pending', 'approved', 'rescheduled')");
    $client_check_stmt->bind_param("is", $client_id, $appointment_date);
    $client_check_stmt->execute();
    $client_check_result = $client_check_stmt->get_result();
    $client_existing_count = $client_check_result->fetch_assoc()['count'];
    $client_check_stmt->close();

    if ($client_existing_count > 0) {
      $_SESSION['error_message'] = 'The appointment Scheduled date already has an existing appointment. Please choose a different date.';
      header('Location: client_appointments.php');
      exit;
    }

    // Auto-approve appointment if no conflicts (instant confirmation)
    $auto_approved_status = 'approved';
    
    // Insert the appointment with auto-approval
    $insert_sql = "INSERT INTO appointments (client_id, appointment_date, appointment_time, reason, purok, location_id, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
    $insert_stmt = $conn->prepare($insert_sql);

    // Get location_id from barangay name
    $location_stmt = $conn->prepare("SELECT location_id FROM location WHERE location_name = ?");
    $location_stmt->bind_param("s", $barangay);
    $location_stmt->execute();
    $location_result = $location_stmt->get_result();
    $location_id = 1; // Default fallback
    if ($location_result->num_rows > 0) {
      $location_id = $location_result->fetch_assoc()['location_id'];
    }
    $location_stmt->close();

    $insert_stmt->bind_param("isssssi", $client_id, $appointment_date, $appointment_time, $reason, $purok, $location_id, $auto_approved_status);

    if ($insert_stmt->execute()) {
      $appointment_id = $conn->insert_id();

      // Create admin notification (if notifications table exists)
      try {
        $notification_sql = "INSERT INTO notifications (user_id, type, title, message, related_id, related_type, created_at) VALUES (1, 'appointment', 'New Appointment Auto-Approved', ?, ?, 'appointment', NOW())";
        $notification_message = "Auto-approved appointment from client #$client_id for " . date('M d, Y', strtotime($appointment_date)) . " at " . date('h:i A', strtotime($appointment_time)) . " - Reason: $reason";
        $notification_stmt = $conn->prepare($notification_sql);
        $notification_stmt->bind_param("si", $notification_message, $appointment_id);
        $notification_stmt->execute();
      } catch (Exception $e) {
        // Notifications table might not exist, continue without notification
      }

      $_SESSION['success_message'] = 'Appointment confirmed! Your appointment on ' . date('F j, Y', strtotime($appointment_date)) . ' at ' . date('g:i A', strtotime($appointment_time)) . ' has been automatically approved.';
    } else {
      $_SESSION['error_message'] = 'Failed to schedule appointment. Please try again.';
    }

    header('Location: client_appointments.php');
    exit;
  }

  if ($_POST['action'] === 'cancel_appointment') {
    $appointment_id = $_POST['appointment_id'];
    $cancellation_reason = trim($_POST['cancellation_reason'] ?? '');

    // Validate cancellation reason
    if (empty($cancellation_reason)) {
      $_SESSION['error_message'] = 'Please provide a reason for cancellation.';
      header('Location: client_appointments.php');
      exit;
    }

    // Get appointment details for admin notification
    $appointment_query = "SELECT a.appointment_date, a.appointment_time, a.reason, c.name as client_name, c.email as client_email 
                         FROM appointments a 
                         JOIN clients c ON a.client_id = c.client_id 
                         WHERE a.appointment_id = ? AND a.client_id = ?";
    $appointment_stmt = $conn->prepare($appointment_query);
    $appointment_stmt->bind_param("ii", $appointment_id, $client_id);
    $appointment_stmt->execute();
    $appointment_details = $appointment_stmt->get_result()->fetch_assoc();
    $appointment_stmt->close();

    if ($appointment_details) {
      // Update appointment status
      $update_stmt = $conn->prepare("UPDATE appointments SET status = 'cancelled', cancellation_reason = ?, updated_at = NOW() WHERE appointment_id = ? AND client_id = ?");
      $update_stmt->bind_param("sii", $cancellation_reason, $appointment_id, $client_id);

      if ($update_stmt->execute()) {
        // Create admin notification about cancellation
        try {
          $notification_sql = "INSERT INTO notifications (user_id, type, title, message, related_id, related_type, created_at) VALUES (1, 'appointment', 'Appointment Cancelled by Client', ?, ?, 'appointment', NOW())";
          $notification_message = "Appointment #$appointment_id cancelled by " . $appointment_details['client_name'] . " (" . $appointment_details['client_email'] . ") for " . date('M d, Y', strtotime($appointment_details['appointment_date'])) . " at " . date('h:i A', strtotime($appointment_details['appointment_time'])) . " - Cancellation Reason: $cancellation_reason";
          $notification_stmt = $conn->prepare($notification_sql);
          $notification_stmt->bind_param("si", $notification_message, $appointment_id);
          $notification_stmt->execute();
        } catch (Exception $e) {
          // Notifications table might not exist, continue without notification
        }

        $_SESSION['success_message'] = 'Appointment cancelled successfully. Admin has been notified with your cancellation reason.';
      } else {
        $_SESSION['error_message'] = 'Failed to cancel appointment. Please try again.';
      }
    } else {
      $_SESSION['error_message'] = 'Appointment not found or you do not have permission to cancel it.';
    }

    header('Location: client_appointments.php');
    exit;
  }

  if ($_POST['action'] === 'confirm_reschedule') {
    $appointment_id = $_POST['appointment_id'];

    // Update appointment status to confirmed
    $update_stmt = $conn->prepare("UPDATE appointments SET status = 'approved' WHERE appointment_id = ? AND client_id = ?");
    $update_stmt->bind_param("ii", $appointment_id, $client_id);

    if ($update_stmt->execute()) {
      $_SESSION['success_message'] = 'Rescheduled appointment confirmed successfully!';

      // Create admin notification about confirmation
      try {
        $notification_sql = "INSERT INTO notifications (user_id, type, title, message, related_id, related_type, created_at) VALUES (1, 'appointment', 'Appointment Confirmed', ?, ?, 'appointment', NOW())";
        $notification_message = "Client #$client_id has confirmed the rescheduled appointment #$appointment_id";
        $notification_stmt = $conn->prepare($notification_sql);
        $notification_stmt->bind_param("si", $notification_message, $appointment_id);
        $notification_stmt->execute();
      } catch (Exception $e) {
        // Notifications table might not exist, continue without notification
      }
    } else {
      $_SESSION['error_message'] = 'Failed to confirm rescheduled appointment. Please try again.';
    }

    header('Location: client_appointments.php');
    exit;
  }
}

// Fetch data
$clientProfile = $conn->query("SELECT * FROM clients WHERE client_id = $client_id")->fetch_assoc();
$allAppointments = $conn->query("SELECT a.appointment_id, a.client_id, a.appointment_date, a.appointment_time, a.status, a.reason, a.reason_details, a.cancellation_reason, a.created_at, a.updated_at, l.location_name as barangay FROM appointments a LEFT JOIN location l ON a.location_id = l.location_id WHERE a.client_id = $client_id ORDER BY 
  CASE 
    WHEN a.status = 'pending' THEN 1
    WHEN a.status = 'approved' THEN 2
    WHEN a.status = 'in-progress' THEN 3
    WHEN a.status = 'rescheduled' THEN 4
    WHEN a.status = 'rejected' THEN 5
    WHEN a.status = 'cancelled' THEN 6
    WHEN a.status = 'completed' THEN 7
    ELSE 8
  END, 
  a.created_at DESC")->fetch_all(MYSQLI_ASSOC);
$locations = $conn->query("SELECT * FROM location")->fetch_all(MYSQLI_ASSOC);

// Check for unread notifications
$unreadNotifications = 0;
try {
  $notification_query = "SELECT COUNT(*) as count FROM notifications WHERE user_id = $client_id AND is_read = 0 AND type = 'appointment'";
  $notification_result = $conn->query($notification_query);
  if ($notification_result) {
    $unreadNotifications = $notification_result->fetch_assoc()['count'];
  }
} catch (Exception $e) {
  // Notifications table might not exist, continue without notifications
}

// Check for recent appointment status changes (last 24 hours)
$recentUpdates = [];
try {
  $recent_query = "SELECT a.appointment_id, a.status, a.reason_details, a.updated_at 
                     FROM appointments a 
                     WHERE a.client_id = $client_id 
                     AND a.updated_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
                     AND a.status IN ('approved', 'rejected', 'rescheduled', 'in-progress', 'completed')
                     ORDER BY a.updated_at DESC";
  $recent_result = $conn->query($recent_query);
  if ($recent_result) {
    while ($row = $recent_result->fetch_assoc()) {
      $recentUpdates[] = $row;
    }
  }
} catch (Exception $e) {
  // Continue without recent updates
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
  <style>
    body {
      font-family: 'Inter', sans-serif;
      background-color: #f8fafc;
      padding-top: 76px;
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
      border: 2px solid transparent;
      transition: all 0.3s ease;
    }

    .status-badge:hover {
      transform: translateY(-1px);
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
    }

    .status-pending {
      background-color: #fef3c7 !important;
      color: #92400e !important;
      border-color: #f59e0b !important;
    }

    .status-approved {
      background-color: #d1fae5 !important;
      color: #065f46 !important;
      border-color: #10b981 !important;
    }

    .status-confirmed {
      background-color: #dbeafe !important;
      color: #1e40af !important;
      border-color: #3b82f6 !important;
    }

    .status-in-progress {
      background-color: #e0e7ff !important;
      /* Indigo background */
      color: #3730a3 !important;
      /* Dark indigo text */
      border-color: #6366f1 !important;
      /* Indigo border */
    }


    .status-completed {
      background-color: #dcfce7 !important;
      color: #166534 !important;
      border-color: #22c55e !important;
    }

    .status-rejected {
      background-color: #fee2e2 !important;
      color: #991b1b !important;
      border-color: #ef4444 !important;
    }

    .status-rescheduled {
      background-color: #f3e8ff !important;
      color: #7c3aed !important;
      border-color: #a855f7 !important;
    }

    .status-cancelled {
      background-color: #f3f4f6 !important;
      color: #374151 !important;
      border-color: #6b7280 !important;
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

    .overlay {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background-color: rgba(0, 0, 0, 0.5);
      z-index: 1040;
      display: none;
    }

    .overlay.show {
      display: block;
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
    }

    /* Bubble animation inside header */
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

    /* Modern Calendar Styling */
    #appointment-calendar {
      width: 100%;
      font-family: 'Inter', sans-serif;
    }

    .flatpickr-calendar.inline {
      width: 100%;
      max-width: 100%;
      box-shadow: none !important;
      border: none !important;
    }

    .flatpickr-day {
      border-radius: 8px !important;
      margin: 2px !important;
      position: relative;
    }

    .flatpickr-day.available-day {
      background: #f0fdf4 !important;
      border: 2px solid #10b981 !important;
      position: relative;
    }

    .flatpickr-day.available-day:hover {
      background: #10b981 !important;
      color: white !important;
      border-color: #059669 !important;
      transform: scale(1.05);
      box-shadow: 0 4px 8px rgba(16, 185, 129, 0.3);
    }

    .flatpickr-day.booked-day {
      background: #fee2e2 !important;
      color: #991b1b !important;
      cursor: not-allowed !important;
      border: 2px solid #ef4444 !important;
      position: relative;
    }

    .flatpickr-day.booked-day:hover {
      background: #fecaca !important;
      transform: scale(1.02);
    }

    .flatpickr-day.weekend-day {
      background: #f3f4f6 !important;
      color: #9ca3af !important;
      cursor: not-allowed !important;
      border: 2px solid #d1d5db !important;
      position: relative;
    }

    .flatpickr-day.weekend-day:hover {
      background: #e5e7eb !important;
    }

    .flatpickr-day.selected {
      background: #10b981 !important;
      color: white !important;
      font-weight: 600;
      box-shadow: 0 4px 6px rgba(16, 185, 129, 0.3) !important;
    }

    .flatpickr-day.disabled {
      opacity: 0.5 !important;
    }

    .day-indicator {
      position: absolute;
      bottom: 3px;
      left: 50%;
      transform: translateX(-50%);
      width: 8px;
      height: 8px;
      border-radius: 50%;
      box-shadow: 0 1px 3px rgba(0, 0, 0, 0.2);
    }

    .day-indicator.bg-success {
      background: #10b981 !important;
      box-shadow: 0 0 4px rgba(16, 185, 129, 0.5);
    }

    .day-indicator.bg-danger {
      background: #ef4444 !important;
      box-shadow: 0 0 4px rgba(239, 68, 68, 0.5);
    }

    .day-indicator.bg-secondary {
      background: #6b7280 !important;
      box-shadow: 0 0 4px rgba(107, 114, 128, 0.5);
    }

    /* Time slot dropdown styling */
    #timeSlotSelect {
      border: 2px solid #e5e7eb;
      transition: all 0.3s ease;
    }

    #timeSlotSelect:focus {
      border-color: #10b981;
      box-shadow: 0 0 0 0.2rem rgba(16, 185, 129, 0.25);
    }

    #timeSlotSelect:disabled {
      background-color: #f9fafb;
      opacity: 0.6;
    }

    .flatpickr-months {
      background: linear-gradient(135deg, #10b981 0%, #059669 100%);
      border-radius: 10px 10px 0 0;
    }

    .flatpickr-current-month {
      color: white !important;
    }

    .flatpickr-weekday {
      color: #6b7280 !important;
      font-weight: 600;
    }

    .flatpickr-month .flatpickr-next-month svg,
    .flatpickr-month .flatpickr-prev-month svg {
      fill: white !important;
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
      <div class="page-header">
        <h1 class="mb-2">Appointments Schedule📅</h1>
        <p class="mb-0">View and manage all your scheduled appointments on Sanitary Office.</p>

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

      <!-- Alerts -->
      <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          <i class="bi bi-check-circle-fill me-2"></i>
          <?= htmlspecialchars($_SESSION['success_message']) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['success_message']); ?>
      <?php endif; ?>

      <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <i class="bi bi-exclamation-triangle-fill me-2"></i>
          <?= htmlspecialchars($_SESSION['error_message']) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['error_message']); ?>
      <?php endif; ?>

      <!-- Recent Cancellation Notification -->
      <?php
      $recentCancellations = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE client_id = $client_id AND status = 'cancelled' AND updated_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)")->fetch_assoc()['count'];
      if ($recentCancellations > 0):
      ?>
        <div class="alert alert-info alert-dismissible fade show" role="alert">
          <i class="bi bi-info-circle-fill me-2"></i>
          <strong>Recent Activity:</strong> You have <?= $recentCancellations ?> cancelled appointment(s) in the last 24 hours. Check the details for more information.
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>

      <!-- Appointments Table -->
      <div class="content-card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h2 class="mb-0"><i class="bi bi-calendar-check me-2"></i>Your Appointments</h2>
          <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#scheduleAppointmentModal">
            <i class="bi bi-calendar-plus me-1"></i> Schedule New Appointment
          </button>
        </div>
        <div class="card-body">
          <?php if (!empty($allAppointments)): ?>
            <div class="table-responsive">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>Client ID & Name</th>
                    <th>Schedule</th>
                    <th>Status</th>
                    <th>Reason</th>
                    <th>Created At</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($allAppointments as $appointment): ?>
                    <tr>
                      <td>
                        <strong>#<?= $appointment['client_id'] ?></strong><br>
                        <?= htmlspecialchars($clientProfile['name'] ?? 'N/A') ?>
                      </td>
                      <td>
                        <strong>
                          <?= !empty($appointment['appointment_date'])
                            ? date('M d, Y', strtotime($appointment['appointment_date']))
                            : 'No date' ?>
                        </strong><br>
                        <small class="text-muted">
                          <?= !empty($appointment['appointment_time'])
                            ? date('h:i A', strtotime($appointment['appointment_time']))
                            : 'No time' ?>
                        </small>
                      </td>

                      <td>
                        <?php
                        // Map all appointment statuses to their corresponding CSS classes and display text
                        $statusMapping = [
                          'pending' => [
                            'class' => 'status-pending',
                            'text' => 'Pending'
                          ],
                          'approved' => [
                            'class' => 'status-approved',
                            'text' => 'Approved'
                          ],
                          'confirmed' => [
                            'class' => 'status-confirmed',
                            'text' => 'Confirmed'
                          ],
                          'rejected' => [
                            'class' => 'status-rejected',
                            'text' => 'Rejected'
                          ],
                          'completed' => [
                            'class' => 'status-completed',
                            'text' => 'Completed'
                          ],
                          'in-progress' => [
                            'class' => 'status-in-progress',
                            'text' => 'In Progress'
                          ],
                          // 'in_progress' => [
                          //   'class' => 'status-in-progress',
                          //   'text' => 'In Progress'
                          // ],
                          'rescheduled' => [
                            'class' => 'status-rescheduled',
                            'text' => 'Rescheduled'
                          ],
                          'cancelled' => [
                            'class' => 'status-cancelled',
                            'text' => 'Cancelled'
                          ]
                        ];

                        $status = $appointment['status'];
                        // Handle both 'in-progress' and 'in_progress' formats
                        if ($status === 'in_progress') {
                          $status = 'in-progress';
                        }

                        $statusInfo = $statusMapping[$status] ?? $statusMapping['pending'];
                        $statusClass = $statusInfo['class'];
                        $statusText = $statusInfo['text'];
                        ?>

                        <span class="status-badge <?= $statusClass ?>">
                          <?= $statusText ?>
                        </span>

                        <?php if (in_array($appointment['status'], ['approved', 'rejected', 'rescheduled', 'completed', 'in-progress', 'in_progress']) && !empty($appointment['updated_at']) && $appointment['updated_at'] !== $appointment['created_at']): ?>
                          <!-- Optional: Add update indicator if needed -->
                        <?php endif; ?>

                        <?php if ($appointment['status'] === 'cancelled' && !empty($appointment['cancellation_reason'])): ?>
                          <br><small class="text-danger"><i class="bi bi-exclamation-triangle"></i> Cancelled by you</small>
                        <?php endif; ?>
                      </td>
                      <td><?= htmlspecialchars($appointment['reason']) ?></td>
                      <td><?= date('Y-m-d H:i:s', strtotime($appointment['created_at'])) ?></td>
                      <td>
                        <div class="btn-group">
                          <button class="btn btn-sm btn-outline-primary view-details-btn" data-bs-toggle="modal"
                            data-bs-target="#viewAppointmentModal"
                            data-appointment='<?= json_encode($appointment) ?>'>
                            <i class="bi bi-eye"></i> View Details
                            <?php if (!empty($appointment['reason_details'])): ?>
                              <span class="badge bg-info ms-1" title="Admin Response Available">
                                <i class="bi bi-megaphone"></i>
                              </span>
                            <?php endif; ?>
                          </button>
                          <?php if ($appointment['status'] === 'pending' || $appointment['status'] === 'approved'): ?>
                            <button class="btn btn-sm btn-outline-danger cancel-appointment-btn" data-bs-toggle="modal"
                              data-bs-target="#cancelAppointmentModal"
                              data-id="<?= $appointment['appointment_id'] ?>"
                              data-date="<?= $appointment['appointment_date'] ?>"
                              data-time="<?= $appointment['appointment_time'] ?>">
                              <i class="bi bi-x-circle"></i> Cancel
                            </button>
                          <?php endif; ?>
                          <?php if ($appointment['status'] === 'rescheduled'): ?>
                            <button class="btn btn-sm btn-outline-success" data-bs-toggle="modal"
                              data-bs-target="#confirmRescheduleModal"
                              data-id="<?= $appointment['appointment_id'] ?>">
                              <i class="bi bi-check-circle"></i> Confirm
                            </button>
                          <?php endif; ?>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php else: ?>
            <div class="empty-state">
              <i class="bi bi-calendar-x"></i>
              <p>No appointments scheduled yet.</p>
              <button class="btn btn-primary btn-sm mt-3" data-bs-toggle="modal" data-bs-target="#scheduleAppointmentModal">
                <i class="bi bi-calendar-plus"></i> Schedule Your First Appointment
              </button>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Schedule Appointment Modal - Modern Calendar UI -->
      <div class="modal fade" id="scheduleAppointmentModal" tabindex="-1" aria-labelledby="scheduleAppointmentModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
          <div class="modal-content" style="border-radius: 20px; border: none;">
            <div class="modal-header" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); border-radius: 20px 20px 0 0; padding: 1.5rem;">
              <div>
                <h5 class="modal-title text-white mb-0" id="scheduleAppointmentModalLabel">
                  <i class="bi bi-calendar-plus me-2"></i> Schedule Your Appointment
              </h5>
                <p class="text-white-50 mb-0 mt-1" style="font-size: 0.875rem;">Select an available date and time for your visit</p>
              </div>
              <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="appointmentForm">
              <div class="modal-body" style="padding: 2rem;">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <input type="hidden" name="action" value="schedule_appointment">
                <input type="hidden" id="scheduled_date" name="scheduled_date">
                <input type="hidden" id="scheduled_time" name="scheduled_time">

                <!-- Office Hours Info -->
                <div class="alert" style="background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%); border: 1px solid #3b82f6; border-radius: 12px;">
                  <div class="d-flex align-items-center">
                    <i class="bi bi-clock text-primary" style="font-size: 1.5rem; margin-right: 1rem;"></i>
                    <div>
                      <h6 class="mb-1 text-primary">Office Hours</h6>
                      <p class="mb-0 text-muted">Monday to Friday, 8:30 AM – 4:30 PM</p>
                    </div>
                  </div>
                </div>

                <div class="row">
                  <!-- Calendar Section -->
                  <div class="col-md-7 mb-3">
                    <div class="card border-0" style="background: #f8f9fa; border-radius: 15px;">
                      <div class="card-body">
                        <h6 class="mb-3 text-primary">
                          <i class="bi bi-calendar3 me-2"></i>Select Appointment Date
                        </h6>
                        <div id="appointment-calendar"></div>
                        <div class="mt-3">
                          <small class="text-muted">
                            <span class="badge bg-success me-2">●</span> Available
                            <span class="badge bg-danger ms-3 me-2">●</span> Booked
                            <span class="badge bg-secondary ms-3 me-2">●</span> Weekend
                          </small>
                  </div>
                    </div>
                  </div>
                </div>

                  <!-- Details Section -->
                  <div class="col-md-5 mb-3">
                    <div class="card border-0" style="background: #ffffff; border: 1px solid #e9ecef; border-radius: 15px;">
                      <div class="card-body">
                        <h6 class="mb-3 text-primary">
                          <i class="bi bi-info-circle me-2"></i>Appointment Details
                        </h6>
                        
                        <!-- Selected Date/Time Display - Always Visible -->
                        <div class="mb-3 p-3" style="background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 10px;">
                <div class="row">
                            <div class="col-6">
                              <p class="mb-2"><strong>Selected Date:</strong></p>
                              <span id="displayDate" class="text-muted">Please select a date</span>
                            </div>
                            <div class="col-6">
                              <p class="mb-2"><strong>Selected Time:</strong></p>
                              <span id="displayTime" class="text-muted">Please select a time</span>
                            </div>
                          </div>
                        </div>

                        <!-- Status Indicators -->
                        <div class="mb-3">
                          <h6 class="mb-2 text-primary">Slot Status Indicators:</h6>
                          <div class="d-flex flex-wrap gap-3">
                            <div class="d-flex align-items-center">
                              <span class="badge bg-success me-2" style="width: 12px; height: 12px; border-radius: 50%;"></span>
                              <small>Available</small>
                            </div>
                            <div class="d-flex align-items-center">
                              <span class="badge bg-danger me-2" style="width: 12px; height: 12px; border-radius: 50%;"></span>
                              <small>Booked</small>
                            </div>
                            <div class="d-flex align-items-center">
                              <span class="badge bg-secondary me-2" style="width: 12px; height: 12px; border-radius: 50%;"></span>
                              <small>Weekend</small>
                            </div>
                          </div>
                        </div>

                        <!-- Time Slot Selection -->
                        <div class="mb-3" id="timeSlotSection" style="display: none;">
                          <label for="timeSlotSelect" class="form-label fw-bold">Available Time Slots *</label>
                          <select class="form-select" id="timeSlotSelect" name="timeSlotSelect" required style="border-radius: 10px;">
                            <option value="">Select a time slot</option>
                            <!-- Time slots will be populated here -->
                          </select>
                        </div>

                        <!-- Purok Input -->
                        <div class="mb-3">
                          <label for="purok" class="form-label fw-bold">Purok</label>
                          <input type="text" class="form-control" id="purok" name="purok" style="border-radius: 10px;" 
                                 placeholder="Enter your purok (optional)">
                        </div>

                        <!-- Barangay Selection -->
                        <div class="mb-3">
                          <label for="barangay" class="form-label fw-bold">Barangay *</label>
                          <select class="form-select" id="barangay" name="barangay" required style="border-radius: 10px;">
                      <option value="">Select Barangay</option>
                      <?php foreach ($locations as $location): ?>
                        <option value="<?= htmlspecialchars($location['location_name']) ?>">
                          <?= htmlspecialchars($location['location_name']) ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                </div>

                        <!-- Reason for Appointment -->
                <div class="mb-3">
                          <label for="reason" class="form-label fw-bold">Reason for Appointment *</label>
                          <textarea class="form-control" id="reason" name="reason" rows="4" required style="border-radius: 10px;"
                            placeholder="Please describe the purpose of your visit..."></textarea>
                </div>
              </div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="modal-footer" style="background: #f8f9fa; border-top: 1px solid #e9ecef; padding: 1.5rem;">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="border-radius: 10px;">
                  <i class="bi bi-x-circle me-1"></i>Cancel
                </button>
                <button type="submit" class="btn btn-success" style="border-radius: 10px;" id="scheduleAppointmentBtn">
                  <i class="bi bi-check-circle me-1"></i>Confirm Appointment
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <!-- View Appointment Details Modal -->
      <div class="modal fade" id="viewAppointmentModal" tabindex="-1" aria-labelledby="viewAppointmentModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
          <div class="modal-content">
            <div class="modal-header bg-primary text-white">
              <h5 class="modal-title" id="viewAppointmentModalLabel">
                <i class="bi bi-calendar-check me-2"></i>Appointment Details & Admin Response
              </h5>
              <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="appointmentDetails">
              <!-- Details will be populated by JavaScript -->
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
          </div>
        </div>
      </div>

      <!-- Cancel Appointment Modal -->
      <div class="modal fade" id="cancelAppointmentModal" tabindex="-1" aria-labelledby="cancelAppointmentModalLabel" aria-hidden="true">
        <div class="modal-dialog">
          <div class="modal-content">
            <div class="modal-header bg-danger text-white">
              <h5 class="modal-title" id="cancelAppointmentModalLabel">
                <i class="bi bi-x-circle me-2"></i> Cancel Appointment
              </h5>
              <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
              <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
              <input type="hidden" name="action" value="cancel_appointment">
              <input type="hidden" name="appointment_id" id="cancel_appointment_id">

              <div class="modal-body">
                <div class="alert alert-warning">
                  <i class="bi bi-exclamation-triangle me-2"></i>
                  You are about to cancel your appointment scheduled for
                  <strong id="cancel_appointment_date"></strong> at
                  <strong id="cancel_appointment_time"></strong>
                </div>

                <div class="mb-3">
                  <label for="cancellation_reason" class="form-label">Reason for Cancellation *</label>
                  <textarea class="form-control" id="cancellation_reason" name="cancellation_reason" rows="3"
                    placeholder="Please provide a valid reason for cancellation..." required></textarea>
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

      <!-- Confirm Reschedule Modal -->
      <div class="modal fade" id="confirmRescheduleModal" tabindex="-1" aria-labelledby="confirmRescheduleModalLabel" aria-hidden="true">
        <div class="modal-dialog">
          <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
              <h5 class="modal-title" id="confirmRescheduleModalLabel">
                <i class="bi bi-calendar-week me-2"></i> Confirm Rescheduled Appointment
              </h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
              <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
              <input type="hidden" name="action" value="confirm_reschedule">
              <input type="hidden" name="appointment_id" id="confirm_appointment_id">

              <div class="modal-body">
                <div class="alert alert-info">
                  <i class="bi bi-info-circle me-2"></i>
                  The admin has rescheduled your appointment. Please confirm that the new date and time work for you.
                </div>
                <p>Once confirmed, your appointment status will change to "approved".</p>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Review Later</button>
                <button type="submit" class="btn btn-success">Confirm Reschedule</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Flatpickr CSS and JS -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
  <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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

    // Status mapping functions
    // Status mapping functions
    const statusMapping = {
      'pending': {
        class: 'status-pending',
        text: 'Pending'
      },
      'approved': {
        class: 'status-approved',
        text: 'Approved'
      },
      'confirmed': {
        class: 'status-confirmed',
        text: 'Confirmed'
      },
      'rejected': {
        class: 'status-rejected',
        text: 'Rejected'
      },
      'completed': {
        class: 'status-completed',
        text: 'Completed'
      },
      'in-progress': {
        class: 'status-in-progress',
        text: 'In Progress'
      },
      'rescheduled': {
        class: 'status-rescheduled',
        text: 'Rescheduled'
      },
      'cancelled': {
        class: 'status-cancelled',
        text: 'Cancelled'
      }
    };

    function getStatusClass(status) {
      // Handle both 'in-progress' and 'in_progress' formats
      if (status === 'in_progress') {
        status = 'in-progress';
      }
      const statusInfo = statusMapping[status] || statusMapping['pending'];
      return statusInfo.class;
    }

    function getStatusText(status) {
      // Handle both 'in-progress' and 'in_progress' formats
      if (status === 'in_progress') {
        status = 'in-progress';
      }
      const statusInfo = statusMapping[status] || statusMapping['pending'];
      return statusInfo.text;
    }

    // View appointment details
    document.querySelectorAll('.view-details-btn').forEach(button => {
      button.addEventListener('click', function() {
        const appointment = JSON.parse(this.getAttribute('data-appointment'));

        // Determine the appropriate alert style based on status
        let adminResponseHtml = '';
        if (appointment.reason_details) {
          let alertClass = 'alert-info';
          let icon = 'bi-megaphone';

          if (appointment.status === 'rejected') {
            alertClass = 'alert-danger';
            icon = 'bi-x-circle';
          } else if (appointment.status === 'rescheduled') {
            alertClass = 'alert-warning';
            icon = 'bi-calendar-week';
          } else if (appointment.status === 'approved') {
            alertClass = 'alert-success';
            icon = 'bi-check-circle';
          } else if (appointment.status === 'in-progress') {
            alertClass = 'alert-primary';
            icon = 'bi-play-circle';
          } else if (appointment.status === 'completed') {
            alertClass = 'alert-success';
            icon = 'bi-check-circle-fill';
          }

          adminResponseHtml = `
             <div class="mb-3">
               <strong>Admin Response:</strong><br>
               <div class="alert ${alertClass} p-3">
                 <i class="bi ${icon} me-2"></i>
                 <strong>${getStatusText(appointment.status)}</strong><br>
                 ${appointment.reason_details}
               </div>
             </div>
           `;
        }

        const detailsHtml = `
           <div class="appointment-details">
             <div class="row mb-3">
               <div class="col-md-6">
                 <strong>Appointment ID:</strong><br>
                 #${appointment.appointment_id}
               </div>
               <div class="col-md-6">
                 <strong>Status:</strong><br>
                 <span class="status-badge ${getStatusClass(appointment.status)}">
                   ${getStatusText(appointment.status)}
                 </span>
               </div>
             </div>
             
             <div class="row mb-3">
               <div class="col-md-6">
                 <strong>Date:</strong><br>
                 ${appointment.appointment_date ? new Date(appointment.appointment_date).toLocaleDateString('en-US', { 
                   year: 'numeric', 
                   month: 'long', 
                   day: 'numeric' 
                 }) : 'Not scheduled'}
               </div>
               <div class="col-md-6">
                 <strong>Time:</strong><br>
                 ${appointment.appointment_time ? new Date('2000-01-01T' + appointment.appointment_time).toLocaleTimeString('en-US', {
                   hour: '2-digit',
                   minute: '2-digit',
                   hour12: true
                 }) : 'Not scheduled'}
               </div>
             </div>
             
             <div class="mb-3">
               <strong>Barangay:</strong><br>
               ${appointment.barangay || 'Not specified'}
             </div>
             
             <div class="mb-3">
               <strong>Purpose/Reason:</strong><br>
               <div class="border rounded p-3 bg-light">
                 ${appointment.reason || 'No reason provided'}
               </div>
             </div>
             
             ${adminResponseHtml}
             
                           ${appointment.cancellation_reason ? `
              <div class="mb-3">
                <strong>Cancellation Details:</strong><br>
                <div class="alert alert-danger p-3">
                  <div class="d-flex align-items-start">
                    <i class="bi bi-exclamation-triangle-fill me-2 mt-1"></i>
                    <div>
                      <strong>Cancelled by Client</strong><br>
                      <span class="text-muted">${appointment.cancellation_reason}</span>
                    </div>
                  </div>
                </div>
              </div>
              ` : ''}
             
             <div class="row">
               <div class="col-md-6">
                 <strong>Created:</strong><br>
                 ${new Date(appointment.created_at).toLocaleString()}
               </div>
               ${appointment.updated_at && appointment.updated_at !== appointment.created_at ? `
               <div class="col-md-6">
                 <strong>Last Updated:</strong><br>
                 ${new Date(appointment.updated_at).toLocaleString()}
               </div>
               ` : ''}
             </div>
           </div>
         `;
        document.getElementById('appointmentDetails').innerHTML = detailsHtml;

        // Add pulsing animation for recent admin responses (within last 24 hours)
        if (appointment.reason_details && appointment.updated_at) {
          const updatedTime = new Date(appointment.updated_at);
          const now = new Date();
          const hoursDiff = (now - updatedTime) / (1000 * 60 * 60);

          if (hoursDiff < 24) {
            const alertElement = document.querySelector('#appointmentDetails .alert');
            if (alertElement) {
              alertElement.classList.add('new-response');
            }
          }
        }
      });
    });

    // Cancel appointment modal setup
    document.querySelectorAll('.cancel-appointment-btn').forEach(button => {
      button.addEventListener('click', function() {
        const appointmentId = this.getAttribute('data-id');
        const appointmentDate = this.getAttribute('data-date');
        const appointmentTime = this.getAttribute('data-time');

        document.getElementById('cancel_appointment_id').value = appointmentId;
        document.getElementById('cancel_appointment_date').textContent =
          new Date(appointmentDate).toLocaleDateString('en-US', {
            year: 'numeric',
            month: 'long',
            day: 'numeric'
          });
        document.getElementById('cancel_appointment_time').textContent =
          new Date('2000-01-01T' + appointmentTime).toLocaleTimeString('en-US', {
            hour: '2-digit',
            minute: '2-digit',
            hour12: true
          });
      });
    });

    // Confirm reschedule modal setup
    document.querySelectorAll('[data-bs-target="#confirmRescheduleModal"]').forEach(button => {
      button.addEventListener('click', function() {
        const appointmentId = this.getAttribute('data-id');
        document.getElementById('confirm_appointment_id').value = appointmentId;
      });
    });

    // Modern Calendar Appointment System
    let bookedDates = [];
    let selectedAppointmentDate = null;
    let selectedAppointmentTime = null;
    let calendarInstance = null;

    // Fetch booked dates when modal opens
    document.getElementById('scheduleAppointmentModal').addEventListener('shown.bs.modal', function() {
      fetchBookedDates();
    });

    // Fetch booked dates from server
    function fetchBookedDates() {
      fetch('get_booked_dates.php')
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            bookedDates = data.booked_dates || [];
            initializeCalendar();
          }
        })
        .catch(error => {
          console.error('Error fetching booked dates:', error);
          initializeCalendar();
        });
    }

    // Initialize Flatpickr calendar
    function initializeCalendar() {
      if (calendarInstance) {
        calendarInstance.destroy();
      }

      calendarInstance = flatpickr("#appointment-calendar", {
        inline: true,
        minDate: "today",
        dateFormat: "Y-m-d",
        disable: [
          // Disable weekends
          function(date) {
            return (date.getDay() === 0 || date.getDay() === 6);
          },
          // Disable already booked dates
          ...bookedDates
        ],
        onChange: function(selectedDates, dateStr, instance) {
          if (selectedDates.length > 0) {
            selectedAppointmentDate = dateStr;
            document.getElementById('scheduled_date').value = dateStr;
            
            // Update selected date display
            document.getElementById('displayDate').textContent = formatDate(selectedDates[0]);
            document.getElementById('displayDate').className = 'text-success fw-bold';
            
            // Load available time slots
            loadTimeSlots(dateStr);
          }
        },
        onDayCreate: function(dObj, dStr, fp, dayElem) {
          const dateStr = dayElem.dateObj.toISOString().split('T')[0];
          
          // Mark weekends
          if (dayElem.dateObj.getDay() === 0 || dayElem.dateObj.getDay() === 6) {
            dayElem.classList.add('weekend-day');
            dayElem.innerHTML += '<span class="day-indicator bg-secondary"></span>';
            dayElem.title = 'Weekend - Not Available';
          }
          // Mark booked dates
          else if (bookedDates.includes(dateStr)) {
            dayElem.classList.add('booked-day');
            dayElem.innerHTML += '<span class="day-indicator bg-danger"></span>';
            dayElem.title = 'Fully Booked - No Available Slots';
          }
          // Mark available dates
          else {
            dayElem.classList.add('available-day');
            dayElem.innerHTML += '<span class="day-indicator bg-success"></span>';
            dayElem.title = 'Available - Click to Select';
          }
        }
      });
    }

    // Load available time slots for selected date
    function loadTimeSlots(date) {
      const timeSlotSelect = document.getElementById('timeSlotSelect');
      const timeSlotSection = document.getElementById('timeSlotSection');
      
      // Show loading state
      timeSlotSection.style.display = 'block';
      timeSlotSelect.innerHTML = '<option value="">Loading time slots...</option>';
      timeSlotSelect.disabled = true;
      
      // Fetch available time slots
      fetch(`get_available_time_slots.php?date=${date}`)
        .then(response => response.json())
        .then(data => {
          if (data.success && data.time_slots) {
            renderTimeSlots(data.time_slots);
            timeSlotSelect.disabled = false;
          } else {
            timeSlotSelect.innerHTML = '<option value="">No time slots available for this date</option>';
            timeSlotSelect.disabled = true;
          }
        })
        .catch(error => {
          console.error('Error loading time slots:', error);
          renderTimeSlots(getDefaultTimeSlots());
          timeSlotSelect.disabled = false;
        });
    }

    // Get default time slots (8:30 AM - 4:30 PM)
    function getDefaultTimeSlots() {
      return [
        { time: '08:30:00', label: '8:30 AM', available: true },
        { time: '09:00:00', label: '9:00 AM', available: true },
        { time: '09:30:00', label: '9:30 AM', available: true },
        { time: '10:00:00', label: '10:00 AM', available: true },
        { time: '10:30:00', label: '10:30 AM', available: true },
        { time: '11:00:00', label: '11:00 AM', available: true },
        { time: '11:30:00', label: '11:30 AM', available: true },
        { time: '12:00:00', label: '12:00 PM', available: true },
        { time: '12:30:00', label: '12:30 PM', available: true },
        { time: '13:00:00', label: '1:00 PM', available: true },
        { time: '13:30:00', label: '1:30 PM', available: true },
        { time: '14:00:00', label: '2:00 PM', available: true },
        { time: '14:30:00', label: '2:30 PM', available: true },
        { time: '15:00:00', label: '3:00 PM', available: true },
        { time: '15:30:00', label: '3:30 PM', available: true },
        { time: '16:00:00', label: '4:00 PM', available: true },
        { time: '16:30:00', label: '4:30 PM', available: true }
      ];
    }

    // Render time slots
    function renderTimeSlots(timeSlots) {
      const timeSlotSelect = document.getElementById('timeSlotSelect');
      
      if (!timeSlots || timeSlots.length === 0) {
        timeSlotSelect.innerHTML = '<option value="">No time slots available</option>';
        return;
      }

      // Clear existing options except the first one
      timeSlotSelect.innerHTML = '<option value="">Select a time slot</option>';
      
      // Add available time slots
      timeSlots.forEach(slot => {
        if (slot.available) {
          const option = document.createElement('option');
          option.value = slot.time;
          option.textContent = slot.label;
          option.setAttribute('data-label', slot.label);
          timeSlotSelect.appendChild(option);
        }
      });
    }

    // Handle time slot selection from dropdown
    document.getElementById('timeSlotSelect').addEventListener('change', function() {
      const selectedOption = this.options[this.selectedIndex];
      if (selectedOption.value) {
        selectedAppointmentTime = selectedOption.value;
        document.getElementById('scheduled_time').value = selectedOption.value;
        document.getElementById('displayTime').textContent = selectedOption.getAttribute('data-label');
        document.getElementById('displayTime').className = 'text-success fw-bold';
      } else {
        selectedAppointmentTime = null;
        document.getElementById('scheduled_time').value = '';
        document.getElementById('displayTime').textContent = 'Please select a time';
        document.getElementById('displayTime').className = 'text-muted';
      }
    });

    // Format date helper
    function formatDate(date) {
      return date.toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
    }

    // Form submission with auto-approval feedback
    document.getElementById('appointmentForm').addEventListener('submit', function(e) {
      e.preventDefault();

      // Validate date and time are selected
      if (!selectedAppointmentDate || !selectedAppointmentTime) {
        Swal.fire({
          icon: 'warning',
          title: 'Incomplete Selection',
          text: 'Please select both a date and time for your appointment.',
          confirmButtonColor: '#10b981'
        });
        return;
      }

      // Show loading state
      const submitBtn = document.getElementById('scheduleAppointmentBtn');
      const originalText = submitBtn.innerHTML;
      submitBtn.disabled = true;
      submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processing...';

      // Submit form
      const formData = new FormData(this);
      
      fetch('client_appointments.php', {
        method: 'POST',
        body: formData
      })
      .then(response => {
        // Check if the response is a redirect (status 302) or success
        if (response.redirected || response.status === 302) {
          // Show success message immediately since we know it was successful
          Swal.fire({
            icon: 'success',
            title: 'Appointment Confirmed!',
            html: `
              <p class="mb-3">Your appointment has been automatically approved!</p>
              <div class="p-3 bg-light rounded">
                <p class="mb-2"><strong>Date:</strong> ${document.getElementById('displayDate').textContent}</p>
                <p class="mb-2"><strong>Time:</strong> ${document.getElementById('displayTime').textContent}</p>
                <p class="mb-2"><strong>Purok:</strong> ${document.getElementById('purok').value || 'Not specified'}</p>
                <p class="mb-0"><strong>Barangay:</strong> ${document.getElementById('barangay').value}</p>
              </div>
            `,
            confirmButtonColor: '#10b981',
            confirmButtonText: 'Great!',
            allowOutsideClick: false,
            allowEscapeKey: false
          }).then(() => {
            // Close the modal and reload the page
            const modal = bootstrap.Modal.getInstance(document.getElementById('scheduleAppointmentModal'));
            if (modal) {
              modal.hide();
            }
            // Reset form
            document.getElementById('appointmentForm').reset();
            document.getElementById('displayDate').textContent = 'Please select a date';
            document.getElementById('displayDate').className = 'text-muted';
            document.getElementById('displayTime').textContent = 'Please select a time';
            document.getElementById('displayTime').className = 'text-muted';
            location.reload();
          });
        } else {
          return response.text();
        }
      })
      .then(html => {
        if (html) {
          // Check if there's a success message in the response
          const tempDiv = document.createElement('div');
          tempDiv.innerHTML = html;
          const successAlert = tempDiv.querySelector('.alert-success');
          const errorAlert = tempDiv.querySelector('.alert-danger');

          if (successAlert || html.includes('success_message')) {
            // Show instant confirmation
            Swal.fire({
              icon: 'success',
              title: 'Appointment Confirmed!',
              html: `
                <p class="mb-3">Your appointment has been automatically approved!</p>
                <div class="p-3 bg-light rounded">
                  <p class="mb-2"><strong>Date:</strong> ${document.getElementById('displayDate').textContent}</p>
                  <p class="mb-2"><strong>Time:</strong> ${document.getElementById('displayTime').textContent}</p>
                  <p class="mb-2"><strong>Purok:</strong> ${document.getElementById('purok').value || 'Not specified'}</p>
                  <p class="mb-0"><strong>Barangay:</strong> ${document.getElementById('barangay').value}</p>
                </div>
              `,
              confirmButtonColor: '#10b981',
              confirmButtonText: 'Great!',
              allowOutsideClick: false,
              allowEscapeKey: false
            }).then(() => {
              // Close the modal and reload the page
              const modal = bootstrap.Modal.getInstance(document.getElementById('scheduleAppointmentModal'));
              if (modal) {
                modal.hide();
              }
              // Reset form
              document.getElementById('appointmentForm').reset();
              document.getElementById('displayDate').textContent = 'Please select a date';
              document.getElementById('displayDate').className = 'text-muted';
              document.getElementById('displayTime').textContent = 'Please select a time';
              document.getElementById('displayTime').className = 'text-muted';
              location.reload();
            });
          } else if (errorAlert || html.includes('error_message')) {
            Swal.fire({
              icon: 'error',
              title: 'Booking Failed',
              text: errorAlert ? errorAlert.textContent : 'An error occurred. Please try again.',
              confirmButtonColor: '#ef4444'
            });
          } else {
            // Fallback - show success message
            Swal.fire({
              icon: 'success',
              title: 'Appointment Submitted!',
              text: 'Your appointment has been submitted successfully.',
              confirmButtonColor: '#10b981'
            }).then(() => {
              // Reset form
              document.getElementById('appointmentForm').reset();
              document.getElementById('displayDate').textContent = 'Please select a date';
              document.getElementById('displayDate').className = 'text-muted';
              document.getElementById('displayTime').textContent = 'Please select a time';
              document.getElementById('displayTime').className = 'text-muted';
              location.reload();
            });
          }
        }

        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
      })
      .catch(error => {
        console.error('Error:', error);
        Swal.fire({
          icon: 'error',
          title: 'Error',
          text: 'Failed to submit appointment. Please try again.',
          confirmButtonColor: '#ef4444'
        });
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
      });
    });

    // Auto-close alerts after 5 seconds
    setTimeout(() => {
      const alerts = document.querySelectorAll('.alert');
      alerts.forEach(alert => {
        const bsAlert = new bootstrap.Alert(alert);
        bsAlert.close();
      });
    }, 5000);

    // Mark notifications as read when appointments page is visited
    <?php if ($unreadNotifications > 0): ?>
      document.addEventListener('DOMContentLoaded', function() {
        // Simulate marking notifications as read (you would need to implement this with AJAX)
        const notificationDot = document.getElementById('appointment-notification-dot');
        if (notificationDot) {
          notificationDot.style.display = 'none';
        }
      });
    <?php endif; ?>

    // Show success message for cancellation
    <?php if (isset($_SESSION['success_message']) && strpos($_SESSION['success_message'], 'cancelled') !== false): ?>
      document.addEventListener('DOMContentLoaded', function() {
        Swal.fire({
          icon: 'success',
          title: 'Appointment Cancelled!',
          text: 'Your appointment has been cancelled successfully. The admin has been notified with your cancellation reason.',
          confirmButtonText: 'OK'
        });
      });
    <?php endif; ?>
  </script>
</body>

</html>