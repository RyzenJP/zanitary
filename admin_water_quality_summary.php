<?php
session_start();

// Admin Only Access
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

include 'db.php';

$admin_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Get filter parameters
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$status_filter = $_GET['status'] ?? '';

// Build query for verified water quality data
$query = "
    SELECT 
        wq.*,
        c.name as client_name,
        c.contact_number,
        fw.username as field_worker_name
    FROM water_quality wq
    LEFT JOIN clients c ON wq.client_id = c.client_id
    LEFT JOIN users fw ON wq.field_worker_id = fw.id
    WHERE wq.verified_by IS NOT NULL
";

if ($date_from) {
    $query .= " AND DATE(wq.recorded_at) >= '" . $conn->real_escape_string($date_from) . "'";
}
if ($date_to) {
    $query .= " AND DATE(wq.recorded_at) <= '" . $conn->real_escape_string($date_to) . "'";
}
if ($status_filter) {
    $query .= " AND wq.status = '" . $conn->real_escape_string($status_filter) . "'";
}

$query .= " ORDER BY wq.recorded_at DESC LIMIT 100";

$results = $conn->query($query)->fetch_all(MYSQLI_ASSOC);

// Statistics
$stats_query = "
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'Safe' THEN 1 ELSE 0 END) as safe_count,
        SUM(CASE WHEN status = 'Unsafe' THEN 1 ELSE 0 END) as unsafe_count,
        AVG(tds_value) as avg_tds,
        AVG(turbidity_value) as avg_turbidity
    FROM water_quality
    WHERE verified_by IS NOT NULL
