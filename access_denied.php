<?php
session_start();
$module = $_GET['module'] ?? 'system';
$user_role = $_SESSION['role'] ?? 'guest';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Access Denied</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .access-denied-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 50px;
            max-width: 600px;
            text-align: center;
        }
        .icon-container {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 30px;
        }
        .icon-container i {
            font-size: 3rem;
            color: white;
        }
        h1 {
            color: #ef4444;
            font-weight: 700;
            margin-bottom: 20px;
        }
        .btn-home {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 12px 30px;
            font-weight: 600;
            transition: transform 0.3s ease;
        }
        .btn-home:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
    </style>
</head>
<body>
    <div class="access-denied-container">
        <div class="icon-container">
            <i class="fas fa-shield-alt"></i>
        </div>
        
        <h1><i class="fas fa-exclamation-triangle"></i> Access Denied</h1>
        
        <?php 
        $reason = $_GET['reason'] ?? 'unauthorized_role';
        
        if ($reason === 'not_verified' && $user_role === 'client'): ?>
            <p class="lead text-muted mb-4">
                Your account needs to be verified by an administrator before you can access the <strong><?= htmlspecialchars(ucfirst($module)) ?> Module</strong>.
            </p>
            
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> 
                <strong>Verification Pending</strong><br>
                Your account is currently awaiting verification by the administrator. Once verified, you will be able to access water quality data and other features.
            </div>
            
            <p class="text-muted">
                Please contact the administrator to expedite your account verification.
            </p>
        <?php else: ?>
            <p class="lead text-muted mb-4">
                Sorry, you don't have permission to access the <strong><?= htmlspecialchars(ucfirst($module)) ?> Module</strong>.
            </p>
            
            <div class="alert alert-warning">
                <i class="fas fa-info-circle"></i> 
                Your current role: <strong><?= htmlspecialchars(ucfirst($user_role)) ?></strong><br>
                <?php if ($module === 'sensor'): ?>
                    This module is available to <strong>Admins, Field Workers, and Verified Clients</strong>.
                <?php else: ?>
                    This module has restricted access.
                <?php endif; ?>
            </div>
            
            <p class="text-muted">
                If you believe this is an error, please contact your system administrator.
            </p>
        <?php endif; ?>
        
        <div class="mt-4">
            <?php if ($user_role === 'admin'): ?>
                <a href="dashboard.php" class="btn btn-primary btn-home">
                    <i class="fas fa-home me-2"></i> Go to Admin Dashboard
                </a>
            <?php elseif ($user_role === 'field_worker'): ?>
                <a href="field_worker_dashboard.php" class="btn btn-primary btn-home">
                    <i class="fas fa-home me-2"></i> Go to Dashboard
                </a>
            <?php elseif ($user_role === 'client'): ?>
                <a href="client_dashboard_main.php" class="btn btn-primary btn-home">
                    <i class="fas fa-home me-2"></i> Go to Dashboard
                </a>
            <?php else: ?>
                <a href="index.php" class="btn btn-primary btn-home">
                    <i class="fas fa-sign-in-alt me-2"></i> Go to Login
                </a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>


