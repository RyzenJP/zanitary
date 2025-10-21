# Enhanced Field Worker Water Quality Dashboard

## Overview
The Enhanced Field Worker Water Quality Dashboard is a comprehensive, real-time water quality monitoring and management system designed specifically for field workers. It integrates multiple sensor data sources, predictive analytics, and advanced visualizations to provide complete oversight of water quality at assigned locations.

## Features Integrated

### 1. **Live Sensor Monitoring**
- **Real-time TDS (Total Dissolved Solids) Readings**
  - Current value display in PPM (Parts Per Million)
  - Voltage and analog value monitoring
  - Visual indicators for safe/unsafe levels
  - Last reading timestamp

- **Real-time Turbidity Readings**
  - NTU (Nephelometric Turbidity Units) measurements
  - Water quality classification (Good/Warning/Bad)
  - Sensor voltage and analog data
  - Automatic status updates

- **Live Data Refresh**
  - Auto-refresh every 30 seconds
  - Manual refresh capability
  - Connection status indicators
  - Last update timestamps

### 2. **Advanced Analytics**
- **Historical Trend Charts**
  - TDS levels over last 24 hours (Line chart)
  - Turbidity levels over last 24 hours (Line chart)
  - Water quality distribution (Doughnut chart)
  - Average TDS by hour (Bar chart)

- **Statistical Analysis**
  - Total readings count
  - Safe vs unsafe readings ratio
  - Average TDS for safe readings
  - Average turbidity for safe readings
  - 30-day trending data

### 3. **Predictive Analytics (Machine Learning Integration)**
- **TDS Prediction**
  - 6-hour forecast
  - Confidence intervals (upper/lower bounds)
  - Trend indicators (increasing/decreasing/stable)
  - Current vs predicted comparison

- **Turbidity Prediction**
  - 6-hour forecast
  - Confidence intervals
  - Trend analysis
  - Risk assessment

- **Quality Risk Assessment**
  - Predicted water quality classification
  - Risk score calculation (0-100%)
  - Confidence percentage
  - Alert generation for high-risk conditions

- **Intelligent Alerts**
  - Critical alerts for high contamination risk
  - Warning alerts for moderate risk
  - Category-based alert system
  - Time-based predictions

### 4. **Data Management**
- **Historical Records**
  - Complete reading history from sensor_data table
  - Filterable by status (All/Safe/Unsafe)
  - Sortable columns
  - Detailed view per reading

- **Data Sources Integration**
  - `sensor_data` table (main readings)
  - `tds_readings` table (TDS-specific data)
  - `turbidity_readings` table (turbidity-specific data)
  - Real-time sensor integration

### 5. **User Interface Enhancements**
- **Modern Tab-Based Navigation**
  - Live Monitoring tab
  - Analytics tab
  - Predictions tab
  - History tab

- **Responsive Design**
  - Mobile-friendly interface
  - Collapsible sidebar
  - Adaptive charts
  - Touch-optimized controls

- **Visual Indicators**
  - Color-coded status (Green=Safe, Red=Unsafe)
  - Icon-based navigation
  - Progress indicators
  - Loading states

### 6. **Quick Actions Panel**
- Submit new manual readings
- Refresh sensor data
- View predictions
- Export data to CSV
- Quick access to common tasks

### 7. **Multi-Location Support**
- View data from all assigned locations
- Filter by specific location
- Location-based statistics
- Map integration ready

## Technical Implementation

### API Endpoints Used

1. **`sensor/device/tds/get_latest_data.php`**
   - Fetches latest TDS readings
   - Returns last 100 readings
   - Includes statistics (avg, min, max)

2. **`sensor/device/tds/get_turbidity_data.php`**
   - Fetches latest turbidity readings
   - Returns last 100 readings
   - Includes water quality classification

3. **`sensor/predict_water_quality_online.php`**
   - ML-powered prediction endpoint
   - 6-hour horizon forecasting
   - Confidence interval calculation
   - Risk assessment and alerts

### Database Tables

1. **`sensor_data`** (Main readings table)
   - `data_id` - Unique identifier
   - `tds_level` - TDS value in PPM
   - `turbidity` - Turbidity in NTU
   - `ph_level` - pH value
   - `recorded_datetime` - Reading timestamp
   - `location_id` - Associated location

2. **`tds_readings`** (TDS-specific data)
   - `id` - Unique identifier
   - `tds_value` - TDS measurement
   - `analog_value` - Raw sensor value
   - `voltage` - Sensor voltage
   - `reading_time` - Timestamp
   - `device_id` - Sensor device ID
   - `location_id` - Associated location

3. **`turbidity_readings`** (Turbidity-specific data)
   - `id` - Unique identifier
   - `ntu_value` - Turbidity measurement
   - `analog_value` - Raw sensor value
   - `voltage` - Sensor voltage
   - `water_quality` - Classification (good/warning/bad)
   - `reading_time` - Timestamp
   - `device_id` - Sensor device ID
   - `location_id` - Associated location

4. **`location`** (Location data)
   - `location_id` - Unique identifier
   - `location_name` - Location name
   - `address` - Physical address
   - `latitude` - GPS coordinate
   - `longitude` - GPS coordinate

5. **`markers`** (Worker assignments)
   - `id` - Unique identifier
   - `assigned_worker` - Worker user ID
   - `field_worker_id` - Alternative worker ID field

