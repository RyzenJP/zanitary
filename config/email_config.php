<?php
/**
 * Email Configuration
 * This file contains email templates and configuration settings
 */

// Email Templates
define('EMAIL_TEMPLATES', [
    'appointment_approved' => [
        'subject' => 'Appointment Approved - Sanitary Management System',
        'body' => '
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #28a745; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; background: #f8f9fa; }
                .footer { padding: 20px; text-align: center; color: #666; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h2>✅ Appointment Approved</h2>
                </div>
                <div class="content">
                    <p>Dear {client_name},</p>
                    <p>Great news! Your appointment has been <strong>approved</strong>.</p>
                    <p><strong>Appointment Details:</strong></p>
                    <ul>
                        <li><strong>Date:</strong> {appointment_date}</li>
                        <li><strong>Time:</strong> {appointment_time}</li>
                        <li><strong>Purpose:</strong> {purpose}</li>
                        <li><strong>Location:</strong> {location}</li>
                    </ul>
                    <p>Please arrive on time for your appointment. If you have any questions, please contact us.</p>
                </div>
                <div class="footer">
                    <p>Sanitary Management System<br>
                    This is an automated message. Please do not reply to this email.</p>
                </div>
            </div>
        </body>
        </html>'
    ],
    
    'appointment_rejected' => [
        'subject' => 'Appointment Rejected - Sanitary Management System',
        'body' => '
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #dc3545; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; background: #f8f9fa; }
                .footer { padding: 20px; text-align: center; color: #666; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h2>❌ Appointment Rejected</h2>
                </div>
                <div class="content">
                    <p>Dear {client_name},</p>
                    <p>We regret to inform you that your appointment has been <strong>rejected</strong>.</p>
                    <p><strong>Appointment Details:</strong></p>
                    <ul>
                        <li><strong>Date:</strong> {appointment_date}</li>
                        <li><strong>Time:</strong> {appointment_time}</li>
                        <li><strong>Purpose:</strong> {purpose}</li>
                        <li><strong>Location:</strong> {location}</li>
                    </ul>
                    <p>You may submit a new appointment request at a different time. If you have any questions, please contact us.</p>
                </div>
                <div class="footer">
                    <p>Sanitary Management System<br>
                    This is an automated message. Please do not reply to this email.</p>
                </div>
            </div>
        </body>
        </html>'
    ],
    
    'appointment_rescheduled' => [
        'subject' => 'Appointment Rescheduled - Sanitary Management System',
        'body' => '
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #ffc107; color: #333; padding: 20px; text-align: center; }
                .content { padding: 20px; background: #f8f9fa; }
                .footer { padding: 20px; text-align: center; color: #666; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h2>🔄 Appointment Rescheduled</h2>
                </div>
                <div class="content">
                    <p>Dear {client_name},</p>
                    <p>Your appointment has been <strong>rescheduled</strong>.</p>
                    <p><strong>New Appointment Details:</strong></p>
                    <ul>
                        <li><strong>Date:</strong> {appointment_date}</li>
                        <li><strong>Time:</strong> {appointment_time}</li>
                        <li><strong>Purpose:</strong> {purpose}</li>
                        <li><strong>Location:</strong> {location}</li>
                    </ul>
                    <p>Please note the new date and time. If you have any questions, please contact us.</p>
                </div>
                <div class="footer">
                    <p>Sanitary Management System<br>
                    This is an automated message. Please do not reply to this email.</p>
                </div>
            </div>
        </body>
        </html>'
    ]
]);

// Email Configuration
define('EMAIL_FROM_NAME', 'Sanitary Management System');
define('EMAIL_FROM_EMAIL', 'noreply@sanitarysystem.com');
define('EMAIL_REPLY_TO', 'noreply@sanitarysystem.com');

// SMTP Configuration (if using SMTP)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-email@gmail.com');
define('SMTP_PASSWORD', 'your-app-password');
define('SMTP_ENCRYPTION', 'tls');

// Email Settings
define('EMAIL_ENABLED', true);
define('EMAIL_DEBUG', false);
define('EMAIL_LOG_ATTEMPTS', true);
?>