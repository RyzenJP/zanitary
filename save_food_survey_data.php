<?php
// save_food_survey_data.php
// error_reporting(E_ALL); // Uncomment temporarily for detailed errors
// ini_set('display_errors', 1); // Uncomment temporarily

// MUST be first
header('Content-Type: application/json');

// Ensure db.php outputs NOTHING
require_once 'db.php';

$response = ['success' => false, 'message' => 'Initial error state.']; // Default

// --- DEBUG: See what's actually received ---
// error_log("Received POST data: " . print_r($_POST, true));
// --- END DEBUG ---

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Basic validation first
    if (!isset($_POST['id']) || !isset($_POST['food_establishment_survey'])) {
         $response['message'] = 'Missing required parameters.';
    } else {
        $markerId = filter_var($_POST['id'], FILTER_VALIDATE_INT);
        $surveyJsonString = $_POST['food_establishment_survey']; // Expecting JSON string

        if ($markerId === false || $markerId <= 0) {
            $response['message'] = 'Invalid Marker ID.';
        } else {
            // Proceed with database update
             try {
                $sql = "UPDATE markers SET food_establishment_survey = ? WHERE id = ?";
                $stmt = $conn->prepare($sql);

                if ($stmt === false) { // Check prepare result
                    throw new Exception('Database error preparing update statement: ' . $conn->error);
                }

                $bindResult = $stmt->bind_param("si", $surveyJsonString, $markerId);
                 if($bindResult === false){
                     throw new Exception('Database error binding parameters: ' . $stmt->error);
                 }


                $execResult = $stmt->execute();
                if ($execResult === false) { // Check execute result
                     throw new Exception('Database error during update execution: ' . $stmt->error);
                }

                 $response['success'] = true;
                 $response['message'] = 'Food survey data saved successfully.';
                 $stmt->close();

             } catch (Exception $e) {
                 $response['message'] = $e->getMessage();
                 error_log("Save Food Survey Error: " . $e->getMessage()); // Log the specific error
             }
        }
    }
} else {
    $response['message'] = 'Invalid request method.';
}

// $conn->close(); // Optional

// Final output - ensure nothing else is outputted
echo json_encode($response);
exit;
?>