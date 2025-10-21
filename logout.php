<?php
session_start();

// Clear any session data
session_unset();
session_destroy();

// Add enhanced cache-busting headers to prevent form data caching
header("Cache-Control: no-cache, no-store, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");
header("Last-Modified: " . gmdate("D, d M Y H:i:s") . " GMT");
header("Cache-Control: post-check=0, pre-check=0", false);

// Redirect to login page with logout parameter to trigger field clearing
header("Location: index.php?logout=1");
exit();
?>
