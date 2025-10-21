<?php
require 'db.php'; // Use your PDO connection here

// Get JSON data from fetch/POST
$data = json_decode(file_get_contents('php://input'), true);

if (isset($data['markerId']) && isset($data['status'])) {
    $markerId = (int)$data['markerId'];
    $status   = $data['status'];

    try {
        $query = "UPDATE markers SET status = ? WHERE id = ?";
        $stmt  = $pdo->prepare($query);
        $stmt->execute([$status, $markerId]);

        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
}
