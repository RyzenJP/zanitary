<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🏗️ System Overview</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            padding: 20px;
        }
        .overview-section {
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.1);
            border-left: 4px solid #17a2b8;
        }
        .overview-section.architecture {
            border-left-color: #6f42c1;
        }
        .overview-section.database {
            border-left-color: #fd7e14;
        }
        .overview-section.api {
            border-left-color: #20c997;
        }
        .overview-section.frontend {
            border-left-color: #e83e8c;
        }
        .overview-section.security {
            border-left-color: #dc3545;
        }
        .component-card {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin: 15px 0;
            border: 1px solid #dee2e6;
            transition: transform 0.2s;
        }
        .component-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .component-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
            color: #17a2b8;
        }
        .tech-stack {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 12px;
            margin: 30px 0;
            text-align: center;
        }
        .tech-item {
            background: rgba(255,255,255,0.1);
            border-radius: 8px;
            padding: 15px;
            margin: 10px;
            display: inline-block;
        }
        .flow-diagram {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin: 15px 0;
            text-align: center;
        }
        .flow-step {
            background: white;
            border: 2px solid #17a2b8;
            border-radius: 8px;
            padding: 15px;
            margin: 10px;
            display: inline-block;
            min-width: 150px;
        }
        .flow-arrow {
            font-size: 1.5rem;
            color: #17a2b8;
            margin: 0 10px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="overview-section">
            <h1><i class="bi bi-building me-2"></i>Bago City Waters Sanitation System</h1>
            <p class="lead">Comprehensive overview of the complete system architecture, components, and functionality</p>
        </div>

        <!-- System Purpose -->
        <div class="overview-section">
            <h3><i class="bi bi-target me-2"></i>System Purpose</h3>
            <p>The Bago City Waters Sanitation System is a comprehensive digital platform designed to manage and monitor water quality inspections, field worker assignments, and sanitation tasks across Bago City, Negros Occidental. The system provides real-time mapping, task management, and reporting capabilities for efficient water quality management.</p>
            
            <div class="row">
                <div class="col-md-4">
                    <div class="component-card text-center">
                        <i class="bi bi-geo-alt component-icon"></i>
                        <h5>Geographic Management</h5>
                        <p>Manage inspections and tasks based on specific locations within Bago City</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="component-card text-center">
                        <i class="bi bi-people component-icon"></i>
                        <h5>Field Worker Management</h5>
                        <p>Assign and track field workers for sanitation inspections and tasks</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="component-card text-center">
                        <i class="bi bi-clipboard-data component-icon"></i>
                        <h5>Task Management</h5>
                        <p>Create, assign, and track sanitation tasks with detailed reporting</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Technology Stack -->
        <div class="tech-stack">
            <h3><i class="bi bi-layers me-2"></i>Technology Stack</h3>
            <p>Modern, reliable technologies powering the system</p>
            
            <div class="tech-item">
                <i class="bi bi-server me-2"></i>PHP 8.0+
            </div>
            <div class="tech-item">
                <i class="bi bi-database me-2"></i>MySQL 8.0
            </div>
            <div class="tech-item">
                <i class="bi bi-browser-chrome me-2"></i>HTML5 + CSS3
            </div>
            <div class="tech-item">
                <i class="bi bi-code-slash me-2"></i>JavaScript ES6+
            </div>
            <div class="tech-item">
                <i class="bi bi-bootstrap me-2"></i>Bootstrap 5
            </div>
            <div class="tech-item">
                <i class="bi bi-map me-2"></i>Leaflet.js
            </div>
            <div class="tech-item">
                <i class="bi bi-graph-up me-2"></i>Chart.js
            </div>
        </div>

        <!-- System Architecture -->
        <div class="overview-section architecture">
            <h3><i class="bi bi-diagram-3 me-2"></i>System Architecture</h3>
            <p>The system follows a three-tier architecture pattern with clear separation of concerns:</p>
            
            <div class="row">
                <div class="col-md-4">
                    <div class="component-card">
                        <h5><i class="bi bi-window me-2"></i>Presentation Layer</h5>
                        <ul>
                            <li>User Interface (HTML/CSS/JavaScript)</li>
                            <li>Interactive Maps (Leaflet.js)</li>
                            <li>Responsive Design (Bootstrap)</li>
                            <li>Data Visualization (Charts)</li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="component-card">
                        <h5><i class="bi bi-gear me-2"></i>Business Logic Layer</h5>
                        <ul>
                            <li>PHP Application Logic</li>
                            <li>API Endpoints</li>
                            <li>Data Validation</li>
                            <li>Business Rules</li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="component-card">
                        <h5><i class="bi bi-database me-2"></i>Data Layer</h5>
                        <ul>
                            <li>MySQL Database</li>
                            <li>Data Storage</li>
                            <li>Data Retrieval</li>
                            <li>Data Integrity</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Database Schema -->
        <div class="overview-section database">
            <h3><i class="bi bi-table me-2"></i>Database Schema</h3>
            <p>The system uses a relational database with the following core tables:</p>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="component-card">
                        <h6><i class="bi bi-person me-2"></i>Users Table</h6>
                        <ul>
                            <li>id (Primary Key)</li>
                            <li>username, email, password</li>
                            <li>role (admin, field_worker, client)</li>
                            <li>is_active, created_at</li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="component-card">
                        <h6><i class="bi bi-geo-alt me-2"></i>Markers Table</h6>
                        <ul>
                            <li>id (Primary Key)</li>
                            <li>address, details, status</li>
                            <li>lat, lng (coordinates)</li>
                            <li>assigned_worker, start_date, end_date</li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="component-card">
                        <h6><i class="bi bi-clipboard me-2"></i>Sanitation Task Table</h6>
                        <ul>
                            <li>id (Primary Key)</li>
                            <li>task_type, description, priority</li>
                            <li>assigned_to, status</li>
                            <li>created_at, updated_at</li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="component-card">
                        <h6><i class="bi bi-geo me-2"></i>Field Worker Locations</h6>
                        <ul>
                            <li>id (Primary Key)</li>
                            <li>field_worker_id, latitude, longitude</li>
                            <li>status, current_task_id</li>
                            <li>last_updated, created_at</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- API Endpoints -->
        <div class="overview-section api">
            <h3><i class="bi bi-code-slash me-2"></i>API Endpoints</h3>
            <p>RESTful API endpoints for system functionality:</p>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="component-card">
                        <h6><i class="bi bi-geo-alt me-2"></i>Marker Management</h6>
                        <ul>
                            <li><code>GET /get_all_markers.php</code> - Fetch all markers</li>
                            <li><code>GET /get_marker_coordinates.php</code> - Get specific marker coordinates</li>
                            <li><code>POST /add_marker_action.php</code> - Create new marker</li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="component-card">
                        <h6><i class="bi bi-people me-2"></i>Field Worker Management</h6>
                        <ul>
                            <li><code>GET /get_field_worker_locations.php</code> - Get worker locations</li>
                            <li><code>POST /update_field_worker_location.php</code> - Update worker location</li>
                            <li><code>GET /get_field_worker_tasks.php</code> - Get worker tasks</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- User Roles and Permissions -->
        <div class="overview-section">
            <h3><i class="bi bi-shield-lock me-2"></i>User Roles and Permissions</h3>
            <p>The system implements role-based access control with three main user types:</p>
            
            <div class="row">
                <div class="col-md-4">
                    <div class="component-card">
                        <h6><i class="bi bi-person-badge me-2"></i>Administrator</h6>
                        <ul>
                            <li>Full system access</li>
                            <li>User management</li>
                            <li>Task assignment</li>
                            <li>System configuration</li>
                            <li>Reports and analytics</li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="component-card">
                        <h6><i class="bi bi-person-workspace me-2"></i>Field Worker</h6>
                        <ul>
                            <li>View assigned tasks</li>
                            <li>Update task status</li>
                            <li>Location tracking</li>
                            <li>Task completion</li>
                            <li>Basic reporting</li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="component-card">
                        <h6><i class="bi bi-person me-2"></i>Client</h6>
                        <ul>
                            <li>View public information</li>
                            <li>Submit concerns</li>
                            <li>Track request status</li>
                            <li>Basic notifications</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- System Flow -->
        <div class="overview-section">
            <h3><i class="bi bi-arrow-repeat me-2"></i>System Workflow</h3>
            <p>Typical workflow for managing sanitation tasks:</p>
            
            <div class="flow-diagram">
                <div class="flow-step">
                    <i class="bi bi-plus-circle"></i>
                    <p>Create Task</p>
                </div>
                <div class="flow-arrow">→</div>
                <div class="flow-step">
                    <i class="bi bi-person-check"></i>
                    <p>Assign Worker</p>
                </div>
                <div class="flow-arrow">→</div>
                <div class="flow-step">
                    <i class="bi bi-geo-alt"></i>
                    <p>Set Location</p>
                </div>
                <div class="flow-arrow">→</div>
                <div class="flow-step">
                    <i class="bi bi-play-circle"></i>
                    <p>Start Task</p>
                </div>
                <div class="flow-arrow">→</div>
                <div class="flow-step">
                    <i class="bi bi-check-circle"></i>
                    <p>Complete Task</p>
                </div>
            </div>
        </div>

        <!-- Key Features -->
        <div class="overview-section">
            <h3><i class="bi bi-star me-2"></i>Key Features</h3>
            <p>Core functionality that makes the system powerful and user-friendly:</p>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="component-card">
                        <h6><i class="bi bi-map me-2"></i>Interactive Mapping</h6>
                        <ul>
                            <li>Real-time map display with Leaflet.js</li>
                            <li>Marker clustering for better performance</li>
                            <li>Satellite and standard map views</li>
                            <li>Accurate Bago City coordinates</li>
                            <li>Field worker location tracking</li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="component-card">
                        <h6><i class="bi bi-clipboard-data me-2"></i>Task Management</h6>
                        <ul>
                            <li>Create and assign sanitation tasks</li>
                            <li>Real-time status updates</li>
                            <li>Priority-based task scheduling</li>
                            <li>Progress tracking and reporting</li>
                            <li>Automated notifications</li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="component-card">
                        <h6><i class="bi bi-people me-2"></i>Field Worker Management</h6>
                        <ul>
                            <li>Role-based user management</li>
                            <li>Location tracking and updates</li>
                            <li>Task assignment and monitoring</li>
                            <li>Performance analytics</li>
                            <li>Communication tools</li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="component-card">
                        <h6><i class="bi bi-graph-up me-2"></i>Reporting & Analytics</h6>
                        <ul>
                            <li>Real-time dashboard</li>
                            <li>Task completion statistics</li>
                            <li>Field worker performance metrics</li>
                            <li>Geographic distribution reports</li>
                            <li>Export capabilities</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Security Features -->
        <div class="overview-section security">
            <h3><i class="bi bi-shield-check me-2"></i>Security Features</h3>
            <p>Multiple layers of security to protect system integrity:</p>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="component-card">
                        <h6><i class="bi bi-lock me-2"></i>Authentication & Authorization</h6>
                        <ul>
                            <li>Secure password hashing (PHP password_hash)</li>
                            <li>Session-based authentication</li>
                            <li>Role-based access control</li>
                            <li>CSRF protection</li>
                            <li>Input validation and sanitization</li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="component-card">
                        <h6><i class="bi bi-shield me-2"></i>Data Protection</h6>
                        <ul>
                            <li>Prepared SQL statements</li>
                            <li>XSS protection</li>
                            <li>Data encryption for sensitive information</li>
                            <li>Regular security audits</li>
                            <li>Secure API endpoints</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- System Requirements -->
        <div class="overview-section">
            <h3><i class="bi bi-list-check me-2"></i>System Requirements</h3>
            <p>Minimum requirements for running the system:</p>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="component-card">
                        <h6><i class="bi bi-server me-2"></i>Server Requirements</h6>
                        <ul>
                            <li>PHP 8.0 or higher</li>
                            <li>MySQL 8.0 or higher</li>
                            <li>Apache/Nginx web server</li>
                            <li>Minimum 2GB RAM</li>
                            <li>10GB available disk space</li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="component-card">
                        <h6><i class="bi bi-laptop me-2"></i>Client Requirements</h6>
                        <ul>
                            <li>Modern web browser (Chrome, Firefox, Safari, Edge)</li>
                            <li>JavaScript enabled</li>
                            <li>Internet connection for map tiles</li>
                            <li>Minimum 1024x768 resolution</li>
                            <li>GPS capability for field workers</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="overview-section">
            <h3><i class="bi bi-lightning me-2"></i>Quick Actions</h3>
            <p>Access key system components and tools:</p>
            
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
                    <a href="map.php" class="btn btn-info w-100">
                        <i class="bi bi-map me-2"></i>Interactive Map
                    </a>
                </div>
                <div class="col-md-3 mb-3">
                    <a href="dashboard.php" class="btn btn-warning w-100">
                        <i class="bi bi-gear me-2"></i>Admin Panel
                    </a>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-3 mb-3">
                    <a href="system_maintenance_guide.php" class="btn btn-secondary w-100">
                        <i class="bi bi-book me-2"></i>Maintenance Guide
                    </a>
                </div>
                <div class="col-md-3 mb-3">
                    <a href="fix_system_issues.php" class="btn btn-danger w-100">
                        <i class="bi bi-wrench me-2"></i>Fix Issues
                    </a>
                </div>
                <div class="col-md-3 mb-3">
                    <a href="test_coordinates.php" class="btn btn-info w-100">
                        <i class="bi bi-gear me-2"></i>Test System
                    </a>
                </div>
                <div class="col-md-3 mb-3">
                    <a href="marker_coordinate_fix_summary.php" class="btn btn-warning w-100">
                        <i class="bi bi-geo-alt me-2"></i>Coordinate Guide
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
