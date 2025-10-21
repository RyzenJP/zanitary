<?php
require_once '../includes/auth_middleware.php';
require_once '../db.php';

// Initialize dashboard protection for admins
initDashboardProtection('admin');

// Get filter parameters
$year = $_GET['year'] ?? null;
$quarter = $_GET['quarter'] ?? null;
$status = $_GET['status'] ?? null;

try {
    // Build query with filters
    $where_conditions = [];
    $params = [];
    $param_types = '';
    
    if ($year) {
        $where_conditions[] = "year = ?";
        $params[] = $year;
        $param_types .= 'i';
    }
    
    if ($quarter) {
        $where_conditions[] = "quarter = ?";
        $params[] = $quarter;
        $param_types .= 'i';
    }
    
    if ($status) {
        $where_conditions[] = "status = ?";
        $params[] = $status;
        $param_types .= 's';
    }
    
    $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
    
    $query = "SELECT * FROM fhsis_reports $where_clause ORDER BY year DESC, quarter DESC, created_at DESC";
    
    if (!empty($params)) {
        $stmt = $conn->prepare($query);
        $stmt->bind_param($param_types, ...$params);
        $stmt->execute();
        $reports = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    } else {
        $result = $conn->query($query);
        $reports = $result->fetch_all(MYSQLI_ASSOC);
    }
    
    // Set headers for Excel download
    $filename = 'FHSIS_Reports_' . date('Y-m-d') . '.csv';
    if ($year) $filename = 'FHSIS_Reports_' . $year . '.csv';
    if ($quarter) $filename = 'FHSIS_Reports_' . $year . '_Q' . $quarter . '.csv';
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: private, max-age=0, must-revalidate');
    header('Pragma: public');
    
    // Create CSV output
    $output = fopen('php://output', 'w');
    
    // CSV headers
    $headers = [
        'Report ID',
        'Year',
        'Quarter',
        'Status',
        'Total Population',
        'Births',
        'Deaths',
        'Maternal Deaths',
        'Infant Deaths',
        'Under 5 Deaths',
        'ARI Cases',
        'Diarrhea Cases',
        'Pneumonia Cases',
        'Dengue Cases',
        'Malaria Cases',
        'TB Cases',
        'BCG Coverage (%)',
        'DPT Coverage (%)',
        'OPV Coverage (%)',
        'Measles Coverage (%)',
        'Admin Remarks',
        'Created At',
        'Updated At'
    ];
    
    fputcsv($output, $headers);
    
    // CSV data
    foreach ($reports as $report) {
        $row = [
            $report['report_id'],
            $report['year'],
            $report['quarter'],
            $report['status'],
            $report['total_population'] ?? 0,
            $report['births'] ?? 0,
            $report['deaths'] ?? 0,
            $report['maternal_deaths'] ?? 0,
            $report['infant_deaths'] ?? 0,
            $report['under5_deaths'] ?? 0,
            $report['ari_cases'] ?? 0,
            $report['diarrhea_cases'] ?? 0,
            $report['pneumonia_cases'] ?? 0,
            $report['dengue_cases'] ?? 0,
            $report['malaria_cases'] ?? 0,
            $report['tb_cases'] ?? 0,
            $report['bcg_coverage'] ?? 0,
            $report['dpt_coverage'] ?? 0,
            $report['opv_coverage'] ?? 0,
            $report['measles_coverage'] ?? 0,
            $report['admin_remarks'] ?? '',
            $report['created_at'],
            $report['updated_at']
        ];
        
        fputcsv($output, $row);
    }
    
    fclose($output);
    
} catch (Exception $e) {
    error_log("FHSIS Excel Export Error: " . $e->getMessage());
    
    // Fallback: return error as CSV
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="error.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Error', 'Message']);
    fputcsv($output, ['Export Failed', 'An error occurred while generating the export']);
    fclose($output);
}

$conn->close();
?>
