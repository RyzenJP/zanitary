<?php
session_start();
require_once 'db.php';

// Check if admin is logged in
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    die("Unauthorized access");
}

$clientConcerns = $conn->query("SELECT c.*, cl.name AS client_name, l.location_name 
                              FROM client_concerns c
                              JOIN clients cl ON c.client_id = cl.client_id
                              JOIN location l ON c.location_id = l.location_id
                              ORDER BY c.created_at DESC");

if ($clientConcerns && $clientConcerns->num_rows > 0): 
    while ($concern = $clientConcerns->fetch_assoc()): ?>
        <tr>
            <td data-label="Client"><?= htmlspecialchars($concern['client_name']) ?></td>
            <td data-label="Location"><?= htmlspecialchars($concern['location_name']) ?></td>
            <td data-label="Type"><?= htmlspecialchars($concern['concern_type']) ?></td>
            <td data-label="Description">
                <div class="description-truncate" style="max-width: 200px;">
                    <?= htmlspecialchars($concern['description']) ?>
                </div>
                <?php if (strlen($concern['description']) > 100): ?>
                    <button class="btn btn-sm btn-link p-0 view-more-btn" onclick="toggleDescription(this)">View More</button>
                <?php endif; ?>
            </td>
            <td data-label="Urgency">
                <span class="badge <?= $concern['urgency'] == 'Critical' ? 'bg-danger' : ($concern['urgency'] == 'High' ? 'bg-warning' : ($concern['urgency'] == 'Medium' ? 'bg-info' : 'bg-secondary')) ?>">
                    <?= $concern['urgency'] ?>
                </span>
            </td>
            <td data-label="Status">
                <span class="badge <?= $concern['status'] == 'pending' ? 'bg-warning' : ($concern['status'] == 'in_progress' ? 'bg-info' : ($concern['status'] == 'resolved' ? 'bg-success' : 'bg-secondary')) ?>">
                    <?= ucfirst(str_replace('_', ' ', $concern['status'])) ?>
                </span>
            </td>
            <td data-label="Submitted">
                <?= date('M d, Y h:i A', strtotime($concern['created_at'])) ?>
            </td>
            <td data-label="Actions">
                <div class="action-buttons">
                    <button class="btn btn-sm btn-warning btn-action manage-concern-btn" 
                            data-id="<?= $concern['id'] ?>"
                            data-client="<?= htmlspecialchars($concern['client_name']) ?>"
                            data-type="<?= htmlspecialchars($concern['concern_type']) ?>">
                        <i class="bi bi-gear"></i> Manage
                    </button>
                    <?php if (!empty($concern['photo'])): ?>
                        <button class="btn btn-sm btn-outline-secondary btn-action view-photo-btn" 
                                data-photo="<?= htmlspecialchars($concern['photo']) ?>" 
                                data-title="<?= htmlspecialchars($concern['concern_type']) ?>"
                                data-description="<?= htmlspecialchars($concern['description']) ?>"
                                data-date="<?= date('M d, Y h:i A', strtotime($concern['created_at'])) ?>">
                            <i class="bi bi-image"></i> Photo
                        </button>
                    <?php endif; ?>
                </div>
            </td>
        </tr>
    <?php endwhile;
else: ?>
    <tr>
        <td colspan="8">
            <div class="empty-state">
                <i class="bi bi-check-circle"></i>
                <h5>No client concerns</h5>
                <p>No concerns have been reported by clients</p>
                <button class="btn btn-warning mt-3" data-bs-toggle="modal" data-bs-target="#concernModal">
                    <i class="bi bi-plus"></i> Report New Concern
                </button>
            </div>
        </td>
    </tr>
<?php endif; ?>