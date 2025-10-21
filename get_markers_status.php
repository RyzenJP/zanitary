<?php
require 'db.php';

$id = $_GET['id'] ?? null;

if ($id) {
    $stmt = $pdo->prepare("SELECT status FROM markers WHERE id = ?");
    $stmt->execute([$id]);
    $status = $stmt->fetchColumn();
    echo json_encode(['status' => $status]);
} else {
    echo json_encode(['status' => null]);
}