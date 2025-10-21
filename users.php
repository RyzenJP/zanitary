<?php
require_once 'includes/auth_middleware.php';
include('db.php');

// Initialize dashboard protection for user management
initDashboardProtection('admin');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check database connection
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// Check if is_active column exists
function columnExists($conn, $table, $column) {
    $result = $conn->query("SHOW COLUMNS FROM $table LIKE '$column'");
    return $result->num_rows > 0;
}

$is_active_column_exists = columnExists($conn, 'users', 'is_active');

// Function to update user role
function updateUserRole($userId, $newRole) {
    global $conn;
    $stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
    if (!$stmt) {
        error_log("Prepare failed: " . $conn->error);
        return false;
    }
    $stmt->bind_param("si", $newRole, $userId);
    return $stmt->execute();
}

// Function to toggle user activation status
function toggleUserActivation($userIds, $activate = false) {
    global $conn, $is_active_column_exists;

    if ($is_active_column_exists) {
        $placeholders = implode(',', array_fill(0, count($userIds), '?'));
        $types = str_repeat('i', count($userIds));

        if ($activate) {
            $query = "UPDATE users SET is_active = 1, deactivated_at = NULL WHERE id IN ($placeholders)";
        } else {
            $query = "UPDATE users SET is_active = 0, deactivated_at = NOW() WHERE id IN ($placeholders)";
        }

        $stmt = $conn->prepare($query);
        if (!$stmt) {
            error_log("Prepare failed: " . $conn->error);
            return false;
        }
        $stmt->bind_param($types, ...$userIds);
        return $stmt->execute();
    }
    return false;
}

// Handle POST request for updating user roles
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['userId'], $_POST['role'])) {
    $userId = (int)$_POST['userId'];
    $newRole = $_POST['role'];

    if (updateUserRole($userId, $newRole)) {
        echo 'success';
    } else {
        echo 'error';
    }
    exit();
}

// Handle POST request for deactivating users (single and bulk)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['deactivateUsers']) || isset($_POST['deactivate_users']))) {
    $userIds = [];

    if (isset($_POST['deactivateUsers'])) {
        $userIds = is_array($_POST['deactivateUsers']) ? $_POST['deactivateUsers'] : [$_POST['deactivateUsers']];
    } elseif (isset($_POST['selected_users'])) {
        $userIds = is_array($_POST['selected_users']) ? $_POST['selected_users'] : [$_POST['selected_users']];
    }

    // Sanitize user IDs
    $userIds = array_map('intval', $userIds);
    $userIds = array_filter($userIds);

    if (!empty($userIds)) {
        if ($is_active_column_exists && toggleUserActivation($userIds, false)) {
            if (isset($_POST['deactivateUsers'])) {
                echo 'success';
                exit();
            } else {
                $_SESSION['message'] = 'Users deactivated successfully';
                header('Location: users.php');
                exit();
            }
        }
    }

    if (isset($_POST['deactivateUsers'])) {
        echo 'error';
        exit();
    }
}

// Handle POST request for activating users (single and bulk)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['activateUsers']) || isset($_POST['activate_users']))) {
    $userIds = [];

    if (isset($_POST['activateUsers'])) {
        $userIds = is_array($_POST['activateUsers']) ? $_POST['activateUsers'] : [$_POST['activateUsers']];
    } elseif (isset($_POST['selected_users'])) {
        $userIds = is_array($_POST['selected_users']) ? $_POST['selected_users'] : [$_POST['selected_users']];
    }

    // Sanitize user IDs
    $userIds = array_map('intval', $userIds);
    $userIds = array_filter($userIds);

    if (!empty($userIds)) {
        if ($is_active_column_exists && toggleUserActivation($userIds, true)) {
            if (isset($_POST['activateUsers'])) {
                echo 'success';
                exit();
            } else {
                $_SESSION['message'] = 'Users activated successfully';
                header('Location: users.php');
                exit();
            }
        }
    }

    if (isset($_POST['activateUsers'])) {
        echo 'error';
        exit();
    }
}

// Build the query based on filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'active';
$query = "SELECT * FROM users";

if ($is_active_column_exists) {
    if ($filter === 'active') {
        $query .= " WHERE is_active = 1";
    } elseif ($filter === 'inactive') {
        $query .= " WHERE is_active = 0";
    }
}

$query .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($query);
if (!$stmt) {
    die("Error preparing query: " . $conn->error);
}

if (!$stmt->execute()) {
    die("Error executing query: " . $stmt->error);
}

