<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🔧 System Maintenance Guide</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            padding: 20px;
        }
        .guide-section {
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.1);
            border-left: 4px solid #17a2b8;
        }
        .guide-section.warning {
            border-left-color: #ffc107;
        }
        .guide-section.danger {
            border-left-color: #dc3545;
        }
        .guide-section.success {
            border-left-color: #28a745;
        }
        .step-number {
            background: #17a2b8;
            color: white;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin-right: 15px;
        }
        .code-block {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            margin: 10px 0;
            font-family: 'Courier New', monospace;
            font-size: 0.9em;
        }
        .alert-custom {
            border-radius: 8px;
            padding: 15px;
            margin: 15px 0;
        }
        .troubleshooting-item {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin: 10px 0;
            border-left: 3px solid #17a2b8;
        }
        .quick-fix {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 12px;
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="guide-section success">
            <h1><i class="bi bi-tools me-2"></i>System Maintenance Guide</h1>
            <p class="lead">Complete guide for maintaining and troubleshooting the Bago City Waters Sanitation System</p>
        </div>

        <!-- Quick Fix Section -->
        <div class="quick-fix">
            <h3><i class="bi bi-lightning me-2"></i>🚀 Quick Fix - One Click Solution</h3>
            <p>If you're experiencing issues, try this first:</p>
            <a href="fix_system_issues.php" class="btn btn-warning btn-lg">
                <i class="bi bi-wrench me-2"></i>Auto-Fix ALL System Issues
            </a>
        </div>

        <!-- Database Issues -->
        <div class="guide-section">
            <h3><i class="bi bi-database me-2"></i>Database Connection Issues</h3>
            
            <div class="troubleshooting-item">
                <h5><span class="step-number">1</span>Connection Error: "Access denied for user"</h5>
                <p><strong>Problem:</strong> Database credentials are incorrect or database server is not running.</p>
                <p><strong>Solution:</strong></p>
                <ol>
                    <li>Check if XAMPP MySQL service is running</li>
                    <li>Verify database credentials in <code>db.php</code></li>
                    <li>Ensure database name exists</li>
                </ol>
                <div class="code-block">
                    // Check db.php file
                    $servername = "localhost";
                    $username = "root";           // Should be "root" for XAMPP
                    $password = "";               // Should be empty for XAMPP
                    $dbname = "u520834156_DBBagoWaters25";
                </div>
            </div>

            <div class="troubleshooting-item">
                <h5><span class="step-number">2</span>Table Not Found Errors</h5>
                <p><strong>Problem:</strong> Required database tables are missing.</p>
                <p><strong>Solution:</strong> Run the auto-fix tool or manually create tables:</p>
                <a href="fix_system_issues.php" class="btn btn-primary">Auto-Create Tables</a>
            </div>
        </div>

        <!-- Map Issues -->
        <div class="guide-section warning">
            <h3><i class="bi bi-map me-2"></i>Map Display Issues</h3>
            
            <div class="troubleshooting-item">
                <h5><span class="step-number">3</span>Map Not Loading</h5>
                <p><strong>Problem:</strong> Map shows blank screen or doesn't display markers.</p>
                <p><strong>Solution:</strong></p>
                <ol>
                    <li>Check browser console for JavaScript errors</li>
                    <li>Verify internet connection (for map tiles)</li>
                    <li>Check if markers have valid coordinates</li>
                    <li>Run coordinate fix tool</li>
                </ol>
                <a href="fix_all_marker_coordinates.php" class="btn btn-warning">Fix Marker Coordinates</a>
            </div>

            <div class="troubleshooting-item">
                <h5><span class="step-number">4</span>Markers Not Visible</h5>
                <p><strong>Problem:</strong> Markers exist in database but don't show on map.</p>
                <p><strong>Solution:</strong></p>
                <ol>
                    <li>Check marker coordinates (should not be 0,0)</li>
                    <li>Verify marker data in database</li>
                    <li>Run accuracy check tool</li>
                </ol>
                <a href="check_marker_accuracy.php" class="btn btn-info">Check Marker Accuracy</a>
            </div>

            <div class="troubleshooting-item">
                <h5><span class="step-number">5</span>Satellite View Not Working</h5>
                <p><strong>Problem:</strong> Satellite view toggle doesn't switch map layers.</p>
                <p><strong>Solution:</strong></p>
                <ol>
                    <li>Check if Leaflet.js is properly loaded</li>
                    <li>Verify satellite layer configuration</li>
                    <li>Check browser console for errors</li>
                </ol>
            </div>
        </div>

        <!-- Field Worker Issues -->
        <div class="guide-section">
            <h3><i class="bi bi-people me-2"></i>Field Worker Management Issues</h3>
            
            <div class="troubleshooting-item">
                <h5><span class="step-number">6</span>No Field Workers Available</h5>
                <p><strong>Problem:</strong> Cannot assign tasks to field workers.</p>
                <p><strong>Solution:</strong></p>
                <ol>
                    <li>Check if users with role 'field_worker' exist</li>
                    <li>Verify user accounts are active</li>
                    <li>Create field worker accounts if needed</li>
                </ol>
                <a href="dashboard.php" class="btn btn-primary">Manage Users</a>
            </div>

            <div class="troubleshooting-item">
                <h5><span class="step-number">7</span>Field Worker Location Not Updating</h5>
                <p><strong>Problem:</strong> Field worker locations are not being tracked.</p>
                <p><strong>Solution:</strong></p>
                <ol>
                    <li>Check if field_worker_locations table exists</li>
                    <li>Verify location update API endpoints</li>
                    <li>Check field worker device permissions</li>
                </ol>
            </div>
        </div>

        <!-- API Issues -->
        <div class="guide-section">
            <h3><i class="bi bi-code-slash me-2"></i>API Endpoint Issues</h3>
            
            <div class="troubleshooting-item">
                <h5><span class="step-number">8</span>API Returns Error 500</h5>
                <p><strong>Problem:</strong> Internal server error when calling API endpoints.</p>
                <p><strong>Solution:</strong></p>
                <ol>
                    <li>Check PHP error logs</li>
                    <li>Verify database connection in API files</li>
                    <li>Check file permissions</li>
                    <li>Validate input parameters</li>
                </ol>
            </div>

            <div class="troubleshooting-item">
                <h5><span class="step-number">9</span>API Returns Empty Data</h5>
                <p><strong>Problem:</strong> API calls return empty or null responses.</p>
                <p><strong>Solution:</strong></p>
                <ol>
                    <li>Check if database has data</li>
                    <li>Verify SQL queries</li>
                    <li>Check user permissions</li>
                    <li>Test with sample data</li>
                </ol>
            </div>
        </div>

        <!-- Performance Issues -->
        <div class="guide-section warning">
            <h3><i class="bi bi-speedometer2 me-2"></i>Performance Issues</h3>
            
            <div class="troubleshooting-item">
                <h5><span class="step-number">10</span>Slow Page Loading</h5>
                <p><strong>Problem:</strong> Pages take too long to load.</p>
                <p><strong>Solution:</strong></p>
                <ol>
                    <li>Check database query performance</li>
                    <li>Verify image and asset sizes</li>
                    <li>Check server resources</li>
                    <li>Optimize database indexes</li>
                </ol>
            </div>

            <div class="troubleshooting-item">
                <h5><span class="step-number">11</span>Map Lag or Freezing</h5>
                <p><strong>Problem:</strong> Map becomes unresponsive or slow.</p>
                <p><strong>Solution:</strong></p>
                <ol>
                    <li>Reduce number of markers displayed</li>
                    <li>Implement marker clustering</li>
                    <li>Check browser memory usage</li>
                    <li>Optimize marker data</li>
                </ol>
            </div>
        </div>

        <!-- Data Issues -->
        <div class="guide-section">
            <h3><i class="bi bi-database-gear me-2"></i>Data Integrity Issues</h3>
            
            <div class="troubleshooting-item">
                <h5><span class="step-number">12</span>Duplicate Records</h5>
                <p><strong>Problem:</strong> Same data appears multiple times.</p>
                <p><strong>Solution:</strong></p>
                <ol>
                    <li>Check for duplicate prevention logic</li>
                    <li>Implement unique constraints</li>
                    <li>Clean existing duplicates</li>
                    <li>Validate input data</li>
                </ol>
            </div>

            <div class="troubleshooting-item">
                <h5><span class="step-number">13</span>Invalid Coordinates</h5>
                <p><strong>Problem:</strong> Markers have coordinates like 0,0 or null.</p>
                <p><strong>Solution:</strong></p>
                <ol>
                    <li>Run coordinate validation tool</li>
                    <li>Update coordinates manually</li>
                    <li>Implement coordinate validation</li>
                    <li>Use barangay-based coordinates</li>
                </ol>
                <a href="fix_all_marker_coordinates.php" class="btn btn-warning">Fix Coordinates</a>
            </div>
        </div>

        <!-- Maintenance Schedule -->
        <div class="guide-section success">
            <h3><i class="bi bi-calendar-check me-2"></i>Recommended Maintenance Schedule</h3>
            
            <div class="row">
                <div class="col-md-6">
                    <h5>Daily</h5>
                    <ul>
                        <li>Check system status dashboard</li>
                        <li>Monitor error logs</li>
                        <li>Verify database connectivity</li>
                    </ul>
                </div>
                <div class="col-md-6">
                    <h5>Weekly</h5>
                    <ul>
                        <li>Run system health check</li>
                        <li>Clean temporary files</li>
                        <li>Update system logs</li>
                    </ul>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <h5>Monthly</h5>
                    <ul>
                        <li>Full system diagnostic</li>
                        <li>Database optimization</li>
                        <li>Security audit</li>
                    </ul>
                </div>
                <div class="col-md-6">
                    <h5>As Needed</h5>
                    <ul>
                        <li>Coordinate accuracy fixes</li>
                        <li>User account management</li>
                        <li>System updates</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Emergency Procedures -->
        <div class="guide-section danger">
            <h3><i class="bi bi-exclamation-triangle me-2"></i>Emergency Procedures</h3>
            
            <div class="alert alert-danger">
                <h5>🚨 System Completely Down</h5>
                <ol>
                    <li><strong>Immediate:</strong> Check XAMPP services (Apache, MySQL)</li>
                    <li><strong>5 minutes:</strong> Restart XAMPP if services are down</li>
                    <li><strong>15 minutes:</strong> Check database connection and tables</li>
                    <li><strong>30 minutes:</strong> Run auto-fix tool if issues persist</li>
                </ol>
            </div>
            
            <div class="alert alert-warning">
                <h5>⚠️ Partial System Failure</h5>
                <ol>
                    <li>Identify which components are working</li>
                    <li>Check specific error messages</li>
                    <li>Run targeted diagnostic tools</li>
                    <li>Fix issues one by one</li>
                </ol>
            </div>
        </div>

        <!-- Quick Action Buttons -->
        <div class="guide-section">
            <h3><i class="bi bi-lightning me-2"></i>Quick Action Tools</h3>
            
            <div class="row">
                <div class="col-md-3 mb-3">
                    <a href="system_status_dashboard.php" class="btn btn-primary w-100">
                        <i class="bi bi-dashboard me-2"></i>Status Dashboard
                    </a>
                </div>
                <div class="col-md-3 mb-3">
                    <a href="system_health_check.php" class="btn btn-success w-100">
                        <i class="bi bi-heart-pulse me-2"></i>Health Check
                    </a>
                </div>
                <div class="col-md-3 mb-3">
                    <a href="fix_system_issues.php" class="btn btn-warning w-100">
                        <i class="bi bi-wrench me-2"></i>Auto-Fix Issues
                    </a>
                </div>
                <div class="col-md-3 mb-3">
                    <a href="test_coordinates.php" class="btn btn-info w-100">
                        <i class="bi bi-gear me-2"></i>Test System
                    </a>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-3 mb-3">
                    <a href="fix_all_marker_coordinates.php" class="btn btn-warning w-100">
                        <i class="bi bi-geo-alt me-2"></i>Fix Coordinates
                    </a>
                </div>
                <div class="col-md-3 mb-3">
                    <a href="check_marker_accuracy.php" class="btn btn-primary w-100">
                        <i class="bi bi-search me-2"></i>Check Accuracy
                    </a>
                </div>
                <div class="col-md-3 mb-3">
                    <a href="map.php" class="btn btn-success w-100">
                        <i class="bi bi-map me-2"></i>Test Map
                    </a>
                </div>
                <div class="col-md-3 mb-3">
                    <a href="dashboard.php" class="btn btn-secondary w-100">
                        <i class="bi bi-gear me-2"></i>Admin Panel
                    </a>
                </div>
            </div>
        </div>

        <!-- Contact Information -->
        <div class="guide-section info">
            <h3><i class="bi bi-info-circle me-2"></i>Need More Help?</h3>
            <p>If you're still experiencing issues after following this guide:</p>
            <ul>
                <li>Check the system logs for detailed error information</li>
                <li>Run the comprehensive diagnostic tools</li>
                <li>Verify all system requirements are met</li>
                <li>Contact system administrator for advanced troubleshooting</li>
            </ul>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
