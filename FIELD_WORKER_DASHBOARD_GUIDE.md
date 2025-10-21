# Field Worker Dashboard - Complete Guide

## 📋 Overview

The Field Worker Dashboard is a fully functional, modern interface designed specifically for field workers in the sanitation management system. It provides a comprehensive view of assigned tasks, locations, and tools to update task progress.

---

## ✨ Features

### 1. **Dashboard Overview**
- **Welcome Section**: Personalized greeting with field worker's name
- **Statistics Cards**: Real-time overview of:
  - Total Tasks assigned
  - Pending Tasks (yellow card)
  - In Progress Tasks (blue card)
  - Completed Tasks (green card)

### 2. **Interactive Map**
- **Location Visualization**: Shows all assigned locations on an interactive map
- **Color-Coded Markers**:
  - 🟡 Yellow = Pending
  - 🔵 Blue = In Progress
  - 🟢 Green = Completed
- **Marker Popups**: Click any marker to view quick details and update option
- **Auto-Zoom**: Map automatically adjusts to show all assigned locations

### 3. **Task Cards**
- **Visual Task List**: Displays all assigned tasks in an easy-to-scan card layout
- **Task Information**:
  - Location address
  - Task details/description
  - Current status (color-coded)
  - Scheduled date
  - Coordinates
- **Quick Actions**:
  - View & Update button
  - Locate on Map button (auto-centers map)

### 4. **Task Update System**
- **Update Modal**: Professional modal dialog with:
  - Complete task information display
  - Status dropdown (Pending, In Progress, Completed)
  - Remarks/Notes textarea for progress updates
  - Inspection date selector
- **Real-Time Updates**: Changes are saved immediately to database
- **Success Notifications**: Visual confirmation when updates are saved

---

## 🗄️ Database Integration

### Tables Used

#### **markers** Table
```sql
- id: Primary key
- address: Location address
- lat, lng: GPS coordinates
- status: pending/in-progress/completed
- details: Task description
- scheduled_date: When task is scheduled
- assigned_worker: References users.id
- field_worker_id: Alternative field worker reference
```

#### **sanitation_task** Table
```sql
- task_id: Primary key
- field_worker: References field_worker table
- location_id: References location table
- task_status: Pending/In Progress/Completed
- completed_date: Auto-set when status = completed
```

#### **marker_update_logs** Table
```sql
- id: Primary key
- marker_id: References markers.id
- updated_by: References users.id
- old_status: Previous status
- new_status: Updated status
- update_reason: Remarks from field worker
- created_at: Timestamp
```

### Query Logic

**Fetching Assigned Tasks:**
```php
SELECT * FROM markers 
WHERE assigned_worker = ? OR field_worker_id = ?
ORDER BY status, scheduled_date
```

**Access Control:**
- Only shows tasks where `assigned_worker` OR `field_worker_id` matches logged-in worker's ID
- Prevents viewing/editing tasks assigned to other workers

---

## 🔐 Security Features

1. **Session Validation**: Every page checks for valid field_worker session
2. **Task Ownership Verification**: Backend validates worker has permission to update task
3. **SQL Injection Protection**: All queries use prepared statements
4. **XSS Protection**: All outputs are HTML-escaped

---

## 🎨 Design & UI

### Technology Stack
- **Framework**: AdminLTE 3.2.0
- **CSS**: Bootstrap 4
- **Icons**: Font Awesome 6
- **Map**: Leaflet.js (OpenStreetMap)
- **Notifications**: SweetAlert2

### Color Scheme
- Primary Gradient: `#667eea → #764ba2` (Purple gradient)
- Pending: `#ffc107` (Yellow/Warning)
- In Progress: `#17a2b8` (Cyan/Info)
- Completed: `#28a745` (Green/Success)

### Responsive Design
- Mobile-friendly layout
- Collapsible sidebar
- Touch-optimized buttons
- Adaptive card grid (1-3 columns based on screen size)

---

## 📱 User Flow

### Login → Dashboard
1. Field worker logs in via `index.php`
2. System validates credentials and role
3. Redirects to `field_worker_dashboard.php`
4. Dashboard loads worker's assigned tasks

