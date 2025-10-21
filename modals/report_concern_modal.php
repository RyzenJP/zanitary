<!-- Report Concern Modal -->
<div class="modal fade" id="concernModal" tabindex="-1" aria-labelledby="concernModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="concernModalLabel"><i class="bi bi-exclamation-triangle"></i> Report Water Quality Concern</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="POST" enctype="multipart/form-data">
        <div class="modal-body">
          <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
          <input type="hidden" name="action" value="report_concern">

          <div class="row">
            <div class="col-md-6 mb-3">
              <label for="concern_type" class="form-label">Concern Type *</label>
              <select class="form-select" id="concern_type" name="concern_type" required>
                <option value="">Select Concern Type</option>
                <option value="Water Health Risk">Water Health Risk</option>
                <option value="Water Contamination">Water Contamination</option>
                <option value="Water Taste Odor">Unusual Taste or Odor</option>
                <option value="Water Discoloration">Water Discoloration</option>
                <option value="Water Quality Degradation">Water Quality Degradation</option>
                <option value="Water Safety Concern">Water Safety Concern</option>
                <option value="Other Health Related">Other Health Related Concern</option>
              </select>
            </div>
            <div class="col-md-6 mb-3">
              <label for="concern_location_id" class="form-label">Location *</label>
              <select class="form-select" id="concern_location_id" name="location_id" required>
                <option value="">Select Location</option>
                <?php foreach ($locations as $location): ?>
                  <option value="<?= $location['location_id'] ?>"><?= htmlspecialchars($location['location_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="mb-3">
            <label for="concern_description" class="form-label">Description *</label>
            <textarea class="form-control" id="concern_description" name="description" rows="3"
              placeholder="Please describe your concern in detail, including when you first noticed the issue and how it has affected your water usage..." required></textarea>
          </div>

          <div class="row">
            <div class="col-md-6 mb-3">
              <label for="urgency" class="form-label">Urgency Level *</label>
              <select class="form-select" id="urgency" name="urgency" required>
                <option value="low">Low - Minor concern</option>
                <option value="medium" selected>Medium - Should be addressed soon</option>
                <option value="high">High - Affecting water usage</option>
                <option value="emergency">Emergency - Potential health risk</option>
              </select>
            </div>
            <div class="col-md-6 mb-3">
              <label for="concern_contact_number" class="form-label">Contact Number *</label>
              <input type="tel" class="form-control" id="concern_contact_number" name="contact_number"
                value="<?= htmlspecialchars($clientProfile['phone'] ?? '') ?>" required>
            </div>
          </div>

          <div class="mb-3">
            <label for="health_impact" class="form-label">Health Impact</label>
            <select class="form-select" id="health_impact" name="health_impact">
              <option value="">Select if applicable</option>
              <option value="none">No health impact</option>
              <option value="minor">Minor symptoms</option>
              <option value="moderate">Moderate symptoms</option>
              <option value="severe">Severe symptoms</option>
            </select>
            <div class="form-text">Please seek medical attention if experiencing severe symptoms</div>
          </div>

          <div class="mb-3">
            <label for="photo" class="form-label">Upload Photo (Optional)</label>
            <input type="file" class="form-control" id="photo" name="photo" accept="image/*">
            <div class="form-text">Upload a photo to help us understand the concern better (e.g., discolored water, sediment, etc.)</div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Report Concern</button>
        </div>
      </form>
    </div>
  </div>
</div>