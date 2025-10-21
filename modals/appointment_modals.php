<!-- New Appointment Modal -->
<div class="modal fade" id="newAppointmentModal" tabindex="-1" aria-labelledby="newAppointmentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="newAppointmentModalLabel"><i class="bi bi-calendar-plus me-2"></i> Schedule New Appointment</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">

                <!-- 🔔 Office Hours Warning Prompt -->
                <div class="alert alert-info text-center fw-bold border-0" role="alert" style="background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%); color: #1565c0;">
                    <i class="bi bi-info-circle-fill me-2"></i>
                    <strong>Office Hours:</strong> Monday to Friday, 7:30 AM – 5:00 PM
                </div>

                <form id="newAppointmentForm" action="add_appointment.php" method="POST" class="needs-validation" novalidate>
                    <div class="row">
                        <!-- Client Select -->
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="client_id" class="form-label">Client *</label>
                                <select class="form-select" id="client_id" name="client_id" required>
                                    <option value="">Select Client</option>
                                    <?php
                                    $clients = mysqli_query($conn, "SELECT client_id, name, email FROM clients WHERE status = 'active' ORDER BY name");
                                    while ($client = mysqli_fetch_assoc($clients)) {
                                        echo "<option value='{$client['client_id']}' data-email='{$client['email']}'>{$client['name']}</option>";
                                    }
                                    ?>
                                </select>
                                <div class="invalid-feedback">Please select a client.</div>
                            </div>
                        </div>
                        <!-- Location Select -->
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="location_id" class="form-label">Location *</label>
                                <select class="form-select" id="location_id" name="location_id" required>
                                    <option value="">Select Location</option>
                                    <?php
                                    $locations = mysqli_query($conn, "SELECT location_id, location_name FROM location ORDER BY location_name");
                                    while ($location = mysqli_fetch_assoc($locations)) {
                                        echo "<option value='{$location['location_id']}'>{$location['location_name']}</option>";
                                    }
                                    ?>
                                </select>
                                <div class="invalid-feedback">Please select a location.</div>
                            </div>
                        </div>
                    </div>

                    <!-- Date/Time Restriction -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="scheduled_date" class="form-label">Date *</label>
                                <input type="date" class="form-control" id="scheduled_date" name="scheduled_date" 
                                    required min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+3 months')) ?>">
                                <div class="invalid-feedback">Please select a valid date.</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="scheduled_time" class="form-label">Time *</label>
                                <select class="form-select" id="scheduled_time" name="scheduled_time" required>
                                    <option value="">Select Time</option>
                                    <option value="07:30:00">7:30 AM</option>
                                    <option value="08:00:00">8:00 AM</option>
                                    <option value="08:30:00">8:30 AM</option>
                                    <option value="09:00:00">9:00 AM</option>
                                    <option value="09:30:00">9:30 AM</option>
                                    <option value="10:00:00">10:00 AM</option>
                                    <option value="10:30:00">10:30 AM</option>
                                    <option value="11:00:00">11:00 AM</option>
                                    <option value="11:30:00">11:30 AM</option>
                                    <option value="12:00:00">12:00 PM</option>
                                    <option value="12:30:00">12:30 PM</option>
                                    <option value="13:00:00">1:00 PM</option>
                                    <option value="13:30:00">1:30 PM</option>
                                    <option value="14:00:00">2:00 PM</option>
                                    <option value="14:30:00">2:30 PM</option>
                                    <option value="15:00:00">3:00 PM</option>
                                    <option value="15:30:00">3:30 PM</option>
                                    <option value="16:00:00">4:00 PM</option>
                                    <option value="16:30:00">4:30 PM</option>
                                    <option value="17:00:00">5:00 PM</option>
                                </select>
                                <div class="invalid-feedback">Please select a valid time.</div>
                            </div>
                        </div>
                    </div>

                    <!-- Reason -->
                    <div class="mb-3">
                        <label for="reason" class="form-label">Reason for Appointment *</label>
                        <select class="form-select" id="reason_type" name="reason_type" required>
                            <option value="">Select Reason Type</option>
                            <option value="Water Quality Testing">Water Quality Testing</option>
                            <option value="Sanitation Inspection">Sanitation Inspection</option>
                            <option value="Service Request">Service Request</option>
                            <option value="Complaint Resolution">Complaint Resolution</option>
                            <option value="General Consultation">General Consultation</option>
                            <option value="Follow-up Visit">Follow-up Visit</option>
                            <option value="Emergency Response">Emergency Response</option>
                            <option value="Other">Other</option>
                        </select>
                        <div class="invalid-feedback">Please select a reason type.</div>
                    </div>

                    <div class="mb-3">
                        <label for="reason" class="form-label">Detailed Description *</label>
                        <textarea class="form-control" id="reason" name="reason" rows="3" required placeholder="Please provide a detailed description of the appointment purpose..."></textarea>
                        <div class="invalid-feedback">Please provide a detailed description.</div>
                    </div>

                    <!-- Notes -->
                    <div class="mb-3">
                        <label for="notes" class="form-label">Additional Notes</label>
                        <textarea class="form-control" id="notes" name="notes" rows="2" placeholder="Any special instructions, accessibility needs, or additional information..."></textarea>
                    </div>

                    <!-- Hidden default status -->
                    <input type="hidden" name="status" value="pending">
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-1"></i>Cancel
                </button>
                <button type="submit" form="newAppointmentForm" class="btn btn-primary">
                    <i class="bi bi-calendar-check me-1"></i>Schedule Appointment
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Approve Appointment Modal -->
<div class="modal fade" id="approveAppointmentModal" tabindex="-1" aria-labelledby="approveAppointmentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="approveAppointmentModalLabel"><i class="bi bi-check-circle me-2"></i> Approve Appointment</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <input type="hidden" name="appointment_action" value="approve">
                    <input type="hidden" name="appointment_id" id="approveAppointmentId">
                    
                    <div class="alert alert-success">
                        <i class="bi bi-info-circle me-2"></i>
                        <strong>Confirm Approval:</strong> Are you sure you want to approve this appointment?
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="fw-bold text-primary">Appointment Details</h6>
                            <div id="approveAppointmentDetails">
                                <!-- Details will be populated by JavaScript -->
                            </div>
                        </div>
                                                 <div class="col-md-6">
                             <h6 class="fw-bold text-primary">Approval Notes (Optional)</h6>
                             <div class="mb-3">
                                 <label for="approval_notes" class="form-label">Approval Notes</label>
                                 <textarea class="form-control" id="approval_notes" name="approval_notes" rows="3" 
                                     placeholder="Any special instructions or notes for the client..."></textarea>
                             </div>
                         </div>
                    </div>
                    
                                         <div class="alert alert-info">
                         <i class="bi bi-info-circle me-2"></i>
                         <strong>What happens next:</strong>
                         <ul class="mb-0 mt-2">
                             <li>Appointment status will change to "Confirmed"</li>
                             <li>Client will receive a notification</li>
                         </ul>
                     </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Approve Appointment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reject Appointment Modal -->
