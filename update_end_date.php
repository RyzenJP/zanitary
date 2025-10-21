<?php
include 'db.php'; // Your database connection file

// Sanitize the posted data
$marker_id = isset($_POST['marker_id']) ? intval($_POST['marker_id']) : 0;
$end_date = isset($_POST['end_date']) ? mysqli_real_escape_string($conn, trim($_POST['end_date'])) : null;

// Validate marker_id and end_date
if ($marker_id && $end_date) {
    // Validate end_date format (optional: add more rigorous validation)
    if (!preg_match("/\d{4}-\d{2}-\d{2}/", $end_date)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid date format. Please use YYYY-MM-DD.']);
        exit;
    }

    // Update query
    $updateQuery = "UPDATE markers SET end_date = '$end_date' WHERE id = $marker_id";

    if (mysqli_query($conn, $updateQuery)) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to update end date.']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid input.']);
}

mysqli_close($conn);
?>
