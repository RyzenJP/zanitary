<?php
// Service Request Modals

// Ensure fieldWorkers variable is available
if (!isset($fieldWorkers)) {
    // If not available, fetch from database
    global $conn;
    if (isset($conn)) {
        $fieldWorkers = $conn->query("SELECT field_worker_id, username FROM field_worker")->fetch_all(MYSQLI_ASSOC);
    } else {
        $fieldWorkers = [];
    }
}
?>

<!-- View Service Request Modal -->
<div class="modal fade" id="viewServiceRequestModal" tabindex="-1" aria-labelledby="viewServiceRequestModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="viewServiceRequestModalLabel">
                    <i class="bi bi-list-task me-2"></i> Service Request Details
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="serviceRequestDetails">
                <!-- Content will be populated by JavaScript -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-1"></i>Close
                </button>
                <button type="button" class="btn btn-info" onclick="exportRequestDetails()">
                    <i class="bi bi-download me-1"></i>Export Details
                </button>
                <button type="button" class="btn btn-primary" onclick="printRequestDetails()">
                    <i class="bi bi-printer me-1"></i>Print Details
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Approve & Assign Worker Modal -->
<div class="modal fade" id="approveAssignWorkerModal" tabindex="-1" aria-labelledby="approveAssignWorkerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="approveAssignWorkerModalLabel">
                    <i class="bi bi-check-circle me-2"></i> Approve & Assign Worker
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="service_request_action" value="approve_assign">
                <input type="hidden" name="request_id" id="approve_request_id">
                
            <div class="modal-body">
                    <div id="approveRequestDetails" class="mb-4">
                        <!-- Request details will be populated here -->
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="worker_id" class="form-label">Assign Field Worker *</label>
                            <select class="form-select" id="worker_id" name="worker_id" required>
                                <option value="">Select Field Worker</option>
                                <?php foreach ($fieldWorkers as $worker): ?>
                                    <option value="<?php echo $worker['field_worker_id']; ?>">
                                        <?php echo htmlspecialchars($worker['username']); ?>
                                    </option>
                                <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    
                    <div class="mb-3">
                        <label for="approval_notes" class="form-label">Approval Notes (Optional)</label>
                        <textarea class="form-control" id="approval_notes" name="approval_notes" rows="3" 
                                  placeholder="Add any notes or instructions for the client..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-1"></i>Cancel
                    </button>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check-circle me-1"></i>Approve & Assign
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reject Service Request Modal -->
<div class="modal fade" id="rejectServiceRequestModal" tabindex="-1" aria-labelledby="rejectServiceRequestModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="rejectServiceRequestModalLabel">
                    <i class="bi bi-x-circle me-2"></i> Reject Service Request
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="service_request_action" value="reject">
                <input type="hidden" name="request_id" id="reject_request_id">
                <input type="hidden" name="active_tab" value="service-requests">
                
                <div class="modal-body">
                    <div id="rejectRequestDetails"></div>
                    
                    <div class="mb-3">
                        <label for="rejection_reason" class="form-label">Reason for Rejection *</label>
                        <textarea class="form-control" id="rejection_reason" name="rejection_reason" rows="4" 
                                  placeholder="Please provide a detailed reason for rejecting this service request..." required></textarea>
                    </div>
                    
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle me-2"></i>
                        This action cannot be undone. The client will be notified of the rejection.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Reject Request</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reschedule Service Request Modal -->
<div class="modal fade" id="rescheduleServiceRequestModal" tabindex="-1" aria-labelledby="rescheduleServiceRequestModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title" id="rescheduleServiceRequestModalLabel">
                    <i class="bi bi-calendar-week me-2"></i> Reschedule Service Request
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="service_request_action" value="update_reschedule">
                <input type="hidden" name="request_id" id="reschedule_request_id">
                
                <div class="modal-body">
                    <div id="rescheduleRequestDetails" class="mb-3">
                        <!-- Request details will be populated here -->
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="new_preferred_date" class="form-label">New Preferred Date</label>
                            <input type="date" class="form-control" id="new_preferred_date" name="new_preferred_date" 
                                   min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="new_urgency_level" class="form-label">New Urgency Level</label>
                            <select class="form-select" id="new_urgency_level" name="new_urgency_level">
                                <option value="">Keep Current</option>
                                <option value="low">Low</option>
                                <option value="medium">Medium</option>
                                <option value="high">High</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="update_reason" class="form-label">Reason for Reschedule *</label>
                        <textarea class="form-control" id="update_reason" name="update_reason" rows="3" 
                                  placeholder="Explain why this reschedule is necessary..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">Submit Reschedule</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Update Service Request Modal -->
