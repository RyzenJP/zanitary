<?php
session_start();
if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit();
}

$role = $_SESSION['role'];
$username = $_SESSION['username'];
$session_user_id = $_SESSION['user_id'] ?? $_SESSION['field_worker_id'] ?? null;

include 'db.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>API Test</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
        }
        .test-section {
            background: #f0f0f0;
            padding: 15px;
            margin: 10px 0;
            border-radius: 5px;
        }
        .success {
            color: green;
            background: #e6ffe6;
            padding: 10px;
            border-radius: 5px;
        }
        .error {
            color: red;
            background: #ffe6e6;
            padding: 10px;
            border-radius: 5px;
        }
        .info {
            color: blue;
            background: #e6f3ff;
            padding: 10px;
            border-radius: 5px;
        }
        button {
            background: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            margin: 5px;
        }
        button:hover {
            background: #0056b3;
        }
        pre {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
            overflow-x: auto;
        }
    </style>
</head>
<body>
    <h1>API Test Page</h1>
    
    <div class="test-section">
        <h3>Session Information</h3>
        <p><strong>Username:</strong> <?= htmlspecialchars($username) ?></p>
        <p><strong>Role:</strong> <?= htmlspecialchars($role) ?></p>
        <p><strong>User ID:</strong> <?= htmlspecialchars($session_user_id) ?></p>
    </div>

    <div class="test-section">
        <h3>Database Connection Test</h3>
        <?php
        if ($conn) {
            echo '<div class="success">✓ Database connection successful</div>';
            
            // Check if tables exist
            $tables = ['location', 'sensor_data', 'sanitation_task', 'field_workers'];
            foreach ($tables as $table) {
                $result = mysqli_query($conn, "SHOW TABLES LIKE '$table'");
                if (mysqli_num_rows($result) > 0) {
                    echo "<div class='success'>✓ Table '$table' exists</div>";
                } else {
                    echo "<div class='error'>✗ Table '$table' does not exist</div>";
                }
            }
        } else {
            echo '<div class="error">✗ Database connection failed</div>';
        }
        ?>
    </div>

    <div class="test-section">
        <h3>Data Counts</h3>
        <?php
        if ($conn) {
            $queries = [
                'Locations with coordinates' => "SELECT COUNT(*) as count FROM location WHERE latitude IS NOT NULL AND longitude IS NOT NULL",
                'Sensor data records' => "SELECT COUNT(*) as count FROM sensor_data",
                'Sanitation tasks' => "SELECT COUNT(*) as count FROM sanitation_task",
                'Field workers' => "SELECT COUNT(*) as count FROM field_workers"
            ];
            
            foreach ($queries as $label => $query) {
                $result = mysqli_query($conn, $query);
                if ($result) {
                    $row = mysqli_fetch_assoc($result);
                    echo "<div class='info'>$label: {$row['count']}</div>";
                } else {
                    echo "<div class='error'>Error querying $label: " . mysqli_error($conn) . "</div>";
                }
            }
        }
        ?>
    </div>

    <div class="test-section">
        <h3>API Endpoint Tests</h3>
        <button onclick="testAPI('get_latest_readings.php')">Test Latest Readings API</button>
        <button onclick="testAPI('get_readings_history.php')">Test History API</button>
        <button onclick="testAPI('get_field_workers.php')">Test Field Workers API</button>
        <div id="apiResult"></div>
    </div>

    <div class="test-section">
        <h3>Direct Database Query Test</h3>
        <button onclick="testDirectQuery()">Test Direct Query</button>
        <div id="queryResult"></div>
    </div>

    <script>
        async function testAPI(endpoint) {
            const resultDiv = document.getElementById('apiResult');
            resultDiv.innerHTML = '<div class="info">Testing ' + endpoint + '...</div>';
            
            try {
                const response = await fetch('/api/' + endpoint, {
                    credentials: 'same-origin'
                });
                
                const data = await response.json();
                
                resultDiv.innerHTML = `
                    <div class="success">✓ API Response for ${endpoint}:</div>
                    <pre>${JSON.stringify(data, null, 2)}</pre>
                `;
            } catch (error) {
                resultDiv.innerHTML = `
                    <div class="error">✗ Error testing ${endpoint}:</div>
                    <pre>${error.message}</pre>
                `;
            }
        }

        async function testDirectQuery() {
            const resultDiv = document.getElementById('queryResult');
            resultDiv.innerHTML = '<div class="info">Testing direct query...</div>';
            
            try {
                const response = await fetch('test_direct_query.php');
                const data = await response.json();
                
                resultDiv.innerHTML = `
                    <div class="success">✓ Direct Query Result:</div>
                    <pre>${JSON.stringify(data, null, 2)}</pre>
                `;
            } catch (error) {
                resultDiv.innerHTML = `
                    <div class="error">✗ Error in direct query:</div>
                    <pre>${error.message}</pre>
                `;
            }
        }
    </script>
</body>
</html>
