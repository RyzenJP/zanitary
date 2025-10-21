<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['username'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Get form data
        $address = trim($_POST['address'] ?? '');
        $field_worker_id = intval($_POST['field_worker_id'] ?? 0);
        $status = 'pending'; // Always set new inspections to pending
        $scheduled_date = trim($_POST['scheduled_date'] ?? '');
        $remarks = trim($_POST['remarks'] ?? '');

        // Debug logging (remove in production)
        error_log("Add Inspection Debug - POST Data: " . print_r($_POST, true));
        error_log("Add Inspection Debug - Field Worker ID: " . $field_worker_id . ", Address: " . $address . ", Status: " . $status . " (auto-set to pending)");

        // Validation
        if (empty($address)) {
            echo json_encode(['success' => false, 'message' => 'Address is required.']);
            exit();
        }

        // Check for weekend date restriction
        if (!empty($scheduled_date)) {
            $selectedDate = new DateTime($scheduled_date);
            $dayOfWeek = $selectedDate->format('N'); // 1 = Monday, 7 = Sunday
            
            if ($dayOfWeek == 6 || $dayOfWeek == 7) { // Saturday or Sunday
                echo json_encode([
                    'success' => false, 
                    'message' => 'Tasks can only be scheduled on weekdays (Monday-Friday). Please select a weekday.'
                ]);
                exit();
            }
        }

        // Check for time restriction (after 5:00 PM)
        $currentTime = new DateTime();
        $currentHour = $currentTime->format('H');
        
        if ($currentHour >= 17) { // 5:00 PM = 17:00
            echo json_encode([
                'success' => false, 
                'message' => 'Task assignments are only available during office hours (before 5:00 PM). Please try again tomorrow.'
            ]);
            exit();
        }

        // Function to get coordinates for Bago City barangays
        function getBarangayCoordinates($barangay) {
            $coordinates = [
                'Poblacion' => ['lat' => 10.5388, 'lng' => 122.8383],
                'Abuanan' => ['lat' => 10.5200, 'lng' => 122.8500],
                'Alianza' => ['lat' => 10.5100, 'lng' => 122.8400],
                'Antipuluan' => ['lat' => 10.5300, 'lng' => 122.8200],
                'Balingasag' => ['lat' => 10.5400, 'lng' => 122.8600],
                'Bagroy' => ['lat' => 10.5500, 'lng' => 122.8300],
                'Binubuhan' => ['lat' => 10.5250, 'lng' => 122.8450],
                'Busay' => ['lat' => 10.5150, 'lng' => 122.8350],
                'Calumangan' => ['lat' => 10.5450, 'lng' => 122.8250],
                'Caridad' => ['lat' => 10.5350, 'lng' => 122.8550],
                'Dulao' => ['lat' => 10.5050, 'lng' => 122.8150],
                'Ilijan' => ['lat' => 10.5600, 'lng' => 122.8400],
                'Lag-asan' => ['lat' => 10.5000, 'lng' => 122.8300],
                'Ma-ao' => ['lat' => 10.5700, 'lng' => 122.8500],
                'Malingin' => ['lat' => 10.4900, 'lng' => 122.8200],
                'Napoles' => ['lat' => 10.5800, 'lng' => 122.8600],
                'Pacol' => ['lat' => 10.4750, 'lng' => 122.8100],
                'Sagasa' => ['lat' => 10.5900, 'lng' => 122.8700],
                'Tabunan' => ['lat' => 10.4650, 'lng' => 122.8000],
                'Taloc' => ['lat' => 10.6000, 'lng' => 122.8800]
            ];
            
            return $coordinates[$barangay] ?? ['lat' => 10.5388, 'lng' => 122.8383]; // Default to Poblacion
        }

        // Get coordinates for the selected barangay
        $coords = getBarangayCoordinates($address);
        $lat = $coords['lat'];
        $lng = $coords['lng'];

        if (empty($scheduled_date)) {
            echo json_encode(['success' => false, 'message' => 'Scheduled date is required.']);
            exit();
        }

        // Validate status
        $allowed_statuses = ['pending', 'in-progress', 'completed'];
        if (!in_array($status, $allowed_statuses)) {
            echo json_encode(['success' => false, 'message' => 'Invalid status selected.']);
            exit();
        }

        // Validate field worker if provided
        if ($field_worker_id > 0) {
            $stmt = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'field_worker' AND is_active = 1");
            $stmt->bind_param("i", $field_worker_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows === 0) {
                // Debug: Check what users exist with this ID
                $debug_stmt = $conn->prepare("SELECT id, username, role, is_active FROM users WHERE id = ?");
                $debug_stmt->bind_param("i", $field_worker_id);
                $debug_stmt->execute();
                $debug_result = $debug_stmt->get_result();
                if ($debug_row = $debug_result->fetch_assoc()) {
                    error_log("Field Worker Debug - Found user: ID=" . $debug_row['id'] . ", Username=" . $debug_row['username'] . ", Role=" . $debug_row['role'] . ", Active=" . $debug_row['is_active']);
                    echo json_encode(['success' => false, 'message' => 'Selected field worker is not active or has wrong role.']);
                } else {
                    error_log("Field Worker Debug - No user found with ID: " . $field_worker_id);
                    echo json_encode(['success' => false, 'message' => 'Field worker not found.']);
                }
                $debug_stmt->close();
                exit();
            }
            $stmt->close();
        } else {
            echo json_encode(['success' => false, 'message' => 'Please select a field worker.']);
            exit();
        }

        // Insert new inspection
        $stmt = $conn->prepare("
            INSERT INTO markers (address, lat, lng, status, details, assigned_worker, start_date, end_date, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");

        $assigned_worker_val = $field_worker_id > 0 ? $field_worker_id : null;
        $details_val = !empty($remarks) ? $remarks : 'New inspection created';
        $start_date_val = $scheduled_date;
        $end_date_val = $scheduled_date; // Use same date for both start and end

        $stmt->bind_param("sddssiss", $address, $lat, $lng, $status, $details_val, $assigned_worker_val, $start_date_val, $end_date_val);

        if ($stmt->execute()) {
            $new_inspection_id = $conn->insert_id;
            
            // Fetch the created inspection with all details
            $stmt_fetch = $conn->prepare("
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
                    u.full_name as field_worker_name,
                    COALESCE(ws.survey_count, 0) as survey_count
                FROM markers m
                LEFT JOIN users u ON m.assigned_worker = u.id
                LEFT JOIN (
                    SELECT marker_id, COUNT(*) as survey_count
                    FROM water_surveys
                    GROUP BY marker_id
                ) ws ON m.id = ws.marker_id
                WHERE m.id = ?
            ");
            $stmt_fetch->bind_param("i", $new_inspection_id);
            $stmt_fetch->execute();
            $result_fetch = $stmt_fetch->get_result();
            $new_inspection = $result_fetch->fetch_assoc();
            $stmt_fetch->close();

            echo json_encode([
                'success' => true,
                'message' => 'Inspection added successfully.',
                'inspection' => $new_inspection
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to add inspection: ' . $stmt->error]);
        }

        $stmt->close();

    } catch (Exception $e) {
        error_log("Error adding inspection: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}

$conn->close();
?>

                $debug_result = $debug_stmt->get_result();

                if ($debug_row = $debug_result->fetch_assoc()) {

                    error_log("Field Worker Debug - Found user: ID=" . $debug_row['id'] . ", Username=" . $debug_row['username'] . ", Role=" . $debug_row['role'] . ", Active=" . $debug_row['is_active']);

                    echo json_encode(['success' => false, 'message' => 'Selected field worker is not active or has wrong role.']);

                } else {

                    error_log("Field Worker Debug - No user found with ID: " . $field_worker_id);

                    echo json_encode(['success' => false, 'message' => 'Field worker not found.']);

                }

                $debug_stmt->close();

                exit();

            }

            $stmt->close();

        } else {

            echo json_encode(['success' => false, 'message' => 'Please select a field worker.']);

            exit();

        }



        // Insert new inspection

        $stmt = $conn->prepare("

            INSERT INTO markers (address, lat, lng, status, details, assigned_worker, start_date, end_date, created_at) 

            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())

        ");



        $assigned_worker_val = $field_worker_id > 0 ? $field_worker_id : null;

        $details_val = !empty($remarks) ? $remarks : 'New inspection created';

        $start_date_val = $scheduled_date;

        $end_date_val = $scheduled_date; // Use same date for both start and end



        $stmt->bind_param("sddssiss", $address, $lat, $lng, $status, $details_val, $assigned_worker_val, $start_date_val, $end_date_val);



        if ($stmt->execute()) {

            $new_inspection_id = $conn->insert_id;

            

            // Fetch the created inspection with all details

            $stmt_fetch = $conn->prepare("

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

                    u.full_name as field_worker_name,

                    COALESCE(ws.survey_count, 0) as survey_count

                FROM markers m

                LEFT JOIN users u ON m.assigned_worker = u.id

                LEFT JOIN (

                    SELECT marker_id, COUNT(*) as survey_count

                    FROM water_surveys

                    GROUP BY marker_id

                ) ws ON m.id = ws.marker_id

                WHERE m.id = ?

            ");

            $stmt_fetch->bind_param("i", $new_inspection_id);

            $stmt_fetch->execute();

            $result_fetch = $stmt_fetch->get_result();

            $new_inspection = $result_fetch->fetch_assoc();

            $stmt_fetch->close();



            echo json_encode([

                'success' => true,

                'message' => 'Inspection added successfully.',

                'inspection' => $new_inspection

            ]);

        } else {

            echo json_encode(['success' => false, 'message' => 'Failed to add inspection: ' . $stmt->error]);

        }



        $stmt->close();



    } catch (Exception $e) {

        error_log("Error adding inspection: " . $e->getMessage());

        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);

    }

} else {

    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);

}



$conn->close();

?>


