<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    echo "Access denied. Admins only. <a href='login.php'>Login here</a>";
    exit();
}

$clientConcerns = $conn->query("SELECT c.*, cl.name AS client_name, l.location_name FROM client_concerns c JOIN clients cl ON c.client_id = cl.client_id JOIN location l ON c.location_id = l.location_id ORDER BY c.created_at DESC")->fetch_all(MYSQLI_ASSOC);
?>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table id="concernsTable" class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Client</th>
                        <th>Location</th>
                        <th>Subject</th>
                        <th>Submitted</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($clientConcerns as $item): ?>
                        <tr>
                            <td><?= $item['id'] ?></td>
                            <td><?= htmlspecialchars($item['client_name']) ?></td>
                            <td><?= htmlspecialchars($item['location_name']) ?></td>
                            <td><?= htmlspecialchars($item['subject']) ?></td>
                            <td><?= date('M d, Y', strtotime($item['created_at'])) ?></td>
                            <td>
                                <span class="status-badge status-<?= str_replace(' ', '_', strtolower($item['status'])) ?>">
                                    <?= ucfirst($item['status']) ?>
                                </span>
                            </td>
                            <td>
                                <button class="btn btn-action btn-primary" data-bs-toggle="modal" data-bs-target="#editConcernModal"
                                    data-id="<?= $item['id'] ?>"
                                    data-status="<?= $item['status'] ?>"
                                    data-resolution="<?= htmlspecialchars($item['resolution_notes'] ?? '') ?>"
                                    data-notes="<?= htmlspecialchars($item['admin_notes'] ?? '') ?>"
                                    data-description="<?= htmlspecialchars($item['description']) ?>"
                                    data-subject="<?= htmlspecialchars($item['subject']) ?>">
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