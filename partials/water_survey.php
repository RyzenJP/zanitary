<!-- Water Sanitation Modal -->
<div class="modal fade" id="sanitationModal" tabindex="-1" aria-labelledby="sanitationModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="sanitationModalLabel">Water Supply & Sanitation Survey</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body">
        <!-- Location Information Display -->
        <div class="alert alert-info mb-3" id="locationInfoAlert" style="display: none;">
          <div class="row align-items-center">
            <div class="col-md-8">
              <h6 class="mb-1"><i class="bi bi-geo-alt-fill me-2"></i>Survey Location</h6>
              <p class="mb-0" id="surveyLocationText">Location information will be loaded...</p>
            </div>
            <div class="col-md-4 text-end">
              <span class="badge bg-primary" id="locationStatusBadge">Ready</span>
            </div>
          </div>
        </div>
        
        <div class="mb-3">
            <button type="button" class="btn btn-outline-secondary btn-sm" id="toggleSurveyListBtn">
                View Existing Surveys
            </button>
        </div>
        <div class="row g-4">

          <!-- Left Column: Add/Edit Survey Form -->
          <div class="col-lg-12" id="surveyFormColumn">  <!-- Start full width -->
            <h5 id="formTitle">Add New Survey Entry</h5>
            <form id="waterSanitationForm">
              <div class="row g-3">
                  <!-- Personal Info -->
                  <div class="col-md-4">
                    <label for="purok_name" class="form-label">Purok Name</label>
                    <input type="text" class="form-control form-control-sm" id="purok_name">
                  </div>
                  <div class="col-md-4">
                    <label for="first_name" class="form-label">First Name</label>
                    <input type="text" class="form-control form-control-sm" id="first_name">
                  </div>
                  <div class="col-md-4">
                    <label for="last_name" class="form-label">Last Name</label>
                    <input type="text" class="form-control form-control-sm" id="last_name">
                  </div>

                  <!-- Water Source Group -->
                  <div class="col-md-12 mt-3">
                    <label class="form-label fw-bold">Water Source</label>
                     <div class="row">
                        <div class="col-md-4">
                           <label for="level1_point_source" class="form-label">Level 1</label>
                           <input type="number" class="form-control form-control-sm" id="level1_point_source" min="0" step="1" placeholder="Count">
                        </div>
                         <div class="col-md-4">
                           <label for="level2_communal_faucet" class="form-label">Level 2</label>
                           <input type="number" class="form-control form-control-sm" id="level2_communal_faucet" min="0" step="1" placeholder="Count">
                         </div>
                         <div class="col-md-4">
                           <label for="level3_individual_connection" class="form-label">Level 3</label>
                           <input type="number" class="form-control form-control-sm" id="level3_individual_connection" min="0" step="1" placeholder="Count">
                         </div>
                     </div>
                  </div>
                  <div class="col-md-12">
                    <label for="others_specify" class="form-label">Others (Specify)</label>
                    <input type="text" class="form-control form-control-sm" id="others_specify">
                  </div>

                   <!-- Additional Water Fields Group - CHANGED TO NUMBER INPUTS -->
                  <div class="col-md-12 mt-3">
                    <label class="form-label fw-bold">Water Access Details</label>
                     <div class="row">
                        <div class="col-md-4">
                            <label for="has_access_basic_water" class="form-label">Has Basic Access? (Number)</label>
                             <input type="number" class="form-control form-control-sm" id="has_access_basic_water" min="0" placeholder="Value">
                        </div>
                        <div class="col-md-4">
                            <label for="within_premises" class="form-label">Within Premises? (Number)</label>
                            <input type="number" class="form-control form-control-sm" id="within_premises" min="0" placeholder="Value">
                        </div>
                        <div class="col-md-4">
                            <label for="available_24_7" class="form-label">Available 24/7? (Number)</label>
                            <input type="number" class="form-control form-control-sm" id="available_24_7" min="0" placeholder="Value">
                        </div>
                     </div>
                  </div>

                 <!-- Test and Validation Group - CHANGED SOME TO NUMBER INPUTS -->
                  <div class="col-md-12 mt-3">
                    <label class="form-label fw-bold">Testing & Validation</label>
                     <div class="row">
                         <div class="col-md-6">
                            <label for="validation_date" class="form-label">Validation Date</label>
                            <input type="date" class="form-control form-control-sm" id="validation_date">
                        </div>
                        <div class="col-md-6">
                            <label for="test_date" class="form-label">Test Date</label>
                            <input type="date" class="form-control form-control-sm" id="test_date">
                        </div>
                         <div class="col-md-6">
                            <label for="e_coli_result" class="form-label">E. Coli Result (Number)</label>
                            <input type="number" class="form-control form-control-sm" id="e_coli_result" step="any" placeholder="Value">
                        </div>
                         <div class="col-md-6">
                            <label for="test_result" class="form-label">Overall Test Result (Number)</label>
                             <input type="number" class="form-control form-control-sm" id="test_result" step="any" placeholder="Value">
                        </div>
                        <div class="col-md-12">
                            <label for="safely_managed_service" class="form-label">Safely Managed Service? (Number)</label>
                             <input type="number" class="form-control form-control-sm" id="safely_managed_service" min="0" placeholder="Value">
                        </div>
                     </div>
                  </div>

                  <!-- Sanitation Facilities Group -->
                  <div class="col-md-12 mt-3">
                    <label class="form-label fw-bold">Sanitation Facilities</label>
                     <div class="row">
                        <div class="col-md-4">
                            <label for="flush_septic_tank" class="form-label">Flush/Septic</label>
                            <input type="number" class="form-control form-control-sm" id="flush_septic_tank" min="0" step="1" placeholder="Count">
                        </div>
                        <div class="col-md-4">
                           <label for="septic_sewerage_connected" class="form-label">Septic/Sewer</label>
                           <input type="number" class="form-control form-control-sm" id="septic_sewerage_connected" min="0" step="1" placeholder="Count">
                        </div>
                         <div class="col-md-4">
                            <label for="ventilated_pit_latrine" class="form-label">Vent. Pit Latrine</label>
                            <input type="number" class="form-control form-control-sm" id="ventilated_pit_latrine" min="0" step="1" placeholder="Count">
                        </div>
                    </div>
                  </div>

                  <!-- Additional Info Group -->
                  <div class="col-md-12 mt-3">
                     <label class="form-label fw-bold">Household Info</label>
                     <div class="row">
                         <div class="col-md-6">
                            <label for="nhts_number" class="form-label">NHTS Households</label>
                            <input type="number" class="form-control form-control-sm" id="nhts_number" min="0" step="1" placeholder="Count">
                        </div>
                        <div class="col-md-6">
                            <label for="non_nhts_number" class="form-label">Non-NHTS Households</label>
                            <input type="number" class="form-control form-control-sm" id="non_nhts_number" min="0" step="1" placeholder="Count">
                        </div>
                         <div class="col-md-12">
                            <label for="marker_address" class="form-label">Address (General Location)</label>
                            <input type="text" class="form-control form-control-sm" id="marker_address" readonly>
                         </div>
                     </div>
                  </div>
              </div>

              <input type="hidden" id="marker_id" name="id" />
              <input type="hidden" id="editIndex" value="-1"> <!-- -1 for Add mode, >= 0 for Edit mode -->

              <div class="mt-4">
                <button type="submit" class="btn btn-primary" id="saveSurveyBtn">Add Entry</button>
                <button type="button" class="btn btn-secondary" id="cancelEditBtn" style="display: none;">Cancel Edit</button>
              </div>
            </form>
          </div>

          <!-- Right Column: Existing Surveys Table (Initially Hidden) -->
                
