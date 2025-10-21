<?php
session_start();
include 'db.php';
include 'partials/header.php';

if (!isset($_SESSION['client_id'])) {
  die("Client not logged in.");
}

$client_id = $_SESSION['client_id'];

// Fetch client's location
$clientLocationSql = "SELECT l.location_name, l.location_id 
                      FROM clients c 
                      JOIN location l ON c.location_id = l.location_id 
                      WHERE c.client_id = ?";
$stmt = $conn->prepare($clientLocationSql);
$stmt->bind_param("i", $client_id);
$stmt->execute();
$clientLocation = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Mock water quality data (in real implementation, this would come from database)
$waterQualityData = [
    'status' => 'Good',
    'last_test' => '2024-01-15',
    'ph_level' => '7.2',
    'chlorine_level' => '2.1',
    'turbidity' => '0.5',
    'bacteria_count' => '0',
    'nitrate_level' => '2.5',
    'hardness' => '150',
    'color' => 'Clear',
    'odor' => 'None'
];

// Determine status color
$statusColor = 'success';
$statusIcon = 'bi-check-circle-fill';
if ($waterQualityData['status'] === 'Warning') {
    $statusColor = 'warning';
    $statusIcon = 'bi-exclamation-triangle-fill';
} elseif ($waterQualityData['status'] === 'Poor') {
    $statusColor = 'danger';
    $statusIcon = 'bi-x-circle-fill';
}
?>

<style>
  .quality-card {
    background: white;
    border-radius: 15px;
    padding: 1.5rem;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    transition: transform 0.2s ease;
    margin-bottom: 1rem;
  }
  
  .quality-card:hover {
    transform: translateY(-3px);
  }
  
  .status-indicator {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    margin-bottom: 1rem;
  }
  
  .status-good {
    background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    color: white;
  }
  
  .status-warning {
    background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
    color: white;
  }
  
  .status-poor {
    background: linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%);
    color: white;
  }
  
  .parameter-card {
    background: #f8f9fa;
    border-radius: 10px;
    padding: 1rem;
    margin-bottom: 0.5rem;
  }
  
  .parameter-value {
    font-weight: 600;
    font-size: 1.1rem;
  }
  
  .parameter-safe {
    color: #28a745;
  }
  
  .parameter-warning {
    color: #ffc107;
  }
  
  .parameter-danger {
    color: #dc3545;
  }
  
  .chart-container {
    background: white;
    border-radius: 15px;
    padding: 1.5rem;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    margin-bottom: 1rem;
  }
</style>