";
$stats = $conn->query($stats_query)->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Water Quality Reports | Admin</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        :root {
            --primary-color: #3b82f6;
            --success-color: #10b981;
            --danger-color: #ef4444;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: #f8fafc;
            padding-top: 76px;
        }
        
        .navbar {
            background: linear-gradient(135deg, var(--primary-color) 0%, #2563eb 100%);
        }
        
        .sidebar {
            width: 260px;
            background: white;
            border-right: 1px solid #e2e8f0;
            height: calc(100vh - 76px);
            position: fixed;
            top: 76px;
            left: 0;
            overflow-y: auto;
        }
        
        .sidebar-link {
            display: flex;
            align-items: center;
            padding: 0.75rem 1rem;
            color: #475569;
            text-decoration: none;
            border-radius: 8px;
            margin: 0.25rem 0.5rem;
        }
        
        .sidebar-link:hover,
        .sidebar-link.active {
            background-color: var(--primary-color);
            color: white;
        }
        
        .main-content {
            margin-left: 260px;
            padding: 2rem;
        }
        
        .readonly-badge {
            background: #fbbf24;
            color: white;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .stats-card {
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand text-white fw-bold" href="dashboard.php">
                <i class="bi bi-shield-check"></i> Admin Dashboard
            </a>
            <div class="navbar-nav ms-auto">
                <span class="text-white me-3">Welcome, <?= htmlspecialchars($username) ?></span>
                <a href="logout.php" class="btn btn-outline-light btn-sm">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <!-- Sidebar -->
    <div class="sidebar">
        <ul class="list-unstyled p-3">
            <li><a href="dashboard.php" class="sidebar-link">
                <i class="bi bi-speedometer2"></i><span>Dashboard</span></a></li>
            <li><a href="map.php" class="sidebar-link">
                <i class="bi bi-map"></i><span>Map View</span></a></li>
            <li><a href="admin_water_quality_summary.php" class="sidebar-link active">
                <i class="bi bi-droplet"></i><span>Water Quality Reports</span></a></li>
            <li><a href="client.php" class="sidebar-link">
                <i class="bi bi-people"></i><span>Clients</span></a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1><i class="fas fa-water text-primary"></i> Water Quality Reports</h1>
            <span class="readonly-badge"><i class="fas fa-lock"></i> READ-ONLY</span>
        </div>

        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i> 
            <strong>Note:</strong> This is a read-only view of verified water quality data submitted by field workers. 
            Sensor management and data submission are handled by field workers only.
        </div>

        <!-- Statistics -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card stats-card bg-primary text-white">
                    <div class="card-body">
                        <h6 class="opacity-75">Total Reports</h6>
                        <h2><?= $stats['total'] ?? 0 ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card bg-success text-white">
                    <div class="card-body">
                        <h6 class="opacity-75">Safe Results</h6>
                        <h2><?= $stats['safe_count'] ?? 0 ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card bg-danger text-white">
                    <div class="card-body">
                        <h6 class="opacity-75">Unsafe Results</h6>
                        <h2><?= $stats['unsafe_count'] ?? 0 ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card bg-info text-white">
                    <div class="card-body">
                        <h6 class="opacity-75">Avg TDS</h6>
                        <h2><?= $stats['avg_tds'] ? number_format($stats['avg_tds'], 1) : '0' ?> ppm</h2>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">From Date</label>
                        <input type="date" name="date_from" class="form-control" value="<?= htmlspecialchars($date_from) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">To Date</label>
                        <input type="date" name="date_to" class="form-control" value="<?= htmlspecialchars($date_to) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="">All</option>
                            <option value="Safe" <?= $status_filter === 'Safe' ? 'selected' : '' ?>>Safe</option>
                            <option value="Unsafe" <?= $status_filter === 'Unsafe' ? 'selected' : '' ?>>Unsafe</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary me-2">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                        <a href="admin_water_quality_summary.php" class="btn btn-outline-secondary">
                            <i class="fas fa-redo"></i> Reset
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Data Table -->
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="fas fa-table"></i> Verified Water Quality Data</h5>
            </div>
            <div class="card-body">
                <?php if (empty($results)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                        <p class="text-muted">No verified water quality data found</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Date & Time</th>
                                    <th>Field Worker</th>
                                    <th>Client</th>
                                    <th>Location</th>
                                    <th>TDS (ppm)</th>
                                    <th>Turbidity (NTU)</th>
                                    <th>pH</th>
                                    <th>Temp (°C)</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($results as $row): ?>
                                    <tr>
                                        <td><?= date('M d, Y H:i', strtotime($row['recorded_at'])) ?></td>
                                        <td><?= htmlspecialchars($row['field_worker_name'] ?? 'N/A') ?></td>
                                        <td><?= htmlspecialchars($row['client_name'] ?? 'N/A') ?></td>
                                        <td><?= htmlspecialchars($row['location']) ?></td>
                                        <td><?= number_format($row['tds_value'], 2) ?></td>
                                        <td><?= number_format($row['turbidity_value'], 2) ?></td>
                                        <td><?= number_format($row['ph_value'], 2) ?></td>
                                        <td><?= $row['temperature'] ? number_format($row['temperature'], 1) : 'N/A' ?></td>
                                        <td>
                                            <span class="badge bg-<?= $row['status'] === 'Safe' ? 'success' : 'danger' ?>">
                                                <?= $row['status'] ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Export Button -->
        <div class="mt-3">
            <button class="btn btn-success" onclick="exportToCSV()">
                <i class="fas fa-file-excel"></i> Export to CSV
            </button>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function exportToCSV() {
            const table = document.querySelector('table');
            let csv = [];
            const rows = table.querySelectorAll('tr');
            
            rows.forEach(row => {
                const cells = row.querySelectorAll('th, td');
                const rowData = Array.from(cells).map(cell => cell.textContent.trim());
                csv.push(rowData.join(','));
            });
            
            const csvContent = csv.join('\n');
            const blob = new Blob([csvContent], { type: 'text/csv' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'water_quality_report_' + new Date().toISOString().split('T')[0] + '.csv';
            a.click();
        }
    </script>
</body>
</html>