<!-- Right Column: Existing Surveys Table (Initially Hidden) -->
<div class="col-lg-6 d-none" id="surveyListColumn">
  <div id="surveyListColumnContent">
      <h5>Existing Survey Entries</h5>
      <div class="table-responsive" style="max-height: 60vh; overflow-y: auto;">
        <!-- **** UPDATE THE THEAD SECTION **** -->
        <table class="table table-striped table-bordered table-sm" id="existingSurveysTable">
          <thead class="table-light sticky-top">
            <tr>
              <th>Purok</th>
              <th>First Name</th>
              <th>Last Name</th>
              <th>Lvl 1</th>
              <th>Lvl 2</th>
              <th>Lvl 3</th>
              <th>Other Src</th>
              <th>Basic Access</th>
              <th>Premises</th>
              <th>24/7</th>
              <th>Valid Date</th>
              <th>Test Date</th>
              <th>E. Coli</th>
              <th>Test Result</th>
              <th>Managed Svc</th>
              <th>Flush/Septic</th>
              <th>Septic/Sewer</th>
              <th>Vent Latrine</th>
              <th>NHTS HH</th>
              <th>Non-NHTS HH</th>
              <th style="min-width: 60px;">Action</th>
            </tr>
          </thead>
          <tbody>
            <!-- Rows populated by JS -->
          </tbody>
        </table>
      </div>
      <div id="noSurveysMessage" class="text-muted mt-3" style="display: none;">
        No existing survey entries found for this location.
      </div>
  </div>
