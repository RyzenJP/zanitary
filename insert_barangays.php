<?php
include 'db.php'; // Database connection

// Barangays with sample lat/lng (approximate values)
$barangays = [
    ["Abuanan", 10.5637, 122.8582],
    ["Alianza", 10.5840, 122.8301],
    ["Antipuluan", 10.6012, 122.8273],
    ["Balingasag", 10.5730, 122.7995],
    ["Bagroy", 10.5608, 122.8712],
    ["Binubuhan", 10.5965, 122.8419],
    ["Busay", 10.5671, 122.8450],
    ["Calumangan", 10.5833, 122.8677],
    ["Caridad", 10.5549, 122.8791],
    ["Dulao", 10.5510, 122.8445],
    ["Ilijan", 10.5719, 122.8822],
    ["Lag-asan", 10.5557, 122.8308],
    ["Ma-ao", 10.5464, 122.8171],
    ["Malingin", 10.5602, 122.8227],
    ["Napoles", 10.5895, 122.8150],
    ["Pacol", 10.5400, 122.8055],
    ["Poblacion", 10.5374, 122.8329],
    ["Sagasa", 10.5614, 122.8089],
    ["Tabunan", 10.5305, 122.8232],
    ["Taloc", 10.5475, 122.8500]
];

// Insert query
$stmt = $conn->prepare("INSERT INTO markers (address, lat, lng, status, details, assigned_worker, start_date, end_date) VALUES (?, ?, ?, ?, ?, NULL, NULL, NULL)");

$status = 'pending';
$details = 'Initial data import';

foreach ($barangays as $b) {
    $stmt->bind_param("sddss", $b[0], $b[1], $b[2], $status, $details);
    $stmt->execute();
}

$stmt->close();
$conn->close();

echo "All barangays have been inserted!";
?>