<div class="modal fade" id="rejectAppointmentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="bi bi-x-circle me-2"></i>Reject Appointment</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <input type="hidden" name="appointment_action" value="reject">
                    <input type="hidden" name="appointment_id" id="rejectAppointmentId">
                    <input type="hidden" name="active_tab" value="appointments">
                    
                    <div id="rejectAppointmentDetails" class="mb-3"></div>
                    
                    <div class="mb-3">
                        <label for="rejection_reason" class="form-label">Reason for Rejection *</label>
                        <textarea class="form-control" id="rejection_reason" name="rejection_reason" rows="3" 
                                  placeholder="Please provide a reason for rejecting this appointment..." required></textarea>
                    </div>
                    
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle me-2"></i>
                        This action cannot be undone. The client will be notified of the rejection.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Reject Appointment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reschedule Appointment Modal -->
<div class="modal fade" id="rescheduleAppointmentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title"><i class="bi bi-calendar-week me-2"></i>Reschedule Appointment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <input type="hidden" name="appointment_action" value="reschedule">
                    <input type="hidden" name="appointment_id" id="rescheduleAppointmentId">
                    <input type="hidden" name="active_tab" value="appointments">
                    
                    <div id="rescheduleAppointmentDetails" class="mb-3"></div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="reschedule_date" class="form-label">New Date *</label>
                            <input type="date" class="form-control" id="reschedule_date" name="reschedule_date" 
                                   min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="reschedule_time" class="form-label">New Time *</label>
                            <select class="form-select" id="reschedule_time" name="reschedule_time" required>
                                <option value="">Select Time</option>
                                <option value="08:00:00">8:00 AM</option>
                                <option value="08:30:00">8:30 AM</option>
                                <option value="09:00:00">9:00 AM</option>
                                <option value="09:30:00">9:30 AM</option>
                                <option value="10:00:00">10:00 AM</option>
                                <option value="10:30:00">10:30 AM</option>
                                <option value="11:00:00">11:00 AM</option>
                                <option value="11:30:00">11:30 AM</option>
                                <option value="13:00:00">1:00 PM</option>
                                <option value="13:30:00">1:30 PM</option>
                                <option value="14:00:00">2:00 PM</option>
                                <option value="14:30:00">2:30 PM</option>
                                <option value="15:00:00">3:00 PM</option>
                                <option value="15:30:00">3:30 PM</option>
                                <option value="16:00:00">4:00 PM</option>
                                <option value="16:30:00">4:30 PM</option>
                                <option value="17:00:00">5:00 PM</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="reschedule_reason" class="form-label">Reason for Rescheduling (Optional)</label>
                        <textarea class="form-control" id="reschedule_reason" name="reschedule_reason" rows="2" 
                                  placeholder="Please provide a reason for rescheduling this appointment..."></textarea>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        Office hours: Monday to Friday, 7:30 AM – 5:00 PM
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">Reschedule Appointment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Appointment Details Modal -->
<div class="modal fade" id="viewAppointmentModal" tabindex="-1" aria-labelledby="viewAppointmentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="viewAppointmentModalLabel"><i class="bi bi-eye me-2"></i> Appointment Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="appointmentDetailsContent">
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="fw-bold text-primary">Client Information</h6>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Name:</strong></td>
                                <td id="clientName"></td>
                            </tr>
                            <tr>
                                <td><strong>Email:</strong></td>
                                <td id="clientEmail"></td>
                            </tr>
                            <tr>
                                <td><strong>Phone:</strong></td>
                                <td id="clientPhone"></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h6 class="fw-bold text-primary">Appointment Details</h6>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Date:</strong></td>
                                <td id="appointmentDate"></td>
                            </tr>
                            <tr>
                                <td><strong>Time:</strong></td>
                                <td id="appointmentTime"></td>
                            </tr>
                            <tr>
                                <td><strong>Barangay:</strong></td>
                                <td id="appointmentBarangay"></td>
                            </tr>
                            <tr>
                                <td><strong>Status:</strong></td>
                                <td id="appointmentStatus"></td>
                            </tr>
                        </table>
                    </div>
                </div>
                <div class="row mt-3">
                    <div class="col-12">
                        <h6 class="fw-bold text-primary">Purpose/Reason</h6>
                        <div class="border rounded p-3 bg-light" id="appointmentReason"></div>
                    </div>
                </div>
                <div class="row mt-3" id="adminFeedback" style="display: none;">
                    <div class="col-12">
                        <h6 class="fw-bold text-info"><i class="bi bi-megaphone me-2"></i>Admin Feedback</h6>
                        <div class="alert alert-info" id="adminFeedbackContent"></div>
                    </div>
                </div>
                <div class="row mt-3" id="cancellationInfo" style="display: none;">
                    <div class="col-12">
                        <h6 class="fw-bold text-danger"><i class="bi bi-x-circle me-2"></i>Cancellation Details</h6>
                        <div class="alert alert-danger" id="cancellationInfoContent"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
