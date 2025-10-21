<?php
session_start();
require_once 'db.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['client_id'])) {
    http_response_code(401);
    die(json_encode(['success' => false, 'message' => 'Unauthorized access']));
}

// Check request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die(json_encode(['success' => false, 'message' => 'Invalid request method']));
}

// Validate CSRF token
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    http_response_code(403);
    die(json_encode(['success' => false, 'message' => 'Invalid CSRF token']));
}

$action = $_POST['action'] ?? '';

try {
    if ($action === 'submit_concern' || $action === 'submit_followup') {
        handleConcernSubmission($conn, $action);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    error_log("Concern Handler Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An unexpected error occurred. Please try again.']);
}

$conn->close();

function handleConcernSubmission($conn, $action) {
    // Validate required fields - FIXED: Match the field names from your HTML form
    $required_fields = ['concern_type', 'description', 'urgency'];
    $errors = [];
    
    foreach ($required_fields as $field) {
        if (empty(trim($_POST[$field] ?? ''))) {
            $errors[] = ucfirst(str_replace('_', ' ', $field)) . " is required.";
        }
    }

    // Validate description length
    if (isset($_POST['description']) && strlen(trim($_POST['description'])) < 20) {
        $errors[] = "Description must be at least 20 characters long.";
    }

    if (!empty($errors)) {
        echo json_encode(['success' => false, 'message' => implode(" ", $errors)]);
        return;
    }

    $client_id = $_SESSION['client_id'];
    $concern_type = trim($_POST['concern_type']);
    $description = trim($_POST['description']);
    $urgency_level = $_POST['urgency']; // FIXED: Changed from 'urgency_level' to 'urgency'
    $location_id = !empty($_POST['location_id']) ? intval($_POST['location_id']) : null;
    $contact_number = !empty($_POST['contact_number']) ? trim($_POST['contact_number']) : '';
    $follow_up_to = ($action === 'submit_followup' && !empty($_POST['follow_up_to'])) ? intval($_POST['follow_up_to']) : null;

    // Handle file upload - FIXED: Changed from 'concern_photo' to 'photo' to match HTML form
    $photo_path = null;
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $photo_result = handleFileUpload($_FILES['photo'], $client_id);
        if ($photo_result['success']) {
            $photo_path = $photo_result['file_name'];
        } else {
            echo json_encode(['success' => false, 'message' => $photo_result['error']]);
            return;
        }
    } elseif (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
        echo json_encode(['success' => false, 'message' => 'File upload error: ' . getUploadError($_FILES['photo']['error'])]);
        return;
    }

    // Insert into database - FIXED: Added follow_up_to field
    $stmt = $conn->prepare("INSERT INTO client_concerns 
                           (client_id, location_id, concern_type, description, photo, urgency, contact_number, status, follow_up_to, created_at) 
                           VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', ?, NOW())");
    
    if (!$stmt) {
        throw new Exception("Database preparation failed: " . $conn->error);
    }

    $stmt->bind_param("iisssssi", $client_id, $location_id, $concern_type, $description, $photo_path, $urgency_level, $contact_number, $follow_up_to);
    
    if ($stmt->execute()) {
        $concern_id = $conn->insert_id;
        
        // Get client information for notification
        $client_info = getClientInfo($conn, $client_id);
        
        if ($client_info) {
            // Create notification for admin
            createAdminNotification($conn, $client_info['name'], $concern_type, $concern_id);
            
            // Send email notification to admin (optional)
            sendAdminEmailNotification($client_info, $concern_type, $description, $concern_id);
        }
        
        // Log the concern submission
        error_log("Concern submitted - ID: $concern_id, Type: $concern_type, Client: $client_id");
        
        echo json_encode([
            'success' => true, 
            'message' => 'Concern submitted successfully!',
            'concern_id' => $concern_id
        ]);
    } else {
        throw new Exception("Database execution failed: " . $stmt->error);
    }
    
    $stmt->close();
}

function handleFileUpload($file, $client_id) {
    $upload_dir = 'uploads/concerns/';
    
    // Create directory if it doesn't exist
    if (!is_dir($upload_dir)) {
        if (!mkdir($upload_dir, 0755, true)) {
            return ['success' => false, 'error' => 'Failed to create upload directory'];
        }
    }
    
    // Check file size (5MB limit)
    $max_size = 5 * 1024 * 1024; // 5MB in bytes
    if ($file['size'] > $max_size) {
        return ['success' => false, 'error' => 'File size must be less than 5MB'];
    }
    
    // Validate file type
    $allowed_types = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'application/pdf' => 'pdf'
    ];
    
    $file_type = $file['type'];
    if (!array_key_exists($file_type, $allowed_types)) {
        return ['success' => false, 'error' => 'Invalid file type. Please upload JPG, PNG, GIF, or PDF files only.'];
    }
    
    // Generate safe filename
    $file_ext = $allowed_types[$file_type];
    $safe_name = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($file['name'], PATHINFO_FILENAME));
    $file_name = 'concern_' . time() . '_' . $client_id . '_' . substr($safe_name, 0, 50) . '.' . $file_ext;
    $target_path = $upload_dir . $file_name;
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        return ['success' => true, 'file_name' => $file_name];
    } else {
        return ['success' => false, 'error' => 'Failed to upload file. Please try again.'];
    }
}

function getClientInfo($conn, $client_id) {
    $stmt = $conn->prepare("SELECT name, email FROM clients WHERE client_id = ?");
    $stmt->bind_param("i", $client_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $client_info = $result->fetch_assoc();
    $stmt->close();
    
    return $client_info;
}

function createAdminNotification($conn, $client_name, $concern_type, $concern_id) {
    $notification_title = "New Concern Submitted";
    $notification_message = "Client {$client_name} has submitted a new concern: {$concern_type} (ID: {$concern_id})";
    $notification_link = "admin_concerns.php?view={$concern_id}";
    
    $stmt = $conn->prepare("INSERT INTO notifications (title, message, type, link, is_read, created_at) VALUES (?, ?, 'concern', ?, 0, NOW())");
    $stmt->bind_param("sss", $notification_title, $notification_message, $notification_link);
    $stmt->execute();
    $stmt->close();
}

function sendAdminEmailNotification($client_info, $concern_type, $description, $concern_id) {
    // This is optional - implement if you have email functionality
    // You can integrate with your email system here
    /*
    $to = "admin@yourdomain.com";
    $subject = "New Concern Submitted - ID: {$concern_id}";
    $message = "
        A new concern has been submitted:\n\n
        Client: {$client_info['name']}\n
        Email: {$client_info['email']}\n
        Concern Type: {$concern_type}\n
        Concern ID: {$concern_id}\n
        Description: {$description}\n\n
        Please review the concern in the admin panel.
    ";
    
    mail($to, $subject, $message);
    */
}

function getUploadError($error_code) {
    $errors = [
        UPLOAD_ERR_INI_SIZE => 'File is too large (server limit)',
        UPLOAD_ERR_FORM_SIZE => 'File is too large (form limit)',
        UPLOAD_ERR_PARTIAL => 'File upload was incomplete',
        UPLOAD_ERR_NO_FILE => 'No file was selected',
        UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
        UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
        UPLOAD_ERR_EXTENSION => 'File upload stopped by extension'
    ];
    
    return $errors[$error_code] ?? 'Unknown upload error';
}
?>