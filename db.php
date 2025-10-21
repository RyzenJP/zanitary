<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "u520834156_dbbagoWaters25";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>