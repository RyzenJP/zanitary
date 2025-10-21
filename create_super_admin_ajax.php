<?php
require_once 'includes/auth_middleware.php';
include 'db.php';

// Set JSON header
header('Content-Type: application/json');

// Check if user is admin
if (!hasRole('admin')) {
    echo json_encode([
        'success' => false,
        'message' => 'Access denied. Only admins can create super admin accounts.'
    ]);
    exit();
}

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method.'
    ]);
    exit();
}

try {
    // Debug: Log the request
    error_log("Super admin creation request received");
    error_log("POST data: " . print_r($_POST, true));
    
    // Get form data
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $name = trim($_POST['name'] ?? '');
    
    error_log("Processed data - Username: $username, Email: $email, Name: $name");
    
    // Validation
    $errors = [];
    
    if (empty($username)) {
        $errors[] = "Username is required";
    } elseif (strlen($username) < 3) {
        $errors[] = "Username must be at least 3 characters";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    if (empty($password)) {
        $errors[] = "Password is required";
    } elseif (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters";
    }
    
    if (empty($name)) {
        $errors[] = "Name is required";
    }
    
    // Check if username or email already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt->bind_param("ss", $username, $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $errors[] = "Username or email already exists";
    }
    
    if (!empty($errors)) {
        echo json_encode([
            'success' => false,
            'message' => 'Validation errors: ' . implode(', ', $errors)
        ]);
        exit();
    }
    
    // Check if role column supports fhsis_super_admin
    $role_check = $conn->query("SHOW COLUMNS FROM users LIKE 'role'");
    if ($role_check && $role_check->num_rows > 0) {
        $column_info = $role_check->fetch_assoc();
        if (strpos($column_info['Type'], 'fhsis_super_admin') === false) {
            // Update the role column to include fhsis_super_admin
            $alter_sql = "ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'field_worker', 'client', 'fhsis_super_admin') NOT NULL";
            if (!$conn->query($alter_sql)) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Failed to update database schema: ' . $conn->error
                ]);
                exit();
            }
        }
    }
    
    // Create super admin account
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $role = 'fhsis_super_admin';
    $is_active = 1;
    $bio = "Super Administrator Account";
    
    error_log("Attempting to create super admin account with role: $role");
    
    $stmt = $conn->prepare("INSERT INTO users (username, email, password, role, name, bio, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
    if (!$stmt) {
        error_log("Prepare failed: " . $conn->error);
        echo json_encode([
            'success' => false,
            'message' => 'Database prepare failed: ' . $conn->error
        ]);
        exit();
    }
    
    $stmt->bind_param("ssssssi", $username, $email, $hashed_password, $role, $name, $bio, $is_active);
    
    if ($stmt->execute()) {
        error_log("Super admin account created successfully");
        $super_admin_id = $conn->insert_id;
        
        // Log the creation (if audit_logs table exists)
        try {
            $admin_username = $_SESSION['username'] ?? 'Unknown';
            $log_sql = "INSERT INTO audit_logs (user_id, action, details, created_at) VALUES (?, ?, ?, NOW())";
            $log_stmt = $conn->prepare($log_sql);
            if ($log_stmt) {
                $action = "Created super admin account";
                $details = "Admin '$admin_username' created super admin account for '$username' ($email)";
                $log_stmt->bind_param("iss", $super_admin_id, $action, $details);
                $log_stmt->execute();
            }
        } catch (Exception $e) {
            // Audit logging failed, but account creation was successful
            error_log("Audit logging failed: " . $e->getMessage());
        }
        
        echo json_encode([
            'success' => true,
            'message' => "Super admin account created successfully! Username: $username, Email: $email"
        ]);
    } else {
        error_log("Execute failed: " . $stmt->error);
        echo json_encode([
            'success' => false,
            'message' => 'Failed to create super admin account: ' . $stmt->error
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

$conn->close();
?>
