<?php
// Field Worker/Admin Only Access
session_start();
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'field_worker', 'fhsis_super_admin'])) {
    header('Location: ../index.php');
    exit();
}

include '../db.php';

$training_result = null;
$training_type = $_POST['training_type'] ?? 'demo';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['start_training'])) {
    // Get Python executable path
    $python_path = 'C:\\Python313\\python.exe'; // Adjust if needed
    
    // Choose script based on training type
    if ($training_type === 'real') {
        $script_path = __DIR__ . '\\ai\\train_with_real_data.py';
        $training_name = 'Real Sensor Data';
    } else {
        $script_path = __DIR__ . '\\ai\\simple_train.py';
        $training_name = 'Demo Data';
    }
    
    // Execute Python training script
    $command = escapeshellcmd("$python_path $script_path");
    $output = shell_exec($command . ' 2>&1');
    
    $training_result = [
        'success' => strpos($output, 'TRAINING COMPLETE') !== false,
        'output' => $output,
        'timestamp' => date('Y-m-d H:i:s'),
        'type' => $training_name
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Train ML Models | Water Quality System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }
        .training-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 900px;
            margin: 0 auto;
        }
        .ai-badge {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 10px 20px;
            border-radius: 25px;
            font-weight: 600;
            display: inline-block;
            margin-bottom: 20px;
        }
        .training-option {
            border: 2px solid #e9ecef;
            border-radius: 15px;
            padding: 25px;
            margin: 15px 0;
            transition: all 0.3s;
            cursor: pointer;
        }
        .training-option:hover {
            border-color: #667eea;
            background: #f8f9ff;
            transform: translateY(-2px);
        }
        .training-option.selected {
            border-color: #667eea;
            background: #f0f4ff;
        }
        .output-box {
            background: #1e293b;
            color: #10b981;
            padding: 20px;
            border-radius: 10px;
            font-family: 'Courier New', monospace;
            font-size: 14px;
            max-height: 400px;
            overflow-y: auto;
            white-space: pre-wrap;
        }
        .btn-train {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 15px 40px;
            font-size: 18px;
            border-radius: 30px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-train:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4);
            color: white;
        }
        .info-box {
            background: #f0f4ff;
            border-left: 4px solid #667eea;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="training-card">
            <div class="text-center mb-4">
                <span class="ai-badge">
                    <i class="fas fa-brain me-2"></i> ML Model Training
                </span>
                <h2 class="mt-3">Train Water Quality Prediction Models</h2>
                <p class="text-muted">Choose your training method and start training your AI models</p>
            </div>

            <div class="mb-4">
                <a href="../field_worker_dashboard.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <?php if ($training_result): ?>
                <div class="alert alert-<?= $training_result['success'] ? 'success' : 'danger' ?> mb-4">
                    <div class="d-flex align-items-center mb-2">
                        <i class="fas fa-<?= $training_result['success'] ? 'check-circle' : 'exclamation-triangle' ?> me-2"></i>
                        <strong>Training <?= $training_result['success'] ? 'Completed Successfully!' : 'Failed' ?></strong>
                    </div>
                    <small>Type: <?= $training_result['type'] ?> | Time: <?= $training_result['timestamp'] ?></small>
                </div>
                
                <div class="mb-4">
                    <h5><i class="fas fa-terminal me-2"></i>Training Output:</h5>
                    <div class="output-box"><?= htmlspecialchars($training_result['output']) ?></div>
                </div>
            <?php endif; ?>

            <form method="POST">
                <h5 class="mb-3"><i class="fas fa-cog me-2"></i>Select Training Method:</h5>
                
                <label class="training-option" onclick="selectOption('demo')">
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="training_type" value="demo" id="demo" 
                               <?= $training_type === 'demo' ? 'checked' : '' ?>>
                        <label class="form-check-label w-100" for="demo">
                            <div class="d-flex align-items-start">
                                <div class="flex-shrink-0">
                                    <i class="fas fa-database fa-2x text-primary me-3"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <h6 class="mb-1">Demo Data Training ⚡</h6>
                                    <p class="text-muted mb-0">
                                        Quick training with synthetic data. Perfect for testing and development.
                                        <br><small>✓ Works immediately | ✓ 30 days of realistic data | ✓ 5-10 seconds</small>
                                    </p>
                                </div>
                            </div>
                        </label>
                    </div>
                </label>

                <label class="training-option" onclick="selectOption('real')">
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="training_type" value="real" id="real"
                               <?= $training_type === 'real' ? 'checked' : '' ?>>
                        <label class="form-check-label w-100" for="real">
                            <div class="d-flex align-items-start">
                                <div class="flex-shrink-0">
                                    <i class="fas fa-microchip fa-2x text-success me-3"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <h6 class="mb-1">Real Sensor Data Training 🎯</h6>
                                    <p class="text-muted mb-0">
                                        Train with actual sensor readings from your database. Best accuracy!
                                        <br><small>✓ Uses real patterns | ✓ Requires 50+ readings | ✓ Production ready</small>
                                    </p>
                                </div>
                            </div>
                        </label>
                    </div>
                </label>

                <div class="info-box mt-4">
                    <h6><i class="fas fa-info-circle me-2"></i>What will be trained:</h6>
                    <ul class="mb-0">
                        <li><strong>TDS Model:</strong> Random Forest Regressor (200 trees, max depth 15)</li>
                        <li><strong>Turbidity Model:</strong> Gradient Boosting Regressor (200 estimators)</li>
                        <li><strong>Features:</strong> Time patterns, lagged values, rolling averages, sensor readings</li>
                    </ul>
                </div>

                <div class="text-center mt-4">
                    <button type="submit" name="start_training" class="btn btn-train">
                        <i class="fas fa-rocket me-2"></i> Start Training Now
                    </button>
                </div>
            </form>

            <div class="mt-5 pt-4 border-top">
                <h6><i class="fas fa-chart-line me-2"></i>After Training:</h6>
                <div class="d-grid gap-2 d-md-flex">
                    <a href="predictive_dashboard.php" class="btn btn-outline-primary">
                        <i class="fas fa-eye me-2"></i> View Predictions Dashboard
                    </a>
                    <a href="../field_worker_water_quality_enhanced.php" class="btn btn-outline-secondary">
                        <i class="fas fa-tint me-2"></i> Water Quality Monitor
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        function selectOption(type) {
            document.getElementById(type).checked = true;
            document.querySelectorAll('.training-option').forEach(opt => {
                opt.classList.remove('selected');
            });
            event.currentTarget.classList.add('selected');
        }
    </script>
</body>
</html>

