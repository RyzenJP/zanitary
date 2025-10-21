<?php
require_once 'includes/auth_middleware.php';
include('db.php');

// Initialize dashboard protection for admins
initDashboardProtection('admin');

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $response = ['success' => false, 'message' => ''];

    try {
        switch ($_POST['action']) {
            case 'create_user':
                $response = handleCreateUser($conn);
                break;
            case 'update_user':
                $response = handleUpdateUser($conn);
                break;
            case 'delete_user':
                $response = handleDeleteUser($conn);
                break;
            case 'toggle_user_status':
                $response = handleToggleUserStatus($conn);
                break;
            case 'create_field_worker':
                $response = handleCreateFieldWorker($conn);
                break;
            case 'update_field_worker':
                $response = handleUpdateFieldWorker($conn);
                break;
            case 'delete_field_worker':
                $response = handleDeleteFieldWorker($conn);
                break;
            case 'grant_permission':
                $response = handleGrantPermission($conn);
                break;
            case 'submit_fhsis_report':
                $response = handleSubmitFHSISReport($conn);
                break;
        }
    } catch (Exception $e) {
        error_log("Action error: " . $e->getMessage());
        $response['message'] = 'An error occurred while processing the request.';
    }

    // Return JSON response for AJAX requests
    if (isset($_POST['ajax']) && $_POST['ajax'] === 'true') {
        header('Content-Type: application/json');
        echo json_encode($response);
        exit();
    }
}

// User Management Functions
function handleCreateUser($conn)
{
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = trim($_POST['role'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validation
    if (empty($username) || empty($email) || empty($role) || empty($password)) {
        return ['success' => false, 'message' => 'All required fields must be filled.'];
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'message' => 'Please enter a valid email address.'];
    }

    if ($password !== $confirm_password) {
        return ['success' => false, 'message' => 'Passwords do not match.'];
    }

    if (strlen($password) < 6) {
        return ['success' => false, 'message' => 'Password must be at least 6 characters long.'];
    }

    // Validate role
    $allowed_roles = ['admin', 'field_worker', 'client', 'bhw', 'fhsis_super_admin'];
    if (!in_array($role, $allowed_roles)) {
        return ['success' => false, 'message' => 'Invalid role selected.'];
    }

    // Check if username already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        return ['success' => false, 'message' => 'Username already exists.'];
    }
    $stmt->close();

    // Check if email already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        return ['success' => false, 'message' => 'Email address already exists.'];
    }
    $stmt->close();

    // Create user
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (username, email, password, role, is_active, created_at) VALUES (?, ?, ?, ?, 1, NOW())");
    $stmt->bind_param("ssss", $username, $email, $hashed_password, $role);

    if ($stmt->execute()) {
        $user_id = $conn->insert_id;
        $stmt->close();

        // If role is 'client', also add to clients table
        if ($role === 'client') {
            $stmt2 = $conn->prepare("INSERT INTO clients (name, email, password, created_at) VALUES (?, ?, ?, NOW())");
            $stmt2->bind_param("sss", $username, $email, $hashed_password);
            $stmt2->execute();
            $stmt2->close();
        }

        return ['success' => true, 'message' => "User '$username' has been created successfully as $role!"];
    } else {
        return ['success' => false, 'message' => 'An error occurred while creating the user.'];
    }
}

function handleUpdateUser($conn)
{
    $user_id = (int)($_POST['user_id'] ?? 0);
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = trim($_POST['role'] ?? '');
    $is_active = (int)($_POST['is_active'] ?? 1);
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($user_id <= 0) {
        return ['success' => false, 'message' => 'Invalid user ID.'];
    }

    if (empty($username) || empty($email) || empty($role)) {
        return ['success' => false, 'message' => 'Username, email, and role are required.'];
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'message' => 'Please enter a valid email address.'];
    }

    if (!empty($password) && $password !== $confirm_password) {
        return ['success' => false, 'message' => 'Passwords do not match.'];
    }

    if (!empty($password) && strlen($password) < 6) {
        return ['success' => false, 'message' => 'Password must be at least 6 characters long.'];
    }

    // Validate role
    $allowed_roles = ['admin', 'field_worker', 'client', 'bhw', 'fhsis_super_admin'];
    if (!in_array($role, $allowed_roles)) {
        return ['success' => false, 'message' => 'Invalid role selected.'];
    }

    // Check if username exists for other users
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
    $stmt->bind_param("si", $username, $user_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        return ['success' => false, 'message' => 'Username already exists.'];
    }
    $stmt->close();

    // Check if email exists for other users
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $stmt->bind_param("si", $email, $user_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        return ['success' => false, 'message' => 'Email address already exists.'];
    }
    $stmt->close();

    // Update user
    if (!empty($password)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET username = ?, email = ?, role = ?, is_active = ?, password = ? WHERE id = ?");
        $stmt->bind_param("sssisi", $username, $email, $role, $is_active, $hashed_password, $user_id);
    } else {
        $stmt = $conn->prepare("UPDATE users SET username = ?, email = ?, role = ?, is_active = ? WHERE id = ?");
        $stmt->bind_param("sssii", $username, $email, $role, $is_active, $user_id);
    }

    if ($stmt->execute()) {
        $stmt->close();
        return ['success' => true, 'message' => "User '$username' has been updated successfully!"];
    } else {
        return ['success' => false, 'message' => 'An error occurred while updating the user.'];
    }
}

function handleDeleteUser($conn)
{
    $user_id = (int)($_POST['user_id'] ?? 0);

    if ($user_id <= 0) {
        return ['success' => false, 'message' => 'Invalid user ID.'];
    }

    // Get user info before deletion
    $stmt = $conn->prepare("SELECT username, role FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        return ['success' => false, 'message' => 'User not found.'];
    }

    $user = $result->fetch_assoc();
    $username = $user['username'];
    $role = $user['role'];
    $stmt->close();

    // Prevent deletion of the current admin user
    if ($user_id == $_SESSION['user_id']) {
        return ['success' => false, 'message' => 'You cannot delete your own account.'];
    }

    // Delete the user
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);

    if ($stmt->execute()) {
        $stmt->close();
        return ['success' => true, 'message' => "User '$username' has been deleted successfully!"];
    } else {
        return ['success' => false, 'message' => 'An error occurred while deleting the user.'];
    }
}

function handleToggleUserStatus($conn)
{
    $user_id = (int)($_POST['user_id'] ?? 0);
    $current_status = (int)($_POST['current_status'] ?? 0);

    if ($user_id <= 0) {
        return ['success' => false, 'message' => 'Invalid user ID.'];
    }

    // Get user info
    $stmt = $conn->prepare("SELECT COALESCE(username, 'Unknown User') as username, role FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        return ['success' => false, 'message' => 'User not found.'];
    }

    $user = $result->fetch_assoc();
    $username = $user['username'];
    $role = $user['role'] ?? 'unknown';
    $stmt->close();

    // Prevent deactivation of the current admin user
    if ($user_id == $_SESSION['user_id']) {
        return ['success' => false, 'message' => 'You cannot deactivate your own account.'];
    }

    // Toggle the status
    $new_status = $current_status == 1 ? 0 : 1;
    $status_text = $new_status == 1 ? 'activated' : 'deactivated';

    $stmt = $conn->prepare("UPDATE users SET is_active = ?, deactivated_at = ? WHERE id = ?");
    $deactivated_at = $new_status == 0 ? date('Y-m-d H:i:s') : null;
    $stmt->bind_param("isi", $new_status, $deactivated_at, $user_id);

    if ($stmt->execute()) {
        $stmt->close();
        $action_text = $new_status == 1 ? 'activated' : 'deactivated';
        return ['success' => true, 'message' => "User account '$username' has been $action_text successfully!"];
    } else {
        return ['success' => false, 'message' => 'An error occurred while updating the user status.'];
    }
}

// Field Worker Management Functions
function handleCreateFieldWorker($conn)
{
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $permission_level = trim($_POST['permission_level'] ?? 'basic');
    $status = (int)($_POST['status'] ?? 1);
    $notes = trim($_POST['notes'] ?? '');

    // Validation
    if (empty($username) || empty($email) || empty($password)) {
        return ['success' => false, 'message' => 'All required fields must be filled.'];
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'message' => 'Please enter a valid email address.'];
    }

    if ($password !== $confirm_password) {
        return ['success' => false, 'message' => 'Passwords do not match.'];
    }

    if (strlen($password) < 6) {
        return ['success' => false, 'message' => 'Password must be at least 6 characters long.'];
    }

    // Check if username already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        return ['success' => false, 'message' => 'Username already exists.'];
    }
    $stmt->close();

    // Check if email already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        return ['success' => false, 'message' => 'Email address already exists.'];
    }
    $stmt->close();

    // Create user
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (username, email, password, role, is_active, created_at) VALUES (?, ?, ?, 'field_worker', ?, NOW())");
    $stmt->bind_param("sssi", $username, $email, $hashed_password, $status);

    if ($stmt->execute()) {
        $user_id = $conn->insert_id;

        // Create field worker record
        $stmt2 = $conn->prepare("INSERT INTO field_workers (user_id, permission_level, notes, created_at) VALUES (?, ?, ?, NOW())");
        $stmt2->bind_param("iss", $user_id, $permission_level, $notes);
        $stmt2->execute();
        $stmt2->close();

        $stmt->close();
        return ['success' => true, 'message' => "Field worker '$username' has been created successfully!"];
    } else {
        return ['success' => false, 'message' => 'An error occurred while creating the field worker.'];
    }
}

function handleUpdateFieldWorker($conn)
{
    $worker_id = (int)($_POST['field_worker_id'] ?? 0);
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $permission_level = trim($_POST['permission_level'] ?? 'basic');
    $status = (int)($_POST['status'] ?? 1);
    $notes = trim($_POST['notes'] ?? '');

    if ($worker_id <= 0) {
        return ['success' => false, 'message' => 'Invalid field worker ID.'];
    }

    if (empty($username) || empty($email)) {
        return ['success' => false, 'message' => 'Username and email are required.'];
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'message' => 'Please enter a valid email address.'];
    }

    if (!empty($password) && $password !== $confirm_password) {
        return ['success' => false, 'message' => 'Passwords do not match.'];
    }

    if (!empty($password) && strlen($password) < 6) {
        return ['success' => false, 'message' => 'Password must be at least 6 characters long.'];
    }

    // Check if username exists for other users
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
    $stmt->bind_param("si", $username, $worker_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        return ['success' => false, 'message' => 'Username already exists.'];
    }
    $stmt->close();

    // Check if email exists for other users
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $stmt->bind_param("si", $email, $worker_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        return ['success' => false, 'message' => 'Email address already exists.'];
    }
    $stmt->close();

    // Update user
    if (!empty($password)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET username = ?, email = ?, password = ?, is_active = ? WHERE id = ?");
        $stmt->bind_param("sssii", $username, $email, $hashed_password, $status, $worker_id);
    } else {
        $stmt = $conn->prepare("UPDATE users SET username = ?, email = ?, is_active = ? WHERE id = ?");
        $stmt->bind_param("ssii", $username, $email, $status, $worker_id);
    }

    if ($stmt->execute()) {
        // Update or create field worker record
        $stmt2 = $conn->prepare("INSERT INTO field_workers (user_id, permission_level, notes, updated_at) VALUES (?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE permission_level = ?, notes = ?, updated_at = NOW()");
        $stmt2->bind_param("issss", $worker_id, $permission_level, $notes, $permission_level, $notes);
        $stmt2->execute();
        $stmt2->close();

        $stmt->close();
        return ['success' => true, 'message' => "Field worker '$username' has been updated successfully!"];
    } else {
        return ['success' => false, 'message' => 'An error occurred while updating the field worker.'];
    }
}

function handleDeleteFieldWorker($conn)
{
    $worker_id = (int)($_POST['field_worker_id'] ?? 0);

    if ($worker_id <= 0) {
        return ['success' => false, 'message' => 'Invalid field worker ID.'];
    }

    // Get worker info for logging
    $stmt = $conn->prepare("SELECT username FROM users WHERE id = ? AND role = 'field_worker'");
    $stmt->bind_param("i", $worker_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        return ['success' => false, 'message' => 'Field worker not found.'];
    }

    $worker = $result->fetch_assoc();
    $username = $worker['name'];
    $stmt->close();

    // Delete field worker record first
    $stmt = $conn->prepare("DELETE FROM field_workers WHERE user_id = ?");
    $stmt->bind_param("i", $worker_id);
    $stmt->execute();
    $stmt->close();

    // Delete user
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'field_worker'");
    $stmt->bind_param("i", $worker_id);

    if ($stmt->execute()) {
        $stmt->close();
        return ['success' => true, 'message' => "Field worker '$username' has been deleted successfully!"];
    } else {
        return ['success' => false, 'message' => 'An error occurred while deleting the field worker.'];
    }
}

function handleGrantPermission($conn)
{
    $worker_id = (int)($_POST['field_worker_id'] ?? 0);
    $permission_level = trim($_POST['permission_level'] ?? '');

    if ($worker_id <= 0) {
        return ['success' => false, 'message' => 'Invalid field worker ID.'];
    }

    if (empty($permission_level)) {
        return ['success' => false, 'message' => 'Permission level is required.'];
    }

    $allowed_permissions = ['basic', 'advanced', 'admin'];
    if (!in_array($permission_level, $allowed_permissions)) {
        return ['success' => false, 'message' => 'Invalid permission level.'];
    }

    // Update or create field worker record
    $stmt = $conn->prepare("INSERT INTO field_workers (user_id, permission_level, updated_at) VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE permission_level = ?, updated_at = NOW()");
    $stmt->bind_param("iss", $worker_id, $permission_level, $permission_level);

    if ($stmt->execute()) {
        $stmt->close();
        return ['success' => true, 'message' => 'Permission has been granted successfully!'];
    } else {
        return ['success' => false, 'message' => 'An error occurred while granting permission.'];
    }
}

