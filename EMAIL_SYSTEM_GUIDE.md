# Email System Guide - How It Works

## Overview
The email system allows admins to send emails to clients using PHPMailer with Gmail SMTP. Here's how it works step by step.

## 🔧 System Architecture

### 1. **PHPMailer Configuration** (`phpmailer_config.php`)
```php
// Gmail SMTP Settings
define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_PORT', 587);
define('MAIL_USERNAME', 'your-gmail@gmail.com');
define('MAIL_PASSWORD', 'your-16-character-app-password');
define('MAIL_ENCRYPTION', 'tls');
```

### 2. **PHPMailer Service** (`includes/PHPMailerService.php`)
- Handles SMTP connection
- Sends emails using PHPMailer
- Logs email attempts to database
- Provides error handling

### 3. **Admin Interface** (`client.php`)
- Email modals for sending emails
- Bulk email functionality
- Template system
- Form processing

## 📧 Email Workflow

### **Step 1: Admin Initiates Email**
1. Admin goes to Client Management tab
2. Clicks email button next to client OR bulk email button
3. Modal opens with email form

### **Step 2: Email Form Processing**
```php
// Form data is processed in client.php
if ($_POST['action'] === 'send_email') {
    $client_id = $_POST['client_id'];
    $recipient_email = $_POST['recipient_email'];
    $subject = $_POST['subject'];
    $body = $_POST['body'];
    $template = $_POST['template'];
}
```

### **Step 3: Template Application**
```php
// Templates are applied if selected
if (!empty($template)) {
    $body = applyEmailTemplate($template, $body, $client_id);
}
```

### **Step 4: PHPMailer Service**
```php
// PHPMailer service sends the email
$phpmailerService = new PHPMailerService($conn);
$result = $phpmailerService->sendEmail($recipient_email, $subject, $body);
```

### **Step 5: SMTP Connection**
```php
// PHPMailer connects to Gmail SMTP
$this->mail->isSMTP();
$this->mail->Host = 'smtp.gmail.com';
$this->mail->SMTPAuth = true;
$this->mail->Username = 'your-gmail@gmail.com';
$this->mail->Password = 'app-password';
$this->mail->SMTPSecure = 'tls';
$this->mail->Port = 587;
```

### **Step 6: Email Sending**
```php
// Email is sent via Gmail SMTP
$this->mail->addAddress($to);
$this->mail->Subject = $subject;
$this->mail->Body = $body;
$result = $this->mail->send();
```

### **Step 7: Database Logging**
```php
// Email attempt is logged
$this->logEmailAttempt($to, $subject, $result, $errorMessage);
```

## 🎯 Email Types

### **1. Individual Client Emails**
- **Trigger**: Admin clicks email button next to client
- **Recipient**: Single client email address
- **Content**: Custom message with optional template
- **Features**: Priority setting, template selection

### **2. Bulk Emails**
- **Trigger**: Admin clicks "Send Bulk Email" button
- **Recipients**: Multiple clients based on selection
- **Content**: Same message sent to all recipients
- **Features**: Recipient filtering, name placeholders

### **3. Automatic Appointment Emails**
- **Trigger**: Admin updates appointment status
- **Recipient**: Client who made the appointment
- **Content**: Pre-built templates for approval/rejection/reschedule
- **Features**: Automatic sending, status-specific content

## 📝 Email Templates

### **Template System**
```php
function applyEmailTemplate($template, $body, $client_id) {
    $templates = [
        'welcome' => 'Welcome template with styling...',
        'appointment_reminder' => 'Reminder template...',
        'service_update' => 'Service update template...',
        // ... more templates
    ];
    return $templates[$template] ?? $body;
}
```

### **Template Features**
- **HTML Styling**: Beautiful responsive design
- **Placeholders**: `{name}` for client personalization
- **Consistent Branding**: Sanitary System branding
- **Professional Layout**: Header, content, footer

## 🔄 Bulk Email Process

### **Recipient Selection**
```php
function getBulkEmailRecipients($type, $conn) {
    switch ($type) {
        case 'all':
            $query = "SELECT client_id, name, email FROM clients WHERE email IS NOT NULL";
            break;
        case 'active':
            $query = "SELECT client_id, name, email FROM clients WHERE status = 'active'";
            break;
        case 'gmail':
            $query = "SELECT client_id, name, email FROM clients WHERE email LIKE '%@gmail.com'";
            break;
        // ... more options
    }
}
```

