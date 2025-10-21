<?php
// Sample data insertion script for water quality monitoring
// This script inserts sample sensor data for testing purposes

include 'db.php';

// Sample water quality data for different locations
$sampleData = [
    [
        'location_id' => 2, // balingasag
        'tds_level' => 450,
        'turbidity' => 3.2,
        'temperature' => 25.5,
        'ph_level' => 7.2
    ],
    [
        'location_id' => 3, // Abuanan
        'tds_level' => 1200,
        'turbidity' => 28.5,
        'temperature' => 26.1,
        'ph_level' => 6.8
    ],
    [
        'location_id' => 4, // Alianza
        'tds_level' => 320,
        'turbidity' => 2.1,
        'temperature' => 24.8,
        'ph_level' => 7.5
    ],
    [
        'location_id' => 5, // Atipuluan
        'tds_level' => 850,
        'turbidity' => 12.3,
        'temperature' => 25.9,
        'ph_level' => 7.1
    ],
    [
        'location_id' => 6, // Bacong‑Montilla
        'tds_level' => 280,
        'turbidity' => 1.8,
        'temperature' => 24.2,
        'ph_level' => 7.3
    ],
    [
        'location_id' => 7, // Bagroy
        'tds_level' => 1100,
        'turbidity' => 22.1,
        'temperature' => 26.5,
        'ph_level' => 6.9
    ],
    [
        'location_id' => 8, // Balingasag
        'tds_level' => 380,
        'turbidity' => 4.2,
        'temperature' => 25.1,
        'ph_level' => 7.4
    ],
    [
        'location_id' => 9, // Binubuhan
        'tds_level' => 720,
        'turbidity' => 8.5,
        'temperature' => 25.8,
        'ph_level' => 7.0
    ],
    [
        'location_id' => 10, // Busay
        'tds_level' => 290,
        'turbidity' => 2.3,
        'temperature' => 24.6,
        'ph_level' => 7.6
    ],
    [
        'location_id' => 11, // Calumangan
        'tds_level' => 950,
        'turbidity' => 15.2,
        'temperature' => 26.2,
        'ph_level' => 6.7
    ],
    [
        'location_id' => 12, // Caridad
        'tds_level' => 420,
        'turbidity' => 3.8,
        'temperature' => 25.3,
        'ph_level' => 7.2
    ],
    [
        'location_id' => 13, // Don Jorge L. Araneta
        'tds_level' => 680,
        'turbidity' => 7.1,
        'temperature' => 25.7,
        'ph_level' => 7.1
    ],
    [
        'location_id' => 14, // Dulao
        'tds_level' => 340,
        'turbidity' => 2.9,
        'temperature' => 24.9,
        'ph_level' => 7.4
    ],
    [
        'location_id' => 15, // Ilijan
        'tds_level' => 1300,
        'turbidity' => 30.5,
        'temperature' => 27.1,
        'ph_level' => 6.5
    ],
    [
        'location_id' => 16, // Lag‑Asan
        'tds_level' => 560,
        'turbidity' => 5.8,
        'temperature' => 25.4,
        'ph_level' => 7.3
    ],
    [
        'location_id' => 17, // Ma‑ao Barrio
        'tds_level' => 480,
        'turbidity' => 4.5,
        'temperature' => 25.2,
        'ph_level' => 7.2
    ],
    [
        'location_id' => 18, // Mailum
        'tds_level' => 890,
        'turbidity' => 13.2,
        'temperature' => 26.0,
        'ph_level' => 6.9
    ],
    [
        'location_id' => 19, // Malingin
        'tds_level' => 610,
        'turbidity' => 6.3,
        'temperature' => 25.6,
        'ph_level' => 7.1
    ],
    [
        'location_id' => 20, // Napoles
        'tds_level' => 780,
        'turbidity' => 9.8,
        'temperature' => 25.9,
        'ph_level' => 7.0
    ],
    [
        'location_id' => 21, // Pacol
        'tds_level' => 390,
        'turbidity' => 3.5,
        'temperature' => 25.0,
        'ph_level' => 7.3
    ],
    [
        'location_id' => 22, // Poblacion
        'tds_level' => 520,
        'turbidity' => 5.1,
        'temperature' => 25.3,
        'ph_level' => 7.2
    ],
    [
        'location_id' => 23, // Sagasa
        'tds_level' => 670,
        'turbidity' => 7.8,
        'temperature' => 25.7,
        'ph_level' => 7.1
    ],
    [
        'location_id' => 24, // Sampinit
        'tds_level' => 440,
        'turbidity' => 4.1,
        'temperature' => 25.1,
        'ph_level' => 7.4
    ],
    [
        'location_id' => 25, // Tabunan
        'tds_level' => 820,
        'turbidity' => 11.5,
        'temperature' => 26.1,
        'ph_level' => 6.8
    ],
    [
        'location_id' => 26, // Taloc
        'tds_level' => 580,
        'turbidity' => 6.2,
        'temperature' => 25.5,
        'ph_level' => 7.2
    ]
];

