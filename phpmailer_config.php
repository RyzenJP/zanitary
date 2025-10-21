<?php
/**
 * PHPMailer Configuration
 * Following YouTube tutorial best practices
 */

// Gmail SMTP Configuration
define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_PORT', 587);
define('MAIL_USERNAME', 'britaniarj5@gmail.com'); // Your Gmail address
define('MAIL_PASSWORD', 'retypenew12345'); // Your Gmail App Password
define('MAIL_FROM_EMAIL', 'britaniarj5@gmail.com');
define('MAIL_FROM_NAME', 'Sanitary System Admin');
define('MAIL_ENCRYPTION', 'tls'); // tls or ssl

// PHPMailer Settings
define('MAIL_DEBUG', 0); // 0 = off, 1 = client messages, 2 = client and server messages
define('MAIL_SMTP_AUTH', true);
define('MAIL_SMTP_SECURE', 'tls');

// Email Templates
define('EMAIL_TEMPLATES', [
    'appointment_approved' => [
        'subject' => '✅ Appointment Approved - {date} at {time}',
        'body' => '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Appointment Approved</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; }
                .header { background: linear-gradient(135deg, #28a745, #20c997); color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 10px 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
                .appointment-details { background: white; padding: 20px; border-radius: 8px; border-left: 4px solid #28a745; margin: 20px 0; }
                .reminders { background: #e3f2fd; padding: 20px; border-radius: 8px; margin: 20px 0; }
                .footer { text-align: center; margin-top: 30px; padding-top: 20px; border-top: 1px solid #dee2e6; color: #6c757d; }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>✅ Appointment Approved</h1>
            </div>
            <div class="content">
                <p>Dear Client,</p>
                <p>Great news! Your appointment request has been <strong style="color: #28a745;">APPROVED</strong>.</p>
                
                <div class="appointment-details">
                    <h3 style="margin-top: 0; color: #28a745;">📅 Appointment Details:</h3>
                    <p><strong>Date:</strong> {date}</p>
                    <p><strong>Time:</strong> {time}</p>
                </div>
                
                <div class="reminders">
                    <h3 style="margin-top: 0; color: #1976d2;">📋 Important Reminders:</h3>
                    <ul>
                        <li>Please arrive 10 minutes early</li>
                        <li>Bring any required documents</li>
                        <li>Contact us if you need to reschedule</li>
                    </ul>
                </div>
                
                <p>Thank you for choosing our services!</p>
                
                <div class="footer">
                    <p>Best regards,<br><strong>Sanitary System Team</strong></p>
                </div>
            </div>
        </body>
        </html>'
    ],
    'appointment_rejected' => [
        'subject' => '❌ Appointment Update - {date} at {time}',
        'body' => '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Appointment Update</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; }
                .header { background: linear-gradient(135deg, #dc3545, #e74c3c); color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 10px 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
                .reason { background: white; padding: 20px; border-radius: 8px; border-left: 4px solid #dc3545; margin: 20px 0; }
                .suggestions { background: #fff3cd; padding: 20px; border-radius: 8px; margin: 20px 0; }
                .footer { text-align: center; margin-top: 30px; padding-top: 20px; border-top: 1px solid #dee2e6; color: #6c757d; }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>❌ Appointment Update</h1>
            </div>
            <div class="content">
                <p>Dear Client,</p>
                <p>We regret to inform you that your appointment request has been <strong style="color: #dc3545;">REJECTED</strong>.</p>
                
                <div class="reason">
                    <h3 style="margin-top: 0; color: #dc3545;">📝 Reason:</h3>
                    <p>{reason}</p>
                </div>
                
                <div class="suggestions">
                    <h3 style="margin-top: 0; color: #856404;">💡 What you can do:</h3>
                    <ul>
                        <li>Contact us to reschedule for a different time</li>
                        <li>Check our available slots</li>
                        <li>Call us for assistance</li>
                    </ul>
                </div>
                
                <p>We apologize for any inconvenience and look forward to serving you soon.</p>
                
                <div class="footer">
                    <p>Best regards,<br><strong>Sanitary System Team</strong></p>
                </div>
            </div>
        </body>
        </html>'
    ],
    'appointment_rescheduled' => [
        'subject' => '🔄 Appointment Rescheduled - New Date: {new_date} at {new_time}',
        'body' => '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Appointment Rescheduled</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; }
                .header { background: linear-gradient(135deg, #ffc107, #ff9800); color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 10px 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
                .appointment-details { background: white; padding: 20px; border-radius: 8px; border-left: 4px solid #ffc107; margin: 20px 0; }
                .important { background: #e1f5fe; padding: 20px; border-radius: 8px; margin: 20px 0; }
                .footer { text-align: center; margin-top: 30px; padding-top: 20px; border-top: 1px solid #dee2e6; color: #6c757d; }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>🔄 Appointment Rescheduled</h1>
            </div>
            <div class="content">
                <p>Dear Client,</p>
                <p>Your appointment has been <strong style="color: #ffc107;">RESCHEDULED</strong>.</p>
                
                <div class="appointment-details">
                    <h3 style="margin-top: 0; color: #ffc107;">📅 New Appointment Details:</h3>
                    <p><strong>New Date:</strong> {new_date}</p>
                    <p><strong>New Time:</strong> {new_time}</p>
                </div>
                
                <div class="important">
                    <h3 style="margin-top: 0; color: #0277bd;">⚠️ Important:</h3>
                    <ul>
                        <li>Please confirm this new time by replying to this email</li>
                        <li>Arrive 10 minutes early for your appointment</li>
                        <li>Contact us if this time doesn\'t work for you</li>
                    </ul>
                </div>
                
                <p>Thank you for your understanding!</p>
                
                <div class="footer">
                    <p>Best regards,<br><strong>Sanitary System Team</strong></p>
                </div>
            </div>
        </body>
        </html>'
    ]
]);

// Error reporting for debugging
if (MAIL_DEBUG > 0) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}
?>
