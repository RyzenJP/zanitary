<?php
session_start();
if (!isset($_SESSION['username'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

include 'db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

if (!isset($_POST['action']) || $_POST['action'] !== 'update_inspection') {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
    exit();
}

if (!isset($_POST['inspection_id']) || !is_numeric($_POST['inspection_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid inspection ID']);
    exit();
}

$inspection_id = intval($_POST['inspection_id']);

try {
    // Prepare the update statement
    $updateFields = [];
    $updateValues = [];
    $types = '';

    // Check which fields are being updated
    if (isset($_POST['address'])) {
        $updateFields[] = 'address = ?';
        $updateValues[] = trim($_POST['address']);
        $types .= 's';
    }

    if (isset($_POST['field_worker_id'])) {
        $updateFields[] = 'assigned_worker = ?';
        $field_worker_id = !empty($_POST['field_worker_id']) ? intval($_POST['field_worker_id']) : null;
        $updateValues[] = $field_worker_id;
        $types .= 'i';
    }

    if (isset($_POST['status'])) {
        $updateFields[] = 'status = ?';
        $updateValues[] = trim($_POST['status']);
        $types .= 's';
    }

    if (isset($_POST['scheduled_date'])) {
        $updateFields[] = 'start_date = ?';
        $scheduled_date = !empty($_POST['scheduled_date']) ? $_POST['scheduled_date'] : null;
        $updateValues[] = $scheduled_date;
        $types .= 's';
    }

    if (empty($updateFields)) {
        echo json_encode(['success' => false, 'message' => 'No fields to update']);
        exit();
    }

    // Add inspection_id to the end for WHERE clause
    $updateValues[] = $inspection_id;
    $types .= 'i';

    $sql = "UPDATE markers SET " . implode(', ', $updateFields) . " WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$updateValues);

    if ($stmt->execute()) {
        // Get the updated inspection data
        $selectStmt = $conn->prepare("
            SELECT
                m.id,
                m.address,
                m.lat,
                m.lng,
                m.status,
                m.created_at,
                m.start_date as scheduled_date,
                m.assigned_worker as field_worker_id,
                m.details as remarks,
                u.username as field_worker_username,
                COALESCE(NULLIF(u.name, ''), u.username) as field_worker_name,
                COALESCE(ws.survey_count, 0) as survey_count
            FROM markers m
            LEFT JOIN users u ON m.assigned_worker = u.id AND u.role = 'field_worker'
            LEFT JOIN (
                SELECT marker_id, COUNT(*) as survey_count
                FROM water_surveys
                GROUP BY marker_id
            ) ws ON m.id = ws.marker_id
            WHERE m.id = ?
        ");
        $selectStmt->bind_param('i', $inspection_id);
        $selectStmt->execute();
        $result = $selectStmt->get_result();
        $inspection = $result->fetch_assoc();
        $selectStmt->close();

        $stmt->close();

        echo json_encode([
            'success' => true,
            'message' => 'Inspection updated successfully',
            'inspection' => $inspection
        ]);
    } else {
        $stmt->close();
        echo json_encode([
            'success' => false,
            'message' => 'Failed to update inspection: ' . $conn->error
        ]);
    }

} catch (Exception $e) {
    error_log("Error updating inspection: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>


