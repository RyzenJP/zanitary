<?php
// fetch_food_survey_data.php
header('Content-Type: application/json');
require_once 'db.php'; // Adjust path if needed

$response = ["success" => false, "message" => "An error occurred."];
$id = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : 0;

if ($id && $id > 0) {
    // *** CHANGE THIS QUERY ***
    $query = "SELECT address, food_establishment_survey FROM markers WHERE id = ?"; // Query the CORRECT column
    $stmt = $conn->prepare($query);

    if ($stmt) {
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            $data = $result->fetch_assoc();

            if ($data) {
                $survey_data = null;
                // *** CHANGE THIS CHECK ***
                if (isset($data['food_establishment_survey']) && is_string($data['food_establishment_survey']) && !empty($data['food_establishment_survey'])) {
                     // *** CHANGE THIS DECODE TARGET ***
                    $decoded = json_decode($data['food_establishment_survey'], true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        $survey_data = $decoded;
                    } else {
                        error_log("JSON Decode Error (Food Survey) for marker ID $id: " . json_last_error_msg());
                        $survey_data = []; // Return empty array on decode error
                    }
                } else {
                    $survey_data = []; // Return empty array if null or empty
                }

                $response['success'] = true;
                $response['message'] = "Food survey data fetched successfully.";
                $response['data'] = [
                    'address' => $data['address'],
                    // *** CHANGE THIS KEY ***
                    'food_establishment_survey' => $survey_data // Use the correct key in the response
                ];

            } else {
                $response['message'] = "No marker data found.";
            }
        } else {
            $response['message'] = "Database query execution failed: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $response['message'] = "Database query preparation failed: " . $conn->error;
    }
} else {
    $response['message'] = "Invalid or missing marker ID.";
}

echo json_encode($response);
exit;
?>