$result = $stmt->get_result();
if (!$result) {
    die("Error getting result set: " . $stmt->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        .role-badge {
            font-weight: 600;
            padding: 0.35em 0.65em;
            border-radius: 0.25rem;
        }
        .table th, .table td {
            vertical-align: middle;
            padding: 12px 15px;
        }
        .table thead th {
            background-color: #f8f9fa;
            font-weight: 600;
        }
        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }
        html, body {
            height: 100%;
        }
        .main-panel {
            min-height: calc(100% - 56px);
            display: flex;
            flex-direction: column;
        }
        .content-wrapper {
            flex: 1;
        }
        footer {
            margin-top: auto;
        }
        .is-invalid {
            border-color: #dc3545;
        }
        .invalid-feedback {
            color: #dc3545;
            font-size: 0.875em;
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>
    <?php include 'sidebar.php'; ?>

    <div class="main-panel">
        <div class="content-wrapper">
            <div class="full-width">
                <?php if (isset($_SESSION['message'])): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($_SESSION['message']);
                                                    unset($_SESSION['message']); ?></div>
                <?php endif; ?>

                <div class="card shadow rounded-3">
                    <div class="card-body">
                        <p class="card-title mb-0">Users List</p>
                        <div class="d-flex justify-content-between mb-3">
                            <div class="input-group" style="width: 300px;">
                                <input type="text" id="searchInput" class="form-control" placeholder="Search by username or email..." oninput="filterUsers()">
                            </div>
                            <div class="btn-group">
                                <a href="?filter=all" class="btn btn-outline-secondary <?= $filter === 'all' ? 'active' : '' ?>">All Users</a>
                                <a href="?filter=active" class="btn btn-outline-success <?= $filter === 'active' ? 'active' : '' ?>">Active</a>
                                <a href="?filter=inactive" class="btn btn-outline-warning <?= $filter === 'inactive' ? 'active' : '' ?>">Inactive</a>
                            </div>
                        </div>
                    </div>
                </div>

                <form action="users.php" method="POST" id="usersForm">
                    <div class="card shadow rounded-3 mt-3">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped table-borderless">
                                    <thead>
                                        <tr>
                                            <th><input type="checkbox" id="selectAll" onclick="selectAllUsers()"></th>
                                            <th>Profile Picture</th>
                                            <th>Username</th>
                                            <th>Email</th>
                                            <th>Role</th>
                                            <th>Bio</th>
                                            <th>Created At</th>
                                            <?php if ($is_active_column_exists): ?>
                                                <th>Status</th>
                                            <?php endif; ?>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="userList">
                                        <?php if ($result->num_rows > 0): ?>
                                            <?php while ($user = $result->fetch_assoc()): ?>
                                                <tr>
                                                    <td><input type="checkbox" name="selected_users[]" value="<?= htmlspecialchars($user['id'] ?? '') ?>"></td>
                                                    <td>
                                                        <?php if (!empty($user['profile_pic']) && file_exists('uploads/' . ($user['profile_pic'] ?? ''))): ?>
                                                            <img src="uploads/<?= htmlspecialchars($user['profile_pic'] ?? '') ?>" alt="Profile Picture" width="50" height="50" class="rounded-circle">
                                                        <?php else: ?>
                                                            <i class="bi bi-person-circle" style="font-size: 24px;"></i>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?= htmlspecialchars($user['username'] ?? '') ?></td>
                                                    <td><?= htmlspecialchars($user['email'] ?? '') ?></td>
                                                    <td>
                                                        <span class="role-badge 
                                                            <?= ($user['role'] ?? '') === 'admin' ? 'text-danger' : (($user['role'] ?? '') === 'client' ? 'text-primary' : 'text-success') ?>">
                                                            <?= ucfirst(htmlspecialchars($user['role'] ?? '')) ?>
                                                        </span>
                                                    </td>
                                                    <td><?= htmlspecialchars($user['bio'] ?? '') ?></td>
                                                    <td><?= date('M d, Y H:i', strtotime($user['created_at'] ?? 'now')) ?></td>
                                                    <?php if ($is_active_column_exists): ?>
                                                        <td>
                                                            <span class="badge <?= ($user['is_active'] ?? 0) ? 'bg-success' : 'bg-secondary' ?>">
                                                                <?= ($user['is_active'] ?? 0) ? 'Active' : 'Inactive' ?>
                                                                <?php if (!$user['is_active'] && !empty($user['deactivated_at'])): ?>
                                                                    <br><small><?= date('M d, Y', strtotime($user['deactivated_at'])) ?></small>
                                                                <?php endif; ?>
                                                            </span>
                                                        </td>
                                                    <?php endif; ?>
                                                    <td>
                                                        <?php if ($is_active_column_exists): ?>
                                                            <?php if ($user['is_active']): ?>
                                                                <button type="button" class="btn btn-warning btn-sm" onclick="deactivateUser(<?= htmlspecialchars($user['id'] ?? '') ?>)">
                                                                    <i class="bi bi-person-x"></i> Deactivate
                                                                </button>
                                                            <?php else: ?>
                                                                <button type="button" class="btn btn-success btn-sm" onclick="activateUser(<?= htmlspecialchars($user['id'] ?? '') ?>)">
                                                                    <i class="bi bi-person-check"></i> Activate
                                                                </button>
                                                            <?php endif; ?>
                                                        <?php else: ?>
                                                            <button type="button" class="btn btn-secondary btn-sm" disabled title="Activation not enabled">
                                                                <i class="bi bi-trash"></i> Delete
                                                            </button>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="9" class="text-center">No users found</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <?php if ($is_active_column_exists && $result->num_rows > 0): ?>
                        <div class="d-flex justify-content-between mt-3 mb-5">
                            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
                                <i class="bi bi-plus-circle"></i> Add User
                            </button>
                            <div>
                                <?php if ($filter !== 'active'): ?>
                                    <button type="submit" name="activate_users" class="btn btn-success me-2" onclick="return confirmBulkAction('activate')">
                                        <i class="bi bi-person-check"></i> Activate Selected
                                    </button>
                                <?php endif; ?>
                                <?php if ($filter !== 'inactive'): ?>
                                    <button type="submit" name="deactivate_users" class="btn btn-warning" onclick="return confirmBulkAction('deactivate')">
                                        <i class="bi bi-person-x"></i> Deactivate Selected
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </form>
            </div>
            <?php include 'footer.php'; ?>
        </div>
    </div>

    <!-- Add User Modal -->
    <div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addUserModalLabel">Add New User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="addUserForm" action="add_user_action.php" method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <?php if (isset($_SESSION['error'])): ?>
                            <div class="alert alert-danger"><?= $_SESSION['error'];
                                                            unset($_SESSION['error']); ?></div>
                        <?php endif; ?>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name" class="form-label">Full Name *</label>
                                    <input type="text" class="form-control" id="name" name="name" required minlength="2">
                                    <div class="invalid-feedback">Full name must be at least 2 characters</div>
                                </div>
                                <div class="mb-3">
                                    <label for="username" class="form-label">Username *</label>
                                    <input type="text" class="form-control" id="username" name="username" required minlength="3">
                                    <div class="invalid-feedback">Username must be at least 3 characters</div>
                                </div>
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email *</label>
                                    <input type="email" class="form-control" id="email" name="email" required>
                                    <div class="invalid-feedback">Please enter a valid email</div>
                                </div>
                                <div class="mb-3">
                                    <label for="password" class="form-label">Password *</label>
                                    <input type="password" class="form-control" id="password" name="password" required minlength="6">
                                    <div class="invalid-feedback">Password must be at least 6 characters</div>
                                </div>
                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label">Confirm Password *</label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="6">
                                    <div class="invalid-feedback">Passwords must match</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="role" class="form-label">Role *</label>
                                    <select class="form-select" id="role" name="role" required>
                                        <option value="">Select Role</option>
                                        <option value="admin">Admin</option>
                                        <option value="fhsis_super_admin">FHSIS Super Admin</option>
                                        <option value="field_worker">Field Worker</option>
                                        <option value="bhw">Barangay Health Worker (BHW)</option>
                                        <option value="client" selected>Client</option>
                                    </select>
                                    <div class="invalid-feedback">Please select a role</div>
                                </div>
                                <div class="mb-3">
                                    <label for="bio" class="form-label">Bio</label>
                                    <textarea class="form-control" id="bio" name="bio" rows="3"></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="profile_pic" class="form-label">Profile Picture</label>
                                    <input type="file" class="form-control" id="profile_pic" name="profile_pic" accept="image/jpeg, image/png, image/gif">
                                    <small class="text-muted">Max size: 2MB (JPEG, PNG, GIF)</small>
                                    <div class="invalid-feedback">Image must be less than 2MB</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary mt-3">Add User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        // Add User Form Validation
        document.getElementById('addUserForm').addEventListener('submit', function(e) {
            // Clear previous errors
            document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
            
            // Validate name field
            const name = document.getElementById('name');
            if (name.value.trim().length < 2) {
                e.preventDefault();
                name.classList.add('is-invalid');
                Swal.fire({
                    icon: 'error',
                    title: 'Invalid Name',
                    text: 'Full name must be at least 2 characters',
                    confirmButtonText: 'OK'
                });
                return;
            }
            
            // Validate password match
            const password = document.getElementById('password');
            const confirmPassword = document.getElementById('confirm_password');
            
            if (password.value !== confirmPassword.value) {
                e.preventDefault();
                confirmPassword.classList.add('is-invalid');
                Swal.fire({
                    icon: 'error',
                    title: 'Password Mismatch',
                    text: 'Password and Confirm Password must match',
                    confirmButtonText: 'OK'
                });
                return;
            }
            
            // Validate password strength
            if (password.value.length < 6) {
                e.preventDefault();
                password.classList.add('is-invalid');
                Swal.fire({
                    icon: 'error',
                    title: 'Weak Password',
                    text: 'Password must be at least 6 characters',
                    confirmButtonText: 'OK'
                });
                return;
            }
            
            // Validate file size (client-side)
            const profilePic = document.getElementById('profile_pic');
            if (profilePic.files.length > 0) {
                const fileSize = profilePic.files[0].size / 1024 / 1024; // in MB
                if (fileSize > 2) {
                    e.preventDefault();
                    profilePic.classList.add('is-invalid');
                    Swal.fire({
                        icon: 'error',
                        title: 'File Too Large',
                        text: 'Profile picture must be less than 2MB',
                        confirmButtonText: 'OK'
                    });
                    return;
                }
            }
        });

        // Show success/error messages when modal is shown
        $('#addUserModal').on('show.bs.modal', function() {
            <?php if (isset($_SESSION['message'])): ?>
                Swal.fire({
                    icon: 'success',
                    title: 'Success',
                    text: '<?= $_SESSION['message'] ?>',
                    confirmButtonText: 'OK'
                });
                <?php unset($_SESSION['message']); ?>
            <?php endif; ?>
        });

        function confirmBulkAction(action) {
            const checkboxes = document.querySelectorAll('input[name="selected_users[]"]:checked');
            if (checkboxes.length === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'No users selected',
                    text: `Please select at least one user to ${action}.`,
                    confirmButtonText: 'OK'
                });
                return false;
            }
            
            const actionText = action === 'activate' ? 'activate' : 'deactivate';
            const confirmText = action === 'activate' ? 
                'You are about to activate selected user(s). They will be able to access the system again.' :
                'You are about to deactivate selected user(s). They will not be able to access the system.';
                
            return Swal.fire({
                title: 'Are you sure?',
                text: confirmText,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: action === 'activate' ? '#28a745' : '#ffc107',
                cancelButtonColor: '#3085d6',
                confirmButtonText: `Yes, ${actionText}!`
            }).then((result) => {
                return result.isConfirmed;
            });
        }

        function selectAllUsers() {
            const isChecked = document.getElementById('selectAll').checked;
            document.querySelectorAll('input[type="checkbox"][name="selected_users[]"]').forEach(cb => {
                cb.checked = isChecked;
            });
        }

        function filterUsers() {
            const searchInput = document.getElementById('searchInput').value.toLowerCase();
            const rows = document.querySelectorAll('#userList tr');

            rows.forEach(row => {
                if (row.cells.length > 3) { // Ensure row has enough cells
                    const username = row.cells[2].textContent.toLowerCase();
                    const email = row.cells[3].textContent.toLowerCase();
                    if (username.includes(searchInput) || email.includes(searchInput)) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                }
            });
        }

        function deactivateUser(userId) {
            Swal.fire({
                title: 'Are you sure?',
                text: "This will deactivate the user and prevent them from accessing the system!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ffc107',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, deactivate!'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('users.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: `deactivateUsers[]=${userId}`
                        })
                        .then(response => response.text())
                        .then(data => {
                            if (data === 'success') {
                                Swal.fire({
                                    title: 'Deactivated!',
                                    text: 'User has been deactivated.',
                                    icon: 'success',
                                    confirmButtonText: 'OK'
                                }).then(() => {
                                    window.location.reload();
                                });
                            } else {
                                Swal.fire({
                                    title: 'Error!',
                                    text: 'Failed to deactivate user.',
                                    icon: 'error',
                                    confirmButtonText: 'OK'
                                });
                            }
                        })
                        .catch(error => {
                            Swal.fire({
                                title: 'Error!',
                                text: 'An error occurred while deactivating the user.',
                                icon: 'error',
                                confirmButtonText: 'OK'
                            });
                        });
                }
            });
        }

        function activateUser(userId) {
            Swal.fire({
                title: 'Are you sure?',
                text: "This will activate the user and allow them to access the system again!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, activate!'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('users.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: `activateUsers[]=${userId}`
                        })
                        .then(response => response.text())
                        .then(data => {
                            if (data === 'success') {
                                Swal.fire({
                                    title: 'Activated!',
                                    text: 'User has been activated.',
                                    icon: 'success',
                                    confirmButtonText: 'OK'
                                }).then(() => {
                                    window.location.reload();
                                });
                            } else {
                                Swal.fire({
                                    title: 'Error!',
                                    text: 'Failed to activate user.',
                                    icon: 'error',
                                    confirmButtonText: 'OK'
                                });
                            }
                        })
                        .catch(error => {
                            Swal.fire({
                                title: 'Error!',
                                text: 'An error occurred while activating the user.',
                                icon: 'error',
                                confirmButtonText: 'OK'
                            });
                        });
                }
            });
        }
    </script>
</body>
</html>