<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    echo "Access denied. Admins only. <a href='login.php'>Login here</a>";
    exit();
}

$serviceRequests = $conn->query("SELECT sr.*, c.name AS client_name, l.location_name, fw.username AS assigned_worker, fw.field_worker_id
  FROM service_requests sr 
  JOIN clients c ON sr.client_id = c.client_id 
  LEFT JOIN location l ON sr.location_id = l.location_id 
  LEFT JOIN service_assignments sa ON sr.request_id = sa.request_id 
  LEFT JOIN field_worker fw ON sa.worker_id = fw.field_worker_id 
  ORDER BY sr.created_at DESC")->fetch_all(MYSQLI_ASSOC);
$fieldWorkers = $conn->query("SELECT field_worker_id, username FROM field_worker ORDER BY username")->fetch_all(MYSQLI_ASSOC);
?>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table id="requestsTable" class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Client</th>
                        <th>Service</th>
                        <th>Location</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($serviceRequests as $item): ?>
                        <tr>
                            <td><?= $item['request_id'] ?></td>
                            <td><?= htmlspecialchars($item['client_name']) ?></td>
                            <td><?= htmlspecialchars($item['service_type']) ?></td>
                            <td><?= htmlspecialchars($item['location_name']) ?></td>
                            <td><?= date('M d, Y', strtotime($item['preferred_date'])) ?></td>
                            <td>
                                <span class="status-badge status-<?= str_replace(' ', '_', strtolower($item['status'])) ?>">
                                    <?= ucfirst($item['status']) ?>
                                </span>
                            </td>
                            <td>
                                <button class="btn btn-action btn-primary" data-bs-toggle="modal" data-bs-target="#editRequestModal"
                                    data-id="<?= $item['request_id'] ?>"
                                    data-status="<?= $item['status'] ?>"
                                    data-worker-id="<?= $item['field_worker_id'] ?? '' ?>"
                                    data-description="<?= htmlspecialchars($item['description']) ?>"
                                    data-urgency="<?= htmlspecialchars($item['urgency_level']) ?>"
                                    data-contact="<?= htmlspecialchars($item['contact_number']) ?>"
                                    data-pref-date="<?= htmlspecialchars($item['preferred_date']) ?>"
                                    data-pref-time="<?= htmlspecialchars($item['preferred_time']) ?>">
                                    <i class="bi bi-pencil-square"></i> Manage
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>