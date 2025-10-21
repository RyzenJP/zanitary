<?php
include('db.php');

// Check if table exists, if not create it
$table_check = $conn->query("SHOW TABLES LIKE 'password_reset_tokens'");
if ($table_check->num_rows == 0) {
    // Create the table
    $sql = "CREATE TABLE password_reset_tokens (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        token VARCHAR(255) NOT NULL UNIQUE,
        expires_at TIMESTAMP NOT NULL,
        used TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
    
    if (!$conn->query($sql)) {
        error_log("Error creating password_reset_tokens table: " . $conn->error);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['token'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($token) || empty($new_password) || empty($confirm_password)) {
        header('Location: reset_password.php?token=' . urlencode($token) . '&error=All fields are required');
        exit();
    }
    
    if ($new_password !== $confirm_password) {
        header('Location: reset_password.php?token=' . urlencode($token) . '&error=Passwords do not match');
        exit();
    }
    
    if (strlen($new_password) < 6) {
        header('Location: reset_password.php?token=' . urlencode($token) . '&error=Password must be at least 6 characters long');
        exit();
    }
    
    // Validate token
    $stmt = $conn->prepare("
        SELECT prt.*, u.username, u.email 
        FROM password_reset_tokens prt 
        JOIN users u ON prt.user_id = u.id 
        WHERE prt.token = ? AND prt.used = 0 AND prt.expires_at > NOW()
    ");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        header('Location: forgot_password.php?error=Invalid or expired reset token');
        exit();
    }
    
    $token_data = $result->fetch_assoc();
    $user_id = $token_data['user_id'];
    
    // Hash the new password
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Update user password
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hashed_password, $user_id);
        
        if (!$stmt->execute()) {
            throw new Exception("Failed to update password");
        }
        
        // Mark token as used
        $stmt = $conn->prepare("UPDATE password_reset_tokens SET used = 1 WHERE token = ?");
        $stmt->bind_param("s", $token);
        
        if (!$stmt->execute()) {
            throw new Exception("Failed to mark token as used");
        }
        
        // Commit transaction
        $conn->commit();
        
        // Redirect to login with success message
        header('Location: login.php?reset_success=1');
        exit();
        
    } catch (Exception $e) {
        // Rollback transaction
        $conn->rollback();
        error_log("Password reset error: " . $e->getMessage());
        header('Location: reset_password.php?token=' . urlencode($token) . '&error=An error occurred. Please try again.');
        exit();
    }
} else {
    header('Location: forgot_password.php');
    exit();
}
?>