<div class="modal fade" id="updateServiceRequestModal" tabindex="-1" aria-labelledby="updateServiceRequestModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title" id="updateServiceRequestModalLabel">
                    <i class="bi bi-pencil me-2"></i> Update Service Request
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="update_service_request" value="1">
                <input type="hidden" name="request_id" id="update_request_id">
                
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="update_status" class="form-label">Status</label>
                        <select class="form-select" id="update_status" name="status">
                            <option value="pending" data-color="#f59e0b" style="color: #f59e0b; font-weight: 600;">🟡 Pending</option>
                            <option value="confirmed" data-color="#3b82f6" style="color: #3b82f6; font-weight: 600;">🔵 Confirmed</option>
                            <option value="approved" data-color="#10b981" style="color: #10b981; font-weight: 600;">🟢 Approved</option>
                            <option value="in_progress" data-color="#8b5cf6" style="color: #8b5cf6; font-weight: 600;">🟣 In Progress</option>
                            <option value="completed" data-color="#059669" style="color: #059669; font-weight: 600;">✅ Completed</option>
                            <option value="rejected" data-color="#ef4444" style="color: #ef4444; font-weight: 600;">❌ Rejected</option>
                            <option value="cancelled" data-color="#6b7280" style="color: #6b7280; font-weight: 600;">⚫ Cancelled</option>
                            <option value="rescheduled" data-color="#f97316" style="color: #f97316; font-weight: 600;">🟠 Rescheduled</option>
                        </select>
                    </div>
                    
                    <!-- Status Change Info -->
                    <div class="mb-3">
                        <div id="status-change-info" class="alert alert-info" style="display: none; font-size: 0.9rem; padding: 0.75rem 1rem; border-radius: 6px; background-color: #f0f9ff; border: 1px solid #bae6fd; color: #0369a1;">
                            <i class="bi bi-info-circle me-2"></i>
                            <span id="status-message"></span>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="update_worker_id" class="form-label">Assign/Change Worker</label>
                        <select class="form-select" id="update_worker_id" name="assigned_worker_id">
                            <option value="">Not Assigned</option>
                            <?php 
                            // Get field workers if not already defined
                            if (!isset($fieldWorkers) || empty($fieldWorkers)) {
                                include_once '../db.php';
                                $fieldWorkers = $conn->query("SELECT field_worker_id, username FROM field_worker")->fetch_all(MYSQLI_ASSOC);
                            }
                            if (!empty($fieldWorkers)):
                                foreach ($fieldWorkers as $worker): ?>
                                    <option value="<?php echo $worker['field_worker_id']; ?>">
                                        <?php echo htmlspecialchars($worker['username']); ?>
                                    </option>
                                <?php endforeach; 
                            endif; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Request</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
/* Enhanced Status Dropdown Styling */
#update_status {
    border: 2px solid #e5e7eb;
    border-radius: 8px;
    padding: 0.75rem 1rem;
    font-size: 0.95rem;
    transition: all 0.3s ease;
    background-color: #ffffff;
}

#update_status:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    outline: none;
}

#update_status option {
    padding: 0.5rem 1rem;
    font-weight: 600;
    border-radius: 4px;
    margin: 2px 0;
}

/* Status Color Indicators */
.status-indicator {
    display: inline-block;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    margin-right: 8px;
    vertical-align: middle;
}

