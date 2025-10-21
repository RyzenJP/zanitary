<?php
require 'db.php'; // your DB connection

$id = $_GET['id'] ?? '';

if (!$markerId) {
    echo json_encode(['error' => 'No marker ID provided']);
    exit;
}

// Fetch marker info and assigned user
$stmt = $pdo->prepare("
    SELECT m.id, m.address, u.user_name,
        s.purok_name, s.last_name, s.first_name, s.nhts_number, s.non_nhts_number,
        s.level1_point_source, s.level2_communal_faucet, s.level3_individual_connection,
        s.others_specify, s.has_access_basic_water, s.within_premises, s.available_24_7,
        s.validation_date, s.e_coli_result, s.test_date, s.test_result,
        s.safely_managed_service, s.flush_septic_tank, s.septic_sewerage_connected, s.ventilated_pit_latrine
    FROM markers m
    LEFT JOIN users u ON m.assigned_user_id = u.id
    LEFT JOIN water_supply_survey s ON m.id = s.id
    WHERE m.id = ?
");
$stmt->execute([$markerId]);

$data = $stmt->fetch(PDO::FETCH_ASSOC);
if ($data) {
    echo json_encode($data);
} else {
    echo json_encode(['error' => 'Marker not found']);
}
