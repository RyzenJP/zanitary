# Concern Management System

A complete concern management system for the Sanitary System that allows clients to submit concerns and admins to manage and respond to them.

## System Overview

The concern system follows this flow:
1. **Client submits a concern** → 2. **System stores and notifies admin** → 3. **Admin reviews and responds** → 4. **Client is updated** → 5. **Concern is resolved**

## Features

### For Clients
- ✅ Submit concerns with detailed information
- ✅ Upload attachments (photos/documents)
- ✅ Set urgency levels (Low, Medium, High, Critical)
- ✅ Track concern status and progress
- ✅ View admin responses and resolution notes
- ✅ Submit follow-up concerns for resolved issues
- ✅ Real-time notifications for status updates

### For Admins
- ✅ View all submitted concerns
- ✅ Filter concerns by status, urgency, and type
- ✅ Update concern status (pending → in_progress → resolved)
- ✅ Add resolution notes and responses
- ✅ View concern details and attachments
- ✅ Statistics dashboard
- ✅ Real-time notifications for new concerns

## Database Schema

### `client_concerns` Table
```sql
CREATE TABLE client_concerns (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    location_id INT NULL,
    concern_type VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    photo VARCHAR(255) NULL,
    urgency ENUM('Low', 'Medium', 'High', 'Critical') DEFAULT 'Medium',
    contact_number VARCHAR(20) NULL,
    status ENUM('pending', 'in_progress', 'resolved', 'rejected') DEFAULT 'pending',
    resolution_notes TEXT NULL,
    admin_notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(client_id) ON DELETE CASCADE,
    FOREIGN KEY (location_id) REFERENCES location(location_id) ON DELETE SET NULL
);
```

### `notifications` Table
```sql
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type VARCHAR(50) DEFAULT 'general',
    is_read BOOLEAN DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(client_id) ON DELETE CASCADE
);
```

## File Structure

```
├── client_concern.php          # Client concern submission page
├── client_my_concerns.php      # Client concern tracking page
├── admin_concerns.php          # Admin concern management page
├── update_concern.php          # API for updating concern status
├── get_concern_details.php     # API for fetching concern details
├── get_notifications.php       # API for fetching notifications
├── mark_notifications_read.php # API for marking notifications as read
├── setup_concern_system.php    # Database setup script
└── uploads/concerns/           # File upload directory
```

## Installation & Setup

### 1. Run the Setup Script
Visit `setup_concern_system.php` in your browser to:
- Create necessary database tables
- Set up foreign key constraints
- Create upload directories
- Insert sample data (optional)

### 2. Verify Database Tables
Ensure these tables exist:
- `client_concerns`
- `notifications`

### 3. Check File Permissions
Make sure the `uploads/concerns/` directory is writable by the web server.

## Usage Guide

### For Clients

#### Submitting a Concern
1. Navigate to `client_concern.php`
2. Fill out the concern form:
   - **Concern Type**: Select from predefined categories
   - **Urgency Level**: Choose appropriate urgency
   - **Location**: Optional - select affected location
   - **Description**: Provide detailed description
   - **Attachment**: Optional - upload photos/documents
3. Click "Submit Concern"
4. Receive confirmation and notification

#### Tracking Concerns
1. Navigate to `client_my_concerns.php`
2. View all submitted concerns with:
   - Current status
   - Admin responses
   - Timeline of updates
   - Resolution notes
3. Submit follow-up concerns for resolved issues

### For Admins

#### Managing Concerns
1. Navigate to `admin_concerns.php`
2. View all concerns with:
   - Client information
   - Concern details
   - Urgency and status
   - Creation date
3. Use filters to find specific concerns
4. Click "View" to see full details
5. Click "Update" to change status and add response

#### Updating Concern Status
1. Click the update button on any concern
2. Select new status:
   - **Pending**: New concern, awaiting review
   - **In Progress**: Being worked on
   - **Resolved**: Issue has been resolved
3. Add resolution notes (optional)
4. Submit update
5. Client receives notification automatically

## API Endpoints

### Update Concern Status
**POST** `/update_concern.php`
```json
{
    "concern_id": 123,
    "status": "in_progress",
    "resolution_notes": "We are investigating this issue...",
    "csrf_token": "abc123..."
}
```

### Get Concern Details
**GET** `/get_concern_details.php?id=123`
```json
{
    "success": true,
    "concern": {
        "id": 123,
        "client_name": "John Doe",
        "concern_type": "Water Quality",
        "description": "...",
        "status": "pending",
        "urgency": "High",
        "resolution_notes": null,
        "created_at": "December 15, 2024 2:30 PM"
    }
}
```

### Get Notifications
**GET** `/get_notifications.php`
```json
{
    "success": true,
    "notifications": [...],
    "unread_count": 3
}
```

## Security Features

- ✅ CSRF protection on all forms
- ✅ Input validation and sanitization
- ✅ File upload security (type and size restrictions)
- ✅ Session-based authentication
- ✅ SQL injection prevention with prepared statements
- ✅ XSS protection with htmlspecialchars()

## File Upload Security

- **Allowed file types**: JPG, PNG, GIF, PDF
- **Maximum file size**: 5MB
- **Upload directory**: `uploads/concerns/`
- **File naming**: `concern_{timestamp}_{client_id}.{extension}`

## Notification System

### Types of Notifications
- **New Concern**: Sent to admin when client submits concern
- **Status Update**: Sent to client when admin updates concern status
- **Resolution**: Sent to client when concern is resolved

### Notification Features
- Real-time updates
- Read/unread status tracking
- Automatic cleanup of old notifications
- Time-based formatting ("2 hours ago")

## Customization

### Adding New Concern Types
Edit the concern type dropdown in `client_concern.php`:
```php
<option value="New Type">New Concern Type</option>
```

### Modifying Status Workflow
Edit the status options in `admin_concerns.php`:
```php
<option value="new_status">New Status</option>
```

### Styling
The system uses Bootstrap 5 with custom CSS. Modify the `<style>` sections in each file to customize the appearance.

## Troubleshooting

### Common Issues

1. **File upload fails**
   - Check `uploads/concerns/` directory permissions
   - Verify file size and type restrictions

2. **Database errors**
   - Run `setup_concern_system.php` to verify table structure
   - Check foreign key constraints

3. **Notifications not working**
   - Verify `notifications` table exists
   - Check notification API endpoints

### Debug Mode
Add this to any page for debugging:
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

## Performance Considerations

- Database queries are optimized with proper indexing
- File uploads are limited to prevent server overload
- Notifications are paginated (10 per page)
- Auto-refresh intervals are configurable

## Future Enhancements

- Email notifications
- SMS notifications
- Concern categories and subcategories
- Assignment to specific staff members
- Concern templates
- Bulk operations for admins
- Export functionality
- Mobile app integration

## Support

For issues or questions about the concern system:
1. Check this documentation
2. Run the setup script to verify installation
3. Check browser console for JavaScript errors
4. Review server error logs
5. Contact system administrator

---

**Version**: 1.0  
**Last Updated**: December 2024  
**Compatibility**: PHP 7.4+, MySQL 5.7+
