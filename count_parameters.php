c<?php
// Count parameters in FHSIS SQL statement
echo "<h2>FHSIS SQL Parameter Count</h2>";

$sql = "
    INSERT INTO fhsis_reports (
        quarter, year, projected_population, projected_households,
        basic_water_supply_total, basic_water_supply_percentage,
        level1_water_total, level1_water_percentage,
        level2_water_total, level2_water_percentage,
        level3_water_total, level3_water_percentage,
        safe_drinking_water_total, safe_drinking_water_percentage,
        basic_sanitation_total, basic_sanitation_percentage,
        septic_tank_total, septic_tank_percentage,
        sewer_system_total, sewer_system_percentage,
        vip_latrine_total, vip_latrine_percentage,
        safe_sanitation_total, safe_sanitation_percentage,
        solid_waste_total, solid_waste_percentage,
        complete_sanitation_total, complete_sanitation_percentage,
        total_barangays, zod_barangays, zod_barangays_percentage,
        total_municipalities, zod_municipalities, zod_municipalities_percentage,
        submitted_by, status, created_at
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
";

// Count question marks
$question_marks = substr_count($sql, '?');
echo "<p><strong>Question marks (?) count:</strong> " . $question_marks . "</p>";

// Count columns (excluding created_at since it uses NOW())
$columns = [
    'quarter', 'year', 'projected_population', 'projected_households',
    'basic_water_supply_total', 'basic_water_supply_percentage',
    'level1_water_total', 'level1_water_percentage',
    'level2_water_total', 'level2_water_percentage',
    'level3_water_total', 'level3_water_percentage',
    'safe_drinking_water_total', 'safe_drinking_water_percentage',
    'basic_sanitation_total', 'basic_sanitation_percentage',
    'septic_tank_total', 'septic_tank_percentage',
    'sewer_system_total', 'sewer_system_percentage',
    'vip_latrine_total', 'vip_latrine_percentage',
    'safe_sanitation_total', 'safe_sanitation_percentage',
    'solid_waste_total', 'solid_waste_percentage',
    'complete_sanitation_total', 'complete_sanitation_percentage',
    'total_barangays', 'zod_barangays', 'zod_barangays_percentage',
    'total_municipalities', 'zod_municipalities', 'zod_municipalities_percentage',
    'submitted_by', 'status'
];

echo "<p><strong>Columns count:</strong> " . count($columns) . "</p>";
echo "<p><strong>Columns:</strong></p>";
echo "<ul>";
foreach ($columns as $i => $column) {
    echo "<li>" . ($i + 1) . ". " . $column . "</li>";
}
echo "</ul>";

echo "<p><strong>bind_param types needed:</strong> ";
$types = '';
foreach ($columns as $column) {
    if (in_array($column, ['quarter', 'submitted_by', 'status'])) {
        $types .= 's'; // string
    } else {
        $types .= 'i'; // integer
    }
}
echo $types . " (length: " . strlen($types) . ")</p>";

echo "<hr>";
echo "<p><a href='dashboard.php'>Return to Dashboard</a></p>";
?>
