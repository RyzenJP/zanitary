<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'client') {
    echo json_encode([]);
    exit();
}

$username = $_SESSION['username'];

$sql = "SELECT id, name, address, status, assigned_worker_username, created_at 
        FROM markers 
        WHERE client_username = ? 
        ORDER BY FIELD(status, 'ongoing', 'pending', 'done'), created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

$markers = [];
if ($result) {
    $markers = $result->fetch_all(MYSQLI_ASSOC);
}
echo json_encode($markers);
?>
