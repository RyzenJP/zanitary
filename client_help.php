<?php
require_once 'includes/auth_middleware.php';
require_once 'db.php';

// Initialize dashboard protection for clients
initDashboardProtection('client');

$client_id = $_SESSION['client_id'];


// CSRF Token
if (empty($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Fetch client data
$clientProfile = $conn->query("SELECT * FROM clients WHERE client_id = $client_id")->fetch_assoc();

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Help & Support - Water Sanitation Services</title>
  <?= getCacheControlMetaTags() ?>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <style>
    body { font-family: 'Inter', sans-serif; background-color: #f8fafc; padding-top: 76px; }
    .navbar { background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); }
    .sidebar { width: 260px; background: white; border-right: 1px solid #e2e8f0; height: calc(100vh - 76px); position: sticky; top: 76px; }
    .sidebar.collapsed { width: 70px; }
    .sidebar.collapsed .sidebar-link span { display: none; }
    .sidebar-link { display: flex; align-items: center; padding: 0.75rem 1rem; color: #475569; text-decoration: none; border-radius: 12px; transition: all 0.3s ease; }
    .sidebar-link:hover, .sidebar-link.active { background-color: #3b82f6; color: white; }
    .sidebar-link i { margin-right: 0.75rem; font-size: 1.25rem; }
    .main-content { flex: 1; padding: 2rem; }
    .page-header { background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); color: white; border-radius: 16px; padding: 2rem; margin-bottom: 2rem; }
    .content-card { 
      background: white; 
      border-radius: 16px; 
      box-shadow: 0 1px 3px rgba(0,0,0,0.1); 
      margin-bottom: 2rem; 
      border: 1px solid #e5e7eb;
      transition: all 0.3s ease;
    }
    .card-header { background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 1.25rem 1.5rem; }
    .card-body { padding: 1.5rem; }
    .btn { border-radius: 12px; font-weight: 600; padding: 0.75rem 1.5rem; }
    .btn-primary { background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); border: none; }
    .btn-success { background: linear-gradient(135deg, #10b981 0%, #059669 100%); border: none; }
    .btn-warning { background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); border: none; }
    .btn-danger { background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); border: none; }
    .main-container { display: flex; flex: 1; }
    .sidebar-toggle { background: none; border: none; color: white; font-size: 1.5rem; cursor: pointer; padding: 0.5rem; border-radius: 12px; margin-right: 1rem; }
    .sidebar-toggle:hover { background-color: rgba(255, 255, 255, 0.1); }
    .form-control, .form-select, .form-textarea { border-radius: 12px; border: 2px solid #e2e8f0; padding: 0.75rem 1rem; }
    .form-control:focus, .form-select:focus, .form-textarea:focus { border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
    .form-label { font-weight: 600; color: #374151; margin-bottom: 0.5rem; }
    .faq-item { border-bottom: 1px solid #e2e8f0; padding: 1rem 0; }
    .faq-item:last-child { border-bottom: none; }
    .faq-question { font-weight: 600; color: #1f2937; margin-bottom: 0.5rem; cursor: pointer; }
    .faq-answer { color: #6b7280; display: none; }
    .faq-answer.show { display: block; }
    .contact-info { background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); border-radius: 12px; padding: 1.5rem; margin-bottom: 1rem; }
    .contact-info h5 { color: #1f2937; margin-bottom: 0.5rem; }
    .contact-info p { color: #6b7280; margin-bottom: 0.25rem; }
    .priority-high { background: #fef2f2; border-left: 4px solid #ef4444; }
    .priority-medium { background: #fffbeb; border-left: 4px solid #f59e0b; }
    .priority-low { background: #f0fdf4; border-left: 4px solid #10b981; }
    .status-open { color: #f59e0b; font-weight: 600; }
    .status-in-progress { color: #3b82f6; font-weight: 600; }
    .status-resolved { color: #10b981; font-weight: 600; }
    .status-closed { color: #6b7280; font-weight: 600; }
    @media (max-width: 992px) { .sidebar { position: fixed; top: 76px; left: 0; z-index: 1000; transform: translateX(-100%); } .sidebar.show { transform: translateX(0); } .main-content { margin-left: 0; } }
  </style>
</head>

<body>
  <?php include 'includes/client_navbar.php'; ?>

  <!-- Main Container -->
  <div class="main-container">
    <!-- Sidebar -->
    <?php include 'includes/client_sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
      <!-- Page Header -->
      <div class="page-header">
        <h1 class="mb-2">Help & Support 🤝</h1>
        <p class="mb-0">Get help with your account, services, and find answers to common questions.</p>
      </div>

      <!-- Alerts -->
      <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          <i class="bi bi-check-circle-fill me-2"></i>
          <?= htmlspecialchars($_SESSION['success_message']) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['success_message']); ?>
      <?php endif; ?>

      <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <i class="bi bi-exclamation-triangle-fill me-2"></i>
          <?= htmlspecialchars($_SESSION['error_message']) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['error_message']); ?>
      <?php endif; ?>

      <!-- Quick Actions -->
      <div class="row mb-4 justify-content-center">
        <div class="col-xl-3 col-lg-4 col-md-6 col-sm-12 mb-3">
          <div class="content-card text-center p-4 h-100">
            <div class="action-icon mb-3">
              <i class="bi bi-headset text-primary"></i>
            </div>
            <h5 class="mb-3">Contact Support</h5>
            <p class="text-muted mb-4">Get in touch with our support team for assistance with your water sanitation needs</p>
            <button class="btn btn-primary btn-lg w-100" data-bs-toggle="modal" data-bs-target="#contactModal">
              <i class="bi bi-headset me-2"></i>Contact Us
            </button>
          </div>
        </div>
        <div class="col-xl-3 col-lg-4 col-md-6 col-sm-12 mb-3">
          <div class="content-card text-center p-4 h-100">
            <div class="action-icon mb-3">
              <i class="bi bi-book text-warning"></i>
            </div>
            <h5 class="mb-3">User Guide</h5>
            <p class="text-muted mb-4">Learn how to use the system effectively with our comprehensive user guide</p>
            <a href="#" class="btn btn-warning btn-lg w-100">
              <i class="bi bi-book me-2"></i>View Guide
            </a>
          </div>
        </div>
        <div class="col-xl-3 col-lg-4 col-md-12 col-sm-12 mb-3">
          <div class="content-card text-center p-4 h-100 emergency-card">
            <div class="action-icon mb-3 emergency-icon">
              <i class="bi bi-exclamation-triangle text-white"></i>
            </div>
            <h5 class="mb-3 text-danger fw-bold">Emergency</h5>
            <p class="text-muted mb-4">For urgent water quality issues that require immediate attention</p>
            <button class="btn btn-danger btn-lg w-100 emergency-btn" data-bs-toggle="modal" data-bs-target="#emergencyModal">
              <i class="bi bi-exclamation-triangle me-2"></i>Emergency Options
            </button>
            <div class="mt-2">
              <small class="text-danger fw-semibold">
                <i class="bi bi-clock me-1"></i>Available 24/7
              </small>
            </div>
          </div>
        </div>
      </div>

      <!-- Contact Information -->
      <div class="content-card">
        <div class="card-header">
          <h2 class="mb-0"><i class="bi bi-telephone me-2"></i>Contact Information</h2>
        </div>
        <div class="card-body">
          <div class="row">
            <div class="col-md-4">
              <div class="contact-info">
                <h5><i class="bi bi-telephone me-2"></i>Phone Support</h5>
                <p><strong>General Inquiries:</strong> <a href="tel:+633434123456">(034) 341-2345</a></p>
                <p><strong>Emergency Hotline:</strong> <a href="tel:+633434123999" class="text-danger fw-bold">(034) 341-2399</a></p>
                <p><strong>Water Quality Issues:</strong> <a href="tel:+633434123888">(034) 341-2388</a></p>
                <p><strong>Office Hours:</strong> Mon-Fri 8:00 AM - 5:00 PM</p>
                <p><strong>Emergency:</strong> 24/7 Available</p>
              </div>
            </div>
            <div class="col-md-4">
              <div class="contact-info">
                <h5><i class="bi bi-envelope me-2"></i>Email Support</h5>
                <p><strong>General:</strong> <a href="mailto:info@bagowatersanitation.gov.ph">info@bagowatersanitation.gov.ph</a></p>
                <p><strong>Water Quality:</strong> <a href="mailto:quality@bagowatersanitation.gov.ph">quality@bagowatersanitation.gov.ph</a></p>
                <p><strong>Technical Support:</strong> <a href="mailto:tech@bagowatersanitation.gov.ph">tech@bagowatersanitation.gov.ph</a></p>
                <p><strong>Complaints:</strong> <a href="mailto:complaints@bagowatersanitation.gov.ph">complaints@bagowatersanitation.gov.ph</a></p>
                <p><strong>Response Time:</strong> Within 24-48 hours</p>
              </div>
            </div>
            <div class="col-md-4">
              <div class="contact-info">
                <h5><i class="bi bi-geo-alt me-2"></i>Office Location</h5>
                <p><strong>Address:</strong> Bago City Water Sanitation Office</p>
                <p><strong>Location:</strong> City Hall Complex, Rizal Street</p>
                <p><strong>Barangay:</strong> Poblacion, Bago City</p>
                <p><strong>Province:</strong> Negros Occidental 6101</p>
                <p><strong>Office Hours:</strong> Mon-Fri 8:00 AM - 5:00 PM</p>
                <p><strong>Lunch Break:</strong> 12:00 PM - 1:00 PM</p>
              </div>
            </div>
          </div>
          
          <!-- Additional Contact Information -->
          <div class="row mt-4">
            <div class="col-12">
              <div class="alert alert-info border-0" style="background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);">
                <div class="d-flex align-items-center">
                  <i class="bi bi-info-circle-fill me-3" style="font-size: 1.5rem; color: #3b82f6;"></i>
                  <div>
                    <h6 class="alert-heading mb-1 fw-bold">Important Contact Notes</h6>
                    <p class="mb-0">
                      <strong>Emergency Situations:</strong> For water contamination, unusual taste/odor, or health concerns, call our 24/7 emergency hotline immediately.<br>
                      <strong>Business Hours:</strong> General inquiries and non-emergency services are available during regular office hours.<br>
                      <strong>Response Time:</strong> Emergency calls receive immediate attention, while general inquiries are processed within 24-48 hours.
                    </p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Frequently Asked Questions -->
      <div class="content-card">
        <div class="card-header">
          <h2 class="mb-0"><i class="bi bi-question-circle me-2"></i>Frequently Asked Questions</h2>
        </div>
        <div class="card-body">
          <div class="faq-item">
            <div class="faq-question" onclick="toggleFAQ(this)">
              <i class="bi bi-chevron-down me-2"></i>
              How do I schedule a water quality inspection?
            </div>
            <div class="faq-answer">
              You can schedule a water quality inspection through the Appointments section. Click on "Schedule Appointment" and select "Water Quality Inspection" as the service type. Choose your preferred date and time, and our team will confirm the appointment.
            </div>
          </div>
          
          <div class="faq-item">
            <div class="faq-question" onclick="toggleFAQ(this)">
              <i class="bi bi-chevron-down me-2"></i>
              What should I do if I notice water quality issues?
            </div>
            <div class="faq-answer">
              If you notice any water quality issues, immediately report them through the "Reported Concerns" section. For urgent issues, call our emergency hotline at (555) 999-8888. Our team will respond promptly to address the concern.
            </div>
          </div>
          
          <div class="faq-item">
            <div class="faq-question" onclick="toggleFAQ(this)">
              <i class="bi bi-chevron-down me-2"></i>
              How long does it take to process a service request?
            </div>
            <div class="faq-answer">
              Service requests are typically processed within 2-3 business days. Urgent requests may be prioritized and processed within 24 hours. You can track the status of your request in the "Service Requests" section.
            </div>
          </div>
          
          <div class="faq-item">
            <div class="faq-question" onclick="toggleFAQ(this)">
              <i class="bi bi-chevron-down me-2"></i>
              Can I cancel or reschedule an appointment?
            </div>
            <div class="faq-answer">
              Yes, you can cancel or reschedule appointments up to 24 hours before the scheduled time. Go to the "Appointments" section, find your appointment, and use the cancel or reschedule options.
            </div>
          </div>
          
          <div class="faq-item">
            <div class="faq-question" onclick="toggleFAQ(this)">
              <i class="bi bi-chevron-down me-2"></i>
              How do I update my contact information?
            </div>
            <div class="faq-answer">
              You can update your contact information in the "Profile" section. Click on "Edit Profile" to modify your name, email, phone number, and address. Don't forget to save your changes.
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>

  <!-- Contact Modal -->
  <div class="modal fade" id="contactModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
      <div class="modal-content border-0 shadow-lg">
        <!-- Professional Header with Gradient -->
        <div class="modal-header border-0 text-white" style="background: linear-gradient(135deg, #1e40af 0%, #3b82f6 50%, #60a5fa 100%);">
          <div class="d-flex align-items-center">
            <div class="contact-icon me-3">
              <i class="bi bi-headset" style="font-size: 2rem;"></i>
          </div>
          <div>
              <h4 class="modal-title mb-0 fw-bold">Contact Support</h4>
              <p class="mb-0 opacity-90">Bago City Water Sanitation Office</p>
          </div>
        </div>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        
        <div class="modal-body p-4">
          <!-- Contact Methods Grid -->
          <div class="row g-4">
            <!-- Phone Support Card -->
            <div class="col-md-6">
              <div class="contact-card h-100">
                <div class="contact-card-header">
                  <div class="contact-icon-wrapper bg-primary">
                    <i class="bi bi-telephone-fill text-white"></i>
                  </div>
                  <h5 class="contact-card-title">Phone Support</h5>
                </div>
                <div class="contact-card-body">
                            <div class="contact-item">
                              <div class="contact-label">Customer Service</div>
                              <a href="tel:+633434123456" class="contact-value phone-link">
                                <i class="bi bi-phone me-2"></i>(034) 341-2345
                              </a>
                            </div>
                            <div class="contact-item">
                              <div class="contact-label">Emergency Hotline</div>
                              <a href="tel:+633434123999" class="contact-value phone-link emergency">
                                <i class="bi bi-exclamation-triangle me-2"></i>(034) 341-2399
                              </a>
                              <span class="badge bg-danger ms-2">24/7</span>
                            </div>
                            <div class="contact-item">
                              <div class="contact-label">Water Quality Issues</div>
                              <a href="tel:+633434123888" class="contact-value phone-link">
                                <i class="bi bi-droplet me-2"></i>(034) 341-2388
                              </a>
                            </div>
                  <div class="contact-hours">
                    <i class="bi bi-clock me-1"></i>
                    <small class="text-muted">Mon-Fri 8:30AM-4:30PM</small>
        </div>
      </div>
    </div>
  </div>

            <!-- Email Support Card -->
            <div class="col-md-6">
              <div class="contact-card h-100">
                <div class="contact-card-header">
                  <div class="contact-icon-wrapper bg-success">
                    <i class="bi bi-envelope-fill text-white"></i>
                  </div>
                  <h5 class="contact-card-title">Email Support</h5>
                </div>
                <div class="contact-card-body">
                            <div class="contact-item">
                              <div class="contact-label">General Inquiries</div>
                              <a href="mailto:info@bagowatersanitation.gov.ph" class="contact-value email-link">
                                <i class="bi bi-envelope me-2"></i>info@bagowatersanitation.gov.ph
                              </a>
                            </div>
                            <div class="contact-item">
                              <div class="contact-label">Water Quality</div>
                              <a href="mailto:quality@bagowatersanitation.gov.ph" class="contact-value email-link">
                                <i class="bi bi-shield-check me-2"></i>quality@bagowatersanitation.gov.ph
                              </a>
                            </div>
                            <div class="contact-item">
                              <div class="contact-label">Technical Support</div>
                              <a href="mailto:tech@bagowatersanitation.gov.ph" class="contact-value email-link">
                                <i class="bi bi-gear me-2"></i>tech@bagowatersanitation.gov.ph
                              </a>
                            </div>
                            <div class="contact-item">
                              <div class="contact-label">Complaints</div>
                              <a href="mailto:complaints@bagowatersanitation.gov.ph" class="contact-value email-link">
                                <i class="bi bi-exclamation-triangle me-2"></i>complaints@bagowatersanitation.gov.ph
                              </a>
                            </div>
                  <div class="contact-hours">
                    <i class="bi bi-clock me-1"></i>
                    <small class="text-muted">Response within 24 hours</small>
                  </div>
        </div>
              </div>
              </div>
            </div>
            
          <!-- Office Location Card -->
          <div class="row mt-4">
            <div class="col-12">
              <div class="contact-card">
                <div class="contact-card-header">
                  <div class="contact-icon-wrapper bg-warning">
                    <i class="bi bi-geo-alt-fill text-white"></i>
                  </div>
                  <h5 class="contact-card-title">Main Office Location</h5>
                </div>
                <div class="contact-card-body">
                  <div class="row">
                    <div class="col-md-8">
                      <div class="office-address">
                        <h6 class="office-name">Bago City Water Sanitation Office</h6>
                        <div class="address-lines">
                          <div class="address-line">
                            <i class="bi bi-building me-2 text-muted"></i>
                            City Hall Complex, Rizal Street
                          </div>
                          <div class="address-line">
                            <i class="bi bi-geo me-2 text-muted"></i>
                            Bago City, Negros Occidental 6101
                          </div>
                          <div class="address-line">
                            <i class="bi bi-flag me-2 text-muted"></i>
                            Philippines
                          </div>
                        </div>
                        <div class="office-hours mt-3">
                          <div class="row">
                            <div class="col-sm-6">
                              <div class="hours-item">
                                <strong>Monday - Friday</strong><br>
                                <span class="text-primary">8:30 AM - 4:30 PM</span>
                              </div>
                            </div>
                            <div class="col-sm-6">
                              <div class="hours-item">
                                <strong>Saturday - Sunday</strong><br>
                                <span class="text-muted">Closed</span>
                              </div>
                            </div>
                          </div>
                          <div class="emergency-note mt-2">
                            <i class="bi bi-exclamation-circle me-1 text-danger"></i>
                            <small class="text-muted">Emergency services available 24/7</small>
                          </div>
                        </div>
                      </div>
                    </div>
                    <div class="col-md-4 d-flex align-items-center justify-content-center">
                      <a href="https://maps.google.com/?q=Bago+City+Hall+Negros+Occidental" target="_blank" class="btn btn-outline-primary btn-lg maps-btn">
                        <i class="bi bi-map me-2"></i>
                        <div class="btn-text">
                          <div>View on</div>
                          <div class="fw-bold">Google Maps</div>
                        </div>
                      </a>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
            </div>
            
        <!-- Professional Footer -->
        <div class="modal-footer border-0 bg-light">
          <div class="d-flex justify-content-between align-items-center w-100">
            <div class="support-note">
              <i class="bi bi-info-circle me-2 text-primary"></i>
              <small class="text-muted">We're here to help with all your water sanitation needs</small>
            </div>
            <button type="button" class="btn btn-primary px-4" data-bs-dismiss="modal">
              <i class="bi bi-check-lg me-2"></i>Got it
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Emergency Modal -->
  <div class="modal fade" id="emergencyModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
      <div class="modal-content border-0 shadow-lg">
        <!-- Emergency Header with Red Gradient -->
        <div class="modal-header border-0 text-white" style="background: linear-gradient(135deg, #dc2626 0%, #ef4444 50%, #f87171 100%);">
          <div class="d-flex align-items-center">
            <div class="emergency-modal-icon me-3">
              <i class="bi bi-exclamation-triangle" style="font-size: 2.5rem;"></i>
            </div>
            <div>
              <h4 class="modal-title mb-0 fw-bold">Emergency Services</h4>
              <p class="mb-0 opacity-90">24/7 Water Quality Emergency Response</p>
            </div>
          </div>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        
        <div class="modal-body p-4">
          <!-- Emergency Alert -->
          <div class="alert alert-danger border-0 mb-4" style="background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%); border-left: 4px solid #dc2626 !important;">
            <div class="d-flex align-items-center">
              <i class="bi bi-exclamation-triangle-fill me-3" style="font-size: 1.5rem;"></i>
              <div>
                <h6 class="alert-heading mb-1 fw-bold">Water Quality Emergency</h6>
                <p class="mb-0">If you suspect water contamination, unusual taste, odor, or discoloration, contact us immediately.</p>
              </div>
            </div>
          </div>

          <!-- Emergency Contact Options -->
          <div class="row g-4">
            <!-- Primary Emergency Contact -->
            <div class="col-md-6">
              <div class="emergency-contact-card h-100">
                <div class="emergency-card-header">
                  <div class="emergency-icon-wrapper bg-danger">
                    <i class="bi bi-telephone-fill text-white"></i>
                  </div>
                  <h5 class="emergency-card-title">Emergency Hotline</h5>
                </div>
                <div class="emergency-card-body">
                  <div class="emergency-contact-item">
                    <div class="emergency-label">24/7 Emergency Line</div>
                    <a href="tel:+633434123999" class="emergency-value emergency-phone-link">
                      <i class="bi bi-phone me-2"></i>(034) 341-2399
                    </a>
                    <span class="badge bg-danger ms-2">24/7</span>
                  </div>
                  <div class="emergency-contact-item">
                    <div class="emergency-label">Response Time</div>
                    <div class="emergency-value">
                      <i class="bi bi-lightning me-2"></i>Within 30 minutes
                    </div>
                  </div>
                  <div class="emergency-hours">
                    <i class="bi bi-clock me-1"></i>
                    <small class="text-muted">Available 24 hours, 7 days a week</small>
                  </div>
                </div>
              </div>
            </div>
            
            <!-- Secondary Emergency Contact -->
            <div class="col-md-6">
              <div class="emergency-contact-card h-100">
                <div class="emergency-card-header">
                  <div class="emergency-icon-wrapper bg-warning">
                    <i class="bi bi-headset text-white"></i>
                  </div>
                  <h5 class="emergency-card-title">Backup Emergency</h5>
                </div>
                <div class="emergency-card-body">
                  <div class="emergency-contact-item">
                    <div class="emergency-label">Alternative Line</div>
                    <a href="tel:+633434123888" class="emergency-value emergency-phone-link">
                      <i class="bi bi-phone me-2"></i>(034) 341-2388
                    </a>
                    <span class="badge bg-warning ms-2">Backup</span>
                  </div>
                  <div class="emergency-contact-item">
                    <div class="emergency-label">Response Time</div>
                    <div class="emergency-value">
                      <i class="bi bi-clock me-2"></i>Within 1 hour
                    </div>
                  </div>
                  <div class="emergency-hours">
                    <i class="bi bi-info-circle me-1"></i>
                    <small class="text-muted">Use if main line is busy</small>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Emergency Information -->
          <div class="row mt-4">
            <div class="col-12">
              <div class="emergency-info-card">
                <div class="emergency-info-header">
                  <div class="emergency-icon-wrapper bg-info">
                    <i class="bi bi-info-circle-fill text-white"></i>
                  </div>
                  <h5 class="emergency-info-title">Emergency Information</h5>
                </div>
                <div class="emergency-info-body">
                  <div class="row">
                    <div class="col-md-6">
                      <div class="emergency-info-item">
                        <h6 class="fw-bold text-danger">
                          <i class="bi bi-exclamation-triangle me-2"></i>When to Call
                        </h6>
                        <ul class="list-unstyled">
                          <li><i class="bi bi-check-circle text-success me-2"></i>Water discoloration</li>
                          <li><i class="bi bi-check-circle text-success me-2"></i>Unusual taste or odor</li>
                          <li><i class="bi bi-check-circle text-success me-2"></i>Suspected contamination</li>
                          <li><i class="bi bi-check-circle text-success me-2"></i>Water pressure issues</li>
                          <li><i class="bi bi-check-circle text-success me-2"></i>Health concerns</li>
                        </ul>
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="emergency-info-item">
                        <h6 class="fw-bold text-primary">
                          <i class="bi bi-shield-check me-2"></i>What to Do
                        </h6>
                        <ul class="list-unstyled">
                          <li><i class="bi bi-arrow-right text-primary me-2"></i>Stop using the water immediately</li>
                          <li><i class="bi bi-arrow-right text-primary me-2"></i>Call emergency hotline</li>
                          <li><i class="bi bi-arrow-right text-primary me-2"></i>Provide your exact location</li>
                          <li><i class="bi bi-arrow-right text-primary me-2"></i>Describe the issue clearly</li>
                          <li><i class="bi bi-arrow-right text-primary me-2"></i>Follow safety instructions</li>
                        </ul>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Quick Actions -->
          <div class="row mt-4">
            <div class="col-12">
              <div class="emergency-actions">
                <h6 class="fw-bold mb-3">
                  <i class="bi bi-lightning me-2"></i>Quick Actions
                </h6>
                <div class="d-flex flex-wrap gap-2">
                  <a href="tel:+633434123999" class="btn btn-danger btn-lg">
                    <i class="bi bi-telephone me-2"></i>Call Emergency Line
                  </a>
                  <button class="btn btn-outline-danger btn-lg" onclick="copyEmergencyNumber()">
                    <i class="bi bi-clipboard me-2"></i>Copy Number
                  </button>
                  <a href="client_concerns.php" class="btn btn-outline-primary btn-lg">
                    <i class="bi bi-flag me-2"></i>Report Concern
                  </a>
                </div>
              </div>
            </div>
          </div>
        </div>
        
        <!-- Emergency Footer -->
        <div class="modal-footer border-0 bg-light">
          <div class="d-flex justify-content-between align-items-center w-100">
            <div class="emergency-note">
              <i class="bi bi-exclamation-circle me-2 text-danger"></i>
              <small class="text-muted">For life-threatening emergencies, call 911 immediately</small>
            </div>
            <button type="button" class="btn btn-primary px-4" data-bs-dismiss="modal">
              <i class="bi bi-check-lg me-2"></i>Understood
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>


  <style>
    /* Enhanced Content Cards for Quick Actions */
    .content-card.text-center {
      background: #ffffff;
      border: 1px solid #e5e7eb;
      border-radius: 16px;
      box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
      transition: all 0.3s ease;
      height: 100%;
      overflow: hidden;
    }
    
    .content-card.text-center:hover {
      box-shadow: 0 10px 25px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
      transform: translateY(-4px);
    }
    
    .action-icon {
      width: 65px;
      height: 65px;
      margin: 0 auto;
      display: flex;
      align-items: center;
      justify-content: center;
      background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
      border-radius: 16px;
      border: 2px solid #e5e7eb;
    }
    
    .action-icon i {
      font-size: 2rem;
    }
    
    .content-card.text-center h5 {
      font-size: 1.3rem;
      font-weight: 600;
      color: #1f2937;
      margin-bottom: 0.75rem;
    }
    
    .content-card.text-center p {
      font-size: 0.9rem;
      line-height: 1.5;
      color: #6b7280;
    }
    
    .content-card.text-center .btn {
      font-size: 1rem;
      font-weight: 600;
      padding: 0.65rem 1.25rem;
      border-radius: 10px;
      transition: all 0.3s ease;
      border: none;
    }
    
    .content-card.text-center .btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }
    
    .btn-primary {
      background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
    }
    
    .btn-warning {
      background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
      color: white;
    }
    
    .btn-danger {
      background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
    }
    
    /* Emergency Card Special Styling */
    .emergency-card {
      border: 2px solid #fecaca;
      background: linear-gradient(135deg, #fef2f2 0%, #ffffff 100%);
      position: relative;
      overflow: hidden;
    }
    
    .emergency-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 4px;
      background: linear-gradient(90deg, #ef4444 0%, #dc2626 50%, #b91c1c 100%);
    }
    
    .emergency-card:hover {
      border-color: #fca5a5;
      box-shadow: 0 10px 25px -3px rgba(239, 68, 68, 0.2), 0 4px 6px -2px rgba(239, 68, 68, 0.1);
      transform: translateY(-4px);
    }
    
    .emergency-icon {
      background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
      border: 2px solid #fecaca;
      box-shadow: 0 4px 8px rgba(239, 68, 68, 0.3);
    }
    
    .emergency-icon i {
      animation: pulse 2s infinite;
    }
    
    .emergency-btn {
      background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
      border: none;
      box-shadow: 0 4px 8px rgba(239, 68, 68, 0.3);
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    
    .emergency-btn:hover {
      background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
      box-shadow: 0 6px 12px rgba(239, 68, 68, 0.4);
      transform: translateY(-2px);
    }
    
    @keyframes pulse {
      0% { transform: scale(1); }
      50% { transform: scale(1.05); }
      100% { transform: scale(1); }
    }
    
    /* Mobile Emergency Card Enhancements */
    @media (max-width: 768px) {
      .emergency-card {
        border-width: 3px;
        margin-bottom: 1.5rem;
      }
      
      .emergency-icon {
        width: 80px;
        height: 80px;
        margin: 0 auto 1rem;
      }
      
      .emergency-icon i {
        font-size: 2.5rem;
      }
      
      .emergency-btn {
        font-size: 1.1rem;
        padding: 1rem 1.5rem;
      }
    }
    
    /* Desktop-specific enhancements */
    @media (min-width: 1200px) {
      .content-card.text-center {
        padding: 1.5rem !important;
        max-width: 280px;
        margin: 0 auto;
      }
      
      .action-icon {
        width: 70px;
        height: 70px;
        margin-bottom: 1.5rem;
      }
      
      .action-icon i {
        font-size: 2.2rem;
      }
      
      .content-card.text-center h5 {
        font-size: 1.4rem;
        margin-bottom: 1rem;
      }
      
      .content-card.text-center p {
        font-size: 0.95rem;
        margin-bottom: 1.5rem;
        line-height: 1.5;
      }
      
      .content-card.text-center .btn {
        font-size: 1rem;
        padding: 0.75rem 1.5rem;
      }
      
      /* Center the row on extra large screens */
      .row.justify-content-center {
        max-width: 1000px;
        margin: 0 auto;
      }
    }
    
    @media (min-width: 992px) and (max-width: 1199px) {
      .content-card.text-center {
        padding: 1.5rem !important;
        max-width: 300px;
        margin: 0 auto;
      }
      
      .action-icon {
        width: 75px;
        height: 75px;
        margin-bottom: 1.25rem;
      }
      
      .action-icon i {
        font-size: 2.4rem;
      }
      
      .content-card.text-center h5 {
        font-size: 1.5rem;
        margin-bottom: 1rem;
      }
      
      .content-card.text-center p {
        font-size: 1rem;
        margin-bottom: 1.5rem;
        line-height: 1.5;
      }
      
      .content-card.text-center .btn {
        font-size: 1rem;
        padding: 0.75rem 1.5rem;
      }
    }
    
    /* Emergency Modal Styles */
    .emergency-modal-icon {
      width: 60px;
      height: 60px;
      background: rgba(255, 255, 255, 0.2);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      backdrop-filter: blur(10px);
    }
    
    .emergency-contact-card {
      background: #ffffff;
      border: 2px solid #fecaca;
      border-radius: 16px;
      box-shadow: 0 4px 6px -1px rgba(239, 68, 68, 0.1);
      transition: all 0.3s ease;
      overflow: hidden;
    }
    
    .emergency-contact-card:hover {
      border-color: #fca5a5;
      box-shadow: 0 8px 25px -3px rgba(239, 68, 68, 0.2);
      transform: translateY(-2px);
    }
    
    .emergency-card-header {
      background: linear-gradient(135deg, #fef2f2 0%, #ffffff 100%);
      padding: 1.5rem;
      border-bottom: 1px solid #fecaca;
      display: flex;
      align-items: center;
      gap: 1rem;
    }
    
    .emergency-icon-wrapper {
      width: 50px;
      height: 50px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    }
    
    .emergency-card-title {
      font-size: 1.25rem;
      font-weight: 700;
      color: #1f2937;
      margin: 0;
    }
    
    .emergency-card-body {
      padding: 1.5rem;
    }
    
    .emergency-contact-item {
      margin-bottom: 1rem;
    }
    
    .emergency-label {
      font-size: 0.875rem;
      font-weight: 600;
      color: #6b7280;
      margin-bottom: 0.5rem;
    }
    
    .emergency-value {
      font-size: 1.125rem;
      font-weight: 600;
      color: #1f2937;
      text-decoration: none;
      display: flex;
      align-items: center;
    }
    
    .emergency-phone-link {
      color: #dc2626;
      transition: color 0.3s ease;
    }
    
    .emergency-phone-link:hover {
      color: #b91c1c;
      text-decoration: none;
    }
    
    .emergency-hours {
      margin-top: 1rem;
      padding-top: 1rem;
      border-top: 1px solid #f3f4f6;
      display: flex;
      align-items: center;
      color: #6b7280;
    }
    
    .emergency-info-card {
      background: #ffffff;
      border: 2px solid #dbeafe;
      border-radius: 16px;
      box-shadow: 0 4px 6px -1px rgba(59, 130, 246, 0.1);
      overflow: hidden;
    }
    
    .emergency-info-header {
      background: linear-gradient(135deg, #eff6ff 0%, #ffffff 100%);
      padding: 1.5rem;
      border-bottom: 1px solid #dbeafe;
      display: flex;
      align-items: center;
      gap: 1rem;
    }
    
    .emergency-info-title {
      font-size: 1.25rem;
      font-weight: 700;
      color: #1f2937;
      margin: 0;
    }
    
    .emergency-info-body {
      padding: 1.5rem;
    }
    
    .emergency-info-item {
      margin-bottom: 1.5rem;
    }
    
    .emergency-info-item h6 {
      margin-bottom: 1rem;
    }
    
    .emergency-info-item ul li {
      margin-bottom: 0.5rem;
      display: flex;
      align-items: center;
    }
    
    .emergency-actions {
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      padding: 1.5rem;
    }
    
    .emergency-actions h6 {
      color: #1f2937;
      margin-bottom: 1rem;
    }
    
    .emergency-note {
      display: flex;
      align-items: center;
      color: #6b7280;
    }

    /* Professional Contact Modal Styles */
    .contact-card {
      background: #ffffff;
      border: 1px solid #e5e7eb;
      border-radius: 12px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
      transition: all 0.3s ease;
      overflow: hidden;
    }
    
    .contact-card:hover {
      box-shadow: 0 4px 16px rgba(0, 0, 0, 0.12);
      transform: translateY(-2px);
    }
    
    .contact-card-header {
      padding: 1.5rem 1.5rem 1rem 1.5rem;
      border-bottom: 1px solid #f3f4f6;
      display: flex;
      align-items: center;
      gap: 1rem;
    }
    
    .contact-icon-wrapper {
      width: 48px;
      height: 48px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.25rem;
    }
    
    .contact-card-title {
      margin: 0;
      font-size: 1.1rem;
      font-weight: 600;
      color: #1f2937;
    }
    
    .contact-card-body {
      padding: 1rem 1.5rem 1.5rem 1.5rem;
    }
    
    .contact-item {
      margin-bottom: 1rem;
    }
    
    .contact-item:last-child {
      margin-bottom: 0;
    }
    
    .contact-label {
      font-size: 0.875rem;
      font-weight: 500;
      color: #6b7280;
      margin-bottom: 0.25rem;
    }
    
    .contact-value {
      display: inline-flex;
      align-items: center;
      font-weight: 500;
      text-decoration: none;
      transition: all 0.2s ease;
    }
    
    .phone-link {
      color: #1e40af;
      font-size: 1rem;
    }
    
    .phone-link:hover {
      color: #1d4ed8;
      text-decoration: none;
    }
    
    .phone-link.emergency {
      color: #dc2626;
      font-weight: 600;
    }
    
    .phone-link.emergency:hover {
      color: #b91c1c;
    }
    
    .email-link {
      color: #059669;
      font-size: 0.9rem;
      word-break: break-all;
    }
    
    .email-link:hover {
      color: #047857;
      text-decoration: none;
    }
    
    .contact-hours {
      margin-top: 1rem;
      padding-top: 1rem;
      border-top: 1px solid #f3f4f6;
      color: #6b7280;
    }
    
    .office-address {
      padding: 1rem 0;
    }
    
    .office-name {
      color: #1f2937;
      font-weight: 600;
      margin-bottom: 1rem;
    }
    
    .address-lines {
      margin-bottom: 1rem;
    }
    
    .address-line {
      display: flex;
      align-items: center;
      margin-bottom: 0.5rem;
      color: #4b5563;
      font-size: 0.95rem;
    }
    
    .office-hours {
      background: #f8fafc;
      padding: 1rem;
      border-radius: 8px;
      border: 1px solid #e2e8f0;
    }
    
    .hours-item {
      margin-bottom: 0.5rem;
    }
    
    .emergency-note {
      background: #fef2f2;
      padding: 0.5rem 0.75rem;
      border-radius: 6px;
      border-left: 3px solid #ef4444;
    }
    
    .maps-btn {
      display: flex;
      flex-direction: column;
      align-items: center;
      padding: 1.5rem 1rem;
      border-radius: 12px;
      border: 2px solid #3b82f6;
      background: #ffffff;
      transition: all 0.3s ease;
      text-decoration: none;
      min-width: 140px;
    }
    
    .maps-btn:hover {
      background: #3b82f6;
      color: white;
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
    }
    
    .btn-text {
      text-align: center;
      line-height: 1.2;
    }
    
    .support-note {
      display: flex;
      align-items: center;
    }
    
    /* Modal Enhancements */
    .modal-lg {
      max-width: 900px;
    }
    
    .modal-content {
      border-radius: 16px;
      overflow: hidden;
    }
    
    .modal-header {
      padding: 2rem;
    }
    
    .modal-body {
      background: #fafbfc;
    }
    
    .modal-footer {
      padding: 1.5rem 2rem;
    }
    
    /* Responsive Design */
    @media (max-width: 768px) {
      .modal-lg {
        max-width: 95%;
        margin: 1rem;
      }
      
      .contact-card-header {
        padding: 1rem;
        flex-direction: column;
        text-align: center;
        gap: 0.5rem;
      }
      
      .contact-card-body {
        padding: 1rem;
      }
      
      .modal-header {
        padding: 1.5rem 1rem;
      }
      
      .modal-footer {
        padding: 1rem;
        flex-direction: column;
        gap: 1rem;
      }
      
      .support-note {
        text-align: center;
      }
      
      .maps-btn {
        min-width: 120px;
        padding: 1rem 0.75rem;
      }
    }
    
    /* Animation for modal appearance */
    .modal.fade .modal-dialog {
      transform: scale(0.8);
      transition: transform 0.3s ease-out;
    }
    
    .modal.show .modal-dialog {
      transform: scale(1);
    }
  </style>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <?= getClientSideProtectionScript() ?>
  <script>
    // Sidebar toggle
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    
    sidebarToggle.addEventListener('click', function() {
      if (window.innerWidth >= 992) {
        sidebar.classList.toggle('collapsed');
        localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
      } else {
        sidebar.classList.toggle('show');
      }
    });

    // Check stored state
    if (localStorage.getItem('sidebarCollapsed') === 'true') {
      sidebar.classList.add('collapsed');
    }

    // FAQ toggle
    function toggleFAQ(element) {
      const answer = element.nextElementSibling;
      const icon = element.querySelector('i');
      
      if (answer.classList.contains('show')) {
        answer.classList.remove('show');
        icon.classList.remove('bi-chevron-up');
        icon.classList.add('bi-chevron-down');
      } else {
        answer.classList.add('show');
        icon.classList.remove('bi-chevron-down');
        icon.classList.add('bi-chevron-up');
      }
    }
    
    // Copy Emergency Number Function
    function copyEmergencyNumber() {
      const emergencyNumber = '+633434123999';
      
      // Create a temporary input element
      const tempInput = document.createElement('input');
      tempInput.value = emergencyNumber;
      document.body.appendChild(tempInput);
      
      // Select and copy the text
      tempInput.select();
      tempInput.setSelectionRange(0, 99999); // For mobile devices
      
      try {
        document.execCommand('copy');
        
        // Show success feedback
        const button = event.target.closest('button');
        const originalText = button.innerHTML;
        button.innerHTML = '<i class="bi bi-check me-2"></i>Copied!';
        button.classList.remove('btn-outline-danger');
        button.classList.add('btn-success');
        
        // Reset button after 2 seconds
        setTimeout(() => {
          button.innerHTML = originalText;
          button.classList.remove('btn-success');
          button.classList.add('btn-outline-danger');
        }, 2000);
        
      } catch (err) {
        console.error('Failed to copy: ', err);
        alert('Failed to copy number. Please copy manually: ' + emergencyNumber);
      }
      
      // Remove the temporary input
      document.body.removeChild(tempInput);
    }
    
    // Emergency Modal Auto-focus
    document.getElementById('emergencyModal').addEventListener('shown.bs.modal', function () {
      // Focus on the first emergency contact link for accessibility
      const firstEmergencyLink = this.querySelector('.emergency-phone-link');
      if (firstEmergencyLink) {
        firstEmergencyLink.focus();
      }
    });
    
    // Emergency Modal Keyboard Navigation
    document.getElementById('emergencyModal').addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        // Allow normal escape behavior
        return;
      }
      
      // Focus management for emergency actions
      if (e.key === 'Tab') {
        const focusableElements = this.querySelectorAll('a[href^="tel:"], button, [tabindex]:not([tabindex="-1"])');
        const firstElement = focusableElements[0];
        const lastElement = focusableElements[focusableElements.length - 1];
        
        if (e.shiftKey && document.activeElement === firstElement) {
          e.preventDefault();
          lastElement.focus();
        } else if (!e.shiftKey && document.activeElement === lastElement) {
          e.preventDefault();
          firstElement.focus();
        }
      }
    });

  </script>
</body>
</html>
