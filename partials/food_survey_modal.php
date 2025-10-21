<div class="modal fade" id="foodEstablishmentModal" tabindex="-1" aria-labelledby="foodEstablishmentModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="foodEstablishmentModalLabel">Food Establishment Survey</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <div class="mb-3">
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="toggleFoodSurveyListBtn">
                        View Existing Food Surveys
                    </button>
                    <div class="mb-3">
                </div>

                </div>
                <div class="row g-4">

                    <!-- Left Column: Add/Edit Food Survey Form -->
                    <div class="col-lg-12" id="foodSurveyFormColumn">
                        <h5 id="foodFormTitle">Add New Food Survey Entry</h5>
                        <form id="foodEstablishmentForm">
                            <div class="row g-3">
                                <!-- Establishment Info -->
                                <div class="col-md-6">
                                    <label for="food_establishment_name" class="form-label">Establishment Name</label>
                                    <input type="text" class="form-control form-control-sm"
                                        id="food_establishment_name" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="food_address" class="form-label">Establishment Address</label>
                                    <input type="text" class="form-control form-control-sm" id="food_address">
                                </div>
                                <div class="col-md-6">
                                    <label for="food_owner_manager" class="form-label">Owner/Manager</label>
                                    <input type="text" class="form-control form-control-sm"
                                        id="food_owner_manager">
                                </div>
                                <div class="col-md-6">
                                    <label for="food_permit_no" class="form-label">Sanitary Permit #</label>
                                    <input type="text" class="form-control form-control-sm" id="food_permit_no">
                                </div>
                                <div class="col-md-6">
                                    <label for="food_num_personnel" class="form-label">No. of Personnel</label>
                                    <input type="number" class="form-control form-control-sm"
                                        id="food_num_personnel" min="0" placeholder="Count">
                                </div>
                                <div class="col-md-6">
                                    <label for="food_health_cert" class="form-label">With Health Cert</label>
                                    <input type="number" class="form-control form-control-sm"
                                        id="food_health_cert" min="0" placeholder="Count">
                                </div>

                                <!-- Inspection Details -->
                                <div class="col-md-12 mt-3">
                                    <label class="form-label fw-bold">Inspection Details</label>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label for="food_received_by" class="form-label">Received By (Owner/Operator/Mgr)</label>
                                            <input type="text" class="form-control form-control-sm" id="food_received_by">
                                        </div>
                                        <div class="col-md-6">
                                            <label for="food_inspected_by" class="form-label">Inspected By (Fieldworker)</label>
                                            <input type="text" class="form-control form-control-sm" id="food_inspected_by" readonly>
                                        </div>
                             
                                         <div class="col-md-6"> <!-- Keep Dates -->
                                            <label for="food_start_date" class="form-label">Inspection Start Date</label>
                                            <input type="date" class="form-control form-control-sm" id="food_start_date">
                                        </div>
                                        <div class="col-md-6">
                                            <label for="food_end_date" class="form-label">Inspection End Date</label>
                                            <input type="date" class="form-control form-control-sm" id="food_end_date">
                                        </div>
                                        <div class="col-md-12">
                                            <label for="food_details" class="form-label">Details/Remarks</label>
                                            <textarea class="form-control form-control-sm" id="food_details" rows="2"></textarea>
                                        </div>

                                        <!-- CHECKLIST SECTION WITHIN THE FORM -->
                                        <div class="col-md-12 mt-4 border-top pt-3">
                                            <h6>Compliance Checklist</h6>
                                            <div class="table-responsive" style="max-height: 300px; overflow-y: auto;"> <!-- Added scroll -->
                                                <table class="table table-bordered table-sm">
                                                    <thead class="table-light sticky-top">
                                                        <tr>
                                                            <th style="min-width: 200px;">Item</th>
                                                            <th style="width: 80px;">Demerits (X)</th>
                                                            <th>Corrective Measures Required</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody id="formChecklistBody">
                                                        <!-- Populated by JS -->
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                        <!-- END OF CHECKLIST SECTION -->

                                    </div>
                                </div>
                                <!-- Marker Location Address -->
                                <div class="col-md-12 mt-3">
                                    <label for="food_marker_address" class="form-label">Marker Location Address</label>
                                    <input type="text" class="form-control form-control-sm" id="food_marker_address" readonly>
                                </div>
                            </div> <!-- End main form row -->

                            <input type="hidden" id="food_marker_id" name="marker_id" /> <!-- Use name attribute -->
                            <input type="hidden" id="food_editIndex" value="-1">

                            <div class="mt-4">
                                <button type="submit" class="btn btn-primary" id="saveFoodSurveyBtn">Add Food Entry</button>
                                <button type="button" class="btn btn-secondary" id="cancelFoodEditBtn" style="display: none;">Cancel Edit</button>
                            </div>
                        </form>
                    </div> <!-- End Form Column -->


                    <!-- Right Column: Existing Food Surveys Table -->
                    <div class="col-lg-6 d-none" id="foodSurveyListColumn">
                        <div id="foodSurveyListColumnContent">
                            <h5>Existing Food Survey Entries</h5>
                            <div class="table-responsive" style="max-height: 70vh; overflow-y: auto;"> <!-- Increased height -->
                                <table class="table table-striped table-bordered table-sm" id="existingFoodSurveysTable">
                                    <thead class="table-light sticky-top">
                                        <tr>
                                            <th>Establishment</th>
                                            <th>Address</th>
                                            <th>Owner/Manager</th>
                                            <th>Permit #</th>
                                            <th># Personnel</th>
                                            <th># Health Cert</th>
                                            <th>Status</th>
                                            <th>Start Date</th>
                                            <th>End Date</th>
                                            <th>Received By</th>
                                            <th>Details</th>
                                            <th style="min-width: 120px;">Actions</th> <!-- Adjusted width -->
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <!-- Rows populated by JS -->
                                    </tbody>
                                </table>
                            </div>
                            <div id="noFoodSurveysMessage" class="text-muted mt-3" style="display: none;">
                                No existing food survey entries found for this location.
                            </div>
                        </div>
                    </div> <!-- End List Column -->

                </div> <!-- End Main Row g-4 -->
            </div> <!-- End modal-body -->

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div> <!-- End modal-content -->
    </div> <!-- End modal-dialog -->
</div> <!-- End modal -->

<script>

</script>
