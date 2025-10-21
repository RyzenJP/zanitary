<?php
// Set the content type to JSON for the response
header('Content-Type: application/json');

// Include your database connection file (ensure $conn is a valid mysqli connection)
require_once 'db.php'; // Adjust path if needed

// Initialize the response array
$response = ["success" => false, "message" => "An error occurred."];

// Get and validate the ID from the query string
$id = isset($_GET['marker_id']) ? filter_var($_GET['marker_id'], FILTER_VALIDATE_INT) : 0;

if ($id && $id > 0) {
    // Prepare the SQL query using a placeholder
    // Select only the columns needed
    $query = "SELECT address, water_supply_survey FROM markers WHERE id = ?";
    $stmt = $conn->prepare($query);

    if ($stmt) {
        // Bind the integer ID parameter
        $stmt->bind_param("i", $id);

        // Execute the statement
        if ($stmt->execute()) {
            // Get the result
            $result = $stmt->get_result();
            // Fetch the data as an associative array
            $data = $result->fetch_assoc();

            if ($data) {
                // Process the water_supply_survey JSON string
                $survey_data = null; // Default to null or empty array
                if (isset($data['water_supply_survey']) && is_string($data['water_supply_survey']) && !empty($data['water_supply_survey'])) {
                    // Attempt to decode the JSON string into a PHP array
                    $decoded = json_decode($data['water_supply_survey'], true); // true for associative array
                    // Check if decoding was successful
                    if (json_last_error() === JSON_ERROR_NONE) {
                        $survey_data = $decoded;
                    } else {
                        // Handle JSON decode error - log it, maybe return null or error indicator
                        error_log("JSON Decode Error for marker ID $id: " . json_last_error_msg());
                        $survey_data = null; // Or maybe an empty array [] depending on client expectation
                    }
                } else {
                    // If the column is NULL, empty, or not a string, return an empty array
                    $survey_data = [];
                }

                // Prepare the successful response data structure
                $response['success'] = true;
                $response['message'] = "Data fetched successfully.";
                $response['data'] = [
                    'address' => $data['address'], // Include address
                    'water_supply_survey' => $survey_data // Include the processed survey data (array or null/[])
                ];

            } else {
                // No marker found with that ID
                $response['message'] = "No marker data found for the provided ID.";
            }
        } else {
            // Error executing the statement
            $response['message'] = "Database query execution failed: " . $stmt->error;
             // Log $stmt->error for debugging
        }
        // Close the statement
        $stmt->close();
    } else {
        // Error preparing the statement
        $response['message'] = "Database query preparation failed: " . $conn->error;
         // Log $conn->error for debugging
    }
} else {
    // Invalid or missing ID provided
    $response['message'] = "Invalid or missing marker ID provided.";
}

// Close the database connection if necessary (depends on your db.php setup)
// $conn->close();

// Always output the JSON response
echo json_encode($response);
exit; // Terminate script after outputting JSON
?>