// Function to determine water quality status
function getWaterQualityStatus($tds, $turbidity) {
    if ($tds > 1200 || $turbidity > 25) {
        return ['status' => 'unsafe', 'color' => 'red'];
    } elseif ($tds > 900 || $turbidity > 10) {
        return ['status' => 'warning', 'color' => 'yellow'];
    } elseif ($tds > 600 || $turbidity > 5) {
        return ['status' => 'fair', 'color' => 'orange'];
    } elseif ($tds > 300 || $turbidity > 1) {
        return ['status' => 'good', 'color' => 'blue'];
    } else {
        return ['status' => 'excellent', 'color' => 'green'];
    }
}

echo "<h2>Inserting Sample Sensor Data</h2>";

$successCount = 0;
$errorCount = 0;

foreach ($sampleData as $data) {
    // Insert current reading
    $insertQuery = "INSERT INTO sensor_data (location_id, tds_level, turbidity, temperature, ph_level, recorded_datetime) 
                   VALUES (?, ?, ?, ?, ?, NOW())";
    $stmt = $conn->prepare($insertQuery);
    $stmt->bind_param("idddd", 
        $data['location_id'], 
        $data['tds_level'], 
        $data['turbidity'], 
        $data['temperature'], 
        $data['ph_level']
    );
    
    if ($stmt->execute()) {
        $successCount++;
        $quality = getWaterQualityStatus($data['tds_level'], $data['turbidity']);
        echo "✅ Location ID {$data['location_id']}: TDS={$data['tds_level']}, Turbidity={$data['turbidity']}, Status={$quality['status']}<br>";
    } else {
        $errorCount++;
        echo "❌ Error inserting data for Location ID {$data['location_id']}: " . $stmt->error . "<br>";
    }
    $stmt->close();
    
    // Insert historical data (last 7 days with slight variations)
    for ($i = 1; $i <= 7; $i++) {
        $variation = rand(-50, 50) / 100; // ±0.5 variation
        $historicalTds = max(0, $data['tds_level'] + ($data['tds_level'] * $variation));
        $historicalTurbidity = max(0, $data['turbidity'] + ($data['turbidity'] * $variation));
        $historicalTemp = $data['temperature'] + (rand(-10, 10) / 10);
        $historicalPh = $data['ph_level'] + (rand(-5, 5) / 10);
        
        $historicalQuery = "INSERT INTO sensor_data (location_id, tds_level, turbidity, temperature, ph_level, recorded_datetime) 
                           VALUES (?, ?, ?, ?, ?, DATE_SUB(NOW(), INTERVAL ? DAY))";
        $histStmt = $conn->prepare($historicalQuery);
        $histStmt->bind_param("iddddi", 
            $data['location_id'], 
            $historicalTds, 
            $historicalTurbidity, 
            $historicalTemp, 
            $historicalPh,
            $i
        );
        $histStmt->execute();
        $histStmt->close();
    }
}

echo "<br><h3>Summary:</h3>";
echo "✅ Successfully inserted: $successCount records<br>";
echo "❌ Errors: $errorCount records<br>";
echo "<br><strong>Sample data has been inserted for all 25 barangays!</strong><br>";
echo "You can now test the water quality monitoring dashboard.<br>";
echo "<a href='water_quality_dashboard.php'>Go to Water Quality Dashboard</a>";

$conn->close();
?>
