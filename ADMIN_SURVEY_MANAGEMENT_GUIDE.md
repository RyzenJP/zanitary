# Admin Survey Management Guide

## Overview
The admin user on `map.php` has **full access** to view, edit, and delete all survey entries created by field workers. This document explains how to use these features.

## Current Implementation Status

### ✅ Features Already Implemented

1. **Direct Survey Access (Water Survey Button)**
   - Admin can click the "Water Survey" button on any marker
   - Access to add new survey entries
   - View existing survey entries
   - Edit existing survey entries
   - Delete existing survey entries
   - Toggle between form view and table view

2. **Advanced Admin View (View Field Worker Data Button)**
   - Comprehensive table view of all surveys
   - Survey statistics dashboard
   - Quick edit and delete actions
   - Export survey data to CSV
   - Field worker information display
   - Location status tracking

## How to Access Survey Entries as Admin

### Method 1: Water Survey Button (Direct Access)

1. **Select a Marker**: Click on any map marker
2. **Click "Water Survey"**: In the popup modal, click the blue "Water Survey" button
3. **View Existing Surveys**: Click "View Existing Surveys" button to toggle the survey table
4. **Manage Surveys**:
   - **Edit**: Click the edit icon (pencil) next to any survey
   - **Delete**: Click the delete icon (trash) next to any survey
   - **Add New**: Fill the form and click "Add Entry"

### Method 2: View Field Worker Data (Admin Panel)

1. **Select a Marker**: Click on any map marker
2. **Click "View Field Worker Data"**: In the popup modal, click the green "View Field Worker Data" button (only visible to admins)
3. **Admin Survey Modal Opens**:
   - See comprehensive survey statistics
   - View all surveys in a structured table
   - Access admin actions

4. **Available Actions in Admin Modal**:
   - **View Details**: Click eye icon to see full survey details
   - **Edit Survey**: Click pencil icon to edit the survey
   - **Delete Survey**: Click trash icon to remove the survey
   - **Add New Survey**: Click "Add New Survey" button
   - **Export Data**: Click "Export" to download CSV
   - **Refresh**: Click "Refresh" to reload data

## Access Control

### Admin Privileges
- ✅ Can view ALL surveys regardless of who created them
- ✅ Can edit ANY survey entry
- ✅ Can delete ANY survey entry
- ✅ Can add new surveys to any location
- ✅ Can access both direct and admin panel views

### Field Worker Privileges (for comparison)
- ✅ Can view surveys for assigned locations
- ✅ Can edit surveys they created
- ✅ Can delete surveys they created
- ❌ Cannot access surveys for other field workers' locations

## Survey Data Storage

Survey entries are stored in the `markers` table in the `water_supply_survey` column as JSON data:

```sql
SELECT id, address, water_supply_survey 
FROM markers 
WHERE id = ?
```

Each survey entry contains:
- Personal information (purok, first name, last name)
- Water source data (Level 1, 2, 3)
- Access details (basic access, premises, 24/7 availability)
- Test results (E. Coli, validation dates)
- Sanitation facilities (flush/septic, sewerage, pit latrine)
- Household information (NHTS, Non-NHTS)
- Metadata (created_at, created_by, updated_at, updated_by)

## API Endpoints

The following API endpoints are used for admin survey management:

### 1. Get Surveys
```
GET api/admin_survey_management.php?action=get_surveys&marker_id={id}
```

### 2. Add Survey
```
POST api/admin_survey_management.php
action: add_survey
marker_id: {id}
survey_data: {JSON}
```

### 3. Update Survey
```
POST api/admin_survey_management.php
action: update_survey
marker_id: {id}
survey_index: {index}
survey_data: {JSON}
```

### 4. Delete Survey
```
POST api/admin_survey_management.php
action: delete_survey
marker_id: {id}
survey_index: {index}
```

### 5. Get Statistics
```
GET api/admin_survey_management.php?action=get_statistics&marker_id={id}
```

