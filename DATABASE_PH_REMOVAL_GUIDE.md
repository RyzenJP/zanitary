# pH Removal from Water Quality System

## Overview
This document outlines all changes made to remove pH functionality from the water quality monitoring system.

## Database Changes Required

### 1. Remove `ph_value` column from `water_quality` table

**SQL Command:**
```sql
ALTER TABLE `water_quality` DROP COLUMN `ph_value`;
```

**⚠️ IMPORTANT:** Before running this command, backup your database!

```bash
# Backup command (example for MySQL):
mysqldump -u username -p database_name > backup_before_ph_removal.sql
```

## Files Modified

### Field Worker Submission Pages

1. **field_worker_water_quality_submit.php**
   - Removed pH input field from the form
   - Removed pH validation from required fields check
   - Updated INSERT query to exclude `ph_value`
   - Removed pH from water safety status calculation
   - Removed pH column from submissions table display
   - Changed bind_param from "iisddddss" to "iisddss"

2. **field_worker_water_quality_enhanced.php**
   - Removed pH input field
   - Removed pH from validation
   - Updated INSERT query to exclude `ph_value`
   - Removed pH from safety status logic
   - Removed pH columns from both submissions tables
   - Changed bind_param from "iisddddss" to "iisddss"

### API Endpoints

3. **api/client_water_quality_data.php**
   - Removed `ph_value` from SELECT query in `getLatestReading()`
   - Removed `ph_value` from data array
   - Updated `classifyWaterQuality()` function signature: removed `$ph` parameter
   - Removed `AVG(ph_value)` from `getChartData()` query
   - Removed `$ph` array and data from chart response
   - Removed `ph_value` from `getQualityHistory()` query and response
   - Updated all function calls to `classifyWaterQuality()` to pass only 2 parameters

### Client Dashboard

4. **client_dashboard_main.php**
   - Removed `AVG(ph_value) as avg_ph` from statistics query
   - No UI changes needed (pH was already removed from this file previously)

### Sensor Dashboard

5. **sensor/device/tds/dashboard.php**
   - Removed pH column header from water quality table
   - Removed pH value display cell from table rows

## Safety Threshold Changes

### Before (with pH):
```php
if ($tds_value > 500 || $turbidity_value > 5 || $ph_value < 6.5 || $ph_value > 8.5) {
    $status = 'Unsafe';
}
```

### After (without pH):
```php
if ($tds_value > 500 || $turbidity_value > 5) {
    $status = 'Unsafe';
}
```

## Water Quality Classification

### Updated Function Signature:
```php
// Before
function classifyWaterQuality($tds, $turbidity, $ph = 7.0)

// After
function classifyWaterQuality($tds, $turbidity)
```

The function now only considers TDS and Turbidity levels for classification:
- **Excellent**: TDS ≤ 300 AND Turbidity ≤ 1.0
- **Good**: TDS ≤ 600 AND Turbidity ≤ 3.0
- **Bad**: Above these thresholds

## Form Field Changes

### Removed HTML Input:
```html
<div class="col-md-4 mb-3">
    <label for="ph_value" class="form-label">
        <i class="fas fa-flask me-2"></i>pH Level *
    </label>
    <input type="number" class="form-control" id="ph_value" 
           name="ph_value" step="0.01" min="0" max="14" 
           required placeholder="7.00">
    <div class="form-text">Acidity/Alkalinity</div>
</div>
```

## Database Queries Updated

### INSERT Queries:
```sql
-- Before
INSERT INTO water_quality 
(client_id, field_worker_id, location, tds_value, turbidity_value, ph_value, 
 temperature, status, remarks, recorded_at, updated_at)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())

-- After
INSERT INTO water_quality 
(client_id, field_worker_id, location, tds_value, turbidity_value, 
 temperature, status, remarks, recorded_at, updated_at)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
```

### SELECT Queries:
```sql
-- Before
SELECT tds_value, turbidity_value, ph_value, status FROM water_quality

-- After
SELECT tds_value, turbidity_value, status FROM water_quality
```

## Testing Checklist

After applying all changes, test the following:

- [ ] Field workers can submit water quality tests without pH
- [ ] Water quality data displays correctly without pH values
- [ ] Safety status is calculated correctly using only TDS and Turbidity
- [ ] Client dashboard shows water quality data properly
- [ ] Sensor dashboard displays test results without pH column
- [ ] API endpoints return correct data structure
- [ ] Charts and graphs work without pH data
- [ ] Historical data can be viewed
- [ ] Admin verification system works properly

## Rollback Plan

If issues occur, restore from backup:

```bash
mysql -u username -p database_name < backup_before_ph_removal.sql
```

Then revert all code changes using git:
```bash
git revert <commit-hash>
```

## Additional Notes

- All existing records in the database will retain their `ph_value` data until the ALTER TABLE command is run
- The system will function correctly even before running the ALTER TABLE command, as the code no longer references pH
- Consider archiving pH data before deletion if historical records are needed for reference

## Completion Status

✅ Code Changes: Complete
⚠️ Database Migration: **Pending - Manual execution required**

**Next Step:** Run the ALTER TABLE command on your database when ready.