// Enhanced Appointment Modal JavaScript
document.addEventListener('DOMContentLoaded', function() {
    // Form validation
    const newAppointmentForm = document.getElementById('newAppointmentForm');
    if (newAppointmentForm) {
        // Add form validation
        newAppointmentForm.addEventListener('submit', function(e) {
            if (!newAppointmentForm.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            newAppointmentForm.classList.add('was-validated');
        });

        // Real-time validation
        const requiredFields = newAppointmentForm.querySelectorAll('[required]');
        requiredFields.forEach(field => {
            field.addEventListener('blur', function() {
                if (this.checkValidity()) {
                    this.classList.remove('is-invalid');
                    this.classList.add('is-valid');
                } else {
                    this.classList.remove('is-valid');
                    this.classList.add('is-invalid');
                }
            });
        });

        // Date validation
        const dateField = document.getElementById('scheduled_date');
        if (dateField) {
            dateField.addEventListener('change', function() {
                const selectedDate = new Date(this.value);
                const today = new Date();
                const maxDate = new Date();
                maxDate.setMonth(maxDate.getMonth() + 3);

                if (selectedDate < today) {
                    this.setCustomValidity('Please select a future date');
                    this.classList.add('is-invalid');
                } else if (selectedDate > maxDate) {
                    this.setCustomValidity('Appointments can only be scheduled up to 3 months in advance');
                    this.classList.add('is-invalid');
                } else {
                    this.setCustomValidity('');
                    this.classList.remove('is-invalid');
                    this.classList.add('is-valid');
                }
            });
        }

        // Time validation based on office hours
        const timeField = document.getElementById('scheduled_time');
        if (timeField) {
            timeField.addEventListener('change', function() {
                const selectedTime = this.value;
                if (selectedTime) {
                    const time = new Date('2000-01-01 ' + selectedTime);
                    const startTime = new Date('2000-01-01 07:30:00');
                    const endTime = new Date('2000-01-01 17:00:00');

                    if (time < startTime || time > endTime) {
                        this.setCustomValidity('Please select a time during office hours (7:30 AM - 5:00 PM)');
                        this.classList.add('is-invalid');
                    } else {
                        this.setCustomValidity('');
                        this.classList.remove('is-invalid');
                        this.classList.add('is-valid');
                    }
                }
            });
        }

        // Client selection enhancement
        const clientSelect = document.getElementById('client_id');
        if (clientSelect) {
            clientSelect.addEventListener('change', function() {
                const selectedOption = this.options[this.selectedIndex];
                if (selectedOption.value) {
                    this.classList.remove('is-invalid');
                    this.classList.add('is-valid');
                } else {
                    this.classList.remove('is-valid');
                    this.classList.add('is-invalid');
                }
            });
        }

        // Location selection enhancement
        const locationSelect = document.getElementById('location_id');
        if (locationSelect) {
            locationSelect.addEventListener('change', function() {
                const selectedOption = this.options[this.selectedIndex];
                if (selectedOption.value) {
                    this.classList.remove('is-invalid');
                    this.classList.add('is-valid');
                } else {
                    this.classList.remove('is-valid');
                    this.classList.add('is-invalid');
                }
            });
        }

        // Reason type and description validation
        const reasonTypeSelect = document.getElementById('reason_type');
        const reasonTextarea = document.getElementById('reason');
        
        if (reasonTypeSelect && reasonTextarea) {
            reasonTypeSelect.addEventListener('change', function() {
                if (this.value) {
                    this.classList.remove('is-invalid');
                    this.classList.add('is-valid');
                } else {
                    this.classList.remove('is-valid');
                    this.classList.add('is-invalid');
                }
            });

            reasonTextarea.addEventListener('input', function() {
                if (this.value.trim().length >= 10) {
                    this.classList.remove('is-invalid');
                    this.classList.add('is-valid');
                } else {
                    this.classList.remove('is-valid');
                    this.classList.add('is-invalid');
                }
            });
        }
    }

    // Modal enhancement - show loading state on submit
    const appointmentModals = document.querySelectorAll('[id$="AppointmentModal"]');
    appointmentModals.forEach(modal => {
        modal.addEventListener('show.bs.modal', function() {
            // Reset form validation
            const form = this.querySelector('form');
            if (form) {
                form.classList.remove('was-validated');
                const fields = form.querySelectorAll('.is-valid, .is-invalid');
                fields.forEach(field => {
                    field.classList.remove('is-valid', 'is-invalid');
                });
            }
        });
    });
});
</script>
