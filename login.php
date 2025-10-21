<style>
    @import url('https://fonts.googleapis.com/css?family=Poppins:400,500,600,700,800,900');

    [type="checkbox"]:checked,
    [type="checkbox"]:not(:checked) {
        position: absolute;
        left: -9999px;
    }

    .checkbox:checked+label,
    .checkbox:not(:checked)+label {
        position: relative;
        display: block;
        text-align: center;
        width: 60px;
        height: 30px;
        border-radius: 24px;
        padding: 0;
        margin: 10px auto;
        cursor: pointer;
        background-color: #ffeba7;
    }

    .checkbox:checked+label::before,
    .checkbox:not(:checked)+label::before {
        position: absolute;
        display: block;
        width: 25px;
        height: 25px;
        border-radius: 50%;
        color: #ffeba7;
        background-color: #102770;
        font-family: 'unicons';
        content: '\eb4f';
        z-index: 20;
        top: 2px;
        left: 3px;
        line-height: 25px;
        text-align: center;
        font-size: 18px;
        transition: all 0.5s ease;
    }

    .checkbox:checked+label::before {
        transform: translateX(29px) rotate(-287deg);
    }

    .card-3d-wrap {
        position: relative;
        width: 440px;
        max-width: 100%;
        height: 400px;
        -webkit-transform-style: preserve-3d;
        transform-style: preserve-3d;
        perspective: 800px;
        margin-top: 60px;
    }

    .card-3d-wrapper {
        width: 100%;
        height: 100%;
        position: absolute;
        top: 0;
        left: 0;
        -webkit-transform-style: preserve-3d;
        transform-style: preserve-3d;
        transition: all 600ms ease-out;
    }

    .card-front,
    .card-back {
        width: 100%;
        height: 100%;
        background-color: #fff;
        /* background-image: url('https://s3-us-west-2.amazonaws.com/s.cdpn.io/1462889/pat.svg'); */
        background-position: bottom center;
        background-repeat: no-repeat;
        background-size: 300%;
        position: absolute;
        border-radius: 6px;
        left: 0;
        top: 0;
        -webkit-transform-style: preserve-3d;
        transform-style: preserve-3d;
        -webkit-backface-visibility: hidden;
        -moz-backface-visibility: hidden;
        -o-backface-visibility: hidden;
        backface-visibility: hidden;
    }

    .card-back {
        transform: rotateY(180deg);
    }

    .checkbox:checked~.card-3d-wrap .card-3d-wrapper {
        transform: rotateY(180deg);
    }

    .center-wrap {
        position: absolute;
        width: 100%;
        padding: 0 35px;
        top: 55%;
        /* ⬅️ Adjusted from 50% */
        left: 0;
        transform: translate3d(0, -50%, 35px) perspective(100px);
        z-index: 20;
        display: block;
    }

    .form-group {
        position: relative;
        display: block;
        margin: 0;
        padding: 0;
    }

    .form-style {
        padding: 10px;
        height: 48px;
        width: 100%;
        font-weight: 500;
        border-radius: 15px !important;
        font-size: 14px;
        line-height: 22px;
        letter-spacing: 0.5px;
        outline: none;
        color: #2d2a3e;
        background-color: #dbdbdb;
        border: none;
        -webkit-transition: all 200ms linear;
        transition: all 200ms linear;
    }

    .form-style:focus,
    .form-style:active {
        border: none;
        outline: none;
        box-shadow: 0 4px 8px 0 rgba(21, 21, 21, .2);
    }

    .input-icon {
        position: absolute;
        top: 0;
        left: 18px;
        height: 48px;
        font-size: 24px;
        line-height: 48px;
        text-align: left;
        color: #ffeba7;
        -webkit-transition: all 200ms linear;
        transition: all 200ms linear;
    }

    .form-group input:-ms-input-placeholder {
        color: #102770;
        opacity: 0.7;
        -webkit-transition: all 200ms linear;
        transition: all 200ms linear;
    }

    .form-group input::-moz-placeholder {
        color: #102770;
        opacity: 0.7;
        -webkit-transition: all 200ms linear;
        transition: all 200ms linear;
    }

    .form-group input:-moz-placeholder {
        color: #102770;
        opacity: 0.7;
        -webkit-transition: all 200ms linear;
        transition: all 200ms linear;
    }

    .form-group input::-webkit-input-placeholder {
        color: #102770;
        opacity: 0.7;
        -webkit-transition: all 200ms linear;
        transition: all 200ms linear;
    }

    .form-group input:focus:-ms-input-placeholder {
        opacity: 0;
        -webkit-transition: all 200ms linear;
        transition: all 200ms linear;
    }

    .form-group input:focus::-moz-placeholder {
        opacity: 0;
        -webkit-transition: all 200ms linear;
        transition: all 200ms linear;
    }

    .form-group input:focus:-moz-placeholder {
        opacity: 0;
        -webkit-transition: all 200ms linear;
        transition: all 200ms linear;
    }

    .form-group input:focus::-webkit-input-placeholder {
        opacity: 0;
        -webkit-transition: all 200ms linear;
        transition: all 200ms linear;
    }

    .btn {
        border-radius: 4px;
        height: 44px;
        font-size: 13px;
        font-weight: 600;
        text-transform: uppercase;
        -webkit-transition: all 200ms linear;
        transition: all 200ms linear;
        padding: 0 30px;
        letter-spacing: 1px;
        display: -webkit-inline-flex;
        display: -ms-inline-flexbox;
        display: inline-flex;
        -webkit-align-items: center;
        -moz-align-items: center;
        -ms-align-items: center;
        align-items: center;
        -webkit-justify-content: center;
        -moz-justify-content: center;
        -ms-justify-content: center;
        justify-content: center;
        -ms-flex-pack: center;
        text-align: center;
        border: none;
        background-color: #ffeba7;
        color: #102770;
        box-shadow: 0 8px 24px 0 rgba(255, 235, 167, .2);
    }

    .btn:active,
    .btn:focus {
        background-color: #102770;
        color: #ffeba7;
        box-shadow: 0 8px 24px 0 rgba(16, 39, 112, .2);
    }

    .btn:hover {
        background-color: #102770;
        color: #ffeba7;
        box-shadow: 0 8px 24px 0 rgba(16, 39, 112, .2);
    }

    .logo {
        position: absolute;
        top: 30px;
        right: 30px;
        display: block;
        z-index: 100;
        transition: all 250ms linear;
    }

    .logo img {
        height: 26px;
        width: auto;
        display: block;
    }

    /* Login Links Styling */
    .login-links a {
        color: #102770 !important;
        text-decoration: none !important;
        font-size: 14px;
        font-weight: 500;
        opacity: 1 !important;
        transition: all 0.3s ease;
        display: inline-block;
        padding: 5px 10px;
        border-radius: 8px;
        background: rgba(16, 39, 112, 0.1);
        border: 1px solid rgba(16, 39, 112, 0.2);
    }

    .login-links a:hover {
        color: #ffeba7 !important;
        background: #102770;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(16, 39, 112, 0.3);
    }

    /* Prevent autofill styling */
    input:-webkit-autofill,
    input:-webkit-autofill:hover,
    input:-webkit-autofill:focus,
    input:-webkit-autofill:active {
        -webkit-box-shadow: 0 0 0 30px #dbdbdb inset !important;
        -webkit-text-fill-color: #2d2a3e !important;
        background-color: #dbdbdb !important;
        transition: background-color 5000s ease-in-out 0s;
    }

    /* Background blur effect for modal */
    .modal-backdrop-blur {
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        background-color: rgba(0, 0, 0, 0.3) !important;
    }

    /* Blur effect for background when modal is open */
    body.modal-open {
        overflow: hidden;
    }

    .background-blur {
        filter: blur(5px);
        -webkit-filter: blur(5px);
        transition: filter 0.3s ease;
    }

    /* Modal backdrop customization */
    .modal-backdrop {
        background-color: rgba(0, 0, 0, 0.4) !important;
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
    }

    /* Login form blur and dark overlay when modal is open */
    .login-form-blur {
        filter: blur(3px);
        -webkit-filter: blur(3px);
        opacity: 0.6;
        transition: all 0.3s ease;
        pointer-events: none;
    }

    /* Dark overlay for login form */
    .login-form-overlay {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.3);
        z-index: 1;
        border-radius: 6px;
        transition: all 0.3s ease;
    }
