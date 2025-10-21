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
$full_name = $_SESSION['full_name'] ?? $_SESSION['name'] ?? $_SESSION['username'];

// Fetch current user data
$user_query = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($user_query);
$stmt->bind_param("i", $worker_id);
$stmt->execute();
$user_result = $stmt->get_result();
$user_data = $user_result->fetch_assoc();
$stmt->close();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $bio = $_POST['bio'] ?? '';
    
    // Handle profile picture upload
    $profile_picture = $user_data['profile_picture']; // Keep existing if no new upload
    
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == 0) {
        $upload_dir = 'uploads/profiles/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_extension = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
        $new_filename = 'profile_' . $worker_id . '_' . time() . '.' . $file_extension;
        $upload_path = $upload_dir . $new_filename;
        
        if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_path)) {
            // Delete old profile picture if exists
            if ($profile_picture && file_exists('uploads/profiles/' . $profile_picture)) {
                unlink('uploads/profiles/' . $profile_picture);
            }
            $profile_picture = $new_filename;
        }
    }
    
    // Update user data
    $update_query = "UPDATE users SET name = ?, email = ?, phone = ?, bio = ?, profile_picture = ? WHERE id = ?";
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param("sssssi", $name, $email, $phone, $bio, $profile_picture, $worker_id);
    
    if ($stmt->execute()) {
        $_SESSION['name'] = $name;
        $_SESSION['full_name'] = $name;
        $_SESSION['email'] = $email;
        $_SESSION['profile_picture'] = $profile_picture;
        $_SESSION['success'] = "Profile updated successfully!";
        header('Location: field_worker_profile.php');
        exit();
    } else {
        $_SESSION['error'] = "Failed to update profile. Please try again.";
    }
    $stmt->close();
}

// Fetch worker statistics
$stats_query = "
    SELECT 
        COUNT(DISTINCT m.id) as total_tasks,
        SUM(CASE WHEN m.status = 'completed' THEN 1 ELSE 0 END) as completed_tasks,
        SUM(CASE WHEN m.status = 'in-progress' THEN 1 ELSE 0 END) as ongoing_tasks,
        SUM(CASE WHEN m.status = 'pending' THEN 1 ELSE 0 END) as pending_tasks
    FROM markers m
    WHERE m.assigned_worker = ? OR m.field_worker_id = ?