### **Bulk Sending Loop**
```php
foreach ($recipientEmails as $emailData) {
    $email = $emailData['email'];
    $name = $emailData['name'];
    
    // Replace placeholders
    $emailBody = str_replace('{name}', $name, $body);
    
    // Send email
    $result = $phpmailerService->sendEmail($email, $subject, $emailBody);
    
    // Track success/failure
    if ($result['success']) {
        $successCount++;
    } else {
        $failCount++;
    }
}
```

## 🛡️ Security & Error Handling

### **Security Features**
- **CSRF Protection**: All forms have CSRF tokens
- **Input Validation**: Server-side validation
- **SQL Injection Prevention**: Prepared statements
- **XSS Protection**: HTML escaping

### **Error Handling**
```php
try {
    $result = $phpmailerService->sendEmail($email, $subject, $body);
    if ($result['success']) {
        $_SESSION['success_message'] = 'Email sent successfully!';
    } else {
        $_SESSION['error_message'] = 'Failed to send email: ' . $result['message'];
    }
} catch (Exception $e) {
    $_SESSION['error_message'] = 'Email error: ' . $e->getMessage();
}
```

### **Database Logging**
```php
// All email attempts are logged
INSERT INTO email_logs (recipient_email, subject, status, sent_at, error_message)
VALUES (?, ?, ?, NOW(), ?)
```

## 📊 Email Status Tracking

### **Success Indicators**
- ✅ Email sent successfully
- ✅ Client receives email in inbox
- ✅ Database log shows "sent" status
- ✅ No error messages

### **Failure Indicators**
- ❌ SMTP authentication failed
- ❌ Invalid email address
- ❌ Gmail App Password not configured
- ❌ Network connection issues

## 🔧 Configuration Requirements

### **Gmail Setup**
1. **Enable 2-Factor Authentication** on Gmail account
2. **Generate App Password** from Google App Passwords
3. **Configure in phpmailer_config.php**:
   ```php
   define('MAIL_USERNAME', 'your-gmail@gmail.com');
   define('MAIL_PASSWORD', 'your-16-character-app-password');
   ```

### **Database Tables**
- **email_logs**: Tracks all email attempts
- **clients**: Contains client email addresses
- **appointments**: For automatic appointment emails

## 🚀 Usage Examples

### **Send Welcome Email**
1. Admin clicks email button next to new client
2. Selects "Welcome Message" template
3. Adds custom message
4. Clicks "Send Email"
5. Client receives beautiful welcome email

### **Send Bulk Newsletter**
1. Admin clicks "Send Bulk Email"
2. Selects "All Clients" as recipients
3. Chooses "Newsletter" template
4. Adds newsletter content
5. All clients receive personalized newsletter

### **Appointment Notification**
1. Admin approves appointment in admin panel
2. System automatically sends approval email
3. Client receives email with appointment details
4. Email is logged in database

## 📈 Performance & Limits

### **Gmail Limits**
- **Daily Limit**: 500 emails per day (free Gmail)
- **Rate Limit**: 100 emails per hour
- **Recipient Limit**: 500 recipients per email

### **System Optimization**
- **Bulk Email Batching**: Sends emails in batches
- **Error Recovery**: Continues sending even if some fail
- **Progress Tracking**: Shows success/failure counts

## 🔍 Troubleshooting

### **Common Issues**
1. **"Could not authenticate"**: Check Gmail App Password
2. **"Connection refused"**: Check SMTP settings
3. **"Recipient not found"**: Verify email addresses
4. **"Rate limit exceeded"**: Wait and retry

### **Debug Mode**
```php
// Enable debug mode in phpmailer_config.php
define('MAIL_DEBUG', 2); // 0 = off, 1 = client, 2 = client and server
```

## 📋 Summary

The email system works by:
1. **Admin Interface**: Provides easy-to-use forms for sending emails
2. **PHPMailer Service**: Handles SMTP connection and email sending
3. **Gmail SMTP**: Uses Gmail's SMTP server for reliable delivery
4. **Template System**: Provides beautiful, professional email templates
5. **Database Logging**: Tracks all email attempts for monitoring
6. **Error Handling**: Provides feedback and error recovery

The system is designed to be reliable, secure, and user-friendly for both admins and clients!