### JavaScript Libraries Used

- **Chart.js** - Interactive charts and graphs
- **Bootstrap 5** - UI framework and components
- **SweetAlert2** - Beautiful alert dialogs
- **Bootstrap Icons** - Icon library

### Water Quality Thresholds

**TDS (Total Dissolved Solids)**
- **Safe**: ≤ 1000 PPM
- **Unsafe**: > 1000 PPM

**Turbidity**
- **Safe**: ≤ 5 NTU
- **Unsafe**: > 5 NTU

**Water Quality Classification**
- **Good**: NTU ≤ 1.0
- **Warning**: 1.0 < NTU ≤ 50.0
- **Bad**: NTU > 50.0

## Features from Integrated Files

### From `sensor/device/tds/dashboard.php`
✅ Real-time sensor data display
✅ Historical trend visualization
✅ Statistical cards
✅ Modern UI design
✅ Auto-refresh functionality

### From `sensor/predictive_dashboard.php`
✅ Predictive analytics section
✅ ML-powered forecasting
✅ Risk assessment system
✅ Alert generation
✅ Confidence intervals

### From `sensor/device/nicole/nicole.ino` (Arduino Integration)
✅ TDS sensor reading capability
✅ Turbidity sensor reading capability
✅ Real-time data transmission
✅ Device status monitoring

### From Sensor Receiver Scripts
✅ API endpoints for data retrieval
✅ JSON data formatting
✅ Database integration
✅ Error handling

## Usage

### Accessing the Enhanced Dashboard

1. **Login as Field Worker**
   ```
   Navigate to: http://your-domain/field_worker_water_quality_enhanced.php
   ```

2. **Or Use Quick Link**
   - Go to standard water quality page
   - Click "Switch to Enhanced Dashboard" button

### Navigation

- **Live Monitoring Tab**: View current sensor readings in real-time
- **Analytics Tab**: Explore historical trends and patterns
- **Predictions Tab**: View ML-powered forecasts and risk assessments
- **History Tab**: Browse complete reading history with filters

### Quick Actions

1. **Submit New Reading**: Manually enter water quality measurements
2. **Refresh Data**: Update all sensor readings immediately
3. **View Predictions**: Jump to predictions tab
4. **Export Data**: Download readings as CSV (feature ready)

## Installation Requirements

### Server Requirements
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- cURL extension enabled

### Database Setup
All required tables should already exist if you've run the sensor setup scripts:
- `sensor_data`
- `tds_readings`
- `turbidity_readings`
- `location`
- `markers`

### File Structure
```
/sanitary/
├── field_worker_water_quality.php (Original)
├── field_worker_water_quality_enhanced.php (Enhanced version)
├── sensor/
│   ├── predict_water_quality_online.php
│   ├── predictive_dashboard.php
│   └── device/
│       ├── nicole/
│       │   └── nicole.ino
│       └── tds/
│           ├── dashboard.php
│           ├── get_latest_data.php
│           ├── get_turbidity_data.php
│           └── tds_receiver.php
└── db.php (Database connection)
```

## Future Enhancements

### Planned Features
- [ ] Export data to CSV/Excel
- [ ] Email alerts for critical readings
- [ ] SMS notifications for field workers
- [ ] Mobile app integration
- [ ] Advanced filtering options
- [ ] Custom threshold settings
- [ ] Multi-sensor comparison
- [ ] Location-based heatmaps
- [ ] Historical data comparison
- [ ] Report generation

### Potential Improvements
- [ ] WebSocket for real-time updates (no page refresh needed)
- [ ] More ML models (temperature, pH predictions)
- [ ] Integration with external weather data
- [ ] Automated maintenance scheduling
- [ ] Sensor health monitoring
- [ ] Battery status for wireless sensors
- [ ] Calibration reminders
- [ ] QR code scanning for location check-in

## Troubleshooting

### Sensor Data Not Showing
1. Check database connection in `db.php`
2. Verify sensor tables exist and have data
3. Check field worker is assigned to locations
4. Verify markers table has correct worker assignments

### Predictions Not Loading
1. Check `predict_water_quality_online.php` is accessible
2. Verify sensor readings exist (needs current data)
3. Check browser console for JavaScript errors
4. Ensure PHP cURL extension is enabled

### Charts Not Rendering
1. Verify Chart.js is loading (check browser console)
2. Ensure data is being fetched from API endpoints
3. Check `get_latest_data.php` and `get_turbidity_data.php` are accessible
4. Verify JSON response format is correct

### Permission Issues
1. Verify user is logged in as field_worker role
2. Check session variables are set correctly
3. Verify worker ID matches assigned locations
4. Check markers table for correct assignments

## Support

For issues or questions:
1. Check database tables and data integrity
2. Review browser console for JavaScript errors
3. Check PHP error logs for server-side issues
4. Verify all sensor endpoints are accessible

## Credits

Integrated from multiple sensor monitoring components:
- Arduino-based water quality sensors (nicole.ino)
- TDS sensor dashboard and APIs
- Turbidity sensor dashboard and APIs
- Predictive analytics system
- Enhanced UI/UX components

---

**Version**: 1.0.0  
**Last Updated**: October 2025  
**Compatible With**: PHP 7.4+, MySQL 5.7+, Modern Browsers (Chrome, Firefox, Safari, Edge)

