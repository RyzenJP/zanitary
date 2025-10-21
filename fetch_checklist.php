<?php
require 'db.php'; // Make sure to include your DB connection file

$marker_id = $_GET['marker_id'] ?? null;
$response = [];

if ($marker_id) {
    // Query the database for the checklist items associated with this marker
    $sql = "SELECT * FROM compliance_checklist WHERE marker_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $marker_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $checklist_items = [];
    while ($row = $result->fetch_assoc()) {
        $checklist_items[] = $row;
    }

    $response = ['success' => true, 'checklist_items' => $checklist_items];
} else {
    $response = ['success' => false, 'message' => 'Marker ID not provided.'];
}

echo json_encode($response);
exit;
