# Admin ↔ Client Communication Flow Setup Instructions

## 🚀 Quick Setup

### Step 1: Create Database Tables
1. Open your browser and navigate to: `http://localhost/sanitary/setup_communication_tables.php`
2. This will create all necessary tables for the communication flow
3. You should see: "✅ All communication flow tables created successfully!"

### Step 2: Test the System
1. **Client Side**: Go to `http://localhost/sanitary/client_dashboard_main.php`
2. **Admin Side**: Go to `http://localhost/sanitary/client.php`

## 📋 System Overview

### Client Dashboard (`client_dashboard_main.php`)
- **Appointments**: Book appointments with date, time, purpose, and barangay
- **Service Requests**: Submit requests for water quality checks, sanitation inspections, etc.
- **Concerns & Feedback**: Raise complaints, inquiries, emergencies, or suggestions
- **Notifications**: View admin responses and updates

### Admin Management (`client.php`)
- **View all client submissions** in organized tables
- **Manage appointments**: Approve, reject, reschedule, assign workers
- **Handle service requests**: Update status, assign workers, add notes
- **Respond to concerns**: Provide responses, escalate to service requests
- **Send notifications** to clients automatically

## 🔄 Communication Flow

### 1. Appointments
```
Client submits appointment → Admin receives notification → Admin approves/rejects → Client gets notified
```

### 2. Service Requests
```
Client submits request → Admin receives notification → Admin assigns worker → Status updates → Client gets notified
```

### 3. Concerns/Feedback
```
Client raises concern → Admin receives notification → Admin responds → Client gets notified
```

## 🗄️ Database Tables Created

1. **appointments** - Client appointment requests
2. **service_requests** - Client service requests
3. **concerns** - Client concerns and feedback
4. **notifications** - System notifications
5. **communication_log** - Audit trail of all communications

## 🔧 Troubleshooting

### If you see "Table doesn't exist" error:
1. Run `setup_communication_tables.php` first
2. Check database connection in `db.php`
3. Ensure you have proper permissions

### If session errors occur:
1. Check that `includes/auth_middleware.php` exists
2. Verify session variables are set correctly
3. Ensure proper login flow

### If forms don't submit:
1. Check browser console for JavaScript errors
2. Verify `client_actions.php` exists and is accessible
3. Check file permissions

## 📱 Features

### Client Features:
- ✅ Book appointments
- ✅ Submit service requests
- ✅ Raise concerns/feedback
- ✅ View notifications
- ✅ Track request status
- ✅ Real-time updates

### Admin Features:
- ✅ View all client submissions
- ✅ Manage appointments
- ✅ Handle service requests
- ✅ Respond to concerns
- ✅ Assign field workers
- ✅ Send notifications
- ✅ Track communication history

## 🎯 Next Steps

1. **Test the complete flow** from client submission to admin response
2. **Customize the UI** to match your brand
3. **Add email notifications** for better communication
4. **Integrate with existing systems** as needed

## 📞 Support

If you encounter any issues:
1. Check the browser console for errors
2. Verify all files are in the correct locations
3. Ensure database tables are created properly
4. Test with a fresh browser session

---

**✅ System is ready for professional use!**
