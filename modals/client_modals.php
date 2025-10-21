<?php
// Client Modals
?>

<!-- New Client Modal -->
<div class="modal fade" id="newClientModal" tabindex="-1" aria-labelledby="newClientModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="newClientModalLabel"><i class="bi bi-person-plus me-2"></i> Add New Client</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="newClientForm" action="add_client.php" method="POST" enctype="multipart/form-data">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="name" class="form-label">Full Name *</label>
                                <input type="text" class="form-control" id="name" name="name" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="email" class="form-label">Email Address *</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="phone" class="form-label">Phone Number *</label>
                                <input type="tel" class="form-control" id="phone" name="phone" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="address" class="form-label">Address</label>
                                <input type="text" class="form-control" id="address" name="address">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="profile_picture" class="form-label">Profile Picture</label>
                                <input type="file" class="form-control" id="profile_picture" name="profile_picture" accept="image/*">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                    <option value="pending">Pending</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="notes" class="form-label">Notes</label>
                        <textarea class="form-control" id="notes" name="notes" rows="3"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" form="newClientForm" class="btn btn-primary">Add Client</button>
            </div>
        </div>
    </div>
</div>

<!-- View Client Modal -->
<div class="modal fade" id="clientDetailsModal" tabindex="-1" aria-labelledby="clientDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="clientDetailsModalLabel"><i class="bi bi-person me-2"></i> Client Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <!-- Content will be loaded via AJAX -->
                <div class="text-center py-4">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- View Client Modal -->
