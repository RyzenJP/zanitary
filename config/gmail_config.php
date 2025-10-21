<?php
/**
 * Gmail Configuration
 * This file contains Gmail SMTP settings and credentials
 */

// Gmail SMTP Configuration
define('GMAIL_USERNAME', 'your-email@gmail.com'); // Replace with your Gmail address
define('GMAIL_APP_PASSWORD', 'your-app-password'); // Replace with your Gmail App Password
define('GMAIL_FROM_EMAIL', 'your-email@gmail.com'); // Replace with your Gmail address
define('GMAIL_FROM_NAME', 'Sanitary Management System');

// SMTP Settings
define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_PORT', 587);
define('MAIL_USERNAME', GMAIL_USERNAME);
define('MAIL_PASSWORD', GMAIL_APP_PASSWORD);
define('MAIL_FROM_EMAIL', GMAIL_FROM_EMAIL);
define('MAIL_FROM_NAME', GMAIL_FROM_NAME);
define('MAIL_ENCRYPTION', 'tls');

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
?>