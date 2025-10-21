<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sanitary System - Standalone</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .main-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            padding: 3rem;
            max-width: 800px;
            width: 100%;
            margin: 2rem;
        }
        .status-item {
            padding: 1rem;
            margin: 0.5rem 0;
            border-radius: 10px;
            border-left: 5px solid;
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
        .btn-custom {
            background: linear-gradient(45deg, #667eea, #764ba2);
            border: none;
            color: white;
            padding: 12px 30px;
            border-radius: 25px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
            color: white;
        }
    </style>
</head>
<body>
    <div class="main-card">
        <div class="text-center mb-4">
            <h1 class="display-4 fw-bold text-primary">🏥 Sanitary System</h1>
            <p class="lead text-muted">System Status & Diagnostics</p>
        </div>
        
        <?php
        // Start session
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        echo "<div class='status-item status-success'>";
        echo "<h5>✅ PHP Engine</h5>";
        echo "<p>PHP Version: " . phpversion() . " is running correctly</p>";
        echo "</div>";
        
        echo "<div class='status-item status-success'>";
        echo "<h5>✅ Apache Server</h5>";
        echo "<p>Web server is responding and serving PHP files</p>";
        echo "</div>";
        
        echo "<div class='status-item status-success'>";
        echo "<h5>✅ Session Management</h5>";
        echo "<p>Session status: " . (session_status() === PHP_SESSION_ACTIVE ? "Active" : "Inactive") . "</p>";
        echo "</div>";
        
        // Test database connection
        $servername = "localhost";
        $username = "root";
        $password = "";
        $dbname = "u520834156_DBBagoWaters25";
        
        try {
            $conn = new mysqli($servername, $username, $password, $dbname);
            
            if ($conn->connect_error) {
                echo "<div class='status-item status-error'>";
                echo "<h5>❌ Database Connection Failed</h5>";
                echo "<p><strong>Error:</strong> " . $conn->connect_error . "</p>";
                echo "<p><strong>Database:</strong> " . $dbname . "</p>";
                echo "<p><strong>Solution:</strong> Start MySQL service in XAMPP Control Panel</p>";
                echo "</div>";
            } else {
                echo "<div class='status-item status-success'>";
                echo "<h5>✅ Database Connection</h5>";
                echo "<p>Successfully connected to MySQL database: <strong>" . $dbname . "</strong></p>";
                
                // Test if we can query
                $result = $conn->query("SHOW TABLES");
                if ($result) {
                    echo "<p>Tables found: <strong>" . $result->num_rows . "</strong></p>";
                    
                    // Show first few tables
                    if ($result->num_rows > 0) {
                        echo "<p>Sample tables: ";
                        $count = 0;
                        while ($row = $result->fetch_array() && $count < 3) {
                            echo "<code>" . $row[0] . "</code> ";
                            $count++;
                        }
                        echo "</p>";
                    }
                }
                echo "</div>";
                
                $conn->close();
            }
        } catch (Exception $e) {
            echo "<div class='status-item status-error'>";
            echo "<h5>❌ Database Exception</h5>";
            echo "<p><strong>Error:</strong> " . $e->getMessage() . "</p>";
            echo "</div>";
        }
        ?>
        
        <div class="text-center mt-4">
            <h5>Quick Actions</h5>
            <div class="d-grid gap-2 d-md-flex justify-content-md-center">
                <a href="test.php" class="btn btn-custom">Basic PHP Test</a>
                <a href="minimal_index.php" class="btn btn-custom">Minimal Index</a>
                <a href="index.php" class="btn btn-custom">Full System</a>
            </div>
        </div>
        
        <div class="mt-4">
            <h6>🔧 Troubleshooting Steps:</h6>
            <ol class="list-group list-group-numbered">
                <li class="list-group-item">Open <strong>XAMPP Control Panel</strong></li>
                <li class="list-group-item">Ensure both <strong>Apache</strong> and <strong>MySQL</strong> show green "Running" status</li>
                <li class="list-group-item">If MySQL is red/stopped, click <strong>"Start"</strong> next to MySQL</li>
                <li class="list-group-item">Wait for MySQL status to turn green</li>
                <li class="list-group-item">Refresh this page or try the full system</li>
            </ol>
        </div>
        
        <div class="mt-3 text-center">
            <small class="text-muted">
                System Time: <?php echo date('Y-m-d H:i:s'); ?> | 
                Server: <?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?>
            </small>
        </div>
    </div>
</body>
</html>
