<?php
// Start output buffering to prevent any output before JSON
ob_start();

session_start();
require_once '../db.php';

// Clean any output and set proper headers
ob_clean();
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

if (!isset($_SESSION['username']) || ($_SESSION['role'] !== 'admin' && !isset($_SESSION['client_id']))) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Concern ID not provided']);
    exit();
}

$concernId = filter_var($_GET['id'], FILTER_VALIDATE_INT);

if (!$concernId) {
    echo json_encode(['success' => false, 'message' => 'Invalid Concern ID']);
    exit();
}

// Check if user has access to this concern
if ($_SESSION['role'] === 'client') {
    $clientId = $_SESSION['client_id'];
    $checkStmt = $conn->prepare("SELECT id FROM client_concerns WHERE id = ? AND client_id = ?");
    $checkStmt->bind_param("ii", $concernId, $clientId);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Access denied to this concern']);
        exit();
    }
}

// Fetch concern details with error handling
try {
    $stmt = $conn->prepare("
        SELECT cc.*, c.name as client_name, c.email as client_email, 
               c.contact_number as client_phone, l.location_name
        FROM client_concerns cc 
        JOIN clients c ON cc.client_id = c.client_id 
        LEFT JOIN location l ON cc.location_id = l.location_id
        WHERE cc.id = ?
    ");
    
    if (!$stmt) {
        throw new Exception('Database prepare failed: ' . $conn->error);
    }
    
    $stmt->bind_param("i", $concernId);
    
    if (!$stmt->execute()) {
        throw new Exception('Database execute failed: ' . $stmt->error);
    }
    
    $result = $stmt->get_result();
    
    if (!$result) {
        throw new Exception('Database get_result failed: ' . $stmt->error);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Database error: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

if ($result->num_rows > 0) {
    $concern = $result->fetch_assoc();
    
    // Sanitize output
    $concern['admin_notes'] = !empty($concern['admin_notes']) ? htmlspecialchars($concern['admin_notes']) : '';
    $concern['resolution_notes'] = !empty($concern['resolution_notes']) ? htmlspecialchars($concern['resolution_notes']) : '';
    $concern['description'] = htmlspecialchars($concern['description']);
    $concern['escalation_notes'] = !empty($concern['escalation_notes']) ? htmlspecialchars($concern['escalation_notes']) : '';
    
    // Ensure all required fields are present
    $concern['client_name'] = $concern['client_name'] ?? 'Unknown';
    $concern['client_email'] = $concern['client_email'] ?? '';
    $concern['client_phone'] = $concern['client_phone'] ?? '';
    $concern['location_name'] = $concern['location_name'] ?? 'Not specified';
    
    $response = ['success' => true, 'concern' => $concern];
} else {
    $response = ['success' => false, 'message' => 'Concern not found'];
}

$stmt->close();

// Ensure clean output
ob_clean();

// Output JSON response with proper error handling
try {
    $jsonResponse = json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    if ($jsonResponse === false) {
        throw new Exception('JSON encoding failed: ' . json_last_error_msg());
    }
    echo $jsonResponse;
} catch (Exception $e) {
    // Fallback error response
    ob_clean();
    echo json_encode([
        'success' => false, 
        'message' => 'Server error: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

$conn->close();
exit();
?>