</style>


<div class="col-12 p-0 text-center align-self-center">
    <h6 class="mb-0 text-white"><span class="mx-2">Log In </span><span class="mx-2">Sign Up</span></h6>
    <input class="checkbox" type="checkbox" id="reg-log" name="reg-log" />
    <label for="reg-log"></label>
    <div class="card-3d-wrap mx-auto mt-2 mb-5" id="loginFormContainer">
        <div class="card-3d-wrapper">
            <!-- LOGIN FRONT -->
            <div class="card-front">
                <div class="center-wrap">
                    <div class="section text-center">
                        <h4 class="mb-4 pb-3">Log In</h4>

                        <?php if (isset($_GET['reset_success']) && $_GET['reset_success'] == '1'): ?>
                            <div class="alert alert-success" style="background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%); color: #155724; border: none; border-radius: 12px; padding: 15px; margin-bottom: 20px;">
                                <i class="fas fa-check-circle me-2"></i>
                                Password has been reset successfully! You can now login with your new password.
                            </div>
                        <?php endif; ?>

                        <!-- ✅ LOGIN FORM -->
                        <form method="POST" action="index.php" autocomplete="off">
                            <!-- Hidden dummy fields to trick browser autofill -->
                            <input type="text" style="display:none;" autocomplete="username">
                            <input type="password" style="display:none;" autocomplete="current-password">
                            
                            <div class="form-group">
                                <input type="text" name="username" class="form-style" placeholder="Enter Username"
                                    id="logemail" autocomplete="new-password" autocorrect="off" autocapitalize="off" 
                                    spellcheck="false" data-form-type="other">
                            </div>
                            <div class="form-group mt-3">
                                <input type="password" name="password" class="form-style" placeholder="Enter Password"
                                    id="logpass" autocomplete="new-password" autocomplete="off" autocapitalize="off" 
                                    spellcheck="false" data-form-type="other">
                            </div>
                            <button type="submit" class="btn mt-4 w-100 ">Login</button>
                        </form>
                        
                        <!-- Forgot Password Link -->
                        <div class="login-links mt-3">
                            <a href="#" data-bs-toggle="modal" data-bs-target="#forgotPasswordModal">
                                <i class="fas fa-key me-1"></i>
                                Forgot Password?
                            </a>
                        </div>
                        

                    </div>
                </div>
            </div>

            <!-- SIGNUP BACK -->
            <div class="card-back">
                <div class="center-wrap">
                    <div class="section text-center">
                        <h5 class="">Sign Up</h5>
                        <form method="POST" action="signup.php">
                            <div class="form-group">
                                <input type="text" name="username" class="form-style" placeholder="Your Username" required>
                            </div>
                            <div class="form-group mt-2">
                                <input type="email" name="email" class="form-style" placeholder="Your Email" required>
                            </div>
                            <div class="form-group mt-2">
                                <input type="text" name="phone" class="form-style" placeholder="Your Phone Number" required>
                            </div>
                            <div class="form-group mt-2">
                                <input type="password" name="password" class="form-style" placeholder="Your Password" required>
                            </div>
                            <div class="form-group mt-2 mb-2">
                                <input type="password" name="confirm_password" class="form-style" placeholder="Confirm Password" required>
                            </div>
                            <button type="submit" class="btn w-100">Sign Up</button>
                        </form>
                    </div>
                </div>
            </div>
            <!-- END SIGNUP -->
        </div>
    </div>
    <!-- END CARD -->
