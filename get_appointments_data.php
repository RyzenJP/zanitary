<?php
require_once 'db.php';
header('Content-Type: application/json');

$response = ['success' => false, 'appointments' => []];

try {
    // Fetch appointments with most recent first
    $appointments = $conn->query("
        SELECT a.*, c.name as client_name, c.email as client_email, c.contact_number as client_phone,
               l.location_name as barangay, a.cancellation_reason, a.purok
        FROM appointments a 
        JOIN clients c ON a.client_id = c.client_id 
        LEFT JOIN location l ON a.location_id = l.location_id
        ORDER BY a.created_at DESC, a.updated_at DESC, a.appointment_date DESC, a.appointment_time DESC
    ")->fetch_all(MYSQLI_ASSOC);

    $response['success'] = true;
    $response['appointments'] = $appointments;

} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log("Error fetching appointments data: " . $e->getMessage());
}

echo json_encode($response);
?>
