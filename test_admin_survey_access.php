<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Survey Access Test</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <style>
        body {
            padding: 20px;
            background: #f4f6f9;
        }
        .test-card {
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .test-result {
            padding: 10px;
            border-radius: 5px;
            margin: 5px 0;
        }
        .success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1 class="mb-4"><i class="bi bi-clipboard-check"></i> Admin Survey Access Test</h1>
        
        <?php
        session_start();
        require_once 'db.php';
        
        // Check if user is logged in
        if (!isset($_SESSION['username'])) {
            echo '<div class="alert alert-warning">Please log in first to run this test.</div>';
            echo '<a href="index.php" class="btn btn-primary">Go to Login</a>';
            exit;
        }
        
        $username = $_SESSION['username'];
        $role = $_SESSION['role'] ?? 'unknown';
        
        echo '<div class="alert alert-info">';
        echo '<strong>Current User:</strong> ' . htmlspecialchars($username) . '<br>';
        echo '<strong>Role:</strong> ' . htmlspecialchars($role);
        echo '</div>';
        
        $testResults = [];
        
        // Test 1: Check if user is admin
        $testResults[] = [
            'name' => 'Admin Role Check',
            'status' => ($role === 'admin') ? 'success' : 'error',
            'message' => ($role === 'admin') ? 'User has admin role ✓' : 'User is not admin ✗'
        ];
        
        // Test 2: Check if markers table has water_supply_survey column
        $sql = "SHOW COLUMNS FROM markers LIKE 'water_supply_survey'";
        $result = $conn->query($sql);
        $testResults[] = [
            'name' => 'Database Schema Check',
            'status' => ($result && $result->num_rows > 0) ? 'success' : 'error',
            'message' => ($result && $result->num_rows > 0) ? 
                'water_supply_survey column exists in markers table ✓' : 
                'water_supply_survey column missing in markers table ✗'
        ];
        
        // Test 3: Check if there are any markers with surveys
        $sql = "SELECT COUNT(*) as count FROM markers WHERE water_supply_survey IS NOT NULL AND water_supply_survey != '' AND water_supply_survey != '[]'";
        $result = $conn->query($sql);
        $row = $result->fetch_assoc();
        $markerCount = $row['count'];
        $testResults[] = [
            'name' => 'Survey Data Availability',
            'status' => ($markerCount > 0) ? 'success' : 'info',
            'message' => "Found {$markerCount} marker(s) with survey data" . ($markerCount > 0 ? ' ✓' : ' (no surveys yet)')
        ];
        
        // Test 4: Check if admin_survey_management.php exists
        $apiFile = 'api/admin_survey_management.php';
        $testResults[] = [
            'name' => 'Admin API File Check',
            'status' => file_exists($apiFile) ? 'success' : 'error',
            'message' => file_exists($apiFile) ? 
                'Admin survey management API exists ✓' : 
                'Admin survey management API missing ✗'
        ];
        
        // Test 5: Check if fetch_survey_data.php exists
        $fetchFile = 'fetch_survey_data.php';
        $testResults[] = [
            'name' => 'Fetch Survey API Check',
            'status' => file_exists($fetchFile) ? 'success' : 'error',
            'message' => file_exists($fetchFile) ? 
                'Fetch survey data API exists ✓' : 
                'Fetch survey data API missing ✗'
        ];
        
        // Test 6: Check if save_survey_data.php exists
        $saveFile = 'save_survey_data.php';
        $testResults[] = [
            'name' => 'Save Survey API Check',
            'status' => file_exists($saveFile) ? 'success' : 'error',
            'message' => file_exists($saveFile) ? 
                'Save survey data API exists ✓' : 
                'Save survey data API missing ✗'
        ];
        
        // Test 7: Try to fetch a sample survey
        if ($markerCount > 0) {
            $sql = "SELECT id, address, water_supply_survey FROM markers WHERE water_supply_survey IS NOT NULL AND water_supply_survey != '' AND water_supply_survey != '[]' LIMIT 1";
            $result = $conn->query($sql);
            if ($row = $result->fetch_assoc()) {
                $surveyData = json_decode($row['water_supply_survey'], true);
                $testResults[] = [
                    'name' => 'Survey Data Parsing',
                    'status' => (is_array($surveyData)) ? 'success' : 'error',
                    'message' => (is_array($surveyData)) ? 
                        'Survey data can be parsed successfully ✓ (Marker ID: ' . $row['id'] . ', Survey Count: ' . count($surveyData) . ')' : 
                        'Survey data parsing failed ✗'
                ];
                
                // Display sample survey details
                if (is_array($surveyData) && count($surveyData) > 0) {
                    echo '<div class="card test-card">';
                    echo '<div class="card-header bg-primary text-white">';
                    echo '<h5 class="mb-0"><i class="bi bi-file-earmark-text"></i> Sample Survey Data</h5>';
                    echo '</div>';
                    echo '<div class="card-body">';
                    echo '<p><strong>Location:</strong> ' . htmlspecialchars($row['address']) . '</p>';
                    echo '<p><strong>Marker ID:</strong> ' . $row['id'] . '</p>';
                    echo '<p><strong>Number of Surveys:</strong> ' . count($surveyData) . '</p>';
                    
                    $firstSurvey = $surveyData[0];
                    echo '<hr>';
                    echo '<h6>First Survey Entry:</h6>';
                    echo '<div class="row">';
                    echo '<div class="col-md-6">';
                    echo '<ul class="list-unstyled">';
                    if (isset($firstSurvey['purok_name'])) echo '<li><strong>Purok:</strong> ' . htmlspecialchars($firstSurvey['purok_name']) . '</li>';
                    if (isset($firstSurvey['first_name'])) echo '<li><strong>First Name:</strong> ' . htmlspecialchars($firstSurvey['first_name']) . '</li>';
                    if (isset($firstSurvey['last_name'])) echo '<li><strong>Last Name:</strong> ' . htmlspecialchars($firstSurvey['last_name']) . '</li>';
                    if (isset($firstSurvey['validation_date'])) echo '<li><strong>Validation Date:</strong> ' . htmlspecialchars($firstSurvey['validation_date']) . '</li>';
                    echo '</ul>';
                    echo '</div>';
                    echo '<div class="col-md-6">';
                    echo '<ul class="list-unstyled">';
                    if (isset($firstSurvey['level1_point_source'])) echo '<li><strong>Level 1:</strong> ' . htmlspecialchars($firstSurvey['level1_point_source']) . '</li>';
                    if (isset($firstSurvey['level2_communal_faucet'])) echo '<li><strong>Level 2:</strong> ' . htmlspecialchars($firstSurvey['level2_communal_faucet']) . '</li>';
                    if (isset($firstSurvey['level3_individual_connection'])) echo '<li><strong>Level 3:</strong> ' . htmlspecialchars($firstSurvey['level3_individual_connection']) . '</li>';
                    if (isset($firstSurvey['e_coli_result'])) echo '<li><strong>E. Coli:</strong> ' . htmlspecialchars($firstSurvey['e_coli_result']) . '</li>';
                    echo '</ul>';
                    echo '</div>';
                    echo '</div>';
                    echo '</div>';
                    echo '</div>';
                }
            }
        }
        
        // Test 8: Check map.php file exists
        $mapFile = 'map.php';
        $testResults[] = [
            'name' => 'Map.php File Check',
            'status' => file_exists($mapFile) ? 'success' : 'error',
            'message' => file_exists($mapFile) ? 
                'map.php exists ✓' : 
                'map.php missing ✗'
        ];
        
        // Display all test results
        echo '<div class="card test-card">';
        echo '<div class="card-header bg-success text-white">';
        echo '<h5 class="mb-0"><i class="bi bi-check-circle"></i> Test Results</h5>';
        echo '</div>';
        echo '<div class="card-body">';
        
        $successCount = 0;
        $errorCount = 0;
        
        foreach ($testResults as $test) {
            $iconClass = '';
            if ($test['status'] === 'success') {
                $successCount++;
                $iconClass = 'bi-check-circle-fill';
            } elseif ($test['status'] === 'error') {
                $errorCount++;
                $iconClass = 'bi-x-circle-fill';
            } else {
                $iconClass = 'bi-info-circle-fill';
            }
            
            echo '<div class="test-result ' . $test['status'] . '">';
            echo '<i class="bi ' . $iconClass . '"></i> ';
            echo '<strong>' . $test['name'] . ':</strong> ' . $test['message'];
            echo '</div>';
        }
        
        echo '</div>';
        echo '<div class="card-footer">';
        echo '<strong>Summary:</strong> ';
        echo '<span class="badge bg-success">' . $successCount . ' Passed</span> ';
        echo '<span class="badge bg-danger">' . $errorCount . ' Failed</span>';
        echo '</div>';
        echo '</div>';
        
        // Display instructions
        echo '<div class="card test-card">';
        echo '<div class="card-header bg-info text-white">';
        echo '<h5 class="mb-0"><i class="bi bi-info-circle"></i> How to Access Survey Entries as Admin</h5>';
        echo '</div>';
        echo '<div class="card-body">';
        echo '<h6>Method 1: Water Survey Button (Direct Access)</h6>';
        echo '<ol>';
        echo '<li>Go to <a href="map.php" target="_blank">map.php</a></li>';
        echo '<li>Click on any map marker</li>';
        echo '<li>Click the blue "Water Survey" button</li>';
        echo '<li>Click "View Existing Surveys" to see all survey entries</li>';
        echo '<li>Use Edit/Delete buttons to manage surveys</li>';
        echo '</ol>';
        
        echo '<h6 class="mt-3">Method 2: View Field Worker Data (Admin Panel)</h6>';
        echo '<ol>';
        echo '<li>Go to <a href="map.php" target="_blank">map.php</a></li>';
        echo '<li>Click on any map marker</li>';
        echo '<li>Click the green "View Field Worker Data" button (admin only)</li>';
        echo '<li>See comprehensive survey table with statistics</li>';
        echo '<li>Use View/Edit/Delete actions in the table</li>';
        echo '<li>Export data, add new surveys, or manage location</li>';
        echo '</ol>';
        echo '</div>';
        echo '</div>';
        
        // Display feature summary
        echo '<div class="card test-card">';
        echo '<div class="card-header bg-warning text-dark">';
        echo '<h5 class="mb-0"><i class="bi bi-star"></i> Admin Survey Management Features</h5>';
        echo '</div>';
        echo '<div class="card-body">';
        echo '<div class="row">';
        echo '<div class="col-md-6">';
        echo '<h6>Available Actions:</h6>';
        echo '<ul>';
        echo '<li><i class="bi bi-eye"></i> View all surveys</li>';
        echo '<li><i class="bi bi-pencil"></i> Edit any survey</li>';
        echo '<li><i class="bi bi-trash"></i> Delete any survey</li>';
        echo '<li><i class="bi bi-plus-circle"></i> Add new surveys</li>';
        echo '<li><i class="bi bi-download"></i> Export survey data</li>';
        echo '<li><i class="bi bi-arrow-clockwise"></i> Refresh data</li>';
        echo '</ul>';
        echo '</div>';
        echo '<div class="col-md-6">';
        echo '<h6>Information Displayed:</h6>';
        echo '<ul>';
        echo '<li>Survey statistics (total, completed, pending)</li>';
        echo '<li>Personal info (purok, name)</li>';
        echo '<li>Water sources (Level 1, 2, 3)</li>';
        echo '<li>Access details (basic, premises, 24/7)</li>';
        echo '<li>Test results (E. Coli, validation dates)</li>';
        echo '<li>Sanitation facilities</li>';
        echo '<li>Household information</li>';
        echo '<li>Metadata (created by, updated by)</li>';
        echo '</ul>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
        
        $conn->close();
        ?>
        
        <div class="mt-4">
            <a href="map.php" class="btn btn-primary"><i class="bi bi-map"></i> Go to Map</a>
            <a href="ADMIN_SURVEY_MANAGEMENT_GUIDE.md" class="btn btn-secondary" target="_blank"><i class="bi bi-book"></i> View Full Documentation</a>
            <a href="index.php" class="btn btn-outline-secondary"><i class="bi bi-house"></i> Home</a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