function handleSubmitFHSISReport($conn)
{
    // Check if user is logged in
    if (!isset($_SESSION['username']) || empty($_SESSION['username'])) {
        error_log("FHSIS Report Error: User not logged in");
        return ['success' => false, 'message' => 'User not logged in. Please log in again.'];
    }

    $username = $_SESSION['username'];
    error_log("FHSIS Report - User: " . $username);

    try {
        // Debug: Log the POST data
        error_log("FHSIS Report POST data: " . print_r($_POST, true));
        error_log("FHSIS Report AJAX flag: " . ($_POST['ajax'] ?? 'not set'));

        // Validate required fields
        $required_fields = ['quarter', 'year', 'projected_population', 'projected_households'];
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("Please fill in all required fields. Missing: " . $field);
            }
        }

        // Check if table exists
        $table_check = $conn->query("SHOW TABLES LIKE 'fhsis_reports'");
        if (!$table_check || $table_check->num_rows == 0) {
            throw new Exception("FHSIS Reports table does not exist. Please run create_fhsis_table.php first.");
        }

        // Insert report into database
        $stmt = $conn->prepare("
            INSERT INTO fhsis_reports (
                quarter, year, projected_population, projected_households,
                basic_water_supply_total, basic_water_supply_percentage,
                level1_water_total, level1_water_percentage,
                level2_water_total, level2_water_percentage,
                level3_water_total, level3_water_percentage,
                safe_drinking_water_total, safe_drinking_water_percentage,
                basic_sanitation_total, basic_sanitation_percentage,
                septic_tank_total, septic_tank_percentage,
                sewer_system_total, sewer_system_percentage,
                vip_latrine_total, vip_latrine_percentage,
                safe_sanitation_total, safe_sanitation_percentage,
                solid_waste_total, solid_waste_percentage,
                complete_sanitation_total, complete_sanitation_percentage,
                total_barangays, zod_barangays, zod_barangays_percentage,
                total_municipalities, zod_municipalities, zod_municipalities_percentage,
                submitted_by, status, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");

        if (!$stmt) {
            throw new Exception("Prepare statement failed: " . $conn->error);
        }

        $stmt->bind_param(
            "siiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiii",
            $_POST['quarter'],
            $_POST['year'],
            $_POST['projected_population'],
            $_POST['projected_households'],
            $_POST['basic_water_supply_total'],
            $_POST['basic_water_supply_percentage'],
            $_POST['level1_water_total'],
            $_POST['level1_water_percentage'],
            $_POST['level2_water_total'],
            $_POST['level2_water_percentage'],
            $_POST['level3_water_total'],
            $_POST['level3_water_percentage'],
            $_POST['safe_drinking_water_total'],
            $_POST['safe_drinking_water_percentage'],
            $_POST['basic_sanitation_total'],
            $_POST['basic_sanitation_percentage'],
            $_POST['septic_tank_total'],
            $_POST['septic_tank_percentage'],
            $_POST['sewer_system_total'],
            $_POST['sewer_system_percentage'],
            $_POST['vip_latrine_total'],
            $_POST['vip_latrine_percentage'],
            $_POST['safe_sanitation_total'],
            $_POST['safe_sanitation_percentage'],
            $_POST['solid_waste_total'],
            $_POST['solid_waste_percentage'],
            $_POST['complete_sanitation_total'],
            $_POST['complete_sanitation_percentage'],
            $_POST['total_barangays'],
            $_POST['zod_barangays'],
            $_POST['zod_barangays_percentage'],
            $_POST['total_municipalities'],
            $_POST['zod_municipalities'],
            $_POST['zod_municipalities_percentage'],
            $username,
            'pending'
        );

        if ($stmt->execute()) {
            error_log("FHSIS Report inserted successfully with ID: " . $stmt->insert_id);
            return ['success' => true, 'message' => 'FHSIS Report submitted successfully!'];
        } else {
            throw new Exception("Error executing statement: " . $stmt->error);
        }
    } catch (Exception $e) {
        error_log("FHSIS Report Error: " . $e->getMessage());
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

// Verify database connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$role = $_SESSION['role'];
$username = $_SESSION['username'];

// Pre-fetch barangays
$barangays = [
    "Abuanan",
    "Alianza",
    "Antipuluan",
    "Balingasag",
    "Bagroy",
    "Binubuhan",
    "Busay",
    "Calumangan",
    "Caridad",
    "Dulao",
    "Ilijan",
    "Lag-asan",
    "Ma-ao",
    "Malingin",
    "Napoles",
    "Pacol",
    "Poblacion",
    "Sagasa",
    "Tabunan",
    "Taloc"
];

// Pre-fetch field workers with error handling
$workerMapJs = [];
$field_workers = [];

// Get field workers from users table (with role = 'field_worker')
$query = "SELECT id, COALESCE(NULLIF(name, ''), username) as name, email, created_at FROM users WHERE role = 'field_worker' ORDER BY name";
$result = $conn->query($query);

if ($result) {
    if ($result->num_rows > 0) {
        while ($worker = $result->fetch_assoc()) {
            $field_workers[] = $worker;
            $workerMapJs[$worker['id']] = $worker['name'];
        }
    }
    $result->free();
} else {
    error_log("Error fetching field workers from users table: " . $conn->error);
}



if (empty($field_workers)) {
    error_log("No field workers found in database");
}

// Get stats for dashboard
$stats = [
    'total_markers' => 0,
    'pending_markers' => 0,
    'ongoing_markers' => 0,
    'completed_markers' => 0,
    'total_workers' => count($field_workers)
];

// Get marker statistics
$marker_stats_query = "SELECT status, COUNT(*) as count FROM markers GROUP BY status";
$marker_stats_result = $conn->query($marker_stats_query);

if ($marker_stats_result) {
    while ($row = $marker_stats_result->fetch_assoc()) {
        $stats['total_markers'] += $row['count'];
        if ($row['status'] == 'pending') {
            $stats['pending_markers'] = $row['count'];
        } elseif ($row['status'] == 'ongoing') {
            $stats['ongoing_markers'] = $row['count'];
        } elseif ($row['status'] == 'done') {
            $stats['completed_markers'] = $row['count'];
        }
    }
    $marker_stats_result->free();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Water Sanitation Services</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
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
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .sidebar {
            width: 260px;
            background: var(--card-bg);
            border-right: 1px solid var(--border-color);
            height: calc(100vh - 76px);
            position: sticky;
            top: 76px;
            transition: all 0.3s ease;
            overflow-y: auto;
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

        /* Status badges */
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-pending {
            background-color: #fef3c7;
            color: #92400e;
            border: 1px solid #f59e0b;
        }

        .status-ongoing {
            background-color: #dbeafe;
            color: #1e40af;
            border: 1px solid #3b82f6;
        }

        .status-done {
            background-color: #d1fae5;
            color: #065f46;
            border: 1px solid #10b981;
        }

        /* Table styles */
        .table {
            border-radius: var(--border-radius);
            overflow: hidden;
        }

        .table th {
            background-color: var(--light-bg);
            border-bottom: 2px solid var(--border-color);
            font-weight: 600;
            color: var(--text-secondary);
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

        /* Button group styles */
        .btn-group-sm .btn {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
            border-radius: 0.375rem;
        }

        /* Map container styles */
        #mapContainer {
            border: 1px solid var(--border-color);
            box-shadow: var(--shadow-sm);
        }

        /* Bubble animations */
        .page-header {
            position: relative;
            overflow: hidden;
        }

        .bubble {
            position: absolute;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            animation: float 6s ease-in-out infinite;
            pointer-events: none;
        }

        @keyframes float {

            0%,
            100% {
                transform: translateY(0px) rotate(0deg);
                opacity: 0.7;
            }

            50% {
                transform: translateY(-20px) rotate(180deg);
                opacity: 0.3;
            }
        }

        .stat-total .stat-icon {
            color: var(--primary-color);
        }

        .stat-total .stat-number {
            color: var(--primary-color);
        }

        .stat-pending .stat-icon {
            color: var(--warning-color);
        }

        .stat-pending .stat-number {
            color: var(--warning-color);
        }

        .stat-ongoing .stat-icon {
            color: var(--primary-color);
        }

        .stat-ongoing .stat-number {
            color: var(--primary-color);
        }

        .stat-completed .stat-icon {
            color: var(--success-color);
        }

        .stat-completed .stat-number {
            color: var(--success-color);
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

        .status-ongoing {
            background: var(--primary-color);
            color: white;
        }

        .status-done {
            background: var(--success-color);
            color: white;
        }

        .status-completed {
            background: #10b981;
            color: white;
        }

        .status-in-progress {
            background: #3b82f6;
            color: white;
        }

        .status-inprogress {
            background: #3b82f6;
            color: white;
        }

        /* User status indicators */
        .status-indicator {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            margin-right: 8px;
        }

        .status-active {
            background-color: var(--success-color);
            box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.2);
        }

        .status-inactive {
            background-color: var(--danger-color);
            box-shadow: 0 0 0 2px rgba(239, 68, 68, 0.2);
        }

        .status-cancelled {
            background: var(--danger-color);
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
        .data-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }

        .data-table th {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            font-weight: 600;
            padding: 1rem 1.25rem;
            text-align: left;
            border: none;
        }

        .data-table td {
            padding: 1rem 1.25rem;
            border-bottom: 1px solid var(--border-color);
            vertical-align: middle;
        }

        .data-table tr:last-child td {
            border-bottom: none;
        }

        .data-table tr:hover {
            background-color: #f8fafc;
        }

        /* Bubble animation inside header */
        .bubble {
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

        /* Worker status indicators */
        .status-indicator {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 5px;
        }

        .status-active {
            background-color: #28a745;
        }

        .status-inactive {
            background-color: #dc3545;
        }

        .worker-card {
            transition: transform 0.2s;
        }

        .worker-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
        }

        /* Search form styles */
        .search-form-card {
            background: var(--card-bg);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-sm);
            margin-bottom: 2rem;
            border: 1px solid var(--border-color);
        }

        .search-form-card .card-body {
            padding: 1.5rem;
        }

        @media (max-width: 992px) {
            .sidebar {
                position: fixed;
                top: 76px;
                left: 0;
                z-index: 1000;
                transform: translateX(-100%);
                height: calc(100vh - 76px);
            }

            .sidebar.show {
                transform: translateX(0);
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

            .stat-card {
                padding: 1.25rem;
            }

            .stat-card .stat-icon {
                font-size: 2rem;
            }

            .stat-card .stat-number {
                font-size: 1.75rem;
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
                    <span class="me-3">Welcome, <?= htmlspecialchars($username ?? 'Admin', ENT_QUOTES, 'UTF-8') ?></span>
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
                    <a href="#" class="sidebar-link active" onclick="showMainDashboard()">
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
                <li>
                    <!-- <a href="#" class="sidebar-link" onclick="showSuperAdminSection()">
                        <i class="bi bi-shield-check"></i>
                        <span>Create Super Admin</span>
                    </a> -->
                </li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content" id="mainContent">
            <!-- Page Header -->
            <div class="page-header">
                <h1 class="mb-2">Welcome back, <?= htmlspecialchars($username ?? 'Admin', ENT_QUOTES, 'UTF-8') ?>!</h1>
                <p class="mb-0">Monitor water quality inspections and manage field operations.</p>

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
                <div class="bubble" style="left: 30%; width: 100px; height: 100px; animation-duration: 12s;"></div>
            </div>

            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-md-3 mb-3">
                    <div class="stat-card stat-total">
                        <div class="stat-icon">
                            <i class="bi bi-geo-alt"></i>
                        </div>
                        <div class="stat-number"><?= $stats['total_markers'] ?></div>
                        <div class="stat-label">Total Inspections</div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="stat-card stat-pending">
                        <div class="stat-icon">
                            <i class="bi bi-clock-history"></i>
                        </div>
                        <div class="stat-number"><?= $stats['pending_markers'] ?></div>
                        <div class="stat-label">Pending</div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="stat-card stat-ongoing">
                        <div class="stat-icon">
                            <i class="bi bi-arrow-repeat"></i>
                        </div>
                        <div class="stat-number"><?= $stats['ongoing_markers'] ?></div>
                        <div class="stat-label">Ongoing</div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="stat-card stat-completed">
                        <div class="stat-icon">
                            <i class="bi bi-check-circle"></i>
                        </div>
                        <div class="stat-number"><?= $stats['completed_markers'] ?></div>
                        <div class="stat-label">Completed</div>
                    </div>
                </div>
            </div>

            <!-- Search Form -->
            <div class="content-card">
                <div class="card-header">
                    <h2 class="mb-0"><i class="bi bi-search me-2"></i>Search Inspections</h2>
                </div>
                <div class="card-body">
                    <form id="advancedSearchForm" class="row g-4" onsubmit="return false;">
                        <div class="col-md-3">
                            <label for="searchAddress" class="form-label">Address</label>
                            <select id="searchAddress" class="form-select">
                                <option value="">All</option>
                                <?php foreach ($barangays as $barangay): ?>
                                    <option value="<?= htmlspecialchars($barangay) ?>"><?= htmlspecialchars($barangay) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="searchStartDate" class="form-label">Inspection Start Date</label>
                            <input type="date" id="searchStartDate" class="form-control">
                        </div>
                        <div class="col-md-2">
                            <label for="searchStatus" class="form-label">Status</label>
                            <select id="searchStatus" class="form-select">
                                <option value="">All</option>
                                <option value="pending">Pending</option>
                                <option value="in-progress">In Progress</option>
                                <option value="completed">Completed</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="searchWorker" class="form-label">Assigned Worker</label>
                            <select id="searchWorker" class="form-select">
                                <option value="">All</option>
                                <?php if (!empty($field_workers)): ?>
                                    <?php foreach ($field_workers as $worker): ?>
                                        <option value="<?= $worker['id'] ?>"><?= htmlspecialchars($worker['name']) ?></option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex gap-2 align-items-end">
                            <button type="button" class="btn btn-primary w-100" onclick="filterMarkers()">Search</button>
                            <button type="button" class="btn btn-secondary w-100" onclick="refreshFilters()">Reset</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Marker Table -->
            <div class="content-card">
                <div class="card-header">
                    <div class="row align-items-center">
                        <div class="col-md-4">
                            <h5 class="mb-0">Recent Inspections</h5>
                        </div>
                        <div class="col-md-8 text-end">
                            <button class="btn btn-sm btn-success me-2" data-bs-toggle="modal" data-bs-target="#addMarkerModal">
                                <i class="bi bi-plus-circle"></i> Add New Inspection
                            </button>
                            <button class="btn btn-sm btn-outline-primary" onclick="refreshInspectionsData()">
                                <i class="bi bi-arrow-clockwise"></i> Refresh
                            </button>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div id="loadingIndicator" style="display: none; text-align: center; padding: 20px;">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>Location</th>
                                    <th>Field Worker</th>
                                    <th>Status</th>
                                    <th>Scheduled Date</th>
                                    <th>Surveys</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="recentInspectionsTable">
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        <div class="spinner-border text-primary" role="status">
                                            <span class="visually-hidden">Loading...</span>
                                        </div>
                                        <p class="mt-2 mb-0">Loading inspections...</p>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div id="paginationControls" class="mt-3 d-flex justify-content-center"></div>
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
                            <div class="d-flex align-items-center p-3 bg-light rounded-3">
                                <div class="bg-primary p-3 rounded-3 me-3">
                                    <i class="bi bi-people text-white fs-3"></i>
                                </div>
                                <div>
                                    <h5 class="mb-1">Field Workers</h5>
                                    <p class="mb-2 text-muted">Manage your field team</p>
                                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#assignedWorkersModal">
                                        View Workers
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-4">
                            <div class="d-flex align-items-center p-3 bg-light rounded-3">
                                <div class="bg-success p-3 rounded-3 me-3">
                                    <i class="bi bi-map text-white fs-3"></i>
                                </div>
                                <div>
                                    <h5 class="mb-1">Map View</h5>
                                    <p class="mb-2 text-muted">View inspections on map</p>
                                    <a href="map.php" class="btn btn-sm btn-outline-success">Open Map</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- User Management Section -->
            <div class="content-card" id="userManagementSection">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h2 class="mb-0"><i class="bi bi-person-gear me-2"></i>User Management</h2>
                    <div class="d-flex gap-2">
                        <button class="btn btn-outline-primary btn-sm" onclick="refreshUserList()">
                            <i class="bi bi-arrow-clockwise"></i> Refresh
                        </button>
                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addUserModal">
                            <i class="bi bi-plus-circle"></i> Add New User
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Info Alert -->
                    <div class="alert alert-info alert-dismissible fade show mb-3" role="alert">
                        <i class="bi bi-info-circle me-2"></i>
                        <strong>Account Management:</strong> You can activate or deactivate user accounts using the status toggle button. Deactivated accounts cannot log in until reactivated.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <!-- Search and Filter -->
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <input type="text" id="userSearchInput" class="form-control" placeholder="Search users...">
                        </div>
                        <div class="col-md-3">
                            <select id="userRoleFilter" class="form-select">
                                <option value="">All Roles</option>
                                <option value="admin">Admin</option>
                                <option value="field_worker">Field Worker</option>
                                <option value="client">Client</option>
                                <option value="bhw">BHW Client</option>
                                <option value="fhsis_super_admin">FHSIS Super Admin</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select id="userStatusFilter" class="form-select">
                                <option value="">All Status</option>
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-secondary w-100" onclick="clearUserFilters()">Clear</button>
                        </div>
                    </div>

                    <!-- Users Table -->
                    <div class="table-responsive">
                        <table class="table data-table" id="usersTable">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="usersList">
                                <tr>
                                    <td colspan="7" class="text-center p-5">
                                        <div class="spinner-border spinner-border-sm" role="status">
                                            <span class="visually-hidden">Loading...</span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div id="userPaginationControls" class="mt-3 d-flex justify-content-center"></div>
                </div>
            </div>

            <!-- Field Worker Management Section -->
            <div class="content-card" id="fieldWorkerManagementSection">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h2 class="mb-0"><i class="bi bi-person-check me-2"></i>Field Worker Management</h2>
                    <div class="d-flex gap-2">
                        <button class="btn btn-outline-primary btn-sm" onclick="refreshFieldWorkerList()">
                            <i class="bi bi-arrow-clockwise"></i> Refresh
                        </button>
                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addFieldWorkerModal">
                            <i class="bi bi-plus-circle"></i> Add Field Worker
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Search and Filter -->
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <input type="text" id="fieldWorkerSearchInput" class="form-control" placeholder="Search field workers...">
                        </div>
                        <div class="col-md-3">
                            <select id="fieldWorkerStatusFilter" class="form-select">
                                <option value="">All Status</option>
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select id="fieldWorkerPermissionFilter" class="form-select">
                                <option value="">All Permissions</option>
                                <option value="basic">Basic</option>
                                <option value="advanced">Advanced</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-secondary w-100" onclick="clearFieldWorkerFilters()">Clear</button>
                        </div>
                    </div>

                    <!-- Field Workers Table -->
                    <div class="table-responsive">
                        <table class="table data-table" id="fieldWorkersTable">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Status</th>
                                    <th>Permission Level</th>
                                    <th>Assigned Tasks</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="fieldWorkersList">
                                <tr>
                                    <td colspan="8" class="text-center p-5">
                                        <div class="spinner-border spinner-border-sm" role="status">
                                            <span class="visually-hidden">Loading...</span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div id="fieldWorkerPaginationControls" class="mt-3 d-flex justify-content-center"></div>
                </div>
            </div>

            <!-- FHSIS Reports Section -->
            <div class="content-card" id="fhsisReportSection" style="display: none;">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h2 class="mb-0"><i class="bi bi-file-earmark-text me-2"></i>FHSIS Report Submission</h2>
                    <button class="btn btn-secondary" onclick="hideFHSISReportSection()">
                        <i class="bi bi-x-circle me-2"></i>
                        Close
                    </button>
                </div>
                <div class="card-body">
                    <!-- Recent Sent Reports Section -->
                    <div class="mb-4">
                        <h5 class="mb-3"><i class="bi bi-clock-history me-2"></i>Recent Sent Reports to Super Admin</h5>
                        <div id="recentSentReports" class="table-responsive">
                            <div class="text-center py-3">
                                <div class="spinner-border text-primary" role="status">
                                    <span class="visually-hidden">Loading...</span>
                                </div>
                                <p class="mt-2 text-muted">Loading recent reports...</p>
                            </div>
                        </div>
                    </div>

                    <hr class="my-4">

                    <!-- Official FHSIS Report Form -->
                    <div class="fhsis-report-container" style="background: white; padding: 20px; border: 1px solid #ddd; font-family: Arial, sans-serif;">
                        <!-- DOH Header -->
                        <div class="doh-header text-center mb-4" style="border-bottom: 2px solid #FFD700; padding-bottom: 15px;">
                            <div class="doh-logo mb-3">
                                <img src="assets/images/DOH.png" alt="Department of Health Logo"
                                    style="width: 80px; height: 80px; margin: 0 auto; display: block;">
                            </div>
                            <div style="font-size: 10px; color: #FFD700; margin-bottom: 5px;">
                                <strong>REPUBLIC OF THE PHILIPPINES</strong>
                            </div>
                            <div style="font-size: 10px; color: #FFD700; margin-bottom: 10px;">
                                <strong>DEPARTMENT OF HEALTH</strong>
                            </div>
                            <h3 style="color: #FFD700; font-size: 16px; font-weight: bold; margin: 0;">
                                Field Health Services Information System (FHSIS) Report
                            </h3>
                        </div>

                        <form method="POST" action="fhsis_simple.php" id="fhsisReportForm">
                            <!-- Report Header Information -->
                            <div class="report-header mb-4" style="background: #f8fafc; padding: 15px; border: 1px solid #e2e8f0;">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-2">
                                            <label style="font-weight: bold; color: #374151;">Reporting Period:</label>
                                            <select name="quarter" class="form-select form-select-sm" style="display: inline-block; width: auto; margin-left: 10px;" required>
                                                <option value="">Select</option>
                                                <option value="Q1">Q1 RHU Annual</option>
                                                <option value="Q2">Q2 RHU Annual</option>
                                                <option value="Q3">Q3 RHU Annual</option>
                                                <option value="Q4">Q4 RHU Annual</option>
                                                <option value="Annual">Annual</option>
                                            </select>
                                            <input type="number" name="year" value="<?= date('Y') ?>" class="form-control form-control-sm" style="display: inline-block; width: 80px; margin-left: 5px;" required>
                                        </div>
                                        <div class="mb-2">
                                            <label style="font-weight: bold; color: #374151;">Name of Municipality/City:</label>
                                            <input type="text" class="form-control form-control-sm" style="display: inline-block; width: 200px; margin-left: 10px;" placeholder="Enter municipality/city">
                                        </div>
                                        <div class="mb-2">
                                            <label style="font-weight: bold; color: #374151;">Name of Province:</label>
                                            <input type="text" class="form-control form-control-sm" style="display: inline-block; width: 200px; margin-left: 10px;" placeholder="Enter province">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-2">
                                            <label style="font-weight: bold; color: #374151;">Projected Population of the Year:</label>
                                            <input type="number" name="projected_population" class="form-control form-control-sm" style="display: inline-block; width: 120px; margin-left: 10px;" required>
                                        </div>
                                        <div style="font-size: 10px; color: #6b7280; font-style: italic; margin-top: 5px;">
                                            Don't well the population above. Change the population in Pop & Multiers sheet.
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Section Header -->
                            <div class="section-header mb-3" style="background: #FFD700; color: #000000; padding: 8px 15px; font-weight: bold;">
                                Section G. Environmental Health and Sanitation Services
                            </div>
                            <div style="font-size: 10px; color: #6b7280; font-style: italic; margin-bottom: 15px;">
                                *Environmental Report is cummulative. Data for 4th Quarter should also be the data for the Annual Report.
                            </div>

                            <!-- Main Report Table -->
                            <div class="table-responsive">
                                <table class="table table-bordered" style="font-size: 12px; margin-bottom: 0;">
                                    <thead style="background: #FFD700;">
                                        <tr>
                                            <th style="width: 45%; border: 1px solid #000000; padding: 8px; font-weight: bold; color: #000000;">Indicators (Col. 1)</th>
                                            <th style="width: 15%; border: 1px solid #000000; padding: 8px; font-weight: bold; text-align: center; color: #000000;">Projected Households</th>
                                            <th style="width: 15%; border: 1px solid #000000; padding: 8px; font-weight: bold; text-align: center; color: #000000;">No.</th>
                                            <th style="width: 15%; border: 1px solid #000000; padding: 8px; font-weight: bold; text-align: center; color: #000000;">%</th>
                                            <th style="width: 10%; border: 1px solid #000000; padding: 8px; font-weight: bold; text-align: center; color: #000000;">Remarks</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <!-- Water Supply Section -->
                                        <tr>
                                            <td style="border: 1px solid #000000; padding: 8px; font-weight: bold;">1. HH with access to basic safe water supply</td>
                                            <td style="border: 1px solid #000000; padding: 8px; text-align: center;">
                                                <input type="number" name="projected_households" class="form-control form-control-sm" style="text-align: center; border: none; background: transparent;" required>
                                            </td>
                                            <td style="border: 1px solid #000000; padding: 8px; text-align: center;">
                                                <input type="number" name="basic_water_supply_total" class="form-control form-control-sm" style="text-align: center; border: none; background: transparent;" required>
                                            </td>
                                            <td style="border: 1px solid #000000; padding: 8px; text-align: center;">
                                                <input type="number" step="0.01" name="basic_water_supply_percentage" class="form-control form-control-sm" style="text-align: center; border: none; background: transparent;" required>
                                            </td>
                                            <td style="border: 1px solid #000000; padding: 8px;"></td>
                                        </tr>
                                        <tr>
                                            <td style="border: 1px solid #000000; padding: 8px; padding-left: 30px;">Level I</td>
                                            <td style="border: 1px solid #000000; padding: 8px;"></td>
                                            <td style="border: 1px solid #000000; padding: 8px; text-align: center;">
                                                <input type="number" name="level1_water_total" class="form-control form-control-sm" style="text-align: center; border: none; background: transparent;" required>
                                            </td>
                                            <td style="border: 1px solid #000000; padding: 8px; text-align: center;">
                                                <input type="number" step="0.01" name="level1_water_percentage" class="form-control form-control-sm" style="text-align: center; border: none; background: transparent;" required>
                                            </td>
                                            <td style="border: 1px solid #000000; padding: 8px;"></td>
                                        </tr>
                                        <tr>
                                            <td style="border: 1px solid #000000; padding: 8px; padding-left: 30px;">Level II</td>
                                            <td style="border: 1px solid #000000; padding: 8px;"></td>
                                            <td style="border: 1px solid #000000; padding: 8px; text-align: center;">
                                                <input type="number" name="level2_water_total" class="form-control form-control-sm" style="text-align: center; border: none; background: transparent;" required>
                                            </td>
                                            <td style="border: 1px solid #000000; padding: 8px; text-align: center;">
                                                <input type="number" step="0.01" name="level2_water_percentage" class="form-control form-control-sm" style="text-align: center; border: none; background: transparent;" required>
                                            </td>
                                            <td style="border: 1px solid #000000; padding: 8px;"></td>
                                        </tr>
                                        <tr>
                                            <td style="border: 1px solid #000000; padding: 8px; padding-left: 30px;">Level III</td>
                                            <td style="border: 1px solid #000000; padding: 8px;"></td>
                                            <td style="border: 1px solid #000000; padding: 8px; text-align: center;">
                                                <input type="number" name="level3_water_total" class="form-control form-control-sm" style="text-align: center; border: none; background: transparent;" required>
                                            </td>
                                            <td style="border: 1px solid #000000; padding: 8px; text-align: center;">
                                                <input type="number" step="0.01" name="level3_water_percentage" class="form-control form-control-sm" style="text-align: center; border: none; background: transparent;" required>
                                            </td>
                                            <td style="border: 1px solid #000000; padding: 8px;"></td>
                                        </tr>
                                        <tr>
                                            <td style="border: 1px solid #000000; padding: 8px; font-weight: bold;">2. HH using safely managed drinking water services</td>
                                            <td style="border: 1px solid #000000; padding: 8px;"></td>
                                            <td style="border: 1px solid #000000; padding: 8px; text-align: center;">
                                                <input type="number" name="safe_drinking_water_total" class="form-control form-control-sm" style="text-align: center; border: none; background: transparent;" required>
                                            </td>
                                            <td style="border: 1px solid #000000; padding: 8px; text-align: center;">
                                                <input type="number" step="0.01" name="safe_drinking_water_percentage" class="form-control form-control-sm" style="text-align: center; border: none; background: transparent;" required>
                                            </td>
                                            <td style="border: 1px solid #000000; padding: 8px;"></td>
                                        </tr>

                                        <!-- Sanitation Section -->
                                        <tr>
                                            <td style="border: 1px solid #000000; padding: 8px; font-weight: bold;">3. HH w/ basic sanitation facility</td>
                                            <td style="border: 1px solid #000000; padding: 8px;"></td>
                                            <td style="border: 1px solid #000000; padding: 8px; text-align: center;">
                                                <input type="number" name="basic_sanitation_total" class="form-control form-control-sm" style="text-align: center; border: none; background: transparent;" required>
                                            </td>
                                            <td style="border: 1px solid #000000; padding: 8px; text-align: center;">
                                                <input type="number" step="0.01" name="basic_sanitation_percentage" class="form-control form-control-sm" style="text-align: center; border: none; background: transparent;" required>
                                            </td>
                                            <td style="border: 1px solid #000000; padding: 8px;"></td>
                                        </tr>
                                        <tr>
                                            <td style="border: 1px solid #000000; padding: 8px; font-weight: bold;">4. HHs using safely managed sanitation services</td>
                                            <td style="border: 1px solid #000000; padding: 8px;"></td>
                                            <td style="border: 1px solid #000000; padding: 8px; text-align: center;">
                                                <input type="number" name="safe_sanitation_total" class="form-control form-control-sm" style="text-align: center; border: none; background: transparent;" required>
                                            </td>
                                            <td style="border: 1px solid #000000; padding: 8px; text-align: center;">
                                                <input type="number" step="0.01" name="safe_sanitation_percentage" class="form-control form-control-sm" style="text-align: center; border: none; background: transparent;" required>
                                            </td>
                                            <td style="border: 1px solid #000000; padding: 8px;"></td>
                                        </tr>
                                        <tr>
                                            <td style="border: 1px solid #000000; padding: 8px; font-weight: bold;">5. HHs with satisfactory solid waste management</td>
                                            <td style="border: 1px solid #000000; padding: 8px;"></td>
                                            <td style="border: 1px solid #000000; padding: 8px; text-align: center;">
                                                <input type="number" name="solid_waste_total" class="form-control form-control-sm" style="text-align: center; border: none; background: transparent;" required>
                                            </td>
                                            <td style="border: 1px solid #000000; padding: 8px; text-align: center;">
                                                <input type="number" step="0.01" name="solid_waste_percentage" class="form-control form-control-sm" style="text-align: center; border: none; background: transparent;" required>
                                            </td>
                                            <td style="border: 1px solid #000000; padding: 8px;"></td>
                                        </tr>
                                        <tr>
                                            <td style="border: 1px solid #000000; padding: 8px; font-weight: bold;">6. HHs with complete sanitation facilities</td>
                                            <td style="border: 1px solid #000000; padding: 8px;"></td>
                                            <td style="border: 1px solid #000000; padding: 8px; text-align: center;">
                                                <input type="number" name="complete_sanitation_total" class="form-control form-control-sm" style="text-align: center; border: none; background: transparent;" required>
                                            </td>
                                            <td style="border: 1px solid #000000; padding: 8px; text-align: center;">
                                                <input type="number" step="0.01" name="complete_sanitation_percentage" class="form-control form-control-sm" style="text-align: center; border: none; background: transparent;" required>
                                            </td>
                                            <td style="border: 1px solid #000000; padding: 8px;"></td>
                                        </tr>

                                        <!-- ZOD Section -->
                                        <tr>
                                            <td style="border: 1px solid #000000; padding: 8px; font-weight: bold;">9.1. Total No. of Barangays</td>
                                            <td style="border: 1px solid #000000; padding: 8px;"></td>
                                            <td style="border: 1px solid #000000; padding: 8px; text-align: center;">
                                                <input type="number" name="total_barangays" class="form-control form-control-sm" style="text-align: center; border: none; background: transparent;" required>
                                            </td>
                                            <td style="border: 1px solid #000000; padding: 8px;"></td>
                                            <td style="border: 1px solid #000000; padding: 8px;"></td>
                                        </tr>
                                        <tr>
                                            <td style="border: 1px solid #000000; padding: 8px; font-weight: bold;">9.2. Barangays declared ZOD</td>
                                            <td style="border: 1px solid #000000; padding: 8px;"></td>
                                            <td style="border: 1px solid #000000; padding: 8px; text-align: center;">
                                                <input type="number" name="zod_barangays" class="form-control form-control-sm" style="text-align: center; border: none; background: transparent;" required>
                                            </td>
                                            <td style="border: 1px solid #000000; padding: 8px; text-align: center;">
                                                <input type="number" step="0.01" name="zod_barangays_percentage" class="form-control form-control-sm" style="text-align: center; border: none; background: transparent;" required>
                                            </td>
                                            <td style="border: 1px solid #000000; padding: 8px;"></td>
                                        </tr>
                                        <tr>
                                            <td style="border: 1px solid #000000; padding: 8px; font-weight: bold;">10.1. Total No. of Municipalities</td>
                                            <td style="border: 1px solid #000000; padding: 8px;"></td>
                                            <td style="border: 1px solid #000000; padding: 8px; text-align: center;">
                                                <input type="number" name="total_municipalities" class="form-control form-control-sm" style="text-align: center; border: none; background: transparent;" required>
                                            </td>
                                            <td style="border: 1px solid #000000; padding: 8px;"></td>
                                            <td style="border: 1px solid #000000; padding: 8px;"></td>
                                        </tr>
                                        <tr>
                                            <td style="border: 1px solid #000000; padding: 8px; font-weight: bold;">10.2. Municipalities declared ZOD</td>
                                            <td style="border: 1px solid #000000; padding: 8px;"></td>
                                            <td style="border: 1px solid #000000; padding: 8px; text-align: center;">
                                                <input type="number" name="zod_municipalities" class="form-control form-control-sm" style="text-align: center; border: none; background: transparent;" required>
                                            </td>
                                            <td style="border: 1px solid #000000; padding: 8px; text-align: center;">
                                                <input type="number" step="0.01" name="zod_municipalities_percentage" class="form-control form-control-sm" style="text-align: center; border: none; background: transparent;" required>
                                            </td>
                                            <td style="border: 1px solid #000000; padding: 8px;"></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Submit Button -->
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-primary btn-lg" style="background: #FFD700; border-color: #FFD700; color: #000000; padding: 12px 30px; font-weight: bold;">
                                    <i class="bi bi-send me-2"></i>
                                    Submit Report to Super Admin
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Marker Modal -->
    <div class="modal fade" id="addMarkerModal" tabindex="-1" aria-labelledby="addMarkerModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-md">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-geo-alt me-2"></i>Add New Inspection</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <!-- Debug Information (remove in production) -->
                    <?php if (isset($_GET['debug']) && $_GET['debug'] == '1'): ?>
                        <div class="alert alert-info mb-3">
                            <h6>Debug Information:</h6>
                            <p><strong>Field Workers Count:</strong> <?= count($field_workers) ?></p>
                            <p><strong>Field Workers:</strong></p>
                            <ul>
                                <?php foreach ($field_workers as $worker): ?>
                                    <li>ID: <?= $worker['id'] ?>, Username: <?= $worker['name'] ?>, Source: <?= $worker['source'] ?? 'unknown' ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form id="addMarkerForm" method="POST" action="add_inspection.php">
                        <div class="mb-3">
                            <label for="address" class="form-label">Address *</label>
                            <select id="address" class="form-control" name="address" required>
                                <option value="" disabled selected>Select a location in Bago City</option>
                                <?php foreach ($barangays as $barangay): ?>
                                    <option value="<?= htmlspecialchars($barangay) ?>"><?= htmlspecialchars($barangay) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="field_worker_id" class="form-label">Assign Field Worker *</label>
                            <select class="form-control" name="field_worker_id" id="field_worker_id" required>
                                <option value="" disabled selected>Assign Field Worker</option>
                                <?php if (!empty($field_workers)): ?>
                                    <?php foreach ($field_workers as $worker): ?>
                                        <option value="<?= $worker['id'] ?>"><?= htmlspecialchars($worker['name']) ?></option>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <option value="" disabled>No field workers available</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="status" class="form-label">Inspection Status *</label>
                            <select class="form-control" name="status" id="status" required>
                                <option value="" disabled selected>Select status</option>
                                <option value="pending">Pending</option>
                                <option value="in-progress">In Progress</option>
                                <option value="completed">Completed</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="scheduled_date" class="form-label">Scheduled Inspection Date *</label>
                            <input type="date" class="form-control" name="scheduled_date" id="scheduled_date" required>
                        </div>
                        <div class="mb-3">
                            <label for="remarks" class="form-label">Remarks</label>
                            <textarea class="form-control" name="remarks" id="remarks" rows="3" placeholder="Enter any additional notes or instructions..."></textarea>
                        </div>
                        <button id="submitButton" class="btn btn-primary w-100" type="submit">Save Inspection</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Assigned Workers Modal -->
    <div class="modal fade" id="assignedWorkersModal" tabindex="-1" aria-labelledby="assignedWorkersModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-people me-2"></i>Field Workers</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row" id="workersList">
                        <?php if (!empty($field_workers)): ?>
                            <?php foreach ($field_workers as $worker): ?>
                                <div class="col-md-6 mb-3">
                                    <div class="card worker-card h-100">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <h6 class="card-title mb-0"><?= htmlspecialchars($worker['name']) ?></h6>
                                                <span class="badge bg-success">Active</span>
                                            </div>
                                            <p class="card-text text-muted small mb-2">
                                                <i class="bi bi-envelope me-1"></i><?= htmlspecialchars($worker['email']) ?>
                                            </p>
                                            <p class="card-text text-muted small">
                                                <i class="bi bi-calendar me-1"></i>Joined: <?= date('M d, Y', strtotime($worker['created_at'])) ?>
                                            </p>
                                            <div class="mt-2">
                                                <span class="badge bg-primary">5 Assigned</span>
                                                <span class="badge bg-success">3 Completed</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="col-12 text-center py-4">
                                <i class="bi bi-people display-4 text-muted"></i>
                                <p class="mt-3 text-muted">No field workers registered yet.</p>
                                <button class="btn btn-primary" data-bs-dismiss="modal">Add Field Workers</button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" onclick="window.location.href='field_workers.php'">
                        <i class="bi bi-plus-circle me-1"></i>Manage Workers
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Marker Modal -->
    <div class="modal fade" id="editMarkerModal" tabindex="-1" aria-labelledby="editMarkerModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-md">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Edit Inspection</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="editMarkerForm" method="POST" action="update_marker_action.php">
                        <input type="hidden" id="edit_marker_id" name="marker_id">
                        <div class="mb-3">
                            <label for="edit_address" class="form-label">Address *</label>
                            <select id="edit_address" class="form-control" name="address" required>
                                <?php foreach ($barangays as $barangay): ?>
                                    <option value="<?= htmlspecialchars($barangay) ?>"><?= htmlspecialchars($barangay) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="edit_assigned_worker" class="form-label">Assign Field Worker *</label>
                            <select class="form-control" name="assigned_worker" id="edit_assigned_worker" required>
                                <?php if (!empty($field_workers)): ?>
                                    <?php foreach ($field_workers as $worker): ?>
                                        <option value="<?= $worker['id'] ?>"><?= htmlspecialchars($worker['name']) ?></option>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <option value="" disabled>No field workers available</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="edit_status" class="form-label">Inspection Status *</label>
                            <select class="form-control" name="status" id="edit_status" required>
                                <option value="pending">Pending</option>
                                <option value="in-progress">In Progress</option>
                                <option value="completed">Completed</option>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="edit_start_date" class="form-label">Inspection Start Date *</label>
                                <input type="date" class="form-control" name="start_date" id="edit_start_date" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_end_date" class="form-label">Scheduled Inspection Date*</label>
                                <input type="date" class="form-control" name="end_date" id="edit_end_date" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="edit_details" class="form-label">Remarks for Assignee *</label>
                            <textarea class="form-control" name="details" id="edit_details" placeholder="Enter details here..." rows="4" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Update Inspection</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteConfirmModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete this inspection? This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" id="confirmDeleteBtn">Delete</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Marker Popup Modal -->
    <div class="modal fade" id="markerPopupModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-geo-alt me-2"></i>Field Worker Location</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <h6 id="popupMarkerAddress" class="text-muted">Loading location...</h6>
                    </div>
                    <div id="markerStatusContainer">
                        <span class="text-muted">Loading status...</span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary">
                        <i class="bi bi-pencil me-2"></i>Edit Assignment
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Map Location Modal (your existing modal) -->
    <div class="modal fade" id="mapLocationModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header d-none">
                    <h5 class="modal-title"><i class="bi bi-geo-alt me-2"></i>Location on Map</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <h6 id="mapLocationAddress" class="text-muted"></h6>
                    </div>
                    <div id="mapContainer" style="height: 400px; width: 100%; border-radius: 8px;"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <a href="map.php" class="btn btn-primary" target="_blank">
                        <i class="bi bi-map me-2"></i>Open Full Map
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Super Admin Creation Section -->
    <div class="content-card" id="superAdminSection" style="display: none;">
        <div class="card-header">
            <!-- <h5 class="mb-0">
                <i class="bi bi-shield-check me-2"></i>
                Create Super Admin Account
            </h5> -->
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-8">
                    <form id="superAdminForm">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="superAdminUsername" class="form-label">Username</label>
                                <input type="text" class="form-control" id="superAdminUsername" name="username" required>
                                <div class="form-text">Must be at least 3 characters long</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="superAdminEmail" class="form-label">Email</label>
                                <input type="email" class="form-control" id="superAdminEmail" name="email" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="superAdminName" class="form-label">Full Name</label>
                                <input type="text" class="form-control" id="superAdminName" name="name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="superAdminPassword" class="form-label">Password</label>
                                <input type="password" class="form-control" id="superAdminPassword" name="password" required>
                                <div class="form-text">Must be at least 8 characters long</div>
                            </div>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-shield-check me-2"></i>
                                Create Super Admin Account
                            </button>
                            <button type="button" class="btn btn-secondary" onclick="hideSuperAdminSection()">
                                <i class="bi bi-x-circle me-2"></i>
                                Cancel
                            </button>
                        </div>
                    </form>
                </div>
                <div class="col-md-4">
                    <div class="alert alert-info">
                        <h6><i class="bi bi-info-circle me-2"></i>Super Admin Privileges</h6>
                        <ul class="mb-0">
                            <li>View reports</li>
                            <li>Anually and Quarterly reports</li>
                            <li>Download reports</li>

                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- OpenStreetMap and Leaflet -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Sidebar toggle functionality
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('mainContent');
        const sidebarToggle = document.getElementById('sidebarToggle');
        const overlay = document.getElementById('overlay');

        sidebarToggle.addEventListener('click', () => {
            sidebar.classList.toggle('collapsed');
            if (window.innerWidth < 992) {
                sidebar.classList.toggle('show');
                overlay.classList.toggle('show');
            }
        });

        overlay.addEventListener('click', () => {
            sidebar.classList.remove('show');
            overlay.classList.remove('show');
        });

        // Logout button functionality
        document.getElementById('logoutBtn').addEventListener('click', function(e) {
            e.preventDefault();
            new bootstrap.Modal(document.getElementById('logoutConfirmModal')).show();
        });

        // Worker map for JavaScript use
        const workerMap = <?= json_encode($workerMapJs) ?>;

        // Global variables for pagination
        let currentPage = 1;
        const itemsPerPage = 10;
        let allMarkers = [];
        let filteredMarkers = [];

        // Load markers on page load
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Dashboard loaded, initializing...');

            // Test if jQuery and SweetAlert are loaded
            if (typeof $ !== 'undefined') {
                console.log('jQuery is loaded');
            } else {
                console.error('jQuery is not loaded');
            }

            if (typeof Swal !== 'undefined') {
                console.log('SweetAlert is loaded');
            } else {
                console.error('SweetAlert is not loaded');
            }
        });

        // Function to load markers with pagination
        function loadMarkers(page = 1) {
            const loadingIndicator = document.getElementById('loadingIndicator');
            const markerList = document.getElementById('markerList');

            loadingIndicator.style.display = 'block';
            markerList.innerHTML = '<tr><td colspan="7" class="text-center p-5"><div class="spinner-border spinner-border-sm" role="status"><span class="visually-hidden">Loading...</span></div></td></tr>';

            fetch('get_markers.php')
                .then(response => response.json())
                .then(data => {
                    allMarkers = data;
                    filteredMarkers = [...allMarkers];
                    displayMarkers(page);
                    loadingIndicator.style.display = 'none';
                })
                .catch(error => {
                    console.error('Error loading markers:', error);
                    markerList.innerHTML = '<tr><td colspan="7" class="text-center p-5 text-danger">Error loading data. Please try again.</td></tr>';
                    loadingIndicator.style.display = 'none';
                });
        }

        // Function to display markers with pagination
        function displayMarkers(page) {
            const markerList = document.getElementById('markerList');
            const paginationControls = document.getElementById('paginationControls');

            currentPage = page;
            const startIndex = (page - 1) * itemsPerPage;
            const endIndex = startIndex + itemsPerPage;
            const paginatedMarkers = filteredMarkers.slice(startIndex, endIndex);

            if (paginatedMarkers.length === 0) {
                markerList.innerHTML = '<tr><td colspan="7" class="text-center p-5 text-muted">No inspections found.</td></tr>';
                paginationControls.innerHTML = '';
                return;
            }

            let html = '';
            paginatedMarkers.forEach(marker => {
                const statusClass = marker.status === 'pending' ? 'status-pending' :
                    marker.status === 'ongoing' ? 'status-ongoing' : 'status-done';
                const statusText = marker.status.charAt(0).toUpperCase() + marker.status.slice(1);

                // Use the correct field names from get_markers.php
                const assignedWorkerId = marker.assigned_worker_id;
                const assignedWorkerName = marker.assigned_worker_name;
                const workerName = assignedWorkerName || workerMap[assignedWorkerId] || 'Unassigned';

                html += `
                    <tr>
                        <td>${marker.address}</td>
                        <td><span class="status-badge ${statusClass}">${statusText}</span></td>
                        <td>${marker.start_date}</td>
                        <td>${marker.end_date}</td>
                        <td>${marker.details.substring(0, 50)}${marker.details.length > 50 ? '...' : ''}</td>
                        <td>${workerName}</td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <button class="btn btn-outline-primary" onclick="editMarker(${marker.id})" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <a class="btn btn-outline-success" href="map.php?highlight_marker=${marker.id}&assigned_worker=${marker.assigned_worker_id}" target="_blank" title="View on Map">
                                    <i class="bi bi-geo-alt"></i>
                                </a>
                                <button class="btn btn-outline-danger" onclick="showDeleteConfirm(${marker.id})" title="Delete">
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            });

            markerList.innerHTML = html;
            setupPagination();
        }

        // Function to setup pagination controls
        function setupPagination() {
            const paginationControls = document.getElementById('paginationControls');
            const pageCount = Math.ceil(filteredMarkers.length / itemsPerPage);

            if (pageCount <= 1) {
                paginationControls.innerHTML = '';
                return;
            }

            let html = '<nav><ul class="pagination">';

            // Previous button
            html += `<li class="page-item ${currentPage === 1 ? 'disabled' : ''}">
                        <a class="page-link" href="#" onclick="changePage(${currentPage - 1})">Previous</a>
                    </li>`;

            // Page numbers
            for (let i = 1; i <= pageCount; i++) {
                html += `<li class="page-item ${i === currentPage ? 'active' : ''}">
                            <a class="page-link" href="#" onclick="changePage(${i})">${i}</a>
                        </li>`;
            }

            // Next button
            html += `<li class="page-item ${currentPage === pageCount ? 'disabled' : ''}">
                        <a class="page-link" href="#" onclick="changePage(${currentPage + 1})">Next</a>
                    </li>`;

            html += '</ul></nav>';
            paginationControls.innerHTML = html;
        }

        // Function to change page
        function changePage(page) {
            if (page < 1 || page > Math.ceil(filteredMarkers.length / itemsPerPage)) return;
            displayMarkers(page);
        }

        // Function to filter markers based on search criteria
        function filterMarkers() {
            const address = document.getElementById('searchAddress').value;
            const startDate = document.getElementById('searchStartDate').value;
            const status = document.getElementById('searchStatus').value;
            const worker = document.getElementById('searchWorker').value;

            filteredInspections = allInspections.filter(inspection => {
                let matches = true;

                // Address filter (exact match for dropdown)
                if (address && inspection.address !== address) {
                    matches = false;
                }

                // Date filter - check if scheduled_date matches
                if (startDate && inspection.scheduled_date !== startDate) {
                    matches = false;
                }

                // Status filter
                if (status && inspection.status !== status) {
                    matches = false;
                }

                // Worker filter - check field_worker_id
                if (worker && inspection.field_worker_id != worker) {
                    matches = false;
                }

                return matches;
            });

            // Update the table display with filtered results
            updateInspectionsTable(filteredInspections);

            // Show results count
            const resultsCount = filteredInspections.length;
            const totalCount = allInspections.length;
            const resultsInfo = document.getElementById('searchResultsInfo');
            const resultsText = document.getElementById('searchResultsText');

            // Update results counter
            if (resultsCount === 0) {
                resultsText.textContent = `No inspections found matching your search criteria.`;
                resultsInfo.className = 'alert alert-warning';
                resultsInfo.classList.remove('d-none');
            } else if (resultsCount < totalCount) {
                resultsText.textContent = `Found ${resultsCount} of ${totalCount} inspections matching your criteria.`;
                resultsInfo.className = 'alert alert-info';
                resultsInfo.classList.remove('d-none');
            } else {
                resultsText.textContent = `Showing all ${totalCount} inspections.`;
                resultsInfo.className = 'alert alert-success';
                resultsInfo.classList.remove('d-none');
            }
        }

        // Function to edit marker
        function editMarker(markerId) {
            const marker = allMarkers.find(m => m.id == markerId);
            if (!marker) {
                Swal.fire('Error!', 'Inspection not found', 'error');
                return;
            }

            // Populate the edit modal
            document.getElementById('edit_marker_id').value = marker.id;
            document.getElementById('edit_address').value = marker.address;
            document.getElementById('edit_status').value = marker.status;
            document.getElementById('edit_assigned_worker').value = marker.assigned_worker_id || '';
            document.getElementById('edit_start_date').value = marker.start_date;
            document.getElementById('edit_end_date').value = marker.end_date;
            document.getElementById('edit_details').value = marker.details;

            // Show the modal
            new bootstrap.Modal(document.getElementById('editMarkerModal')).show();
        }

        // Function to show map location
        function showMapLocation(markerId, address) {
            document.getElementById('mapLocationAddress').textContent = address;

            // Fetch coordinates for the marker
            fetch(`get_marker_coordinates.php?marker_id=${markerId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.coordinates) {
                        const map = L.map('mapContainer').setView([data.coordinates.lat, data.coordinates.lng], 15);

                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            attribution: '© OpenStreetMap contributors'
                        }).addTo(map);

                        L.marker([data.coordinates.lat, data.coordinates.lng])
                            .addTo(map)
                            .bindPopup(`<b>${address}</b><br>Inspection Location`);
                    } else {
                        document.getElementById('mapContainer').innerHTML = '<div class="text-center p-4"><p class="text-muted">Location not available</p></div>';
                    }
                })
                .catch(error => {
                    console.error('Error fetching coordinates:', error);
                    document.getElementById('mapContainer').innerHTML = '<div class="text-center p-4"><p class="text-danger">Error loading location</p></div>';
                });

            new bootstrap.Modal(document.getElementById('mapLocationModal')).show();
        }

        // Function to refresh filters
        function refreshFilters() {
            document.getElementById('searchAddress').value = '';
            document.getElementById('searchStartDate').value = '';
            document.getElementById('searchStatus').value = '';
            document.getElementById('searchWorker').value = '';

            filteredInspections = [...allInspections];
            updateInspectionsTable(filteredInspections);

            // Hide results counter
            const resultsInfo = document.getElementById('searchResultsInfo');
            resultsInfo.classList.add('d-none');

            // Show reset message
            Swal.fire({
                title: 'Filters Reset',
                text: 'All search filters have been cleared.',
                icon: 'success',
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 1500
            });
        }

        // Function to edit marker
        function editMarker(markerId) {
            const marker = allMarkers.find(m => m.id == markerId);
            if (marker) {
                document.getElementById('edit_marker_id').value = marker.id;
                document.getElementById('edit_address').value = marker.address;
                document.getElementById('edit_assigned_worker').value = marker.assigned_worker_id;
                document.getElementById('edit_status').value = marker.status;
                document.getElementById('edit_start_date').value = marker.start_date;
                document.getElementById('edit_end_date').value = marker.end_date;
                document.getElementById('edit_details').value = marker.details;

                new bootstrap.Modal(document.getElementById('editMarkerModal')).show();
            }
        }

        // Function to show delete confirmation
        function showDeleteConfirm(markerId) {
            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    deleteMarker(markerId);
                }
            });
        }

        // Function to delete marker
        function deleteMarker(markerId) {
            $.ajax({
                url: 'delete_marker_action.php',
                method: 'POST',
                data: {
                    marker_id: markerId
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        // Remove from arrays
                        allMarkers = allMarkers.filter(m => m.id != markerId);
                        filteredMarkers = filteredMarkers.filter(m => m.id != markerId);

                        renderMarkerList();

                        Swal.fire({
                            title: 'Deleted!',
                            text: 'Inspection has been deleted successfully.',
                            icon: 'success',
                            timer: 2000,
                            showConfirmButton: false
                        });
                    } else {
                        Swal.fire('Error!', response.message || 'Failed to delete inspection.', 'error');
                    }
                },
                error: function(xhr, status, error) {
                    console.error("AJAX Error:", status, error, xhr.responseText);
                    Swal.fire('AJAX Error!', 'An error occurred while deleting the inspection.', 'error');
                }
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            // Your functions here
            function openMarkerModal(markerData) {
                // ... your existing openMarkerModal code ...
            }

            function loadMarkerStatus(markerData) {
                // ... your existing loadMarkerStatus code ...
            }

            // Add missing utility functions if they don't exist
            function getStatusColor(status) {
                const statusColors = {
                    'pending': 'warning',
                    'completed': 'success',
                    'in-progress': 'primary',
                    'assigned': 'info',
                    'cancelled': 'danger'
                };
                return statusColors[status] || 'secondary';
            }

            function getStatusText(status) {
                const statusTexts = {
                    'pending': 'Pending',
                    'completed': 'Completed',
                    'in-progress': 'In Progress',
                    'assigned': 'Assigned',
                    'cancelled': 'Cancelled'
                };
                return statusTexts[status] || 'Unknown Status';
            }
        });

        // Function to show alert
        function showAlert(message, type) {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
            alertDiv.innerHTML = `
                <i class="bi ${type === 'success' ? 'bi-check-circle' : 'bi-exclamation-triangle'}"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;

            document.querySelector('.main-content').insertBefore(alertDiv, document.querySelector('.page-header').nextSibling);

            setTimeout(() => {
                if (alertDiv.parentNode) {
                    alertDiv.remove();
                }
            }, 5000);
        }

        // Form submission handling
        $('#addMarkerForm').on('submit', function(e) {
            e.preventDefault();
            console.log('Form submission intercepted');

            const $btn = $('#submitButton');
            const originalButtonText = $btn.text();
            $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Saving...');

            if (!$('#address').val() || !$('#status').val() || !$('#field_worker_id').val() ||
                !$('#scheduled_date').val()) {
                Swal.fire('Missing Fields', 'Please fill in all required fields.', 'warning');
                $btn.prop('disabled', false).text(originalButtonText);
                return;
            }

            const formData = $(e.target).serialize();
            console.log('Form data:', formData);

            $.ajax({
                url: $(e.target).attr('action'),
                method: 'POST',
                data: formData,
                dataType: 'json',
                success: function(response) {
                    console.log('AJAX Success Response:', response);
                    if (response.success) {
                        $('#addMarkerModal').modal('hide');
                        Swal.fire({
                            title: 'Success!',
                            text: 'Inspection added successfully!',
                            icon: 'success',
                            timer: 2000,
                            showConfirmButton: false
                        });

                        // Refresh inspections data
                        refreshInspectionsData();

                    } else {
                        Swal.fire('Error!', response.message || 'Failed to add inspection.', 'error');
                    }
                },
                error: function(xhr, status, error) {
                    console.error("AJAX Error:", status, error, xhr.responseText);
                    Swal.fire('AJAX Error!', 'An error occurred while saving the inspection.', 'error');
                },
                complete: function() {
                    $btn.prop('disabled', false).text(originalButtonText);
                }
            });
        });

        // Edit form submission handling
        $('#editMarkerForm').on('submit', function(e) {
            e.preventDefault();
            console.log('Edit form submission intercepted');

            const $btn = $(this).find('button[type="submit"]');
            const originalButtonText = $btn.text();
            $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Updating...');

            if (!$('#edit_address').val() || !$('#edit_status').val() || !$('#edit_assigned_worker').val() ||
                !$('#edit_start_date').val() || !$('#edit_end_date').val()) {
                Swal.fire('Missing Fields', 'Please fill in all required fields.', 'warning');
                $btn.prop('disabled', false).text(originalButtonText);
                return;
            }

            const formData = $(e.target).serialize();
            console.log('Edit form data:', formData);

            $.ajax({
                url: $(e.target).attr('action'),
                method: 'POST',
                data: formData,
                dataType: 'json',
                success: function(response) {
                    console.log('Edit AJAX Success Response:', response);
                    if (response.success) {
                        $('#editMarkerModal').modal('hide');
                        Swal.fire({
                            title: 'Success!',
                            text: 'Inspection updated successfully!',
                            icon: 'success',
                            timer: 2000,
                            showConfirmButton: false
                        });

                        // Update the marker in the arrays
                        if (response.marker) {
                            const markerIndex = allMarkers.findIndex(m => m.id == response.marker.id);
                            if (markerIndex !== -1) {
                                allMarkers[markerIndex] = {
                                    ...response.marker,
                                    id: parseInt(response.marker.id, 10),
                                    assigned_worker_id: response.marker.assigned_worker ?
                                        parseInt(response.marker.assigned_worker, 10) : null
                                };
                            }

                            const filteredIndex = filteredMarkers.findIndex(m => m.id == response.marker.id);
                            if (filteredIndex !== -1) {
                                filteredMarkers[filteredIndex] = {
                                    ...response.marker,
                                    id: parseInt(response.marker.id, 10),
                                    assigned_worker_id: response.marker.assigned_worker ?
                                        parseInt(response.marker.assigned_worker, 10) : null
                                };
                            }
                        }

                        renderMarkerList();
                    } else {
                        Swal.fire('Error!', response.message || 'Failed to update inspection.', 'error');
                    }
                },
                error: function(xhr, status, error) {
                    console.error("AJAX Error:", status, error, xhr.responseText);
                    Swal.fire('AJAX Error!', 'An error occurred while updating the inspection.', 'error');
                },
                complete: function() {
                    $btn.prop('disabled', false).text(originalButtonText);
                }
            });
        });

        // Set minimum date for scheduled date to be today or later
        document.addEventListener('DOMContentLoaded', function() {
            const scheduledDateInput = document.querySelector('input[name="scheduled_date"]');
            if (scheduledDateInput) {
                scheduledDateInput.min = new Date().toISOString().split('T')[0];
            }
        });

        // Reset forms when modals are closed
        document.getElementById('addMarkerModal').addEventListener('hidden.bs.modal', function() {
            document.getElementById('addMarkerForm').reset();
            // Re-populate field worker dropdown after reset
            populateFieldWorkerDropdown();
        });

        document.getElementById('editMarkerModal').addEventListener('hidden.bs.modal', function() {
            document.getElementById('editMarkerForm').reset();
        });

        // Test form event handlers
        console.log('Testing form event handlers...');
        if (document.getElementById('addMarkerForm')) {
            console.log('Add form found');
        } else {
            console.error('Add form not found');
        }

        if (document.getElementById('editMarkerForm')) {
            console.log('Edit form found');
        } else {
            console.error('Edit form not found');
        }

        // Initialize bubble animations
        function createBubbles() {
            const header = document.querySelector('.page-header');
            for (let i = 0; i < 15; i++) {
                const bubble = document.createElement('div');
                bubble.className = 'bubble';
                bubble.style.left = Math.random() * 100 + '%';
                bubble.style.width = bubble.style.height = (Math.random() * 30 + 10) + 'px';
                bubble.style.animationDuration = (Math.random() * 10 + 5) + 's';
                bubble.style.animationDelay = (Math.random() * 5) + 's';
                header.appendChild(bubble);
            }
        }

        createBubbles();

        // Real-time notification system
        function checkForNewTasks() {
            fetch('get_markers.php')
                .then(response => response.json())
                .then(data => {
                    const newTasks = data.filter(marker =>
                        marker.status === 'pending' &&
                        marker.assigned_worker_id &&
                        !allMarkers.some(existing => existing.id === marker.id)
                    );

                    if (newTasks.length > 0) {
                        showNewTaskNotification(newTasks);
                    }
                })
                .catch(error => console.error('Error checking for new tasks:', error));
        }

        function showNewTaskNotification(newTasks) {
            const notificationDiv = document.createElement('div');
            notificationDiv.className = 'alert alert-info alert-dismissible fade show position-fixed';
            notificationDiv.style.cssText = 'top: 100px; right: 20px; z-index: 9999; min-width: 300px;';
            notificationDiv.innerHTML = `
                <i class="bi bi-bell"></i>
                <strong>New Tasks Assigned!</strong><br>
                ${newTasks.length} new inspection${newTasks.length > 1 ? 's' : ''} assigned to field workers.
                <a href="map.php" target="_blank" class="alert-link ms-2">
                    <i class="bi bi-map"></i> View on Map
                </a>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;

            document.body.appendChild(notificationDiv);

            setTimeout(() => {
                if (notificationDiv.parentNode) {
                    notificationDiv.remove();
                }
            }, 10000);
        }

        // Check for new tasks every 30 seconds
        setInterval(checkForNewTasks, 30000);

        // Task Management Functions
        function refreshTaskManagement() {
            const content = document.getElementById('taskManagementContent');
            content.innerHTML = `
                <div class="text-center py-4">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            `;

            fetch('get_markers.php')
                .then(response => response.json())
                .then(data => {
                    displayTaskManagement(data);
                })
                .catch(error => {
                    console.error('Error loading task management:', error);
                    content.innerHTML = '<div class="alert alert-danger">Error loading task data.</div>';
                });
        }

        function displayTaskManagement(markers) {
            const content = document.getElementById('taskManagementContent');

            // Group markers by assigned worker
            const workerTasks = {};
            markers.forEach(marker => {
                if (marker.assigned_worker_id) {
                    const workerName = workerMap[marker.assigned_worker_id] || 'Unknown Worker';
                    if (!workerTasks[workerName]) {
                        workerTasks[workerName] = [];
                    }
                    workerTasks[workerName].push(marker);
                }
            });

            if (Object.keys(workerTasks).length === 0) {
                content.innerHTML = '<div class="text-center py-4 text-muted">No tasks assigned to field workers.</div>';
                return;
            }

            let html = '<div class="row">';
            Object.keys(workerTasks).forEach(workerName => {
                const tasks = workerTasks[workerName];
                const pendingTasks = tasks.filter(t => t.status === 'pending').length;
                const ongoingTasks = tasks.filter(t => t.status === 'ongoing').length;
                const completedTasks = tasks.filter(t => t.status === 'done').length;

                html += `
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card h-100 border-0 shadow-sm">
                            <div class="card-header bg-primary text-white">
                                <h6 class="mb-0"><i class="bi bi-person me-2"></i>${workerName}</h6>
                            </div>
                            <div class="card-body">
                                <div class="row text-center mb-3">
                                    <div class="col-4">
                                        <div class="text-warning">
                                            <i class="bi bi-clock fs-4"></i>
                                            <div class="small">${pendingTasks}</div>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="text-primary">
                                            <i class="bi bi-arrow-repeat fs-4"></i>
                                            <div class="small">${ongoingTasks}</div>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="text-success">
                                            <i class="bi bi-check-circle fs-4"></i>
                                            <div class="small">${completedTasks}</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="small text-muted mb-2">Recent Tasks:</div>
                                <div class="task-list" style="max-height: 200px; overflow-y: auto;">
                                    ${tasks.slice(0, 3).map(task => `
                                        <div class="d-flex justify-content-between align-items-center mb-2 p-2 bg-light rounded">
                                            <div>
                                                <div class="fw-bold small">${task.address}</div>
                                                <div class="small text-muted">${task.start_date}</div>
                                            </div>
                                            <span class="badge bg-${getStatusBadgeColor(task.status)}">${task.status}</span>
                                        </div>
                                    `).join('')}
                                </div>
                                <div class="mt-3">
                                    <button class="btn btn-sm btn-outline-primary w-100" onclick="viewWorkerTasks('${workerName}')">
                                        <i class="bi bi-eye"></i> View All Tasks
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            });
            html += '</div>';
            content.innerHTML = html;
        }

        function getStatusBadgeColor(status) {
            switch (status?.toLowerCase()) {
                case 'done':
                    return 'success';
                case 'ongoing':
                    return 'primary';
                case 'pending':
                    return 'warning';
                default:
                    return 'secondary';
            }
        }

        function viewWorkerTasks(workerName) {
            // Open map with filter for this worker
            const workerId = Object.keys(workerMap).find(key => workerMap[key] === workerName);
            if (workerId) {
                window.open(`map.php?assigned_worker=${workerId}`, '_blank');
            } else {
                window.open('map.php', '_blank');
            }
        }

        // Load task management on page load
        document.addEventListener('DOMContentLoaded', function() {
            refreshTaskManagement();
        });

        // Map functionality
        let mapModal = null;
        let currentMap = null;

        // Function to show map location
        function showMapLocation(markerId, address) {
            // Get the marker data to find the assigned worker
            const marker = allMarkers.find(m => m.id == markerId);
            if (marker) {
                // Open the map page with the specific marker highlighted
                const mapUrl = `map.php?highlight_marker=${markerId}&assigned_worker=${marker.assigned_worker_id}`;
                window.open(mapUrl, '_blank');
            } else {
                // Fallback to modal if marker not found
                document.getElementById('mapLocationAddress').textContent = address;
                const modal = new bootstrap.Modal(document.getElementById('mapLocationModal'));
                modal.show();
                setTimeout(() => {
                    initializeMap(markerId, address);
                }, 500);
            }
        }

        // Function to initialize map
        function initializeMap(markerId, address) {
            const mapContainer = document.getElementById('mapContainer');

            // Clear previous map
            if (currentMap) {
                currentMap.remove();
            }

            // Bago City coordinates
            const bagoCity = [10.5376, 122.8380];

            // Create map
            currentMap = L.map(mapContainer).setView(bagoCity, 13);

            // Add OpenStreetMap tiles
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors'
            }).addTo(currentMap);

            // Set map bounds for Bago City
            const bagoBounds = [
                [10.41, 122.72], // Southwest
                [10.68, 123.1] // Northeast
            ];
            currentMap.setMaxBounds(bagoBounds);

            // Get marker coordinates from database
            fetch(`get_marker_coordinates.php?id=${markerId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.lat && data.lng) {
                        const lat = parseFloat(data.lat);
                        const lng = parseFloat(data.lng);

                        // Add marker
                        const marker = L.marker([lat, lng]).addTo(currentMap);

                        // Add popup
                        marker.bindPopup(`
                            <div class="text-center">
                                <h6 class="fw-bold">${address}</h6>
                                <p class="text-muted mb-2">Inspection Location</p>
                                <button class="btn btn-sm btn-primary" onclick="window.open('map.php', '_blank')">
                                    View Full Map
                                </button>
                            </div>
                        `);

                        // Center map on marker
                        currentMap.setView([lat, lng], 15);

                        // Open popup
                        marker.openPopup();
                    } else {
                        // If no coordinates, show general area
                        const marker = L.marker(bagoCity).addTo(currentMap);
                        marker.bindPopup(`
                            <div class="text-center">
                                <h6 class="fw-bold">${address}</h6>
                                <p class="text-muted mb-2">General area in Bago City</p>
                                <small class="text-warning">Exact coordinates not available</small>
                            </div>
                        `);
                        marker.openPopup();
                    }
                })
                .catch(error => {
                    console.error('Error fetching marker coordinates:', error);
                    // Show general area if error
                    const marker = L.marker(bagoCity).addTo(currentMap);
                    marker.bindPopup(`
                        <div class="text-center">
                            <h6 class="fw-bold">${address}</h6>
                            <p class="text-muted mb-2">General area in Bago City</p>
                            <small class="text-warning">Could not load exact location</small>
                        </div>
                    `);
                    marker.openPopup();
                });
        }

        // Clean up map when modal is hidden
        document.getElementById('mapLocationModal').addEventListener('hidden.bs.modal', function() {
            if (currentMap) {
                currentMap.remove();
                currentMap = null;
            }
        });

        // Super Admin Creation Functions
        function showSuperAdminSection() {
            // Hide all other sections
            const sections = document.querySelectorAll('.content-card');
            sections.forEach(section => {
                if (section.id !== 'superAdminSection') {
                    section.style.display = 'none';
                }
            });

            // Show super admin section
            document.getElementById('superAdminSection').style.display = 'block';

            // Update sidebar active state
            document.querySelectorAll('.sidebar-link').forEach(link => {
                link.classList.remove('active');
            });
            document.querySelector('a[onclick="showSuperAdminSection()"]').classList.add('active');
        }

        function hideSuperAdminSection() {
            document.getElementById('superAdminSection').style.display = 'none';
            showMainDashboard();
        }

        // Show main dashboard content
        function showMainDashboard() {
            // Show main dashboard sections
            const mainSections = ['userManagementSection', 'fieldWorkerManagementSection'];
            mainSections.forEach(sectionId => {
                const section = document.getElementById(sectionId);
                if (section) {
                    section.style.display = 'block';
                }
            });

            // Hide special sections
            const specialSections = ['superAdminSection', 'fhsisReportSection'];
            specialSections.forEach(sectionId => {
                const section = document.getElementById(sectionId);
                if (section) {
                    section.style.display = 'none';
                }
            });

            // Update sidebar active state
            document.querySelectorAll('.sidebar-link').forEach(link => {
                link.classList.remove('active');
            });
            document.querySelector('a[onclick="showMainDashboard()"]').classList.add('active');
        }

        // FHSIS Report Functions
        function showFHSISReportSection() {
            // Hide all other sections
            const sections = document.querySelectorAll('.content-card');
            sections.forEach(section => {
                if (section.id !== 'fhsisReportSection') {
                    section.style.display = 'none';
                }
            });

            // Show FHSIS report section
            document.getElementById('fhsisReportSection').style.display = 'block';

            // Load recent sent reports
            loadRecentSentReports();

            // Update sidebar active state
            document.querySelectorAll('.sidebar-link').forEach(link => {
                link.classList.remove('active');
            });
            document.querySelector('a[onclick="showFHSISReportSection()"]').classList.add('active');
        }

        // Load recent sent reports to super admin
        function loadRecentSentReports() {
            const recentReportsDiv = document.getElementById('recentSentReports');
            if (!recentReportsDiv) return;

            // Show loading state
            recentReportsDiv.innerHTML = `
                <div class="text-center py-3">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2 text-muted">Loading recent reports...</p>
                </div>
            `;

            // Fetch recent reports from the current user
            fetch('get_user_fhsis_reports.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        if (data.reports.length === 0) {
                            recentReportsDiv.innerHTML = `
                                <div class="text-center py-4 text-muted">
                                    <i class="bi bi-inbox fs-1 text-muted"></i>
                                    <p class="mt-2">No reports sent yet</p>
                                    <small>Your submitted FHSIS reports will appear here</small>
                                </div>
                            `;
                        } else {
                            let html = `
                                <table class="table table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Quarter/Year</th>
                                            <th>Type</th>
                                            <th>Date Submitted</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                            `;

                            data.reports.forEach(report => {
                                const statusClass = report.status === 'pending' ? 'badge bg-warning' :
                                    report.status === 'approved' ? 'badge bg-success' : 'badge bg-danger';
                                const typeClass = report.quarter === 'Annual' ? 'badge bg-primary' : 'badge bg-info';

                                html += `
                                    <tr>
                                        <td><strong>${report.quarter} ${report.year}</strong></td>
                                        <td><span class="${typeClass}">${report.quarter}</span></td>
                                        <td>${formatDate(report.created_at)}</td>
                                        <td><span class="${statusClass}">${report.status.charAt(0).toUpperCase() + report.status.slice(1)}</span></td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary" onclick="viewUserReport(${report.id})">
                                                <i class="bi bi-eye"></i> View
                                            </button>
                                        </td>
                                    </tr>
                                `;
                            });

                            html += `
                                    </tbody>
                                </table>
                            `;

                            recentReportsDiv.innerHTML = html;
                        }
                    } else {
                        recentReportsDiv.innerHTML = `
                            <div class="alert alert-warning">
                                <i class="bi bi-exclamation-triangle me-2"></i>
                                ${data.message || 'Error loading reports'}
                            </div>
                        `;
                    }
                })
                .catch(error => {
                    console.error('Error loading recent reports:', error);
                    recentReportsDiv.innerHTML = `
                        <div class="alert alert-danger">
                            <i class="bi bi-x-circle me-2"></i>
                            Error loading reports. Please try again.
                        </div>
                    `;
                });
        }

        // View user's own report
        function viewUserReport(reportId) {
            fetch(`get_fhsis_report_details.php?id=${reportId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const report = data.report;
                        Swal.fire({
                            title: `Your FHSIS Report - ${report.quarter} ${report.year}`,
                            html: `
                                <div class="text-start">
                                    <div class="row">
                                        <div class="col-6">
                                            <p><strong>Report ID:</strong> ${report.id}</p>
                                            <p><strong>Quarter:</strong> ${report.quarter}</p>
                                            <p><strong>Year:</strong> ${report.year}</p>
                                            <p><strong>Status:</strong> <span class="badge ${report.status === 'pending' ? 'bg-warning' : report.status === 'pending' ? 'bg-success' : 'bg-danger'}">${report.status.charAt(0).toUpperCase() + report.status.slice(1)}</span></p>
                                        </div>
                                        <div class="col-6">
                                            <p><strong>Submitted Date:</strong> ${formatDate(report.created_at)}</p>
                                            <p><strong>Population:</strong> ${report.projected_population?.toLocaleString() || 'N/A'}</p>
                                            <p><strong>Households:</strong> ${report.projected_households?.toLocaleString() || 'N/A'}</p>
                                        </div>
                                    </div>
                                    <hr>
                                    <div class="row">
                                        <div class="col-6">
                                            <h6 class="text-primary">Water Supply Services</h6>
                                            <p><strong>Basic Water Supply:</strong> ${report.basic_water_supply_total} (${report.basic_water_supply_percentage}%)</p>
                                            <p><strong>Safe Drinking Water:</strong> ${report.safe_drinking_water_total} (${report.safe_drinking_water_percentage}%)</p>
                                        </div>
                                        <div class="col-6">
                                            <h6 class="text-success">Sanitation Services</h6>
                                            <p><strong>Basic Sanitation:</strong> ${report.basic_sanitation_total} (${report.basic_sanitation_percentage}%)</p>
                                            <p><strong>Safe Sanitation:</strong> ${report.safe_sanitation_total} (${report.safe_sanitation_percentage}%)</p>
                                        </div>
                                    </div>
                                </div>
                            `,
                            icon: 'info',
                            confirmButtonText: 'Close',
                            width: '700px'
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.message || 'Failed to load report details',
                            confirmButtonText: 'OK'
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to load report details',
                        confirmButtonText: 'OK'
                    });
                });
        }

        function hideFHSISReportSection() {
            document.getElementById('fhsisReportSection').style.display = 'none';
            showMainDashboard();
        }

        // Handle super admin form submission
        document.addEventListener('DOMContentLoaded', function() {
            const superAdminForm = document.getElementById('superAdminForm');
            if (superAdminForm) {
                superAdminForm.addEventListener('submit', function(e) {
                    e.preventDefault();

                    const formData = new FormData(this);

                    // Show loading state
                    const submitBtn = this.querySelector('button[type="submit"]');
                    const originalText = submitBtn.innerHTML;
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Creating...';
                    submitBtn.disabled = true;

                    fetch('create_super_admin_ajax.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => {
                            console.log('Response status:', response.status);
                            if (!response.ok) {
                                throw new Error(`HTTP error! status: ${response.status}`);
                            }
                            return response.json();
                        })
                        .then(data => {
                            console.log('Response data:', data);
                            if (data.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Super Admin Created!',
                                    text: data.message,
                                    confirmButtonText: 'OK'
                                }).then(() => {
                                    // Reset form
                                    superAdminForm.reset();
                                    hideSuperAdminSection();
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Creation Failed',
                                    text: data.message || 'Unknown error occurred',
                                    confirmButtonText: 'OK'
                                });
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: 'An error occurred while creating the super admin account. Please check the console for details.',
                                confirmButtonText: 'OK'
                            });
                        })
                        .finally(() => {
                            // Reset button state
                            submitBtn.innerHTML = originalText;
                            submitBtn.disabled = false;
                        });
                });
            }
        });

        // Initialize modal user management
        document.addEventListener('DOMContentLoaded', function() {
            // Add event listeners for modal user management
            const modalUserSearchInput = document.getElementById('modalUserSearchInput');
            const modalUserRoleFilter = document.getElementById('modalUserRoleFilter');
            const modalUserStatusFilter = document.getElementById('modalUserStatusFilter');

            if (modalUserSearchInput) {
                modalUserSearchInput.addEventListener('input', filterModalUsers);
            }
            if (modalUserRoleFilter) {
                modalUserRoleFilter.addEventListener('change', filterModalUsers);
            }
            if (modalUserStatusFilter) {
                modalUserStatusFilter.addEventListener('change', filterModalUsers);
            }

            // Load modal users when modal is shown
            const userManagementModal = document.getElementById('userManagementModal');
            if (userManagementModal) {
                userManagementModal.addEventListener('show.bs.modal', function() {
                    loadModalUsers();
                });
            }

            // Initialize user management
            initializeUserManagement();

            // Initialize field worker management
            initializeFieldWorkerManagement();

            // Handle anchor links for navigation
            handleAnchorNavigation();

            // Show main dashboard by default
            showMainDashboard();

            // Check if we should show field worker section (from URL parameter or hash)
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('section') === 'fieldworkers' || urlParams.get('scroll') === 'fieldworkers') {
                showFieldWorkerSection();
            }

            // Also check for hash-based navigation
            if (window.location.hash.includes('#fieldworkers')) {
                const hash = window.location.hash;
                if (hash.includes('&action=')) {
                    const action = hash.split('&action=')[1];
                    showFieldWorkerSection(action);
                } else {
                    showFieldWorkerSection();
                }
            }

            // Handle FHSIS Report form submission
            const fhsisReportForm = document.getElementById('fhsisReportForm');
            if (fhsisReportForm) {
                console.log('FHSIS Report form found, adding event listener');
                fhsisReportForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    console.log('Form submission intercepted');

                    // Show confirmation dialog before submitting
                    Swal.fire({
                        title: 'Confirm Submission',
                        text: 'Are you sure you want to submit this FHSIS report to the Super Admin? This action cannot be undone.',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#3085d6',
                        cancelButtonColor: '#d33',
                        confirmButtonText: 'Yes, Submit Report',
                        cancelButtonText: 'Cancel'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            submitFHSISReport(this);
                        }
                    });
                });
            } else {
                console.error('FHSIS Report form not found!');
            }

            // Function to submit FHSIS report
            function submitFHSISReport(form) {
                const formData = new FormData(form);

                // Show loading state
                const submitBtn = form.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Submitting...';
                submitBtn.disabled = true;

                // Submit form data to fhsis_working.php
                console.log('Submitting form data:', Object.fromEntries(formData));
                console.log('Form action:', form.action);
                console.log('Form method:', form.method);

                fetch('fhsis_simple.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => {
                        console.log('Response status:', response.status);
                        console.log('Response headers:', response.headers);

                        // Check if response is ok
                        if (!response.ok) {
                            throw new Error(`HTTP error! status: ${response.status}`);
                        }

                        // Get response text first to debug
                        return response.text().then(text => {
                            console.log('Response text:', text);

                            // Try to parse as JSON
                            try {
                                if (text.trim() === '') {
                                    throw new Error('Empty response received');
                                }
                                return JSON.parse(text);
                            } catch (parseError) {
                                console.error('JSON parse error:', parseError);
                                console.error('Raw response:', text);
                                throw new Error('Invalid JSON response: ' + text.substring(0, 100));
                            }
                        });
                    })
                    .then(data => {
                        console.log('Response data:', data);
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Report Submitted Successfully!',
                                text: data.message,
                                confirmButtonText: 'OK'
                            }).then(() => {
                                // Reset form
                                form.reset();
                                hideFHSISReportSection();
                                // Refresh recent reports
                                loadRecentSentReports();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Submission Failed',
                                text: data.message || 'Unknown error occurred',
                                confirmButtonText: 'OK'
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'An error occurred while submitting the report: ' + error.message,
                            confirmButtonText: 'OK'
                        });
                    })
                    .finally(() => {
                        // Reset button state
                        submitBtn.innerHTML = originalText;
                        submitBtn.disabled = false;
                    });
            }


        });

        // Field Worker Management Variables
        let allFieldWorkers = [];
        let filteredFieldWorkers = [];
        let currentFieldWorkerPage = 1;
        const fieldWorkersPerPage = 10;

        // Initialize field worker management
        function initializeFieldWorkerManagement() {
            // Add event listeners for field worker management
            const fieldWorkerSearchInput = document.getElementById('fieldWorkerSearchInput');
            const fieldWorkerStatusFilter = document.getElementById('fieldWorkerStatusFilter');
            const fieldWorkerPermissionFilter = document.getElementById('fieldWorkerPermissionFilter');

            if (fieldWorkerSearchInput) {
                fieldWorkerSearchInput.addEventListener('input', filterFieldWorkers);
            }
            if (fieldWorkerStatusFilter) {
                fieldWorkerStatusFilter.addEventListener('change', filterFieldWorkers);
            }
            if (fieldWorkerPermissionFilter) {
                fieldWorkerPermissionFilter.addEventListener('change', filterFieldWorkers);
            }

            // Load field workers on page load
            loadFieldWorkers();

            // Add event listeners for permission level changes
            const grantPermissionLevel = document.getElementById('grant_permission_level');
            if (grantPermissionLevel) {
                grantPermissionLevel.addEventListener('change', updatePermissionDetails);
            }
        }

        // User Management Variables
        let allUsers = [];
        let filteredUsers = [];
        let currentUserPage = 1;
        const usersPerPage = 10;

        // Initialize user management
        function initializeUserManagement() {
            // Add event listeners for user management
            const userSearchInput = document.getElementById('userSearchInput');
            const userRoleFilter = document.getElementById('userRoleFilter');
            const userStatusFilter = document.getElementById('userStatusFilter');

            if (userSearchInput) {
                userSearchInput.addEventListener('input', filterUsers);
            }
            if (userRoleFilter) {
                userRoleFilter.addEventListener('change', filterUsers);
            }
            if (userStatusFilter) {
                userStatusFilter.addEventListener('change', filterUsers);
            }

            // Load users on page load
            loadUsers();
        }

        // Load users from database
        function loadUsers() {
            const usersList = document.getElementById('usersList');
            if (!usersList) return;

            usersList.innerHTML = '<tr><td colspan="7" class="text-center p-5"><div class="spinner-border spinner-border-sm" role="status"><span class="visually-hidden">Loading...</span></div></td></tr>';

            fetch('get_users_ajax.php')
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('User data response:', data); // Debug log
                    if (data.success) {
                        allUsers = data.users;
                        filteredUsers = [...allUsers];
                        displayUsers();
                    } else {
                        let errorMessage = data.message;
                        if (data.debug) {
                            errorMessage += ' (Debug: ' + JSON.stringify(data.debug) + ')';
                        }
                        usersList.innerHTML = '<tr><td colspan="7" class="text-center p-5 text-danger">Error loading users: ' + errorMessage + '</td></tr>';
                        console.error('User loading error:', data); // Debug log
                    }
                })
                .catch(error => {
                    console.error('Fetch error:', error);
                    usersList.innerHTML = '<tr><td colspan="7" class="text-center p-5 text-danger">Error loading users: ' + error.message + '</td></tr>';
                });
        }

        // Display users in table
        function displayUsers() {
            const usersList = document.getElementById('usersList');
            if (!usersList) return;

            const startIndex = (currentUserPage - 1) * usersPerPage;
            const endIndex = startIndex + usersPerPage;
            const usersToShow = filteredUsers.slice(startIndex, endIndex);

            if (usersToShow.length === 0) {
                usersList.innerHTML = '<tr><td colspan="7" class="text-center p-5">No users found</td></tr>';
                return;
            }

            usersList.innerHTML = usersToShow.map(user => {
                const roleDisplay = getRoleDisplayName(user.role);
                const roleColor = getRoleBadgeColor(user.role);

                return `
                <tr>
                    <td>${user.id}</td>
                    <td>${user.username}</td>
                    <td>${user.email}</td>
                    <td><span class="badge bg-${roleColor}">${roleDisplay}</span></td>
                    <td>
                        <span class="status-indicator ${user.is_active == 1 ? 'status-active' : 'status-inactive'}"></span>
                        ${user.is_active == 1 ? 'Active' : 'Inactive'}
                    </span>
                    </td>
                    <td>${formatDate(user.created_at)}</td>
                    <td>
                        <div class="btn-group btn-group-sm" role="group">
                            <button type="button" class="btn btn-outline-primary" onclick="editUser(${user.id})" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button type="button" class="btn ${user.is_active == 1 ? 'btn-outline-warning' : 'btn-outline-success'}" 
                                    onclick="toggleUserStatus(${user.id}, '${user.username}', ${user.is_active})" 
                                    title="${user.is_active == 1 ? 'Deactivate' : 'Activate'}">
                                <i class="bi ${user.is_active == 1 ? 'bi-person-x' : 'bi-person-check'}"></i>
                            </button>
                            <button type="button" class="btn btn-outline-danger" onclick="deleteUserConfirm(${user.id}, '${user.username}')" title="Delete">
                            </button>
                        </div>
                    </td>
                </tr>
            `;
            }).join('');

            displayUserPagination();
        }

        // Display user pagination
        function displayUserPagination() {
            const totalPages = Math.ceil(filteredUsers.length / usersPerPage);
            const paginationContainer = document.getElementById('userPaginationControls');

            if (!paginationContainer) return;

            if (totalPages <= 1) {
                paginationContainer.innerHTML = '';
                return;
            }

            let paginationHTML = '<nav><ul class="pagination">';

            // Previous button
            paginationHTML += `<li class="page-item ${currentUserPage === 1 ? 'disabled' : ''}">
                <a class="page-link" href="javascript:void(0)" onclick="changeUserPage(${currentUserPage - 1}); return false;">Previous</a>
            </li>`;

            // Page numbers
            for (let i = 1; i <= totalPages; i++) {
                paginationHTML += `<li class="page-item ${i === currentUserPage ? 'active' : ''}">
                    <a class="page-link" href="javascript:void(0)" onclick="changeUserPage(${i}); return false;">${i}</a>
                </li>`;
            }

            // Next button
            paginationHTML += `<li class="page-item ${currentUserPage === totalPages ? 'disabled' : ''}">
                <a class="page-link" href="javascript:void(0)" onclick="changeUserPage(${currentUserPage + 1}); return false;">Next</a>
            </li>`;

            paginationHTML += '</ul></nav>';
            paginationContainer.innerHTML = paginationHTML;
        }

        // Change user page
        function changeUserPage(page) {
            const totalPages = Math.ceil(filteredUsers.length / usersPerPage);
            if (page >= 1 && page <= totalPages) {
                currentUserPage = page;
                displayUsers();

                // Smooth scroll to user management section
                const userManagementSection = document.getElementById('userManagementSection');
                if (userManagementSection) {
                    setTimeout(() => {
                        userManagementSection.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }, 100);
                }
            }
        }

        // Filter users
        function filterUsers() {
            const searchTerm = document.getElementById('userSearchInput')?.value.toLowerCase() || '';
            const roleFilter = document.getElementById('userRoleFilter')?.value || '';
            const statusFilter = document.getElementById('userStatusFilter')?.value || '';

            filteredUsers = allUsers.filter(user => {
                const matchesSearch = user.username.toLowerCase().includes(searchTerm) ||
                    user.email.toLowerCase().includes(searchTerm);
                const matchesRole = !roleFilter || user.role === roleFilter;
                const matchesStatus = !statusFilter || user.is_active.toString() === statusFilter;

                return matchesSearch && matchesRole && matchesStatus;
            });

            currentUserPage = 1;
            displayUsers();
        }

        // Clear user filters
        function clearUserFilters() {
            document.getElementById('userSearchInput').value = '';
            document.getElementById('userRoleFilter').value = '';
            document.getElementById('userStatusFilter').value = '';
            filterUsers();
        }

        // Refresh user list
        function refreshUserList() {
            loadUsers();
        }

        // Edit user
        function editUser(userId) {
            const user = allUsers.find(u => u.id == userId);
            if (!user) return;

            // Populate edit form
            document.getElementById('edit_user_id').value = user.id;
            document.getElementById('edit_username').value = user.username;
            document.getElementById('edit_email').value = user.email;
            document.getElementById('edit_role').value = user.role;
            document.getElementById('edit_status').value = user.is_active;
            document.getElementById('edit_password').value = '';
            document.getElementById('edit_confirm_password').value = '';

            // Show modal
            $('#editUserModal').modal('show');
        }

        // Delete user confirmation
        function deleteUserConfirm(userId, username) {
            document.getElementById('deleteUserName').textContent = username;
            document.getElementById('confirmDeleteUser').setAttribute('data-user-id', userId);
            $('#deleteUserModal').modal('show');
        }

        // Submit add user
        function submitAddUser() {
            const form = document.getElementById('addUserForm');
            const formData = new FormData(form);

            fetch('dashboard.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'User Created!',
                            text: data.message,
                            confirmButtonText: 'OK'
                        }).then(() => {
                            $('#addUserModal').modal('hide');
                            form.reset();
                            loadUsers();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Creation Failed',
                            text: data.message || 'Unknown error occurred',
                            confirmButtonText: 'OK'
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'An error occurred while creating the user.',
                        confirmButtonText: 'OK'
                    });
                });
        }

        // Submit edit user
        function submitEditUser() {
            const form = document.getElementById('editUserForm');
            const formData = new FormData(form);

            fetch('dashboard.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'User Updated!',
                            text: data.message,
                            confirmButtonText: 'OK'
                        }).then(() => {
                            $('#editUserModal').modal('hide');
                            loadUsers();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Update Failed',
                            text: data.message || 'Unknown error occurred',
                            confirmButtonText: 'OK'
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'An error occurred while updating the user.',
                        confirmButtonText: 'OK'
                    });
                });
        }

        // Delete user
        function deleteUser(userId) {
            const formData = new FormData();
            formData.append('action', 'delete_user');
            formData.append('ajax', 'true');
            formData.append('user_id', userId);

            fetch('dashboard.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'User Deleted!',
                            text: data.message,
                            confirmButtonText: 'OK'
                        }).then(() => {
                            $('#deleteUserModal').modal('hide');
                            loadUsers();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Delete Failed',
                            text: data.message || 'Unknown error occurred',
                            confirmButtonText: 'OK'
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'An error occurred while deleting the user.',
                        confirmButtonText: 'OK'
                    });
                });
        }

        // Toggle user status (activate/deactivate)
        function toggleUserStatus(userId, username, currentStatus) {
            const action = currentStatus == 1 ? 'deactivate' : 'activate';
            const statusText = currentStatus == 1 ? 'deactivate' : 'activate';

            Swal.fire({
                title: 'Confirm Action',
                text: `Are you sure you want to ${statusText} the user "${username}"?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: currentStatus == 1 ? '#d33' : '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: `Yes, ${statusText}!`,
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append('action', 'toggle_user_status');
                    formData.append('ajax', 'true');
                    formData.append('user_id', userId);
                    formData.append('current_status', currentStatus);

                    fetch('dashboard.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => response.json())
                        .then(data => {
                            console.log('Toggle status response:', data); // Debug log
                            if (data.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Status Updated!',
                                    text: data.message,
                                    confirmButtonText: 'OK'
                                }).then(() => {
                                    loadUsers();
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Update Failed',
                                    text: data.message || 'Unknown error occurred',
                                    confirmButtonText: 'OK'
                                });
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: 'An error occurred while updating the user status.',
                                confirmButtonText: 'OK'
                            });
                        });
                }
            });
        }

        // Get role badge color
        function getRoleBadgeColor(role) {
            if (!role || role === '' || role === null) {
                return 'danger'; // Red for missing roles
            }
            switch (role) {
                case 'admin':
                    return 'danger';
                case 'field_worker':
                    return 'primary';
                case 'client':
                    return 'success';
                case 'bhw':
                    return 'warning';
                case 'fhsis_super_admin':
                    return 'dark';
                default:
                    return 'secondary';
            }
        }

        // Get role display name
        function getRoleDisplayName(role) {
            if (!role || role === '' || role === null) {
                return 'No Role';
            }
            switch (role) {
                case 'admin':
                    return 'Admin';
                case 'field_worker':
                    return 'Field Worker';
                case 'client':
                    return 'Client';
                case 'bhw':
                    return 'BHW Client';
                case 'fhsis_super_admin':
                    return 'FHSIS Super Admin';
                default:
                    return role;
            }
        }

        // Format date function
        function formatDate(dateString) {
            if (!dateString) return 'N/A';

            try {
                const date = new Date(dateString);
                if (isNaN(date.getTime())) return 'Invalid Date';

                return date.toLocaleDateString('en-US', {
                    year: 'numeric',
                    month: 'short',
                    day: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit'
                });
            } catch (error) {
                return 'Invalid Date';
            }
        }

        // Handle anchor navigation
        function handleAnchorNavigation() {
            // Check if there's a hash in the URL
            if (window.location.hash) {
                const hash = window.location.hash.substring(1); // Remove the #

                // Wait a bit for the page to fully load
                setTimeout(() => {
                    const targetElement = document.getElementById(hash);
                    if (targetElement) {
                        // Scroll to the target element
                        targetElement.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });

                        // Add a highlight effect
                        targetElement.style.transition = 'background-color 0.3s ease';
                        targetElement.style.backgroundColor = '#e3f2fd';
                        setTimeout(() => {
                            targetElement.style.backgroundColor = '';
                        }, 2000);
                    }
                }, 500);
            }
        }

        // Toggle field worker submenu
        function toggleFieldWorkerSubmenu() {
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
        }

        // Show field worker section
        function showFieldWorkerSection(action = null) {
            // Try immediate execution first
            let fieldWorkerSection = document.getElementById('fieldWorkerManagementSection');

            if (!fieldWorkerSection) {
                // If not found immediately, wait a bit and try again
                setTimeout(() => {
                    fieldWorkerSection = document.getElementById('fieldWorkerManagementSection');

                    if (fieldWorkerSection) {
                        // Scroll to the field worker section
                        fieldWorkerSection.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });

                        // Add a highlight effect
                        fieldWorkerSection.style.transition = 'background-color 0.3s ease';
                        fieldWorkerSection.style.backgroundColor = '#e3f2fd';
                        setTimeout(() => {
                            fieldWorkerSection.style.backgroundColor = '';
                        }, 2000);

                        // Handle specific actions
                        handleFieldWorkerAction(action);
                    }
                }, 500);
            } else {
                // Scroll to the field worker section
                fieldWorkerSection.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });

                // Add a highlight effect
                fieldWorkerSection.style.transition = 'background-color 0.3s ease';
                fieldWorkerSection.style.backgroundColor = '#e3f2fd';
                setTimeout(() => {
                    fieldWorkerSection.style.backgroundColor = '';
                }, 2000);

                // Handle specific actions
                handleFieldWorkerAction(action);
            }
        }

        // Handle field worker actions
        function handleFieldWorkerAction(action) {
            if (!action) return;

            switch (action) {
                case 'add':
                    // Open add field worker modal
                    setTimeout(() => {
                        const addModal = new bootstrap.Modal(document.getElementById('addFieldWorkerModal'));
                        addModal.show();
                    }, 1000);
                    break;

                case 'permissions':
                    // Show permissions management (could be a tab or section)
                    showPermissionsSection();
                    break;

                case 'assignments':
                    // Show task assignments section
                    showAssignmentsSection();
                    break;

                case 'reports':
                    // Show field worker reports
                    showReportsSection();
                    break;
            }
        }

        // Show permissions section
        function showPermissionsSection() {
            // This could show a permissions management interface
            console.log('Showing permissions management...');
            // You can implement specific permissions UI here
        }

        // Show assignments section
        function showAssignmentsSection() {
            // This could show task assignments interface
            console.log('Showing task assignments...');
            // You can implement specific assignments UI here
        }

        // Show reports section
        function showReportsSection() {
            // This could show field worker reports
            console.log('Showing field worker reports...');
            // You can implement specific reports UI here
        }

        // Navigate to field workers (global function)
        function navigateToFieldWorkers() {
            // Check if we're already on the dashboard
            if (window.location.pathname.includes('dashboard.php')) {
                // If on dashboard, just scroll to the section
                showFieldWorkerSection();
            } else {
                // If on another page, navigate to dashboard with parameter
                window.location.href = 'dashboard.php?section=fieldworkers';
            }
        }

        // Make function globally available
        window.navigateToFieldWorkers = navigateToFieldWorkers;

        // Load field workers from database
        function loadFieldWorkers() {
            const fieldWorkersList = document.getElementById('fieldWorkersList');
            if (!fieldWorkersList) return;

            fieldWorkersList.innerHTML = '<tr><td colspan="8" class="text-center p-5"><div class="spinner-border spinner-border-sm" role="status"><span class="visually-hidden">Loading...</span></div></td></tr>';

            fetch('get_field_workers_ajax.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        allFieldWorkers = data.field_workers;
                        filteredFieldWorkers = [...allFieldWorkers];
                        displayFieldWorkers();
                    } else {
                        fieldWorkersList.innerHTML = '<tr><td colspan="8" class="text-center p-5 text-danger">Error loading field workers: ' + data.message + '</td></tr>';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    fieldWorkersList.innerHTML = '<tr><td colspan="8" class="text-center p-5 text-danger">Error loading field workers</td></tr>';
                });
        }

        // Display field workers in table
        function displayFieldWorkers() {
            const fieldWorkersList = document.getElementById('fieldWorkersList');
            if (!fieldWorkersList) return;

            const startIndex = (currentFieldWorkerPage - 1) * fieldWorkersPerPage;
            const endIndex = startIndex + fieldWorkersPerPage;
            const fieldWorkersToShow = filteredFieldWorkers.slice(startIndex, endIndex);

            if (fieldWorkersToShow.length === 0) {
                fieldWorkersList.innerHTML = '<tr><td colspan="8" class="text-center p-5">No field workers found</td></tr>';
                return;
            }

            fieldWorkersList.innerHTML = fieldWorkersToShow.map(worker => {
                const statusBadge = worker.is_active == 1 ?
                    '<span class="badge bg-success">Active</span>' :
                    '<span class="badge bg-danger">Inactive</span>';

                const permissionBadge = getPermissionBadge(worker.permission_level);

                return `
                <tr>
                    <td>${worker.id}</td>
                    <td>${worker.username}</td>
                    <td>${worker.email}</td>
                    <td>${statusBadge}</td>
                    <td>${permissionBadge}</td>
                    <td>${worker.assigned_tasks || 0}</td>
                    <td>${formatDate(worker.created_at)}</td>
                    <td>
                        <div class="btn-group btn-group-sm" role="group">
                            <button type="button" class="btn btn-outline-primary" onclick="editFieldWorker(${worker.id})" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button type="button" class="btn btn-outline-danger" onclick="deleteFieldWorkerConfirm(${worker.id}, '${worker.username}')" title="Delete">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `;
            }).join('');

            displayFieldWorkerPagination();
        }

        // Display field worker pagination
        function displayFieldWorkerPagination() {
            const totalPages = Math.ceil(filteredFieldWorkers.length / fieldWorkersPerPage);
            const paginationContainer = document.getElementById('fieldWorkerPaginationControls');

            if (!paginationContainer) return;

            if (totalPages <= 1) {
                paginationContainer.innerHTML = '';
                return;
            }

            let paginationHTML = '<nav><ul class="pagination">';

            // Previous button
            paginationHTML += `<li class="page-item ${currentFieldWorkerPage === 1 ? 'disabled' : ''}">
                <a class="page-link" href="javascript:void(0)" onclick="changeFieldWorkerPage(${currentFieldWorkerPage - 1}); return false;">Previous</a>
            </li>`;

            // Page numbers
            for (let i = 1; i <= totalPages; i++) {
                paginationHTML += `<li class="page-item ${i === currentFieldWorkerPage ? 'active' : ''}">
                    <a class="page-link" href="javascript:void(0)" onclick="changeFieldWorkerPage(${i}); return false;">${i}</a>
                </li>`;
            }

            // Next button
            paginationHTML += `<li class="page-item ${currentFieldWorkerPage === totalPages ? 'disabled' : ''}">
                <a class="page-link" href="javascript:void(0)" onclick="changeFieldWorkerPage(${currentFieldWorkerPage + 1}); return false;">Next</a>
            </li>`;

            paginationHTML += '</ul></nav>';
            paginationContainer.innerHTML = paginationHTML;
        }

        // Change field worker page
        function changeFieldWorkerPage(page) {
            const totalPages = Math.ceil(filteredFieldWorkers.length / fieldWorkersPerPage);
            if (page >= 1 && page <= totalPages) {
                currentFieldWorkerPage = page;
                displayFieldWorkers();

                // Smooth scroll to field worker management section
                const fieldWorkerManagementSection = document.getElementById('fieldWorkerManagementSection');
                if (fieldWorkerManagementSection) {
                    setTimeout(() => {
                        fieldWorkerManagementSection.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }, 100);
                }
            }
        }

        // Filter field workers
        function filterFieldWorkers() {
            const searchTerm = document.getElementById('fieldWorkerSearchInput')?.value.toLowerCase() || '';
            const statusFilter = document.getElementById('fieldWorkerStatusFilter')?.value || '';
            const permissionFilter = document.getElementById('fieldWorkerPermissionFilter')?.value || '';

            filteredFieldWorkers = allFieldWorkers.filter(worker => {
                const matchesSearch = worker.username.toLowerCase().includes(searchTerm) ||
                    worker.email.toLowerCase().includes(searchTerm);
                const matchesStatus = !statusFilter || worker.is_active.toString() === statusFilter;
                const matchesPermission = !permissionFilter || worker.permission_level === permissionFilter;

                return matchesSearch && matchesStatus && matchesPermission;
            });

            currentFieldWorkerPage = 1;
            displayFieldWorkers();
        }

        // Clear field worker filters
        function clearFieldWorkerFilters() {
            document.getElementById('fieldWorkerSearchInput').value = '';
            document.getElementById('fieldWorkerStatusFilter').value = '';
            document.getElementById('fieldWorkerPermissionFilter').value = '';
            filterFieldWorkers();
        }

        // Refresh field worker list
        function refreshFieldWorkerList() {
            loadFieldWorkers();
        }

        // Get permission badge
        function getPermissionBadge(permissionLevel) {
            switch (permissionLevel) {
                case 'basic':
                    return '<span class="badge bg-info">Basic</span>';
                case 'advanced':
                    return '<span class="badge bg-warning">Advanced</span>';
                case 'admin':
                    return '<span class="badge bg-danger">Admin</span>';
                default:
                    return '<span class="badge bg-secondary">Unknown</span>';
            }
        }

        // Edit field worker
        function editFieldWorker(workerId) {
            const worker = allFieldWorkers.find(w => w.id == workerId);
            if (!worker) return;

            // Populate edit form
            document.getElementById('edit_field_worker_id').value = worker.id;
            document.getElementById('edit_field_worker_username').value = worker.username;
            document.getElementById('edit_field_worker_email').value = worker.email;
            document.getElementById('edit_field_worker_permission_level').value = worker.permission_level;
            document.getElementById('edit_field_worker_status').value = worker.is_active;
            document.getElementById('edit_field_worker_notes').value = worker.notes || '';
            document.getElementById('edit_field_worker_password').value = '';
            document.getElementById('edit_field_worker_confirm_password').value = '';

            // Show modal
            $('#editFieldWorkerModal').modal('show');
        }

        // Grant permission
        function grantPermission(workerId, username) {
            const worker = allFieldWorkers.find(w => w.id == workerId);
            if (!worker) return;

            document.getElementById('grant_permission_worker_id').value = worker.id;
            document.getElementById('grantPermissionWorkerName').textContent = username;
            document.getElementById('grant_permission_level').value = worker.permission_level;

            updatePermissionDetails();
            $('#grantPermissionModal').modal('show');
        }

        // Update permission details
        function updatePermissionDetails() {
            const permissionLevel = document.getElementById('grant_permission_level').value;
            const detailsDiv = document.getElementById('permissionDetails');

            let details = '';
            switch (permissionLevel) {
                case 'basic':
                    details = '<ul class="mb-0"><li>View assigned tasks</li><li>Update task status</li><li>Submit basic reports</li></ul>';
                    break;
                case 'advanced':
                    details = '<ul class="mb-0"><li>All basic permissions</li><li>Create detailed reports</li><li>Manage task assignments</li><li>Access analytics</li></ul>';
                    break;
                case 'admin':
                    details = '<ul class="mb-0"><li>All advanced permissions</li><li>System configuration</li><li>User management</li><li>Full system access</li></ul>';
                    break;
                default:
                    details = '<small>Select a permission level to see details</small>';
            }

            detailsDiv.innerHTML = details;
        }

        // Delete field worker confirmation
        function deleteFieldWorkerConfirm(workerId, username) {
            document.getElementById('deleteFieldWorkerName').textContent = username;
            document.getElementById('confirmDeleteFieldWorker').setAttribute('data-worker-id', workerId);
            $('#deleteFieldWorkerModal').modal('show');
        }

        // Submit add field worker
        function submitAddFieldWorker() {
            const form = document.getElementById('addFieldWorkerForm');
            const formData = new FormData(form);

            fetch('dashboard.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Field Worker Added!',
                            text: data.message,
                            confirmButtonText: 'OK'
                        }).then(() => {
                            $('#addFieldWorkerModal').modal('hide');
                            form.reset();
                            loadFieldWorkers();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Add Failed',
                            text: data.message || 'Unknown error occurred',
                            confirmButtonText: 'OK'
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'An error occurred while adding the field worker.',
                        confirmButtonText: 'OK'
                    });
                });
        }

        // Submit edit field worker
        function submitEditFieldWorker() {
            const form = document.getElementById('editFieldWorkerForm');
            const formData = new FormData(form);

            fetch('dashboard.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Field Worker Updated!',
                            text: data.message,
                            confirmButtonText: 'OK'
                        }).then(() => {
                            $('#editFieldWorkerModal').modal('hide');
                            loadFieldWorkers();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Update Failed',
                            text: data.message || 'Unknown error occurred',
                            confirmButtonText: 'OK'
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'An error occurred while updating the field worker.',
                        confirmButtonText: 'OK'
                    });
                });
        }

        // Submit grant permission
        function submitGrantPermission() {
            const form = document.getElementById('grantPermissionForm');
            const formData = new FormData(form);

            fetch('dashboard.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Permission Granted!',
                            text: data.message,
                            confirmButtonText: 'OK'
                        }).then(() => {
                            $('#grantPermissionModal').modal('hide');
                            loadFieldWorkers();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Permission Grant Failed',
                            text: data.message || 'Unknown error occurred',
                            confirmButtonText: 'OK'
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'An error occurred while granting permission.',
                        confirmButtonText: 'OK'
                    });
                });
        }

        // Handle delete confirmations
        document.addEventListener('DOMContentLoaded', function() {
            // Handle delete user confirmation
            const confirmDeleteUser = document.getElementById('confirmDeleteUser');
            if (confirmDeleteUser) {
                confirmDeleteUser.addEventListener('click', function() {
                    const userId = this.getAttribute('data-user-id');
                    deleteUser(userId);
                });
            }

            // Handle delete field worker confirmation
            const confirmDeleteFieldWorker = document.getElementById('confirmDeleteFieldWorker');
            if (confirmDeleteFieldWorker) {
                confirmDeleteFieldWorker.addEventListener('click', function() {
                    const workerId = this.getAttribute('data-worker-id');
                    deleteFieldWorker(workerId);
                });
            }
        });

        // Delete field worker
        function deleteFieldWorker(workerId) {
            const formData = new FormData();
            formData.append('action', 'delete_field_worker');
            formData.append('ajax', 'true');
            formData.append('field_worker_id', workerId);

            fetch('dashboard.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Field Worker Deleted!',
                            text: data.message,
                            confirmButtonText: 'OK'
                        }).then(() => {
                            $('#deleteFieldWorkerModal').modal('hide');
                            loadFieldWorkers();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Delete Failed',
                            text: data.message || 'Unknown error occurred',
                            confirmButtonText: 'OK'
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'An error occurred while deleting the field worker.',
                        confirmButtonText: 'OK'
                    });
                });
        }

        let mapModalInstance = null;
        let leafletMap = null;

        // Initialize the modal instance once the DOM is ready
        document.addEventListener('DOMContentLoaded', function() {
            const mapModalElement = document.getElementById('mapLocationModal');
            if (mapModalElement) {
                mapModalInstance = new bootstrap.Modal(mapModalElement);

                // Invalidate map size after modal is shown to prevent gray tiles
                mapModalElement.addEventListener('shown.bs.modal', function() {
                    if (leafletMap) {
                        setTimeout(() => leafletMap.invalidateSize(), 10);
                    }
                });

                // Clean up the map instance when the modal is closed to save resources
                mapModalElement.addEventListener('hidden.bs.modal', function() {
                    if (leafletMap) {
                        leafletMap.remove();
                        leafletMap = null;
                        document.getElementById('mapContainer').innerHTML = ''; // Clear the container
                    }
                });
            }
        });

        /**
         * Shows a modal with a map pinpointing the exact location of an inspection.
         * @param {number} markerId The ID of the marker to display.
         * @param {string} address The address of the marker.
         */
        function showMapLocation(markerId, address) {
            if (!mapModalInstance) {
                console.error('Map modal has not been initialized.');
                return;
            }

            document.getElementById('mapLocationAddress').textContent = address;
            mapModalInstance.show();

            // Display a loading spinner while fetching coordinates
            const mapContainer = document.getElementById('mapContainer');
            mapContainer.innerHTML = '<div class="d-flex justify-content-center align-items-center h-100"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></div>';

            // Fetch coordinates from the new, dedicated endpoint
            fetch(`get_marker_coordinates.php?id=${markerId}`)
                .then(response => {
                    if (!response.ok) throw new Error('Network response was not successful.');
                    return response.json();
                })
                .then(data => {
                    if (leafletMap) {
                        leafletMap.remove(); // Ensure any old map instance is gone
                        leafletMap = null;
                    }

                    if (data.success && data.lat && data.lng) {
                        const lat = parseFloat(data.lat);
                        const lng = parseFloat(data.lng);

                        // Initialize Leaflet map in the container
                        leafletMap = L.map('mapContainer').setView([lat, lng], 16); // Zoom in closer for better detail

                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
                        }).addTo(leafletMap);

                        L.marker([lat, lng])
                            .addTo(leafletMap)
                            .bindPopup(`<b>${address}</b><br>Assigned Inspection Location.`)
                            .openPopup();

                    } else {
                        // Handle cases where coordinates could not be fetched
                        mapContainer.innerHTML = `<div class="d-flex justify-content-center align-items-center h-100"><p class="text-danger">Could not load map: ${data.message || 'Location not found.'}</p></div>`;
                    }
                })
                .catch(error => {
                    console.error('Error fetching coordinates:', error);
                    mapContainer.innerHTML = '<div class="d-flex justify-content-center align-items-center h-100"><p class="text-danger">An error occurred while loading the map.</p></div>';
                });
        }

        // Function to update inspections table
        function updateInspectionsTable(inspections) {
            const tableBody = document.getElementById('recentInspectionsTable');

            if (!inspections || inspections.length === 0) {
                tableBody.innerHTML = `
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            <i class="bi bi-inbox display-4 d-block mb-2"></i>
                            No inspections found
                        </td>
                    </tr>
                `;
                return;
            }

            tableBody.innerHTML = inspections.map(inspection => `
                <tr id="inspection-row-${inspection.id}" data-inspection-id="${inspection.id}">
                    <!-- Location Column -->
                    <td class="editable-cell" data-field="address">
                        <div class="view-mode">
                            <strong>${inspection.address || 'Location ' + inspection.id}</strong>
                            <br>
                            <small class="text-muted">
                                ${parseFloat(inspection.lat).toFixed(6)}, ${parseFloat(inspection.lng).toFixed(6)}
                            </small>
                        </div>
                        <div class="edit-mode" style="display: none;">
                            <input type="text" class="form-control form-control-sm"
                                   value="${inspection.address || ''}"
                                   data-field="address">
                        </div>
                    </td>

                    <!-- Field Worker Column -->
                    <td class="editable-cell" data-field="field_worker_id">
                        <div class="view-mode">
                            ${inspection.field_worker_name || inspection.field_worker_username || 'Unassigned'}
                        </div>
                        <div class="edit-mode" style="display: none;">
                            <select class="form-select form-select-sm" data-field="field_worker_id">
                                <option value="">Unassigned</option>
                                ${getFieldWorkersOptions(inspection.field_worker_id)}
                            </select>
                        </div>
                    </td>

                    <!-- Status Column -->
                    <td class="editable-cell" data-field="status">
                        <div class="view-mode">
                            <span class="badge bg-${
                                inspection.status === 'completed' ? 'success' :
                                inspection.status === 'in-progress' ? 'primary' : 'warning'
                            }">
                                ${(inspection.status || 'pending').charAt(0).toUpperCase() + (inspection.status || 'pending').slice(1)}
                            </span>
                        </div>
                        <div class="edit-mode" style="display: none;">
                            <select class="form-select form-select-sm" data-field="status">
                                <option value="pending" ${inspection.status === 'pending' ? 'selected' : ''}>Pending</option>
                                <option value="in-progress" ${inspection.status === 'in-progress' ? 'selected' : ''}>In Progress</option>
                                <option value="completed" ${inspection.status === 'completed' ? 'selected' : ''}>Completed</option>
                            </select>
                        </div>
                    </td>

                    <!-- Scheduled Date Column -->
                    <td class="editable-cell" data-field="scheduled_date">
                        <div class="view-mode">
                            ${inspection.scheduled_date ? new Date(inspection.scheduled_date).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }) : 'Not scheduled'}
                        </div>
                        <div class="edit-mode" style="display: none;">
                            <input type="date" class="form-control form-control-sm"
                                   value="${inspection.scheduled_date || ''}"
                                   data-field="scheduled_date">
                        </div>
                    </td>

                    <!-- Surveys Column (Read-only) -->
                    <td>
                        <span class="badge bg-info">${inspection.survey_count || 0} surveys</span>
                    </td>

                    <!-- Actions Column -->
                    <td>
                        <div class="view-mode">
                            <div class="btn-group" role="group">
                                <button class="btn btn-sm btn-outline-primary"
                                        onclick="viewInspectionDetails(${inspection.id})"
                                        title="View Details">
                                    <i class="bi bi-eye"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-warning"
                                        onclick="editInspection(${inspection.id})"
                                        title="Edit Inspection">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-info"
                                        onclick="viewInspectionOnMap(${inspection.id})"
                                        title="View on Map">
                                    <i class="bi bi-map"></i>
                                </button>
                            </div>
                        </div>
                        <div class="edit-mode" style="display: none;">
                            <div class="btn-group" role="group">
                                <button class="btn btn-sm btn-success"
                                        onclick="saveInspectionChanges(${inspection.id})"
                                        title="Save Changes">
                                    <i class="bi bi-check"></i>
                                </button>
                                <button class="btn btn-sm btn-secondary"
                                        onclick="cancelEditMode(${inspection.id})"
                                        title="Cancel">
                                    <i class="bi bi-x"></i>
                                </button>
                            </div>
                        </div>
                    </td>
                </tr>
            `).join('');
        }

        // Function to sort inspections by status priority
        function sortInspectionsByStatus(inspections) {
            return inspections.sort((a, b) => {
                // Define status priority (lower number = higher priority)
                const statusPriority = {
                    'pending': 1,
                    'in-progress': 2,
                    'done': 3,
                    'completed': 3,
                    'default': 4
                };
                
                const aPriority = statusPriority[a.status] || statusPriority.default;
                const bPriority = statusPriority[b.status] || statusPriority.default;
                
                // First sort by status priority
                if (aPriority !== bPriority) {
                    return aPriority - bPriority;
                }
                
                // Then sort by created_at descending (newest first within same status)
                return new Date(b.created_at) - new Date(a.created_at);
            });
        }

        // Function to refresh inspections data
        function refreshInspectionsData() {
            fetch('get_recent_inspections.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Sort inspections by status priority
                        const sortedInspections = sortInspectionsByStatus(data.inspections);
                        allInspections = sortedInspections;
                        filteredInspections = [...allInspections];
                        updateInspectionsTable(allInspections);
                    } else {
                        console.error('Error loading inspections:', data.message);
                        document.getElementById('recentInspectionsTable').innerHTML = `
                            <tr>
                                <td colspan="6" class="text-center text-danger py-4">
                                    <i class="bi bi-exclamation-triangle me-2"></i>
                                    Error loading inspections: ${data.message}
                                </td>
                            </tr>
                        `;
                    }
                })
                .catch(error => {
                    console.error('Error fetching inspections:', error);
                    document.getElementById('recentInspectionsTable').innerHTML = `
                        <tr>
                            <td colspan="6" class="text-center text-danger py-4">
                                <i class="bi bi-exclamation-triangle me-2"></i>
                                Error loading data. Please try again.
                            </td>
                        </tr>
                    `;
                });
        }

        // Action functions for inspections
        function viewInspectionDetails(inspectionId) {
            const inspection = allInspections.find(ins => ins.id == inspectionId);
            if (inspection) {
                Swal.fire({
                    title: 'Inspection Details',
                    html: `
                        <div class="text-start">
                            <p><strong>Location:</strong> ${inspection.address || 'Not specified'}</p>
                            <p><strong>Coordinates:</strong> ${parseFloat(inspection.lat).toFixed(6)}, ${parseFloat(inspection.lng).toFixed(6)}</p>
                            <p><strong>Status:</strong> <span class="badge bg-${
                                inspection.status === 'completed' ? 'success' :
                                inspection.status === 'in-progress' ? 'primary' : 'warning'
                            }">${(inspection.status || 'pending').charAt(0).toUpperCase() + (inspection.status || 'pending').slice(1)}</span></p>
                            <p><strong>Field Worker:</strong> ${inspection.field_worker_name || inspection.field_worker_username || 'Unassigned'}</p>
                            <p><strong>Scheduled Date:</strong> ${inspection.scheduled_date ? new Date(inspection.scheduled_date).toLocaleDateString() : 'Not scheduled'}</p>
                            <p><strong>Surveys:</strong> ${inspection.survey_count || 0} completed</p>
                            <p><strong>Created:</strong> ${new Date(inspection.created_at).toLocaleDateString()}</p>
                        </div>
                    `,
                    icon: 'info',
                    confirmButtonText: 'Close'
                });
            }
        }

        function editInspection(inspectionId) {
            const row = document.getElementById(`inspection-row-${inspectionId}`);
            if (!row) return;

            // Hide view mode, show edit mode
            row.querySelectorAll('.view-mode').forEach(el => el.style.display = 'none');
            row.querySelectorAll('.edit-mode').forEach(el => el.style.display = 'block');
        }

        function viewInspectionOnMap(inspectionId) {
            const inspection = allInspections.find(ins => ins.id == inspectionId);
            if (inspection) {
                // Open map with highlighted marker
                window.open(`map.php?highlight_marker=${inspectionId}`, '_blank');
            }
        }

        function saveInspectionChanges(inspectionId) {
            const row = document.getElementById(`inspection-row-${inspectionId}`);
            if (!row) return;

            // Collect form data
            const formData = new FormData();
            formData.append('action', 'update_inspection');
            formData.append('inspection_id', inspectionId);

            // Get values from edit mode inputs
            row.querySelectorAll('.edit-mode input, .edit-mode select').forEach(input => {
                const field = input.getAttribute('data-field');
                const value = input.value;
                formData.append(field, value);
            });

            // Show loading state
            const saveBtn = row.querySelector('[onclick="saveInspectionChanges(' + inspectionId + ')"]');
            const originalText = saveBtn.innerHTML;
            saveBtn.innerHTML = '<i class="bi bi-hourglass-split"></i>';
            saveBtn.disabled = true;

            // Submit changes
            fetch('update_inspection.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update the row with new data
                        updateRowViewMode(inspectionId, data.inspection);

                        // Show success message
                        Swal.fire({
                            title: 'Success!',
                            text: 'Inspection updated successfully.',
                            icon: 'success',
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 1500
                        });
                    } else {
                        Swal.fire('Error', data.message || 'Failed to update inspection.', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire('Error', 'An error occurred while updating the inspection.', 'error');
                })
                .finally(() => {
                    // Reset button state
                    saveBtn.innerHTML = originalText;
                    saveBtn.disabled = false;
                });
        }

        function cancelEditMode(inspectionId) {
            const row = document.getElementById(`inspection-row-${inspectionId}`);
            if (!row) return;

            // Show view mode, hide edit mode
            row.querySelectorAll('.view-mode').forEach(el => el.style.display = 'block');
            row.querySelectorAll('.edit-mode').forEach(el => el.style.display = 'none');
        }

        function updateRowViewMode(inspectionId, inspectionData) {
            const row = document.getElementById(`inspection-row-${inspectionId}`);
            if (!row || !inspectionData) return;

            // Update address
            const addressView = row.querySelector('[data-field="address"] .view-mode');
            if (addressView) {
                addressView.innerHTML = `
                    <strong>${inspectionData.address || 'Location ' + inspectionId}</strong>
                    <br>
                    <small class="text-muted">
                        ${parseFloat(inspectionData.lat).toFixed(6)}, ${parseFloat(inspectionData.lng).toFixed(6)}
                    </small>
                `;
            }

            // Update field worker
            const workerView = row.querySelector('[data-field="field_worker_id"] .view-mode');
            if (workerView) {
                workerView.textContent = inspectionData.field_worker_name || inspectionData.field_worker_username || 'Unassigned';
            }

            // Update status
            const statusView = row.querySelector('[data-field="status"] .view-mode');
            if (statusView) {
                const statusColor = inspectionData.status === 'completed' ? 'success' :
                    inspectionData.status === 'in-progress' ? 'primary' : 'warning';
                statusView.innerHTML = `
                    <span class="badge bg-${statusColor}">
                        ${(inspectionData.status || 'pending').charAt(0).toUpperCase() + (inspectionData.status || 'pending').slice(1)}
                    </span>
                `;
            }

            // Update scheduled date
            const dateView = row.querySelector('[data-field="scheduled_date"] .view-mode');
            if (dateView) {
                dateView.textContent = inspectionData.scheduled_date ?
                    new Date(inspectionData.scheduled_date).toLocaleDateString('en-US', {
                        month: 'short',
                        day: 'numeric',
                        year: 'numeric'
                    }) :
                    'Not scheduled';
            }

            // Update surveys count
            const surveysView = row.querySelector('td:nth-child(5)');
            if (surveysView) {
                surveysView.innerHTML = `<span class="badge bg-info">${inspectionData.survey_count || 0} surveys</span>`;
            }

            // Switch back to view mode
            row.querySelectorAll('.view-mode').forEach(el => el.style.display = 'block');
            row.querySelectorAll('.edit-mode').forEach(el => el.style.display = 'none');

            // Update the global data
            const index = allInspections.findIndex(ins => ins.id == inspectionId);
            if (index !== -1) {
                allInspections[index] = inspectionData;
                
                // Re-sort the inspections to maintain status-based ordering
                allInspections = sortInspectionsByStatus(allInspections);
                filteredInspections = [...allInspections];
                
                // Re-render the table to reflect the new order
                updateInspectionsTable(allInspections);
            }
        }

        function getFieldWorkersOptions(selectedId) {
            // This will be populated from PHP data
            return window.fieldWorkers ? window.fieldWorkers.map(worker =>
                `<option value="${worker.id}" ${worker.id == selectedId ? 'selected' : ''}>${worker.name}</option>`
            ).join('') : '';
        }

        // Make field workers available to JavaScript
        window.fieldWorkers = <?= json_encode($field_workers ?? []) ?>;

        // Function to populate field worker dropdown
        function populateFieldWorkerDropdown() {
            const dropdown = document.getElementById('field_worker_id');
            if (!dropdown || !window.fieldWorkers) return;
            
            // Clear existing options except the first one
            dropdown.innerHTML = '<option value="" disabled selected>Assign Field Worker</option>';
            
            // Add field workers
            window.fieldWorkers.forEach(worker => {
                const option = document.createElement('option');
                option.value = worker.id;
                option.textContent = worker.name;
                dropdown.appendChild(option);
            });
        }

        // Load inspections data on page load
        document.addEventListener('DOMContentLoaded', function() {
            refreshInspectionsData();
            // Ensure field worker dropdown is populated on page load
            populateFieldWorkerDropdown();
        });

        // Ensure field worker dropdown is populated when modal is shown
        document.getElementById('addMarkerModal').addEventListener('shown.bs.modal', function() {
            populateFieldWorkerDropdown();
        });
    </script>

    <!-- Add User Modal -->
    <div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-person-plus me-2"></i>Add New User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="addUserForm" method="POST">
                        <input type="hidden" name="action" value="create_user">
                        <input type="hidden" name="ajax" value="true">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="username" class="form-label">Username *</label>
                                <input type="text" class="form-control" id="username" name="username" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email Address *</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="role" class="form-label">Role *</label>
                                <select class="form-select" id="role" name="role" required>
                                    <option value="">Select Role</option>
                                    <option value="admin">Admin</option>
                                    <option value="field_worker">Field Worker</option>
                                    <option value="client">Client</option>
                                    <option value="bhw">BHW Client</option>
                                    <option value="fhsis_super_admin">FHSIS Super Admin</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="password" class="form-label">Password *</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Confirm Password *</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="submitAddUser()">
                        <i class="bi bi-person-plus me-2"></i>Create User
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil me-2"></i>Edit User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="editUserForm" method="POST">
                        <input type="hidden" name="action" value="update_user">
                        <input type="hidden" name="ajax" value="true">
                        <input type="hidden" id="edit_user_id" name="user_id">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="edit_username" class="form-label">Username *</label>
                                <input type="text" class="form-control" id="edit_username" name="username" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_email" class="form-label">Email Address *</label>
                                <input type="email" class="form-control" id="edit_email" name="email" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="edit_role" class="form-label">Role *</label>
                                <select class="form-select" id="edit_role" name="role" required>
                                    <option value="">Select Role</option>
                                    <option value="admin">Admin</option>
                                    <option value="field_worker">Field Worker</option>
                                    <option value="client">Client</option>
                                    <option value="bhw">BHW Client</option>
                                    <option value="fhsis_super_admin">FHSIS Super Admin</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_status" class="form-label">Status *</label>
                                <select class="form-select" id="edit_status" name="is_active" required>
                                    <option value="1">Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="edit_password" class="form-label">New Password (leave blank to keep current)</label>
                                <input type="password" class="form-control" id="edit_password" name="password">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_confirm_password" class="form-label">Confirm New Password</label>
                                <input type="password" class="form-control" id="edit_confirm_password" name="confirm_password">
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="submitEditUser()">
                        <i class="bi bi-check-circle me-2"></i>Update User
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete User Confirmation Modal -->
    <div class="modal fade" id="deleteUserModal" tabindex="-1" aria-labelledby="deleteUserModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-exclamation-triangle me-2"></i>Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete the user <strong id="deleteUserName"></strong>?</p>
                    <p class="text-danger"><small>This action cannot be undone.</small></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" id="confirmDeleteUser">
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Field Worker Modal -->
    <div class="modal fade" id="addFieldWorkerModal" tabindex="-1" aria-labelledby="addFieldWorkerModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-person-plus me-2"></i>Add New Field Worker</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="addFieldWorkerForm" method="POST">
                        <input type="hidden" name="action" value="create_field_worker">
                        <input type="hidden" name="ajax" value="true">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="field_worker_username" class="form-label">Username *</label>
                                <input type="text" class="form-control" id="field_worker_username" name="username" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="field_worker_email" class="form-label">Email Address *</label>
                                <input type="email" class="form-control" id="field_worker_email" name="email" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="field_worker_password" class="form-label">Password *</label>
                                <input type="password" class="form-control" id="field_worker_password" name="password" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="field_worker_confirm_password" class="form-label">Confirm Password *</label>
                                <input type="password" class="form-control" id="field_worker_confirm_password" name="confirm_password" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="field_worker_permission_level" class="form-label">Permission Level *</label>
                                <select class="form-select" id="field_worker_permission_level" name="permission_level" required>
                                    <option value="">Select Permission Level</option>
                                    <option value="basic">Basic</option>
                                    <option value="advanced">Advanced</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="field_worker_status" class="form-label">Status *</label>
                                <select class="form-select" id="field_worker_status" name="status" required>
                                    <option value="1">Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="field_worker_notes" class="form-label">Notes</label>
                            <textarea class="form-control" id="field_worker_notes" name="notes" rows="3" placeholder="Additional notes about this field worker"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="submitAddFieldWorker()">
                        <i class="bi bi-plus-circle me-2"></i>Add Field Worker
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Field Worker Modal -->
    <div class="modal fade" id="editFieldWorkerModal" tabindex="-1" aria-labelledby="editFieldWorkerModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil me-2"></i>Edit Field Worker</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="editFieldWorkerForm" method="POST">
                        <input type="hidden" name="action" value="update_field_worker">
                        <input type="hidden" name="ajax" value="true">
                        <input type="hidden" id="edit_field_worker_id" name="field_worker_id">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="edit_field_worker_username" class="form-label">Username *</label>
                                <input type="text" class="form-control" id="edit_field_worker_username" name="username" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_field_worker_email" class="form-label">Email Address *</label>
                                <input type="email" class="form-control" id="edit_field_worker_email" name="email" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="edit_field_worker_password" class="form-label">Password</label>
                                <input type="password" class="form-control" id="edit_field_worker_password" name="password" placeholder="Leave blank to keep current password">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_field_worker_confirm_password" class="form-label">Confirm Password</label>
                                <input type="password" class="form-control" id="edit_field_worker_confirm_password" name="confirm_password" placeholder="Leave blank to keep current password">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="edit_field_worker_permission_level" class="form-label">Permission Level *</label>
                                <select class="form-select" id="edit_field_worker_permission_level" name="permission_level" required>
                                    <option value="">Select Permission Level</option>
                                    <option value="basic">Basic</option>
                                    <option value="advanced">Advanced</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_field_worker_status" class="form-label">Status *</label>
                                <select class="form-select" id="edit_field_worker_status" name="status" required>
                                    <option value="1">Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="edit_field_worker_notes" class="form-label">Notes</label>
                            <textarea class="form-control" id="edit_field_worker_notes" name="notes" rows="3" placeholder="Additional notes about this field worker"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="submitEditFieldWorker()">
                        <i class="bi bi-check-circle me-2"></i>Update Field Worker
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Grant Permission Modal -->
    <div class="modal fade" id="grantPermissionModal" tabindex="-1" aria-labelledby="grantPermissionModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-shield-check me-2"></i>Grant Permissions</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="grantPermissionForm" method="POST">
                        <input type="hidden" name="action" value="grant_permission">
                        <input type="hidden" name="ajax" value="true">
                        <input type="hidden" id="grant_permission_worker_id" name="field_worker_id">
                        <div class="mb-3">
                            <label class="form-label">Field Worker: <strong id="grantPermissionWorkerName"></strong></label>
                        </div>
                        <div class="mb-3">
                            <label for="grant_permission_level" class="form-label">Permission Level *</label>
                            <select class="form-select" id="grant_permission_level" name="permission_level" required>
                                <option value="">Select Permission Level</option>
                                <option value="basic">Basic - View and update assigned tasks</option>
                                <option value="advanced">Advanced - Create reports and manage tasks</option>
                                <option value="admin">Admin - Full system access</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Permissions Included:</label>
                            <div id="permissionDetails" class="alert alert-info">
                                <small>Select a permission level to see details</small>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="submitGrantPermission()">
                        <i class="bi bi-shield-check me-2"></i>Grant Permission
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Field Worker Confirmation Modal -->
    <div class="modal fade" id="deleteFieldWorkerModal" tabindex="-1" aria-labelledby="deleteFieldWorkerModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-exclamation-triangle me-2"></i>Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete the field worker <strong id="deleteFieldWorkerName"></strong>?</p>
                    <p class="text-danger"><small>This action cannot be undone and will remove all associated tasks.</small></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" id="confirmDeleteFieldWorker">
                    </button>
                </div>
            </div>
        </div>
    </div>
    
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