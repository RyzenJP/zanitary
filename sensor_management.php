<?php
session_start();
if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit();
}

$role = $_SESSION['role'];
$username = $_SESSION['username'];

// Check if user has admin privileges
if ($role !== 'admin' && $role !== 'superadmin') {
    header('Location: dashboard.php');
    exit();
}

include 'db.php';

// Handle device management actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_device') {
        $device_id = trim($_POST['device_id']);
        $device_name = trim($_POST['device_name']);
        $device_type = $_POST['device_type'];
        $location_id = !empty($_POST['location_id']) ? intval($_POST['location_id']) : null;
        
        $sql = "INSERT INTO sensor_devices (device_id, device_name, device_type, location_id) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssi", $device_id, $device_name, $device_type, $location_id);
        
        if ($stmt->execute()) {
            $success_message = "Device added successfully!";
        } else {
            $error_message = "Error adding device: " . $stmt->error;
        }
        $stmt->close();
    }
    
    if ($action === 'update_device') {
        $id = intval($_POST['device_id']);
        $device_name = trim($_POST['device_name']);
        $device_type = $_POST['device_type'];
        $location_id = !empty($_POST['location_id']) ? intval($_POST['location_id']) : null;
        $status = $_POST['status'];
        
        $sql = "UPDATE sensor_devices SET device_name = ?, device_type = ?, location_id = ?, status = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssisi", $device_name, $device_type, $location_id, $status, $id);
        
        if ($stmt->execute()) {
            $success_message = "Device updated successfully!";
        } else {
            $error_message = "Error updating device: " . $stmt->error;
        }
        $stmt->close();
    }
    
    if ($action === 'delete_device') {
        $id = intval($_POST['device_id']);
        
        $sql = "DELETE FROM sensor_devices WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $success_message = "Device deleted successfully!";
        } else {
            $error_message = "Error deleting device: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Get all devices
$devices = [];
try {
    $sql = "SELECT 
        d.*,
        m.address as location_name,
        m.lat,
        m.lng
    FROM sensor_devices d
    LEFT JOIN markers m ON d.location_id = m.id
    ORDER BY d.device_name";
    
    $result = $conn->query($sql);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $devices[] = $row;
        }
    }
} catch (Exception $e) {
    error_log("Error fetching devices: " . $e->getMessage());
}

// Get all locations for dropdown
$locations = [];
try {
    $sql = "SELECT id, address FROM markers ORDER BY address";
    $result = $conn->query($sql);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $locations[] = $row;
        }
    }
} catch (Exception $e) {
    error_log("Error fetching locations: " . $e->getMessage());
}