</div>

<!-- Forgot Password Modal -->
<div class="modal fade" id="forgotPasswordModal" tabindex="-1" aria-labelledby="forgotPasswordModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 20px; border: none; box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);">
            <div class="modal-header" style="border: none; padding: 30px 30px 0 30px;">
                <div class="text-center w-100">
                    <img src="DOH.png" alt="DOH Logo" style="width: 60px; height: 60px; border-radius: 50%; margin-bottom: 15px;">
                    <h4 class="modal-title fw-bold" id="forgotPasswordModalLabel" style="color: #333; margin: 0;">Forgot Password</h4>
                    <p class="text-muted mt-2 mb-0">Enter your email to reset your password</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="position: absolute; top: 20px; right: 20px;"></button>
            </div>
            <div class="modal-body" style="padding: 30px;">
                <div id="forgotPasswordAlert"></div>
                
                <form id="forgotPasswordForm">
                    <div class="mb-4">
                        <label for="forgotEmail" class="form-label fw-semibold" style="color: #333;">Email Address</label>
                        <div class="input-group">
                            <span class="input-group-text" style="background: #f8f9fa; border: 2px solid #e9ecef; border-right: none; border-radius: 12px 0 0 12px;">
                                <i class="fas fa-envelope text-muted"></i>
                            </span>
                            <input type="email" class="form-control" id="forgotEmail" name="email" 
                                   placeholder="Enter your email address" required
                                   style="border: 2px solid #e9ecef; border-left: none; border-radius: 0 12px 12px 0; padding: 12px 15px; font-size: 16px;">
                        </div>
                    </div>

                    <div class="d-grid mb-4">
                        <button type="submit" class="btn btn-primary btn-lg" 
                                style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; border-radius: 12px; padding: 12px 30px; font-size: 16px; font-weight: 600;">
                            <i class="fas fa-paper-plane me-2"></i>Send Reset Link
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<!-- Enhanced Security Enhancement Script -->
<script>
// Security Enhancement Script - Enhanced Version with Aggressive Autofill Prevention
document.addEventListener('DOMContentLoaded', function() {
    const usernameField = document.getElementById('logemail');
    const passwordField = document.getElementById('logpass');
    
    // Function to aggressively clear login fields
    function clearLoginFields() {
        if (usernameField) {
            usernameField.value = '';
            usernameField.setAttribute('value', '');
            // Change input type temporarily to clear autofill
            const originalType = usernameField.type;
            usernameField.type = 'password';
            usernameField.type = originalType;
            // Trigger multiple events to clear any cached data
            usernameField.dispatchEvent(new Event('input', { bubbles: true }));
            usernameField.dispatchEvent(new Event('change', { bubbles: true }));
            usernameField.dispatchEvent(new Event('blur', { bubbles: true }));
        }
        if (passwordField) {
            passwordField.value = '';
            passwordField.setAttribute('value', '');
            // Trigger multiple events to clear any cached data
            passwordField.dispatchEvent(new Event('input', { bubbles: true }));
            passwordField.dispatchEvent(new Event('change', { bubbles: true }));
            passwordField.dispatchEvent(new Event('blur', { bubbles: true }));
        }
    }
    
    // Function to prevent autofill more aggressively
    function preventAutofill() {
        // Change autocomplete attributes dynamically
        if (usernameField) {
            usernameField.setAttribute('autocomplete', 'new-password');
            usernameField.setAttribute('data-lpignore', 'true');
        }
        if (passwordField) {
            passwordField.setAttribute('autocomplete', 'new-password');
            passwordField.setAttribute('data-lpignore', 'true');
        }
        
        // Add random attributes to confuse autofill
        const randomAttr = 'autofill_' + Math.random().toString(36).substr(2, 9);
        if (usernameField) usernameField.setAttribute(randomAttr, 'true');
        if (passwordField) passwordField.setAttribute(randomAttr, 'true');
    }
    
    // Clear on initial load
    clearLoginFields();
    preventAutofill();
    
    // Check URL parameters for logout
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('logout') || urlParams.has('expired') || urlParams.has('timeout')) {
        // Multiple clearing attempts to ensure fields are empty
        clearLoginFields();
        setTimeout(clearLoginFields, 100);
        setTimeout(clearLoginFields, 500);
        setTimeout(preventAutofill, 100);
        
        // Clean URL without reloading
        if (window.history && window.history.replaceState) {
            const cleanUrl = window.location.pathname + window.location.hash;
            window.history.replaceState({}, document.title, cleanUrl);
        }
    }
    
    // Enhanced security clearing
    window.addEventListener('beforeunload', function() {
        clearLoginFields();
        preventAutofill();
    });
    
    document.addEventListener('visibilitychange', function() {
        if (document.hidden) {
            setTimeout(clearLoginFields, 100);
            setTimeout(preventAutofill, 100);
        }
    });
    
    // Clear when switching between login/signup
    const regLogCheckbox = document.getElementById('reg-log');
    if (regLogCheckbox) {
        regLogCheckbox.addEventListener('change', function() {
            setTimeout(function() {
                clearLoginFields();
                preventAutofill();
            }, 600);
        });
    }
    
    // Periodic clearing to prevent autofill
    setInterval(function() {
        if (usernameField && usernameField.value === '' && passwordField && passwordField.value === '') {
            // Only run prevention if fields are already empty
            preventAutofill();
        }
    }, 2000);
    
    // Clear any cached form data
    if (window.history && window.history.replaceState) {
        window.history.replaceState({}, document.title, window.location.pathname);
    }
    
    // Additional prevention on focus events
    if (usernameField) {
        usernameField.addEventListener('focus', function() {
            setTimeout(clearLoginFields, 50);
        });
    }
    if (passwordField) {
        passwordField.addEventListener('focus', function() {
            setTimeout(clearLoginFields, 50);
        });
    }
});