<div class="modal fade" id="viewClientModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    <i class="bi bi-person-circle me-2"></i>Client Details
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <!-- Profile Picture Section -->
                <div class="text-center mb-4">
                    <div class="position-relative d-inline-block">
                        <img id="viewClientProfilePic" 
                             src="https://ui-avatars.com/api/?name=User&size=120&background=3b82f6&color=fff&bold=true" 
                             alt="Profile Picture" 
                             class="rounded-circle border border-3 border-primary shadow"
                             style="width: 120px; height: 120px; object-fit: cover;"
                             onerror="this.src='https://ui-avatars.com/api/?name=User&size=120&background=6c757d&color=fff&bold=true'">
                        <div class="position-absolute bottom-0 end-0 bg-primary rounded-circle p-2" 
                             style="width: 35px; height: 35px;">
                            <i class="bi bi-person-badge text-white"></i>
                        </div>
                    </div>
                    <h5 class="mt-3 mb-0 text-primary" id="viewClientNameTitle">Client Name</h5>
                    <span id="viewClientStatusBadge" class="badge bg-secondary mt-2">Status</span>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="card mb-3">
                            <div class="card-header bg-light">
                                <h6 class="mb-0"><i class="bi bi-info-circle me-2"></i>Client's Information</h6>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <strong class="text-primary">Client ID:</strong><br>
                                    <span id="viewClientId" class="badge bg-primary fs-6">#</span>
                                </div>
                                <div class="mb-3">
                                    <strong class="text-primary">Full Name:</strong><br>
                                    <span id="viewClientName" class="fs-6"></span>
                                </div>
                                <div class="mb-3">
                                    <strong class="text-primary">Email Address:</strong><br>
                                    <span id="viewClientEmail" class="fs-6">
                                        <i class="bi bi-envelope me-1"></i><span id="viewClientEmailText"></span>
                                    </span>
                                </div>
                                <div class="mb-3">
                                    <strong class="text-primary">Contact Number:</strong><br>
                                    <span id="viewClientPhone" class="fs-6">
                                        <i class="bi bi-telephone me-1"></i><span id="viewClientPhoneText"></span>
                                    </span>
                                </div>
                                <div class="mb-3">
                                    <strong class="text-primary">Address:</strong><br>
                                    <span id="viewClientAddress" class="fs-6">
                                        <i class="bi bi-geo-alt-fill me-1"></i><span id="viewClientAddressText">Not specified</span>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card mb-3">
                            <div class="card-header bg-light">
                                <h6 class="mb-0"><i class="bi bi-gear me-2"></i>Account Information</h6>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <strong class="text-primary">Account Status:</strong><br>
                                    <span id="viewClientStatus" class="status-badge"></span>
                                </div>
                                <div class="mb-3">
                                    <strong class="text-primary">Registration Date:</strong><br>
                                    <span id="viewClientCreated" class="fs-6">
                                        <i class="bi bi-calendar-plus me-1"></i><span id="viewClientCreatedText"></span>
                                    </span>
                                </div>
                                <div class="mb-3">
                                    <strong class="text-primary">Last Updated:</strong><br>
                                    <span id="viewClientUpdated" class="fs-6">
                                        <i class="bi bi-calendar-check me-1"></i><span id="viewClientUpdatedText"></span>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Statistics Card -->
                <div class="card">
                    <div class="card-header bg-light">
                        <h6 class="mb-0"><i class="bi bi-graph-up me-2"></i>Client Activity Summary</h6>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-4">
                                <div class="d-flex flex-column align-items-center">
                                    <div class="stat-icon bg-primary text-white rounded-circle mb-2">
                                        <i class="bi bi-calendar-check"></i>
                                    </div>
                                    <h5 id="viewAppointmentCount" class="mb-1 text-primary">0</h5>
                                    <small class="text-muted">Appointments</small>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="d-flex flex-column align-items-center">
                                    <div class="stat-icon bg-success text-white rounded-circle mb-2">
                                        <i class="bi bi-wrench"></i>
                                    </div>
                                    <h5 id="viewServiceRequestCount" class="mb-1 text-success">0</h5>
                                    <small class="text-muted">Service Requests</small>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="d-flex flex-column align-items-center">
                                    <div class="stat-icon bg-warning text-white rounded-circle mb-2">
                                        <i class="bi bi-chat-dots"></i>
                                    </div>
                                    <h5 id="viewConcernCount" class="mb-1 text-warning">0</h5>
                                    <small class="text-muted">Concerns</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary edit-from-client-view">
                    <i class="bi bi-pencil me-1"></i>Edit Client
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Client Modal -->
<div class="modal fade" id="editClientModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title">
                    <i class="bi bi-pencil-square me-2"></i>Edit Client
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <input type="hidden" name="client_id" id="editClientId">
                    <input type="hidden" name="update_client" value="1">
                    
                    <div class="mb-3">
                        <label for="editName" class="form-label">Full Name</label>
                        <input type="text" class="form-control" id="editName" name="name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="editEmail" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="editEmail" name="email" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="editContactNumber" class="form-label">Contact Number</label>
                        <input type="text" class="form-control" id="editContactNumber" name="contact_number" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="editStatus" class="form-label">Account Status</label>
                        <select class="form-select" id="editStatus" name="status" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="notifyClientUpdate" name="notify_client">
                        <label class="form-check-label" for="notifyClientUpdate">
                            Notify client about these changes via email
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">
                        <i class="bi bi-check-lg me-1"></i>Update Client
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Send Email Modal -->
<div class="modal fade" id="sendEmailModal" tabindex="-1" aria-labelledby="sendEmailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title" id="sendEmailModalLabel"><i class="bi bi-envelope me-2"></i> Send Email to Client</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="sendEmailForm" method="POST">
                <input type="hidden" name="action" value="send_email">
                <input type="hidden" name="client_id" id="email_client_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="email_recipient" class="form-label">Recipient</label>
                        <input type="email" class="form-control" id="email_recipient" name="recipient_email" readonly>
                        <div class="form-text">Client email address</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="email_subject" class="form-label">Subject *</label>
                        <input type="text" class="form-control" id="email_subject" name="subject" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="email_template" class="form-label">Email Template</label>
                        <select class="form-select" id="email_template" name="template">
                            <option value="">Custom Email</option>
                            <option value="welcome">Welcome Message</option>
                            <option value="appointment_reminder">Appointment Reminder</option>
                            <option value="service_update">Service Update</option>
                            <option value="general_notice">General Notice</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="email_body" class="form-label">Message *</label>
                        <textarea class="form-control" id="email_body" name="body" rows="8" required></textarea>
                        <div class="form-text">You can use HTML tags for formatting</div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="email_priority" name="priority">
                            <label class="form-check-label" for="email_priority">
                                High Priority
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-info">
                        <i class="bi bi-send"></i> Send Email
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Bulk Email Modal -->
<div class="modal fade" id="bulkEmailModal" tabindex="-1" aria-labelledby="bulkEmailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="bulkEmailModalLabel"><i class="bi bi-envelope-plus me-2"></i> Send Bulk Email</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="bulkEmailForm" method="POST">
                <input type="hidden" name="action" value="send_bulk_email">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="bulk_recipients" class="form-label">Recipients</label>
                        <select class="form-select" id="bulk_recipients" name="recipients" required>
                            <option value="">Select Recipients</option>
                            <option value="all">All Clients</option>
                            <option value="active">Active Clients Only</option>
                            <option value="gmail">Gmail Users Only</option>
                            <option value="recent">Recently Registered (Last 30 days)</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="bulk_subject" class="form-label">Subject *</label>
                        <input type="text" class="form-control" id="bulk_subject" name="subject" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="bulk_template" class="form-label">Email Template</label>
                        <select class="form-select" id="bulk_template" name="template">
                            <option value="">Custom Email</option>
                            <option value="newsletter">Newsletter</option>
                            <option value="service_announcement">Service Announcement</option>
                            <option value="maintenance_notice">Maintenance Notice</option>
                            <option value="holiday_greeting">Holiday Greeting</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="bulk_body" class="form-label">Message *</label>
                        <textarea class="form-control" id="bulk_body" name="body" rows="8" required></textarea>
                        <div class="form-text">You can use HTML tags for formatting. Use {name} for client name placeholder.</div>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i>
                        <strong>Note:</strong> Bulk emails will be sent to multiple clients. Make sure your message is appropriate for all recipients.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-send"></i> Send Bulk Email
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>