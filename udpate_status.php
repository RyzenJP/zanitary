<?php
require 'db.php'; // your PDO connection

$data = json_decode(file_get_contents('php://input'), true);

$markerId = $data['markerId'];
$status = $data['status'];

$query = "UPDATE markers SET status = ? WHERE id = ?";
$stmt = $pdo->prepare($query);
$stmt->execute([$status, $markerId]);

echo json_encode(['success' => true]);
