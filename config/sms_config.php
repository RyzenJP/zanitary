<?php
/**
 * SMS Configuration
 * This file contains SMS service configuration and templates
 */

// SMS Service Configuration
define('SMS_ENABLED', false); // Set to true when SMS service is configured
define('SMS_DEBUG', true);
define('SMS_PRODUCTION_MODE', false);
define('SMS_FALLBACK_EMAIL', true); // Send email if SMS fails

// Twilio Configuration
define('TWILIO_ACCOUNT_SID', 'your_twilio_account_sid');
define('TWILIO_AUTH_TOKEN', 'your_twilio_auth_token');
define('TWILIO_PHONE_NUMBER', '+1234567890');

// Vonage (Nexmo) Configuration
define('VONAGE_API_KEY', 'your_vonage_api_key');
define('VONAGE_API_SECRET', 'your_vonage_api_secret');
define('VONAGE_FROM_NUMBER', '1234567890');

// SMS Templates
define('SMS_TEMPLATES', [
    'appointment_approved' => 'Your appointment has been approved for {appointment_date} at {appointment_time}. Location: {location}. - Sanitary Management System',
    'appointment_rejected' => 'Your appointment request has been rejected. Please submit a new request at a different time. - Sanitary Management System',
    'appointment_rescheduled' => 'Your appointment has been rescheduled to {appointment_date} at {appointment_time}. Location: {location}. - Sanitary Management System'
]);

// SMS Settings
define('SMS_RETRY_ATTEMPTS', 3);
define('SMS_RETRY_DELAY', 5); // seconds
define('SMS_MAX_LENGTH', 160);
define('SMS_COUNTRY_CODE', '+63'); // Philippines country code
?>