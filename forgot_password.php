<?php
// Include your DB connection file
require_once 'db.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once 'phpmailer/Exception.php';
require_once 'phpmailer/PHPMailer.php';
require_once 'phpmailer/SMTP.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST['email'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "error|Please enter a valid email address.";
        exit;
    }

    // Check if email exists in the clients table (using your existing table structure)
    $stmt = mysqli_prepare($conn, "SELECT client_id, name FROM clients WHERE email = ?");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) === 1) {
        $client = mysqli_fetch_assoc($result);
        
        // Generate secure token and expiry
        $token = bin2hex(random_bytes(16));
        $expiry = date("Y-m-d H:i:s", strtotime("+1 hour"));

        // First, let's check if reset_token and token_expiry columns exist
        $checkColumns = mysqli_query($conn, "SHOW COLUMNS FROM clients LIKE 'reset_token'");
        if (mysqli_num_rows($checkColumns) == 0) {
            // Add reset_token column if it doesn't exist
            mysqli_query($conn, "ALTER TABLE clients ADD COLUMN reset_token VARCHAR(32) NULL");
        }
        
        $checkExpiry = mysqli_query($conn, "SHOW COLUMNS FROM clients LIKE 'token_expiry'");
        if (mysqli_num_rows($checkExpiry) == 0) {
            // Add token_expiry column if it doesn't exist
            mysqli_query($conn, "ALTER TABLE clients ADD COLUMN token_expiry DATETIME NULL");
        }

        // Update reset token and expiry in database
        $update = mysqli_prepare($conn, "UPDATE clients SET reset_token = ?, token_expiry = ? WHERE email = ?");
        mysqli_stmt_bind_param($update, "sss", $token, $expiry, $email);
        mysqli_stmt_execute($update);

        // Prepare the reset password link (use your domain)
        $reset_link = "http://localhost/sanitary/reset_password.php?token=$token";

        // Send password reset email using Gmail SMTP (using your existing Gmail config)
        $mail = new PHPMailer(true);
        try {
            // Load Gmail configuration
            require_once 'config/gmail_config.php';
            
            $mail->isSMTP();
            $mail->Host = GMAIL_SMTP_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = GMAIL_USERNAME;
            $mail->Password = GMAIL_APP_PASSWORD;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port = GMAIL_SMTP_PORT;

            $mail->setFrom(GMAIL_USERNAME, 'Sanitary System Support');
            $mail->addAddress($email, $client['name']);

            $mail->isHTML(true);
            $mail->Subject = 'Reset Your Sanitary System Account Password';
            $mail->Body = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
                    <div style='background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0;'>
                        <h2 style='margin: 0; font-size: 24px;'>Password Reset Request</h2>
                    </div>
                    <div style='background: #f8f9fa; padding: 30px; border-radius: 0 0 10px 10px;'>
                        <p style='font-size: 16px; color: #333; margin-bottom: 20px;'>Hello " . htmlspecialchars($client['name']) . ",</p>
                        <p style='font-size: 16px; color: #333; margin-bottom: 20px;'>We received a request to reset your password for your Sanitary System account.</p>
                        <p style='font-size: 16px; color: #333; margin-bottom: 20px;'>Click the button below to choose a new password:</p>
                        <div style='text-align: center; margin: 30px 0;'>
                            <a href='$reset_link' style='background: #007BFF; color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; font-size: 16px; display: inline-block;'>Reset Password</a>
                        </div>
                        <p style='font-size: 14px; color: #666; margin-bottom: 20px;'>Or copy and paste this link in your browser:</p>
                        <p style='font-size: 14px; color: #007BFF; word-break: break-all; background: #f1f1f1; padding: 10px; border-radius: 5px;'>$reset_link</p>
                        <p style='font-size: 14px; color: #666; margin-bottom: 20px;'><strong>This link will expire in 1 hour.</strong></p>
                        <p style='font-size: 14px; color: #666; margin-bottom: 20px;'>If you didn't request this password reset, please ignore this message.</p>
                        <hr style='border: none; border-top: 1px solid #ddd; margin: 30px 0;'>
                        <p style='font-size: 14px; color: #666; text-align: center;'>Thank you,<br><strong>The Sanitary System Team</strong></p>
                    </div>
                </div>
            ";
            $mail->AltBody = "Reset your password using this link: $reset_link";

            if ($mail->send()) {
                echo "success|Password reset link has been sent to your email address.";
            } else {
                echo "error|Failed to send password reset email. Please try again.";
            }
        } catch (Exception $e) {
            echo "error|Failed to send password reset email: " . $mail->ErrorInfo;
        }
    } else {
        echo "error|No account found with that email address.";
    }
    mysqli_stmt_close($stmt);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Sanitary System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .forgot-password-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            padding: 40px;
            width: 100%;
            max-width: 450px;
            margin: 20px;
        }
        .logo-section {
            text-align: center;
            margin-bottom: 30px;
        }
        .logo-section img {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            margin-bottom: 15px;
        }
        .form-control {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            padding: 12px 15px;
            font-size: 16px;
            transition: all 0.3s ease;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 10px;
            padding: 12px 30px;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }
        .back-to-login {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        .back-to-login:hover {
            color: #764ba2;
            text-decoration: underline;
        }
        .alert {
            border-radius: 10px;
            border: none;
            padding: 15px 20px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="forgot-password-card">
        <div class="logo-section">
            <img src="DOH.png" alt="DOH Logo" class="img-fluid">
            <h2 class="mb-0" style="color: #333; font-weight: 700;">Forgot Password</h2>
            <p class="text-muted mt-2">Enter your email to reset your password</p>
        </div>

        <div id="alert-container"></div>

        <form id="forgotPasswordForm">
            <div class="mb-4">
                <label for="email" class="form-label fw-semibold">Email Address</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0">
                        <i class="bi bi-envelope text-muted"></i>
                    </span>
                    <input type="email" class="form-control border-start-0" id="email" name="email" 
                           placeholder="Enter your email address" required>
                </div>
            </div>

            <div class="d-grid mb-4">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="bi bi-send me-2"></i>Send Reset Link
                </button>
            </div>

            <div class="text-center">
                <a href="index.php" class="back-to-login">
                    <i class="bi bi-arrow-left me-1"></i>Back to Login
                </a>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('forgotPasswordForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const email = document.getElementById('email').value;
            const alertContainer = document.getElementById('alert-container');
            
            if (!email) {
                showAlert('Please enter your email address.', 'danger');
                return;
            }
            
            // Show loading state
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="bi bi-hourglass-split me-2"></i>Sending...';
            submitBtn.disabled = true;
            
            // Send AJAX request
            fetch('forgot_password.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'email=' + encodeURIComponent(email)
            })
            .then(response => response.text())
            .then(data => {
                const [status, message] = data.split('|');
                
                if (status === 'success') {
                    showAlert(message, 'success');
                    document.getElementById('forgotPasswordForm').reset();
                } else {
                    showAlert(message, 'danger');
                }
            })
            .catch(error => {
                showAlert('An error occurred. Please try again.', 'danger');
            })
            .finally(() => {
                // Reset button state
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        });
        
        function showAlert(message, type) {
            const alertContainer = document.getElementById('alert-container');
            alertContainer.innerHTML = `
                <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                    <i class="bi bi-${type === 'success' ? 'check-circle' : 'exclamation-triangle'} me-2"></i>
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `;
        }
    </script>
</body>
</html>
