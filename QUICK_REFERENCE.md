# 🚰 Water Quality System - Quick Reference Card

## 🌐 **ACCESS URLS**

### 🟢 Field Worker
```
field_worker_water_quality.php  → Main Interface
sensor/device/tds/dashboard.php → Sensor Monitor
sensor/predictive_dashboard.php → AI Predictions

Login: yanyan / yan
```

### 🔵 Admin
```
admin_water_quality_summary.php → Read-Only Summary
dashboard.php                   → Main Dashboard
map.php                         → Geo Map

Login: admin / (password)
```

### 👤 Client
```
client_dashboard_main.php       → Auto-Display Dashboard

Login: britaniarj5@gmail.com (hehe)
```

---

## ⚡ **QUICK ACTIONS**

### Field Worker:
1. **Submit with Sensors:** Water Quality → Live Sensors → Use in Form
2. **Train AI:** AI Analytics → Train AI Models
3. **View Predictions:** AI Analytics → View Predictions

### Admin:
1. **View Reports:** admin_water_quality_summary.php
2. **Export Data:** Click "Export to CSV"
3. **Filter:** Use date/status filters

### Client:
1. **View Quality:** Login → Auto-displays immediately
2. **Check Trends:** Scroll to charts section
3. **See Alerts:** Top of dashboard (if unsafe)

---

## 🎨 **QUALITY INDICATORS**

### TDS:
- <150 ppm → 🟢 Excellent
- 150-300 → 🔵 Good
- 300-500 → 🟠 Fair
- \>500 → 🔴 Poor

### Turbidity:
- <1 NTU → 🟢 Excellent
- 1-5 → 🔵 Acceptable
- 5-50 → 🟠 Concerning
- \>50 → 🔴 Unsafe

### pH:
- 6.5-8.5 → 🟢 Safe
- Other → 🔴 Unsafe

---

## 🔒 **ACCESS RULES**

```
Sensor Module → Field Workers ONLY
Admin Summary → Admins ONLY  
Client Dashboard → Clients ONLY
AI Files (.py/.pkl) → Backend ONLY (protected)
```

---

## 🆘 **TROUBLESHOOTING**

**Can't access sensor pages?**
→ Check role = field_worker

**No water quality data?**
→ Field worker must submit & admin must verify

**Charts not showing?**
→ Need at least 2 verified readings

**AI won't run?**
→ Check Python path: C:\Python313\python.exe

---

## 📞 **DOCUMENTATION**

- **Full Guide:** SENSOR_ACCESS_CONTROL_README.md
- **Client Guide:** CLIENT_WATER_QUALITY_AUTO_DISPLAY.md
- **Quick Start:** QUICK_START_GUIDE.md
- **Complete Summary:** COMPLETE_SYSTEM_SUMMARY.md

---

**Status:** ✅ OPERATIONAL | **Version:** 1.0.0








