  <!-- partial -->
  <div class="container-fluid page-body-wrapper">
    <!-- partial:partials/_sidebar.html -->
    <nav class="sidebar sidebar-offcanvas" id="sidebar">
      <ul class="nav">

        <!-- Dashboard with submenu -->
        <li class="nav-item">
          <a class="nav-link" data-bs-toggle="collapse" href="#dashboardMenu" aria-expanded="false" aria-controls="dashboardMenu">
            <i class="icon-grid menu-icon"></i>
            <span class="menu-title">Dashboard</span>
            <i class="menu-arrow"></i>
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
                <li class="nav-item"> <a class="nav-link" href="clients_map.php">Field Worker</a></li>
            </ul>
          </div>
        </li>

            <!-- Schedule Appointment -->
            <li class="nav-item">
              <a class="nav-link" href="appointments.php">
                <i class="bi bi-calendar-check menu-icon"></i>
                <span class="menu-title">Schedule Appointment</span>
              </a>
            </li>

            <?php
              // Check if the user is an admin
              if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin') {
                  echo '<li class="nav-item">
              <a class="nav-link" href="users.php">
                <i class="icon-head menu-icon"></i>
                <span class="menu-title">Users</span>
              </a>
            </li>';
              }
              ?>
            
        <!-- Analytics -->
        
        <li class="nav-item">
          <a class="nav-link" href="analytics.php">
            <i class="icon-bar-graph menu-icon"></i>
            <span class="menu-title">Analytics</span>
          </a>
        </li>

      </ul>
    </nav>
