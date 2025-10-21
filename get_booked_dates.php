<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['client_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

require_once 'db.php';

try {
    // Get all dates that are fully booked (all time slots taken)
    $query = "
        SELECT DISTINCT appointment_date 
        FROM appointments 
        WHERE status IN ('pending', 'approved', 'rescheduled')
        AND appointment_date >= CURDATE()
        GROUP BY appointment_date
        HAVING COUNT(*) >= 17
        ORDER BY appointment_date
    ";
    
    $result = $conn->query($query);
    $booked_dates = [];
    
    while ($row = $result->fetch_assoc()) {
        $booked_dates[] = $row['appointment_date'];
    }
    
    echo json_encode([
        'success' => true,
        'booked_dates' => $booked_dates
    ]);
    
} catch (Exception $e) {
    error_log("Error fetching booked dates: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch booked dates',
        'booked_dates' => []
    ]);
}

$conn->close();
?>
