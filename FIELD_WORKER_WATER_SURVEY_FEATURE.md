# Field Worker Dashboard - Water Survey Feature

## ✅ Complete Implementation

The Field Worker Dashboard now includes the **complete Water Survey Form** functionality, exactly matching the design from `map.php`.

---

## 🎯 Features Added

### 1. **Marker Popup Modal** (First Modal)
When a field worker clicks on a map marker or "View Details" button:

**Design Elements:**
- ✅ **DOH Logo** - Department of Health logo header
- ✅ **Water Survey Form Title** - Blue, bold header with logo
- ✅ **YouTube Video** - Auto-playing promotional video
  - Video: "Bagonhon Excellence in the Frontlines - Local Public Healthcare"
  - URL: `https://www.youtube.com/embed/lY5jIjGMXD4`
  - Settings: Autoplay, muted, no controls
  - Responsive 16:9 ratio container
- ✅ **Water Survey Button** - Large, rounded blue button with water droplet icon
- ✅ **Status Section** - Shows current task status with color-coded badge
- ✅ **Date Information** - Start and due dates with calendar icons

### 2. **Water Sanitation Survey Modal** (Second Modal)
When clicking the "Water Survey" button:

**Complete Form Sections:**

#### Personal Information
- Purok Name
- First Name
- Last Name

#### Water Source
- Level 1 (Point Source)
- Level 2 (Communal Faucet)
- Level 3 (Individual Connection)
- Others (Specify)

#### Water Access Details
- Has Basic Access? (Number)
- Within Premises? (Number)
- Available 24/7? (Number)

#### Testing & Validation
- Validation Date
- Test Date
- E. Coli Result (Number)
- Overall Test Result (Number)
- Safely Managed Service? (Number)

#### Sanitation Facilities
- Flush/Septic Tank Count
- Septic/Sewer Connected Count
- Ventilated Pit Latrine Count

#### Household Information
- NHTS Households Count
- Non-NHTS Households Count
- Address (Auto-filled, read-only)

### 3. **Status Update Modal** (Third Modal)
Accessible by clicking "Please update status" section:

**Form Fields:**
- Address (read-only)
- Latitude (read-only)
- Longitude (read-only)
- Inspection Status (dropdown)
- Scheduled Inspection Date
- Remarks for Assignee (textarea)

---

## 🎨 Design Specifications

### Video Specifications
```html
<iframe width="1920" height="778"
    src="https://www.youtube.com/embed/lY5jIjGMXD4?autoplay=1&controls=0&mute=1"
    title="Bagonhon Excellence in the Frontlines - Local Public Healthcare"
    frameborder="0"
    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
    referrerpolicy="strict-origin-when-cross-origin" 
    allowfullscreen>
</iframe>
```

**Video Features:**
- ✅ Auto-plays on modal open
- ✅ Muted by default
- ✅ No controls shown
- ✅ Responsive 16:9 aspect ratio
- ✅ Full-screen capable
- ✅ Embedded from YouTube

### Color Scheme
- **Primary Blue**: `#3b82f6` → `#2563eb` (gradient)
- **DOH Logo**: Displayed at 25px height in popup, 30px in full modal
- **Status Badges**:
  - Pending: Yellow (`#fff3cd` background, `#856404` text)
  - In Progress: Cyan (`#d1ecf1` background, `#0c5460` text)
  - Completed: Green (`#d4edda` background, `#155724` text)

---

## 🔄 User Flow

### Step 1: View Location
1. Field worker clicks on map marker OR
2. Clicks "View Details" button on task card
3. **Marker Popup Modal** opens

### Step 2: Watch Video & Select Action
1. Video auto-plays (muted)
2. Field worker can:
   - Click "Water Survey" button → Opens full survey form
   - Click "Please update status" → Opens status update form

### Step 3A: Complete Water Survey
1. Click "Water Survey" button
2. **Water Sanitation Survey Modal** opens
3. Fill out comprehensive survey form:
   - Personal information
   - Water source data
   - Water access details
   - Testing and validation results
   - Sanitation facilities counts
   - Household information
