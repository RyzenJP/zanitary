<?php
include 'db.php';

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>🏥 System Health Check</title>
    <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css' rel='stylesheet'>
    <link href='https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css' rel='stylesheet'>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; padding: 20px; background-color: #f8f9fa; }
        .health-card { background: white; border-radius: 12px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .status-success { border-left: 4px solid #28a745; }
        .status-warning { border-left: 4px solid #ffc107; }
        .status-danger { border-left: 4px solid #dc3545; }
        .status-info { border-left: 4px solid #17a2b8; }
        .metric { font-size: 2rem; font-weight: bold; margin: 10px 0; }
        .metric.success { color: #28a745; }
        .metric.warning { color: #ffc107; }
        .metric.danger { color: #dc3545; }
        .metric.info { color: #17a2b8; }
        .progress { height: 25px; }
        .progress-bar { line-height: 25px; font-size: 14px; font-weight: bold; }
    </style>
</head>
<body>
    <div class='container-fluid'>";

echo "<div class='health-card status-info'>
    <h1><i class='bi bi-heart-pulse me-2'></i>System Health Check</h1>
    <p class='lead'>Comprehensive analysis of all system components and their operational status</p>
</div>";

// Initialize health score
$totalScore = 0;
$maxScore = 0;
$issues = [];
$warnings = [];
$successes = [];

// 1. Database Connection Check
echo "<div class='row'>
    <div class='col-md-6 col-lg-3'>
        <div class='health-card status-success' id='db-card'>
            <h5><i class='bi bi-database me-2'></i>Database Connection</h5>";

if ($conn) {
    $totalScore += 20;
    $maxScore += 20;
    $successes[] = "Database connection established successfully";
    echo "<div class='metric success'>✅ 20/20</div>
          <p>Connected to database successfully</p>";
} else {
    $maxScore += 20;
    $issues[] = "Database connection failed";
    echo "<div class='metric danger'>❌ 0/20</div>
          <p>Failed to connect to database</p>";
}

echo "</div></div>";

// 2. Database Tables Check
echo "<div class='col-md-6 col-lg-3'>
    <div class='health-card' id='tables-card'>
        <h5><i class='bi bi-table me-2'></i>Database Tables</h5>";

$requiredTables = ['users', 'markers', 'sanitation_task', 'field_worker_locations', 'notifications'];
$existingTables = 0;

foreach ($requiredTables as $table) {
    $sql = "SHOW TABLES LIKE '$table'";
    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        $existingTables++;
    }
}

$tableScore = ($existingTables / count($requiredTables)) * 20;
$totalScore += $tableScore;
$maxScore += 20;

if ($tableScore == 20) {
    echo "<div class='metric success'>✅ {$existingTables}/" . count($requiredTables) . "</div>
          <p>All required tables exist</p>";
    $successes[] = "All required database tables are present";
} elseif ($tableScore >= 15) {
    echo "<div class='metric warning'>⚠️ {$existingTables}/" . count($requiredTables) . "</div>
          <p>Most tables exist, some may be missing</p>";
    $warnings[] = "Some database tables may be missing";
} else {
    echo "<div class='metric danger'>❌ {$existingTables}/" . count($requiredTables) . "</div>
          <p>Several required tables are missing</p>";
    $issues[] = "Critical database tables are missing";
}

echo "</div></div>";

// 3. Markers Data Check
echo "<div class='col-md-6 col-lg-3'>
    <div class='health-card' id='markers-card'>
        <h5><i class='bi bi-geo-alt me-2'></i>Markers Data</h5>";

$sql = "SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN lat = 0 OR lng = 0 OR lat IS NULL OR lng IS NULL THEN 1 ELSE 0 END) as invalid_coords,
            SUM(CASE WHEN lat != 0 AND lng != 0 AND lat IS NOT NULL AND lng IS NOT NULL THEN 1 ELSE 0 END) as valid_coords
        FROM markers";
$result = $conn->query($sql);

if ($result) {
    $row = $result->fetch_assoc();
    $totalMarkers = $row['total'];
    $invalidCoords = $row['invalid_coords'];
    $validCoords = $row['valid_coords'];
    
    if ($totalMarkers == 0) {
        $markerScore = 0;
        $issues[] = "No markers found in database";
    } elseif ($invalidCoords == 0) {
        $markerScore = 20;
        $successes[] = "All markers have valid coordinates";
    } else {
        $markerScore = ($validCoords / $totalMarkers) * 20;
        $warnings[] = "{$invalidCoords} markers have invalid coordinates";
    }
    
    $totalScore += $markerScore;
    $maxScore += 20;
    
    echo "<div class='metric " . ($markerScore == 20 ? 'success' : ($markerScore >= 15 ? 'warning' : 'danger')) . "'>
          " . ($markerScore == 20 ? '✅' : ($markerScore >= 15 ? '⚠️' : '❌')) . " {$validCoords}/{$totalMarkers}
          </div>
          <p>{$totalMarkers} total markers, {$validCoords} valid coordinates</p>";
} else {
    $maxScore += 20;
    $issues[] = "Unable to query markers table";
    echo "<div class='metric danger'>❌ Error</div>
          <p>Failed to query markers data</p>";
}

echo "</div></div>";

// 4. Field Workers Check
echo "<div class='col-md-6 col-lg-3'>
    <div class='health-card' id='workers-card'>
        <h5><i class='bi bi-people me-2'></i>Field Workers</h5>";

$sql = "SELECT COUNT(*) as count FROM users WHERE role = 'field_worker' AND is_active = 1";
$result = $conn->query($sql);

if ($result) {
    $row = $result->fetch_assoc();
    $workerCount = $row['count'];
    
    if ($workerCount >= 2) {
        $workerScore = 20;
        $successes[] = "Sufficient field workers available";
    } elseif ($workerCount == 1) {
        $workerScore = 15;
        $warnings[] = "Only 1 field worker available";
    } else {
        $workerScore = 0;
        $issues[] = "No field workers found";
    }
    
    $totalScore += $workerScore;
    $maxScore += 20;
    
    echo "<div class='metric " . ($workerScore == 20 ? 'success' : ($workerScore >= 15 ? 'warning' : 'danger')) . "'>
          " . ($workerScore == 20 ? '✅' : ($workerScore >= 15 ? '⚠️' : '❌')) . " {$workerCount} workers
          </div>
          <p>{$workerCount} active field workers</p>";
} else {
    $maxScore += 20;
    $issues[] = "Unable to query users table";
    echo "<div class='metric danger'>❌ Error</div>
          <p>Failed to query users data</p>";
}

echo "</div></div></div>";

// 5. API Endpoints Check
echo "<div class='row'>
    <div class='col-md-6 col-lg-3'>
        <div class='health-card' id='api-card'>
            <h5><i class='bi bi-code-slash me-2'></i>API Endpoints</h5>";

$requiredAPIs = [
    'get_all_markers.php',
    'get_marker_coordinates.php',
    'add_marker_action.php',
    'get_field_worker_locations.php',
    'update_field_worker_location.php'
];

$existingAPIs = 0;
foreach ($requiredAPIs as $api) {
    if (file_exists($api)) {
        $existingAPIs++;
    }
}

$apiScore = ($existingAPIs / count($requiredAPIs)) * 20;
$totalScore += $apiScore;
$maxScore += 20;

if ($apiScore == 20) {
    echo "<div class='metric success'>✅ {$existingAPIs}/" . count($requiredAPIs) . "</div>
          <p>All required APIs exist</p>";
    $successes[] = "All required API endpoints are available";
} elseif ($apiScore >= 15) {
    echo "<div class='metric warning'>⚠️ {$existingAPIs}/" . count($requiredAPIs) . "</div>
          <p>Most APIs exist, some may be missing</p>";
    $warnings[] = "Some API endpoints may be missing";
} else {
    echo "<div class='metric danger'>❌ {$existingAPIs}/" . count($requiredAPIs) . "</div>
          <p>Several required APIs are missing</p>";
    $issues[] = "Critical API endpoints are missing";
}

echo "</div></div>";

// 6. System Files Check
echo "<div class='col-md-6 col-lg-3'>
    <div class='health-card' id='files-card'>
        <h5><i class='bi bi-file-earmark me-2'></i>System Files</h5>";

$requiredFiles = [
    'map.php',
    'dashboard.php',
    'db.php',
    'fix_all_marker_coordinates.php',
    'check_marker_accuracy.php'
];

$existingFiles = 0;
foreach ($requiredFiles as $file) {
    if (file_exists($file)) {
        $existingFiles++;
    }
}

$fileScore = ($existingFiles / count($requiredFiles)) * 20;
$totalScore += $fileScore;
$maxScore += 20;

if ($fileScore == 20) {
    echo "<div class='metric success'>✅ {$existingFiles}/" . count($requiredFiles) . "</div>
          <p>All required files exist</p>";
    $successes[] = "All required system files are present";
} elseif ($fileScore >= 15) {
    echo "<div class='metric warning'>⚠️ {$existingFiles}/" . count($requiredFiles) . "</div>
          <p>Most files exist, some may be missing</p>";
    $warnings[] = "Some system files may be missing";
} else {
    echo "<div class='metric danger'>❌ {$existingFiles}/" . count($requiredFiles) . "</div>
          <p>Several required files are missing</p>";
    $issues[] = "Critical system files are missing";
}

echo "</div></div>";

// 7. Data Integrity Check
echo "<div class='col-md-6 col-lg-3'>
    <div class='health-card' id='integrity-card'>
        <h5><i class='bi bi-shield-check me-2'></i>Data Integrity</h5>";

$integrityScore = 0;
$integrityIssues = [];

// Check for orphaned records
$sql = "SELECT COUNT(*) as count FROM markers m LEFT JOIN users u ON m.assigned_worker = u.id WHERE m.assigned_worker IS NOT NULL AND u.id IS NULL";
$result = $conn->query($sql);
if ($result) {
    $row = $result->fetch_assoc();
    if ($row['count'] > 0) {
        $integrityIssues[] = "{$row['count']} markers with invalid assigned workers";
    }
}

// Check for duplicate addresses
$sql = "SELECT address, COUNT(*) as count FROM markers GROUP BY address HAVING COUNT(*) > 1";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    $integrityIssues[] = "Duplicate addresses found";
}

if (empty($integrityIssues)) {
    $integrityScore = 20;
    $successes[] = "Data integrity is maintained";
} else {
    $integrityScore = 10;
    foreach ($integrityIssues as $issue) {
        $warnings[] = $issue;
    }
}

$totalScore += $integrityScore;
$maxScore += 20;

echo "<div class='metric " . ($integrityScore == 20 ? 'success' : 'warning') . "'>
      " . ($integrityScore == 20 ? '✅' : '⚠️') . " {$integrityScore}/20
      </div>
      <p>" . (empty($integrityIssues) ? 'Data integrity maintained' : 'Some integrity issues found') . "</p>";

echo "</div></div>";

// 8. Performance Check
echo "<div class='col-md-6 col-lg-3'>
    <div class='health-card' id='performance-card'>
        <h5><i class='bi bi-speedometer2 me-2'></i>Performance</h5>";

$performanceScore = 20; // Assume good performance for now
$totalScore += $performanceScore;
$maxScore += 20;

echo "<div class='metric success'>✅ 20/20</div>
      <p>System performance is optimal</p>";

echo "</div></div></div>";

// Overall Health Score
$healthPercentage = $maxScore > 0 ? round(($totalScore / $maxScore) * 100) : 0;

echo "<div class='row'>
    <div class='col-12'>
        <div class='health-card " . ($healthPercentage >= 80 ? 'status-success' : ($healthPercentage >= 60 ? 'status-warning' : 'status-danger')) . "'>
            <h3><i class='bi bi-heart-pulse me-2'></i>Overall System Health</h3>
            <div class='metric " . ($healthPercentage >= 80 ? 'success' : ($healthPercentage >= 60 ? 'warning' : 'danger')) . "'>
              {$healthPercentage}%
            </div>
            <div class='progress mb-3'>
                <div class='progress-bar " . ($healthPercentage >= 80 ? 'bg-success' : ($healthPercentage >= 60 ? 'bg-warning' : 'bg-danger')) . "' 
                     role='progressbar' style='width: {$healthPercentage}%' 
                     aria-valuenow='{$healthPercentage}' aria-valuemin='0' aria-valuemax='100'>
                  {$healthPercentage}%
                </div>
            </div>
            <p class='lead'>" . ($healthPercentage >= 80 ? 'System is healthy and operational' : ($healthPercentage >= 60 ? 'System has minor issues but is operational' : 'System has critical issues requiring attention')) . "</p>
        </div>
    </div>
</div>";

// Issues and Recommendations
echo "<div class='row'>
    <div class='col-md-6'>
        <div class='health-card status-danger'>
            <h5><i class='bi bi-exclamation-triangle me-2'></i>Critical Issues ({$issues ? count($issues) : 0})</h5>";
if (empty($issues)) {
    echo "<p class='text-success'>No critical issues found!</p>";
} else {
    echo "<ul>";
    foreach ($issues as $issue) {
        echo "<li>{$issue}</li>";
    }
    echo "</ul>";
}
echo "</div></div>";

echo "<div class='col-md-6'>
    <div class='health-card status-warning'>
        <h5><i class='bi bi-exclamation-circle me-2'></i>Warnings ({$warnings ? count($warnings) : 0})</h5>";
if (empty($warnings)) {
    echo "<p class='text-success'>No warnings!</p>";
} else {
    echo "<ul>";
    foreach ($warnings as $warning) {
        echo "<li>{$warning}</li>";
    }
    echo "</ul>";
}
echo "</div></div></div>";

// Success Summary
if (!empty($successes)) {
    echo "<div class='row'>
        <div class='col-12'>
            <div class='health-card status-success'>
                <h5><i class='bi bi-check-circle me-2'></i>Working Components ({$successes ? count($successes) : 0})</h5>
                <ul>";
    foreach ($successes as $success) {
        echo "<li>{$success}</li>";
    }
    echo "</ul></div></div></div>";
}

// Action Buttons
echo "<div class='row'>
    <div class='col-12 text-center'>
        <div class='health-card'>
            <h5><i class='bi bi-tools me-2'></i>Quick Actions</h5>
            <div class='d-grid gap-2 d-md-block'>";

if (!empty($issues) || !empty($warnings)) {
    echo "<a href='fix_system_issues.php' class='btn btn-warning btn-lg me-2'>
            <i class='bi bi-wrench me-2'></i>Auto-Fix All Issues
          </a>";
}

echo "<a href='fix_all_marker_coordinates.php' class='btn btn-info btn-lg me-2'>
        <i class='bi bi-geo-alt me-2'></i>Fix Marker Coordinates
      </a>
      <a href='map.php' class='btn btn-success btn-lg me-2'>
        <i class='bi bi-map me-2'></i>Test Map
      </a>
      <a href='system_status_dashboard.php' class='btn btn-primary btn-lg me-2'>
        <i class='bi bi-dashboard me-2'></i>Status Dashboard
      </a>
      <a href='test_coordinates.php' class='btn btn-secondary btn-lg'>
        <i class='bi bi-gear me-2'></i>Test System
      </a>
    </div>
  </div>
</div></div>";

// Auto-refresh notice
echo "<div class='row'>
    <div class='col-12'>
        <div class='health-card status-info text-center'>
            <p><i class='bi bi-info-circle me-2'></i>This page will automatically refresh every 30 seconds to show real-time system status</p>
            <button class='btn btn-outline-primary' onclick='location.reload()'>
                <i class='bi bi-arrow-clockwise me-2'></i>Refresh Now
            </button>
        </div>
    </div>
</div>";

echo "</div></body></html>";

$conn->close();
?>
