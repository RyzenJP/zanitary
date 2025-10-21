<!-- partial -->
<div class="container-fluid page-body-wrapper">
  <!-- partial:partials/_sidebar.html -->
  <nav class="sidebar sidebar-offcanvas" id="sidebar">
    <ul class="nav">
      <?php if (isset($_SESSION['role'])): ?>
        <!-- Admin Dashboard with submenu -->
        <li class="nav-item">
          <a class="nav-link" data-bs-toggle="collapse" href="#dashboardMenu" aria-expanded="false" aria-controls="dashboardMenu">
            <i class="icon-grid menu-icon"></i>
            <span class="menu-title">Dashboard</span>
            <i class="menu-arrow"></i>
          </a>
          <div class="collapse" id="dashboardMenu">
                         <ul class="nav flex-column sub-menu">
               <?php if ($_SESSION['role'] == 'admin'): ?>
                 <li class="nav-item"><a class="nav-link" href="dashboard.php">Admin</a></li>
               <?php endif; ?>
               <?php if ($_SESSION['role'] == 'fhsis_super_admin'): ?>
                 <li class="nav-item"><a class="nav-link" href="super_admin_dashboard.php">Super Admin</a></li>
               <?php endif; ?>
               <li class="nav-item"><a class="nav-link" href="client.php">Client</a></li>
             </ul>
          </div>
        </li>
      <?php endif; ?>

      <!-- Map View - Show for admin and super admin -->
      <?php if (isset($_SESSION['role']) && ($_SESSION['role'] == 'admin' || $_SESSION['role'] == 'fhsis_super_admin')): ?>
        <li class="nav-item">
          <a class="nav-link" href="clients_map.php">
            <i class="bi bi-map menu-icon"></i>
            <span class="menu-title">Map View</span>
          </a>
        </li>
      <?php endif; ?>

      <!-- Schedule Appointment - Show for both admin and client -->
      <li class="nav-item">
        <a class="nav-link" href="appointments.php">
          <i class="bi bi-calendar-check menu-icon"></i>
          <span class="menu-title">Schedule Appointment</span>
        </a>
      </li>

                           <!-- Field Workers - Show for admin and super admin -->
        <?php if (isset($_SESSION['role']) && ($_SESSION['role'] == 'admin' || $_SESSION['role'] == 'fhsis_super_admin')): ?>
          <li class="nav-item">
            <a class="nav-link" data-bs-toggle="collapse" href="#fieldWorkerMenu" aria-expanded="false" aria-controls="fieldWorkerMenu">
              <i class="bi bi-people menu-icon"></i>
              <span class="menu-title">Field Workers</span>
              <i class="menu-arrow"></i>
            </a>
            <div class="collapse" id="fieldWorkerMenu">
              <ul class="nav flex-column sub-menu">
                <?php if ($_SESSION['role'] == 'admin'): ?>
                  <li class="nav-item"><a class="nav-link" href="dashboard.php#fieldworkers">Manage Field Workers</a></li>
                  <li class="nav-item"><a class="nav-link" href="dashboard.php#fieldworkers&action=add">Add New Field Worker</a></li>
                  <li class="nav-item"><a class="nav-link" href="dashboard.php#fieldworkers&action=permissions">Manage Permissions</a></li>
                  <li class="nav-item"><a class="nav-link" href="dashboard.php#fieldworkers&action=assignments">Task Assignments</a></li>
                  <li class="nav-item"><a class="nav-link" href="dashboard.php#fieldworkers&action=reports">Field Worker Reports</a></li>
                <?php elseif ($_SESSION['role'] == 'fhsis_super_admin'): ?>
                  <li class="nav-item"><a class="nav-link" href="super_admin_dashboard.php#fieldworkers">Manage Field Workers</a></li>
                  <li class="nav-item"><a class="nav-link" href="super_admin_dashboard.php#fieldworkers&action=add">Add New Field Worker</a></li>
                  <li class="nav-item"><a class="nav-link" href="super_admin_dashboard.php#fieldworkers&action=permissions">Manage Permissions</a></li>
                  <li class="nav-item"><a class="nav-link" href="super_admin_dashboard.php#fieldworkers&action=assignments">Task Assignments</a></li>
                  <li class="nav-item"><a class="nav-link" href="super_admin_dashboard.php#fieldworkers&action=reports">Field Worker Reports</a></li>
                <?php endif; ?>
              </ul>
            </div>
          </li>
        <?php endif; ?>

       <!-- Users - Show for admin and super admin -->
       <?php if (isset($_SESSION['role']) && ($_SESSION['role'] == 'admin' || $_SESSION['role'] == 'fhsis_super_admin')): ?>
         <li class="nav-item">
           <a class="nav-link" href="users.php">
             <i class="icon-head menu-icon"></i>
             <span class="menu-title">Users</span>
           </a>
         </li>
       <?php endif; ?>

       <!-- Create Super Admin - Show for admin only -->
       <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
         <li class="nav-item">
           <a class="nav-link" href="#" onclick="showSuperAdminSection()">
             <i class="bi bi-shield-check menu-icon"></i>
             <span class="menu-title">Create Super Admin</span>
           </a>
         </li>
       <?php endif; ?>
      
      <!-- Analytics -->
      <li class="nav-item">
        <a class="nav-link" href="analytics.php">
          <i class="icon-bar-graph menu-icon"></i>
          <span class="menu-title">Analytics</span>
        </a>
      </li>
    </ul>
  </nav>
</div>