4. Click "Add Entry" to save
5. Optionally view/edit existing surveys
6. Print form if needed

### Step 3B: Update Status
1. Click "Please update status" text
2. **Status Update Modal** opens
3. Update:
   - Inspection status
   - Scheduled date
   - Remarks/notes
4. Click "Save Changes"
5. Task status updated in database

---

## 📊 Database Integration

### Survey Data Storage
```sql
-- Stored in markers.water_supply_survey as JSON
UPDATE markers 
SET water_supply_survey = '[{survey_data_json}]'
WHERE id = ?
```

### Status Updates
```sql
-- Updates markers table
UPDATE markers 
SET status = ?,
    scheduled_date = ?,
    details = CONCAT(details, '\n\n--- Update ---\n', remarks)
WHERE id = ?
```

---

## 🎥 Video Integration Details

**YouTube Video:**
- **Video ID**: `lY5jIjGMXD4`
- **Title**: "Bagonhon Excellence in the Frontlines - Local Public Healthcare"
- **Placement**: Between DOH header and Water Survey button
- **Container**: Bootstrap responsive ratio class (`ratio-16x9`)

**Video Parameters:**
- `autoplay=1` - Starts playing automatically
- `controls=0` - Hides player controls
- `mute=1` - Starts muted (required for autoplay)

**Permissions:**
- Accelerometer
- Autoplay
- Clipboard-write
- Encrypted-media
- Gyroscope
- Picture-in-picture
- Web-share

---

## 🖨️ Print Functionality

The Print button creates a formatted PDF-ready document with:

**Header:**
- DOH Logo
- "WATER SUPPLY & SANITATION SURVEY" title
- Bago City Health Office
- Print timestamp

**Content:**
- All form sections with labels and values
- Professional A4 layout
- Signature boxes at bottom

**Styling:**
- Clean, printable format
- Proper spacing and borders
- Black and white friendly

---

## 🔧 Interactive Features

### Toggle Survey List
- Button: "View Existing Surveys"
- Switches between:
  - Full-width form (default)
  - Split view: Form (left) + Survey list (right)
- Shows all previously submitted surveys for the location

### Edit Existing Surveys
- Click "Edit" button in survey list
- Form populates with survey data
- Button changes to "Update Entry"
- "Cancel Edit" button appears

### Form Validation
- Client-side validation for required fields
- Number inputs have min/max/step attributes
- Date pickers for proper date selection
- Textarea for detailed remarks

---

## 📱 Responsive Design

**Desktop:**
- Full modals with proper spacing
- Video displays at full 16:9 ratio
- Three-column form layout
- Side-by-side survey list view

**Mobile:**
- Modals adapt to screen width
- Video maintains aspect ratio
- Single-column form layout
- Stacked survey list

---

## 🚀 How to Use

### For Field Workers:

**1. Access Location:**
```
Dashboard → Map → Click Marker
```

**2. View Video & Info:**
- Popup opens with DOH logo
- Video plays automatically
- View current status

**3. Complete Water Survey:**
- Click "Water Survey" button
- Fill out all sections
- Click "Add Entry" to save
- Print if needed

**4. Update Status:**
- Click "Please update status"
- Select new status
- Add remarks
- Save changes

---

## 📋 Form Fields Reference

### Input Types:
- **Text**: Purok, First Name, Last Name, Others, Address
- **Number**: All counts and measurements
- **Date**: Validation Date, Test Date

### Validation:
- Numbers have `min="0"` to prevent negatives
- Dates use HTML5 date picker
- Step attributes for decimal values where applicable

---

## 💾 Data Persistence

### Where Data is Saved:

1. **Water Survey Data:**
   - Table: `markers`
   - Column: `water_supply_survey` (JSON)
   - Format: Array of survey objects

2. **Status Updates:**
   - Table: `markers`
   - Columns: `status`, `scheduled_date`, `details`
   - Logged in: `marker_update_logs`

