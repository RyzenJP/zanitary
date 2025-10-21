<?php
require_once 'includes/auth_middleware.php';
include('db.php');

// Initialize dashboard protection for admins
initDashboardProtection('admin');

// Verify database connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$role = $_SESSION['role'];
$username = $_SESSION['username'];

// Pre-fetch barangays
$barangays = [
    "Abuanan",
    "Alianza",
    "Antipuluan",
    "Balingasag",
    "Bagroy",
    "Binubuhan",
    "Busay",
    "Calumangan",
    "Caridad",
    "Dulao",
    "Ilijan",
    "Lag-asan",
    "Ma-ao",
    "Malingin",
    "Napoles",
    "Pacol",
    "Poblacion",
    "Sagasa",
    "Tabunan",
    "Taloc"
];

// Pre-fetch field workers with error handling
$workerMapJs = [];
$field_workers = [];

$query = "SELECT id, username, email, created_at FROM users WHERE role = 'field_worker'";
$result = $conn->query($query);

if ($result) {
    if ($result->num_rows > 0) {
        while ($worker = $result->fetch_assoc()) {
            $field_workers[] = $worker;
            $workerMapJs[$worker['id']] = $worker['username'];
        }
    } else {
        error_log("No field workers found in database");
    }
    $result->free();
} else {
    error_log("Error fetching field workers: " . $conn->error);
}
?>

<?php include 'header.php'; ?>
<style>
    /* Only added this CSS to fix dropdown spacing */
    .select2-container--default .select2-selection--single {
        padding: 0.375rem 0.75rem;
        height: auto;
    }

    .select2-results__option {
        padding: 8px 12px;
    }

    .dashboard-header {
        position: relative;
        background: linear-gradient(135deg, #4e73df, #1cc88a);
        color: white;
        border-radius: 15px;
        padding: 30px;
        overflow: hidden;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    }

    .dashboard-header h3 {
        font-weight: bold;
        margin-bottom: 10px;
    }

    .dashboard-header p {
        margin-bottom: 0;
        opacity: 0.9;
    }

    /* Bubble effect */
    .bubble {
        position: absolute;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.15);
        animation: float 6s infinite ease-in-out;
    }

    .bubble:nth-child(1) {
        width: 120px;
        height: 120px;
        top: -30px;
        left: -30px;
    }

    .bubble:nth-child(2) {
        width: 80px;
        height: 80px;
        bottom: -20px;
        right: 20px;
    }

    .bubble:nth-child(3) {
        width: 100px;
        height: 100px;
        top: 30px;
        right: -40px;
    }

    @keyframes float {

        0%,
        100% {
            transform: translateY(0);
        }

        50% {
            transform: translateY(-20px);
        }
    }
    
    /* Worker status indicators */
    .status-indicator {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        display: inline-block;
        margin-right: 5px;
    }
    
    .status-active {
        background-color: #28a745;
    }
    
    .status-inactive {
        background-color: #dc3545;
    }
    
    .worker-card {
        transition: transform 0.2s;
    }
    
    .worker-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }
