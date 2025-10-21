<?php
// Water Test Modals
?>

<!-- New Water Test Modal -->
<div class="modal fade" id="newWaterTestModal" tabindex="-1" aria-labelledby="newWaterTestModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="newWaterTestModalLabel"><i class="bi bi-droplet me-2"></i> Request Water Test</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="newWaterTestForm" action="add_water_test.php" method="POST">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="client_id" class="form-label">Client *</label>
                                <select class="form-select" id="client_id" name="client_id" required>
                                    <option value="">Select Client</option>
                                    <?php
                                    $clients = mysqli_query($conn, "SELECT client_id, name FROM clients WHERE status = 'active' ORDER BY name");
                                    while ($client = mysqli_fetch_assoc($clients)) {
                                        echo "<option value='{$client['client_id']}'>{$client['name']}</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                        </div>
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
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="test_type" class="form-label">Test Type *</label>
                                <select class="form-select" id="test_type" name="test_type" required>
                                    <option value="basic">Basic Water Quality</option>
                                    <option value="comprehensive">Comprehensive Analysis</option>
                                    <option value="bacterial">Bacterial Testing</option>
                                    <option value="chemical">Chemical Contaminants</option>
                                    <option value="heavy_metals">Heavy Metals</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="preferred_date" class="form-label">Preferred Test Date</label>
                                <input type="date" class="form-control" id="preferred_date" name="preferred_date" min="<?= date('Y-m-d') ?>">
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="water_source" class="form-label">Water Source *</label>
                        <select class="form-select" id="water_source" name="water_source" required>
                            <option value="">Select Water Source</option>
                            <option value="tap">Tap Water</option>
                            <option value="well">Well Water</option>
                            <option value="spring">Spring Water</option>
                            <option value="bottled">Bottled Water</option>
                            <option value="filtered">Filtered Water</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="concerns" class="form-label">Specific Concerns or Symptoms</label>
                        <textarea class="form-control" id="concerns" name="concerns" rows="3" placeholder="Describe any water quality issues, unusual tastes, odors, or health concerns"></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="notes" class="form-label">Additional Notes</label>
                        <textarea class="form-control" id="notes" name="notes" rows="2" placeholder="Any additional information about the water sample"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" form="newWaterTestForm" class="btn btn-primary">Submit Request</button>
            </div>
        </div>
    </div>
</div>

<!-- View Water Test Modal -->
<div class="modal fade" id="viewWaterTestModal" tabindex="-1" aria-labelledby="viewWaterTestModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="viewWaterTestModalLabel"><i class="bi bi-droplet me-2"></i> Water Test Details</h5>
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

<!-- Update Water Test Modal -->
<div class="modal fade" id="updateWaterTestModal" tabindex="-1" aria-labelledby="updateWaterTestModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="updateWaterTestModalLabel"><i class="bi bi-pencil me-2"></i> Update Water Test</h5>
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
        </div>
    </div>
</div>