### Viewing Tasks
1. **Card View**: Scroll through task cards in grid layout
2. **Map View**: See all locations on interactive map
3. Click "View & Update" on any task card
4. Modal opens with complete task details

### Updating Tasks
1. Open task via card or map popup
2. Modal displays current task information
3. Select new status from dropdown
4. Add remarks/notes (optional)
5. Set inspection date
6. Click "Save Update"
7. System validates and saves to database
8. Success notification appears
9. Page reloads with updated information

### Locating on Map
1. Click "Locate on Map" button on task card
2. Map auto-centers to location
3. Marker popup opens automatically
4. Page scrolls to map for easy viewing

---

## 🔧 File Structure

```
field_worker_dashboard.php    - Main dashboard interface
update_task_status.php        - Backend handler for task updates
index.php                     - Login with field worker redirection
map.php                       - Full map view (accessible via sidebar)
```

---

## 🚀 Installation & Setup

### Step 1: Upload Files
Place these files in your web root:
- `field_worker_dashboard.php`
- `update_task_status.php`

### Step 2: Database Requirements
Ensure your database has:
- `users` table with `role` enum including `'field_worker'`
- `markers` table with status tracking
- `marker_update_logs` table for audit trail

### Step 3: Test Login
1. Create a field worker user:
```sql
INSERT INTO users (email, password, role, name, username, is_active) 
VALUES ('worker@test.com', '$2y$10$hashedpassword', 'field_worker', 'Test Worker', 'worker1', 1);
```

2. Assign a task to the worker:
```sql
INSERT INTO markers (address, lat, lng, status, details, assigned_worker) 
VALUES ('Test Location', 10.5378, 122.8360, 'pending', 'Test task details', [worker_id]);
```

3. Login with worker credentials
4. Verify dashboard loads with assigned task

---

## 📊 Usage Statistics

The dashboard automatically calculates:
- **Total Tasks**: COUNT of all assigned markers
- **Pending**: WHERE status = 'pending'
- **In Progress**: WHERE status = 'in-progress'
- **Completed**: WHERE status = 'completed'

Updates in real-time as tasks are modified.

---

## 🛠️ Customization Options

### Change Map Center
Edit line in `field_worker_dashboard.php`:
```javascript
const map = L.map('map').setView([YOUR_LAT, YOUR_LNG], 12);
```

### Add More Status Options
1. Update dropdown in modal (line ~460):
```html
<option value="your_status">Your Status</option>
```

2. Update database enum:
```sql
ALTER TABLE markers MODIFY status ENUM('pending','in-progress','completed','your_status');
```

### Customize Colors
Edit CSS variables in `<style>` section:
```css
.status-your_status {
    background-color: #your-color;
    color: #text-color;
}
```

---

## 🐛 Troubleshooting

### Dashboard doesn't load
- Check session is active: `var_dump($_SESSION);`
- Verify role is exactly `'field_worker'`
- Check database connection in `db.php`

### No tasks showing
- Verify `assigned_worker` or `field_worker_id` matches logged-in worker's ID
- Check markers table has data
- Review SQL query results

### Map not displaying
- Check internet connection (uses CDN for Leaflet)
- Verify lat/lng values are valid
- Open browser console for JavaScript errors

### Update fails
- Check `update_task_status.php` for error messages
- Verify field worker owns the task
- Check database permissions

---

## 🔄 Update History

### Version 1.0.0 (October 2025)
- ✅ Initial release
- ✅ Full dashboard with statistics
- ✅ Interactive map integration
- ✅ Task update system
- ✅ Responsive design
- ✅ Security features
- ✅ AdminLTE 3.2.0 integration

---

## 📞 Support

For issues or feature requests, check:
1. Database schema matches requirements
2. Session variables are properly set
3. File permissions allow PHP execution
4. Browser console for JavaScript errors

---

## 🎯 Future Enhancements

Potential additions:
- [ ] Photo upload for task completion
- [ ] GPS location tracking
- [ ] Offline mode support
- [ ] Task filtering and search
- [ ] Export reports to PDF
- [ ] Real-time notifications
- [ ] Task assignment requests
- [ ] Calendar view of scheduled tasks

---

**Built with ❤️ for efficient sanitation management**