</style>
<div class="container-scroller">
    <?php include 'sidebar.php'; ?>

    <div class="main-panel">
        <div class="content-wrapper">

            <!-- Add Marker Modal -->
            <div class="modal fade" id="addMarkerModal" tabindex="-1" aria-labelledby="addMarkerModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-md">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Add New Marker</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <h4 class="mb-3">Designation Area</h4>
                            <form id="addMarkerForm" method="POST" action="add_marker_action.php">
                                <p class="label">Address</p>
                                <select id="address" class="form-control" name="address" required>
                                    <option value="" disabled selected>Select a location in Bago City</option>
                                    <?php foreach ($barangays as $barangay): ?>
                                        <option value="<?= htmlspecialchars($barangay) ?>"><?= htmlspecialchars($barangay) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <p class="label">Assign Field Worker</p>
                                <select class="form-control mt-2" name="assigned_worker" id="assigned_worker" required>
                                    <option value="" disabled selected>Assign Field Worker</option>
                                    <?php if (!empty($field_workers)): ?>
                                        <?php foreach ($field_workers as $worker): ?>
                                            <option value="<?= $worker['id'] ?>"><?= htmlspecialchars($worker['username']) ?></option>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <option value="" disabled>No field workers available</option>
                                    <?php endif; ?>
                                </select>
                                <p class="label">Inspection Status</p>
                                <select class="form-control mt-2" name="status" id="status" required>
                                    <option value="" disabled selected>Select status</option>
                                    <option value="pending">Pending</option>
                                    <option value="ongoing">Ongoing</option>
                                    <option value="done">Done</option>
                                </select>
                                <p class="label">Start Date</p>
                                <input type="date" class="form-control mt-2" name="start_date" value="<?= date('Y-m-d') ?>" required>
                                <p class="label">Expected Due Date</p>
                                <input type="date" class="form-control mt-2" name="end_date" required>
                                <p class="label">Please add remarks to Assignee</p>
                                <textarea class="form-control mt-2" name="details" placeholder="Enter details here..." rows="4" required></textarea>
                                <button id="submitButton" class="btn btn-primary mt-3 w-100" type="submit">Save</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Assigned Workers Modal -->
            <div class="modal fade" id="assignedWorkersModal" tabindex="-1" aria-labelledby="assignedWorkersModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Field Workers</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row" id="workersList">
                                <?php if (!empty($field_workers)): ?>
                                    <?php foreach ($field_workers as $worker): ?>
                                        <div class="col-md-6 mb-3">
                                            <div class="card worker-card h-100">
                                                <div class="card-body">
                                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                                        <h6 class="card-title mb-0"><?= htmlspecialchars($worker['username']) ?></h6>
                                                        <span class="status-indicator status-active"></span>
                                                    </div>
                                                    <p class="card-text small text-muted mb-1">
                                                        <i class="bi bi-envelope me-1"></i> <?= htmlspecialchars($worker['email']) ?>
                                                    </p>
                                                    <p class="card-text small text-muted mb-2">
                                                        <i class="bi bi-calendar me-1"></i> Joined: <?= date('M j, Y', strtotime($worker['created_at'])) ?>
                                                    </p>
                                                    <div class="d-flex justify-content-between">
                                                        <button class="btn btn-sm btn-outline-primary view-worker-btn" data-worker-id="<?= $worker['id'] ?>">
                                                            <i class="bi bi-eye me-1"></i> View Details
                                                        </button>
                                                        <button class="btn btn-sm btn-outline-secondary assign-task-btn" data-worker-id="<?= $worker['id'] ?>" data-worker-name="<?= htmlspecialchars($worker['username']) ?>">
                                                            <i class="bi bi-plus-circle me-1"></i> Assign Task
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="col-12 text-center py-4">
                                        <i class="bi bi-people display-4 text-muted"></i>
                                        <p class="mt-3 text-muted">No field workers found.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Worker Details Modal -->
            <div class="modal fade" id="workerDetailsModal" tabindex="-1" aria-labelledby="workerDetailsModalLabel" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Worker Details</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body" id="workerDetailsContent">
                            <!-- Content will be loaded via AJAX -->
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="dashboard-header py-3 px-4 mb-4 position-relative overflow-hidden rounded-3 shadow-sm"
                style="background: linear-gradient(135deg, #1e90ff, #00bfff);">

                <!-- Water Bubble Animation Background -->
                <div class="water-bubbles">
                    <div class="bubble"></div>
                    <div class="bubble"></div>
                    <div class="bubble"></div>
                    <div class="bubble"></div>
                    <div class="bubble"></div>
                </div>

                <div class="row align-items-center position-relative">
                    <!-- Left Section: Title -->
                    <div class="col-md-6">
                        <h1 class="fw-bold mb-2 text-white">
                            Welcome, <?= htmlspecialchars($username ?? 'Admin', ENT_QUOTES, 'UTF-8') ?>!
                        </h1>
                        <p class="mb-0 text-white text-opacity-85">Water Monitoring System - Admin Dashboard</p>
                    </div>

                    <!-- Right Section: Time, Notifications & Profile -->
                    <div class="col-md-6">
                        <div class="d-flex align-items-center justify-content-end gap-3">

                            <!-- Field Workers Button -->
                            <button class="btn bg-white rounded-pill px-3 d-flex align-items-center" 
                                    data-bs-toggle="modal" data-bs-target="#assignedWorkersModal">
                                <i class="bi bi-people-fill me-2 text-primary"></i>
                                <span class="fw-medium">Field Workers</span>
                                <span class="badge bg-primary ms-2"><?= count($field_workers) ?></span>
                            </button>

                            <!-- Time Display -->
                            <div class="text-end me-2">
                                <div class="current-time text-white fw-medium" id="current-time">
                                    <?= date('l, F j, Y') ?>
                                </div>
                                <div class="text-white text-opacity-75 small" id="live-clock">
                                    <?= date('h:i A') ?>
                                </div>
                            </div>

                            <!-- Notification Bell -->
                            <div class="position-relative">
                                <button class="btn bg-white rounded-circle p-2" id="notificationBell" data-bs-toggle="dropdown"
                                    aria-expanded="false">
                                    <i class="bi bi-bell fs-5"></i>
                                    <?php if (isset($stats['unread']) && $stats['unread'] > 0): ?>
                                        <span
                                            class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                            <?= htmlspecialchars($stats['unread'], ENT_QUOTES, 'UTF-8') ?>
                                            <span class="visually-hidden">unread notifications</span>
                                        </span>
                                    <?php endif; ?>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end p-0" aria-labelledby="notificationBell">
                                    <li>
                                        <div class="p-3 border-bottom">
                                            <h6 class="mb-0">Notifications (<?= isset($stats['unread']) ? htmlspecialchars($stats['unread'], ENT_QUOTES, 'UTF-8') : '0' ?>)
                                            </h6>
                                        </div>
                                    </li>
                                    <li style="max-height: 300px; overflow-y: auto;">
                                        <?php if (!empty($notifications)): ?>
                                            <?php foreach ($notifications as $notif): ?>
                                                <?php
                                                $icon_class = 'info-circle text-primary';
                                                $title = isset($notif['title']) ? strtolower($notif['title']) : '';

                                                if (strpos($title, 'completed') !== false || strpos($notif['message'], 'completed') !== false) {
                                                    $icon_class = 'check-circle text-success';
                                                } elseif (
                                                    strpos($title, 'warning') !== false || strpos($title, 'alert') !== false ||
                                                    strpos($notif['message'], 'urgent') !== false || strpos($notif['message'], 'critical') !== false
                                                ) {
                                                    $icon_class = 'exclamation-triangle text-warning';
                                                } elseif (strpos($notif['message'], 'concern') !== false || strpos($notif['message'], 'status') !== false) {
                                                    $icon_class = 'exclamation-octagon text-info';
                                                }
                                                ?>
                                                <a class="dropdown-item notification-item <?= (isset($notif['is_read']) && !$notif['is_read']) ? 'bg-light' : '' ?>"
                                                    href="#">
                                                    <div class="d-flex align-items-start">
                                                        <div class="me-3">
                                                            <i class="bi bi-<?= $icon_class ?>"></i>
                                                        </div>
                                                        <div>
                                                            <h6 class="mb-1">
                                                                <?= isset($notif['title']) ? htmlspecialchars($notif['title'], ENT_QUOTES, 'UTF-8') : 'Notification' ?>
                                                            </h6>
                                                            <p class="mb-1 small text-muted">
                                                                <?= isset($notif['message']) ? htmlspecialchars($notif['message'], ENT_QUOTES, 'UTF-8') : '' ?>
                                                            </p>
                                                            <small class="text-muted">
                                                                <?= isset($notif['created_at']) ? date('M j, g:i a', strtotime($notif['created_at'])) : '' ?>
                                                            </small>
                                                        </div>
                                                    </div>
                                                </a>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <div class="p-3 text-center text-muted">No new notifications</div>
                                        <?php endif; ?>
                                    </li>
                                    <li>
                                        <div class="p-2 border-top">
                                            <a class="btn btn-sm btn-primary w-100" href="notifications.php">
                                                View All Notifications
                                            </a>
                                        </div>
                                    </li>
                                </ul>
                            </div>

                            <!-- Profile Button -->
                            <button class="btn bg-white rounded-circle p-2" data-bs-toggle="modal" data-bs-target="#profileModal"
                                title="Update Profile" aria-label="Update Profile">
                                <i class="bi bi-person-fill fs-5 text-primary"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Search Form -->
            <div class="card shadow rounded-3 mb-4">
                <div class="card-body">
                    <form id="advancedSearchForm" class="row g-4" onsubmit="return false;">
                        <div class="col-md-3">
                            <label for="searchAddress" class="form-label fw-semibold">Address</label>
                            <select id="searchAddress" class="form-select">
                                <option value="">All</option>
                                <?php foreach ($barangays as $barangay): ?>
                                    <option value="<?= htmlspecialchars($barangay) ?>"><?= htmlspecialchars($barangay) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="searchStartDate" class="form-label fw-semibold">Start Date</label>
                            <input type="date" id="searchStartDate" class="form-control">
                        </div>
                        <div class="col-md-2">
                            <label for="searchStatus" class="form-label fw-semibold">Status</label>
                            <select id="searchStatus" class="form-select">
                                <option value="">All</option>
                                <option value="pending">Pending</option>
                                <option value="ongoing">Ongoing</option>
                                <option value="done">Done</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="searchWorker" class="form-label fw-semibold">Assigned Worker</label>
                            <select id="searchWorker" class="form-select">
                                <option value="">All</option>
                                <?php if (!empty($field_workers)): ?>
                                    <?php foreach ($field_workers as $worker): ?>
                                        <option value="<?= $worker['id'] ?>"><?= htmlspecialchars($worker['username']) ?></option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex gap-2 align-items-end">
                            <button type="button" class="btn btn-primary w-50 mb-0" onclick="filterMarkers()">Search</button>
                            <button type="button" class="btn btn-secondary w-50 mb-0" onclick="refreshFilters()">Refresh</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Marker Table -->
            <div class="row mt-4 dash-table">
                <div class="col-12">
                    <div class="card">
                        <div id="loadingIndicator" style="display: none; text-align: center; padding: 20px;">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-striped table-borderless">
                                <thead>
                                    <tr>
                                        <th>Address</th>
                                        <th>Status</th>
                                        <th>Start Date</th>
                                        <th>Due Date</th>
                                        <th>Details</th>
                                        <th>Assigned Worker</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="markerList">
                                    <tr>
                                        <td colspan="7" class="text-center p-5">
                                            <div class="spinner-border spinner-border-sm" role="status"><span class="visually-hidden">Loading...</span></div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div id="paginationControls" class="mt-3 d-flex justify-content-center"></div>
                    </div>
                    <div class="mt-4">
                        <button class="btn btn-secondary" onclick="window.location.href='clients_map.php'">Go to Map</button>
                    </div>
                </div>
            </div>

        </div>

        <?php include 'footer.php'; ?>

    </div>
