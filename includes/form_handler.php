<?php
/**
 * Form Handler Utilities
 * Prevents browser "form resubmission" warnings
 */

/**
 * Set proper headers to prevent browser caching and form resubmission warnings
 */
function setFormSubmissionHeaders() {
    // Prevent caching
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // Set content type
    header('Content-Type: text/html; charset=UTF-8');
}

/**
 * Handle form submission with proper redirect to prevent resubmission
 * @param string $redirectUrl URL to redirect to after processing
 * @param string $successMessage Success message to display
 * @param string $errorMessage Error message to display
 */
function handleFormSubmission($redirectUrl, $successMessage = 'Operation completed successfully', $errorMessage = 'An error occurred') {
    // Set headers
    setFormSubmissionHeaders();
    
    // Process the form (this should be done before calling this function)
    // ...
    
    // Store message in session
    $_SESSION['success_message'] = $successMessage;
    
    // Redirect to prevent form resubmission
    header("Location: $redirectUrl");
    exit();
}

/**
 * Handle AJAX form submission response
 * @param bool $success Whether the operation was successful
 * @param string $message Message to return
 * @param array $data Additional data to return
 */
function handleAjaxFormSubmission($success, $message, $data = []) {
    header('Content-Type: application/json');
    
    $response = [
        'success' => $success,
        'message' => $message
    ];
    
    if (!empty($data)) {
        $response['data'] = $data;
    }
    
    echo json_encode($response);
    exit();
}

/**
 * Get the JavaScript code to prevent browser warnings
 * @return string JavaScript code
 */
function getBrowserWarningPreventionScript() {
    return '
    <script>
    // Prevent form resubmission warning
    if (window.history.replaceState) {
        window.history.replaceState(null, null, window.location.href);
    }
    
    // Handle page show event
    window.addEventListener("pageshow", function(event) {
        if (event.persisted) {
            window.location.reload();
        }
    });
    
    // Prevent back button issues
    window.addEventListener("load", function() {
        if (typeof window.history.pushState === "function") {
            window.history.pushState("forward", null, window.location.href);
        }
    });
    
    window.addEventListener("popstate", function(event) {
        if (event.state === "forward") {
            window.location.href = window.location.href;
        }
    });
    </script>';
}

/**
 * Add meta tags to prevent caching
 * @return string Meta tags HTML
 */
function getNoCacheMetaTags() {
    return '
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">';
}

/**
 * Enhanced form submission handler for AJAX forms
 * @param string $formId Form ID to attach handler to
 * @return string JavaScript code
 */
function getAjaxFormHandler($formId) {
    return "
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('$formId');
        if (form) {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                
                const submitBtn = form.querySelector('button[type=\"submit\"], input[type=\"submit\"]');
                if (submitBtn) {
                    submitBtn.disabled = true;
                    const originalText = submitBtn.textContent || submitBtn.value;
                    submitBtn.textContent = 'Processing...';
                }
                
                const formData = new FormData(form);
                
                fetch(form.action || window.location.href, {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Replace history state to prevent back button warning
                        if (window.history.replaceState) {
                            window.history.replaceState(null, null, window.location.href);
                        }
                        
                        // Show success message
                        if (typeof showNotification === 'function') {
                            showNotification('Success', data.message, 'success');
                        } else {
                            alert(data.message);
                        }
                        
                        // Reset form if needed
                        if (data.resetForm !== false) {
                            form.reset();
                        }
                    } else {
                        if (typeof showNotification === 'function') {
                            showNotification('Error', data.message, 'error');
                        } else {
                            alert(data.message);
                        }
                    }
                })
                .catch(error => {
                    console.error('Form submission error:', error);
                    if (typeof showNotification === 'function') {
                        showNotification('Error', 'An error occurred while processing your request.', 'error');
                    } else {
                        alert('An error occurred while processing your request.');
                    }
                })
                .finally(() => {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.textContent = originalText;
                    }
                });
            });
        }
    });
    </script>";
}
?>