// Get recent alerts
$alerts = [];
try {
    $sql = "SELECT 
        a.*,
        m.address as location_name
    FROM sensor_alerts a
    LEFT JOIN markers m ON a.location_id = m.id
    ORDER BY a.created_at DESC
    LIMIT 20";
    
    $result = $conn->query($sql);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $alerts[] = $row;
        }
    }
} catch (Exception $e) {
    error_log("Error fetching alerts: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sensor Management - Sanitary System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .device-card {
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .device-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .status-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 8px;
        }
        
        .status-active { background-color: #28a745; }
        .status-inactive { background-color: #dc3545; }
        .status-maintenance { background-color: #ffc107; }
        
        .alert-item {
            border-left: 4px solid #dc3545;
            background: #fff5f5;
            margin-bottom: 10px;
            padding: 15px;
            border-radius: 0 8px 8px 0;
        }
        
        .alert-warning {
            border-left-color: #ffc107;
            background: #fffbf0;
        }
        
        .alert-info {
            border-left-color: #17a2b8;
            background: #f0f9ff;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-12">
                <h2><i class="bi bi-cpu"></i> Sensor Device Management</h2>
                <p class="text-muted">Manage water quality sensors and monitor their status</p>
            </div>
        </div>
        
        <?php if (isset($success_message)): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle me-2"></i><?= $success_message ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle me-2"></i><?= $error_message ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <!-- Add Device Button -->
        <div class="row mb-4">
            <div class="col-12">
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addDeviceModal">
                    <i class="bi bi-plus-circle me-2"></i>Add New Device
                </button>
            </div>
        </div>
        
        <!-- Devices Grid -->
        <div class="row">
            <?php foreach ($devices as $device): ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card device-card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h6 class="mb-0">
                                <i class="bi bi-cpu me-2"></i><?= htmlspecialchars($device['device_name']) ?>
                            </h6>
                            <span class="badge bg-<?= $device['status'] === 'active' ? 'success' : ($device['status'] === 'inactive' ? 'danger' : 'warning') ?>">
                                <?= ucfirst($device['status']) ?>
                            </span>
                        </div>
                        <div class="card-body">
                            <div class="mb-2">
                                <strong>Device ID:</strong> <?= htmlspecialchars($device['device_id']) ?>
                            </div>
                            <div class="mb-2">
                                <strong>Type:</strong> 
                                <span class="badge bg-info"><?= ucfirst($device['device_type']) ?></span>
                            </div>
                            <div class="mb-2">
                                <strong>Location:</strong> 
                                <?= $device['location_name'] ? htmlspecialchars($device['location_name']) : 'Not assigned' ?>
                            </div>
                            <div class="mb-2">
                                <strong>Last Seen:</strong> 
                                <?= $device['last_seen'] ? date('M j, Y H:i', strtotime($device['last_seen'])) : 'Never' ?>
                            </div>
                            <div class="d-flex gap-2 mt-3">
                                <button class="btn btn-sm btn-outline-primary" onclick="editDevice(<?= $device['id'] ?>)">
                                    <i class="bi bi-pencil"></i> Edit
                                </button>
                                <button class="btn btn-sm btn-outline-danger" onclick="deleteDevice(<?= $device['id'] ?>)">
                                    <i class="bi bi-trash"></i> Delete
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Recent Alerts -->
        <div class="row mt-5">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-exclamation-triangle"></i> Recent Alerts</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($alerts)): ?>
                            <?php foreach ($alerts as $alert): ?>
                                <div class="alert-item alert-<?= $alert['alert_level'] === 'critical' ? 'danger' : ($alert['alert_level'] === 'warning' ? 'warning' : 'info') ?>">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <strong><?= ucfirst(str_replace('_', ' ', $alert['alert_type'])) ?></strong>
                                            <br>
                                            <?= htmlspecialchars($alert['message']) ?>
                                            <br>
                                            <small class="text-muted">
                                                Device: <?= htmlspecialchars($alert['device_id']) ?> | 
                                                Location: <?= htmlspecialchars($alert['location_name'] ?: 'Unknown') ?> | 
                                                <?= date('M j, Y H:i', strtotime($alert['created_at'])) ?>
                                            </small>
                                        </div>
                                        <?php if (!$alert['is_resolved']): ?>
                                            <button class="btn btn-sm btn-outline-success" onclick="resolveAlert(<?= $alert['id'] ?>)">
                                                <i class="bi bi-check"></i> Resolve
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center py-4 text-muted">
                                <i class="bi bi-inbox display-4 d-block mb-2"></i>
                                No alerts found
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Device Modal -->
    <div class="modal fade" id="addDeviceModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Sensor Device</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_device">
                        
                        <div class="mb-3">
                            <label for="device_id" class="form-label">Device ID *</label>
                            <input type="text" class="form-control" id="device_id" name="device_id" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="device_name" class="form-label">Device Name *</label>
                            <input type="text" class="form-control" id="device_name" name="device_name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="device_type" class="form-label">Device Type *</label>
                            <select class="form-select" id="device_type" name="device_type" required>
                                <option value="combined">Combined (TDS + Turbidity)</option>
                                <option value="tds">TDS Only</option>
                                <option value="turbidity">Turbidity Only</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="location_id" class="form-label">Location (Optional)</label>
                            <select class="form-select" id="location_id" name="location_id">
                                <option value="">Select Location</option>
                                <?php foreach ($locations as $location): ?>
                                    <option value="<?= $location['id'] ?>"><?= htmlspecialchars($location['address']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Device</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Device Modal -->
    <div class="modal fade" id="editDeviceModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Sensor Device</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="editDeviceForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update_device">
                        <input type="hidden" name="device_id" id="edit_device_id">
                        
                        <div class="mb-3">
                            <label for="edit_device_name" class="form-label">Device Name *</label>
                            <input type="text" class="form-control" id="edit_device_name" name="device_name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_device_type" class="form-label">Device Type *</label>
                            <select class="form-select" id="edit_device_type" name="device_type" required>
                                <option value="combined">Combined (TDS + Turbidity)</option>
                                <option value="tds">TDS Only</option>
                                <option value="turbidity">Turbidity Only</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_location_id" class="form-label">Location</label>
                            <select class="form-select" id="edit_location_id" name="location_id">
                                <option value="">Select Location</option>
                                <?php foreach ($locations as $location): ?>
                                    <option value="<?= $location['id'] ?>"><?= htmlspecialchars($location['address']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_status" class="form-label">Status *</label>
                            <select class="form-select" id="edit_status" name="status" required>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="maintenance">Maintenance</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Device</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editDevice(deviceId) {
            // This would typically fetch device data via AJAX
            // For now, we'll just show the modal
            const modal = new bootstrap.Modal(document.getElementById('editDeviceModal'));
            modal.show();
        }

        function deleteDevice(deviceId) {
            if (confirm('Are you sure you want to delete this device?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_device">
                    <input type="hidden" name="device_id" value="${deviceId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        function resolveAlert(alertId) {
            fetch('api/resolve_alert.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ alert_id: alertId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Error resolving alert: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error resolving alert:', error);
                alert('Error resolving alert');
            });
        }
    </script>
</body>
</html>

