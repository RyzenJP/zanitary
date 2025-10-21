<?php
session_start();

// Check if already logged in
if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'bhw') {
    header("Location: bhw_dashboard.php");
    exit();
}

$error = '';

// Handle login
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = "Please enter both username and password";
    } else {
        // Check against users table for BHW role
        include 'db.php';
        
        $stmt = $conn->prepare("SELECT id, username, name, email, password, is_active FROM users WHERE (username = ? OR email = ?) AND role = 'bhw'");
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result && $result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            // Check if account is active
            if (!$user['is_active']) {
                $error = "Account is deactivated. Please contact an administrator.";
            } elseif (password_verify($password, $user['password'])) {
                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = 'bhw';
                $_SESSION['bhw_id'] = $user['id'];
                $_SESSION['bhw_name'] = $user['name'];
                $_SESSION['bhw_username'] = $user['username'];
                
                // Log successful login
                error_log("BHW Login successful: " . $user['username']);
                
                header("Location: bhw_dashboard.php");
                exit();
            } else {
                $error = "Invalid password";
            }
        } else {
            $error = "Invalid username or user not found";
        }
        $stmt->close();
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BHW Login - Sanitary Management System</title>
    
    <!-- Security Meta Tags -->
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .login-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            max-width: 400px;
            width: 100%;
            padding: 40px;
        }
        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .login-header h2 {
            color: #333;
            font-weight: 600;
            margin-bottom: 10px;
        }
        .login-header p {
            color: #666;
            font-size: 14px;
        }
        .form-control {
            border: 2px solid #e1e5e9;
            border-radius: 10px;
            padding: 12px 15px;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .btn-login {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 10px;
            padding: 12px;
            font-weight: 600;
            color: white;
            width: 100%;
            transition: all 0.3s ease;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        .alert {
            border-radius: 10px;
            border: none;
        }
        .icon-container {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }
        .icon-container i {
            font-size: 35px;
            color: white;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="login-header">
            <div class="icon-container">
                <i class="fas fa-user-md"></i>
            </div>
            <h2>BHW Login</h2>
            <p>Barangay Health Worker Access</p>
        </div>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" autocomplete="off">
            <!-- Hidden dummy fields to trick browser autofill -->
            <input type="text" style="display:none;" autocomplete="username">
            <input type="password" style="display:none;" autocomplete="current-password">
            
            <div class="mb-3">
                <label for="username" class="form-label">Username</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-user"></i></span>
                    <input type="text" class="form-control" id="username" name="username" 
                           autocomplete="new-password" autocorrect="off" autocapitalize="off" 
                           spellcheck="false" data-form-type="other" required>
                </div>
            </div>
            
            <div class="mb-4">
                <label for="password" class="form-label">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                    <input type="password" class="form-control" id="password" name="password" 
                           autocomplete="new-password" autocorrect="off" autocapitalize="off" 
                           spellcheck="false" data-form-type="other" required>
                </div>
            </div>
            
            <button type="submit" class="btn btn-login">
                <i class="fas fa-sign-in-alt me-2"></i>
                Login
            </button>
        </form>
        
        <div class="text-center mt-4">
            <a href="index.php" class="text-decoration-none" style="color: #667eea;">
                <i class="fas fa-arrow-left me-1"></i>
                Back to Main Login
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Enhanced Security Enhancement Script -->
    <script>
    // Security Enhancement Script for BHW Login - Enhanced Version with Aggressive Autofill Prevention
    document.addEventListener('DOMContentLoaded', function() {
        const usernameField = document.getElementById('username');
        const passwordField = document.getElementById('password');
        
        // Function to aggressively clear login fields
        function clearLoginFields() {
            if (usernameField) {
                usernameField.value = '';
                usernameField.setAttribute('value', '');
                // Change input type temporarily to clear autofill
                const originalType = usernameField.type;
                usernameField.type = 'password';
                usernameField.type = originalType;
                // Trigger multiple events to clear any cached data
                usernameField.dispatchEvent(new Event('input', { bubbles: true }));
                usernameField.dispatchEvent(new Event('change', { bubbles: true }));
                usernameField.dispatchEvent(new Event('blur', { bubbles: true }));
            }
            if (passwordField) {
                passwordField.value = '';
                passwordField.setAttribute('value', '');
                // Trigger multiple events to clear any cached data
                passwordField.dispatchEvent(new Event('input', { bubbles: true }));
                passwordField.dispatchEvent(new Event('change', { bubbles: true }));
                passwordField.dispatchEvent(new Event('blur', { bubbles: true }));
            }
        }
        
        // Function to prevent autofill more aggressively
        function preventAutofill() {
            // Change autocomplete attributes dynamically
            if (usernameField) {
                usernameField.setAttribute('autocomplete', 'new-password');
                usernameField.setAttribute('data-lpignore', 'true');
            }
            if (passwordField) {
                passwordField.setAttribute('autocomplete', 'new-password');
                passwordField.setAttribute('data-lpignore', 'true');
            }
            
            // Add random attributes to confuse autofill
            const randomAttr = 'autofill_' + Math.random().toString(36).substr(2, 9);
            if (usernameField) usernameField.setAttribute(randomAttr, 'true');
            if (passwordField) passwordField.setAttribute(randomAttr, 'true');
        }
        
        // Clear on initial load
        clearLoginFields();
        preventAutofill();
        
        // Check URL parameters for logout
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('logout') || urlParams.has('expired') || urlParams.has('timeout')) {
            // Multiple clearing attempts to ensure fields are empty
            clearLoginFields();
            setTimeout(clearLoginFields, 100);
            setTimeout(clearLoginFields, 500);
            setTimeout(preventAutofill, 100);
            
            // Clean URL without reloading
            if (window.history && window.history.replaceState) {
                const cleanUrl = window.location.pathname + window.location.hash;
                window.history.replaceState({}, document.title, cleanUrl);
            }
        }
        
        // Enhanced security clearing
        window.addEventListener('beforeunload', function() {
            clearLoginFields();
            preventAutofill();
        });
        
        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                setTimeout(clearLoginFields, 100);
                setTimeout(preventAutofill, 100);
            }
        });
        
        // Periodic clearing to prevent autofill
        setInterval(function() {
            if (usernameField && usernameField.value === '' && passwordField && passwordField.value === '') {
                // Only run prevention if fields are already empty
                preventAutofill();
            }
        }, 2000);
        
        // Clear any cached form data
        if (window.history && window.history.replaceState) {
            window.history.replaceState({}, document.title, window.location.pathname);
        }
        
        // Additional prevention on focus events
        if (usernameField) {
            usernameField.addEventListener('focus', function() {
                setTimeout(clearLoginFields, 50);
            });
        }
        if (passwordField) {
            passwordField.addEventListener('focus', function() {
                setTimeout(clearLoginFields, 50);
            });
        }
    });
    </script>
</body>
</html>
