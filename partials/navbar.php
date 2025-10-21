<?php
// Default profile picture
$profilePic = 'assets/images/faces/default.jpg';

// Check if user uploaded a profile picture
if (!empty($_SESSION['profile_picture'])) {
    $path = 'uploads/' . $_SESSION['profile_picture'];
    if (file_exists($path)) {
        $profilePic = $path;
    }
}

// Fetch notifications from database
$notifications = [];
$notificationCount = 0;

if (isset($_SESSION['user_id'])) {
    require_once 'db_conn.php'; // Use your existing connection

    // Get unread count
    $countQuery = "SELECT COUNT(*) AS count FROM notifications WHERE is_read = 0 AND user_id = ?";
    $stmt = $conn->prepare($countQuery);
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $notificationCount = $result->fetch_assoc()['count'];

    // Get latest notifications
    $notifQuery = "SELECT id, title, message, icon, bg_color, created_at, link 
                   FROM notifications 
                   WHERE user_id = ? 
                   ORDER BY is_read ASC, created_at DESC 
                   LIMIT 5";
    $stmt = $conn->prepare($notifQuery);
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $notifications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
?>
<style>
/* Enhanced Navbar Styles */
.navbar {
  background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
  box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
  border-bottom: 1px solid #e2e8f0;
  padding: 0.75rem 1.5rem;
  position: fixed;
  top: 0;
  right: 0;
  left: 0;
  z-index: 1030;
  transition: all 0.3s ease;
}

.navbar-brand-wrapper {
  display: flex;
  align-items: center;
  justify-content: flex-start;
  min-width: 200px;
}

.navbar-brand {
  color: #1e293b !important;
  text-decoration: none;
  font-weight: 700;
  font-size: 1.25rem;
  display: flex;
  align-items: center;
  transition: all 0.3s ease;
}

.navbar-brand:hover {
  color: #3b82f6 !important;
  transform: translateY(-1px);
}

.navbar-brand p {
  margin: 0;
  background: linear-gradient(135deg, #3b82f6, #1d4ed8);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}

.navbar-menu-wrapper {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex: 1;
  margin-left: 2rem;
}

.navbar-toggler {
  border: none;
  background: transparent;
  color: #64748b;
  font-size: 1.25rem;
  padding: 0.5rem;
  border-radius: 0.5rem;
  transition: all 0.3s ease;
}

.navbar-toggler:hover {
  background: rgba(59, 130, 246, 0.1);
  color: #3b82f6;
}

.navbar-nav {
  display: flex;
  align-items: center;
  gap: 1rem;
  margin: 0;
  padding: 0;
  list-style: none;
}

.nav-item {
  position: relative;
}

.nav-link {
  color: #64748b !important;
  text-decoration: none;
  padding: 0.75rem 1rem;
  border-radius: 0.5rem;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  position: relative;
}

.nav-link:hover {
  color: #3b82f6 !important;
  background: rgba(59, 130, 246, 0.1);
  transform: translateY(-1px);
}

/* Enhanced Search Box */
.search-box {
  position: relative;
  display: flex;
  align-items: center;
  background: #f8fafc;
  border: 2px solid #e2e8f0;
  border-radius: 2rem;
  padding: 0.5rem 1rem;
  transition: all 0.3s ease;
  min-width: 300px;
}

.search-box:focus-within {
  border-color: #3b82f6;
  box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
  background: white;
}

.search-txt {
  border: none;
  background: transparent;
  outline: none;
  padding: 0.5rem;
  width: 100%;
  color: #1e293b;
  font-size: 0.875rem;
}

.search-txt::placeholder {
  color: #94a3b8;
}

.search-btn {
  background: linear-gradient(135deg, #3b82f6, #1d4ed8);
  color: white;
  border: none;
  border-radius: 50%;
  width: 2rem;
  height: 2rem;
  display: flex;
  align-items: center;
  justify-content: center;
  text-decoration: none;
  transition: all 0.3s ease;
}

.search-btn:hover {
  transform: scale(1.1);
  box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
}

/* Enhanced Notification Styles */
.count-indicator {
  position: relative;
  background: rgba(59, 130, 246, 0.1);
  border-radius: 50%;
  width: 2.5rem;
  height: 2.5rem;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.3s ease;
}

.count-indicator:hover {
  background: rgba(59, 130, 246, 0.2);
  transform: translateY(-2px);
}

.count-indicator i {
  font-size: 1.125rem;
  color: #3b82f6;
}

.notification-badge {
  position: absolute;
  top: -2px;
  right: -2px;
  background: linear-gradient(135deg, #ef4444, #dc2626);
  color: white;
  font-size: 0.75rem;
  font-weight: 600;
  min-width: 1.25rem;
  height: 1.25rem;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  border: 2px solid white;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.notification-dropdown {
  width: 380px;
  max-height: 70vh;
  overflow-y: auto;
  border: none;
  border-radius: 1rem;
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
  padding: 0;
  margin-top: 0.5rem;
}

.dropdown-header {
  background: linear-gradient(135deg, #3b82f6, #1d4ed8);
  color: white;
  padding: 1rem 1.5rem;
  border-radius: 1rem 1rem 0 0;
  font-weight: 600;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.dropdown-header button {
  color: white;
  text-decoration: none;
  font-size: 0.75rem;
  background: rgba(255, 255, 255, 0.2);
  border: none;
  padding: 0.25rem 0.75rem;
  border-radius: 1rem;
  transition: all 0.3s ease;
}

.dropdown-header button:hover {
  background: rgba(255, 255, 255, 0.3);
}

.preview-item {
  padding: 1rem 1.5rem;
  border-bottom: 1px solid #f1f5f9;
  transition: all 0.3s ease;
  text-decoration: none;
  color: #1e293b;
  display: flex;
  align-items: flex-start;
  gap: 1rem;
}

.preview-item:hover {
  background: #f8fafc;
  text-decoration: none;
  color: #1e293b;
}

.preview-item.unread {
  background: rgba(59, 130, 246, 0.05);
  border-left: 3px solid #3b82f6;
}

.preview-thumbnail {
  flex-shrink: 0;
}

.preview-icon {
  width: 2.5rem;
  height: 2.5rem;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1rem;
  color: white;
}

.preview-item-content {
  flex: 1;
  min-width: 0;
}

.preview-subject {
  font-weight: 600;
  font-size: 0.875rem;
  margin-bottom: 0.25rem;
  color: #1e293b;
}

.small-text {
  font-size: 0.75rem;
  color: #64748b;
  margin-bottom: 0.25rem;
  line-height: 1.4;
}

/* Enhanced Profile Dropdown */
.nav-profile .nav-link {
  background: rgba(59, 130, 246, 0.1);
  border-radius: 50%;
  width: 2.5rem;
  height: 2.5rem;
  padding: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.3s ease;
}

.nav-profile .nav-link:hover {
  background: rgba(59, 130, 246, 0.2);
  transform: translateY(-2px);
}

.nav-profile img {
  width: 2.5rem;
  height: 2.5rem;
  border-radius: 50%;
  object-fit: cover;
  border: 2px solid #e2e8f0;
}

.nav-profile .dropdown-menu {
  border: none;
  border-radius: 1rem;
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
  padding: 0.5rem;
  margin-top: 0.5rem;
}

.nav-profile .dropdown-item {
  padding: 0.75rem 1rem;
  border-radius: 0.5rem;
  color: #64748b;
  text-decoration: none;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.nav-profile .dropdown-item:hover {
  background: rgba(59, 130, 246, 0.1);
  color: #3b82f6;
  transform: translateX(4px);
}

.nav-profile .dropdown-item i {
  font-size: 1rem;
  width: 1rem;
}

/* Responsive Design */
@media (max-width: 768px) {
  .navbar {
    padding: 0.5rem 1rem;
  }

  .navbar-brand-wrapper {
    min-width: auto;
  }

  .navbar-brand p {
    font-size: 1rem;
  }

  .navbar-menu-wrapper {
    margin-left: 1rem;
  }

  .search-box {
    min-width: 200px;
  }

  .notification-dropdown {
    width: 320px;
  }

  .nav-link {
    padding: 0.5rem 0.75rem;
  }
}

@media (max-width: 576px) {
  .navbar-brand p {
    display: none;
  }

  .search-box {
    display: none;
  }

  .notification-dropdown {
    width: 280px;
    right: -100px;
  }

  .navbar-nav {
    gap: 0.5rem;
  }
}

/* Animation for navbar elements */
.navbar-nav .nav-item {
  animation: slideInDown 0.3s ease forwards;
  opacity: 0;
  transform: translateY(-10px);
}

.navbar-nav .nav-item:nth-child(1) { animation-delay: 0.1s; }
.navbar-nav .nav-item:nth-child(2) { animation-delay: 0.2s; }
.navbar-nav .nav-item:nth-child(3) { animation-delay: 0.3s; }

@keyframes slideInDown {
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

/* Custom scrollbar for notification dropdown */
.notification-dropdown::-webkit-scrollbar {
  width: 6px;
}

.notification-dropdown::-webkit-scrollbar-track {
  background: #f1f5f9;
  border-radius: 3px;
}

.notification-dropdown::-webkit-scrollbar-thumb {
  background: #cbd5e1;
  border-radius: 3px;
}

.notification-dropdown::-webkit-scrollbar-thumb:hover {
  background: #94a3b8;
}
</style>

<nav class="navbar col-lg-12 col-12 p-0 fixed-top d-flex flex-row">
  <div class="text-center navbar-brand-wrapper d-flex align-items-center justify-content-start">
    <?php 
    $dashboard_link = isset($_SESSION['client_id']) ? 'client_dashboard_main.php' : 'dashboard.php';
    ?>
    <a class="navbar-brand brand-logo me-5" href="<?= $dashboard_link ?>">
      <i class="bi bi-droplet-fill text-primary me-2"></i>
      <p>Water Monitoring System</p>
    </a>
    <a class="navbar-brand brand-logo-mini" href="<?= $dashboard_link ?>">
      <i class="bi bi-droplet-fill text-primary"></i>
    </a>
  </div>
  <div class="navbar-menu-wrapper d-flex align-items-center justify-content-end">
    <button class="navbar-toggler navbar-toggler align-self-center" type="button" data-toggle="minimize">
      <i class="bi bi-list"></i>
    </button>

    <ul class="navbar-nav mr-lg-2">
      <li class="nav-item d-none d-lg-block">
        <div class="input-group">
        <?php if (basename($_SERVER['PHP_SELF']) == 'clients_map.php'): ?>
          <div class="search-box">
            <input type="text" id="searchInput" class="search-txt" placeholder="Search for a marker by name or address..." onkeyup="filterMarkers(this.value)"/>
            <a class="search-btn" href="#"><i class="bi bi-search"></i></a>
          </div>
        <?php endif; ?>
        </div>
      </li>
    </ul>
   
    <ul class="navbar-nav navbar-nav-right">
      <li class="nav-item dropdown">
        <a class="nav-link count-indicator dropdown-toggle" id="notificationDropdown" href="#" data-bs-toggle="dropdown">
          <i class="bi bi-bell"></i>
          <?php if ($notificationCount > 0): ?>
            <span class="notification-badge"><?= $notificationCount ?></span>
          <?php endif; ?>
        </a>
        <div class="dropdown-menu dropdown-menu-right navbar-dropdown preview-list notification-dropdown" aria-labelledby="notificationDropdown">
          <div class="dropdown-header d-flex justify-content-between align-items-center">
            <span>Notifications</span>
            <button class="btn btn-sm btn-link p-0" onclick="markAllNotificationsRead()">Mark all read</button>
          </div>
          <?php if (!empty($notifications)): ?>
            <?php foreach ($notifications as $notif): ?>
              <a class="dropdown-item preview-item <?= $notif['is_read'] ? '' : 'unread' ?>" 
                 href="<?= $notif['link'] ?? '#' ?>" 
                 onclick="markNotificationRead(<?= $notif['id'] ?>, event)">
                <div class="preview-thumbnail">
                  <div class="preview-icon <?= $notif['bg_color'] ?? 'bg-primary' ?>">
                    <i class="<?= $notif['icon'] ?? 'bi bi-info-circle' ?>"></i>
                  </div>
                </div>
                <div class="preview-item-content">
                  <h6 class="preview-subject font-weight-normal"><?= htmlspecialchars($notif['title']) ?></h6>
                  <p class="font-weight-light small-text mb-0 text-muted">
                    <?= htmlspecialchars($notif['message']) ?>
                  </p>
                  <small class="text-muted"><?= date('M d, h:i A', strtotime($notif['created_at'])) ?></small>
                </div>
              </a>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="dropdown-item text-center py-4">
              <i class="bi bi-bell-slash text-muted mb-2" style="font-size: 2rem;"></i>
              <p class="text-muted mb-0">No notifications found</p>
            </div>
          <?php endif; ?>
          <div class="dropdown-divider"></div>
          <a class="dropdown-item text-center text-primary py-2" href="view_all_notifications.php">
            <i class="bi bi-arrow-right me-2"></i>View all notifications
          </a>
        </div>
      </li>
      <li class="nav-item nav-profile dropdown">
        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown" id="profileDropdown">
        <?php if (!empty($_SESSION['profile_picture']) && file_exists('uploads/' . $_SESSION['profile_picture'])): ?>
          <img src="<?= 'uploads/' . $_SESSION['profile_picture'] ?>" alt="profile">
        <?php else: ?>
          <div style="width: 2.5rem; height: 2.5rem; border-radius: 50%; background: linear-gradient(135deg, #3b82f6, #1d4ed8); display: flex; align-items: center; justify-content: center; color: white; font-weight: 600;">
            <?= strtoupper(substr($_SESSION['name'] ?? 'U', 0, 1)) ?>
          </div>
        <?php endif; ?>
        </a>
        <div class="dropdown-menu dropdown-menu-right navbar-dropdown" aria-labelledby="profileDropdown">
            <a class="dropdown-item" href="update_profile.php">
            <i class="bi bi-person-circle text-primary"></i> Profile Settings
            </a>
            <a class="dropdown-item" href="logout.php">
            <i class="bi bi-box-arrow-right text-primary"></i> Logout
            </a>
        </div>
      </li>
    </ul>
    <button class="navbar-toggler navbar-toggler-right d-lg-none align-self-center" type="button" data-toggle="offcanvas">
      <i class="bi bi-list"></i>
    </button>
  </div>
</nav>

<script>
// Notification functions
function markNotificationRead(notifId, event) {
    if (event) event.stopPropagation();
    
    fetch('mark_notification_read.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `id=${notifId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update the UI immediately
            const badge = document.querySelector('.notification-badge');
            if (badge) {
                const currentCount = parseInt(badge.textContent) || 0;
                const newCount = currentCount - 1;
                badge.textContent = newCount > 0 ? newCount : '';
                if (newCount <= 0) badge.style.display = 'none';
            }
            
            // Mark item as read visually
            if (event) {
                event.target.closest('.preview-item').classList.add('read');
                event.target.closest('.preview-item').classList.remove('unread');
            }
        }
    });
}

function markAllNotificationsRead() {
    fetch('mark_all_notifications.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        credentials: 'same-origin'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update all badges
            document.querySelectorAll('.notification-badge').forEach(badge => {
                badge.style.display = 'none';
            });
            
            // Mark all items as read visually
            document.querySelectorAll('.preview-item').forEach(item => {
                item.classList.add('read');
                item.classList.remove('unread');
            });
        }
    });
}

// Real-time updates using SSE
function setupNotificationSSE() {
    if (typeof(EventSource) !== "undefined") {
        const eventSource = new EventSource(`sse_notifications.php?user_id=<?= $_SESSION['user_id'] ?? 0 ?>`);
        
        eventSource.onmessage = function(e) {
            const data = JSON.parse(e.data);
            updateNotificationBadge(data.count);
            
            // Optional: Show desktop notification for new alerts
            if (data.new_notification && Notification.permission === "granted") {
                new Notification(data.new_notification.title, {
                    body: data.new_notification.message,
                    icon: '/assets/images/logo-mini.svg'
                });
            }
        };
    }
}

function updateNotificationBadge(count) {
    const badges = document.querySelectorAll('.notification-badge');
    badges.forEach(badge => {
        badge.textContent = count;
        badge.style.display = count > 0 ? 'block' : 'none';
    });
}

// Initialize when DOM loads
document.addEventListener('DOMContentLoaded', function() {
    setupNotificationSSE();
    
    // Request notification permission
    if ('Notification' in window && Notification.permission !== "granted") {
        Notification.requestPermission();
    }
});
</script>