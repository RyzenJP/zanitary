<?php
require_once 'includes/auth_middleware.php';
require_once 'db.php';

// Initialize dashboard protection for clients
initDashboardProtection('client');

$client_id = $_SESSION['client_id'];

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
  if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    $_SESSION['error_message'] = "Invalid form submission. Please try again.";
    header("Location: client_profile.php");
    exit();
  }

  $name = trim($_POST['name'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $contact_number = trim($_POST['contact_number'] ?? '');
  $barangay_id = filter_input(INPUT_POST, 'barangay_id', FILTER_VALIDATE_INT);
  $purok = trim($_POST['purok'] ?? '');

  // Validate required fields
  if (empty($name) || empty($email)) {
    $_SESSION['error_message'] = "Name and email are required fields.";
    header("Location: client_profile.php");
    exit();
  }

  // Validate barangay selection
  if (empty($barangay_id)) {
    $_SESSION['error_message'] = "Please select your barangay.";
    header("Location: client_profile.php");
    exit();
  }

  // Validate email format
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['error_message'] = "Invalid email format.";
    header("Location: client_profile.php");
    exit();
  }

  // Check if email already exists for another client
  $stmt = $conn->prepare("SELECT client_id FROM clients WHERE email = ? AND client_id != ?");
  $stmt->bind_param("si", $email, $client_id);
  $stmt->execute();
  $result = $stmt->get_result();
  if ($result->num_rows > 0) {
    $_SESSION['error_message'] = "Email address is already in use by another account.";
    $stmt->close();
    header("Location: client_profile.php");
    exit();
  }
  $stmt->close();

  // Validate phone number format (Philippine format)
  if (!empty($contact_number)) {
    $contact_number = preg_replace('/[^0-9]/', '', $contact_number);
    if (strlen($contact_number) != 11 || !preg_match('/^09[0-9]{9}$/', $contact_number)) {
      $_SESSION['error_message'] = "Invalid phone number format. Must be 11 digits starting with 09.";
      header("Location: client_profile.php");
      exit();
    }
  }

  // Handle profile picture upload
  $profile_pic = null;
  if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == 0) {
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/jpg'];
    $file_type = $_FILES['profile_picture']['type'];
    $max_file_size = 5 * 1024 * 1024; // 5MB

    // Validate file size
    if ($_FILES['profile_picture']['size'] > $max_file_size) {
      $_SESSION['error_message'] = "File size must be less than 5MB.";
      header("Location: client_profile.php");
      exit();
    }

    // Validate file type
    if (!in_array($file_type, $allowed_types)) {
      $_SESSION['error_message'] = "Invalid file type. Only JPG, PNG, and GIF are allowed.";
      header("Location: client_profile.php");
      exit();
    }

    // Validate image dimensions and authenticity
    $image_info = getimagesize($_FILES['profile_picture']['tmp_name']);
    if ($image_info === false) {
      $_SESSION['error_message'] = "Uploaded file is not a valid image.";
      header("Location: client_profile.php");
      exit();
    }

    $target_dir = "uploads/profiles/";
    if (!is_dir($target_dir)) {
      mkdir($target_dir, 0755, true);
    }

    $file_extension = strtolower(pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION));
    $filename = 'profile_' . $client_id . '_' . time() . '.' . $file_extension;

    // Get old profile picture to delete later
    $stmt = $conn->prepare("SELECT profile_pic FROM clients WHERE client_id = ?");
    $stmt->bind_param("i", $client_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $old_profile = $result->fetch_assoc();
    $old_profile_pic = $old_profile['profile_pic'] ?? null;
    $stmt->close();

    if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $target_dir . $filename)) {
      $profile_pic = $filename;

      // Delete old profile picture if exists
      if ($old_profile_pic && file_exists($target_dir . $old_profile_pic)) {
        unlink($target_dir . $old_profile_pic);
      }
    } else {
      $_SESSION['error_message'] = "Failed to upload profile picture.";
      header("Location: client_profile.php");
      exit();
    }
  }

  try {
    if ($profile_pic) {
      $stmt = $conn->prepare("UPDATE clients SET name = ?, email = ?, contact_number = ?, barangay_id = ?, purok = ?, profile_pic = ? WHERE client_id = ?");
      $stmt->bind_param("sssissi", $name, $email, $contact_number, $barangay_id, $purok, $profile_pic, $client_id);
    } else {
      $stmt = $conn->prepare("UPDATE clients SET name = ?, email = ?, contact_number = ?, barangay_id = ?, purok = ? WHERE client_id = ?");
      $stmt->bind_param("sssisi", $name, $email, $contact_number, $barangay_id, $purok, $client_id);
    }

    if ($stmt->execute()) {
      $_SESSION['success_message'] = "Profile updated successfully!";
      // Update session data
      $_SESSION['username'] = $name;
    } else {
      $_SESSION['error_message'] = "Error updating profile: " . $stmt->error;
    }
    $stmt->close();
  } catch (Exception $e) {
    $_SESSION['error_message'] = "An error occurred: " . $e->getMessage();
  }

  header("Location: client_profile.php");
  exit();
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
  if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    $_SESSION['error_message'] = "Invalid form submission. Please try again.";
    header("Location: client_profile.php");
    exit();
  }

  $current_password = $_POST['current_password'] ?? '';
  $new_password = $_POST['new_password'] ?? '';
  $confirm_password = $_POST['confirm_password'] ?? '';

  // Fetch current password hash
  $stmt = $conn->prepare("SELECT password FROM clients WHERE client_id = ?");
  $stmt->bind_param("i", $client_id);
  $stmt->execute();
  $result = $stmt->get_result();
  $user = $result->fetch_assoc();
  $stmt->close();

  // Verify current password
  if (!password_verify($current_password, $user['password'])) {
    $_SESSION['error_message'] = "Current password is incorrect.";
    header("Location: client_profile.php");
    exit();
  }

  // Validate new password
  if (strlen($new_password) < 8) {
    $_SESSION['error_message'] = "New password must be at least 8 characters long.";
    header("Location: client_profile.php");
    exit();
  }

  // Check if passwords match
  if ($new_password !== $confirm_password) {
    $_SESSION['error_message'] = "New passwords do not match.";
    header("Location: client_profile.php");
    exit();
  }

  // Check if new password is different from current
  if ($current_password === $new_password) {
    $_SESSION['error_message'] = "New password must be different from current password.";
    header("Location: client_profile.php");
    exit();
  }

  // Hash new password
  $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

  // Update password
  $stmt = $conn->prepare("UPDATE clients SET password = ? WHERE client_id = ?");
  $stmt->bind_param("si", $hashed_password, $client_id);

  if ($stmt->execute()) {
    $_SESSION['success_message'] = "Password changed successfully!";
  } else {
    $_SESSION['error_message'] = "Error changing password: " . $stmt->error;
  }
  $stmt->close();

  header("Location: client_profile.php");
  exit();
}

