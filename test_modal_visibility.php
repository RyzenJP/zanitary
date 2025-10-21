<?php
// Test script to check if the "Remarks for Assignee" field is visible in the modal
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Modal Remarks Field Visibility</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h2>Test Modal Remarks Field Visibility</h2>
        
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#statusUpdateModal">
            Open Status Update Modal
        </button>
        
        <div id="testResults" class="mt-3"></div>
    </div>

    <!-- Status Update Modal -->
    <div class="modal fade" id="statusUpdateModal" tabindex="-1" aria-labelledby="statusUpdateModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="statusUpdateModalLabel">Update Location Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="statusUpdateForm">
                        <input type="hidden" id="updateMarkerId" name="marker_id">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <label for="updateFieldWorker" class="form-label">Assign Field Worker *</label>
                                <select class="form-select" id="updateFieldWorker" name="field_worker_id" required>
                                    <option value="">Select Field Worker</option>
                                    <option value="1">Test Worker 1</option>
                                    <option value="2">Test Worker 2</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label for="updateStatus" class="form-label">Inspection Status *</label>
                                <select class="form-select" id="updateStatus" name="status" required>
                                    <option value="pending">Pending</option>
                                    <option value="in-progress">In Progress</option>
                                    <option value="completed">Completed</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label for="updateInspectionDate" class="form-label">Scheduled Inspection Date *</label>
                                <input type="date" class="form-control" id="updateInspectionDate" name="scheduled_date" required>
                            </div>

                            <div class="col-md-12">
                                <label for="updateRemarks" class="form-label">Remarks for Assignee *</label>
                                <textarea class="form-control" id="updateRemarks" name="remarks" rows="3" required placeholder="Enter task instructions, comments, or observations..."></textarea>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="saveStatusUpdate">
                        <i class="bi bi-check-circle me-1"></i>Save Changes
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function testFieldVisibility() {
            const field = document.getElementById('updateRemarks');
            const label = document.querySelector('label[for="updateRemarks"]');
            const results = document.getElementById('testResults');
            
            let html = '<h4>Test Results:</h4>';
            html += '<ul>';
            html += '<li>Field exists: ' + (field ? 'Yes' : 'No') + '</li>';
            html += '<li>Label exists: ' + (label ? 'Yes' : 'No') + '</li>';
            
            if (field) {
                html += '<li>Field visible: ' + (field.offsetParent !== null ? 'Yes' : 'No') + '</li>';
                html += '<li>Field display: ' + window.getComputedStyle(field).display + '</li>';
                html += '<li>Field visibility: ' + window.getComputedStyle(field).visibility + '</li>';
                html += '<li>Field height: ' + field.offsetHeight + 'px</li>';
                html += '<li>Field width: ' + field.offsetWidth + 'px</li>';
                html += '<li>Field position: ' + field.offsetTop + 'px from top</li>';
            }
            
            if (label) {
                html += '<li>Label visible: ' + (label.offsetParent !== null ? 'Yes' : 'No') + '</li>';
                html += '<li>Label display: ' + window.getComputedStyle(label).display + '</li>';
                html += '<li>Label visibility: ' + window.getComputedStyle(label).visibility + '</li>';
            }
            
            html += '</ul>';
            results.innerHTML = html;
        }
        
        // Test when modal is shown
        document.getElementById('statusUpdateModal').addEventListener('shown.bs.modal', function() {
            console.log('Modal shown, testing field visibility...');
            testFieldVisibility();
        });
        
        // Test on page load
        document.addEventListener('DOMContentLoaded', function() {
            testFieldVisibility();
        });
    </script>
</body>
</html>