</div>

<script>
    // --- Global Variables ---
    let allMarkers = [];
    let filteredMarkers = [];
    let currentPage = 1;
    const itemsPerPage = 10;
    const workerMap = <?= json_encode($workerMapJs) ?>;

    // --- Helper Functions ---
    function escapeHTML(str) {
        if (str === null || str === undefined) return '';
        const div = document.createElement('div');
        div.textContent = String(str);
        return div.innerHTML;
    }

    function getStatusClass(status) {
        switch (String(status).toLowerCase()) {
            case 'pending':
                return 'warning';
            case 'ongoing':
                return 'info';
            case 'done':
                return 'success';
            default:
                return 'secondary';
        }
    }

    // --- Marker Data Handling ---
    function fetchMarkers() {
        $('#loadingIndicator').show();
        $('#markerList').html('<tr><td colspan="7" class="text-center p-5"><div class="spinner-border spinner-border-sm" role="status"><span class="visually-hidden">Loading...</span></div></td></tr>');
        $('#paginationControls').empty().hide();

        $.ajax({
            url: 'get_markers.php',
            method: 'GET',
            dataType: 'json',
            success: function(data) {
                $('#loadingIndicator').hide();
                if (Array.isArray(data)) {
                    // Process and sort by ID descending (newest first)
                    allMarkers = data.map(marker => ({
                        ...marker,
                        id: parseInt(marker.id, 10),
                        assigned_worker_id: marker.assigned_worker_id ? parseInt(marker.assigned_worker_id, 10) : null,
                        start_date: (marker.start_date === '0000-00-00' || !marker.start_date) ? null : marker.start_date,
                        end_date: (marker.end_date === '0000-00-00' || !marker.end_date) ? null : marker.end_date
                    })).sort((a, b) => b.id - a.id); // Newest first

                    filteredMarkers = [...allMarkers];
                    const totalPages = Math.ceil(filteredMarkers.length / itemsPerPage);
                    if (currentPage > totalPages) currentPage = 1;
                    renderMarkerList();
                } else {
                    console.error("Invalid data received:", data);
                    allMarkers = [];
                    filteredMarkers = [];
                    $('#markerList').html('<tr><td colspan="7" class="text-center text-danger p-3">Error: Invalid data received from server.</td></tr>');
                }
            },
            error: function(xhr, status, error) {
                $('#loadingIndicator').hide();
                console.error("AJAX Error:", status, error, xhr.responseText);
                $('#markerList').html('<tr><td colspan="7" class="text-center text-danger p-3">Failed to load markers. Please try again.</td></tr>');
            }
        });
    }

    // --- Filtering Logic ---
    function filterMarkers() {
        const address = $('#searchAddress').val()?.toLowerCase() ?? '';
        const status = $('#searchStatus').val()?.toLowerCase() ?? '';
        const workerId = $('#searchWorker').val();
        const startDate = $('#searchStartDate').val();

        filteredMarkers = allMarkers.filter(marker => {
            const markerAddress = marker.address?.toLowerCase() ?? '';
            const markerStatus = marker.status?.toLowerCase() ?? '';
            const markerWorkerId = marker.assigned_worker_id;
            const markerStartDate = marker.start_date;

            const matchesAddress = !address || markerAddress.includes(address);
            const matchesStatus = !status || markerStatus === status;
            const matchesWorker = !workerId || (markerWorkerId !== null && String(markerWorkerId) === String(workerId));
            const matchesStartDate = !startDate || (markerStartDate && markerStartDate === startDate);

            return matchesAddress && matchesStatus && matchesWorker && matchesStartDate;
        });

        currentPage = 1;
        renderMarkerList();
    }

    function refreshFilters() {
        $('#searchAddress').val('').trigger('change');
        $('#searchStartDate').val('');
        $('#searchStatus').val('').trigger('change');
        $('#searchWorker').val('').trigger('change');

        filteredMarkers = [...allMarkers];
        currentPage = 1;
        renderMarkerList();
    }

    // --- Rendering Logic ---
    function renderMarkerList() {
        const markerList = $('#markerList');
        markerList.empty();
        $('#paginationControls').empty().hide();

        if (!filteredMarkers || filteredMarkers.length === 0) {
            markerList.html('<tr><td colspan="7" class="text-center text-muted p-4">No markers found matching criteria.</td></tr>');
            return;
        }

        const totalPages = Math.ceil(filteredMarkers.length / itemsPerPage);
        const start = (currentPage - 1) * itemsPerPage;
        const end = start + itemsPerPage;
        const paginated = filteredMarkers.slice(start, end);

        paginated.forEach(marker => {
            const displayStartDate = marker.start_date ? escapeHTML(marker.start_date) : 'Pending';
            const displayEndDate = marker.end_date ? escapeHTML(marker.end_date) : 'Pending';
            const displayWorkerName = (marker.assigned_worker_id && workerMap[marker.assigned_worker_id]) ?
                escapeHTML(workerMap[marker.assigned_worker_id]) :
                'Not Assigned';
            const statusClass = getStatusClass(marker.status);
            const addressEscaped = escapeHTML(marker.address);

            const row = `
                <tr class="p-2" data-marker-id="${marker.id}">
                    <td>${addressEscaped}</td>
                    <td><div class="badge bg-${statusClass} text-dark text-capitalize">${escapeHTML(marker.status)}</div></td>
                    <td>${displayStartDate}</td>
                    <td>${displayEndDate}</td>
                    <td>${escapeHTML(marker.details)}</td>
                    <td>${displayWorkerName}</td>
                    <td>
                        <a class="btn p-0 me-2 edit-marker-btn" href="#" data-marker-id="${marker.id}" data-address="${addressEscaped}" title="Edit">
                            <i class="bi bi-pencil-square"></i>
                        </a>
                    </td>
                </tr>
            `;
            markerList.append(row);
        });

        if (totalPages > 1) {
            renderPaginationControls(totalPages);
            $('#paginationControls').show();
        }
    }

    function renderPaginationControls(totalPages) {
        const paginationContainer = $('#paginationControls');
        paginationContainer.empty();

        let paginationHTML = '<nav aria-label="Page navigation"><ul class="pagination pagination-sm justify-content-center">';

        paginationHTML += `<li class="page-item ${currentPage === 1 ? 'disabled' : ''}">
                            <a class="page-link" href="#" aria-label="Previous" onclick="changePage(${currentPage - 1}, event)">
                                <span aria-hidden="true">«</span>
                            </a>
                          </li>`;

        const maxPagesToShow = 5;
        let startPage = Math.max(1, currentPage - Math.floor(maxPagesToShow / 2));
        let endPage = Math.min(totalPages, startPage + maxPagesToShow - 1);

        if (startPage > 1) {
            paginationHTML += `<li class="page-item"><a class="page-link" href="#" onclick="changePage(1, event)">1</a></li>`;
            if (startPage > 2) paginationHTML += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
        }

        for (let i = startPage; i <= endPage; i++) {
            paginationHTML += `<li class="page-item ${i === currentPage ? 'active' : ''}"><a class="page-link" href="#" onclick="changePage(${i}, event)">${i}</a></li>`;
        }

        if (endPage < totalPages) {
            if (endPage < totalPages - 1) paginationHTML += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
            paginationHTML += `<li class="page-item"><a class="page-link" href="#" onclick="changePage(${totalPages}, event)">${totalPages}</a></li>`;
        }

        paginationHTML += `<li class="page-item ${currentPage === totalPages ? 'disabled' : ''}">
                            <a class="page-link" href="#" aria-label="Next" onclick="changePage(${currentPage + 1}, event)">
                                <span aria-hidden="true">»</span>
                            </a>
                          </li>`;

        paginationHTML += '</ul></nav>';
        paginationContainer.html(paginationHTML);
    }

    function changePage(page, event) {
        if (event) event.preventDefault();
        const totalPages = Math.ceil(filteredMarkers.length / itemsPerPage);
        if (page < 1 || page > totalPages || page === currentPage) return;
        currentPage = page;
        renderMarkerList();
        const tableTop = $('#markerList').closest('.card').offset()?.top;
        if (tableTop) window.scrollTo({
            top: tableTop - 70,
            behavior: 'smooth'
        });
    }

    // --- CRUD Actions ---
    $('#addMarkerForm').on('submit', function(e) {
        e.preventDefault();
        const $btn = $('#submitButton');
        const originalButtonText = $btn.text();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Saving...');

        if (!$('#address').val() || !$('#status').val() || !$('#assigned_worker').val() ||
            !$('input[name="start_date"]').val() || !$('input[name="end_date"]').val()) {
            Swal.fire('Missing Fields', 'Please fill in all required fields.', 'warning');
            $btn.prop('disabled', false).text(originalButtonText);
            return;
        }

        const address = $('#address').val();
        const geocodeUrl = `https://maps.googleapis.com/maps/api/geocode/json?address=${encodeURIComponent(address + ', Bago City, Philippines')}&key=AIzaSyAmo6ZfKZZ4YeYvaGwpmaom_-ZmtYiWT74`;

        fetch(geocodeUrl)
            .then(response => response.json())
            .then(data => {
                let lat = null,
                    lng = null;
                if (data.status === 'OK' && data.results.length > 0) {
                    const location = data.results[0].geometry.location;
                    lat = location.lat;
                    lng = location.lng;
                }

                const formData = $(e.target).serialize() + `&lat=${lat ?? ''}&lng=${lng ?? ''}`;

                $.ajax({
                    url: $(e.target).attr('action'),
                    method: 'POST',
                    data: formData,
                    dataType: 'json',
                    success: function(response) {
                        if (response.status === 'success') {
                            $('#addMarkerModal').modal('hide');
                            Swal.fire({
                                title: 'Success!',
                                text: 'Marker added successfully!',
                                icon: 'success',
                                timer: 2000,
                                showConfirmButton: false
                            });

                            // Add new marker to beginning of arrays
                            if (response.marker) {
                                const newMarker = {
                                    ...response.marker,
                                    id: parseInt(response.marker.id, 10),
                                    assigned_worker_id: response.marker.assigned_worker_id ?
                                        parseInt(response.marker.assigned_worker_id, 10) : null
                                };
                                allMarkers.unshift(newMarker);
                                filteredMarkers.unshift(newMarker);
                            }

                            currentPage = 1;
                            renderMarkerList();
                        } else {
                            Swal.fire('Error!', response.message || 'Failed to add marker.', 'error');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error("AJAX Error:", status, error, xhr.responseText);
                        Swal.fire('AJAX Error!', 'An error occurred while saving the marker.', 'error');
                    },
                    complete: function() {
                        $btn.prop('disabled', false).text(originalButtonText);
                    }
                });
            })
            .catch((error) => {
                console.error('Geocode error:', error);
                $btn.prop('disabled', false).text(originalButtonText);
                Swal.fire('Geocode Error!', 'Error occurred during geocode request.', 'error');
            });
    });

    // Edit Marker Button Click
    $('#markerList').on('click', '.edit-marker-btn', function(e) {
        e.preventDefault();
        const markerId = $(this).data('marker-id');
        const address = $(this).data('address');
        window.location.href = `clients_map.php?edit=${markerId}&address=${encodeURIComponent(address)}`;
    });

    // View Worker Details
    $(document).on('click', '.view-worker-btn', function() {
        const workerId = $(this).data('worker-id');
        
        $.ajax({
            url: 'get_worker_details.php',
            method: 'GET',
            data: { worker_id: workerId },
            success: function(response) {
                $('#workerDetailsContent').html(response);
                $('#workerDetailsModal').modal('show');
            },
            error: function() {
                Swal.fire('Error', 'Could not load worker details.', 'error');
            }
        });
    });

    // Assign Task to Worker
    $(document).on('click', '.assign-task-btn', function() {
        const workerId = $(this).data('worker-id');
        const workerName = $(this).data('worker-name');
        
        // Set the worker in the add marker modal
        $('#assigned_worker').val(workerId).trigger('change');
        
        // Close the workers modal and open the add marker modal
        $('#assignedWorkersModal').modal('hide');
        $('#addMarkerModal').modal('show');
        
        // Show a notification
        Swal.fire({
            title: 'Worker Selected',
            text: `Now assigning task to ${workerName}`,
            icon: 'info',
            timer: 2000,
            showConfirmButton: false
        });
    });

    // --- Initializations ---
    $(document).ready(function() {
        // Initialize Select2
        $('#searchAddress').select2({
            width: '100%',
            placeholder: 'All Addresses',
            allowClear: true
        });
        $('#searchStatus').select2({
            width: '100%',
            placeholder: 'All Statuses',
            allowClear: true
        });
        $('#searchWorker').select2({
            width: '100%',
            placeholder: 'All Workers',
            allowClear: true
        });

        $('#addMarkerModal').on('shown.bs.modal', function() {
            if (!$(this).find('#address').data('select2')) {
                $(this).find('#address').select2({
                    dropdownParent: $('#addMarkerModal .modal-body'),
                    placeholder: 'Select a location in Bago City',
                    allowClear: true,
                    width: '100%'
                }).on('select2:open', () => {
                    document.querySelector('.select2-search__field').focus();
                });
            }
        });

        $('#addMarkerModal').on('hidden.bs.modal', function() {
            $('#addMarkerForm')[0].reset();
            $('#addMarkerForm #address').val(null).trigger('change');
        });

        fetchMarkers();
    });

    function updateClock() {
        const now = new Date();
        const options = {
            hour: 'numeric',
            minute: 'numeric',
            second: 'numeric',
            hour12: true
        };
        document.getElementById('live-clock').innerText = now.toLocaleTimeString([], options);
    }
    setInterval(updateClock, 1000);
</script>

<?php
if ($conn && $conn->ping()) {
    $conn->close();
}
?>