<?php
session_start();

// Check if user is logged in and is a field worker
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'field_worker') {
    header('Location: index.php');
    exit();
}

include 'db.php';

$worker_id = $_SESSION['user_id'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $bio = $_POST['bio'] ?? '';
    
    // Validate required fields
    if (empty($name) || empty($email)) {
        $_SESSION['error'] = "Name and email are required fields.";
        header('Location: field_worker_profile.php');
        exit();
    }
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = "Please enter a valid email address.";
        header('Location: field_worker_profile.php');
        exit();
    }
    
    // Check if email is already taken by another user
    $email_check_query = "SELECT id FROM users WHERE email = ? AND id != ?";
    $stmt = $conn->prepare($email_check_query);
    $stmt->bind_param("si", $email, $worker_id);
    $stmt->execute();
    $email_result = $stmt->get_result();
    
    if ($email_result->num_rows > 0) {
        $_SESSION['error'] = "This email address is already in use by another user.";
        header('Location: field_worker_profile.php');
        exit();
    }
    $stmt->close();
    
    // Handle profile picture upload
    $profile_pic = null;
    
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] == 0) {
        $upload_dir = 'uploads/profiles/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_info = pathinfo($_FILES['profile_pic']['name']);
        $file_extension = strtolower($file_info['extension']);
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
        
        // Validate file type
        if (!in_array($file_extension, $allowed_extensions)) {
            $_SESSION['error'] = "Please upload a valid image file (JPG, PNG, GIF).";
            header('Location: field_worker_profile.php');
            exit();
        }
        
        // Validate file size (max 5MB)
        if ($_FILES['profile_pic']['size'] > 5 * 1024 * 1024) {
            $_SESSION['error'] = "Profile picture must be less than 5MB.";
            header('Location: field_worker_profile.php');
            exit();
        }
        
        $new_filename = 'profile_' . $worker_id . '_' . time() . '.' . $file_extension;
        $upload_path = $upload_dir . $new_filename;
        
        if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $upload_path)) {
            // Get current profile picture to delete it later
            $current_pic_query = "SELECT profile_pic FROM users WHERE id = ?";
            $stmt = $conn->prepare($current_pic_query);
            $stmt->bind_param("i", $worker_id);
            $stmt->execute();
            $current_pic_result = $stmt->get_result();
            $current_pic = $current_pic_result->fetch_assoc()['profile_pic'];
            $stmt->close();
            
            // Delete old profile picture if exists and it's not the default placeholder
            if ($current_pic && $current_pic !== 'profile-pic-placeholder.jpg' && file_exists($upload_dir . $current_pic)) {
                unlink($upload_dir . $current_pic);
            }
            
            $profile_pic = $new_filename;
        } else {
            $_SESSION['error'] = "Failed to upload profile picture. Please try again.";
            header('Location: field_worker_profile.php');
            exit();
        }
    }
    
    // Update user data
    if ($profile_pic) {
        $update_query = "UPDATE users SET name = ?, email = ?, bio = ?, profile_pic = ? WHERE id = ?";
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param("ssssi", $name, $email, $bio, $profile_pic, $worker_id);
    } else {
        $update_query = "UPDATE users SET name = ?, email = ?, bio = ? WHERE id = ?";
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param("sssi", $name, $email, $bio, $worker_id);
    }
    
    if ($stmt->execute()) {
        // Update session variables
        $_SESSION['name'] = $name;
        $_SESSION['full_name'] = $name;
        $_SESSION['email'] = $email;
        if ($profile_pic) {
            $_SESSION['profile_picture'] = $profile_pic;
        }
        
        $_SESSION['success'] = "Profile updated successfully!";
        
        // Log the profile update (using a valid marker_id or skip if no markers assigned)
        $marker_check_query = "SELECT id FROM markers WHERE field_worker_id = ? OR assigned_worker = ? LIMIT 1";
        $marker_stmt = $conn->prepare($marker_check_query);
        $marker_stmt->bind_param("ii", $worker_id, $worker_id);
        $marker_stmt->execute();
        $marker_result = $marker_stmt->get_result();
        
        if ($marker_result->num_rows > 0) {
            $marker_data = $marker_result->fetch_assoc();
            $marker_id = $marker_data['id'];
            $marker_stmt->close();
            
            // Log the profile update with a valid marker_id
            $log_query = "INSERT INTO marker_update_logs (marker_id, updated_by, old_status, new_status, update_reason, created_at) VALUES (?, ?, 'profile_update', 'profile_updated', ?, NOW())";
            $log_stmt = $conn->prepare($log_query);
            $log_details = json_encode([
                'updated_fields' => ['name', 'email', 'bio'],
                'has_new_picture' => !is_null($profile_pic),
                'profile_update' => true
            ]);
            $log_stmt->bind_param("iis", $marker_id, $worker_id, $log_details);
            $log_stmt->execute();
            $log_stmt->close();
        } else {
            $marker_stmt->close();
            // Skip logging if no markers are assigned to this worker
        }
        
    } else {
        $_SESSION['error'] = "Failed to update profile. Please try again.";
    }
    $stmt->close();
    
    header('Location: field_worker_profile.php');
    exit();
} else {
    header('Location: field_worker_profile.php');
    exit();
}

$conn->close();
?>
