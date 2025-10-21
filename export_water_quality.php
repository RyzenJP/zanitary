<?php
session_start();
require_once 'db.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// Get filters from URL
$filter_client = $_GET['client_id'] ?? '';
$filter_status = $_GET['status'] ?? '';
$filter_verified = $_GET['verified'] ?? '';
$filter_date_from = $_GET['date_from'] ?? '';
$filter_date_to = $_GET['date_to'] ?? '';
$search = $_GET['search'] ?? '';

// Build query with filters
$query = "
    SELECT 
        wq.id,
        c.name as client_name,
        c.email as client_email,
        wq.location,
        wq.tds_value,
        wq.turbidity_value,
        wq.ph_value,
        wq.temperature,
        wq.status,
        fw.name as field_worker_name,
        wq.recorded_at,
        CASE WHEN wq.verified_by IS NOT NULL THEN 'Verified' ELSE 'Pending' END as verification_status,
        v.name as verified_by_name,
        wq.verified_at,
        wq.remarks,
        wq.admin_remarks
    FROM water_quality wq
    LEFT JOIN clients c ON wq.client_id = c.client_id
    LEFT JOIN users fw ON wq.field_worker_id = fw.id
    LEFT JOIN users v ON wq.verified_by = v.id
    WHERE 1=1
";

$params = [];
$types = '';

if ($filter_client) {
    $query .= " AND wq.client_id = ?";
    $params[] = $filter_client;
    $types .= 'i';
}

if ($filter_status) {
    $query .= " AND wq.status = ?";
    $params[] = $filter_status;
    $types .= 's';
}

if ($filter_verified === 'verified') {
    $query .= " AND wq.verified_by IS NOT NULL";
} elseif ($filter_verified === 'pending') {
    $query .= " AND wq.verified_by IS NULL";
}

if ($filter_date_from) {
    $query .= " AND DATE(wq.recorded_at) >= ?";
    $params[] = $filter_date_from;
    $types .= 's';
}

if ($filter_date_to) {
    $query .= " AND DATE(wq.recorded_at) <= ?";
    $params[] = $filter_date_to;
    $types .= 's';
}

if ($search) {
    $query .= " AND (c.name LIKE ? OR wq.location LIKE ? OR fw.name LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'sss';
}

$query .= " ORDER BY wq.recorded_at DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Set headers for Excel download
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="water_quality_report_' . date('Y-m-d_His') . '.xls"');
header('Pragma: no-cache');
header('Expires: 0');

// Output Excel content
echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel">';
echo '<head>';
echo '<meta http-equiv="Content-Type" content="text/html; charset=utf-8">';
echo '<xml>';
echo '<x:ExcelWorkbook>';
echo '<x:ExcelWorksheets>';
echo '<x:ExcelWorksheet>';
echo '<x:Name>Water Quality Report</x:Name>';
echo '<x:WorksheetOptions>';
echo '<x:Print>';
echo '<x:ValidPrinterInfo/>';
echo '</x:Print>';
echo '</x:WorksheetOptions>';
echo '</x:ExcelWorksheet>';
echo '</x:ExcelWorksheets>';
echo '</x:ExcelWorkbook>';
echo '</xml>';
echo '</head>';
echo '<body>';

echo '<table border="1">';
echo '<thead>';
echo '<tr style="background-color: #4CAF50; color: white; font-weight: bold;">';
echo '<th>ID</th>';
echo '<th>Client Name</th>';
echo '<th>Client Email</th>';
echo '<th>Location</th>';
echo '<th>TDS (ppm)</th>';
echo '<th>Turbidity (NTU)</th>';
echo '<th>pH</th>';
echo '<th>Temperature (°C)</th>';
echo '<th>Status</th>';
echo '<th>Field Worker</th>';
echo '<th>Recorded At</th>';
echo '<th>Verification Status</th>';
echo '<th>Verified By</th>';
echo '<th>Verified At</th>';
echo '<th>Remarks</th>';
echo '<th>Admin Remarks</th>';
echo '</tr>';
echo '</thead>';
echo '<tbody>';

while ($row = $result->fetch_assoc()) {
    echo '<tr>';
    echo '<td>' . htmlspecialchars($row['id']) . '</td>';
    echo '<td>' . htmlspecialchars($row['client_name']) . '</td>';
    echo '<td>' . htmlspecialchars($row['client_email']) . '</td>';
    echo '<td>' . htmlspecialchars($row['location']) . '</td>';
    echo '<td>' . number_format($row['tds_value'], 2) . '</td>';
    echo '<td>' . number_format($row['turbidity_value'], 2) . '</td>';
    echo '<td>' . number_format($row['ph_value'], 2) . '</td>';
    echo '<td>' . ($row['temperature'] ? number_format($row['temperature'], 1) : 'N/A') . '</td>';
    echo '<td>' . htmlspecialchars($row['status']) . '</td>';
    echo '<td>' . htmlspecialchars($row['field_worker_name'] ?? 'N/A') . '</td>';
    echo '<td>' . date('M d, Y h:i A', strtotime($row['recorded_at'])) . '</td>';
    echo '<td>' . htmlspecialchars($row['verification_status']) . '</td>';
    echo '<td>' . htmlspecialchars($row['verified_by_name'] ?? 'N/A') . '</td>';
    echo '<td>' . ($row['verified_at'] ? date('M d, Y h:i A', strtotime($row['verified_at'])) : 'N/A') . '</td>';
    echo '<td>' . htmlspecialchars($row['remarks'] ?? '') . '</td>';
    echo '<td>' . htmlspecialchars($row['admin_remarks'] ?? '') . '</td>';
    echo '</tr>';
}

echo '</tbody>';
echo '</table>';

// Add summary statistics
$stats_query = "
    SELECT 
        COUNT(*) as total_tests,
        SUM(CASE WHEN status = 'Safe' THEN 1 ELSE 0 END) as safe_count,
        SUM(CASE WHEN status = 'Unsafe' THEN 1 ELSE 0 END) as unsafe_count,
        AVG(tds_value) as avg_tds,
        AVG(turbidity_value) as avg_turbidity,
        AVG(ph_value) as avg_ph
    FROM water_quality
    WHERE 1=1
";

if ($filter_date_from) {
    $stats_query .= " AND DATE(recorded_at) >= '$filter_date_from'";
}
if ($filter_date_to) {
    $stats_query .= " AND DATE(recorded_at) <= '$filter_date_to'";
}

$stats = $conn->query($stats_query)->fetch_assoc();

echo '<br><br>';
echo '<h3>Summary Statistics</h3>';
echo '<table border="1">';
echo '<tr><th>Metric</th><th>Value</th></tr>';
echo '<tr><td>Total Tests</td><td>' . $stats['total_tests'] . '</td></tr>';
echo '<tr><td>Safe Water Tests</td><td>' . $stats['safe_count'] . '</td></tr>';
echo '<tr><td>Unsafe Water Tests</td><td>' . $stats['unsafe_count'] . '</td></tr>';
echo '<tr><td>Average TDS (ppm)</td><td>' . number_format($stats['avg_tds'], 2) . '</td></tr>';
echo '<tr><td>Average Turbidity (NTU)</td><td>' . number_format($stats['avg_turbidity'], 2) . '</td></tr>';
echo '<tr><td>Average pH</td><td>' . number_format($stats['avg_ph'], 2) . '</td></tr>';
echo '</table>';

echo '</body>';
echo '</html>';

$conn->close();
exit();
?>

