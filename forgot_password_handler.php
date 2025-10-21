<?php
// Forgot Password Handler - AJAX endpoint for modal
header('Content-Type: text/plain');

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

    // Check if email exists in the users table (for all user types)
    $stmt = mysqli_prepare($conn, "SELECT id, username, full_name, email FROM users WHERE email = ? AND is_active = 1");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) === 1) {
        $user = mysqli_fetch_assoc($result);
        
        // Generate secure token and expiry
        $token = bin2hex(random_bytes(16));
        $expiry = date("Y-m-d H:i:s", strtotime("+1 hour"));

        // Check if reset_token and token_expiry columns exist in users table
        $checkColumns = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'reset_token'");
        if (mysqli_num_rows($checkColumns) == 0) {
            // Add reset_token column if it doesn't exist
            mysqli_query($conn, "ALTER TABLE users ADD COLUMN reset_token VARCHAR(32) NULL");
        }
        
        $checkExpiry = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'token_expiry'");
        if (mysqli_num_rows($checkExpiry) == 0) {
            // Add token_expiry column if it doesn't exist
            mysqli_query($conn, "ALTER TABLE users ADD COLUMN token_expiry DATETIME NULL");
        }

        // Update reset token and expiry in database
        $update = mysqli_prepare($conn, "UPDATE users SET reset_token = ?, token_expiry = ? WHERE email = ?");
        mysqli_stmt_bind_param($update, "sss", $token, $expiry, $email);
        mysqli_stmt_execute($update);

        // Prepare the reset password link
        $reset_link = "http://localhost/sanitary/reset_password.php?token=$token";

        // Send password reset email using Gmail SMTP
        $mail = new PHPMailer(true);
        try {
            // Load Gmail configuration
            require_once 'config/gmail_config.php';
            
            $mail->isSMTP();
            $mail->Host = MAIL_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = GMAIL_USERNAME;
            $mail->Password = GMAIL_APP_PASSWORD;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = MAIL_PORT;

            $mail->setFrom(GMAIL_USERNAME, 'Sanitary System Support');
            $mail->addAddress($email, $user['full_name'] ?: $user['username']);

            $mail->isHTML(true);
            $mail->Subject = 'Reset Your Sanitary System Account Password';
            $mail->Body = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
                    <div style='background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0;'>
                        <h2 style='margin: 0; font-size: 24px;'>Password Reset Request</h2>
                    </div>
                    <div style='background: #f8f9fa; padding: 30px; border-radius: 0 0 10px 10px;'>
                        <p style='font-size: 16px; color: #333; margin-bottom: 20px;'>Hello " . htmlspecialchars($user['full_name'] ?: $user['username']) . ",</p>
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

// If not POST request, return error
echo "error|Invalid request method.";
?>