<?php
// Include your database connection (use your own method for connecting to the database)
require_once 'db.php';  // Update this path as needed

// Get the JSON input from the POST request
$data = json_decode(file_get_contents('php://input'), true);

// Check if the data is valid
if (isset($data['markerId']) && isset($data['status'])) {
    $markerId = $data['markerId'];
    $status = $data['status'];

    // Update the marker status in the database
    try {
        // Prepare and execute the update query
        $query = "UPDATE markers SET status = ? WHERE id = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$status, $markerId]);

        // Send a success response
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        // If there's an error, send a failure response
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    // If data is missing, send an error response
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
}
?>
