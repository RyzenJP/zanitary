<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// Handle form submission for creating new user
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'create_user') {
    $full_name = $_POST['full_name'] ?? '';
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $role = $_POST['role'] ?? '';
    $phone = $_POST['phone'] ?? '';
    
    // Simple validation
    if (!empty($full_name) && !empty($username) && !empty($email) && !empty($role)) {
        $success_message = "User '$full_name' created successfully as $role!";
    } else {
        $error_message = "Please fill in all required fields.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --accent-color: #e74c3c;
            --success-color: #27ae60;
            --warning-color: #f39c12;
            --light-bg: #ecf0f1;
            --dark-text: #2c3e50;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }

        .admin-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            margin: 20px;
            overflow: hidden;
        }

        .admin-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 30px;
            text-align: center;
        }

        .admin-header h1 {
            margin: 0;
            font-size: 2.5rem;
            font-weight: 700;
        }

        .admin-header p {
            margin: 10px 0 0 0;
            opacity: 0.9;
            font-size: 1.1rem;
        }

        .admin-content {
            padding: 40px;
        }

        .back-btn {
            position: fixed;
            top: 20px;
            left: 20px;
            background: var(--secondary-color);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 25px;
            text-decoration: none;
            transition: all 0.3s ease;
            z-index: 1000;
        }

        .back-btn:hover {
            background: #2980b9;
            color: white;
            text-decoration: none;
            transform: scale(1.05);
        }

        .logout-btn {
            position: fixed;
            top: 20px;
            right: 20px;
            background: var(--accent-color);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 25px;
            text-decoration: none;
            transition: all 0.3s ease;
            z-index: 1000;
        }

        .logout-btn:hover {
            background: #c0392b;
            color: white;
            text-decoration: none;
            transform: scale(1.05);
        }

        .alert {
            border-radius: 12px;
            border: none;
            padding: 15px 20px;
            margin-bottom: 25px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid var(--success-color);
        }

        .alert-danger {
            background: #fee;
            color: var(--accent-color);
            border-left: 4px solid var(--accent-color);
        }

        .create-user-section {
            background: var(--light-bg);
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 40px;
        }

        .create-user-section h2 {
            color: var(--dark-text);
            margin-bottom: 25px;
            font-weight: 600;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            color: var(--dark-text);
            font-weight: 600;
            margin-bottom: 8px;
            display: block;
        }

        .form-control, .form-select {
            border: 2px solid #e1e8ed;
            border-radius: 12px;
            padding: 12px 15px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 0.2rem rgba(52, 152, 219, 0.25);
        }

        .btn-create {
            background: linear-gradient(135deg, var(--success-color), #2ecc71);
            border: none;
            color: white;
            padding: 12px 30px;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-create:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            background: linear-gradient(135deg, #2ecc71, var(--success-color));
        }

        .users-table-section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .users-table-section h2 {
            color: var(--dark-text);
            margin-bottom: 25px;
            font-weight: 600;
        }

        .table {
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .table thead th {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            padding: 15px;
            font-weight: 600;
        }

        .table tbody td {
            padding: 15px;
            border-bottom: 1px solid #eee;
            vertical-align: middle;
        }

        .table tbody tr:hover {
            background: #f8f9fa;
        }

        .role-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .role-admin { background: var(--accent-color); color: white; }
        .role-bhw { background: var(--secondary-color); color: white; }
        .role-field-worker { background: var(--warning-color); color: white; }
        .role-client { background: var(--success-color); color: white; }

        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .status-active { background: #d4edda; color: #155724; }
        .status-inactive { background: #f8d7da; color: #721c24; }

        .action-buttons {
            display: flex;
            gap: 8px;
        }

        .btn-edit, .btn-delete {
            padding: 5px 10px;
            border: none;
            border-radius: 6px;
            font-size: 0.8rem;
            transition: all 0.3s ease;
        }

        .btn-edit {
            background: var(--secondary-color);
            color: white;
        }

        .btn-edit:hover {
            background: #2980b9;
            transform: scale(1.05);
        }

        .btn-delete {
            background: var(--accent-color);
            color: white;
        }

        .btn-delete:hover {
            background: #c0392b;
            transform: scale(1.05);
        }

        .search-filter {
            background: var(--light-bg);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
        }

        .search-filter .row {
            align-items: end;
        }

        @media (max-width: 768px) {
            .admin-container {
                margin: 10px;
            }
            
            .admin-content {
                padding: 20px;
            }
            
            .admin-header h1 {
                font-size: 2rem;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <a href="admin_dashboard.php" class="back-btn">
        <i class="fas fa-arrow-left"></i> Back to Dashboard
    </a>

    <a href="admin_logout.php" class="logout-btn">
        <i class="fas fa-sign-out-alt"></i> Logout
    </a>

    <div class="admin-container">
        <div class="admin-header">
            <h1><i class="fas fa-users-cog"></i> Manage Users</h1>
            <p>Create and manage user accounts</p>
        </div>

        <div class="admin-content">
            <?php if (isset($success_message)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <!-- Create New User Section -->
            <div class="create-user-section">
                <h2><i class="fas fa-user-plus"></i> Create New User</h2>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="create_user">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="full_name" class="form-label">Full Name *</label>
                                <input type="text" class="form-control" id="full_name" name="full_name" 
                                       value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="username" class="form-label">Username *</label>
                                <input type="text" class="form-control" id="username" name="username" 
                                       value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="email" class="form-label">Email Address *</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="phone" class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" id="phone" name="phone" 
                                       value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="role" class="form-label">Role *</label>
                                <select class="form-select" id="role" name="role" required>
                                    <option value="">Select Role</option>
                                    <option value="admin" <?php echo ($_POST['role'] ?? '') === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                    <option value="bhw" <?php echo ($_POST['role'] ?? '') === 'bhw' ? 'selected' : ''; ?>>Barangay Health Worker (BHW)</option>
                                    <option value="field-worker" <?php echo ($_POST['role'] ?? '') === 'field-worker' ? 'selected' : ''; ?>>Field Worker</option>
                                    <option value="client" <?php echo ($_POST['role'] ?? '') === 'client' ? 'selected' : ''; ?>>Client</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="password" class="form-label">Password *</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-create">
                        <i class="fas fa-user-plus"></i> Create User
                    </button>
                </form>
            </div>

            <!-- Users Table Section -->
            <div class="users-table-section">
                <h2><i class="fas fa-list"></i> Existing Users</h2>
                
                <!-- Search and Filter -->
                <div class="search-filter">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="search" class="form-label">Search Users</label>
                                <input type="text" class="form-control" id="search" placeholder="Search by name, username, or email">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="filter-role" class="form-label">Filter by Role</label>
                                <select class="form-select" id="filter-role">
                                    <option value="">All Roles</option>
                                    <option value="admin">Admin</option>
                                    <option value="bhw">BHW</option>
                                    <option value="field-worker">Field Worker</option>
                                    <option value="client">Client</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="filter-status" class="form-label">Filter by Status</label>
                                <select class="form-select" id="filter-status">
                                    <option value="">All Status</option>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-secondary w-100" style="margin-top: 32px;">
                                <i class="fas fa-filter"></i> Filter
                            </button>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Phone</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>System Administrator</td>
                                <td>admin</td>
                                <td>admin@sanitary.com</td>
                                <td><span class="role-badge role-admin">Admin</span></td>
                                <td>+63 912 345 6789</td>
                                <td><span class="status-badge status-active">Active</span></td>
                                <td>2024-01-15</td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-edit"><i class="fas fa-edit"></i></button>
                                        <button class="btn btn-delete"><i class="fas fa-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td>Maria Santos</td>
                                <td>maria.bhw</td>
                                <td>maria@sanitary.com</td>
                                <td><span class="role-badge role-bhw">BHW</span></td>
                                <td>+63 923 456 7890</td>
                                <td><span class="status-badge status-active">Active</span></td>
                                <td>2024-01-20</td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-edit"><i class="fas fa-edit"></i></button>
                                        <button class="btn btn-delete"><i class="fas fa-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td>Juan Dela Cruz</td>
                                <td>juan.worker</td>
                                <td>juan@sanitary.com</td>
                                <td><span class="role-badge role-field-worker">Field Worker</span></td>
                                <td>+63 934 567 8901</td>
                                <td><span class="status-badge status-active">Active</span></td>
                                <td>2024-01-18</td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-edit"><i class="fas fa-edit"></i></button>
                                        <button class="btn btn-delete"><i class="fas fa-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td>Ana Reyes</td>
                                <td>ana.client</td>
                                <td>ana@email.com</td>
                                <td><span class="role-badge role-client">Client</span></td>
                                <td>+63 945 678 9012</td>
                                <td><span class="status-badge status-active">Active</span></td>
                                <td>2024-01-22</td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-edit"><i class="fas fa-edit"></i></button>
                                        <button class="btn btn-delete"><i class="fas fa-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td>Pedro Martinez</td>
                                <td>pedro.bhw</td>
                                <td>pedro@sanitary.com</td>
                                <td><span class="role-badge role-bhw">BHW</span></td>
                                <td>+63 956 789 0123</td>
                                <td><span class="status-badge status-inactive">Inactive</span></td>
                                <td>2024-01-25</td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-edit"><i class="fas fa-edit"></i></button>
                                        <button class="btn btn-delete"><i class="fas fa-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

