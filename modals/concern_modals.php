<!-- Submit Concern Modal -->
<div class="modal fade" id="submitConcernModal" tabindex="-1" aria-labelledby="submitConcernModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title" id="submitConcernModalLabel">
                    <i class="bi bi-exclamation-triangle me-2"></i>Submit Concern
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="concernForm" method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                    <input type="hidden" name="action" value="submit_concern">

                    <div class="row">
                        <div class="col-md-6">
                            <label for="concern_type" class="form-label">Concern Type <span class="text-danger">*</span></label>
                            <select class="form-select" id="concern_type" name="concern_type" required>
                                <option value="">Select Concern Type</option>
                                <option value="Water Quality">Water Quality Issue</option>
                                <option value="Sanitation">Sanitation Problem</option>
                                <option value="Infrastructure">Infrastructure Damage</option>
                                <option value="Service Complaint">Service Complaint</option>
                                <option value="Billing">Billing Issue</option>
                                <option value="Health Risk">Health Risk</option>
                                <option value="General Inquiry">General Inquiry</option>
                                <option value="Suggestion">Suggestion</option>
                                <option value="Other">Other</option>
                            </select>
                            <div class="invalid-feedback">Please select a concern type.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="urgency" class="form-label">Urgency Level <span class="text-danger">*</span></label>
                            <select class="form-select" id="urgency" name="urgency" required>
                                <option value="">Select Urgency</option>
                                <option value="low">Low - Can wait</option>
                                <option value="medium">Medium - Standard priority</option>
                                <option value="high">High - Needs attention soon</option>
                                <option value="critical">Critical - Emergency</option>
                            </select>
                            <div class="invalid-feedback">Please select an urgency level.</div>
                        </div>
                    </div>

                    <div class="row mt-3">
                        <div class="col-md-6">
                            <label for="concern_location" class="form-label">Location (Optional)</label>
                            <select class="form-select" id="concern_location" name="location_id">
                                <option value="">Select Location (Optional)</option>
                                <?php
                                if (isset($conn)) {
                                    $locations_query = "SELECT location_id, location_name FROM location ORDER BY location_name";
                                    $locations = $conn->query($locations_query);
                                    if ($locations && $locations->num_rows > 0) {
                                        while ($location = $locations->fetch_assoc()) {
                                            echo "<option value='" . htmlspecialchars($location['location_id']) . "'>" . htmlspecialchars($location['location_name']) . "</option>";
                                        }
                                    }
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="contact_number" class="form-label">Contact Number</label>
                            <input type="tel" class="form-control" id="contact_number" name="contact_number"
                                value="<?= htmlspecialchars($_SESSION['client_contact'] ?? '') ?>"
                                placeholder="Your contact number">
                        </div>
                    </div>

                    <div class="mt-3">
                        <label for="concern_description" class="form-label">Description <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="concern_description" name="description" rows="4"
                            placeholder="Please provide a detailed description of your concern..." required minlength="20"></textarea>
                        <div class="form-text">Be as specific as possible to help us address your concern effectively. (Minimum 20 characters)</div>
                        <div class="invalid-feedback">Please provide a detailed description (at least 20 characters).</div>
                    </div>

                    <div class="mt-3">
                        <label for="photo" class="form-label">Attachment (Optional)</label>
                        <input type="file" class="form-control" id="photo" name="photo"
                            accept="image/*,.pdf,.doc,.docx" onchange="validateFileSize(this)">
                        <div class="form-text">You can upload photos or documents related to your concern (max 5MB).</div>
                        <div class="invalid-feedback" id="file-error">File size must be less than 5MB.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-1"></i>Cancel
                    </button>
                    <button type="submit" class="btn btn-warning">
                        <i class="bi bi-send me-1"></i>Submit Concern
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Concern Details Modal -->
<div class="modal fade" id="viewConcernModal" tabindex="-1" aria-labelledby="viewConcernModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-light border-bottom">
                <h5 class="modal-title fw-bold text-primary" id="viewConcernModalLabel">
                    <i class="bi bi-clipboard-data me-2"></i>Concern Details
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <!-- Client Information Section -->
                <div class="mb-4">
                    <h6 class="text-primary mb-3 fw-bold border-bottom pb-2">Client Information</h6>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <div class="text-muted small">Name</div>
                            <div id="viewClientName" class="fw-semibold">Loading...</div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="text-muted small">Email</div>
                            <div id="viewClientEmail" class="fw-semibold">Loading...</div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="text-muted small">Phone</div>
                            <div id="viewClientPhone" class="fw-semibold">Loading...</div>
                        </div>
                    </div>
                </div>

                <hr class="my-4">

                <!-- Concern Details Section -->
                <div class="mb-4">
                    <h6 class="text-primary mb-3 fw-bold border-bottom pb-2">Concern Details</h6>
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <div class="text-muted small">Type</div>
                            <div id="viewConcernType" class="fw-semibold">Loading...</div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="text-muted small">Location</div>
                            <div id="viewLocation" class="fw-semibold">Loading...</div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="text-muted small">Urgency</div>
                            <div id="viewUrgency" class="fw-semibold">Loading...</div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="text-muted small">Status</div>
                            <div id="viewStatus" class="fw-semibold">Loading...</div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <div class="text-muted small">Contact Preference</div>
                            <div id="viewContactPreference" class="fw-semibold">Loading...</div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="text-muted small">Submitted</div>
                            <div id="viewCreatedAt" class="fw-semibold">Loading...</div>
                        </div>
                    </div>
                    <div class="row" id="viewUpdatedAtRow" style="display: none;">
                        <div class="col-12 mb-3">
                            <div class="text-muted small">Last Updated</div>
                            <div id="viewUpdatedAt" class="fw-semibold">Loading...</div>
                        </div>
                    </div>
                    <div class="row" id="viewDesiredOutcomeRow" style="display: none;">
                        <div class="col-12 mb-3">
                            <div class="text-muted small">Desired Outcome</div>
                            <div id="viewDesiredOutcome" class="fw-semibold">Loading...</div>
                        </div>
                    </div>
                </div>

                <hr class="my-4">

                <!-- Description Section -->
                <div class="mb-4">
                    <h6 class="text-primary mb-3 fw-bold border-bottom pb-2">Description</h6>
                    <div id="viewDescription" class="fw-normal bg-light p-3 rounded">Loading...</div>
                </div>

                <hr class="my-4">

                <!-- Admin Notes Section -->
                <div class="mb-4">
                    <h6 class="text-primary mb-3 fw-bold border-bottom pb-2">Admin Notes</h6>
                    <div id="viewAdminNotes" class="bg-light p-3 rounded">
                        <div class="text-muted">Loading...</div>
                    </div>
                </div>

                <hr class="my-4">

                <!-- Resolution Notes Section -->
                <div class="mb-4">
                    <h6 class="text-primary mb-3 fw-bold border-bottom pb-2">Resolution Notes</h6>
                    <div id="viewResolutionNotes" class="bg-light p-3 rounded">
                        <div class="text-muted">Loading...</div>
                    </div>
                </div>

                <hr class="my-4">

                <!-- Attached Photo Section -->
                <div class="mb-4">
                    <h6 class="text-primary mb-3 fw-bold border-bottom pb-2">Attached Files</h6>
                    <div id="viewPhotoContainer" class="text-center">
                        <div class="text-muted">Loading...</div>
                    </div>
                </div>

                <hr class="my-4">

                <!-- Additional Information Section -->
                <div class="mb-4" id="viewAdditionalInfoRow" style="display: none;">
                    <h6 class="text-primary mb-3 fw-bold border-bottom pb-2">Additional Information</h6>
                    <div class="row">
                        <div class="col-md-6 mb-3" id="viewEstimatedDateContainer" style="display: none;">
                            <div class="text-muted small">Estimated Resolution Date</div>
                            <div id="viewEstimatedDate" class="fw-semibold">Loading...</div>
                        </div>
                        <div class="col-md-6 mb-3" id="viewAssignedToContainer" style="display: none;">
                            <div class="text-muted small">Assigned To</div>
                            <div id="viewAssignedTo" class="fw-semibold">Loading...</div>
                        </div>
                    </div>
                </div>

                <!-- Hidden field for concern ID -->
                <input type="hidden" id="viewConcernId">
            </div>
            <div class="modal-footer bg-light border-top">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-1"></i>Close
                </button>
                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                    <button type="button" class="btn btn-primary edit-from-view" data-bs-dismiss="modal">
                        <i class="bi bi-pencil me-1"></i>Update Status
                    </button>
                    <button type="button" class="btn btn-warning escalate-from-view" data-bs-dismiss="modal">
                        <i class="bi bi-arrow-up-circle me-1"></i>Escalate
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
    <!-- Update Concern Modal -->
    <div class="modal fade" id="updateConcernModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Update Concern</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <!-- Current Concern Information -->
                    <div class="card mb-4">
                        <div class="card-header bg-light">
                            <h6 class="mb-0"><i class="bi bi-info-circle me-2"></i>Current Concern Information</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <strong>Client:</strong> <span id="updateClientName" class="fw-semibold"></span>
                                    </div>
                                    <div class="mb-3">
                                        <strong>Type:</strong> <span id="updateConcernType" class="fw-semibold"></span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <strong>Location:</strong> <span id="updateLocation" class="fw-semibold"></span>
                                    </div>
                                    <div class="mb-3">
                                        <strong>Submitted:</strong> <span id="updateSubmittedDate" class="fw-semibold"></span>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <strong>Current Status:</strong> <span id="updateCurrentStatus" class="badge"></span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <strong>Current Urgency:</strong> <span id="updateCurrentUrgency" class="badge"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <form method="POST" id="updateConcernForm">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                        <input type="hidden" name="update_concern" value="1">
                        <input type="hidden" name="concern_id" id="updateConcernId">
                        <input type="hidden" name="active_tab" value="concerns">

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="updateConcernStatus" class="form-label">Status <span class="text-danger">*</span></label>
                                    <select class="form-select" id="updateConcernStatus" name="status" required>
                                        <option value="pending">Pending</option>
                                        <option value="in_progress">In Progress</option>
                                        <option value="resolved">Resolved</option>
                                        <option value="rejected">Rejected</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="updateConcernUrgency" class="form-label">Urgency Level <span class="text-danger">*</span></label>
                                    <select class="form-select" id="updateConcernUrgency" name="urgency" required>
                                        <option value="low">Low</option>
                                        <option value="medium">Medium</option>
                                        <option value="high">High</option>
                                        <option value="critical">Critical</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="updateConcernResolution" class="form-label">Resolution Notes</label>
                            <textarea class="form-control" id="updateConcernResolution" name="resolution_notes" rows="4" placeholder="Describe how this concern was resolved..."></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="updateConcernNotes" class="form-label">Admin Notes (Internal)</label>
                            <textarea class="form-control" id="updateConcernNotes" name="admin_notes" rows="3" placeholder="Internal notes for admin reference..."></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="updateEstimatedDate" class="form-label">Estimated Resolution Date</label>
                                    <input type="date" class="form-control" id="updateEstimatedDate" name="estimated_resolution_date">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="updateAssignedTo" class="form-label">Assigned To</label>
                                    <select class="form-select" id="updateAssignedTo" name="assigned_to">
                                        <option value="">Select team</option>
                                        <option value="Water Sanitation Team">Water Sanitation Team</option>
                                        <option value="Food Inspection Team">Food Inspection Team</option>
                                        <option value="Maintenance Team">Maintenance Team</option>
                                        <option value="Customer Service">Customer Service</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="notifyClient" name="notify_client" value="1" checked>
                            <label class="form-check-label" for="notifyClient">
                                Notify client about this update
                            </label>
                            <div class="form-text" id="notificationStatus">Client will receive a notification about this update</div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" form="updateConcernForm" class="btn btn-primary">
                        <i class="bi bi-check-circle me-1"></i>Update Concern
                    </button>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Escalate Concern Modal (Admin Only) -->
<?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
    <div class="modal fade" id="escalateConcernModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title"><i class="bi bi-arrow-up-circle me-2"></i>Escalate Concern</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" id="escalateConcernForm">
                    <div class="modal-body">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                        <input type="hidden" name="escalate_concern" value="1">
                        <input type="hidden" name="concern_id" id="escalateConcernId" value="">
                        <input type="hidden" name="active_tab" value="concerns">

                        <div class="alert alert-info">
                            <i class="bi bi-info-circle me-2"></i>
                            Escalating this concern will create a new service request and notify the client.
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Priority Level <span class="text-danger">*</span></label>
                            <select class="form-select" name="priority" required>
                                <option value="low">Low Priority</option>
                                <option value="medium" selected>Medium Priority</option>
                                <option value="high">High Priority</option>
                                <option value="emergency">Emergency</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Assign To Team <span class="text-danger">*</span></label>
                            <select class="form-select" name="assigned_team" required>
                                <option value="">Select a team...</option>
                                <option value="Water Sanitation Team">Water Sanitation Team</option>
                                <option value="Food Inspection Team">Food Inspection Team</option>
                                <option value="Maintenance Team">Maintenance Team</option>
                                <option value="Emergency Response Team">Emergency Response Team</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Escalation Notes <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="escalation_notes" rows="4" required
                                placeholder="Add notes about why this concern is being escalated..."></textarea>
                        </div>

                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle me-2"></i>
                            <strong>Note:</strong> The client will be notified about this escalation.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning">
                            <i class="bi bi-arrow-up-circle me-2"></i>Escalate Concern
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Complete Concern Modal (Admin Only) -->
<?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
    <div class="modal fade" id="completeConcernModal" tabindex="-1" aria-labelledby="completeConcernModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title" id="completeConcernModalLabel">
                        <i class="bi bi-check-circle me-2"></i>Resolve Concern
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" id="completeConcernForm">
                    <div class="modal-body">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                        <input type="hidden" name="complete_concern" value="1">
                        <input type="hidden" name="concern_id" id="completeConcernId">
                        <input type="hidden" name="active_tab" value="concerns">

                        <div class="alert alert-info">
                            <i class="bi bi-info-circle me-2"></i>
                            This will mark the concern as resolved and send a notification to the client.
                        </div>

                        <div class="mb-3">
                            <label for="completeResolutionNotes" class="form-label">Resolution Summary <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="completeResolutionNotes" name="resolution_notes" rows="4"
                                placeholder="Describe how this concern was resolved..." required></textarea>
                            <div class="form-text">This will be shown to the client in the notification.</div>
                        </div>

                        <div class="mb-3">
                            <label for="completeAdminNotes" class="form-label">Admin Notes (Internal)</label>
                            <textarea class="form-control" id="completeAdminNotes" name="admin_notes" rows="3"
                                placeholder="Internal notes for admin reference..."></textarea>
                            <div class="form-text">These notes are for internal use only and will not be shown to the client.</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-check-circle me-1"></i>Mark as Resolved
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Follow-up Concern Modal -->
<div class="modal fade" id="followUpModal" tabindex="-1" aria-labelledby="followUpModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title" id="followUpModalLabel">
                    <i class="bi bi-plus-circle me-2"></i> Submit Follow-up Concern
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="followUpForm">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                    <input type="hidden" name="action" value="submit_followup">
                    <input type="hidden" name="follow_up_to" id="followUpTo">

                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        This will be submitted as a new concern related to your previous issue.
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <label for="followup_type" class="form-label">Concern Type <span class="text-danger">*</span></label>
                            <select name="concern_type" class="form-select" required>
                                <option value="">Select Concern Type</option>
                                <option value="Follow-up">Follow-up to Previous Issue</option>
                                <option value="Water Quality">Water Quality Issue</option>
                                <option value="Sanitation">Sanitation Problem</option>
                                <option value="Infrastructure">Infrastructure Damage</option>
                                <option value="Service Complaint">Service Complaint</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="followup_urgency" class="form-label">Urgency Level <span class="text-danger">*</span></label>
                            <select name="urgency_level" class="form-select" required>
                                <option value="">Select Urgency</option>
                                <option value="Low">Low - Can wait</option>
                                <option value="Medium">Medium - Standard priority</option>
                                <option value="High">High - Needs attention soon</option>
                                <option value="Critical">Critical - Emergency</option>
                            </select>
                        </div>
                    </div>

                    <div class="mt-3">
                        <label for="followup_description" class="form-label">Description <span class="text-danger">*</span></label>
                        <textarea name="description" class="form-control" rows="4"
                            placeholder="Describe your follow-up concern..." required minlength="20"></textarea>
                        <div class="form-text">Minimum 20 characters required.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-info text-white">
                        <i class="bi bi-send me-1"></i>Submit Follow-up
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    // Concern System JavaScript Functions

    // Submit new concern
    function submitConcern() {
        const modal = new bootstrap.Modal(document.getElementById('submitConcernModal'));
        modal.show();
    }

    // View concern details
    function viewConcern(concernId) {
        fetch(`get_concern_details.php?id=${concernId}`)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    const concern = data.concern;

                    // Set hidden concern ID
                    document.getElementById('viewConcernId').value = concernId;

                    // Populate client information
                    document.getElementById('viewClientName').textContent = concern.client_name || 'Not provided';
                    document.getElementById('viewClientEmail').textContent = concern.client_email || 'Not provided';
                    document.getElementById('viewClientPhone').textContent = concern.contact_number || 'Not provided';

                    // Populate concern details
                    document.getElementById('viewConcernType').textContent = concern.concern_type || 'Not specified';
                    document.getElementById('viewLocation').textContent = concern.location_name || 'Not specified';
                    document.getElementById('viewContactPreference').textContent = concern.contact_preference || 'Not specified';
                    document.getElementById('viewDescription').textContent = concern.description || 'No description provided';

                    // Set urgency with proper styling
                    const urgencyElement = document.getElementById('viewUrgency');
                    const urgencyText = concern.urgency ? concern.urgency.charAt(0).toUpperCase() + concern.urgency.slice(1) : 'Not specified';
                    urgencyElement.textContent = urgencyText;
                    urgencyElement.className = `fw-semibold text-${getUrgencyColor(concern.urgency)}`;

                    // Set status with proper styling
                    const statusElement = document.getElementById('viewStatus');
                    const statusText = concern.status ? concern.status.charAt(0).toUpperCase() + concern.status.slice(1) : 'Unknown';
                    statusElement.textContent = statusText;
                    statusElement.className = `fw-semibold text-${getStatusColor(concern.status)}`;

                    // Set timestamps
                    document.getElementById('viewCreatedAt').textContent = concern.created_at ? 
                        new Date(concern.created_at).toLocaleString() : 'Not available';

                    // Handle admin notes
                    const adminNotesElement = document.getElementById('viewAdminNotes');
                    if (concern.admin_notes && concern.admin_notes.trim() !== '' && concern.admin_notes !== 'null') {
                        adminNotesElement.innerHTML = `
                            <div class="fw-normal">
                                ${concern.admin_notes.replace(/\n/g, '<br>')}
                            </div>
                        `;
                    } else {
                        adminNotesElement.innerHTML = '<div class="text-muted">No admin notes available</div>';
                    }

                    // Handle resolution notes
                    const resolutionNotesElement = document.getElementById('viewResolutionNotes');
                    if (concern.resolution_notes && concern.resolution_notes.trim() !== '' && concern.resolution_notes !== 'null') {
                        resolutionNotesElement.innerHTML = `
                            <div class="fw-normal">
                                ${concern.resolution_notes.replace(/\n/g, '<br>')}
                            </div>
                        `;
                    } else {
                        resolutionNotesElement.innerHTML = '<div class="text-muted">No resolution notes available</div>';
                    }

                    // Handle photo/files
                    const photoContainer = document.getElementById('viewPhotoContainer');
                    if (concern.photo && concern.photo.trim() !== '' && concern.photo !== 'null') {
                        const fileExtension = concern.photo.split('.').pop().toLowerCase();
                        const isImage = ['jpg', 'jpeg', 'png', 'gif', 'bmp'].includes(fileExtension);
                        
                        if (isImage) {
                            photoContainer.innerHTML = `
                                <div>
                                    <img src="uploads/concerns/${concern.photo}" class="img-fluid rounded border" 
                                         style="max-height: 300px; cursor: pointer;" 
                                         alt="Concern Photo" 
                                         onclick="window.open('uploads/concerns/${concern.photo}', '_blank')">
                                    <div class="text-muted small mt-2">Click to view full size</div>
                                </div>
                            `;
                        } else {
                            photoContainer.innerHTML = `
                                <div>
                                    <a href="uploads/concerns/${concern.photo}" target="_blank" class="btn btn-outline-primary">
                                        <i class="bi bi-download me-2"></i>Download Attached File
                                    </a>
                                    <div class="text-muted small mt-2">File: ${concern.photo}</div>
                                </div>
                            `;
                        }
                    } else {
                        photoContainer.innerHTML = '<div class="text-muted">No files attached</div>';
                    }

                    // Handle updated timestamp
                    if (concern.updated_at && concern.updated_at !== concern.created_at) {
                        document.getElementById('viewUpdatedAt').textContent = new Date(concern.updated_at).toLocaleString();
                        document.getElementById('viewUpdatedAtRow').style.display = 'block';
                    } else {
                        document.getElementById('viewUpdatedAtRow').style.display = 'none';
                    }

                    // Handle desired outcome
                    if (concern.desired_outcome && concern.desired_outcome.trim() !== '') {
                        document.getElementById('viewDesiredOutcome').textContent = concern.desired_outcome;
                        document.getElementById('viewDesiredOutcomeRow').style.display = 'block';
                    } else {
                        document.getElementById('viewDesiredOutcomeRow').style.display = 'none';
                    }

                    // Handle additional information
                    let hasAdditionalInfo = false;

                    if (concern.estimated_resolution_date && concern.estimated_resolution_date.trim() !== '') {
                        document.getElementById('viewEstimatedDate').textContent = new Date(concern.estimated_resolution_date).toLocaleDateString();
                        document.getElementById('viewEstimatedDateContainer').style.display = 'block';
                        hasAdditionalInfo = true;
                    } else {
                        document.getElementById('viewEstimatedDateContainer').style.display = 'none';
                    }

                    if (concern.assigned_to && concern.assigned_to.trim() !== '') {
                        document.getElementById('viewAssignedTo').textContent = concern.assigned_to;
                        document.getElementById('viewAssignedToContainer').style.display = 'block';
                        hasAdditionalInfo = true;
                    } else {
                        document.getElementById('viewAssignedToContainer').style.display = 'none';
                    }

                    document.getElementById('viewAdditionalInfoRow').style.display = hasAdditionalInfo ? 'block' : 'none';

                    new bootstrap.Modal(document.getElementById('viewConcernModal')).show();
                } else {
                    alert('Error loading concern details: ' + (data.message || 'Unknown error'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error loading concern details. Please try again.');
            });
    }

    // Update concern status
    function updateConcernStatus(concernId, currentStatus) {
        fetch(`get_concern_details.php?id=${concernId}`)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    const concern = data.concern;

                    // Set hidden concern ID
                    document.getElementById('updateConcernId').value = concernId;

                    // Populate current information
                    document.getElementById('updateClientName').textContent = concern.client_name || 'Unknown';
                    document.getElementById('updateConcernType').textContent = concern.concern_type || 'Unknown';
                    document.getElementById('updateLocation').textContent = concern.location_name || 'Not specified';
                    document.getElementById('updateSubmittedDate').textContent = concern.created_at ? 
                        new Date(concern.created_at).toLocaleDateString() : 'Unknown';

                    // Set current status with badge
                    const currentStatusElement = document.getElementById('updateCurrentStatus');
                    currentStatusElement.textContent = concern.status ? 
                        concern.status.charAt(0).toUpperCase() + concern.status.slice(1) : 'Unknown';
                    currentStatusElement.className = `badge bg-${getStatusColor(concern.status)}`;

                    // Set current urgency with badge
                    const currentUrgencyElement = document.getElementById('updateCurrentUrgency');
                    currentUrgencyElement.textContent = concern.urgency ? 
                        concern.urgency.charAt(0).toUpperCase() + concern.urgency.slice(1) : 'Unknown';
                    currentUrgencyElement.className = `badge bg-${getUrgencyColor(concern.urgency)}`;

                    // Set form values
                    document.getElementById('updateConcernStatus').value = concern.status || 'pending';
                    document.getElementById('updateConcernUrgency').value = concern.urgency || 'medium';
                    document.getElementById('updateConcernResolution').value = concern.resolution_notes || '';
                    document.getElementById('updateConcernNotes').value = concern.admin_notes || '';
                    document.getElementById('updateEstimatedDate').value = concern.estimated_resolution_date || '';
                    document.getElementById('updateAssignedTo').value = concern.assigned_to || '';

                    new bootstrap.Modal(document.getElementById('updateConcernModal')).show();
                } else {
                    alert('Error loading concern details: ' + (data.message || 'Unknown error'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error loading concern details. Please try again.');
            });
    }

    // Escalate concern
    function escalateConcern(concernId) {
        document.getElementById('escalateConcernId').value = concernId;
        new bootstrap.Modal(document.getElementById('escalateConcernModal')).show();
    }

    // Complete concern
    function completeConcern(concernId) {
        document.getElementById('completeConcernId').value = concernId;
        new bootstrap.Modal(document.getElementById('completeConcernModal')).show();
    }

    // Follow up concern
    function followUpConcern(concernId) {
        document.getElementById('followUpTo').value = concernId;
        new bootstrap.Modal(document.getElementById('followUpModal')).show();
    }

    // Utility functions for styling
    function getUrgencyColor(urgency) {
        switch (urgency?.toLowerCase()) {
            case 'critical': return 'danger';
            case 'high': return 'warning';
            case 'medium': return 'info';
            case 'low': return 'success';
            default: return 'secondary';
        }
    }

    function getStatusColor(status) {
        switch (status?.toLowerCase()) {
            case 'resolved': return 'success';
            case 'in_progress': return 'primary';
            case 'pending': return 'warning';
            case 'rejected': return 'danger';
            default: return 'secondary';
        }
    }

    // File size validation
    function validateFileSize(input) {
        const maxSize = 5 * 1024 * 1024; // 5MB
        if (input.files[0] && input.files[0].size > maxSize) {
            input.classList.add('is-invalid');
            document.getElementById('file-error').style.display = 'block';
            input.value = '';
        } else {
            input.classList.remove('is-invalid');
            document.getElementById('file-error').style.display = 'none';
        }
    }

    // Form validation
    document.addEventListener('DOMContentLoaded', function() {
        const forms = document.querySelectorAll('.needs-validation');
        
        Array.from(forms).forEach(form => {
            form.addEventListener('submit', event => {
                if (!form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });

        // Notification status toggle
        const notifyCheckbox = document.getElementById('notifyClient');
        const notificationStatus = document.getElementById('notificationStatus');
        
        if (notifyCheckbox && notificationStatus) {
            notifyCheckbox.addEventListener('change', function() {
                notificationStatus.textContent = this.checked ? 
                    'Client will receive a notification about this update' : 
                    'Client will NOT be notified about this update';
            });
        }

        // Edit from view button
        const editFromViewButtons = document.querySelectorAll('.edit-from-view');
        editFromViewButtons.forEach(button => {
            button.addEventListener('click', function() {
                const concernId = document.getElementById('viewConcernId').value;
                if (concernId) {
                    updateConcernStatus(concernId);
                }
            });
        });

        // Escalate from view button
        const escalateFromViewButtons = document.querySelectorAll('.escalate-from-view');
        escalateFromViewButtons.forEach(button => {
            button.addEventListener('click', function() {
                const concernId = document.getElementById('viewConcernId').value;
                if (concernId) {
                    escalateConcern(concernId);
                }
            });
        });
    });
</script>