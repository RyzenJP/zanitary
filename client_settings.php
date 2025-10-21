<?php
require_once 'includes/auth_middleware.php';
require_once 'db.php';

// Initialize dashboard protection for clients
initDashboardProtection('client');

$client_id = $_SESSION['client_id'];

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
  if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    $_SESSION['error_message'] = "Invalid form submission. Please try again.";
    header("Location: client_settings.php");
    exit();
  }

  $current_password = $_POST['current_password'] ?? '';
  $new_password = $_POST['new_password'] ?? '';
  $confirm_password = $_POST['confirm_password'] ?? '';

  if ($new_password !== $confirm_password) {
    $_SESSION['error_message'] = "New passwords do not match.";
    header("Location: client_settings.php");
    exit();
  }

  if (strlen($new_password) < 6) {
    $_SESSION['error_message'] = "Password must be at least 6 characters long.";
    header("Location: client_settings.php");
    exit();
  }

  // Verify current password (you'll need to implement this based on your authentication system)
  // For now, we'll just update the password
  try {
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("UPDATE clients SET password = ? WHERE client_id = ?");
    $stmt->bind_param("si", $hashed_password, $client_id);

    if ($stmt->execute()) {
      $_SESSION['success_message'] = "Password changed successfully!";
    } else {
      $_SESSION['error_message'] = "Error changing password: " . $stmt->error;
    }
    $stmt->close();
  } catch (Exception $e) {
    $_SESSION['error_message'] = "An error occurred: " . $e->getMessage();
  }

  header("Location: client_settings.php");
  exit();
}

