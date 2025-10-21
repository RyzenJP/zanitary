<?php
/**
 * Test script to verify water quality data display
 */

require_once 'db.php';

echo "<h2>Water Quality Data Display Test</h2>";

// Test client ID (rjbritaind)
$test_client_id = 148;

echo "<h3>1. Testing Client Data</h3>";

// Check if client exists
$client_query = "SELECT client_id, name, email FROM clients WHERE client_id = ?";
$stmt = $conn->prepare($client_query);
$stmt->bind_param("i", $test_client_id);
$stmt->execute();
$client = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($client) {
    echo "<p style='color: green;'>✅ Client found: " . $client['name'] . " (ID: " . $client['client_id'] . ")</p>";
} else {
    echo "<p style='color: red;'>❌ Client not found</p>";
    exit;
}

echo "<h3>2. Testing Water Quality Data</h3>";

// Test the same query used in client_dashboard_main.php
$latest_water_quality_query = "
    SELECT 
        wq.*,
        fw.username as field_worker_name,
        fw.name as field_worker_full_name,
        u.username as verified_by_name
    FROM water_quality wq
    LEFT JOIN users fw ON wq.field_worker_id = fw.id
    LEFT JOIN users u ON wq.verified_by = u.id
    WHERE wq.client_id = ?
    ORDER BY wq.recorded_at DESC
    LIMIT 1
";

$stmt = $conn->prepare($latest_water_quality_query);
$stmt->bind_param("i", $test_client_id);
$stmt->execute();
$latest_water_quality = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($latest_water_quality) {
    echo "<p style='color: green;'>✅ Latest water quality data found:</p>";
    echo "<ul>";
    echo "<li><strong>Location:</strong> " . $latest_water_quality['location'] . "</li>";
    echo "<li><strong>TDS:</strong> " . $latest_water_quality['tds_value'] . " ppm</li>";
    echo "<li><strong>Turbidity:</strong> " . $latest_water_quality['turbidity_value'] . " NTU</li>";
    echo "<li><strong>pH:</strong> " . $latest_water_quality['ph_value'] . "</li>";
    echo "<li><strong>Status:</strong> " . $latest_water_quality['status'] . "</li>";
    echo "<li><strong>Field Worker:</strong> " . ($latest_water_quality['field_worker_name'] ?: 'Unknown') . "</li>";
    echo "<li><strong>Verified:</strong> " . ($latest_water_quality['verified_by'] ? 'Yes' : 'No') . "</li>";
    echo "<li><strong>Recorded:</strong> " . $latest_water_quality['recorded_at'] . "</li>";
    echo "</ul>";
} else {
    echo "<p style='color: red;'>❌ No water quality data found for client</p>";
}

echo "<h3>3. Testing All Water Quality Records</h3>";

$all_records_query = "SELECT * FROM water_quality WHERE client_id = ? ORDER BY recorded_at DESC";
$stmt = $conn->prepare($all_records_query);
$stmt->bind_param("i", $test_client_id);
$stmt->execute();
$all_records = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

echo "<p>Found " . count($all_records) . " water quality records for this client:</p>";

if (!empty($all_records)) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background-color: #f0f0f0;'>";
    echo "<th>ID</th><th>Location</th><th>TDS</th><th>Turbidity</th><th>pH</th><th>Status</th><th>Verified</th><th>Date</th>";
    echo "</tr>";
    
    foreach ($all_records as $record) {
        echo "<tr>";
        echo "<td>" . $record['id'] . "</td>";
        echo "<td>" . $record['location'] . "</td>";
        echo "<td>" . $record['tds_value'] . "</td>";
        echo "<td>" . $record['turbidity_value'] . "</td>";
        echo "<td>" . $record['ph_value'] . "</td>";
        echo "<td>" . $record['status'] . "</td>";
        echo "<td>" . ($record['verified_by'] ? 'Yes' : 'No') . "</td>";
        echo "<td>" . $record['recorded_at'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

echo "<h3>4. Testing Statistics Query</h3>";

$stats_query = "
    SELECT 
        COUNT(*) as total_tests,
        AVG(tds_value) as avg_tds,
        AVG(turbidity_value) as avg_turbidity,
        AVG(ph_value) as avg_ph,
        SUM(CASE WHEN status = 'Safe' THEN 1 ELSE 0 END) as safe_count,
        SUM(CASE WHEN status = 'Unsafe' THEN 1 ELSE 0 END) as unsafe_count
    FROM water_quality
    WHERE client_id = ? 
        AND recorded_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
";

$stmt = $conn->prepare($stats_query);
$stmt->bind_param("i", $test_client_id);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();
$stmt->close();

echo "<p style='color: green;'>✅ Statistics calculated:</p>";
echo "<ul>";
echo "<li><strong>Total Tests (30 days):</strong> " . $stats['total_tests'] . "</li>";
echo "<li><strong>Average TDS:</strong> " . number_format($stats['avg_tds'], 2) . " ppm</li>";
echo "<li><strong>Average Turbidity:</strong> " . number_format($stats['avg_turbidity'], 2) . " NTU</li>";
echo "<li><strong>Average pH:</strong> " . number_format($stats['avg_ph'], 2) . "</li>";
echo "<li><strong>Safe Tests:</strong> " . $stats['safe_count'] . "</li>";
echo "<li><strong>Unsafe Tests:</strong> " . $stats['unsafe_count'] . "</li>";
echo "</ul>";

echo "<h3>5. Testing Field Worker Data</h3>";

if ($latest_water_quality && $latest_water_quality['field_worker_id']) {
    $worker_query = "SELECT id, username, name FROM users WHERE id = ?";
    $stmt = $conn->prepare($worker_query);
    $stmt->bind_param("i", $latest_water_quality['field_worker_id']);
    $stmt->execute();
    $worker = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if ($worker) {
        echo "<p style='color: green;'>✅ Field worker found: " . $worker['name'] . " (" . $worker['username'] . ")</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ Field worker not found in users table</p>";
    }
}

echo "<hr>";
echo "<h3>Summary</h3>";

if ($latest_water_quality) {
    echo "<p style='color: green; font-weight: bold;'>✅ Water quality data is available and should display on client dashboard</p>";
    echo "<p><strong>Client Dashboard URL:</strong> <a href='client_dashboard_main.php' target='_blank'>client_dashboard_main.php</a></p>";
    echo "<p><strong>Note:</strong> Make sure you're logged in as client ID " . $test_client_id . " to see the data</p>";
} else {
    echo "<p style='color: red; font-weight: bold;'>❌ No water quality data found - client dashboard will show 'No Data'</p>";
}

echo "<hr>";
echo "<h3>Quick Actions</h3>";
echo "<ul>";
echo "<li><a href='field_worker_water_quality_submit.php'>Submit New Water Quality Test</a></li>";
echo "<li><a href='client_dashboard_main.php'>View Client Dashboard</a></li>";
echo "<li><a href='field_worker_dashboard.php'>Field Worker Dashboard</a></li>";
echo "</ul>";
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
h2, h3 { color: #333; }
p { margin: 5px 0; }
ul { margin: 10px 0; }
table { margin: 10px 0; }
th, td { padding: 8px; text-align: left; }
hr { margin: 20px 0; }
a { color: #007bff; text-decoration: none; }
a:hover { text-decoration: underline; }
</style>














