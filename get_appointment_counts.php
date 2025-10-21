<?php
require_once 'db.php';
header('Content-Type: application/json');

$response = ['success' => false, 'total' => 0, 'pending' => 0, 'approved' => 0, 'completed' => 0];

try {
    // Get total appointments
    $totalResult = $conn->query("SELECT COUNT(*) as total FROM appointments");
    $total = $totalResult->fetch_assoc()['total'];

    // Get appointments by status
    $statusResult = $conn->query("
        SELECT status, COUNT(*) as count 
        FROM appointments 
        GROUP BY status
    ")->fetch_all(MYSQLI_ASSOC);

    $statusCounts = [];
    foreach ($statusResult as $row) {
        $statusCounts[$row['status']] = $row['count'];
    }

    $response['success'] = true;
    $response['total'] = $total;
    $response['pending'] = $statusCounts['pending'] ?? 0;
    $response['approved'] = $statusCounts['approved'] ?? 0;
    $response['completed'] = $statusCounts['completed'] ?? 0;

} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log("Error fetching appointment counts: " . $e->getMessage());
}

echo json_encode($response);
?>