.status-pending { background-color: #f59e0b; }
.status-confirmed { background-color: #3b82f6; }
.status-approved { background-color: #10b981; }
.status-in-progress { background-color: #8b5cf6; }
.status-completed { background-color: #059669; }
.status-rejected { background-color: #ef4444; }
.status-cancelled { background-color: #6b7280; }
.status-rescheduled { background-color: #f97316; }

/* Enhanced Modal Styling */
.modal-content {
    border-radius: 12px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
}

.modal-header {
    border-radius: 12px 12px 0 0;
    background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
}

.modal-body {
    padding: 2rem;
}

.form-label {
    font-weight: 600;
    color: #374151;
    margin-bottom: 0.5rem;
}

.form-select {
    border: 2px solid #e5e7eb;
    border-radius: 8px;
    padding: 0.75rem 1rem;
    font-size: 0.95rem;
    transition: all 0.3s ease;
}

.form-select:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    outline: none;
}
</style>

<script>
// Function to populate service request details in view modal
function populateServiceRequestDetails(request) {
    const detailsHtml = `
        <div class="request-details">
            <!-- Header Section -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="d-flex align-items-center mb-2">
                        <i class="bi bi-hash me-2 text-primary"></i>
                        <strong class="me-2">Request ID:</strong>
                        <span class="badge bg-primary fs-6">#${request.request_id}</span>
                    </div>
                    <div class="d-flex align-items-center mb-2">
                        <i class="bi bi-flag me-2 text-primary"></i>
                        <strong class="me-2">Status:</strong>
                        <span class="status-badge status-${request.status}">
                            ${request.status.charAt(0).toUpperCase() + request.status.slice(1).replace('-', ' ')}
                        </span>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="d-flex align-items-center mb-2">
                        <i class="bi bi-calendar me-2 text-primary"></i>
                        <strong class="me-2">Created:</strong>
                        <span class="fs-6">${new Date(request.created_at).toLocaleDateString()}</span>
                    </div>
                    ${request.updated_at && request.updated_at !== request.created_at ? `
                    <div class="d-flex align-items-center mb-2">
                        <i class="bi bi-arrow-repeat me-2 text-primary"></i>
                        <strong class="me-2">Last Updated:</strong>
                        <span class="fs-6">${new Date(request.updated_at).toLocaleDateString()}</span>
                    </div>
                    ` : ''}
                </div>
            </div>
            
            <!-- Client Information -->
            <div class="card mb-4">
                <div class="card-header bg-light">
                    <h6 class="mb-0"><i class="bi bi-person-circle me-2"></i>Client Information</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <strong class="text-primary">Client Name:</strong><br>
                                <span class="fs-6">${request.client_name}</span>
                            </div>
                            <div class="mb-3">
                                <strong class="text-primary">Email Address:</strong><br>
                                <span class="fs-6">
                                    <i class="bi bi-envelope me-1"></i>${request.client_email}
                                </span>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <strong class="text-primary">Contact Number:</strong><br>
                                <span class="fs-6">
                                    <i class="bi bi-telephone me-1"></i>${request.client_phone}
                                </span>
                            </div>
                            <div class="mb-3">
                                <strong class="text-primary">Service Type:</strong><br>
                                <span class="fs-6 badge bg-info">${request.service_type}</span>
                            </div>
                        </div>
                            </div>
                        </div>
                    </div>

            <!-- Service Details -->
            <div class="card mb-4">
                <div class="card-header bg-light">
                    <h6 class="mb-0"><i class="bi bi-geo-alt me-2"></i>Service Details</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <strong class="text-primary">Location/Barangay:</strong><br>
                                <span class="fs-6">
                                    <i class="bi bi-geo-alt me-1"></i>${request.location_name || 'Not specified'}
                                </span>
                            </div>
                            <div class="mb-3">
                                <strong class="text-primary">Purok/Street:</strong><br>
                                <span class="fs-6">
                                    <i class="bi bi-house me-1"></i>${request.purok || 'Not specified'} ${request.street ? ' - ' + request.street : ''}
                                </span>
                            </div>
                            <div class="mb-3">
                                <strong class="text-primary">Landmark:</strong><br>
                                <span class="fs-6">
                                    <i class="bi bi-geo-alt me-1"></i>${request.landmark || 'Not specified'}
                                </span>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <strong class="text-primary">Preferred Date:</strong><br>
                                <span class="fs-6">
                                    <i class="bi bi-calendar-event me-1"></i>${new Date(request.preferred_date).toLocaleDateString('en-US', { 
                                        year: 'numeric', 
                                        month: 'long', 
                                        day: 'numeric' 
                                    })}
                                </span>
                            </div>
                            <div class="mb-3">
                                <strong class="text-primary">Preferred Time:</strong><br>
                                <span class="fs-6">
                                    <i class="bi bi-clock me-1"></i>${request.preferred_time || 'Not specified'}
                                </span>
                            </div>
                            <div class="mb-3">
                                <strong class="text-primary">Urgency Level:</strong><br>
                                <span class="badge bg-${request.urgency_level === 'high' ? 'danger' : (request.urgency_level === 'medium' ? 'warning' : 'info')} fs-6">
                                    <i class="bi bi-exclamation-triangle me-1"></i>${request.urgency_level.charAt(0).toUpperCase() + request.urgency_level.slice(1)}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <strong class="text-primary">Contact Number for Service:</strong><br>
                        <span class="fs-6">
                            <i class="bi bi-telephone me-1"></i>${request.request_contact || request.client_phone}
                        </span>
                    </div>
                </div>
                    </div>

            <!-- Description -->
            <div class="card mb-4">
                <div class="card-header bg-light">
                    <h6 class="mb-0"><i class="bi bi-file-text me-2"></i>Service Description</h6>
                    </div>
                <div class="card-body">
                    <div class="border rounded p-3 bg-light">
                        <p class="mb-0">${request.description}</p>
        </div>
    </div>
</div>

            <!-- Assignment Information -->
            <div class="card mb-4">
                <div class="card-header bg-light">
                    <h6 class="mb-0"><i class="bi bi-person-check me-2"></i>Assignment Information</h6>
            </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <strong class="text-primary">Assigned Worker:</strong><br>
                                ${request.assigned_worker ? 
                                    `<span class="badge bg-success fs-6"><i class="bi bi-person-check me-1"></i>${request.assigned_worker}</span>` : 
                                    '<span class="text-muted fs-6"><i class="bi bi-person-x me-1"></i>Not assigned yet</span>'
                                }
                    </div>
                </div>
                        <div class="col-md-6">
                            ${request.assigned_date ? `
                            <div class="mb-3">
                                <strong class="text-primary">Assigned Date:</strong><br>
                                <span class="fs-6">
                                    <i class="bi bi-calendar-check me-1"></i>${new Date(request.assigned_date).toLocaleDateString()}
                                </span>
            </div>
                            ` : ''}
            </div>
        </div>
    </div>
</div>

            <!-- Admin Response -->
            ${request.admin_response ? `
            <div class="card mb-4">
                <div class="card-header bg-light">
                    <h6 class="mb-0"><i class="bi bi-chat-dots me-2"></i>Admin Response</h6>
            </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        ${request.admin_response}
                    </div>
                </div>
            </div>
            ` : ''}
        </div>
    `;
    
    document.getElementById('serviceRequestDetails').innerHTML = detailsHtml;
}

// Function to print request details
function printRequestDetails() {
    const printContent = document.getElementById('serviceRequestDetails').innerHTML;
    const originalContent = document.body.innerHTML;
    
    document.body.innerHTML = `
        <div class="container mt-4">
            <h2 class="text-center mb-4">Service Request Details</h2>
            ${printContent}
        </div>
    `;
    
    window.print();
    document.body.innerHTML = originalContent;
    location.reload();
}

// Function to export request details
function exportRequestDetails() {
    const requestDetails = document.getElementById('serviceRequestDetails');
    const requestId = requestDetails.querySelector('.badge.bg-primary')?.textContent || 'Unknown';
    
    // Create a clean version for export
    const exportContent = requestDetails.cloneNode(true);
    
    // Remove action buttons and styling
    const buttons = exportContent.querySelectorAll('button, .btn');
    buttons.forEach(btn => btn.remove());
    
    // Create downloadable content
    const htmlContent = `
        <!DOCTYPE html>
        <html>
        <head>
            <title>Service Request ${requestId} - Export</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                .card { border: 1px solid #ddd; margin: 10px 0; padding: 15px; border-radius: 5px; }
                .card-header { background: #f8f9fa; font-weight: bold; margin-bottom: 10px; }
                .badge { padding: 4px 8px; border-radius: 4px; color: white; }
                .bg-primary { background: #007bff; }
                .bg-success { background: #28a745; }
                .bg-info { background: #17a2b8; }
                .bg-warning { background: #ffc107; color: #000; }
                .bg-danger { background: #dc3545; }
                table { width: 100%; border-collapse: collapse; }
                th, td { padding: 8px; text-align: left; border-bottom: 1px solid #ddd; }
                th { background-color: #f2f2f2; }
            </style>
        </head>
        <body>
            <h1>Service Request Details - ${requestId}</h1>
            <p><strong>Export Date:</strong> ${new Date().toLocaleString()}</p>
            ${exportContent.innerHTML}
        </body>
        </html>
    `;
    
    // Create and download file
    const blob = new Blob([htmlContent], { type: 'text/html' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `service-request-${requestId}-${new Date().toISOString().split('T')[0]}.html`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    window.URL.revokeObjectURL(url);
}

// Event listeners for modal population
document.addEventListener('DOMContentLoaded', function() {
    // View Service Request
    document.querySelectorAll('.view-service-request').forEach(button => {
        button.addEventListener('click', function() {
            const request = JSON.parse(this.getAttribute('data-request'));
            populateServiceRequestDetails(request);
        });
    });
    
    // Approve & Assign Worker
    document.querySelectorAll('.approve-assign-worker').forEach(button => {
        button.addEventListener('click', function() {
            const requestId = this.getAttribute('data-request-id');
            const clientName = this.getAttribute('data-client-name');
            const serviceType = this.getAttribute('data-service-type');
            
            document.getElementById('approve_request_id').value = requestId;
            
            document.getElementById('approveRequestDetails').innerHTML = `
                <div class="alert alert-info">
                    <i class="bi bi-info-circle me-2"></i>
                    You are about to approve the service request for <strong>${clientName}</strong>
                    for <strong>${serviceType}</strong> service.
        </div>
            `;
        });
    });
    
    // Reject Service Request
    document.querySelectorAll('.reject-service-request').forEach(button => {
        button.addEventListener('click', function() {
            const requestId = this.getAttribute('data-request-id');
            const clientName = this.getAttribute('data-client-name');
            const serviceType = this.getAttribute('data-service-type');
            
            document.getElementById('reject_request_id').value = requestId;
            
            document.getElementById('rejectRequestDetails').innerHTML = `
                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    You are about to reject the service request from <strong>${clientName}</strong>
                    for <strong>${serviceType}</strong> service. Please provide a reason below.
    </div>
            `;
        });
    });
    
    // Reschedule Service Request
    document.querySelectorAll('.reschedule-service-request').forEach(button => {
        button.addEventListener('click', function() {
            const requestId = this.getAttribute('data-request-id');
            const clientName = this.getAttribute('data-client-name');
            const serviceType = this.getAttribute('data-service-type');
            const preferredDate = this.getAttribute('data-preferred-date');
            
            document.getElementById('reschedule_request_id').value = requestId;
            
            document.getElementById('rescheduleRequestDetails').innerHTML = `
                <div class="alert alert-info">
                    <i class="bi bi-info-circle me-2"></i>
                    Rescheduling service request for <strong>${clientName}</strong><br>
                    Service: <strong>${serviceType}</strong><br>
                    Original Date: <strong>${new Date(preferredDate).toLocaleDateString()}</strong>
</div>
            `;
            
            // Set minimum date to tomorrow
            const tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            document.getElementById('new_preferred_date').min = tomorrow.toISOString().split('T')[0];
        });
    });
    
    // Update Service Request
    document.querySelectorAll('.update-service-request').forEach(button => {
        button.addEventListener('click', function() {
            const request = JSON.parse(this.getAttribute('data-request'));
            
            document.getElementById('update_request_id').value = request.request_id;
            document.getElementById('update_status').value = request.status;
            
            if (request.field_worker_id) {
                document.getElementById('update_worker_id').value = request.field_worker_id;
            }
            
            // Update status dropdown visual feedback
            updateStatusDropdownVisual();
        });
    });
    
    // Enhanced Status Dropdown Functionality
    function updateStatusDropdownVisual() {
        const statusSelect = document.getElementById('update_status');
        const selectedOption = statusSelect.options[statusSelect.selectedIndex];
        const selectedColor = selectedOption.getAttribute('data-color');
        
        // Update dropdown border color based on selected status
        statusSelect.style.borderColor = selectedColor;
        statusSelect.style.boxShadow = `0 0 0 3px ${selectedColor}20`;
    }
    
    // Add event listener for status change
    document.getElementById('update_status').addEventListener('change', function() {
        updateStatusDropdownVisual();
    });
    
    // Initialize status dropdown visual on modal show
    document.getElementById('updateServiceRequestModal').addEventListener('shown.bs.modal', function() {
        updateStatusDropdownVisual();
    });
    
    // Status change confirmation
    document.getElementById('update_status').addEventListener('change', function() {
        const currentStatus = this.value;
        const statusMessages = {
            'pending': 'This will mark the request as pending review.',
            'confirmed': 'This will confirm the service request.',
            'approved': 'This will approve the service request.',
            'in_progress': 'This will mark the request as in progress.',
            'completed': 'This will mark the request as completed.',
            'rejected': 'This will reject the service request.',
            'cancelled': 'This will cancel the service request.',
            'rescheduled': 'This will mark the request for rescheduling.'
        };
        
        // Show status change info
        const statusInfo = document.getElementById('status-change-info');
        const statusMessage = document.getElementById('status-message');
        if (statusInfo && statusMessage) {
            statusMessage.textContent = statusMessages[currentStatus] || '';
            statusInfo.style.display = statusMessages[currentStatus] ? 'block' : 'none';
        }
    });
});
</script>