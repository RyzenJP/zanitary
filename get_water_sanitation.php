<?php
include 'db.php';

// Handle GET request to fetch survey data
if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    $marker_id = isset($_GET['marker_id']) ? (int) $_GET['marker_id'] : 0;

    if (!$marker_id) {
        echo json_encode(['success' => false, 'message' => 'No marker ID provided.']);
        exit;
    }

    // Query to fetch survey data
    $sql = "SELECT water_supply_survey FROM markers WHERE id = $marker_id";
    $result = $conn->query($sql);

    if (!$result) {
        echo json_encode(['success' => false, 'message' => 'SQL error: ' . $conn->error]);
        exit;
    }

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $json = $row['water_supply_survey'];

        if ($json) {
            $data = json_decode($json, true);

            // Generate form with prefilled data
            echo '<form action="your_save_script.php" method="POST">';
            foreach ($data as $field => $value) {
                echo '<div>';
                echo '<label for="' . $field . '">' . ucfirst(str_replace('_', ' ', $field)) . ':</label>';
                echo '<input type="text" name="water_supply_survey[' . $field . ']" value="' . htmlspecialchars($value) . '" />';
                echo '</div>';
            }
            echo '<input type="hidden" name="marker_id" value="' . $marker_id . '" />';
            echo '<button type="submit">Save</button>';
            echo '</form>';
        } else {
            echo json_encode(['success' => false, 'message' => 'Empty survey data.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'No data found for ID ' . $marker_id]);
    }
}
?>
