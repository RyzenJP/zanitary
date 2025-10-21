<?php
// Test script to check if the "Remarks for Assignee" field is visible
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Remarks Field Visibility</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h2>Test Remarks Field Visibility</h2>
        
        <!-- Test the exact same structure as in map.php -->
        <div class="row">
            <div class="col-md-12">
                <label for="updateRemarks" class="form-label">Remarks for Assignee *</label>
                <textarea class="form-control" id="updateRemarks" name="remarks" rows="3" required placeholder="Enter task instructions, comments, or observations..."></textarea>
            </div>
        </div>
        
        <div class="mt-3">
            <button class="btn btn-primary" onclick="testFieldVisibility()">Test Field Visibility</button>
        </div>
        
        <div id="testResults" class="mt-3"></div>
    </div>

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
            }
            
            if (label) {
                html += '<li>Label visible: ' + (label.offsetParent !== null ? 'Yes' : 'No') + '</li>';
                html += '<li>Label display: ' + window.getComputedStyle(label).display + '</li>';
                html += '<li>Label visibility: ' + window.getComputedStyle(label).visibility + '</li>';
            }
            
            html += '</ul>';
            results.innerHTML = html;
        }
        
        // Test on page load
        document.addEventListener('DOMContentLoaded', function() {
            testFieldVisibility();
        });
    </script>
</body>
</html>


