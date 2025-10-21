<?php
// Field Worker Only Access
include 'auth_check.php';
include '../db.php';

// Handle AI prediction trigger
$prediction_result = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['trigger_prediction'])) {
    // Get Python executable path
    $python_path = 'C:\\Python313\\python.exe'; // Adjust if needed
    $script_path = __DIR__ . '\\ai\\predict_real_data.py';
    
    // Execute Python script
    $command = escapeshellcmd("$python_path $script_path");
    $output = shell_exec($command . ' 2>&1');
    
    $prediction_result = [
        'success' => strpos($output, 'error') === false,
        'output' => $output,
        'timestamp' => date('Y-m-d H:i:s')
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Water Quality Prediction | Field Worker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: #f8fafc;
            padding: 20px;
        }
        .prediction-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .ai-badge {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="mb-4">
            <a href="../field_worker_water_quality.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left"></i> Back to Water Quality
            </a>
        </div>
        
        <div class="prediction-card">
            <h2><span class="ai-badge"><i class="fas fa-brain"></i> AI</span> Water Quality Prediction</h2>
            <p class="text-muted">Use machine learning to predict future water quality trends</p>
            
            <form method="POST">
                <button type="submit" name="trigger_prediction" class="btn btn-primary btn-lg mt-3">
                    <i class="fas fa-magic"></i> Run AI Prediction
                </button>
            </form>
            
            <?php if ($prediction_result): ?>
                <div class="mt-4">
                    <?php if ($prediction_result['success']): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i> Prediction completed successfully!
                            <small class="d-block mt-2">Timestamp: <?= $prediction_result['timestamp'] ?></small>
                        </div>
                        <pre class="bg-light p-3 rounded"><?= htmlspecialchars($prediction_result['output']) ?></pre>
                    <?php else: ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle"></i> Prediction failed
                        </div>
                        <pre class="bg-light p-3 rounded"><?= htmlspecialchars($prediction_result['output']) ?></pre>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
