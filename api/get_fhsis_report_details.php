<?php
require_once '../includes/auth_middleware.php';
require_once '../db.php';

// Initialize dashboard protection for admins
initDashboardProtection('admin');

header('Content-Type: application/json');

$report_id = $_GET['report_id'] ?? null;

if (!$report_id) {
    echo json_encode(['success' => false, 'message' => 'Report ID is required']);
    exit;
}

try {
    // Get report details
    $stmt = $conn->prepare("SELECT * FROM fhsis_reports WHERE report_id = ?");
    $stmt->bind_param("i", $report_id);
    $stmt->execute();
    $report = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$report) {
        echo json_encode(['success' => false, 'message' => 'Report not found']);
        exit;
    }
    
    // Generate HTML for modal
    $html = generateReportDetailsHTML($report);
    
        echo json_encode([
            'success' => true,
        'html' => $html,
        'data' => $report
    ]);
    
} catch (Exception $e) {
    error_log("FHSIS Report Details Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred while loading report details']);
}

function generateReportDetailsHTML($report) {
    $status_badge = '';
    $status_class = '';
    
    switch ($report['status']) {
        case 'approved':
            $status_badge = '<span class="badge bg-success">Approved</span>';
            $status_class = 'success';
            break;
        case 'rejected':
            $status_badge = '<span class="badge bg-danger">Rejected</span>';
            $status_class = 'danger';
            break;
        default:
            $status_badge = '<span class="badge bg-warning">Pending</span>';
            $status_class = 'warning';
    }
    
    return '
    <div class="modal-header">
        <h5 class="modal-title">
            <i class="fas fa-chart-line"></i> FHSIS Report Details
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
    </div>
    <div class="modal-body">
        <div class="row">
            <div class="col-md-6">
                <h6><i class="fas fa-info-circle"></i> Report Information</h6>
                <table class="table table-sm">
                    <tr><td><strong>Report ID:</strong></td><td>' . $report['report_id'] . '</td></tr>
                    <tr><td><strong>Year:</strong></td><td>' . $report['year'] . '</td></tr>
                    <tr><td><strong>Quarter:</strong></td><td>Q' . $report['quarter'] . '</td></tr>
                    <tr><td><strong>Status:</strong></td><td>' . $status_badge . '</td></tr>
                    <tr><td><strong>Submitted:</strong></td><td>' . date('M j, Y g:i A', strtotime($report['created_at'])) . '</td></tr>
                    ' . ($report['updated_at'] ? '<tr><td><strong>Updated:</strong></td><td>' . date('M j, Y g:i A', strtotime($report['updated_at'])) . '</td></tr>' : '') . '
                </table>
            </div>
            <div class="col-md-6">
                <h6><i class="fas fa-users"></i> Population Statistics</h6>
                <table class="table table-sm">
                    <tr><td><strong>Total Population:</strong></td><td>' . number_format($report['total_population'] ?? 0) . '</td></tr>
                    <tr><td><strong>Births:</strong></td><td>' . number_format($report['births'] ?? 0) . '</td></tr>
                    <tr><td><strong>Deaths:</strong></td><td>' . number_format($report['deaths'] ?? 0) . '</td></tr>
                    <tr><td><strong>Maternal Deaths:</strong></td><td>' . number_format($report['maternal_deaths'] ?? 0) . '</td></tr>
                    <tr><td><strong>Infant Deaths:</strong></td><td>' . number_format($report['infant_deaths'] ?? 0) . '</td></tr>
                    <tr><td><strong>Under 5 Deaths:</strong></td><td>' . number_format($report['under5_deaths'] ?? 0) . '</td></tr>
                </table>
            </div>
        </div>
        
        <div class="row mt-3">
            <div class="col-md-6">
                <h6><i class="fas fa-virus"></i> Disease Surveillance</h6>
                <table class="table table-sm">
                    <tr><td><strong>ARI Cases:</strong></td><td>' . number_format($report['ari_cases'] ?? 0) . '</td></tr>
                    <tr><td><strong>Diarrhea Cases:</strong></td><td>' . number_format($report['diarrhea_cases'] ?? 0) . '</td></tr>
                    <tr><td><strong>Pneumonia Cases:</strong></td><td>' . number_format($report['pneumonia_cases'] ?? 0) . '</td></tr>
                    <tr><td><strong>Dengue Cases:</strong></td><td>' . number_format($report['dengue_cases'] ?? 0) . '</td></tr>
                    <tr><td><strong>Malaria Cases:</strong></td><td>' . number_format($report['malaria_cases'] ?? 0) . '</td></tr>
                    <tr><td><strong>TB Cases:</strong></td><td>' . number_format($report['tb_cases'] ?? 0) . '</td></tr>
                </table>
            </div>
            <div class="col-md-6">
                <h6><i class="fas fa-syringe"></i> Immunization Coverage</h6>
                <table class="table table-sm">
                    <tr><td><strong>BCG Coverage:</strong></td><td>' . number_format($report['bcg_coverage'] ?? 0) . '%</td></tr>
                    <tr><td><strong>DPT Coverage:</strong></td><td>' . number_format($report['dpt_coverage'] ?? 0) . '%</td></tr>
                    <tr><td><strong>OPV Coverage:</strong></td><td>' . number_format($report['opv_coverage'] ?? 0) . '%</td></tr>
                    <tr><td><strong>Measles Coverage:</strong></td><td>' . number_format($report['measles_coverage'] ?? 0) . '%</td></tr>
                </table>
            </div>
        </div>
        
        ' . ($report['admin_remarks'] ? '
        <div class="row mt-3">
            <div class="col-12">
                <h6><i class="fas fa-comment"></i> Admin Remarks</h6>
                <div class="alert alert-info">
                    ' . htmlspecialchars($report['admin_remarks']) . '
                </div>
            </div>
        </div>
        ' : '') . '
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <a href="api/export_fhsis_pdf.php?report_id=' . $report['report_id'] . '" class="btn btn-primary" target="_blank">
            <i class="fas fa-file-pdf"></i> Export PDF
        </a>
    </div>';
}

$conn->close();
?>