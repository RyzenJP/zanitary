<?php
// get_assignees.php

// Database connection
require_once('db.php');

// Fetch assignees from the database (make sure this is correct for your setup)
$query = "SELECT id, username FROM users WHERE role = 'fieldworker'";
$result = mysqli_query($conn, $query);

$assignees = [];
while ($row = mysqli_fetch_assoc($result)) {
    $assignees[] = $row;
}

// Return the assignees as a JSON response
echo json_encode($assignees);
?>
