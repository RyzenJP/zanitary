# PHPMailer Integration Setup Guide

## Overview
This guide will help you set up PHPMailer integration following YouTube tutorial best practices for sending appointment notifications to clients.

## Files Created
- `phpmailer_config.php` - Configuration file with Gmail SMTP settings
- `includes/PHPMailerService.php` - Main service class for sending emails
- `test_phpmailer_integration.php` - Test page to verify integration
- Updated `client.php` - Integrated PHPMailer service

## Setup Steps

### 1. Configure Gmail App Password
1. Go to [Google App Passwords](https://myaccount.google.com/apppasswords)
2. Generate a new App Password for "Mail"
3. Copy the 16-character password (no spaces)

### 2. Update Configuration
Edit `phpmailer_config.php`:
```php
define('MAIL_USERNAME', 'your-gmail@gmail.com');
define('MAIL_PASSWORD', 'your-16-character-app-password');
```

### 3. Test Integration
Visit: `http://localhost/sanitary/test_phpmailer_integration.php`

## Features

### Email Templates
- **Appointment Approved**: Green-themed email with appointment details
- **Appointment Rejected**: Red-themed email with rejection reason
- **Appointment Rescheduled**: Yellow-themed email with new date/time

### PHPMailer Service Methods
- `sendEmail($to, $subject, $body)` - Send custom email
- `sendAppointmentApproval($appointmentId)` - Send approval notification
- `sendAppointmentRejection($appointmentId, $reason)` - Send rejection notification
- `sendAppointmentReschedule($appointmentId, $newDate, $newTime)` - Send reschedule notification

### Database Integration
- Logs all email attempts to `email_logs` table
- Fetches appointment and client details automatically
- Error handling and logging

## Testing

### Test Configuration
```php
$phpmailerService = new PHPMailerService($conn);
$result = $phpmailerService->testConfiguration();
```

### Test Simple Email
```php
$result = $phpmailerService->sendEmail(
    'client@gmail.com',
    'Test Subject',
    '<h1>Test Email</h1>'
);
```

### Test Appointment Notifications
```php
// Test approval
$result = $phpmailerService->sendAppointmentApproval($appointmentId);

// Test rejection
$result = $phpmailerService->sendAppointmentRejection($appointmentId, 'Reason');

// Test reschedule
$result = $phpmailerService->sendAppointmentReschedule($appointmentId, '2024-01-15', '10:00:00');
```

## Integration with Admin Panel

The PHPMailer service is automatically integrated into the admin panel (`client.php`):

1. **Approve Appointment**: Sends approval email to client
2. **Reject Appointment**: Sends rejection email with reason
3. **Reschedule Appointment**: Sends reschedule email with new date/time

## Error Handling

- All email attempts are logged to database
- Error messages are logged to PHP error log
- Graceful fallback if email sending fails
- Detailed error reporting for debugging

## Security Features

- CSRF protection on forms
- Input validation and sanitization
- Secure SMTP connection with TLS
- App Password authentication (not regular password)

## Troubleshooting

### Common Issues
1. **"Could not authenticate"**: Check Gmail App Password
2. **"Connection refused"**: Check SMTP settings
3. **"Recipient not found"**: Verify client email addresses

### Debug Mode
Enable debug mode in `phpmailer_config.php`:
```php
define('MAIL_DEBUG', 2); // 0 = off, 1 = client, 2 = client and server
```

### Check Logs
- PHP error log for general errors
- `email_logs` table for email attempt history
- SMTP debug output when debug mode is enabled

## Best Practices

1. **Use App Passwords**: Never use regular Gmail passwords
2. **Enable 2FA**: Required for App Passwords
3. **Test First**: Always test before going live
4. **Monitor Logs**: Check email logs regularly
5. **Handle Errors**: Implement proper error handling
6. **Rate Limiting**: Be mindful of Gmail sending limits

## Support

If you encounter issues:
1. Check the test page: `test_phpmailer_integration.php`
2. Verify Gmail App Password configuration
3. Check PHP error logs
4. Test SMTP connection manually
5. Verify client email addresses in database

## Success Indicators

✅ PHPMailer configuration loads without errors
✅ SMTP connection test passes
✅ Simple email test succeeds
✅ Appointment notification tests work
✅ Clients receive emails in their inbox
✅ Email logs show successful sends
