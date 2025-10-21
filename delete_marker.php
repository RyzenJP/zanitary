<?php

header('Content-Type: application/json');

include 'db.php'; 

$response = ['status' => 'error', 'message' => 'Invalid request.']; 
if (isset($_POST['id']) && is_numeric($_POST['id'])) {
    $markerId = (int)$_POST['id']; // Cast to integer

    // 2. Prepare the DELETE statement (Prevents SQL Injection)
    $sql = "DELETE FROM markers WHERE id = ?";
    $stmt = $conn->prepare($sql);

    if ($stmt) {
        // 3. Bind the ID parameter
        $stmt->bind_param("i", $markerId); // 'i' for integer

        // 4. Execute the statement
        if ($stmt->execute()) {
            // 5. Check if any row was actually affected
            if ($stmt->affected_rows > 0) {
                $response = ['status' => 'success', 'message' => 'Marker deleted successfully.'];
            } else {
                // ID existed but wasn't deleted (maybe already gone?)
                $response = ['status' => 'error', 'message' => 'Marker not found or already deleted.'];
            }
        } else {
            // Database execution error
            error_log("Error executing delete statement: " . $stmt->error); // Log the specific DB error
            $response = ['status' => 'error', 'message' => 'Database error during deletion.'];
        }
        // 6. Close the statement
        $stmt->close();
    } else {
        // Error preparing the statement
        error_log("Error preparing delete statement: " . $conn->error); // Log the specific DB error
        $response = ['status' => 'error', 'message' => 'Database statement preparation error.'];
    }
} else {
     $response['message'] = 'Marker ID not provided or invalid.';
}

// 7. Close the database connection
if ($conn) {
    $conn->close();
}

// 8. Encode the response as JSON and output it
echo json_encode($response);
exit; // Terminate script execution

?>