";
$stmt = $conn->prepare($stats_query);
$stmt->bind_param("ii", $worker_id, $worker_id);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | Field Worker Dashboard</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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

        .page-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            border-radius: var(--border-radius-lg);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-md);
            position: relative;
            overflow: hidden;
        }

        .page-header h1 {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .page-header p {
            opacity: 0.9;
            font-size: 1.1rem;
            margin: 0;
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

        .stats-card {
            border-radius: var(--border-radius);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: none;
            overflow: hidden;
        }

        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }

        .stats-card .small-box {
            position: relative;
            display: block;
            padding: 20px;
            color: white;
            border-radius: var(--border-radius);
        }

        .stats-card .inner h3 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .stats-card .inner p {
            font-size: 1.1rem;
            opacity: 0.9;
            margin: 0;
        }

        .stats-card .icon {
            position: absolute;
            top: 15px;
            right: 15px;
            font-size: 60px;
            opacity: 0.3;
        }

        .profile-picture-container {
            text-align: center;
            margin-bottom: 2rem;
        }

        .profile-picture {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid white;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            margin-bottom: 1rem;
        }

        .profile-picture-placeholder {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
            font-weight: 600;
            margin: 0 auto 1rem auto;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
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

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            border: none;
            border-radius: var(--border-radius);
            padding: 0.875rem 2rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(59, 130, 246, 0.3);
        }

        .btn-secondary {
            background: var(--secondary-color);
            border: none;
            border-radius: var(--border-radius);
            padding: 0.875rem 2rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-secondary:hover {
            background: #475569;
            transform: translateY(-2px);
        }

        .bg-info {
            background: linear-gradient(135deg, #17a2b8 0%, #138496 100%) !important;
        }

        .bg-warning {
            background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%) !important;
        }

        .bg-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%) !important;
        }

        .bg-success {
            background: linear-gradient(135deg, var(--success-color) 0%, #059669 100%) !important;
        }

        .alert {
            border-radius: var(--border-radius);
            border: none;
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
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    Are you sure you want to logout?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <a href="logout.php" class="btn btn-primary">Logout</a>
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
                    <a href="field_worker_water_quality_enhanced.php" class="sidebar-link">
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
                    <a href="field_worker_profile.php" class="sidebar-link active">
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
                <h1><i class="bi bi-person-circle"></i> My Profile</h1>
                <p>Manage your personal information and account settings</p>
            </div>

            <!-- Display Session Messages -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle me-2"></i>
                    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="stats-card">
                        <div class="small-box bg-info">
                            <div class="inner">
                                <h3><?php echo $stats['total_tasks'] ?? 0; ?></h3>
                                <p>Total Tasks</p>
                            </div>
                            <div class="icon">
                                <i class="bi bi-list-check"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="stats-card">
                        <div class="small-box bg-warning">
                            <div class="inner">
                                <h3><?php echo $stats['pending_tasks'] ?? 0; ?></h3>
                                <p>Pending Tasks</p>
                            </div>
                            <div class="icon">
                                <i class="bi bi-clock"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="stats-card">
                        <div class="small-box bg-primary">
                            <div class="inner">
                                <h3><?php echo $stats['ongoing_tasks'] ?? 0; ?></h3>
                                <p>In Progress</p>
                            </div>
                            <div class="icon">
                                <i class="bi bi-arrow-repeat"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="stats-card">
                        <div class="small-box bg-success">
                            <div class="inner">
                                <h3><?php echo $stats['completed_tasks'] ?? 0; ?></h3>
                                <p>Completed</p>
                            </div>
                            <div class="icon">
                                <i class="bi bi-check-circle"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Profile Form -->
            <div class="content-card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="bi bi-person-gear me-2"></i>
                        Personal Information
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="field_worker_update_profile_handler.php" enctype="multipart/form-data">
                        <!-- Profile Picture -->
                        <div class="profile-picture-container">
                            <?php if (!empty($user_data['profile_pic']) && $user_data['profile_pic'] !== 'profile-pic-placeholder.jpg' && file_exists('uploads/profiles/' . $user_data['profile_pic'])): ?>
                                <img src="uploads/profiles/<?php echo $user_data['profile_pic']; ?>" 
                                     alt="Profile Picture" class="profile-picture" id="profilePreview">
                            <?php else: ?>
                                <div class="profile-picture-placeholder" id="profilePreview">
                                    <?php echo strtoupper(substr($full_name, 0, 1)); ?>
                                </div>
                            <?php endif; ?>
                            <div class="mt-3">
                                <input type="file" class="form-control" name="profile_pic" id="profile_pic" 
                                       accept="image/*" onchange="previewImage(this)">
                                <div class="form-text">Upload a profile picture (JPG, PNG, GIF)</div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="name" class="form-label">Full Name</label>
                                <input type="text" name="name" id="name" class="form-control" 
                                       value="<?php echo htmlspecialchars($user_data['name'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" id="username" class="form-control" 
                                       value="<?php echo htmlspecialchars($user_data['username'] ?? ''); ?>" readonly>
                                <div class="form-text">Username cannot be changed</div>
                            </div>
                        </div>

                            <div class="row">
                            <div class="col-md-12 mb-3">
                                <label for="email" class="form-label">Email Address</label>
                                <input type="email" name="email" id="email" class="form-control" 
                                       value="<?php echo htmlspecialchars($user_data['email'] ?? ''); ?>" required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label for="bio" class="form-label">Bio</label>
                                <textarea name="bio" id="bio" class="form-control" rows="4" 
                                          placeholder="Tell us about yourself..."><?php echo htmlspecialchars($user_data['bio'] ?? ''); ?></textarea>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="role" class="form-label">Role</label>
                                <input type="text" id="role" class="form-control" 
                                       value="<?php echo ucfirst($user_data['role'] ?? ''); ?>" readonly>
                                <div class="form-text">Role cannot be changed</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="created_at" class="form-label">Member Since</label>
                                <input type="text" id="created_at" class="form-control" 
                                       value="<?php echo date('M d, Y', strtotime($user_data['created_at'] ?? '')); ?>" readonly>
                                <div class="form-text">Account creation date</div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-3 mt-4">
                            <a href="field_worker_dashboard.php" class="btn btn-secondary">
                                <i class="bi bi-arrow-left me-2"></i>Back to Dashboard
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-circle me-2"></i>Update Profile
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Marquee Banner -->
    <div class="top-banner-marquee">
        <div class="banner-items">
            <div class="banner-inner-item">
                <h4>Field Worker Profile</h4>
            </div>
            <div class="banner-inner-item">
                <h4>Update Your Information</h4>
            </div>
            <div class="banner-inner-item">
                <h4>Manage Your Account</h4>
            </div>
            <div class="banner-inner-item">
                <h4>Stay Connected</h4>
            </div>
        </div>
        <div class="banner-items">
            <div class="banner-inner-item">
                <h4>Field Worker Profile</h4>
            </div>
            <div class="banner-inner-item">
                <h4>Update Your Information</h4>
            </div>
            <div class="banner-inner-item">
                <h4>Manage Your Account</h4>
            </div>
            <div class="banner-inner-item">
                <h4>Stay Connected</h4>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        // Sidebar toggle functionality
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

        // Profile picture preview
        function previewImage(input) {
            const preview = document.getElementById('profilePreview');
            const file = input.files[0];
            
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    if (preview.tagName === 'IMG') {
                        preview.src = e.target.result;
                    } else {
                        // Replace placeholder with image
                        preview.outerHTML = `<img src="${e.target.result}" alt="Profile Picture" class="profile-picture" id="profilePreview">`;
                    }
                };
                reader.readAsDataURL(file);
            }
        }

        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const name = document.getElementById('name').value.trim();
            const email = document.getElementById('email').value.trim();
            
            if (!name || !email) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Validation Error',
                    text: 'Please fill in all required fields.'
                });
                return;
            }
            
            // Email validation
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Invalid Email',
                    text: 'Please enter a valid email address.'
                });
                return;
            }
        });

        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                if (alert.classList.contains('show')) {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }
            });
        }, 5000);
    </script>
</body>

</html>
