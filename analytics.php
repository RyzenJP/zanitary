<?php
require_once 'includes/auth_middleware.php';

// Initialize dashboard protection for analytics
initDashboardProtection('admin');

$role = $_SESSION['role'];
$username = $_SESSION['username'];

include 'db.php';
include 'header.php';
include 'sidebar.php';

?>

<div class="main-panel">
    <div class="content-wrapper">
            <!-- Filter Section -->
            <div class="row justify-content-between align-items-center mb-4">
                <div class="col-auto">
                    <label for="filterDate" class="form-label">Filter by:</label>
                </div>
                <div class="col-auto">
                    <select id="filterDate" class="form-select">
                        <option value="all">All Time</option>
                        <option value="today">Today</option>
                        <option value="month">This Month</option>
                    </select>
                </div>
            </div>

            <!-- Analytics Container -->
            <div id="analyticsContainer" class="row">
                <!-- Cards will be dynamically added here -->
            </div>

            <!-- Map Section -->
            <div class="row mt-5">
                <div class="col-12">
                    <div id="map">
                        <?php include 'analytics_map.php'; ?>
                    </div>
                </div>
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
            const filterSelect = document.getElementById("filterDate");

            function loadAnalytics(filter = "all") {
                fetch("get_analytics.php?filter=" + filter)
                    .then(res => res.json())
                    .then(data => {
                        const container = document.getElementById("analyticsContainer");
                        container.innerHTML = "";

                        data.analytics.forEach(worker => {
                            const { username, total, pending, ongoing, done } = worker;
                            const percentPending = total ? Math.round((pending / total) * 100) : 0;
                            const percentOngoing = total ? Math.round((ongoing / total) * 100) : 0;
                            const percentDone = total ? Math.round((done / total) * 100) : 0;

                            const card = document.createElement("div");
                            card.className = "col-md-4 mb-4";
                            card.innerHTML = `
                                <div class="card shadow-sm">
                                    <div class="card-body">
                                        <h5 class="card-title">👷 ${username}</h5>
                                        <p>Total Assigned: ${total}</p>

                                        <!-- Pending -->
                                        <div class="mb-3">
                                            <div class="d-flex justify-content-between">
                                                <span>Pending: ${pending}</span>
                                                <span>${percentPending}%</span>
                                            </div>
                                            <div class="progress" style="height: 8px; border-radius: 20px;">
                                                <div class="progress-bar bg-warning" style="width: ${percentPending}%; border-radius: 20px;"></div>
                                            </div>
                                        </div>

                                        <!-- Ongoing -->
                                        <div class="mb-3">
                                            <div class="d-flex justify-content-between">
                                                <span>Ongoing: ${ongoing}</span>
                                                <span>${percentOngoing}%</span>
                                            </div>
                                            <div class="progress" style="height: 8px; border-radius: 20px;">
                                                <div class="progress-bar bg-primary" style="width: ${percentOngoing}%; border-radius: 20px;"></div>
                                            </div>
                                        </div>

                                        <!-- Done -->
                                        <div class="mb-3">
                                            <div class="d-flex justify-content-between">
                                                <span>Done: ${done}</span>
                                                <span>${percentDone}%</span>
                                            </div>
                                            <div class="progress" style="height: 8px; border-radius: 20px;">
                                                <div class="progress-bar bg-success" style="width: ${percentDone}%; border-radius: 20px;"></div>
                                            </div>
                                        </div>

                                        <canvas id="chart-${username}" height="100"></canvas>
                                    </div>
                                </div>

                            `;

                            container.appendChild(card);

                            const ctx = document.getElementById(`chart-${username}`).getContext("2d");
                            new Chart(ctx, {
                                type: 'doughnut',
                                data: {
                                    labels: ['Pending', 'Ongoing', 'Done'],
                                    datasets: [{
                                        label: `${username} Breakdown`,
                                        data: [pending, ongoing, done],
                                        backgroundColor: ['#ffc107', '#0d6efd', '#28a745'],
                                   
                                        backgroundColor: ['#ffc107', '#0d6efd', '#28a745'],
                                        borderWidth: 4,
                                        cutout: '80%' // thinner ring for a dashboard pie feel
                                        
                                    }]
                                },
                                options: {
                                    responsive: true,
                                    plugins: {
                                        legend: { position: 'bottom' },
                                        title: { display: false }
                                    }
                                }
                            });
                        });
                    });
            }

            filterSelect.addEventListener("change", () => {
                loadAnalytics(filterSelect.value);
            });

            loadAnalytics();
        </script>

<?php include 'footer.php'; ?>
