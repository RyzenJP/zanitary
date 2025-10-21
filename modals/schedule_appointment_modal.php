<!-- Schedule Appointment Modal -->
<div class="modal fade" id="scheduleAppointmentModal" tabindex="-1" aria-labelledby="scheduleAppointmentModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="scheduleAppointmentModalLabel"><i class="bi bi-calendar-plus"></i> Schedule Water Quality Appointment</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="POST">
        <div class="modal-body">
          <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
          <input type="hidden" name="action" value="schedule_appointment">

          <div class="row">
            <div class="col-md-6 mb-3">
              <label for="appointment_date" class="form-label">Date *</label>
              <input type="date" class="form-control" id="appointment_date" name="appointment_date"
                min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
            </div>
            <div class="col-md-6 mb-3">
              <label for="appointment_time" class="form-label">Time *</label>
              <select class="form-select" id="appointment_time" name="appointment_time" required>
                <option value="">Select Time</option>
                <option value="09:00:00">9:00 AM</option>
                <option value="10:00:00">10:00 AM</option>
                <option value="11:00:00">11:00 AM</option>
                <option value="13:00:00">1:00 PM</option>
                <option value="14:00:00">2:00 PM</option>
                <option value="15:00:00">3:00 PM</option>
                <option value="16:00:00">4:00 PM</option>
              </select>
            </div>
          </div>

          <div class="mb-3">
            <label for="appointment_location_id" class="form-label">Location *</label>
            <select class="form-select" id="appointment_location_id" name="location_id" required>
              <option value="">Select Location</option>
              <?php foreach ($locations as $location): ?>
                <option value="<?= $location['location_id'] ?>"><?= htmlspecialchars($location['location_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-3">
            <label for="service_type" class="form-label">Service Type *</label>
            <select class="form-select" id="service_type" name="service_type" required>
              <option value="">Select Service Type</option>
              <option value="Water Quality Testing">Water Quality Testing</option>
              <option value="Safety Inspection">Safety Inspection</option>
              <option value="Contaminant Analysis">Contaminant Analysis</option>
              <option value="Treatment System Check">Treatment System Check</option>
            </select>
          </div>

          <div class="mb-3">
            <label for="reason" class="form-label">Reason for Appointment *</label>
            <textarea class="form-control" id="reason" name="reason" rows="3"
              placeholder="Please describe the purpose of your appointment, including any specific concerns about your water quality..." required></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Schedule Appointment</button>
        </div>
      </form>
    </div>
  </div>
</div>