</div>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>



<style>
/* Water Survey Modal Styles */
#existingSurveysTable tbody tr:hover {
    background-color: rgba(0, 123, 255, 0.1) !important;
    cursor: pointer;
}

#existingSurveysTable tbody tr:hover td {
    border-color: rgba(0, 123, 255, 0.2);
}

.edit-survey {
    transition: all 0.2s ease;
}

.edit-survey:hover {
    transform: scale(1.1);
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
}

#existingSurveysTable {
    font-size: 0.85rem;
}

#existingSurveysTable th {
    font-size: 0.8rem;
    font-weight: 600;
    white-space: nowrap;
}

#existingSurveysTable td {
    vertical-align: middle;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 100px;
}
</style>

<script>

$(document).ready(function () {
let currentMarkerId = null;     
let currentSurveys = [];    

function resetForm() {
    $('#waterSanitationForm')[0].reset(); // Clear form fields
    $('#editIndex').val('-1');             // Set hidden input to -1 (indicates "Add" mode)
    $('#formTitle').text('Add New Survey Entry'); // Reset form title
    $('#saveSurveyBtn').text('Add Entry');    // Reset submit button text
    $('#cancelEditBtn').hide();              // Hide the cancel button
}

function populateFormForEdit(survey, index) {
    $('#editIndex').val(index); // Set the index being edited
    $('#formTitle').text('Edit Survey Entry');
    $('#saveSurveyBtn').text('Update Entry');
    $('#cancelEditBtn').show(); // Show cancel button when editing

    // Populate fields - Use ?? '' for null/undefined -> empty string
    // Use ?? null for select/numeric fields where null might be desired instead of ''
    $('#purok_name').val(survey.purok_name ?? '');
    $('#first_name').val(survey.first_name ?? '');
    $('#last_name').val(survey.last_name ?? '');
    $('#level1_point_source').val(survey.level1_point_source ?? ''); // Assuming text/number input
    $('#level2_communal_faucet').val(survey.level2_communal_faucet ?? ''); // Assuming text/number input
    $('#level3_individual_connection').val(survey.level3_individual_connection ?? ''); // Assuming text/number input
    $('#others_specify').val(survey.others_specify ?? '');
    $('#has_access_basic_water').val(survey.has_access_basic_water ?? ''); // Check if select needs null
    $('#within_premises').val(survey.within_premises ?? ''); // Check if select needs null
    $('#available_24_7').val(survey.available_24_7 ?? ''); // Check if select needs null
    $('#validation_date').val(survey.validation_date ?? '');
    $('#e_coli_result').val(survey.e_coli_result ?? ''); // Check if select needs null
    $('#test_result').val(survey.test_result ?? ''); // Check if select needs null
    $('#safely_managed_service').val(survey.safely_managed_service ?? ''); // Check if select needs null
    $('#flush_septic_tank').val(survey.flush_septic_tank ?? ''); // Assuming text/number input
    $('#septic_sewerage_connected').val(survey.septic_sewerage_connected ?? ''); // Assuming text/number input
    $('#ventilated_pit_latrine').val(survey.ventilated_pit_latrine ?? ''); // Assuming text/number input
    $('#nhts_number').val(survey.nhts_number ?? ''); // Assuming text/number input
    $('#non_nhts_number').val(survey.non_nhts_number ?? ''); // Assuming text/number input
    $('#test_date').val(survey.test_date ?? '');
    // marker_address is typically read-only and set when modal opens
}

/**
 * Renders the survey data into the table in the right column.
 * @param {Array<object>} surveys - The array of survey objects to render.
 */
    /**
     * Renders the survey data into the table in the right column.
     * @param {Array<object>} surveys - The array of survey objects to render.
     */
    function renderSurveyTable(surveys) {
        const tableBody = $('#existingSurveysTable tbody');
        const noSurveysMessage = $('#noSurveysMessage');
        tableBody.empty(); // Clear previous entries

        // *** Defend against non-array input ***
        if (!Array.isArray(surveys)) {
            console.error("renderSurveyTable received non-array:", surveys);
            noSurveysMessage.text("Error: Invalid survey data received.").show(); // Show an error message
            return; // Stop processing
        }

        if (surveys && surveys.length > 0) {
            let hasValidSurveys = false; // Flag to track if at least one survey is valid

            surveys.forEach((survey, index) => {
                // *** CRITICAL FIX: Check if survey is a valid object ***
                if (survey === null || typeof survey !== 'object') {
                    console.warn(`Skipping invalid survey data at index ${index}:`, survey);
                    // Optionally render an error row or just skip
                    // tableBody.append(`<tr class="table-warning"><td colspan="21">Invalid data at index ${index}</td></tr>`);
                    return; // Skip this iteration of the loop
                }

                // If we reach here, survey is a valid object
                hasValidSurveys = true;

                // Use ?? 'N/A', ?? '0', or ?? '-' for display purposes
                const row = `
                    <tr data-index="${index}" style="cursor: pointer;">
                        <td>${survey.purok_name ?? '-'}</td>
                        <td>${survey.first_name ?? '-'}</td>
                        <td>${survey.last_name ?? '-'}</td>
                        <td>${survey.level1_point_source ?? '0'}</td>
                        <td>${survey.level2_communal_faucet ?? '0'}</td>
                        <td>${survey.level3_individual_connection ?? '0'}</td>
                        <td>${survey.others_specify || '-'}</td>
                        <td>${survey.has_access_basic_water ?? 'N/A'}</td>
                        <td>${survey.within_premises ?? 'N/A'}</td>
                        <td>${survey.available_24_7 ?? 'N/A'}</td>
                        <td>${survey.validation_date || '-'}</td>
                        <td>${survey.test_date || '-'}</td>
                        <td>${survey.e_coli_result ?? 'N/A'}</td>
                        <td>${survey.test_result ?? 'N/A'}</td>
                        <td>${survey.safely_managed_service ?? 'N/A'}</td>
                        <td>${survey.flush_septic_tank ?? '0'}</td>
                        <td>${survey.septic_sewerage_connected ?? '0'}</td>
                        <td>${survey.ventilated_pit_latrine ?? '0'}</td>
                        <td>${survey.nhts_number ?? '0'}</td>
                        <td>${survey.non_nhts_number ?? '0'}</td>
                        <td>
                            <button class="btn btn-primary btn-sm edit-survey" data-index="${index}" title="Edit this entry">
                                <i class="bi bi-pencil-square"></i>
                            </button>
                        </td>
                    </tr>
                `;
                tableBody.append(row);
            });

            // Show/hide the 'no surveys' message based on whether *any* valid surveys were found
            if (hasValidSurveys) {
                noSurveysMessage.hide();
            } else {
                noSurveysMessage.text("No valid survey entries found.").show(); // Update message if only invalid data existed
            }

        } else {
             noSurveysMessage.text("No survey entries yet.").show(); // Original 'no surveys' message
        }
    }
/**
 * Saves the entire current survey array to the backend via AJAX.
 * @param {string|number} markerId - The ID of the marker associated with the surveys.
 * @param {Array<object>} surveysArray - The array of survey objects to save.
 * @param {function(boolean, string|null)} callback - Function to call after save attempt (success: boolean, errorMsg: string|null).
 */
function saveAllSurveys(markerId, surveysArray, callback) {
    if (!markerId) {
        console.error("Save Error: markerId is missing.");
        Swal.fire('Save Error', 'Cannot save data: Marker ID is missing.', 'error');
        if (callback) callback(false, 'Marker ID missing');
        return;
    }

    $.ajax({
        url: 'save_survey_data.php', // Your backend endpoint
        type: 'POST',
        data: {
            id: markerId,
            // Ensure the key matches what your PHP expects (e.g., water_supply_survey)
            water_supply_survey: JSON.stringify(surveysArray)
        },
        dataType: 'json', // Expect JSON response from the server
        success: function (response) {
            // Check for a specific success flag from your PHP response
            if (response && response.success) {
                if (callback) callback(true, null); // Success
            } else {
                // Handle server-side failure indicated in the response
                const errorMsg = response?.message || 'Failed to save survey data on the server.';
                console.error("Save Failed:", errorMsg, response);
                Swal.fire('Save Failed', errorMsg, 'error');
                if (callback) callback(false, errorMsg); // Failure
            }
        },
        error: function (xhr, status, error) {
            // Handle AJAX communication errors
            console.error("AJAX Save Error:", status, error, xhr.responseText);
            const errorMsg = `Could not save data to the server. Status: ${status}, Error: ${error}`;
            Swal.fire('AJAX Error', errorMsg, 'error');
            if (callback) callback(false, 'AJAX error: ' + error); // Failure
        }
    });
}

/**
 * Toggles the visibility of the survey list column and adjusts layout.
 * @param {boolean} show - If true, shows the list; if false, hides it.
 */
function toggleSurveyList(show) {
    const listCol = $('#surveyListColumn');
    const formCol = $('#surveyFormColumn');
    const btn = $('#toggleSurveyListBtn');

    if (!listCol.length || !formCol.length || !btn.length) {
         console.error("Toggle elements not found (listCol, formCol, or btn).");
         return;
    }

    if (show) {
        listCol.removeClass('d-none');
        formCol.removeClass('col-lg-12').addClass('col-lg-6'); // Show side-by-side
        btn.text('Hide Existing Surveys');
        btn.removeClass('btn-outline-secondary').addClass('btn-secondary');
    } else {
        listCol.addClass('d-none');
        formCol.removeClass('col-lg-6').addClass('col-lg-12'); // Form takes full width
        btn.text('View Existing Surveys');
        btn.removeClass('btn-secondary').addClass('btn-outline-secondary');
    }
}

// --- Event Listeners ---

// Button to toggle the visibility of the existing surveys list
// NOTE: This listener is only attached ONCE now.
$('#toggleSurveyListBtn').on('click', function() {
    const isListHidden = $('#surveyListColumn').hasClass('d-none');
    toggleSurveyList(isListHidden); // If hidden, show it; if shown, hide it
});

// --- Modal Trigger and Data Loading ---
// Replace '#btnWaterSanitation' with your actual button/element ID that opens the modal
$('#btnWaterSanitation').on('click', function () {
    // Assume window.selectedMarkerData holds the data of the clicked map marker
    const markerData = window.selectedMarkerData;
    if (!markerData || !markerData.id) {
        Swal.fire("Error", "No marker selected or marker data is invalid.", "warning");
        return;
    }

    currentMarkerId = markerData.id;
    $('#marker_id').val(currentMarkerId); // Set hidden marker ID field in the form
    $('#marker_address').val(markerData.address || 'N/A'); // Set read-only address display

    // --- Reset state BEFORE fetching new data ---
    resetForm();              // Clear the form
    toggleSurveyList(false);  // Start with the survey list hidden
    currentSurveys = [];      // Clear the local survey array
    renderSurveyTable([]);    // Clear the table visually immediately
    $('#noSurveysMessage').hide(); // Ensure message is hidden initially

    // --- Fetch existing survey data for this marker ---
    $.ajax({
        url: 'fetch_survey_data.php', // Your backend endpoint to get data
        type: 'GET',
        data: { id: currentMarkerId },
        dataType: 'json',
        success: function (data) {
            if (data && data.success && data.data) {
                 $('#marker_address').val(data.data.address || markerData.address || 'N/A'); // Update address if fetch provides it

                // Safely parse the survey data (expecting it stored as JSON string)
                let fetchedSurveys = [];
                const surveyDataField = data.data.water_supply_survey; // Adjust if PHP key is different

                if (surveyDataField) {
                     if (typeof surveyDataField === 'string') {
                        try {
                            fetchedSurveys = JSON.parse(surveyDataField);
                            // Ensure it's an array after parsing
                            if (!Array.isArray(fetchedSurveys)) {
                                console.warn("Parsed survey data is not an array, resetting.", fetchedSurveys);
                                fetchedSurveys = [];
                            }
                        } catch (e) {
                            console.error("Error parsing survey JSON:", e, surveyDataField);
                            Swal.fire('Data Error', 'Could not parse existing survey data. Please check the data format.', 'warning');
                            fetchedSurveys = [];
                        }
                    } else if (Array.isArray(surveyDataField)) {
                        // If backend already sends an array
                        fetchedSurveys = surveyDataField;
                    } else {
                         console.warn("Received survey data is not a string or array:", surveyDataField);
                         fetchedSurveys = [];
                    }
                }
                 currentSurveys = fetchedSurveys; // Update the global array
                 renderSurveyTable(currentSurveys); // Populate the (still hidden) table
            } else {
                console.log("No survey data found or fetch failed:", data ? data.message : "No response message");
                currentSurveys = []; // Ensure array is empty
                renderSurveyTable(currentSurveys); // Render the empty state (shows 'no surveys' message)
            }

            // --- Show the modal ---
            // Make sure your modal has the ID "sanitationModal"
            const sanitationModal = new bootstrap.Modal(document.getElementById("sanitationModal"));
            if (sanitationModal) {
                 sanitationModal.show();
            } else {
                console.error("Sanitation Modal element not found!");
                Swal.fire("UI Error", "Could not find the sanitation modal element.", "error");
                currentMarkerId = null; // Reset marker ID if modal can't open
                return;
            }


            // Optional: Hide any other potentially open modals (like a marker info popup)
            const markerPopupModalEl = document.getElementById("markerPopupModal");
            if (markerPopupModalEl) {
                const markerPopupModal = bootstrap.Modal.getInstance(markerPopupModalEl);
                if (markerPopupModal && markerPopupModal._isShown) {
                    markerPopupModal.hide();
                }
            }

        },
        error: function (xhr, status, error) {
            console.error("AJAX Error fetching data:", status, error, xhr.responseText);
            Swal.fire("AJAX Error", "Failed to load survey data. Please check connection or try again.", "error");
            currentMarkerId = null; // Reset marker ID on fetch failure
        }
    });
});


// --- Location Information Population ---
function populateLocationInfo() {
    if (window.selectedMarkerData) {
        const markerData = window.selectedMarkerData;
        const locationAlert = document.getElementById('locationInfoAlert');
        const locationText = document.getElementById('surveyLocationText');
        const statusBadge = document.getElementById('locationStatusBadge');
        
        if (locationAlert && locationText && statusBadge) {
            // Show the location alert
            locationAlert.style.display = 'block';
            
            // Populate location text
            let locationInfo = '';
            if (markerData.address && markerData.address !== 'Location not specified') {
                locationInfo = markerData.address;
            } else {
                const lat = parseFloat(markerData.lat).toFixed(6);
                const lng = parseFloat(markerData.lng).toFixed(6);
                locationInfo = `Location ${markerData.id} (${lat}, ${lng})`;
            }
            
            locationText.textContent = locationInfo;
            
            // Update status badge
            const status = markerData.status || 'pending';
            const statusColor = getStatusColorForBadge(status);
            statusBadge.textContent = getStatusTextForBadge(status);
            statusBadge.className = `badge ${statusColor}`;
            
            // Auto-populate purok name if available
            if (markerData.address && markerData.address !== 'Location not specified') {
                const purokInput = document.getElementById('purok_name');
                if (purokInput && !purokInput.value) {
                    purokInput.value = markerData.address;
                }
            }
        }
    }
}

function getStatusColorForBadge(status) {
    switch (status?.toLowerCase()) {
        case 'done':
        case 'completed':
            return 'bg-success';
        case 'ongoing':
        case 'in_progress':
            return 'bg-primary';
        case 'pending':
            return 'bg-warning';
        default:
            return 'bg-secondary';
    }
}

function getStatusTextForBadge(status) {
    switch (status?.toLowerCase()) {
        case 'done':
        case 'completed':
            return 'Completed';
        case 'ongoing':
        case 'in_progress':
            return 'In Progress';
        case 'pending':
            return 'Pending';
        default:
            return 'Unknown';
    }
}

// Show location info when modal is shown
$('#sanitationModal').on('shown.bs.modal', function () {
    populateLocationInfo();
});

// --- Form Submission (Handles both Add and Update) ---
// NOTE: This listener is only attached ONCE now.
$('#waterSanitationForm').on('submit', function (e) {
    e.preventDefault(); // Prevent default form submission

    const editIndex = parseInt($('#editIndex').val(), 10); // Get index (-1 for Add, >= 0 for Edit)

    // Gather data from the form into an object
    const surveyEntry = {
        // Location data from selected marker
        location_id: window.selectedMarkerData ? window.selectedMarkerData.id : null,
        location_address: window.selectedMarkerData ? window.selectedMarkerData.address : null,
        location_coordinates: window.selectedMarkerData ? {
            lat: window.selectedMarkerData.lat,
            lng: window.selectedMarkerData.lng
        } : null,
        // Form data
        purok_name: $('#purok_name').val().trim(), // Use trim() for text inputs
        first_name: $('#first_name').val().trim(),
        last_name: $('#last_name').val().trim(),
        // Use || null to convert empty strings from text/number inputs to null if desired
        level1_point_source: $('#level1_point_source').val() || null,
        level2_communal_faucet: $('#level2_communal_faucet').val() || null,
        level3_individual_connection: $('#level3_individual_connection').val() || null,
        others_specify: $('#others_specify').val().trim(),
        // For selects, check if the value itself indicates 'not selected' (e.g., "") and convert to null
        has_access_basic_water: $('#has_access_basic_water').val() || null,
        within_premises: $('#within_premises').val() || null,
        available_24_7: $('#available_24_7').val() || null,
        validation_date: $('#validation_date').val(), // Date inputs usually handle empty state okay
        e_coli_result: $('#e_coli_result').val() || null,
        test_result: $('#test_result').val() || null,
        safely_managed_service: $('#safely_managed_service').val() || null,
        flush_septic_tank: $('#flush_septic_tank').val() || null,
        septic_sewerage_connected: $('#septic_sewerage_connected').val() || null,
        ventilated_pit_latrine: $('#ventilated_pit_latrine').val() || null,
        nhts_number: $('#nhts_number').val() || null,
        non_nhts_number: $('#non_nhts_number').val() || null,
        test_date: $('#test_date').val()
    };

    // --- Basic Client-Side Validation Example ---
    if (!surveyEntry.purok_name || !surveyEntry.first_name || !surveyEntry.last_name) {
         Swal.fire('Missing Information', 'Purok, First Name, and Last Name are required.', 'warning');
         return; // Stop submission if required fields are empty
    }
    // Add more validation as needed

    let surveysBeforeSave = [...currentSurveys]; // Create a backup copy

    // Update the local array
    if (editIndex >= 0) { // Update existing entry
        currentSurveys[editIndex] = surveyEntry;
    } else { // Add new entry
        currentSurveys.push(surveyEntry);
    }

    // Save the entire updated array to the server
    saveAllSurveys(currentMarkerId, currentSurveys, (success, errorMsg) => {
        if (success) {
            renderSurveyTable(currentSurveys); // Update the table display
            resetForm();                     // Reset form back to "Add" mode
            Swal.fire({
                title: editIndex >= 0 ? 'Updated!' : 'Added!',
                text: `Survey entry ${editIndex >= 0 ? 'updated' : 'added'} successfully.`,
                icon: 'success',
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000, // Slightly longer timer
                timerProgressBar: true
            });
             // Optionally show the list if an item was added/updated
             // toggleSurveyList(true);
        } else {
            // Save failed, revert the local change
            currentSurveys = surveysBeforeSave;
            // No need to re-render the table as it wasn't visually updated yet
            Swal.fire('Save Error', `Could not save changes: ${errorMsg || 'Unknown server error'}`, 'error');
             // Keep form populated in edit mode on failure? Optional.
             // if (editIndex >= 0) {
             //     populateFormForEdit(surveyEntry, editIndex); // Keep data in form
             // } else {
             //     resetForm(); // Or just reset always on failure
             // }
             // Decide on desired behavior for failed save in edit mode. Resetting is often safer.
             if (editIndex < 0) { // If it was an Add operation that failed
                resetForm(); // Reset form
             }
             // If it was an Update operation, the form remains populated allowing user to retry
        }
    });
});

// --- Edit Button Click (Event Delegation) ---
// NOTE: This listener is only attached ONCE now.
$('#existingSurveysTable tbody').on('click', '.edit-survey', function (e) {
    e.stopPropagation(); // Prevent row click event
    const indexToEdit = $(this).data('index'); // Get index from data-index attribute

    // Check if the index is valid and the survey exists
    if (typeof indexToEdit !== 'undefined' && currentSurveys[indexToEdit]) {
        const surveyToEdit = currentSurveys[indexToEdit];
        populateFormForEdit(surveyToEdit, indexToEdit);

        // Show the form column in full width and hide the list
        toggleSurveyList(false);
        
        // Scroll the form into view
        const formElement = document.getElementById('waterSanitationForm');
        if (formElement) {
            formElement.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
        
        // Show success message
        Swal.fire({
            title: 'Edit Mode',
            text: 'Survey entry loaded for editing. Make your changes and click Update Entry.',
            icon: 'info',
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000
        });
    } else {
        console.error("Could not find survey data for index:", indexToEdit);
        Swal.fire("Error", "Could not load survey data for editing. The list might be out of sync.", "error");
    }
});

// --- Row Click to Edit (Alternative way to edit) ---
$('#existingSurveysTable tbody').on('click', 'tr', function (e) {
    // Don't trigger if clicking on the edit button
    if ($(e.target).closest('.edit-survey').length > 0) {
        return;
    }
    
    const indexToEdit = $(this).data('index');
    if (typeof indexToEdit !== 'undefined' && currentSurveys[indexToEdit]) {
        const surveyToEdit = currentSurveys[indexToEdit];
        populateFormForEdit(surveyToEdit, indexToEdit);

        // Show the form column in full width and hide the list
        toggleSurveyList(false);
        
        // Scroll the form into view
        const formElement = document.getElementById('waterSanitationForm');
        if (formElement) {
            formElement.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
        
        // Show success message
        Swal.fire({
            title: 'Edit Mode',
            text: 'Survey entry loaded for editing. Make your changes and click Update Entry.',
            icon: 'info',
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000
        });
    }
});

 // --- Cancel Edit Button Click ---
 // NOTE: This listener is only attached ONCE now.
 $('#cancelEditBtn').on('click', function() {
     resetForm(); // Simply reset the form to "Add" mode
 });


// --- Modal Hidden Event: Clean up state ---
// NOTE: This listener is only attached ONCE now.
$('#sanitationModal').on('hidden.bs.modal', function () {
    // Reset everything to ensure a clean state next time the modal is opened
    resetForm();
    $('#existingSurveysTable tbody').empty(); // Clear table content
    $('#noSurveysMessage').hide();            // Hide 'no surveys' message
    toggleSurveyList(false);                 // Ensure list column is hidden
    currentSurveys = [];                     // Clear the data array
    currentMarkerId = null;                  // Clear the marker ID
    // Clear any other modal-specific state if necessary
});

}); // End of $(document).ready()
</script>