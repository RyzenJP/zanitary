<?php
require_once '../includes/auth_middleware.php';
require_once '../db.php';

// Initialize dashboard protection for admins
initDashboardProtection('admin');

header('Content-Type: application/json');

// Check if request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Get POST data
$report_id = $_POST['report_id'] ?? null;
$status = $_POST['status'] ?? null;
$reason = $_POST['reason'] ?? null;

// Validate required fields
if (!$report_id || !$status) {
    echo json_encode(['success' => false, 'message' => 'Report ID and status are required']);
    exit;
}

// Validate status
if (!in_array($status, ['approved', 'rejected'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid status']);
    exit;
}

// Validate reason for rejection
if ($status === 'rejected' && empty($reason)) {
    echo json_encode(['success' => false, 'message' => 'Reason is required for rejection']);
    exit;
}

try {
    // Check if report exists
    $check_stmt = $conn->prepare("SELECT * FROM fhsis_reports WHERE report_id = ?");
    $check_stmt->bind_param("i", $report_id);
    $check_stmt->execute();
    $report = $check_stmt->get_result()->fetch_assoc();
    $check_stmt->close();
    
    if (!$report) {
        echo json_encode(['success' => false, 'message' => 'Report not found']);
        exit;
    }
    
    // Update report status
    $update_stmt = $conn->prepare("UPDATE fhsis_reports SET status = ?, admin_remarks = ?, updated_at = NOW() WHERE report_id = ?");
    $update_stmt->bind_param("ssi", $status, $reason, $report_id);
    
    if ($update_stmt->execute()) {
        // Log the action
        $admin_id = $_SESSION['user_id'] ?? 1;
        $log_message = "FHSIS Report #$report_id status updated to $status by admin";
        if ($reason) {
            $log_message .= " - Reason: $reason";
        }
        
        // Insert into activity log if table exists
        try {
            $log_stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, details, created_at) VALUES (?, 'fhsis_status_update', ?, NOW())");
            $log_stmt->bind_param("is", $admin_id, $log_message);
            $log_stmt->execute();
            $log_stmt->close();
        } catch (Exception $e) {
            // Activity log table might not exist, continue
        }
        
        echo json_encode([
            'success' => true, 
            'message' => 'Report status updated successfully',
            'data' => [
                'report_id' => $report_id,
                'status' => $status,
                'reason' => $reason
            ]
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update report status']);
    }
    
    $update_stmt->close();
    
} catch (Exception $e) {
    error_log("FHSIS Status Update Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred while updating the report']);
}

$conn->close();
?>
