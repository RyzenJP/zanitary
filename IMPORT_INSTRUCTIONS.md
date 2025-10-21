# Import/Merge Sanitary System into Another Project

This guide will help you import the exported sanitary system files into an existing project folder.

## 🚀 Quick Import Options

### Option 1: Using Batch File (Recommended - Easiest)

1. **Double-click** the `import_to_project.bat` file
2. When prompted, provide:
   - **Source path**: Path to your exported sanitary folder (e.g., `C:\backup\sanitary_export`)
   - **Target project path**: Path to your existing project (e.g., `C:\xampp\htdocs\my_project`)
   - **Overwrite mode**: Type `overwrite` if you want to replace existing files

**Usage Examples:**
```cmd
import_to_project.bat "C:\backup\sanitary_export" "C:\xampp\htdocs\my_project"
import_to_project.bat "C:\backup\sanitary_export" "C:\xampp\htdocs\my_project" overwrite
```

### Option 2: Using PowerShell Script (Advanced)

1. **Right-click** on `import_to_project.ps1` and select "Run with PowerShell"
2. Or open PowerShell as Administrator and run:

**Usage Examples:**
```powershell
# Safe mode (skip existing files)
.\import_to_project.ps1 -SourcePath "C:\backup\sanitary_export" -TargetProjectPath "C:\xampp\htdocs\my_project"

# Overwrite mode (replace existing files)
.\import_to_project.ps1 -SourcePath "C:\backup\sanitary_export" -TargetProjectPath "C:\xampp\htdocs\my_project" -OverwriteExisting

# With custom subfolder name
.\import_to_project.ps1 -SourcePath "C:\backup\sanitary_export" -TargetProjectPath "C:\xampp\htdocs\my_project" -SanitarySubfolder "water_system"
```

## 📁 What Happens During Import

### File Structure After Import
```
your_existing_project/
├── your_existing_files...
├── sanitary/                    # ← Sanitary system imported here
│   ├── index.php
│   ├── client.php
│   ├── dashboard.php
│   ├── ajax/
│   ├── api/
│   ├── assets/
│   ├── config/
│   ├── includes/
│   └── ... (all sanitary files)
├── sanitary_integration_report.txt  # ← Integration summary
└── sanitary.backup.20241201_143022/ # ← Backup (if overwrite mode)
```

### Import Modes

#### 🔒 Safe Mode (Default)
- **Skips existing files** to prevent overwriting
- **Creates backup** before importing
- **Reports conflicts** for manual review
- **Best for**: First-time integration

#### ⚡ Overwrite Mode
- **Replaces existing files** with sanitary versions
- **Creates backup** of existing files
- **Forces integration** of all files
- **Best for**: Updates or when you want to replace everything

## 🔧 Post-Import Configuration

### 1. Database Configuration
Update these files with your project's database settings:

**File: `db.php`**
```php
// Update database connection details
$host = 'localhost';
$dbname = 'your_database_name';
$username = 'your_username';
$password = 'your_password';
```

### 2. File Path Updates
Search and update hardcoded paths in these files:

**Files to check:**
- `sanitary/config/email_config.php`
- `sanitary/config/sms_config.php`
- `sanitary/phpmailer_config.php`
- Any files containing `C:\xampp\htdocs\sanitary`

**Example path updates:**
```php
// OLD (update these)
$base_path = "C:\\xampp\\htdocs\\sanitary";

// NEW (update to your project path)
$base_path = "C:\\xampp\\htdocs\\your_project\\sanitary";
```

### 3. URL Configuration
Update base URLs in configuration files:

```php
// Update base URL
$base_url = "http://localhost/your_project/sanitary/";
```

### 4. Integration with Main Project

#### Option A: Direct Integration
- Access sanitary system at: `http://localhost/your_project/sanitary/`
- Update your main project's navigation to include sanitary links

#### Option B: Subdomain Integration
- Move sanitary folder to: `C:\xampp\htdocs\sanitary/`
- Access at: `http://localhost/sanitary/`

#### Option C: Custom Integration
- Copy specific files you need into your main project
- Update includes and references accordingly

## 🛠️ Troubleshooting

### Common Issues

#### 1. Permission Errors
```cmd
# Run as Administrator
Right-click Command Prompt → "Run as administrator"
```

#### 2. Path Too Long
- Use shorter folder names
- Move to root directory (e.g., `C:\project\`)

#### 3. File Conflicts
- Check the integration report for conflict details
- Manually review and merge conflicting files
- Use overwrite mode if you want to replace everything

#### 4. Database Connection Issues
- Verify database credentials in `db.php`
- Ensure database exists and is accessible
- Check MySQL/Apache services are running

### Manual File Merging

If you have conflicts, you can manually merge files:

1. **Compare files** using a diff tool
2. **Keep both versions** if they serve different purposes
3. **Merge content** if they're similar
4. **Update references** in other files

## 📋 Integration Checklist

After importing, verify these items:

- [ ] **Files imported** successfully (check integration report)
- [ ] **Database connection** updated and working
- [ ] **File paths** updated in config files
- [ ] **Base URLs** updated for your environment
- [ ] **Permissions** set correctly on uploaded files
- [ ] **Email configuration** updated (if using email features)
- [ ] **SMS configuration** updated (if using SMS features)
- [ ] **Main project navigation** updated to include sanitary links
- [ ] **Application tested** and working properly

## 🔗 Integration Examples

### Example 1: Adding to Existing Website
```php
// In your main project's navigation
<a href="sanitary/index.php">Water Quality System</a>
<a href="sanitary/client.php">Client Portal</a>
<a href="sanitary/dashboard.php">Admin Dashboard</a>
```

### Example 2: API Integration
```php
// In your main project, call sanitary APIs
$sanitary_api = "http://localhost/your_project/sanitary/api/";
$response = file_get_contents($sanitary_api . "get_field_workers.php");
```

### Example 3: Database Integration
```php
// Include sanitary database connection
require_once 'db.php';

// Use sanitary database functions
$sanitary_data = getSanitaryData();
```

## 📞 Support

If you encounter issues:

1. **Check the integration report** for specific error details
2. **Review file permissions** on the target directory
3. **Verify database connectivity** and credentials
4. **Test individual components** (database, email, SMS)
5. **Check Apache/MySQL logs** for server-side errors

---

**Created**: $(Get-Date)  
**Tools**: import_to_project.bat, import_to_project.ps1  
**Purpose**: Import exported sanitary system into existing projects
