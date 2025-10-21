<?php
// Test FHSIS Report submission with minimal data
session_start();

// Mock session for testing
$_SESSION['username'] = 'test_user';

// Mock POST data
$_POST = [
    'quarter' => 'Q1',
    'year' => '2024',
    'projected_population' => '1000',
    'projected_households' => '200',
    'basic_water_supply_total' => '150',
    'basic_water_supply_percentage' => '75.00',
    'level1_water_total' => '50',
    'level1_water_percentage' => '25.00',
    'level2_water_total' => '30',
    'level2_water_percentage' => '15.00',
    'level3_water_total' => '20',
    'level3_water_percentage' => '10.00',
    'safe_drinking_water_total' => '180',
    'safe_drinking_water_percentage' => '90.00',
    'basic_sanitation_total' => '160',
    'basic_sanitation_percentage' => '80.00',
    'septic_tank_total' => '40',
    'septic_tank_percentage' => '20.00',
    'sewer_system_total' => '30',
    'sewer_system_percentage' => '15.00',
    'vip_latrine_total' => '20',
    'vip_latrine_percentage' => '10.00',
    'safe_sanitation_total' => '200',
    'safe_sanitation_percentage' => '100.00',
    'solid_waste_total' => '180',
    'solid_waste_percentage' => '90.00',
    'complete_sanitation_total' => '10',
    'complete_sanitation_percentage' => '5.00',
    'total_barangays' => '5',
    'zod_barangays' => '2.50',
    'zod_barangays_percentage' => '50.00',
    'total_municipalities' => '1',
    'zod_municipalities' => '1',
    'zod_municipalities_percentage' => '100.00'
];

// Include the submit file
include 'submit_fhsis_report.php';
?>
