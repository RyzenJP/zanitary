<?php
include 'db_connect.php';
$date = $_GET['date'];
$time = $_GET['time'];

$check = mysqli_query($conn, "SELECT * FROM appointments WHERE appointment_date='$date' AND appointment_time='$time'");
echo json_encode(['conflict' => mysqli_num_rows($check) > 0]);
?>