### 6. Export Data
```
GET api/admin_survey_management.php?action=export_data&marker_id={id}
```

## Files Involved

1. **map.php** (Lines 1326-1388, 2657-3950)
   - Contains marker popup modal
   - Water Survey modal with form and table
   - Admin Field Worker Survey Modal
   - JavaScript functions for survey management

2. **api/admin_survey_management.php**
   - Backend API for CRUD operations
   - Access control and validation
   - Survey statistics generation

3. **fetch_survey_data.php**
   - Fetches survey data for display
   - Used by both admin and field workers

4. **save_survey_data.php**
   - Saves survey data to database
   - Updates existing surveys or adds new ones

## Key JavaScript Functions

### Admin-Specific Functions
- `populateAdminSurveyModal()` - Populates the admin modal with survey data
- `loadAdminSurveyData()` - Loads surveys via API
- `renderAdminSurveyTable()` - Renders surveys in admin table
- `updateSurveyStatistics()` - Updates survey statistics
- `editSurveyFromAdmin()` - Opens edit modal from admin view
- `deleteSurveyFromAdmin()` - Deletes survey with confirmation
- `viewSurveyDetails()` - Shows detailed survey information
- `exportSurveyDataToCSV()` - Exports surveys to CSV format

### Shared Functions
- `renderSurveyTable()` - Renders survey table
- `populateFormForEdit()` - Populates form for editing
- `resetForm()` - Resets the survey form
- `toggleSurveyList()` - Toggles between form and table view

## Survey Table Columns

The admin survey table displays:
1. Survey # (Index number)
2. Purok (Area name)
3. Name (First and last name)
4. Water Source (Level 1, 2, 3 counts)
5. Access Level (Basic, Premises, 24/7)
6. Test Results (E. Coli, Overall result, Test date)
7. Sanitation (Flush, Septic, Ventilated)
8. Households (NHTS and Non-NHTS counts)
9. Date (Validation date)
10. Actions (View, Edit, Delete buttons)

## Troubleshooting

### Issue: "View Field Worker Data" button not visible
**Solution**: Ensure you're logged in as admin. This button is only visible to users with role='admin'.

### Issue: Cannot edit surveys
**Solution**: Check that api/admin_survey_management.php exists and has proper permissions. Verify session is active.

### Issue: Surveys not loading
**Solution**: 
1. Check browser console for errors
2. Verify marker has valid ID
3. Check database connection
4. Verify `water_supply_survey` column exists in markers table

### Issue: Delete not working
**Solution**: Ensure proper index is being sent to API. Check browser console for error messages.

## Security Notes

1. **Session Validation**: All admin API calls check for active admin session
2. **Role Verification**: `$_SESSION['role'] === 'admin'` is required
3. **Input Sanitization**: All inputs are validated and sanitized
4. **SQL Injection Protection**: Prepared statements are used throughout
5. **JSON Validation**: Survey data is validated before saving

## Future Enhancements (Optional)

- [ ] Bulk export of surveys across multiple locations
- [ ] Advanced filtering and search in admin modal
- [ ] Survey comparison between different time periods
- [ ] Audit log for survey modifications
- [ ] Email notifications when surveys are modified by admin
- [ ] Survey templates for quick data entry
- [ ] Print-friendly survey reports

## Testing Checklist

- [x] Admin can access water survey modal
- [x] Admin can view existing surveys
- [x] Admin can add new surveys
- [x] Admin can edit existing surveys
- [x] Admin can delete surveys
- [x] Admin can view survey statistics
- [x] Admin can export survey data
- [x] Access control prevents unauthorized access
- [x] Survey metadata (created_by, updated_by) is tracked
- [x] Delete operations show confirmation dialogs

## Conclusion

The admin survey management system is **fully functional and operational** in map.php. Admins have complete control over all survey entries with both a quick-access method (Water Survey button) and a comprehensive admin panel (View Field Worker Data button).

---

**Last Updated**: October 11, 2025
**Version**: 1.0
**Author**: System Documentation
