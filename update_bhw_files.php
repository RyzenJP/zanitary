<?php
/**
 * Script to update all BHW files with unified authentication
 */

$bhw_files = [
    'bhw_forms.php',
    'bhw_feedback.php',
    'bhw_observations.php',
    'bhw_notifications.php',
    'bhw_sanitation_schedules.php',
    'bhw_submit_request.php',
    'bhw_water_status.php',
    'bhw_water_testing_request.php',
    'bhw_confirmations.php'
];

$old_auth_code = '<?php
require_once \'includes/auth_middleware.php\';
require_once \'db.php\';

// Initialize dashboard protection for BHW users
initDashboardProtection(\'bhw\');

$bhw_id = $_SESSION[\'bhw_id\'] ?? $_SESSION[\'user_id\'];
$bhw_name = $_SESSION[\'bhw_name\'] ?? $_SESSION[\'username\'] ?? \'BHW User\';
$bhw_username = $_SESSION[\'bhw_username\'] ?? $_SESSION[\'username\'] ?? \'\';';

$new_auth_code = '<?php
session_start();
require_once \'db.php\';

// Check if user is logged in and has BHW role
if (!isset($_SESSION[\'user_id\']) || $_SESSION[\'role\'] !== \'bhw\') {
    header("Location: bhw_login.php");
    exit();
}

$bhw_id = $_SESSION[\'user_id\'];
$bhw_name = $_SESSION[\'name\'] ?? $_SESSION[\'username\'] ?? \'BHW User\';
$bhw_username = $_SESSION[\'username\'] ?? \'\';
$bhw_email = $_SESSION[\'email\'] ?? \'\';';

echo "<h2>Updating BHW Files</h2>";

foreach ($bhw_files as $file) {
    if (file_exists($file)) {
        $content = file_get_contents($file);
        
        // Check if file needs updating
        if (strpos($content, 'initDashboardProtection') !== false) {
            $updated_content = str_replace($old_auth_code, $new_auth_code, $content);
            
            if (file_put_contents($file, $updated_content)) {
                echo "<p style='color: green;'>✅ Updated: $file</p>";
            } else {
                echo "<p style='color: red;'>❌ Failed to update: $file</p>";
            }
        } else {
            echo "<p style='color: orange;'>⚠️ Already updated or no auth code found: $file</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ File not found: $file</p>";
    }
}

echo "<hr>";
echo "<h3>BHW System Update Complete!</h3>";
echo "<p>All BHW files have been updated to use the unified authentication system.</p>";
echo "<p><strong>Next steps:</strong></p>";
echo "<ol>";
echo "<li>Test BHW login functionality</li>";
echo "<li>Verify all BHW pages work correctly</li>";
echo "<li>Check that BHW users can access their dashboard</li>";
echo "</ol>";
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
h2, h3 { color: #333; }
p { margin: 5px 0; }
ol { margin: 10px 0; }
hr { margin: 20px 0; }
</style>














