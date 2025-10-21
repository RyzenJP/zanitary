<?php
header('Content-Type: application/json');
require 'db.php';

$response = [];

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception("Invalid request method.");
    }

    if (!isset($_POST['id']) || !is_numeric($_POST['id']) || $_POST['id'] <= 0) {
        echo json_encode(['success' => false, 'message' => 'Valid Marker ID is required.']);
        exit;
    }

    // Collect and sanitize input
    $id = intval($_POST['id']);
    $name = isset($_POST['name']) ? htmlspecialchars($_POST['name']) : '';
    $address = isset($_POST['address']) ? htmlspecialchars($_POST['address']) : '';
    $status = isset($_POST['status']) ? htmlspecialchars($_POST['status']) : '';
    $start_date = isset($_POST['start_date']) ? htmlspecialchars($_POST['start_date']) : '';
    $end_date = isset($_POST['end_date']) ? htmlspecialchars($_POST['end_date']) : '';
    $details = isset($_POST['details']) ? htmlspecialchars($_POST['details']) : '';
    $water_supply_survey = isset($_POST['water_supply_survey']) ? $_POST['water_supply_survey'] : [];

    // Ensure the water_supply_survey is a valid array before encoding
    $water_supply_survey_json = json_encode($water_supply_survey);

    // Prepare the SQL statement
    $stmt = $conn->prepare("UPDATE markers SET 
        name = ?, address = ?, status = ?, start_date = ?, end_date = ?, 
        details = ?, water_supply_survey = ? WHERE id = ?");
    
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }

    // Bind the parameters
    $stmt->bind_param(
        "sssssssi",
        $name, $address, $status, $start_date, $end_date,
        $details, $water_supply_survey_json, $id
    );

    // Execute the statement
    if (!$stmt->execute()) {
        throw new Exception("Execute failed: " . $stmt->error);
    }

    $response = ['success' => true, 'message' => 'Marker updated successfully'];

} catch (Exception $e) {
    $response = ['success' => false, 'message' => $e->getMessage()];
}

echo json_encode($response);
exit;