<div class="container-scroller d-flex flex-column min-vh-100">
  <?php include 'partials/navbar.php'; ?>
  <div class="container-fluid page-body-wrapper d-flex">
    <?php include 'partials/sidebar.php'; ?>

    <div class="main-panel flex-grow-1">
      <div class="content-wrapper px-4 py-4">
        
        <!-- Header -->
        <div class="mb-4">
          <div class="d-flex align-items-center mb-3">
            <a href="client_dashboard_main.php" class="btn btn-outline-secondary me-3">
              <i class="bi bi-arrow-left"></i> Back to Dashboard
            </a>
            <h1 class="fw-bold text-dark mb-0">Water Quality Status</h1>
          </div>
          <p class="text-muted mb-0">
            Current water quality status for <?= htmlspecialchars($clientLocation['location_name'] ?? 'your area') ?>
          </p>
        </div>

        <!-- Overall Status -->
        <div class="row mb-4">
          <div class="col-md-6">
            <div class="quality-card">
              <div class="d-flex align-items-center">
                <div class="status-indicator status-<?= strtolower($waterQualityData['status']) ?> me-3">
                  <i class="bi <?= $statusIcon ?>"></i>
                </div>
                <div>
                  <h3 class="fw-bold mb-1">Overall Status: <?= $waterQualityData['status'] ?></h3>
                  <p class="text-muted mb-0">Last tested: <?= date('M d, Y', strtotime($waterQualityData['last_test'])) ?></p>
                </div>
              </div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="quality-card">
              <h5 class="fw-bold mb-3">Quick Summary</h5>
              <div class="row">
                <div class="col-6">
                  <p class="text-muted mb-1">pH Level</p>
                  <p class="parameter-value parameter-safe"><?= $waterQualityData['ph_level'] ?></p>
                </div>
                <div class="col-6">
                  <p class="text-muted mb-1">Chlorine</p>
                  <p class="parameter-value parameter-safe"><?= $waterQualityData['chlorine_level'] ?> mg/L</p>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Detailed Parameters -->
        <div class="row mb-4">
          <div class="col-md-8">
            <div class="quality-card">
              <h5 class="fw-bold mb-3">Water Quality Parameters</h5>
              <div class="row">
                <div class="col-md-6">
                  <div class="parameter-card">
                    <div class="d-flex justify-content-between align-items-center">
                      <span class="text-muted">pH Level</span>
                      <span class="parameter-value parameter-safe"><?= $waterQualityData['ph_level'] ?></span>
                    </div>
                    <small class="text-muted">Normal range: 6.5 - 8.5</small>
                  </div>
                  
                  <div class="parameter-card">
                    <div class="d-flex justify-content-between align-items-center">
                      <span class="text-muted">Chlorine Level</span>
                      <span class="parameter-value parameter-safe"><?= $waterQualityData['chlorine_level'] ?> mg/L</span>
                    </div>
                    <small class="text-muted">Normal range: 0.5 - 4.0 mg/L</small>
                  </div>
                  
                  <div class="parameter-card">
                    <div class="d-flex justify-content-between align-items-center">
                      <span class="text-muted">Turbidity</span>
                      <span class="parameter-value parameter-safe"><?= $waterQualityData['turbidity'] ?> NTU</span>
                    </div>
                    <small class="text-muted">Normal range: 0 - 5 NTU</small>
                  </div>
                  
                  <div class="parameter-card">
                    <div class="d-flex justify-content-between align-items-center">
                      <span class="text-muted">Bacteria Count</span>
                      <span class="parameter-value parameter-safe"><?= $waterQualityData['bacteria_count'] ?> CFU/100mL</span>
                    </div>
                    <small class="text-muted">Safe: 0 CFU/100mL</small>
                  </div>
                </div>
                
                <div class="col-md-6">
                  <div class="parameter-card">
                    <div class="d-flex justify-content-between align-items-center">
                      <span class="text-muted">Nitrate Level</span>
                      <span class="parameter-value parameter-safe"><?= $waterQualityData['nitrate_level'] ?> mg/L</span>
                    </div>
                    <small class="text-muted">Normal range: 0 - 10 mg/L</small>
                  </div>
                  
                  <div class="parameter-card">
                    <div class="d-flex justify-content-between align-items-center">
                      <span class="text-muted">Hardness</span>
                      <span class="parameter-value parameter-safe"><?= $waterQualityData['hardness'] ?> mg/L</span>
                    </div>
                    <small class="text-muted">Normal range: 50 - 200 mg/L</small>
                  </div>
                  
                  <div class="parameter-card">
                    <div class="d-flex justify-content-between align-items-center">
                      <span class="text-muted">Color</span>
                      <span class="parameter-value parameter-safe"><?= $waterQualityData['color'] ?></span>
                    </div>
                    <small class="text-muted">Should be clear</small>
                  </div>
                  
                  <div class="parameter-card">
                    <div class="d-flex justify-content-between align-items-center">
                      <span class="text-muted">Odor</span>
                      <span class="parameter-value parameter-safe"><?= $waterQualityData['odor'] ?></span>
                    </div>
                    <small class="text-muted">Should be odorless</small>
                  </div>
                </div>
              </div>
            </div>
          </div>
          
          <div class="col-md-4">
            <div class="quality-card">
              <h5 class="fw-bold mb-3">Safety Information</h5>
              <div class="alert alert-success">
                <i class="bi bi-shield-check me-2"></i>
                <strong>Water is safe for drinking</strong>
                <p class="mb-0 mt-2">All parameters are within acceptable limits.</p>
              </div>
              
              <div class="mt-3">
                <h6 class="fw-bold">Recommendations:</h6>
                <ul class="list-unstyled">
                  <li><i class="bi bi-check-circle text-success me-2"></i>Safe for drinking</li>
                  <li><i class="bi bi-check-circle text-success me-2"></i>Safe for cooking</li>
                  <li><i class="bi bi-check-circle text-success me-2"></i>Safe for bathing</li>
                </ul>
              </div>
            </div>
          </div>
        </div>

        <!-- Historical Data Chart -->
        <div class="row mb-4">
          <div class="col-12">
            <div class="chart-container">
              <h5 class="fw-bold mb-3">Water Quality Trends</h5>
              <canvas id="qualityChart" width="400" height="200"></canvas>
            </div>
          </div>
        </div>

        <!-- Actions -->
        <div class="row">
          <div class="col-12">
            <div class="quality-card">
              <h5 class="fw-bold mb-3">Actions</h5>
              <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#waterTestingModal">
                  <i class="bi bi-flask me-2"></i>Request Water Testing
                </button>
                <button class="btn btn-outline-warning" data-bs-toggle="modal" data-bs-target="#concernModal">
                  <i class="bi bi-exclamation-triangle me-2"></i>Report Concern
                </button>
                <button class="btn btn-outline-info" onclick="downloadReport()">
                  <i class="bi bi-download me-2"></i>Download Report
                </button>
              </div>
            </div>
          </div>
        </div>

      </div>
      <?php include 'partials/footer.php'; ?>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Water Quality Chart
const ctx = document.getElementById('qualityChart').getContext('2d');
const qualityChart = new Chart(ctx, {
  type: 'line',
  data: {
    labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
    datasets: [{
      label: 'pH Level',
      data: [7.1, 7.2, 7.3, 7.2, 7.1, 7.2],
      borderColor: '#4facfe',
      backgroundColor: 'rgba(79, 172, 254, 0.1)',
      tension: 0.4
    }, {
      label: 'Chlorine (mg/L)',
      data: [2.0, 2.1, 2.2, 2.1, 2.0, 2.1],
      borderColor: '#43e97b',
      backgroundColor: 'rgba(67, 233, 123, 0.1)',
      tension: 0.4
    }]
  },
  options: {
    responsive: true,
    plugins: {
      legend: {
        position: 'top',
      },
      title: {
        display: true,
        text: 'Water Quality Parameters Over Time'
      }
    },
    scales: {
      y: {
        beginAtZero: true
      }
    }
  }
});

function downloadReport() {
  // Implementation for downloading water quality report
  alert('Download functionality will be implemented here.');
}
</script>

<?php include 'partials/footer-scripts.php'; ?> 