<?php
require_once 'includes/auth_middleware.php';
include 'db.php';

// Set JSON header
header('Content-Type: application/json');

// Check if user is authenticated and is admin
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Handle POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $marker_id = isset($_POST['marker_id']) ? intval($_POST['marker_id']) : 0;

    // Validate marker ID
    if ($marker_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid marker ID']);
        exit;
    }

    // Check if marker exists
    $checkQuery = "SELECT id FROM markers WHERE id = ?";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->bind_param("i", $marker_id);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Marker not found']);
        exit;
    }
    $checkStmt->close();

    // Delete marker
    $deleteQuery = "DELETE FROM markers WHERE id = ?";
    $deleteStmt = $conn->prepare($deleteQuery);
    $deleteStmt->bind_param("i", $marker_id);

    if ($deleteStmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Inspection deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to delete inspection: ' . $deleteStmt->error]);
    }

    $deleteStmt->close();
    $conn->close();
    exit;
}

// If not POST request
echo json_encode(['success' => false, 'message' => 'Invalid request method']);
?>
