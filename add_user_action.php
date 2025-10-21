<?php
session_start();
include('db.php');

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = $_POST['role'] ?? 'client';
    $bio = trim($_POST['bio'] ?? '');

    // Validate inputs
    $errors = [];

    if (empty($name)) {
        $errors[] = "Full name is required";
    } elseif (strlen($name) < 2) {
        $errors[] = "Full name must be at least 2 characters";
    }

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
    } elseif (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters";
    } elseif ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }

    if (empty($role)) {
        $errors[] = "Role is required";
    }

    // Check if username or email already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt->bind_param("ss", $username, $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $errors[] = "Username or email already exists";
    }

    // Handle profile picture upload
    $profile_pic = null;
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $file_type = $_FILES['profile_pic']['type'];
        
        if (!in_array($file_type, $allowed_types)) {
            $errors[] = "Only JPG, PNG, and GIF images are allowed";
        } elseif ($_FILES['profile_pic']['size'] > 2097152) { // 2MB
            $errors[] = "Image size must be less than 2MB";
        } else {
            $upload_dir = 'uploads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_ext = strtolower(pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION));
            $profile_pic = uniqid() . '.' . $file_ext;
            $destination = $upload_dir . $profile_pic;
            
            if (!move_uploaded_file($_FILES['profile_pic']['tmp_name'], $destination)) {
                $errors[] = "Failed to upload profile picture";
            }
        }
    }

    // If no errors, insert new user
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $is_active = 1; // Active by default
        $default_profile_pic = 'profile-pic-placeholder.jpg';

        $stmt = $conn->prepare("INSERT INTO users (name, username, email, password, role, bio, profile_pic, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        $profile_pic_to_use = $profile_pic ?? $default_profile_pic;
        $stmt->bind_param("sssssssi", $name, $username, $email, $hashed_password, $role, $bio, $profile_pic_to_use, $is_active);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = "User added successfully";
        } else {
            $_SESSION['error'] = "Failed to add user: " . $conn->error;
            
            // Delete uploaded file if user creation failed
            if ($profile_pic && file_exists($upload_dir . $profile_pic)) {
                unlink($upload_dir . $profile_pic);
            }
        }
    } else {
        $_SESSION['error'] = implode("<br>", $errors);
    }

    // Redirect back to users.php
    header("Location: users.php");
    exit();
} else {
    $_SESSION['error'] = "Invalid request";
    header("Location: users.php");
    exit();
}
?>