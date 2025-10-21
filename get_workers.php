<?php
include 'db.php';  // Ensure to include your DB connection here

$sql = "SELECT username AS name FROM users WHERE role = 'fieldworker'";
$result = $conn->query($sql);

$workers = [];

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $workers[] = $row['name'];
    }
}

header('Content-Type: application/json');
echo json_encode(['workers' => $workers]);
?>
