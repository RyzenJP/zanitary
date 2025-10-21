<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['client_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

require_once 'db.php';

$date = $_GET['date'] ?? '';

if (empty($date)) {
    echo json_encode(['success' => false, 'message' => 'Date is required']);
    exit();
}

try {
    // Define all available time slots
    $all_time_slots = [
        ['time' => '08:30:00', 'label' => '8:30 AM'],
        ['time' => '09:00:00', 'label' => '9:00 AM'],
        ['time' => '09:30:00', 'label' => '9:30 AM'],
        ['time' => '10:00:00', 'label' => '10:00 AM'],
        ['time' => '10:30:00', 'label' => '10:30 AM'],
        ['time' => '11:00:00', 'label' => '11:00 AM'],
        ['time' => '11:30:00', 'label' => '11:30 AM'],
        ['time' => '12:00:00', 'label' => '12:00 PM'],
        ['time' => '12:30:00', 'label' => '12:30 PM'],
        ['time' => '13:00:00', 'label' => '1:00 PM'],
        ['time' => '13:30:00', 'label' => '1:30 PM'],
        ['time' => '14:00:00', 'label' => '2:00 PM'],
        ['time' => '14:30:00', 'label' => '2:30 PM'],
        ['time' => '15:00:00', 'label' => '3:00 PM'],
        ['time' => '15:30:00', 'label' => '3:30 PM'],
        ['time' => '16:00:00', 'label' => '4:00 PM'],
        ['time' => '16:30:00', 'label' => '4:30 PM']
    ];
    
    // Get already booked time slots for this date
    $query = "
        SELECT appointment_time 
        FROM appointments 
        WHERE appointment_date = ? 
        AND status IN ('pending', 'approved', 'rescheduled')
    ";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $date);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $booked_times = [];
    while ($row = $result->fetch_assoc()) {
        $booked_times[] = $row['appointment_time'];
    }
    $stmt->close();
    
    // Mark availability for each time slot
    $available_slots = [];
    foreach ($all_time_slots as $slot) {
        $available_slots[] = [
            'time' => $slot['time'],
            'label' => $slot['label'],
            'available' => !in_array($slot['time'], $booked_times)
        ];
    }
    
    echo json_encode([
        'success' => true,
        'time_slots' => $available_slots,
        'booked_count' => count($booked_times),
        'available_count' => count($all_time_slots) - count($booked_times)
    ]);
    
} catch (Exception $e) {
    error_log("Error fetching time slots: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch time slots'
    ]);
}

$conn->close();
?>
