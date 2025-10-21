<?php
/**
 * Authentication Middleware for Dashboard Protection
 * 
 * This middleware provides:
 * 1. Session-based navigation protection
 * 2. Cache control headers to prevent browser back button issues
 * 3. Role-based access control
 * 4. Automatic redirects for unauthorized access
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Set cache control headers to prevent browser caching
 */
function setNoCacheHeaders() {
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
    header("Cache-Control: post-check=0, pre-check=0", false);
    header("Pragma: no-cache");
    header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['username']) || isset($_SESSION['client_id']);
}

/**
 * Get current user role
 */
function getUserRole() {
    return $_SESSION['role'] ?? null;
}

/**
 * Check if user has specific role
 */
function hasRole($role) {
    return getUserRole() === $role;
}

/**
 * Require authentication - redirect to login if not authenticated
 */
function requireAuth() {
    if (!isLoggedIn()) {
        // Set cache control headers
        setNoCacheHeaders();
        
        // Store intended destination for redirect after login
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        
        // Redirect to appropriate login page
        if (strpos($_SERVER['REQUEST_URI'], 'client_') !== false) {
            header('Location: login.php');
        } else {
            header('Location: index.php');
        }
        exit();
    }
}

/**
 * Require specific role - redirect if user doesn't have required role
 */
function requireRole($role) {
    requireAuth();
    
    if (!hasRole($role)) {
        setNoCacheHeaders();
        $_SESSION['error_message'] = "Access denied. You don't have permission to access this page.";
        
        // Redirect based on user's actual role
        if (hasRole('client')) {
            header('Location: client_dashboard_main.php');
        } elseif (hasRole('admin')) {
            header('Location: dashboard.php');
        } else {
            header('Location: index.php');
        }
        exit();
    }
}

/**
 * Prevent logged-in users from accessing login/index pages
 */
function preventLoggedInAccess() {
    if (isLoggedIn()) {
        setNoCacheHeaders();
        
        // Redirect based on user role
        if (hasRole('client')) {
            header('Location: client_dashboard_main.php');
        } elseif (hasRole('admin')) {
            header('Location: dashboard.php');
        } elseif (hasRole('fhsis_super_admin')) {
            header('Location: super_admin_dashboard.php');
        } elseif (hasRole('field_worker')) {
            header('Location: map.php');
        } else {
            header('Location: dashboard.php');
        }
        exit();
    }
}

/**
 * Initialize dashboard protection
 * Call this at the beginning of each dashboard file
 */
function initDashboardProtection($requiredRole = null) {
    // Set cache control headers
    setNoCacheHeaders();
    
    // Require authentication
    requireAuth();
    
    // Require specific role if specified
    if ($requiredRole) {
        requireRole($requiredRole);
    }
    
    // Set session timeout (optional - 8 hours)
    $timeout = 8 * 60 * 60; // 8 hours in seconds
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout) {
        session_unset();
        session_destroy();
        header('Location: index.php?timeout=1');
        exit();
    }
    $_SESSION['last_activity'] = time();
}

/**
 * Initialize login page protection
 * Call this at the beginning of login/index pages
 */
function initLoginProtection() {
    // Set cache control headers
    setNoCacheHeaders();
    
    // Prevent logged-in users from accessing login pages
    preventLoggedInAccess();
}

/**
 * Add JavaScript for additional client-side protection
 */
function getClientSideProtectionScript() {
    return "
    <script>
    // Prevent browser back button from showing cached pages
    window.addEventListener('pageshow', function(event) {
        if (event.persisted) {
            window.location.reload();
        }
    });
    
    // Prevent form resubmission on page refresh
    if (window.history.replaceState) {
        window.history.replaceState(null, null, window.location.href);
    }
    
    // Disable browser back button for sensitive pages
    window.addEventListener('load', function() {
        if (typeof window.history.pushState === 'function') {
            window.history.pushState('forward', null, window.location.href);
        }
    });
    
    window.addEventListener('popstate', function() {
        // Redirect to dashboard if user tries to go back
        window.location.href = window.location.href;
    });
    
    // Enhanced form submission prevention
    document.addEventListener('DOMContentLoaded', function() {
        // Apply to all forms with method='post'
        const forms = document.querySelectorAll('form[method=\"post\"]');
        forms.forEach(form => {
            form.addEventListener('submit', function(e) {
                // Replace history state after form submission
                setTimeout(() => {
                    if (window.history.replaceState) {
                        window.history.replaceState(null, null, window.location.href);
                    }
                }, 100);
            });
        });
    });
    </script>
    ";
}

/**
 * Add meta tags for cache control
 */
function getCacheControlMetaTags() {
    return '
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    ';
}
?>
