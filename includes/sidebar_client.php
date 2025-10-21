      <!-- partial -->
<div class="container-fluid page-body-wrapper">
  <!-- partial:partials/_sidebar.html -->
  <nav class="sidebar sidebar-offcanvas" id="sidebar">
    <div class="sidebar-brand-wrapper d-flex align-items-center justify-content-center">
      <a class="sidebar-brand brand-logo" href="client_dashboard_main.php">
        <i class="bi bi-droplet-fill text-primary me-2"></i>
        <span class="fw-bold">Water Monitoring</span>
      </a>
    </div>
    <ul class="nav">
      <li class="nav-item nav-category">
        <span class="nav-link">Main Menu</span>
      </li>

      <?php if (isset($_SESSION['client_id'])): ?>
        <!-- Client Dashboard -->
        <li class="nav-item">
          <a class="nav-link" href="client_dashboard_main.php">
            <i class="bi bi-grid-1x2-fill menu-icon"></i>
            <span class="menu-title">Dashboard</span>
          </a>
        </li>
      <?php else: ?>
        <!-- Admin Dashboard with submenu -->
        <li class="nav-item">
          <a class="nav-link" data-bs-toggle="collapse" href="#dashboardMenu" aria-expanded="false" aria-controls="dashboardMenu">
            <i class="bi bi-grid-1x2-fill menu-icon"></i>
            <span class="menu-title">Dashboard</span>
            <i class="bi bi-chevron-down menu-arrow"></i>
          </a>
          <div class="collapse" id="dashboardMenu">
            <ul class="nav flex-column sub-menu">
              <?php
              // Check if the user is an admin
              if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin') {
                echo '<li class="nav-item"> <a class="nav-link" href="dashboard.php">Admin</a></li>
                  ';
              }
              ?>
              <li class="nav-item"> <a class="nav-link" href="client.php">Client</a></li>
              <li class="nav-item"> <a class="nav-link" href="map.php">Field Worker</a></li>
            </ul>
          </div>
        </li>
      <?php endif; ?>

      <?php if (!isset($_SESSION['client_id'])): ?>
        <!-- Schedule Appointment -->
        <li class="nav-item">
          <a class="nav-link" href="appointments.php">
            <i class="bi bi-calendar-check menu-icon"></i>
            <span class="menu-title">Schedule Appointment</span>
          </a>
        </li>
      <?php endif; ?>

      <?php
      // Check if the user is an admin and not a client
      if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin' && !isset($_SESSION['client_id'])) {
        echo '<li class="nav-item">
            <a class="nav-link" href="users.php">
              <i class="bi bi-people-fill menu-icon"></i>
              <span class="menu-title">Users</span>
            </a>
          </li>';
      }
      ?>

    </ul>
  </nav>

