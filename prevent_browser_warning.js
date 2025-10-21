/**
 * Prevent Browser "Form Resubmission" Warning
 * This script prevents the browser warning that appears when navigating back
 * to a page that had form submissions.
 */

// Prevent form resubmission on page refresh/back navigation
if (window.history.replaceState) {
    window.history.replaceState(null, null, window.location.href);
}

// Handle page show event (when navigating back from cache)
window.addEventListener('pageshow', function(event) {
    if (event.persisted) {
        // Page was loaded from cache, reload to get fresh data
        window.location.reload();
    }
});

// Prevent back button issues on form submission pages
window.addEventListener('load', function() {
    // Replace current history state to prevent back button issues
    if (typeof window.history.pushState === 'function') {
        window.history.pushState('forward', null, window.location.href);
    }
});

// Handle back button navigation
window.addEventListener('popstate', function(event) {
    // If user tries to go back to a form submission page, redirect to current page
    if (event.state === 'forward') {
        window.location.href = window.location.href;
    }
});

// Enhanced form submission handler to prevent resubmission
function handleFormSubmission(form, successCallback) {
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Disable submit button to prevent double submission
        const submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = true;
            const originalText = submitBtn.textContent || submitBtn.value;
            submitBtn.textContent = 'Processing...';
            submitBtn.value = 'Processing...';
        }
        
        // Get form data
        const formData = new FormData(form);
        
        // Submit via fetch
        fetch(form.action || window.location.href, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Replace current history state to prevent back button issues
                if (window.history.replaceState) {
                    window.history.replaceState(null, null, window.location.href);
                }
                
                // Execute success callback
                if (typeof successCallback === 'function') {
                    successCallback(data);
                }
                
                // Show success message
                showNotification('Success!', 'Operation completed successfully.', 'success');
            } else {
                showNotification('Error', data.message || 'An error occurred.', 'error');
            }
        })
        .catch(error => {
            console.error('Form submission error:', error);
            showNotification('Error', 'An error occurred while processing your request.', 'error');
        })
        .finally(() => {
            // Re-enable submit button
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
                submitBtn.value = originalText;
            }
        });
    });
}

// Notification system
function showNotification(title, message, type = 'info') {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
    notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    notification.innerHTML = `
        <strong>${title}</strong> ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    // Add to page
    document.body.appendChild(notification);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.remove();
        }
    }, 5000);
}

// Initialize on DOM ready
document.addEventListener('DOMContentLoaded', function() {
    // Apply to all forms with method="post"
    const forms = document.querySelectorAll('form[method="post"]');
    forms.forEach(form => {
        handleFormSubmission(form);
    });
    
    // Prevent browser warning for specific pages
    const currentPage = window.location.pathname;
    const formSubmissionPages = [
        '/dashboard.php',
        '/client_dashboard_main.php',
        '/field_worker_dashboard.php',
        '/admin_water_quality_monitoring.php'
    ];
    
    if (formSubmissionPages.some(page => currentPage.includes(page))) {
        // Replace history state to prevent back button warning
        if (window.history.replaceState) {
            window.history.replaceState(null, null, window.location.href);
        }
    }
});

// Export functions for use in other scripts
window.preventBrowserWarning = {
    handleFormSubmission,
    showNotification
};
