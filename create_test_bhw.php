<?php
session_start();
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($email) || empty($password)) {
        echo "<p style='color: red;'>All fields are required.</p>";
        echo "<a href='test_bhw_login.php'>Back to Test Page</a>";
        exit;
    }
    
    try {
        // Check if username already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            echo "<p style='color: red;'>Username already exists. Please choose a different username.</p>";
            echo "<a href='test_bhw_login.php'>Back to Test Page</a>";
            exit;
        }
        
        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            echo "<p style='color: red;'>Email already exists. Please use a different email.</p>";
            echo "<a href='test_bhw_login.php'>Back to Test Page</a>";
            exit;
        }
        
        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert new BHW user (without full_name field)
        $stmt = $conn->prepare("INSERT INTO users (username, email, password, role, is_active, created_at) VALUES (?, ?, ?, 'bhw', 1, NOW())");
        $stmt->bind_param("sss", $username, $email, $hashed_password);
        
        if ($stmt->execute()) {
            $user_id = $conn->insert_id;
            echo "<p style='color: green;'>✓ Test BHW user created successfully!</p>";
            echo "<p><strong>Username:</strong> $username</p>";
            echo "<p><strong>Email:</strong> $email</p>";
            echo "<p><strong>Password:</strong> $password</p>";
            echo "<p><strong>Role:</strong> bhw</p>";
            echo "<p><strong>User ID:</strong> $user_id</p>";
            echo "<br>";
            echo "<a href='test_bhw_login.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Back to Test Page</a>";
        } else {
            echo "<p style='color: red;'>Failed to create user: " . $stmt->error . "</p>";
            echo "<a href='test_bhw_login.php'>Back to Test Page</a>";
        }
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
        echo "<a href='test_bhw_login.php'>Back to Test Page</a>";
    }
} else {
    echo "<p style='color: red;'>Invalid request method.</p>";
    echo "<a href='test_bhw_login.php'>Back to Test Page</a>";
}

$conn->close();
?>