// CSRF Token
if (empty($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Fetch client data with prepared statement to prevent SQL injection
$stmt = $conn->prepare("SELECT c.*, b.brgy_name FROM clients c LEFT JOIN barangays b ON c.barangay_id = b.barangay_id WHERE c.client_id = ?");
$stmt->bind_param("i", $client_id);
$stmt->execute();
$result = $stmt->get_result();
$clientProfile = $result->fetch_assoc();
$stmt->close();

// Fetch all active barangays for dropdown
$barangays_result = $conn->query("SELECT barangay_id, brgy_name FROM barangays WHERE status = 'active' ORDER BY brgy_name ASC");
$barangays = [];
if ($barangays_result && $barangays_result->num_rows > 0) {
  while ($row = $barangays_result->fetch_assoc()) {
    $barangays[] = $row;
  }
} else {
  // Fallback empty array if no barangays found
  $barangays = [];
}

// Calculate profile completion percentage
$profile_fields = [
  'name' => $clientProfile['name'] ?? '',
  'email' => $clientProfile['email'] ?? '',
  'contact_number' => $clientProfile['contact_number'] ?? '',
  'barangay_id' => $clientProfile['barangay_id'] ?? '',
  'purok' => $clientProfile['purok'] ?? '',
  'profile_pic' => $clientProfile['profile_pic'] ?? ''
];

$completed_fields = 0;
foreach ($profile_fields as $field => $value) {
  if (!empty($value) && $value !== 'N/A') {
    $completed_fields++;
  }
}
$profile_completion = round(($completed_fields / count($profile_fields)) * 100);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Profile - Water Sanitation Services</title>
  <?= getCacheControlMetaTags() ?>
  <!-- AdminLTE 3.2.0 -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700">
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

    .profile-picture {
      width: 150px;
      height: 150px;
      border-radius: 50%;
      object-fit: cover;
      border: 4px solid #e2e8f0;
    }

    .profile-picture-preview {
      width: 150px;
      height: 150px;
      border-radius: 50%;
      object-fit: cover;
      border: 4px solid #e2e8f0;
      display: none;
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

    /* Profile Completion Bar */
    .profile-completion-card {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      border-radius: 16px;
      padding: 1.5rem;
      margin-bottom: 2rem;
    }

    .progress {
      height: 10px;
      border-radius: 10px;
      background-color: rgba(255, 255, 255, 0.3);
    }

    .progress-bar {
      background: linear-gradient(90deg, #00f260, #0575e6);
      border-radius: 10px;
    }

    .password-toggle {
      cursor: pointer;
      position: absolute;
      right: 15px;
      top: 50%;
      transform: translateY(-50%);
    }

    .password-wrapper {
      position: relative;
    }

    .stat-card {
      background: white;
      border-radius: 12px;
      padding: 1.5rem;
      box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
      transition: all 0.3s ease;
    }

    .stat-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
    }

    .stat-card .icon {
      font-size: 2.5rem;
      color: #3b82f6;
    }

    .badge-status {
      padding: 0.5rem 1rem;
      border-radius: 20px;
      font-weight: 600;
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
        <h1 class="mb-2"><i class="bi bi-person-circle me-2"></i>Profile Settings</h1>
        <p class="mb-0">Manage your personal information, security, and preferences.</p>

        <!-- Bubble Elements -->
        <div class="bubble" style="left: 10%; width: 40px; height: 40px; animation-duration: 12s;"></div>
        <div class="bubble" style="left: 30%; width: 20px; height: 20px; animation-duration: 15s; animation-delay: 2s;"></div>
        <div class="bubble" style="left: 50%; width: 60px; height: 60px; animation-duration: 18s; animation-delay: 1s;"></div>
        <div class="bubble" style="left: 70%; width: 30px; height: 30px; animation-duration: 14s; animation-delay: 3s;"></div>
        <div class="bubble" style="left: 85%; width: 45px; height: 45px; animation-duration: 16s;"></div>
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

      <!-- Profile Completion Card -->
      <div class="profile-completion-card">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <div>
            <h4 class="mb-1"><i class="bi bi-trophy me-2"></i>Profile Completion</h4>
            <p class="mb-0 opacity-75">Complete your profile to get the best experience</p>
          </div>
          <div class="text-end">
            <h2 class="mb-0 fw-bold"><?= $profile_completion ?>%</h2>
          </div>
        </div>
        <div class="progress">
          <div class="progress-bar" role="progressbar" style="width: <?= $profile_completion ?>%;" 
               aria-valuenow="<?= $profile_completion ?>" aria-valuemin="0" aria-valuemax="100"></div>
        </div>
        <?php if ($profile_completion < 100): ?>
          <small class="d-block mt-2 opacity-75">
            <i class="bi bi-info-circle me-1"></i>
            Fill in all your information to reach 100% completion
          </small>
        <?php else: ?>
          <small class="d-block mt-2">
            <i class="bi bi-check-circle me-1"></i>
            Your profile is complete! Great job!
          </small>
        <?php endif; ?>
      </div>

      <!-- Profile Form -->
      <div class="content-card">
        <div class="card-header">
          <h2 class="mb-0"><i class="bi bi-person me-2"></i>Personal Information</h2>
        </div>
        <div class="card-body">
          <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="action" value="update_profile">

            <div class="row">
              <div class="col-md-4 text-center mb-4">
                <div class="mb-3">
                  <?php if (!empty($clientProfile['profile_pic'])): ?>
                    <img src="uploads/profiles/<?= htmlspecialchars($clientProfile['profile_pic']) ?>"
                      alt="Profile Picture" class="profile-picture" id="currentProfilePic">
                  <?php else: ?>
                    <div class="profile-picture d-flex align-items-center justify-content-center bg-light text-muted" id="currentProfilePic">
                      <i class="bi bi-person" style="font-size: 3rem;"></i>
                    </div>
                  <?php endif; ?>
                  <img src="" alt="Preview" class="profile-picture-preview" id="profilePreview">
                </div>
                <div class="mb-3">
                  <label for="profile_picture" class="form-label">Profile Picture</label>
                  <input type="file" class="form-control" id="profile_picture" name="profile_picture" accept="image/jpeg,image/png,image/gif,image/jpg">
                  <div class="form-text">Upload a profile picture (Max 5MB, JPG/PNG/GIF only)</div>
                </div>
              </div>

              <div class="col-md-8">
                <div class="row">
                  <div class="col-md-6 mb-3">
                    <label for="name" class="form-label">Full Name *</label>
                    <div class="input-group">
                      <span class="input-group-text"><i class="bi bi-person-fill"></i></span>
                      <input type="text" class="form-control" id="name" name="name"
                        value="<?= htmlspecialchars($clientProfile['name']) ?>" required 
                        placeholder="Enter your full name">
                    </div>
                  </div>
                  <div class="col-md-6 mb-3">
                    <label for="email" class="form-label">Email Address *</label>
                    <div class="input-group">
                      <span class="input-group-text"><i class="bi bi-envelope-fill"></i></span>
                      <input type="email" class="form-control" id="email" name="email"
                        value="<?= htmlspecialchars($clientProfile['email']) ?>" required
                        placeholder="your.email@example.com">
                    </div>
                  </div>
                </div>

                <div class="row">
                  <div class="col-md-6 mb-3">
                    <label for="contact_number" class="form-label">Phone Number</label>
                    <div class="input-group">
                      <span class="input-group-text"><i class="bi bi-telephone-fill"></i></span>
                      <input type="tel" class="form-control" id="contact_number" name="contact_number"
                        value="<?= htmlspecialchars($clientProfile['contact_number'] ?? '') ?>"
                        placeholder="09XXXXXXXXX" pattern="[0-9]{11}" maxlength="11">
                    </div>
                    <small class="form-text text-muted">Format: 11 digits starting with 09</small>
                  </div>
                  <div class="col-md-6 mb-3">
                    <label for="barangay_id" class="form-label">Barangay *</label>
                    <div class="input-group">
                      <span class="input-group-text"><i class="bi bi-geo-alt-fill"></i></span>
                      <select class="form-select" id="barangay_id" name="barangay_id" required>
                        <option value="">Select your barangay</option>
                        <?php if (!empty($barangays)): ?>
                          <?php foreach ($barangays as $barangay): ?>
                            <option value="<?= $barangay['barangay_id'] ?>" 
                              <?= (isset($clientProfile['barangay_id']) && $clientProfile['barangay_id'] == $barangay['barangay_id']) ? 'selected' : '' ?>>
                              <?= htmlspecialchars($barangay['brgy_name']) ?>
                            </option>
                          <?php endforeach; ?>
                        <?php else: ?>
                          <option value="">No barangays available</option>
                        <?php endif; ?>
                      </select>
                    </div>
                    <small class="form-text text-muted">Select your barangay in Bago City</small>
                  </div>
                </div>

                <div class="row">
                  <div class="col-md-6 mb-3">
                    <label for="purok" class="form-label">Purok</label>
                    <div class="input-group">
                      <span class="input-group-text"><i class="bi bi-signpost-fill"></i></span>
                      <input type="text" class="form-control" id="purok" name="purok"
                        value="<?= htmlspecialchars($clientProfile['purok'] ?? '') ?>"
                        placeholder="Enter your Purok (e.g., Purok 1, Purok A)">
                    </div>
                    <small class="form-text text-muted">Enter your purok name or number</small>
                  </div>
                </div>

                <div class="d-flex justify-content-end">
                  <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-circle me-2"></i>Update Profile
                  </button>
                </div>
              </div>
            </div>
          </form>
        </div>
      </div>

      <!-- Security Settings -->
      <div class="content-card">
        <div class="card-header">
          <h2 class="mb-0"><i class="bi bi-lock-fill me-2"></i>Security Settings</h2>
        </div>
        <div class="card-body">
          <form method="POST" id="passwordChangeForm">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="action" value="change_password">
            
            <div class="row">
              <div class="col-md-12 mb-4">
                <div class="alert alert-info">
                  <i class="bi bi-info-circle me-2"></i>
                  <strong>Password Requirements:</strong> At least 8 characters long. Choose a strong and unique password.
                </div>
              </div>
            </div>

            <div class="row">
              <div class="col-md-4 mb-3">
                <label for="current_password" class="form-label">Current Password *</label>
                <div class="password-wrapper">
                  <input type="password" class="form-control" id="current_password" name="current_password" 
                         required placeholder="Enter current password">
                  <i class="bi bi-eye password-toggle" onclick="togglePasswordVisibility('current_password')"></i>
                </div>
              </div>
              
              <div class="col-md-4 mb-3">
                <label for="new_password" class="form-label">New Password *</label>
                <div class="password-wrapper">
                  <input type="password" class="form-control" id="new_password" name="new_password" 
                         required placeholder="Enter new password" minlength="8">
                  <i class="bi bi-eye password-toggle" onclick="togglePasswordVisibility('new_password')"></i>
                </div>
              </div>
              
              <div class="col-md-4 mb-3">
                <label for="confirm_password" class="form-label">Confirm New Password *</label>
                <div class="password-wrapper">
                  <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                         required placeholder="Confirm new password" minlength="8">
                  <i class="bi bi-eye password-toggle" onclick="togglePasswordVisibility('confirm_password')"></i>
                </div>
              </div>
            </div>

            <div class="d-flex justify-content-end">
              <button type="submit" class="btn btn-warning">
                <i class="bi bi-shield-lock me-2"></i>Change Password
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- Account Information -->
      <div class="content-card">
        <div class="card-header">
          <h2 class="mb-0"><i class="bi bi-shield-check me-2"></i>Account Information</h2>
        </div>
        <div class="card-body">
          <div class="row">
            <div class="col-md-6">
              <div class="stat-card mb-3">
                <div class="d-flex align-items-center">
                  <i class="bi bi-hash icon me-3"></i>
                  <div>
                    <label class="form-label fw-bold mb-1">Client ID</label>
                    <p class="text-muted mb-0"><?= $clientProfile['client_id'] ?></p>
                  </div>
                </div>
              </div>
              
              <div class="stat-card mb-3">
                <div class="d-flex align-items-center">
                  <i class="bi bi-person-badge icon me-3"></i>
                  <div>
                    <label class="form-label fw-bold mb-1">Account Type</label>
                    <p class="text-muted mb-0">Client</p>
                  </div>
                </div>
              </div>
            </div>
            
            <div class="col-md-6">
              <div class="stat-card mb-3">
                <div class="d-flex align-items-center">
                  <i class="bi bi-calendar-check icon me-3"></i>
                  <div>
                    <label class="form-label fw-bold mb-1">Registration Date</label>
                    <p class="text-muted mb-0"><?= date('F j, Y', strtotime($clientProfile['created_at'] ?? 'now')) ?></p>
                  </div>
                </div>
              </div>
              
              <div class="stat-card mb-3">
                <div class="d-flex align-items-center">
                  <i class="bi bi-activity icon me-3"></i>
                  <div>
                    <label class="form-label fw-bold mb-1">Account Status</label>
                    <p class="mb-0">
                      <span class="badge-status <?= $clientProfile['status'] === 'active' ? 'bg-success' : 'bg-secondary' ?>">
                        <?= ucfirst($clientProfile['status'] ?? 'Unknown') ?>
                      </span>
                    </p>
                  </div>
                </div>
              </div>
            </div>
          </div>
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

    // Profile picture preview with file validation
    document.getElementById('profile_picture').addEventListener('change', function(e) {
      const file = e.target.files[0];
      const preview = document.getElementById('profilePreview');
      const currentPic = document.getElementById('currentProfilePic');

      if (file) {
        // Validate file size (5MB)
        if (file.size > 5 * 1024 * 1024) {
          alert('File size must be less than 5MB');
          this.value = '';
          return;
        }

        // Validate file type
        const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/jpg'];
        if (!allowedTypes.includes(file.type)) {
          alert('Only JPG, PNG, and GIF files are allowed');
          this.value = '';
          return;
        }

        const reader = new FileReader();
        reader.onload = function(e) {
          preview.src = e.target.result;
          preview.style.display = 'block';
          currentPic.style.display = 'none';
        }
        reader.readAsDataURL(file);
      } else {
        preview.style.display = 'none';
        currentPic.style.display = 'block';
      }
    });

    // Password visibility toggle
    function togglePasswordVisibility(fieldId) {
      const field = document.getElementById(fieldId);
      const icon = field.parentElement.querySelector('.password-toggle');
      
      if (field.type === 'password') {
        field.type = 'text';
        icon.classList.remove('bi-eye');
        icon.classList.add('bi-eye-slash');
      } else {
        field.type = 'password';
        icon.classList.remove('bi-eye-slash');
        icon.classList.add('bi-eye');
      }
    }

    // Password confirmation validation
    document.getElementById('passwordChangeForm').addEventListener('submit', function(e) {
      const newPassword = document.getElementById('new_password').value;
      const confirmPassword = document.getElementById('confirm_password').value;
      
      if (newPassword !== confirmPassword) {
        e.preventDefault();
        alert('New passwords do not match!');
        return false;
      }
      
      if (newPassword.length < 8) {
        e.preventDefault();
        alert('New password must be at least 8 characters long!');
        return false;
      }
      
      return true;
    });

    // Phone number formatting
    document.getElementById('contact_number').addEventListener('input', function(e) {
      // Remove non-numeric characters
      this.value = this.value.replace(/[^0-9]/g, '');
      
      // Limit to 11 digits
      if (this.value.length > 11) {
        this.value = this.value.slice(0, 11);
      }
    });

    // Real-time password strength indicator
    document.getElementById('new_password').addEventListener('input', function() {
      const password = this.value;
      let strength = 0;
      
      if (password.length >= 8) strength++;
      if (password.match(/[a-z]+/)) strength++;
      if (password.match(/[A-Z]+/)) strength++;
      if (password.match(/[0-9]+/)) strength++;
      if (password.match(/[$@#&!]+/)) strength++;
      
      // You can add visual indicator here if needed
    });

    // Auto-dismiss alerts after 5 seconds
    setTimeout(function() {
      const alerts = document.querySelectorAll('.alert');
      alerts.forEach(function(alert) {
        const bsAlert = new bootstrap.Alert(alert);
        bsAlert.close();
      });
    }, 5000);
  </script>
</body>

</html>