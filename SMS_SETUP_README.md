# SMS Notification System Setup Guide

This guide will help you set up SMS text message notifications for appointment requests in your sanitary system.

## 🚀 Features

- **Appointment Approval SMS**: Notifies clients when their appointment is approved
- **Appointment Rejection SMS**: Notifies clients when their appointment is rejected (with reason)
- **Appointment Reschedule SMS**: Notifies clients when their appointment is rescheduled
- **SMS Logging**: Tracks all SMS attempts for monitoring and debugging
- **Multiple SMS Services**: Support for Twilio and Vonage
- **Debug Mode**: Test without sending actual SMS messages

## 📋 Prerequisites

1. **Database Access**: Ensure you have access to your MySQL database
2. **SMS Service Account**: Choose between Twilio or Vonage (or both)
3. **Admin Access**: You need admin privileges to configure the system

## 🔧 Setup Steps

### Step 1: Run the Setup Script

1. Navigate to your project directory
2. Run the setup script:
   ```bash
   php setup_sms_system.php
   ```
3. This will:
   - Create the `sms_logs` table
   - Check your database structure
   - Add missing fields if needed
   - Test the SMS service

### Step 2: Configure SMS Service

1. **For Twilio:**
   - Sign up at [twilio.com](https://twilio.com)
   - Get your Account SID and Auth Token
   - Get a Twilio phone number

2. **For Vonage:**
   - Sign up at [vonage.com](https://vonage.com)
   - Get your API Key and API Secret
   - Get a Vonage phone number

3. **Edit Configuration:**
   - Open `config/sms_config.php`
   - Update the credentials for your chosen service
   - Set `SMS_ENABLED = true` when ready for production
   - Set `SMS_DEBUG = false` for production

### Step 3: Test the System

1. **Test SMS Service:**
   - Visit `test_sms_service.php` in your browser
   - Test basic SMS functionality
   - Test appointment notifications

2. **Test with Real Data:**
   - Use existing appointment IDs
   - Verify SMS logs are created
   - Check client phone numbers are correct

## 📱 SMS Templates

The system uses customizable SMS templates:

- **Approval**: "Your appointment request has been APPROVED. Date: {date}, Time: {time}. Please arrive 10 minutes early. Thank you!"
- **Rejection**: "Your appointment request has been REJECTED. Reason: {reason}. Please contact us for assistance."
- **Reschedule**: "Your appointment has been RESCHEDULED. New Date: {new_date}, New Time: {new_time}. Please confirm by replying YES."

## 🔌 API Endpoints

### Update Appointment Status
```
POST /api/update_appointment_status.php
```

**Parameters:**
- `appointment_id`: ID of the appointment
- `action`: approve, reject, or reschedule
- `reason`: Rejection reason (for reject action)
- `new_date`: New date (for reschedule action)
- `new_time`: New time (for reschedule action)

**Example Usage:**
```javascript
const formData = new FormData();
formData.append('appointment_id', '123');
formData.append('action', 'approve');

fetch('api/update_appointment_status.php', {
    method: 'POST',
    body: formData
})
.then(response => response.json())
.then(data => {
    if (data.success) {
        console.log('Appointment updated:', data.message);
        console.log('SMS sent:', data.sms_sent);
    }
});
```

### Get SMS Logs
```
GET /api/get_sms_logs.php?limit=50
```

### Test SMS Service
```
GET /api/test_sms_service.php
```

## 🗄️ Database Tables

### sms_logs
Stores all SMS notification attempts:

```sql
CREATE TABLE `sms_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `appointment_id` int(11) NOT NULL,
  `sms_type` varchar(50) NOT NULL,
  `phone_number` varchar(20) NOT NULL,
  `message` text NOT NULL,
  `success` tinyint(1) NOT NULL DEFAULT 0,
  `response_message` text,
  `sent_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
);
```

## 🧪 Testing

### Debug Mode
When `SMS_DEBUG = true`:
- No actual SMS messages are sent
- All operations are logged
- Perfect for development and testing

### Production Mode
When `SMS_DEBUG = false`:
- Real SMS messages are sent
- All operations are logged
- Monitor SMS logs for any issues

## 📊 Monitoring

### SMS Logs Dashboard
- View all SMS attempts
- Track success/failure rates
- Monitor phone number formats
- Debug delivery issues

### Common Issues
1. **Invalid Phone Numbers**: Ensure client phone numbers are in correct format
2. **SMS Service Errors**: Check API credentials and service status
3. **Database Errors**: Verify table structure and permissions

## 🔒 Security

- **Admin Only**: SMS operations require admin privileges
- **Input Validation**: All inputs are sanitized and validated
- **Error Logging**: Failed operations are logged for debugging
- **Rate Limiting**: Consider implementing rate limiting for production

## 🚨 Troubleshooting

### SMS Not Sending
1. Check `SMS_ENABLED` setting
2. Verify API credentials
3. Check phone number format
4. Review SMS service logs

### Database Errors
1. Run setup script again
2. Check table permissions
3. Verify field names match

### Template Issues
1. Check template syntax
2. Verify variable names
3. Test with simple messages first

## 📞 Support

For issues or questions:
1. Check the SMS logs first
2. Verify configuration settings
3. Test with debug mode enabled
4. Review error messages in logs

## 🔄 Updates

To update the system:
1. Backup your configuration
2. Update the files
3. Run setup script again
4. Test functionality
5. Monitor logs for issues

---

**Note**: This system is designed to work with your existing appointment management system. Ensure that client phone numbers are properly stored in the `clients` table under the `contact_number` field.
