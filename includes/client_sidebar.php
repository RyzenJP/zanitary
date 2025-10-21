<?php
// Get the current page name to determine which link should be active
$current_page = basename($_SERVER['PHP_SELF']);

// Define the navigation items with their corresponding files
$nav_items = [
    'dashboard' => 'client_dashboard_main.php',
    'appointments' => 'client_appointments.php',
    'profile' => 'client_profile.php',
    'settings' => 'client_settings.php',
    'help' => 'client_help.php'
];

// Function to check if a page is active
function isActive($page_file, $current_page) {
    return $page_file === $current_page;
}

// Function to get active class
function getActiveClass($page_file, $current_page) {
    return isActive($page_file, $current_page) ? 'active' : '';
}

// Function to get ID attribute for appointments
function getAppointmentsId($page_file, $current_page) {
    return isActive($page_file, $current_page) ? 'id="appointments-link"' : '';
}

// Ensure unreadNotifications is defined to prevent errors
if (!isset($unreadNotifications)) {
    $unreadNotifications = 0;
}
?>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
  <ul class="list-unstyled p-3">
    <li class="mb-2">
      <a href="client_dashboard_main.php" class="sidebar-link <?= getActiveClass($nav_items['dashboard'], $current_page) ?>">
        <i class="bi bi-speedometer2"></i>
        <span>Dashboard</span>
      </a>
    </li>
    <li class="mb-2">
      <a href="client_appointments.php" class="sidebar-link <?= getActiveClass($nav_items['appointments'], $current_page) ?>" <?= getAppointmentsId($nav_items['appointments'], $current_page) ?>>
        <i class="bi bi-calendar-check"></i>
        <span>Appointments</span>
        <?php if (isActive($nav_items['appointments'], $current_page) && isset($unreadNotifications) && $unreadNotifications > 0): ?>
          <span class="notification-dot" id="appointment-notification-dot"></span>
        <?php endif; ?>
      </a>
    </li>
    
    <li class="mb-2">
      <a href="client_profile.php" class="sidebar-link <?= getActiveClass($nav_items['profile'], $current_page) ?>">
        <i class="bi bi-person"></i>
        <span>Profile</span>
      </a>
    </li>
    <li class="mb-2">
      <a href="client_settings.php" class="sidebar-link <?= getActiveClass($nav_items['settings'], $current_page) ?>">
        <i class="bi bi-gear"></i>
        <span>Settings</span>
      </a>
    </li>
    <li class="mb-2">
      <a href="client_help.php" class="sidebar-link <?= getActiveClass($nav_items['help'], $current_page) ?>">
        <i class="bi bi-question-circle"></i>
        <span>Help & Support</span>
      </a>
    </li>
  </ul>
</div>