<style>
/* Enhanced Sidebar Styles */
.sidebar {
  background: linear-gradient(180deg, #1e293b 0%, #334155 100%);
  box-shadow: 4px 0 10px rgba(0, 0, 0, 0.1);
  border-right: none;
  position: fixed;
  top: 0;
  left: 0;
  height: 100vh;
  width: 260px;
  z-index: 1050;
  overflow-y: auto;
  transition: transform 0.3s ease, opacity 0.3s ease;
}

.sidebar.hidden {
  transform: translateX(-100%);
  opacity: 0;
}

.sidebar-brand-wrapper {
  padding: 1.5rem 1rem;
  border-bottom: 1px solid rgba(255, 255, 255, 0.1);
  margin-bottom: 1rem;
  position: sticky;
  top: 0;
  background: linear-gradient(180deg, #1e293b 0%, #334155 100%);
  z-index: 1;
}

.sidebar-brand {
  color: white !important;
  text-decoration: none;
  font-size: 1.25rem;
  display: flex;
  align-items: center;
}

.sidebar-brand i {
  font-size: 1.5rem;
  color: #3b82f6;
}

.nav-category {
  padding: 0.75rem 1.5rem;
  margin-bottom: 0.5rem;
}

.nav-category .nav-link {
  color: rgba(255, 255, 255, 0.6) !important;
  font-size: 0.75rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  padding: 0;
  margin: 0;
}

.sidebar .nav-item {
  margin-bottom: 0.25rem;
}

.sidebar .nav-link {
  color: rgba(255, 255, 255, 0.8) !important;
  padding: 0.875rem 1.5rem;
  border-radius: 0.5rem;
  margin: 0 0.5rem;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  text-decoration: none;
  position: relative;
  overflow: hidden;
}

.sidebar .nav-link::before {
  content: '';
  position: absolute;
  left: 0;
  top: 0;
  height: 100%;
  width: 3px;
  background: linear-gradient(180deg, #3b82f6, #1d4ed8);
  transform: scaleY(0);
  transition: transform 0.3s ease;
}

.sidebar .nav-link:hover {
  background: rgba(255, 255, 255, 0.1);
  color: white !important;
  transform: translateX(4px);
}

.sidebar .nav-link:hover::before {
  transform: scaleY(1);
}

.sidebar .nav-link.active {
  background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
  color: white !important;
  box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
}

.sidebar .nav-link.active::before {
  transform: scaleY(1);
}

.menu-icon {
  font-size: 1.125rem;
  margin-right: 0.75rem;
  width: 1.25rem;
  text-align: center;
  color: rgba(255, 255, 255, 0.7);
  transition: color 0.3s ease;
}

.sidebar .nav-link:hover .menu-icon,
.sidebar .nav-link.active .menu-icon {
  color: white;
}

.menu-title {
  font-weight: 500;
  font-size: 0.875rem;
}

.menu-arrow {
  margin-left: auto;
  font-size: 0.75rem;
  transition: transform 0.3s ease;
}

.sidebar .nav-link[aria-expanded="true"] .menu-arrow {
  transform: rotate(180deg);
}

/* Sub-menu Styles */
.sidebar .sub-menu {
  background: rgba(0, 0, 0, 0.2);
  border-radius: 0.5rem;
  margin: 0.5rem 1rem;
  padding: 0.5rem 0;
}

.sidebar .sub-menu .nav-item {
  margin-bottom: 0;
}

.sidebar .sub-menu .nav-link {
  padding: 0.5rem 1.5rem;
  font-size: 0.8rem;
  color: rgba(255, 255, 255, 0.7) !important;
  border-radius: 0;
  margin: 0;
}

.sidebar .sub-menu .nav-link:hover {
  background: rgba(255, 255, 255, 0.05);
  color: white !important;
  transform: none;
}

.sidebar .sub-menu .nav-link::before {
  display: none;
}

/* Main Panel Adjustment */
.main-panel {
  margin-left: 260px;
  transition: margin-left 0.3s ease;
  min-height: 100vh;
  padding-top: 70px; /* Account for fixed navbar */
}

.main-panel.sidebar-hidden {
  margin-left: 0;
  width: 100%;
}

/* Responsive Sidebar */
@media (max-width: 768px) {
  .sidebar {
    width: 280px;
    transform: translateX(-100%);
  }

  .sidebar.show {
    transform: translateX(0);
  }

  .sidebar.hidden {
    transform: translateX(-100%);
  }

  .main-panel {
    margin-left: 0;
    width: 100%;
  }

  .sidebar-brand-wrapper {
    padding: 1rem;
  }

  .sidebar .nav-link {
    padding: 1rem 1.5rem;
  }
}

/* Animation for sidebar items */
.sidebar .nav-item {
  animation: slideInLeft 0.3s ease forwards;
  opacity: 0;
  transform: translateX(-20px);
}

.sidebar .nav-item:nth-child(1) { animation-delay: 0.1s; }
.sidebar .nav-item:nth-child(2) { animation-delay: 0.2s; }
.sidebar .nav-item:nth-child(3) { animation-delay: 0.3s; }
.sidebar .nav-item:nth-child(4) { animation-delay: 0.4s; }
.sidebar .nav-item:nth-child(5) { animation-delay: 0.5s; }

@keyframes slideInLeft {
  to {
    opacity: 1;
    transform: translateX(0);
  }
}

/* Custom scrollbar for sidebar */
.sidebar::-webkit-scrollbar {
  width: 6px;
}

.sidebar::-webkit-scrollbar-track {
  background: rgba(255, 255, 255, 0.1);
  border-radius: 3px;
}

.sidebar::-webkit-scrollbar-thumb {
  background: rgba(255, 255, 255, 0.3);
  border-radius: 3px;
}

.sidebar::-webkit-scrollbar-thumb:hover {
  background: rgba(255, 255, 255, 0.5);
}
</style>