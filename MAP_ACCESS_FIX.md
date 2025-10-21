# Field Worker Map Access Fix

## Issue Summary
Field workers were receiving "Access Denied — This location is assigned to another field worker" messages even when trying to access locations assigned to them.

## Root Cause
**Role Mismatch in JavaScript Code**

The database stores the field worker role as `'field_worker'` (with underscore), but the JavaScript access control logic in `map.php` was checking for `"fieldworker"` (without underscore). This caused all access checks to fail.

### Evidence:
1. **Database Schema** (`u520834156_dbbagowaters25.sql` line 936):
   ```sql
   `role` enum('admin','field_worker','client') NOT NULL
   ```

2. **Session Variable** (`index.php` line 118):
   ```php
   $_SESSION['role'] = $user['role'];  // This sets 'field_worker'
   ```

3. **JavaScript Check** (`map.php` - BEFORE FIX):
   ```javascript
   const isAssignedFieldworker = userRole === "fieldworker" && currentUser === assignedUser;
   // This would never match because userRole is "field_worker"
   ```

## Fix Applied

Replaced all instances of `"fieldworker"` with `"field_worker"` in map.php to match the database role value.

### Changes Made:
- **Line 1726**: Changed role check in marker click event
- **Line 1730**: Changed role check in access condition
- **Line 1754**: Changed role check in marker content creation
- **Line 1808**: Changed role check in debug function
- **Line 1812-1813**: Changed role checks in debug access conditions
- **Line 2480-2481**: Changed role checks in water survey modal
- **Line 2983**: Changed role check in water quality marker click
- **Line 2987**: Changed role check in water quality access condition

### Fixed Code (AFTER):
```javascript
const isAssignedFieldworker = userRole === "field_worker" && currentUser === assignedUser;
// Now correctly matches the session role
```

## How the System Works Now

### 1. Database Field for Assigned Field Worker
- **Table**: `markers`
- **Field**: `assigned_worker` (integer, references `users.id`)
- **Join**: Left join with `users` table to get username
- **Query** (`get_all_markers.php`):
  ```sql
  SELECT m.*, u.username as field_worker_username
  FROM markers m
  LEFT JOIN users u ON m.assigned_worker = u.id
  ```

### 2. Session Variables
When a field worker logs in:
- `$_SESSION['username']` = Username from database
- `$_SESSION['role']` = `'field_worker'` (with underscore)
- `$_SESSION['user_id']` = User ID

### 3. Access Control Logic
The JavaScript now correctly checks:
```javascript
const currentUser = loggedInUsername.trim().toLowerCase();     // Current logged-in username
const userRole = loggedInRole.trim().toLowerCase();            // 'field_worker'
const assignedUser = (markerData.field_worker_username || '').trim().toLowerCase(); // Assigned username

// Access granted if:
const hasAccess = userRole === "admin" ||                                              // Admin can access all
                  (userRole === "field_worker" && currentUser === assignedUser) ||     // Assigned field worker
                  (userRole === "field_worker" && (!assignedUser || assignedUser === 'unassigned')); // Unassigned markers
```

## Access Rules

Field workers can now:
✅ **Access and view** locations assigned to them (where `markers.assigned_worker` matches their user ID)
✅ **Edit and submit forms** for their assigned tasks
✅ **View and claim** unassigned markers (where `assigned_worker` is NULL or 'unassigned')

Field workers are restricted from:
❌ **Viewing or editing** tasks assigned to other workers
❌ **Accessing markers** where `field_worker_username` doesn't match their username

Admins can:
✅ **Access all locations** regardless of assignment

## Testing Checklist

### Test 1: Assigned Field Worker Access
1. Login as a field worker (e.g., username: `yanyan`, role: `field_worker`)
2. Navigate to map.php
3. Click on a marker assigned to this field worker
4. **Expected**: Modal opens showing location details and forms
5. **Expected**: Can edit and submit inspection data

### Test 2: Unassigned Marker Access
1. Login as a field worker
2. Click on a marker with no assigned worker
3. **Expected**: Modal opens, field worker can claim/work on it
4. **Expected**: No "Access Denied" message

### Test 3: Other Worker's Assignment (Restricted)
1. Login as field worker A
2. Click on a marker assigned to field worker B
3. **Expected**: "Access Denied" message appears
4. **Expected**: Modal does NOT open

### Test 4: Admin Access (Unrestricted)
1. Login as admin
2. Click on any marker (assigned or unassigned)
3. **Expected**: All markers are accessible
4. **Expected**: Can view and edit all locations

### Test 5: Session Debugging
Check browser console for access debug logs:
```javascript
Access Check: {
  currentUser: "yanyan",
  userRole: "field_worker",
  assignedUser: "yanyan",
  markerData: {...}
}
```

## Database Verification Queries

### Check field worker assignments:
```sql
SELECT 
    m.id,
    m.address,
    m.assigned_worker,
    u.username as assigned_to,
    u.role
FROM markers m
LEFT JOIN users u ON m.assigned_worker = u.id
WHERE u.role = 'field_worker';
```

### Check user roles:
```sql
SELECT id, username, email, role 
FROM users 
WHERE role = 'field_worker';
```

### Verify marker assignment matches:
```sql
-- Find markers assigned to a specific field worker
SELECT m.*, u.username 
FROM markers m
JOIN users u ON m.assigned_worker = u.id
WHERE u.username = 'yanyan';  -- Replace with actual field worker username
```

## Files Modified
1. **map.php** - Fixed all role comparisons from `"fieldworker"` to `"field_worker"`

## Files Referenced (No Changes)
1. **get_all_markers.php** - Fetches marker data with field worker info
2. **get_enhanced_markers.php** - Enhanced query with water quality data
3. **index.php** - Sets session variables during login
4. **db.php** - Database connection

## Prevention
To prevent similar issues in the future:
1. Use constants for role values in JavaScript
2. Document exact role values in database schema
3. Add console logging for access checks during development
4. Create unit tests for role-based access control

## Related Files
- `fix_role_enum.php` - Shows valid role values
- `get_field_workers_ajax.php` - Uses correct `'field_worker'` role
- `u520834156_dbbagowaters25.sql` - Database schema with role enum

---
**Fix Date**: October 8, 2025
**Status**: ✅ FIXED
**Tested**: Ready for testing


