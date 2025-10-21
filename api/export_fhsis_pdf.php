<?php
require_once '../includes/auth_middleware.php';
require_once '../db.php';

// Initialize dashboard protection for admins
initDashboardProtection('admin');

$report_id = $_GET['report_id'] ?? null;

if (!$report_id) {
    die('Report ID is required');
}

try {
    // Get report details
    $stmt = $conn->prepare("SELECT * FROM fhsis_reports WHERE report_id = ?");
    $stmt->bind_param("i", $report_id);
    $stmt->execute();
    $report = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$report) {
        die('Report not found');
    }
    
    // Set headers for PDF download
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="FHSIS_Report_' . $report['year'] . '_Q' . $report['quarter'] . '.pdf"');
    header('Cache-Control: private, max-age=0, must-revalidate');
    header('Pragma: public');
    
    // Simple HTML to PDF conversion (you can use a proper PDF library like TCPDF or FPDF)
    $html = generateFHSISReportHTML($report);
    
    // For now, we'll output HTML that can be printed as PDF
    // In production, you should use a proper PDF library
    echo $html;
    
} catch (Exception $e) {
    error_log("FHSIS PDF Export Error: " . $e->getMessage());
    die('Error generating PDF report');
}

function generateFHSISReportHTML($report) {
    $status_badge = '';
    switch ($report['status']) {
        case 'approved':
            $status_badge = '<span style="color: green; font-weight: bold;">✓ APPROVED</span>';
            break;
        case 'rejected':
            $status_badge = '<span style="color: red; font-weight: bold;">✗ REJECTED</span>';
            break;
        default:
            $status_badge = '<span style="color: orange; font-weight: bold;">⏳ PENDING</span>';
    }
    
    return '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>FHSIS Report - ' . $report['year'] . ' Q' . $report['quarter'] . '</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #333; padding-bottom: 20px; }
            .header h1 { color: #333; margin: 0; }
            .header h2 { color: #666; margin: 10px 0; }
            .section { margin: 20px 0; }
            .section h3 { color: #333; border-bottom: 1px solid #ccc; padding-bottom: 5px; }
            .data-table { width: 100%; border-collapse: collapse; margin: 10px 0; }
            .data-table th, .data-table td { border: 1px solid #ddd; padding: 8px; text-align: left; }
            .data-table th { background-color: #f2f2f2; font-weight: bold; }
            .status { text-align: center; margin: 20px 0; }
            .footer { margin-top: 40px; text-align: center; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>FIELD HEALTH SERVICE INFORMATION SYSTEM (FHSIS)</h1>
            <h2>Quarterly Report - ' . $report['year'] . ' Quarter ' . $report['quarter'] . '</h2>
        </div>
        
        <div class="section">
            <h3>Report Information</h3>
            <table class="data-table">
                <tr><th>Report ID</th><td>' . $report['report_id'] . '</td></tr>
                <tr><th>Year</th><td>' . $report['year'] . '</td></tr>
                <tr><th>Quarter</th><td>' . $report['quarter'] . '</td></tr>
                <tr><th>Submitted Date</th><td>' . date('F j, Y', strtotime($report['created_at'])) . '</td></tr>
                <tr><th>Status</th><td>' . $status_badge . '</td></tr>
            </table>
        </div>
        
        <div class="section">
            <h3>Health Statistics</h3>
            <table class="data-table">
                <tr><th>Total Population</th><td>' . number_format($report['total_population'] ?? 0) . '</td></tr>
                <tr><th>Births</th><td>' . number_format($report['births'] ?? 0) . '</td></tr>
                <tr><th>Deaths</th><td>' . number_format($report['deaths'] ?? 0) . '</td></tr>
                <tr><th>Maternal Deaths</th><td>' . number_format($report['maternal_deaths'] ?? 0) . '</td></tr>
                <tr><th>Infant Deaths</th><td>' . number_format($report['infant_deaths'] ?? 0) . '</td></tr>
                <tr><th>Under 5 Deaths</th><td>' . number_format($report['under5_deaths'] ?? 0) . '</td></tr>
            </table>
        </div>
        
        <div class="section">
            <h3>Disease Surveillance</h3>
            <table class="data-table">
                <tr><th>Acute Respiratory Infection</th><td>' . number_format($report['ari_cases'] ?? 0) . '</td></tr>
                <tr><th>Diarrhea</th><td>' . number_format($report['diarrhea_cases'] ?? 0) . '</td></tr>
                <tr><th>Pneumonia</th><td>' . number_format($report['pneumonia_cases'] ?? 0) . '</td></tr>
                <tr><th>Dengue</th><td>' . number_format($report['dengue_cases'] ?? 0) . '</td></tr>
                <tr><th>Malaria</th><td>' . number_format($report['malaria_cases'] ?? 0) . '</td></tr>
                <tr><th>Tuberculosis</th><td>' . number_format($report['tb_cases'] ?? 0) . '</td></tr>
            </table>
        </div>
        
        <div class="section">
            <h3>Immunization Coverage</h3>
            <table class="data-table">
                <tr><th>BCG</th><td>' . number_format($report['bcg_coverage'] ?? 0) . '%</td></tr>
                <tr><th>DPT</th><td>' . number_format($report['dpt_coverage'] ?? 0) . '%</td></tr>
                <tr><th>OPV</th><td>' . number_format($report['opv_coverage'] ?? 0) . '%</td></tr>
                <tr><th>Measles</th><td>' . number_format($report['measles_coverage'] ?? 0) . '%</td></tr>
            </table>
        </div>
        
        ' . ($report['admin_remarks'] ? '
        <div class="section">
            <h3>Admin Remarks</h3>
            <p>' . htmlspecialchars($report['admin_remarks']) . '</p>
        </div>
        ' : '') . '
        
        <div class="footer">
            <p>Generated on ' . date('F j, Y \a\t g:i A') . '</p>
            <p>Bago City Sanitary Office - Field Health Service Information System</p>
        </div>
    </body>
    </html>';
}

$conn->close();
?>
