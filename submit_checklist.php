<?php
require 'db.php'; // Make sure to include your DB connection file

$response = [];
try {
    $marker_id = $_POST['marker_id'] ?? null;
    $items = $_POST['item_name'] ?? [];
    $statuses = $_POST['status'] ?? [];

    if (!$marker_id || empty($items)) {
        throw new Exception('Marker ID and checklist items are required.');
    }

    // Start the transaction to ensure all data is saved correctly
    $conn->begin_transaction();

    // Loop through checklist items and store them
    foreach ($items as $index => $item) {
        $status = $statuses[$index] ?? 'Pending';
        $sql = "INSERT INTO compliance_checklist (marker_id, item_name, status) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('iss', $marker_id, $item, $status);
        if (!$stmt->execute()) {
            throw new Exception('Failed to insert checklist item.');
        }
    }

    // Commit the transaction
    $conn->commit();
    $response = ['success' => true, 'message' => 'Checklist submitted successfully.'];

} catch (Exception $e) {
    // Rollback the transaction if something goes wrong
    $conn->rollback();
    $response = ['success' => false, 'message' => $e->getMessage()];
}

echo json_encode($response);
exit;
