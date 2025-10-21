<!-- Request Service Modal -->
<div class="modal fade" id="requestModal" tabindex="-1" aria-labelledby="requestModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="requestModalLabel"><i class="bi bi-plus-circle"></i> Request Water Quality Service</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="POST" enctype="multipart/form-data">
        <div class="modal-body">
          <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
          <input type="hidden" name="action" value="submit_service_request">

          <div class="row">
            <div class="col-md-6 mb-3">
              <label for="service_type" class="form-label">Service Type *</label>
              <select class="form-select" id="service_type" name="service_type" required>
                <option value="">Select Service Type</option>
                <option value="Water Testing">Water Quality Testing</option>
                <option value="Contaminant Removal">Contaminant Removal</option>
                <option value="Filtration System">Filtration System Service</option>
                <option value="Emergency Response">Emergency Water Issue</option>
                <option value="Consultation">Water Safety Consultation</option>
              </select>
            </div>
            <div class="col-md-6 mb-3">
              <label for="location_id" class="form-label">Location *</label>
              <select class="form-select" id="location_id" name="location_id" required>
                <option value="">Select Location</option>
                <?php foreach ($locations as $location): ?>
                  <option value="<?= $location['location_id'] ?>"><?= htmlspecialchars($location['location_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="mb-3">
            <label for="description" class="form-label">Description *</label>
            <textarea class="form-control" id="description" name="description" rows="3"
              placeholder="Please describe the service you need and any water quality issues you're experiencing..." required></textarea>
          </div>

          <div class="row">
            <div class="col-md-6 mb-3">
              <label for="preferred_date" class="form-label">Preferred Date</label>
              <input type="date" class="form-control" id="preferred_date" name="preferred_date"
                min="<?= date('Y-m-d') ?>">
            </div>
            <div class="col-md-6 mb-3">
              <label for="preferred_time" class="form-label">Preferred Time</label>
              <select class="form-select" id="preferred_time" name="preferred_time">
                <option value="">Any Time</option>
                <option value="Morning (8AM-12PM)">Morning (8AM-12PM)</option>
                <option value="Afternoon (12PM-5PM)">Afternoon (12PM-5PM)</option>
                <option value="Evening (5PM-8PM)">Evening (5PM-8PM)</option>
              </select>
            </div>
          </div>

          <div class="row">
            <div class="col-md-6 mb-3">
              <label for="urgency_level" class="form-label">Urgency Level</label>
              <select class="form-select" id="urgency_level" name="urgency_level">
                <option value="low">Low - Routine check</option>
                <option value="medium" selected>Medium - Should be addressed soon</option>
                <option value="high">High - Affecting water usage</option>
                <option value="emergency">Emergency - Immediate health risk</option>
              </select>
            </div>
            <div class="col-md-6 mb-3">
              <label for="contact_number" class="form-label">Contact Number *</label>
              <input type="tel" class="form-control" id="contact_number" name="contact_number"
                value="<?= htmlspecialchars($clientProfile['phone'] ?? '') ?>" required>
            </div>
          </div>

          <div class="mb-3">
            <label for="symptoms" class="form-label">Health Symptoms (if any)</label>
            <textarea class="form-control" id="symptoms" name="symptoms" rows="2"
              placeholder="Describe any health symptoms you or your family may be experiencing that could be related to water quality..."></textarea>
            <div class="form-text">This information helps us prioritize health-related concerns</div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Submit Request</button>
        </div>
      </form>
    </div>
  </div>
</div>