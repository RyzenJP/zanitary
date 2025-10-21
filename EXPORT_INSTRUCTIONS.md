# Sanitary System Export Instructions

This guide will help you export all files from the sanitary folder so you can copy them to another location.

## Quick Export Options

### Option 1: Using Batch File (Recommended - Easiest)

1. **Double-click** the `export_all_files.bat` file
2. When prompted, enter the destination path where you want to copy all files
   - Example: `C:\backup\sanitary_export`
   - Example: `D:\my_projects\sanitary_backup`
3. The script will copy all files and create a summary

**Usage Examples:**
```cmd
export_all_files.bat "C:\backup\sanitary_export"
export_all_files.bat "D:\my_projects\sanitary_backup"
```

### Option 2: Using PowerShell Script (Advanced)

1. **Right-click** on `export_all_files.ps1` and select "Run with PowerShell"
2. Or open PowerShell as Administrator and run:
   ```powershell
   .\export_all_files.ps1 -DestinationPath "C:\backup\sanitary_export"
   ```

**Usage Examples:**
```powershell
.\export_all_files.ps1 -DestinationPath "C:\backup\sanitary_export"
.\export_all_files.ps1 -DestinationPath "D:\my_projects\sanitary_backup"
```

## What Gets Exported

The export includes **ALL** files and folders from the sanitary directory:

### Main Files
- **PHP files**: All application logic, APIs, and handlers
- **HTML files**: Templates and static pages
- **CSS files**: Styling and themes
- **JavaScript files**: Client-side functionality
- **SQL files**: Database schemas and data
- **Configuration files**: Email, SMS, and system configs

### Key Directories
- `ajax/` - AJAX request handlers
- `api/` - REST API endpoints
- `assets/` - CSS, JavaScript, images, fonts
- `config/` - System configuration files
- `device/` - Device integration code
- `includes/` - PHP includes and service classes
- `js/` - JavaScript files
- `modals/` - Modal components
- `partials/` - Template partials
- `phpmailer/` - Email library
- `public/` - Public assets
- `scripts/` - Utility scripts
- `tests/` - Test files
- `uploads/` - User uploaded files

### File Count Summary
- **PHP files**: ~200+ files
- **HTML files**: ~10+ files
- **CSS files**: ~50+ files
- **JavaScript files**: ~30+ files
- **Image files**: ~100+ files
- **SQL files**: ~5+ files
- **Markdown files**: ~20+ files

## After Export

1. **Check the export**: Verify all files were copied to your destination folder
2. **Review the summary**: Check the `export_summary.txt` file for details
3. **Copy to final location**: Move the exported folder to your desired location
4. **Update configurations**: Update any hardcoded paths in config files if needed

## Troubleshooting

### If the batch file doesn't work:
1. Make sure you're running it from the sanitary folder
2. Check that the destination path exists or can be created
3. Run Command Prompt as Administrator if you get permission errors

### If PowerShell script doesn't work:
1. Make sure PowerShell execution policy allows scripts:
   ```powershell
   Set-ExecutionPolicy -ExecutionPolicy RemoteSigned -Scope CurrentUser
   ```
2. Run PowerShell as Administrator if needed

### Common Issues:
- **Permission denied**: Run as Administrator
- **Path too long**: Use shorter destination paths
- **Disk space**: Ensure enough free space for the export

## Manual Copy Alternative

If the scripts don't work, you can manually copy:

1. **Select all files** in `C:\xampp\htdocs\sanitary`
2. **Copy** (Ctrl+C)
3. **Navigate** to your destination folder
4. **Paste** (Ctrl+V)

**Note**: Manual copy might miss hidden files or have permission issues with some files.

## File Structure After Export

```
your_destination_folder/
├── export_summary.txt          # Export details
├── index.php                   # Main application file
├── client.php                  # Client interface
├── dashboard.php               # Admin dashboard
├── ajax/                       # AJAX handlers
├── api/                        # API endpoints
├── assets/                     # CSS, JS, images
├── config/                     # Configuration files
├── includes/                   # PHP includes
├── modals/                     # Modal components
├── partials/                   # Template partials
├── phpmailer/                  # Email library
├── uploads/                    # User uploads
└── ... (all other files and folders)
```

## Next Steps

After exporting:
1. **Test the copied files** in the new location
2. **Update database connections** if moving to a different server
3. **Update file paths** in configuration files if needed
4. **Set proper permissions** on the new location
5. **Test the application** to ensure everything works

---

**Created**: $(Get-Date)  
**Source**: C:\xampp\htdocs\sanitary  
**Scripts**: export_all_files.bat, export_all_files.ps1
