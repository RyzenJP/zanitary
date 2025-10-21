# Concern System Integration Guide

This guide shows how to integrate the concern system into your existing pages without breaking the UI or existing functionality.

## Quick Integration Steps

### 1. Include the Concern Modals

Add this line to any page where you want the concern functionality:

```php
<?php include 'modals/concern_modals.php'; ?>
```

### 2. Add Submit Concern Button

Add this button anywhere in your existing UI:

```html
<button type="button" class="btn btn-primary" onclick="submitConcern()">
    <i class="bi bi-exclamation-triangle"></i> Submit Concern
</button>
```

### 3. Add View Concern Button

For admin pages, add this button to view concern details:

```html
<button type="button" class="btn btn-sm btn-outline-primary" onclick="viewConcern(concernId)">
    <i class="bi bi-eye"></i> View
</button>
```

### 4. Add Update Status Button (Admin Only)

For admin pages, add this button to update concern status:

```html
<button type="button" class="btn btn-sm btn-outline-success" onclick="updateConcernStatus(concernId, currentStatus)">
    <i class="bi bi-pencil"></i> Update
</button>
```

## Complete Flow Implementation

### Client Side Integration

Add this to your client dashboard or any client page:

```php
<?php
// Generate CSRF token if not exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<!-- Add this button where you want the submit concern functionality -->
<button type="button" class="btn btn-primary" onclick="submitConcern()">
    <i class="bi bi-exclamation-triangle"></i> Submit Concern
</button>

<!-- Include the modals at the bottom of your page -->
<?php include 'modals/concern_modals.php'; ?>
```

### Admin Side Integration

Add this to your admin dashboard or concern management page:

```php
<?php
// Generate CSRF token if not exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get concerns for display
$concerns_query = "SELECT cc.*, c.name as client_name, c.email as client_email, 
                          l.location_name, DATE_FORMAT(cc.created_at, '%M %d, %Y %h:%i %p') as formatted_created
                   FROM client_concerns cc
                   LEFT JOIN clients c ON cc.client_id = c.client_id
                   LEFT JOIN location l ON cc.location_id = l.location_id
                   ORDER BY cc.created_at DESC";
$concerns = $conn->query($concerns_query);
?>

<!-- Display concerns in your existing table structure -->
<?php while ($concern = $concerns->fetch_assoc()): ?>
    <tr>
        <td><?= htmlspecialchars($concern['client_name']) ?></td>
        <td><?= htmlspecialchars($concern['concern_type']) ?></td>
        <td><?= htmlspecialchars(substr($concern['description'], 0, 100)) ?>...</td>
        <td>
            <span class="badge bg-<?= $concern['urgency'] === 'Critical' ? 'danger' : ($concern['urgency'] === 'High' ? 'warning' : 'info') ?>">
                <?= $concern['urgency'] ?>
            </span>
        </td>
        <td>
            <span class="badge bg-<?= $concern['status'] === 'pending' ? 'warning' : ($concern['status'] === 'resolved' ? 'success' : 'info') ?>">
                <?= ucfirst($concern['status']) ?>
            </span>
        </td>
        <td><?= $concern['formatted_created'] ?></td>
        <td>
            <button type="button" class="btn btn-sm btn-outline-primary" onclick="viewConcern(<?= $concern['id'] ?>)">
                <i class="bi bi-eye"></i>
            </button>
            <button type="button" class="btn btn-sm btn-outline-success" onclick="updateConcernStatus(<?= $concern['id'] ?>, '<?= $concern['status'] ?>')">
                <i class="bi bi-pencil"></i>
            </button>
        </td>
    </tr>
<?php endwhile; ?>

<!-- Include the modals at the bottom of your page -->
<?php include 'modals/concern_modals.php'; ?>
```

## Database Setup

Run the setup script once to create necessary tables:

```bash
# Visit this URL in your browser
http://your-domain.com/setup_concern_system.php
```

## Required Files

Make sure these files exist in your project:

- `modals/concern_modals.php` - Modal dialogs and JavaScript
- `concern_handler.php` - Handles concern submission
- `update_concern.php` - Handles status updates
- `get_concern_details.php` - Returns concern details
- `get_notifications.php` - Returns notifications
- `mark_notifications_read.php` - Marks notifications as read

## Notification Integration

To show concern notifications, add this to your navigation:

```php
<?php
// Get unread concern count for admin
if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    $unread_query = "SELECT COUNT(*) as count FROM notifications WHERE type = 'concern' AND is_read = 0";
    $unread_result = $conn->query($unread_query);
    $unread_count = $unread_result->fetch_assoc()['count'];
}
?>

<!-- Add notification badge to your navigation -->
<a href="#" class="nav-link">
    <i class="bi bi-bell"></i> Notifications
    <?php if ($unread_count > 0): ?>
        <span class="badge bg-danger"><?= $unread_count ?></span>
    <?php endif; ?>
</a>
```

## Example Integration in Existing Dashboard

Here's how to add concern functionality to an existing dashboard:

```php
<!-- Add this section to your existing dashboard -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title">
            <i class="bi bi-exclamation-triangle"></i> Concerns
        </h5>
    </div>
    <div class="card-body">
        <button type="button" class="btn btn-primary mb-3" onclick="submitConcern()">
            <i class="bi bi-plus-circle"></i> Submit New Concern
        </button>
        
        <!-- Your existing concern table or list goes here -->
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Description</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Concern rows will be populated here -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Include modals at the bottom -->
<?php include 'modals/concern_modals.php'; ?>
```

## Troubleshooting

### Common Issues:

1. **Modals not showing**: Make sure Bootstrap CSS and JS are included
2. **CSRF errors**: Ensure `$_SESSION['csrf_token']` is set
3. **File upload fails**: Check `uploads/concerns/` directory permissions
4. **Database errors**: Run the setup script to create tables

### Debug Mode:

Add this to see errors:

```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

## Security Notes

- CSRF protection is included in all forms
- File uploads are validated for type and size
- SQL injection protection with prepared statements
- XSS protection with htmlspecialchars()

## Customization

You can customize the concern types, urgency levels, and status options by editing the dropdown options in `modals/concern_modals.php`.

---

**That's it!** The concern system is now integrated and follows the complete flow:
1. Client submits concern → 2. Admin gets notified → 3. Admin reviews and responds → 4. Client gets updated → 5. Concern is resolved
