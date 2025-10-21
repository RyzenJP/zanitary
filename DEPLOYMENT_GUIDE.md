# Online Deployment Guide

## Database Configuration

### Step 1: Update Database Credentials
1. Open `config/database.php`
2. Update the online hosting settings section with your hosting provider's details:
   ```php
   // Online hosting settings - UPDATE THESE WITH YOUR HOSTING PROVIDER'S DETAILS
   $servername = "localhost"; // Usually localhost for most hosting providers
   $username = "YOUR_HOSTING_DATABASE_USERNAME"; // Your hosting database username
   $password = "YOUR_DATABASE_PASSWORD"; // Your hosting database password
   $dbname = "YOUR_DATABASE_NAME"; // Your hosting database name
   ```

### Step 2: Common Hosting Provider Settings

#### cPanel/Shared Hosting:
- Server: `localhost` (usually)
- Username: Usually provided by hosting provider
- Password: Set by you in cPanel
- Database Name: Usually `username_databasename`

#### VPS/Dedicated Server:
- Server: `localhost` or your server IP
- Username: Root or custom user
- Password: Your MySQL password
- Database Name: Your chosen database name

## File Upload Checklist

### Required Files to Upload:
- All PHP files
- `config/` folder (with database.php)
- `assets/` folder
- `js/` folder
- `css/` folder (if separate)
- `uploads/` folder (create if it doesn't exist)
- `phpmailer/` folder
- `includes/` folder

### File Permissions:
- Set folders to 755: `chmod 755 folder_name`
- Set PHP files to 644: `chmod 644 *.php`
- Set uploads folder to 777: `chmod 777 uploads/`

## Database Import

1. Export your local database:
   ```sql
   mysqldump -u root -p u520834156_DBBagoWaters25 > database_backup.sql
   ```

2. Import to hosting database:
   - Use phpMyAdmin on your hosting control panel
   - Or use command line: `mysql -u username -p database_name < database_backup.sql`

## Common Issues and Solutions

### Issue 1: "Database connection failed"
- **Solution**: Check database credentials in `config/database.php`
- Verify database name, username, and password are correct

### Issue 2: "Access denied" errors
- **Solution**: Check file permissions
- Ensure PHP files are readable (644)
- Ensure folders are executable (755)

### Issue 3: "File not found" errors
- **Solution**: Check file paths
- Ensure all required files are uploaded
- Check case sensitivity (Linux servers are case-sensitive)

### Issue 4: Session issues
- **Solution**: Check session configuration
- Ensure `session_start()` is called before any output
- Check if sessions are enabled on hosting

### Issue 5: Email not working
- **Solution**: Update email settings
- Check SMTP settings in `phpmailer_config.php`
- Use hosting provider's SMTP settings

## Testing After Deployment

1. Test database connection
2. Test user login
3. Test all major functions:
   - Client management
   - Appointments
   - Service requests
   - Concerns
   - Map functionality
   - Email notifications

## Support

If you encounter issues:
1. Check error logs in your hosting control panel
2. Enable PHP error reporting temporarily
3. Test database connection separately
4. Verify all files are uploaded correctly


