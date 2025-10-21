<?php
$sql = "INSERT INTO fhsis_reports (quarter, year, projected_population, projected_households, basic_water_supply_total, basic_water_supply_percentage, level1_water_total, level1_water_percentage, level2_water_total, level2_water_percentage, level3_water_total, level3_water_percentage, safe_drinking_water_total, safe_drinking_water_percentage, basic_sanitation_total, basic_sanitation_percentage, septic_tank_total, septic_tank_percentage, sewer_system_total, sewer_system_percentage, vip_latrine_total, vip_latrine_percentage, safe_sanitation_total, safe_sanitation_percentage, solid_waste_total, solid_waste_percentage, complete_sanitation_total, complete_sanitation_percentage, total_barangays, zod_barangays, zod_barangays_percentage, total_municipalities, zod_municipalities, zod_municipalities_percentage, submitted_by, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";

$count = substr_count($sql, '?');
echo "Question marks count: " . $count . "\n";

// Let me also check if there are any hidden characters
echo "SQL length: " . strlen($sql) . "\n";

// Show the VALUES section
$values_start = strpos($sql, 'VALUES (');
if ($values_start !== false) {
    $values_section = substr($sql, $values_start);
    echo "VALUES section: " . $values_section . "\n";
    $values_count = substr_count($values_section, '?');
    echo "Question marks in VALUES: " . $values_count . "\n";
}
?>