<!-- Forgot Password Modal Script -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const forgotPasswordForm = document.getElementById('forgotPasswordForm');
    const forgotPasswordAlert = document.getElementById('forgotPasswordAlert');
    
    if (forgotPasswordForm) {
        forgotPasswordForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const email = document.getElementById('forgotEmail').value;
            
            if (!email) {
                showForgotPasswordAlert('Please enter your email address.', 'danger');
                return;
            }
            
            // Show loading state
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Sending...';
            submitBtn.disabled = true;
            
            // Send AJAX request
            fetch('forgot_password_handler.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'email=' + encodeURIComponent(email)
            })
            .then(response => response.text())
            .then(data => {
                const [status, message] = data.split('|');
                
                if (status === 'success') {
                    showForgotPasswordAlert(message, 'success');
                    document.getElementById('forgotPasswordForm').reset();
                    
                    // Auto-close modal after 3 seconds on success
                    setTimeout(() => {
                        const modal = bootstrap.Modal.getInstance(document.getElementById('forgotPasswordModal'));
                        if (modal) {
                            modal.hide();
                        }
                    }, 3000);
                } else {
                    showForgotPasswordAlert(message, 'danger');
                }
            })
            .catch(error => {
                showForgotPasswordAlert('An error occurred. Please try again.', 'danger');
            })
            .finally(() => {
                // Reset button state
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        });
    }
    
    function showForgotPasswordAlert(message, type) {
        const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
        const iconClass = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle';
        
        forgotPasswordAlert.innerHTML = `
            <div class="alert ${alertClass} alert-dismissible fade show" role="alert" 
                 style="border-radius: 12px; border: none; padding: 15px 20px; margin-bottom: 20px;">
                <i class="fas ${iconClass} me-2"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
    }
    
    // Clear alert when modal is hidden
    document.getElementById('forgotPasswordModal').addEventListener('hidden.bs.modal', function() {
        forgotPasswordAlert.innerHTML = '';
        document.getElementById('forgotPasswordForm').reset();
    });

    // Background blur effect for modal
    const forgotPasswordModal = document.getElementById('forgotPasswordModal');
    const body = document.body;
    const homeSection = document.getElementById('home-section');
    const loginFormContainer = document.getElementById('loginFormContainer');
    
    if (forgotPasswordModal) {
        // When modal is about to show
        forgotPasswordModal.addEventListener('show.bs.modal', function() {
            if (homeSection) {
                homeSection.classList.add('background-blur');
            }
            if (loginFormContainer) {
                loginFormContainer.classList.add('login-form-blur');
                // Add dark overlay
                const overlay = document.createElement('div');
                overlay.className = 'login-form-overlay';
                overlay.id = 'loginFormOverlay';
                loginFormContainer.style.position = 'relative';
                loginFormContainer.appendChild(overlay);
            }
            body.classList.add('modal-open');
        });
        
        // When modal is shown
        forgotPasswordModal.addEventListener('shown.bs.modal', function() {
            // Add custom backdrop blur class
            const backdrop = document.querySelector('.modal-backdrop');
            if (backdrop) {
                backdrop.classList.add('modal-backdrop-blur');
            }
        });
        
        // When modal is about to hide
        forgotPasswordModal.addEventListener('hide.bs.modal', function() {
            if (homeSection) {
                homeSection.classList.remove('background-blur');
            }
            if (loginFormContainer) {
                loginFormContainer.classList.remove('login-form-blur');
                // Remove dark overlay
                const overlay = document.getElementById('loginFormOverlay');
                if (overlay) {
                    overlay.remove();
                }
            }
        });
        
        // When modal is hidden
        forgotPasswordModal.addEventListener('hidden.bs.modal', function() {
            body.classList.remove('modal-open');
            // Remove custom backdrop blur class
            const backdrop = document.querySelector('.modal-backdrop');
            if (backdrop) {
                backdrop.classList.remove('modal-backdrop-blur');
            }
        });
    }
});
</script>