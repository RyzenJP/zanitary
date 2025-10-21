<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sanitary System - Test Page</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .test-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            padding: 2rem;
            max-width: 600px;
            width: 100%;
        }
        .status-check {
            padding: 1rem;
            margin: 0.5rem 0;
            border-radius: 8px;
            border-left: 4px solid;
        }
        .status-success {
            background-color: #d4edda;
            border-left-color: #28a745;
            color: #155724;
        }
        .status-error {
            background-color: #f8d7da;
            border-left-color: #dc3545;
            color: #721c24;
        }
        .status-warning {
            background-color: #fff3cd;
            border-left-color: #ffc107;
            color: #856404;
        }
    </style>
</head>
<body>
    <div class="test-card">
        <h1 class="text-center mb-4">🔧 Sanitary System Status Check</h1>
        
        <div class="status-check status-success">
            <h5>✅ Apache Server</h5>
            <p>Apache is running and serving PHP files correctly.</p>
        </div>
        
        <div class="status-check status-success">
            <h5>✅ PHP Engine</h5>
            <p>PHP Version: <?php echo phpversion(); ?> is working properly.</p>
        </div>
        
        <?php
        // Test database connection
        $servername = "localhost";
        $username = "root";
        $password = "";
        $dbname = "u520834156_DBBagoWaters25";
        
        try {
            $conn = new mysqli($servername, $username, $password, $dbname);
            
            if ($conn->connect_error) {
                echo '<div class="status-check status-error">';
                echo '<h5>❌ Database Connection Failed</h5>';
                echo '<p><strong>Error:</strong> ' . $conn->connect_error . '</p>';
                echo '<p><strong>Solution:</strong> Please start MySQL service in XAMPP Control Panel</p>';
                echo '</div>';
            } else {
                echo '<div class="status-check status-success">';
                echo '<h5>✅ Database Connection</h5>';
                echo '<p>Successfully connected to MySQL database: ' . $dbname . '</p>';
                echo '</div>';
                
                // Test if we can query
                $result = $conn->query("SHOW TABLES");
                if ($result) {
                    echo '<div class="status-check status-success">';
                    echo '<h5>✅ Database Tables</h5>';
                    echo '<p>Found ' . $result->num_rows . ' tables in the database.</p>';
                    echo '</div>';
                }
                
                $conn->close();
            }
        } catch (Exception $e) {
            echo '<div class="status-check status-error">';
            echo '<h5>❌ Database Exception</h5>';
            echo '<p><strong>Error:</strong> ' . $e->getMessage() . '</p>';
            echo '</div>';
        }
        ?>
        
        <div class="text-center mt-4">
            <a href="index.php" class="btn btn-primary btn-lg">Try Main System</a>
            <a href="check_xampp_status.php" class="btn btn-secondary btn-lg ms-2">Detailed Status</a>
        </div>
        
        <div class="mt-4">
            <h6>Quick Fix Steps:</h6>
            <ol>
                <li>Open <strong>XAMPP Control Panel</strong></li>
                <li>Make sure both <strong>Apache</strong> and <strong>MySQL</strong> show green "Running" status</li>
                <li>If MySQL is not running, click the <strong>"Start"</strong> button next to MySQL</li>
                <li>Wait for MySQL to start (status should turn green)</li>
                <li>Refresh this page or try the main system</li>
            </ol>
        </div>
    </div>
</body>
</html>