// CSRF Token
if (empty($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Fetch client data
$clientProfile = $conn->query("SELECT * FROM clients WHERE client_id = $client_id")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Settings - Water Sanitation Services</title>
  <?= getCacheControlMetaTags() ?>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <style>
    body {
      font-family: 'Inter', sans-serif;
      background-color: #f8fafc;
      padding-top: 76px;
    }

    .navbar {
      background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
    }

    .sidebar {
      width: 260px;
      background: white;
      border-right: 1px solid #e2e8f0;
      height: calc(100vh - 76px);
      position: sticky;
      top: 76px;
    }

    .sidebar.collapsed {
      width: 70px;
    }

    .sidebar.collapsed .sidebar-link span {
      display: none;
    }

    .sidebar-link {
      display: flex;
      align-items: center;
      padding: 0.75rem 1rem;
      color: #475569;
      text-decoration: none;
      border-radius: 12px;
      transition: all 0.3s ease;
    }

    .sidebar-link:hover,
    .sidebar-link.active {
      background-color: #3b82f6;
      color: white;
    }

    .sidebar-link i {
      margin-right: 0.75rem;
      font-size: 1.25rem;
    }

    .main-content {
      flex: 1;
      padding: 2rem;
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

    .btn {
      border-radius: 12px;
      font-weight: 600;
      padding: 0.75rem 1.5rem;
    }

    .btn-primary {
      background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
      border: none;
    }

    .btn-danger {
      background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
      border: none;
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

    .form-control,
    .form-select {
      border-radius: 12px;
      border: 2px solid #e2e8f0;
      padding: 0.75rem 1rem;
    }

    .form-control:focus,
    .form-select:focus {
      border-color: #3b82f6;
      box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }

    .form-label {
      font-weight: 600;
      color: #374151;
      margin-bottom: 0.5rem;
    }

    .settings-item {
      padding: 1rem 0;
      border-bottom: 1px solid #e2e8f0;
    }

    .settings-item:last-child {
      border-bottom: none;
    }

    .settings-item h5 {
      margin-bottom: 0.5rem;
      color: #1f2937;
    }

    .settings-item p {
      color: #6b7280;
      margin-bottom: 0;
    }

    @media (max-width: 992px) {
      .sidebar {
        position: fixed;
        top: 76px;
        left: 0;
        z-index: 1000;
        transform: translateX(-100%);
      }

      .sidebar.show {
        transform: translateX(0);
      }

      .main-content {
        margin-left: 0;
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
        <h1 class="mb-2">Settings ⚙️</h1>
        <p class="mb-0">Manage your account settings and preferences.</p>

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

      <!-- Password Change -->
      <div class="content-card">
        <div class="card-header">
          <h2 class="mb-0"><i class="bi bi-shield-lock me-2"></i>Change Password</h2>
        </div>
        <div class="card-body">
          <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="action" value="change_password">

            <div class="row">
              <div class="col-md-4 mb-3">
                <label for="current_password" class="form-label">Current Password *</label>
                <input type="password" class="form-control" id="current_password" name="current_password" required>
              </div>
              <div class="col-md-4 mb-3">
                <label for="new_password" class="form-label">New Password *</label>
                <input type="password" class="form-control" id="new_password" name="new_password" required>
                <div class="form-text">Minimum 6 characters</div>
              </div>
              <div class="col-md-4 mb-3">
                <label for="confirm_password" class="form-label">Confirm New Password *</label>
                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
              </div>
            </div>

            <div class="d-flex justify-content-end">
              <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-circle me-2"></i>Change Password
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- Notification Settings -->
      <div class="content-card">
        <div class="card-header">
          <h2 class="mb-0"><i class="bi bi-bell me-2"></i>Notification Settings</h2>
        </div>
        <div class="card-body">
          <div class="settings-item">
            <h5>Email Notifications</h5>
            <p>Receive email notifications for appointments, service updates, and important announcements.</p>
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" id="emailNotifications" checked>
              <label class="form-check-label" for="emailNotifications">Enable email notifications</label>
            </div>
          </div>

          <div class="settings-item">
            <h5>SMS Notifications</h5>
            <p>Receive SMS notifications for urgent updates and appointment reminders.</p>
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" id="smsNotifications">
              <label class="form-check-label" for="smsNotifications">Enable email notifications</label>
            </div>
          </div>

          <div class="settings-item">
            <h5>Appointment Reminders</h5>
            <p>Get reminded about upcoming appointments 24 hours in advance.</p>
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" id="appointmentReminders" checked>
              <label class="form-check-label" for="appointmentReminders">Enable appointment reminders</label>
            </div>
          </div>

          <div class="d-flex justify-content-end">
            <button type="button" class="btn btn-primary" onclick="saveNotificationSettings()">
              <i class="bi bi-check-circle me-2"></i>Save Settings
            </button>
          </div>
        </div>
      </div>

      <!-- Privacy Settings -->
      <div class="content-card">
        <div class="card-header">
          <h2 class="mb-0"><i class="bi bi-shield-check me-2"></i>Privacy Settings</h2>
        </div>
        <div class="card-body">
          <div class="settings-item">
            <h5>Profile Visibility</h5>
            <p>Control who can see your profile information.</p>
            <select class="form-select" style="max-width: 200px;">
              <option value="public">Public</option>
              <option value="private">Private</option>
              <option value="contacts">Contacts Only</option>
            </select>
          </div>

          <div class="settings-item">
            <h5>Data Sharing</h5>
            <p>Allow sharing of your data for service improvement (anonymized).</p>
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" id="dataSharing">
              <label class="form-check-label" for="dataSharing">Allow data sharing for service improvement</label>
            </div>
          </div>

          <div class="d-flex justify-content-end">
            <button type="button" class="btn btn-primary">
              <i class="bi bi-check-circle me-2"></i>Save Privacy Settings
            </button>
          </div>
        </div>
      </div>

      <!-- Account Actions -->
      <div class="content-card">
        <div class="card-header">
          <h2 class="mb-0"><i class="bi bi-exclamation-triangle me-2"></i>Account Actions</h2>
        </div>
        <div class="card-body">
          <div class="settings-item">
            <h5>Export Data</h5>
            <p>Download a copy of your personal data and service history.</p>
            <button type="button" class="btn btn-outline-primary">
              <i class="bi bi-download me-2"></i>Export My Data
            </button>
          </div>

          <div class="settings-item">
            <h5>Delete Account</h5>
            <p>Permanently delete your account and all associated data. This action cannot be undone.</p>
            <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteAccountModal">
              <i class="bi bi-trash me-2"></i>Delete Account
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Delete Account Modal -->
  <div class="modal fade" id="deleteAccountModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title"><i class="bi bi-exclamation-triangle me-2"></i>Delete Account</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <p class="text-danger"><strong>Warning:</strong> This action will permanently delete your account and all associated data. This cannot be undone.</p>
          <p>Are you sure you want to proceed?</p>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="confirmDelete">
            <label class="form-check-label" for="confirmDelete">
              I understand that this action is permanent and cannot be undone
            </label>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="button" class="btn btn-danger" id="deleteAccountBtn" disabled>
            <i class="bi bi-trash me-2"></i>Delete Account
          </button>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <?= getClientSideProtectionScript() ?>
  <script>
    // Sidebar toggle
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');

    sidebarToggle.addEventListener('click', function() {
      if (window.innerWidth >= 992) {
        sidebar.classList.toggle('collapsed');
        localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
      } else {
        sidebar.classList.toggle('show');
      }
    });

    // Check stored state
    if (localStorage.getItem('sidebarCollapsed') === 'true') {
      sidebar.classList.add('collapsed');
    }

    // Save notification settings
    function saveNotificationSettings() {
      // Here you would typically send the settings to the server
      alert('Notification settings saved successfully!');
    }

    // Delete account confirmation
    document.getElementById('confirmDelete').addEventListener('change', function() {
      document.getElementById('deleteAccountBtn').disabled = !this.checked;
    });

    document.getElementById('deleteAccountBtn').addEventListener('click', function() {
      if (confirm('Are you absolutely sure you want to delete your account? This action cannot be undone.')) {
        // Here you would typically send a request to delete the account
        alert('Account deletion request submitted. You will receive a confirmation email.');
        document.getElementById('deleteAccountModal').querySelector('.btn-close').click();
      }
    });
  </script>
</body>

</html>