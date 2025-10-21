<?php
include 'db.php';

$sql = "
  SELECT 
    u.username,
    COUNT(*) AS total,
    SUM(status = 'Pending') AS pending,
    SUM(status = 'Ongoing') AS ongoing,
    SUM(status = 'Done') AS done
  FROM markers m
  LEFT JOIN users u ON m.assigned_worker = u.id
  GROUP BY u.username
";

$result = $conn->query($sql);
$data = [];

while ($row = $result->fetch_assoc()) {
  $data[] = $row;
}

header('Content-Type: application/json');
echo json_encode(['analytics' => $data]);
?>
