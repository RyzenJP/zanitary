<?php
session_start();
include 'db.php';

if (!isset($_SESSION['client_id'])) {
    die("Unauthorized access.");
}

$client_id = $_SESSION['client_id'];

// Initialize variables
$errors = [];
$success = '';

// Process form data when form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate and sanitize input
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $current_password = trim($_POST['current_password'] ?? '');
    $new_password = trim($_POST['new_password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');

    // Basic validation
    if (empty($name)) {
        $errors[] = "Name is required.";
    }

    if (empty($email)) {
        $errors[] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }

    if (empty($phone)) {
        $errors[] = "Phone number is required.";
    }

    if (empty($address)) {
        $errors[] = "Address is required.";
    }

    // Check if password fields are filled
    $password_changed = false;
    if (!empty($current_password) || !empty($new_password) || !empty($confirm_password)) {
        // All password fields must be filled
        if (empty($current_password)) {
            $errors[] = "Current password is required to change password.";
        }

        if (empty($new_password)) {
            $errors[] = "New password is required.";
        } elseif (strlen($new_password) < 8) {
            $errors[] = "New password must be at least 8 characters.";
        }

        if ($new_password !== $confirm_password) {
            $errors[] = "New password and confirmation do not match.";
        }

        // Verify current password if changing password
        if (empty($errors)) {
            $sql = "SELECT password FROM clients WHERE client_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $client_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $client = $result->fetch_assoc();
            $stmt->close();

            if (!password_verify($current_password, $client['password'])) {
                $errors[] = "Current password is incorrect.";
            } else {
                $password_changed = true;
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            }
        }
    }

    // Process profile picture upload
    $profile_picture = null;
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['profile_picture'];
        
        // Validate file type and size
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $max_size = 2 * 1024 * 1024; // 2MB
        
        if (!in_array($file['type'], $allowed_types)) {
            $errors[] = "Only JPG, PNG, and GIF images are allowed.";
        } elseif ($file['size'] > $max_size) {
            $errors[] = "Image size must be less than 2MB.";
        } else {
            // Generate unique filename
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $profile_picture = 'profile_' . $client_id . '_' . time() . '.' . $ext;
            $upload_path = 'uploads/profile_pictures/' . $profile_picture;
            
            if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
                $errors[] = "Failed to upload profile picture.";
            }
        }
    }

    // Update database if no errors
    if (empty($errors)) {
        try {
            $conn->begin_transaction();
            
            // Prepare base SQL
            $sql = "UPDATE clients SET name = ?, email = ?, phone = ?, address = ?";
            $params = [$name, $email, $phone, $address];
            $types = "ssss";
            
            // Add password if changed
            if ($password_changed) {
                $sql .= ", password = ?";
                $params[] = $hashed_password;
                $types .= "s";
            }
            
            // Add profile picture if uploaded
            if ($profile_picture) {
                // First get old picture to delete it
                $old_pic_sql = "SELECT profile_picture FROM clients WHERE client_id = ?";
                $stmt = $conn->prepare($old_pic_sql);
                $stmt->bind_param("i", $client_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $old_pic = $result->fetch_assoc()['profile_picture'];
                $stmt->close();
                
                // Delete old picture if it exists
                if ($old_pic && file_exists('uploads/profile_pictures/' . $old_pic)) {
                    unlink('uploads/profile_pictures/' . $old_pic);
                }
                
                $sql .= ", profile_picture = ?";
                $params[] = $profile_picture;
                $types .= "s";
            }
            
            $sql .= " WHERE client_id = ?";
            $params[] = $client_id;
            $types .= "i";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            
            if ($stmt->affected_rows > 0 || $stmt->affected_rows == 0) {
                // Success - affected_rows can be 0 if only non-changing fields were updated
                $conn->commit();
                $_SESSION['success'] = "Profile updated successfully!";
                
                // Update session variables if needed
                $_SESSION['client_name'] = $name;
                $_SESSION['client_email'] = $email;
                
                // If profile picture was updated, update session
                if ($profile_picture) {
                    $_SESSION['client_profile_picture'] = $profile_picture;
                }
            } else {
                throw new Exception("No changes were made to your profile.");
            }
            
            $stmt->close();
        } catch (Exception $e) {
            $conn->rollback();
            $errors[] = "Error updating profile: " . $e->getMessage();
            
            // Delete uploaded file if transaction failed
            if ($profile_picture && file_exists('uploads/profile_pictures/' . $profile_picture)) {
                unlink('uploads/profile_pictures/' . $profile_picture);
            }
        }
    }
    
    // Store errors in session if any
    if (!empty($errors)) {
        $_SESSION['error'] = implode("<br>", $errors);
    }
    
    // Redirect back to profile page
    header("Location: client_dashboard_main.php");
    exit();
} else {
    // Not a POST request, redirect
    header("Location: client_dashboard_main.php");
    exit();
}
?>