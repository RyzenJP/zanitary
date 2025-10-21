<?php
header('Content-Type: application/json');
require 'db.php';


// Validate and normalize inputs
$id = isset($_POST['marker_id']) ? filter_var($_POST['marker_id'], FILTER_VALIDATE_INT) : 
      (isset($_POST['id']) ? filter_var($_POST['id'], FILTER_VALIDATE_INT) : 0);
$rawSurvey = $_POST['survey_data'] ?? $_POST['water_supply_survey'] ?? '[]';


if (!$id) {
    echo json_encode(['success' => false, 'message' => 'Invalid or missing marker id', 'debug' => ['received_id' => $_POST['marker_id'] ?? 'not_set']]);
    exit;
}

// Ensure we store a valid JSON array string
$normalizedArray = [];
if (is_string($rawSurvey)) {
    $decoded = json_decode($rawSurvey, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
        $normalizedArray = $decoded;
    }
} elseif (is_array($rawSurvey)) {
    $normalizedArray = $rawSurvey;
}

$surveyJson = json_encode($normalizedArray, JSON_UNESCAPED_UNICODE);

$stmt = $conn->prepare("UPDATE markers SET water_supply_survey = ? WHERE id = ?");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Prepare failed', 'error' => $conn->error]);
    exit;
}
$stmt->bind_param("si", $surveyJson, $id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'saved_count' => count($normalizedArray)]);
} else {
    echo json_encode(['success' => false, 'message' => 'DB execute failed', 'error' => $stmt->error]);
}
?>
