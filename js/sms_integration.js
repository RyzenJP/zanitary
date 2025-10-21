/**
 * SMS Integration JavaScript Functions
 * Use these functions in your existing appointment management interface
 */

/**
 * Send SMS notification for appointment action
 * @param {number} appointmentId - The appointment ID
 * @param {string} action - The action (approve, reject, reschedule)
 * @param {object} options - Additional options
 * @returns {Promise} Promise that resolves with the result
 */
async function sendAppointmentSMS(appointmentId, action, options = {}) {
    try {
        const formData = new FormData();
        formData.append('appointment_id', appointmentId);
        formData.append('action', action);
        
        // Add additional options based on action
        if (action === 'reject' && options.reason) {
            formData.append('reason', options.reason);
        }
        
        if (action === 'reschedule') {
            if (!options.new_date || !options.new_time) {
                throw new Error('New date and time are required for rescheduling');
            }
            formData.append('new_date', options.new_date);
            formData.append('new_time', options.new_time);
        }
        
        const response = await fetch('api/update_appointment_status.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            // Show success message
            showSMSResult('success', `Appointment ${action}d successfully! SMS sent: ${result.sms_sent ? 'Yes' : 'No'}`);
            return result;
        } else {
            throw new Error(result.message);
        }
        
    } catch (error) {
        // Show error message
        showSMSResult('error', `SMS failed: ${error.message}`);
        throw error;
    }
}

/**
 * Show SMS result message to user
 * @param {string} type - success or error
 * @param {string} message - The message to show
 */
function showSMSResult(type, message) {
    // Create alert element
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type === 'success' ? 'success' : 'danger'} alert-dismissible fade show`;
    alertDiv.innerHTML = `
        <i class="bi bi-${type === 'success' ? 'check-circle' : 'exclamation-triangle'}"></i>
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    // Insert at the top of the page
    const container = document.querySelector('.container') || document.body;
    container.insertBefore(alertDiv, container.firstChild);
    
    // Auto-dismiss after 5 seconds
    setTimeout(() => {
        if (alertDiv.parentNode) {
            alertDiv.remove();
        }
    }, 5000);
}

/**
 * Approve appointment with SMS notification
 * @param {number} appointmentId - The appointment ID
 */
async function approveAppointment(appointmentId) {
    try {
        await sendAppointmentSMS(appointmentId, 'approve');
    } catch (error) {
        console.error('Error approving appointment:', error);
    }
}

/**
 * Reject appointment with SMS notification
 * @param {number} appointmentId - The appointment ID
 * @param {string} reason - The rejection reason
 */
async function rejectAppointment(appointmentId, reason = '') {
    try {
        await sendAppointmentSMS(appointmentId, 'reject', { reason });
    } catch (error) {
        console.error('Error rejecting appointment:', error);
    }
}

/**
 * Reschedule appointment with SMS notification
 * @param {number} appointmentId - The appointment ID
 * @param {string} newDate - The new appointment date (YYYY-MM-DD)
 * @param {string} newTime - The new appointment time (HH:MM:SS)
 */
async function rescheduleAppointment(appointmentId, newDate, newTime) {
    try {
        await sendAppointmentSMS(appointmentId, 'reschedule', { new_date: newDate, new_time: newTime });
    } catch (error) {
        console.error('Error rescheduling appointment:', error);
    }
}

/**
 * Example usage in your existing appointment management interface:
 * 
 * // Approve appointment
 * <button onclick="approveAppointment(123)">Approve</button>
 * 
 * // Reject appointment
 * <button onclick="rejectAppointment(123, 'No available slots')">Reject</button>
 * 
 * // Reschedule appointment
 * <button onclick="rescheduleAppointment(123, '2025-01-15', '14:00:00')">Reschedule</button>
 * 
 * // Or use the generic function
 * <button onclick="sendAppointmentSMS(123, 'approve')">Approve with SMS</button>
 */
