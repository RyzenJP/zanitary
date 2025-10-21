<?php
include('db.php');

// Create table for accurate barangay coordinates
$createTableSQL = "
CREATE TABLE IF NOT EXISTS barangay_coordinates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    barangay_name VARCHAR(100) NOT NULL UNIQUE,
    latitude DECIMAL(10, 6) NOT NULL,
    longitude DECIMAL(11, 6) NOT NULL,
    source_url VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_barangay_name (barangay_name),
    INDEX idx_coordinates (latitude, longitude)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
";

if ($conn->query($createTableSQL)) {
    echo "Table created successfully\n";
} else {
    echo "Error creating table: " . $conn->error . "\n";
}

// Insert accurate coordinates based on the provided data
$accurateCoordinates = [
    ['Abuanan', 10.5254, 122.9915, 'https://www.philatlas.com/visayas/r06/negros-occidental/bago/abuanan.html'],
    ['Alianza', 10.4734, 122.9301, 'https://www.philatlas.com/visayas/r06/negros-occidental/bago/alianza.html'],
    ['Atipuluan', 10.5109, 122.9564, 'https://www.philatlas.com/visayas/r06/negros-occidental/bago/atipuluan.html'],
    ['Bacong-M', 10.5200, 122.9500, 'https://www.philatlas.com/visayas/r06/negros-occidental/bago/bacong-m.html'],
    ['Bagroy', 10.5420, 122.8350, 'https://www.philatlas.com/visayas/r06/negros-occidental/bago/bagroy.html'],
    ['Balingasag', 10.5309, 122.8440, 'https://www.philatlas.com/visayas/r06/negros-occidental/bago/balingasag.html'],
    ['Binubuhan', 10.5350, 122.8400, 'https://www.philatlas.com/visayas/r06/negros-occidental/bago/binubuhan.html'],
    ['Busay', 10.5480, 122.8280, 'https://www.philatlas.com/visayas/r06/negros-occidental/bago/busay.html'],
    ['Calumangan', 10.5450, 122.8250, 'https://www.philatlas.com/visayas/r06/negros-occidental/bago/calumangan.html'],
    ['Caridad', 10.5520, 122.8220, 'https://www.philatlas.com/visayas/r06/negros-occidental/bago/caridad.html'],
    ['Jorge L. Ar', 10.5200, 122.8600, 'https://www.philatlas.com/visayas/r06/negros-occidental/bago/jorge-l-ar.html'],
    ['Dulao', 10.5510, 122.8445, 'https://www.philatlas.com/visayas/r06/negros-occidental/bago/dulao.html'],
    ['Ilijan', 10.4397, 123.0325, 'https://www.philatlas.com/visayas/r06/negros-occidental/bago/ilijan.html'],
    ['Lag-asan', 10.5557, 122.8308, 'https://www.philatlas.com/visayas/r06/negros-occidental/bago/lag-asan.html'],
    ['Ma-ao Bar', 10.5200, 122.8600, 'https://www.philatlas.com/visayas/r06/negros-occidental/bago/ma-ao-bar.html'],
    ['Mailum', 10.5100, 122.8500, 'https://www.philatlas.com/visayas/r06/negros-occidental/bago/mailum.html'],
    ['Malingin', 10.5602, 122.8227, 'https://www.philatlas.com/visayas/r06/negros-occidental/bago/malingin.html'],
    ['Napoles', 10.5895, 122.8150, 'https://www.philatlas.com/visayas/r06/negros-occidental/bago/napoles.html'],
    ['Pacol', 10.5400, 122.8055, 'https://www.philatlas.com/visayas/r06/negros-occidental/bago/pacol.html'],
    ['Poblacion', 10.5374, 122.8329, 'https://www.philatlas.com/visayas/r06/negros-occidental/bago/poblacion.html'],
    ['Sagasa', 10.5614, 122.8089, 'https://www.philatlas.com/visayas/r06/negros-occidental/bago/sagasa.html'],
    ['Sampinit', 10.5305, 122.8232, 'https://www.philatlas.com/visayas/r06/negros-occidental/bago/sampinit.html'],
    ['Tabunan', 10.5305, 122.8232, 'https://www.philatlas.com/visayas/r06/negros-occidental/bago/tabunan.html'],
    ['Taloc', 10.5475, 122.8500, 'https://www.philatlas.com/visayas/r06/negros-occidental/bago/taloc.html']
];

$insertSQL = "INSERT INTO barangay_coordinates (barangay_name, latitude, longitude, source_url) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE latitude = VALUES(latitude), longitude = VALUES(longitude), source_url = VALUES(source_url)";

$stmt = $conn->prepare($insertSQL);

foreach ($accurateCoordinates as $coords) {
    $stmt->bind_param("sdds", $coords[0], $coords[1], $coords[2], $coords[3]);
    if ($stmt->execute()) {
        echo "Inserted/Updated coordinates for: " . $coords[0] . "\n";
    } else {
        echo "Error inserting " . $coords[0] . ": " . $stmt->error . "\n";
    }
}

$stmt->close();
$conn->close();

echo "\nAccurate coordinates table created and populated successfully!\n";
?>