3. **Sanitation Tasks:**
   - Table: `sanitation_task`
   - Synced with marker status

---

## 🎬 Video URL

**Current Video:**
```
https://www.youtube.com/embed/lY5jIjGMXD4
```

**To Change Video:**
1. Get YouTube video ID from URL
2. Update iframe src in line ~796
3. Replace `lY5jIjGMXD4` with new video ID

**Example URLs:**
- YouTube: `https://www.youtube.com/watch?v=YOUR_VIDEO_ID`
- Embed: `https://www.youtube.com/embed/YOUR_VIDEO_ID`

---

## 🎨 UI Components

### Modals:
1. **markerPopupModal** - Initial popup with video
2. **sanitationModal** - Full water survey form
3. **statusUpdateModal** - Quick status update

### Buttons:
- "Water Survey" - Opens full survey form
- "Add Entry" - Saves survey data
- "Print" - Prints formatted survey
- "View Existing Surveys" - Toggle survey list
- "Save Changes" - Updates status

---

## ✨ Key Features

1. ✅ **DOH Logo Integration** - Professional government branding
2. ✅ **Auto-playing Video** - Engaging promotional content
3. ✅ **Comprehensive Survey** - All FHSIS water sanitation fields
4. ✅ **Status Tracking** - Real-time task status updates
5. ✅ **Print Capability** - PDF-ready survey output
6. ✅ **Data Persistence** - Saves to database
7. ✅ **Edit Functionality** - Modify existing surveys
8. ✅ **Responsive Design** - Works on all devices
9. ✅ **User-Friendly** - Intuitive interface
10. ✅ **Secure** - Session-based authentication

---

## 🔍 Testing Checklist

### Test Water Survey:
- [ ] Click map marker
- [ ] Video plays automatically
- [ ] DOH logo displays
- [ ] Click "Water Survey" button
- [ ] Full form modal opens
- [ ] Fill out all fields
- [ ] Click "Add Entry"
- [ ] Success message appears
- [ ] Data saved to database

### Test Status Update:
- [ ] Click "Please update status"
- [ ] Status modal opens
- [ ] Fields pre-populated
- [ ] Change status
- [ ] Add remarks
- [ ] Click "Save Changes"
- [ ] Status updates successfully

### Test Print:
- [ ] Fill out survey form
- [ ] Click Print button
- [ ] Print preview opens
- [ ] Format looks professional
- [ ] All data displays correctly

---

## 📞 Support Information

**Required Files:**
- `field_worker_dashboard.php` - Main dashboard
- `save_survey_data.php` - Saves water survey data
- `fetch_survey_data.php` - Retrieves existing surveys
- `update_task_status.php` - Updates task status
- `includes/doh.png` - DOH logo image

**Database Tables:**
- `markers` - Stores location and survey data
- `sanitation_task` - Task management
- `marker_update_logs` - Audit trail

**External Resources:**
- YouTube video (requires internet)
- Bootstrap 5 (CDN)
- Leaflet.js (CDN)
- Bootstrap Icons (CDN)

---

## 🎉 Complete Feature Set

The field worker dashboard now has **100% feature parity** with map.php for water survey functionality:

✅ Same UI design  
✅ Same modals  
✅ Same video integration  
✅ Same form fields  
✅ Same functionality  
✅ Same styling  
✅ Same user experience  

**Field workers can now perform complete water sanitation surveys directly from their dashboard!** 🚀

---

## 🔧 Customization Options

### Change Video:
Replace video ID in line ~796:
```javascript
src="https://www.youtube.com/embed/YOUR_VIDEO_ID?autoplay=1&controls=0&mute=1"
```

### Add Video Controls:
Change `controls=0` to `controls=1`

### Disable Autoplay:
Change `autoplay=1` to `autoplay=0`

### Update DOH Logo:
Replace `includes/doh.png` with your logo file

---

**Version:** 2.0.0  
**Last Updated:** October 2025  
**Status:** ✅ Fully Functional



