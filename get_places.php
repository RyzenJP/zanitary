<?php
include 'db.php';
$result = $conn->query("SELECT address FROM places ORDER BY address ASC");
$places = [];

while ($row = $result->fetch_assoc()) {
  $places[] = $row['address'];
}

echo json_encode($places);
?>
