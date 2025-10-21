<?php
require 'db.php'; // your DB connection file

$keyword = strtolower(trim($_GET['keyword'] ?? ''));

$sql = "SELECT id, name, address, assignee, latitude, longitude FROM markers 
        WHERE LOWER(name) LIKE ? OR LOWER(address) LIKE ? OR LOWER(assignee) LIKE ? 
        LIMIT 10";

$stmt = $conn->prepare($sql);
$like = "%$keyword%";
$stmt->bind_param("sss", $like, $like, $like);
$stmt->execute();
$result = $stmt->get_result();

$markers = [];

while ($row = $result->fetch_assoc()) {
    $markers[] = $row;
}

echo json_encode($markers);
?>
