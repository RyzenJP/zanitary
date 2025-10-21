<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

require_once 'includes/SMSService.php';
require_once 'includes/AppointmentSMSHandler.php';
require_once 'db.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMS Functionality Test | Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .test-section { margin: 20px 0; padding: 20px; border: 1px solid #ddd; border-radius: 8px; }
        .result-box { margin: 10px 0; padding: 15px; border-radius: 5px; }
        .result-success { background-color: #d4edda; border: 1px solid #c3e6cb; color: #155724; }
        .result-error { background-color: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; }
        .result-info { background-color: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; }
        .phone-test { background-color: #fff3cd; border: 1px solid #ffeaa7; color: #856404; }
    </style>
</head>
<body>
    <div class="container mt-4">
        <h1><i class="bi bi-chat-dots"></i> SMS Functionality Test</h1>
        <p class="text-muted">Comprehensive testing of SMS notification system</p>
        
        <!-- Phone Number Retrieval Test -->
        <div class="test-section">
            <h3>1. Test Phone Number Retrieval</h3>
            <p>Test if we can properly retrieve client phone numbers from appointments</p>
            <div class="row">
                <div class="col-md-6">
                    <input type="number" id="testAppointmentId" class="form-control mb-2" placeholder="Enter Appointment ID">
                    <button class="btn btn-primary" onclick="testPhoneRetrieval()">
                        <i class="bi bi-phone"></i> Test Phone Retrieval
                    </button>
                </div>
            </div>
            <div id="phoneTestResult"></div>
        </div>
        
        <!-- SMS Service Test -->
        <div class="test-section">
            <h3>2. Test SMS Service</h3>
            <p>Test the basic SMS service functionality</p>
            <button class="btn btn-success" onclick="testSMSService()">
                <i class="bi bi-send"></i> Test SMS Service
            </button>
            <div id="smsServiceResult"></div>
        </div>
        
        <!-- Appointment SMS Test -->
        <div class="test-section">
            <h3>3. Test Appointment SMS Notifications</h3>
            <p>Test SMS notifications for different appointment actions</p>
            
            <div class="row">
                <div class="col-md-4">
                    <h5>Test Approval SMS</h5>
                    <input type="number" id="approvalAppointmentId" class="form-control mb-2" placeholder="Appointment ID">
                    <button class="btn btn-success" onclick="testApprovalSMS()">
                        <i class="bi bi-check-circle"></i> Test Approval SMS
                    </button>
                    <div id="approvalResult"></div>
                </div>
                
                <div class="col-md-4">
                    <h5>Test Rejection SMS</h5>
                    <input type="number" id="rejectionAppointmentId" class="form-control mb-2" placeholder="Appointment ID">
                    <input type="text" id="rejectionReason" class="form-control mb-2" placeholder="Rejection Reason">
                    <button class="btn btn-danger" onclick="testRejectionSMS()">
                        <i class="bi bi-x-circle"></i> Test Rejection SMS
                    </button>
                    <div id="rejectionResult"></div>
                </div>
                
                <div class="col-md-4">
                    <h5>Test Reschedule SMS</h5>
                    <input type="number" id="rescheduleAppointmentId" class="form-control mb-2" placeholder="Appointment ID">
                    <input type="date" id="newDate" class="form-control mb-2">
                    <input type="time" id="newTime" class="form-control mb-2">
                    <button class="btn btn-warning" onclick="testRescheduleSMS()">
                        <i class="bi bi-calendar-event"></i> Test Reschedule SMS
                    </button>
                    <div id="rescheduleResult"></div>
                </div>
            </div>
        </div>
        
        <!-- SMS Logs -->
        <div class="test-section">
            <h3>4. SMS Logs</h3>
            <p>View recent SMS notification attempts</p>
            <button class="btn btn-info" onclick="loadSMSLogs()">
                <i class="bi bi-list"></i> Load SMS Logs
            </button>
            <div id="smsLogsResult"></div>
        </div>
        
        <!-- Configuration Info -->
        <div class="test-section">
            <h3>5. SMS Configuration</h3>
            <div class="alert alert-info">
                <h6>Current Configuration:</h6>
                <ul>
                    <li><strong>Service:</strong> <?php echo defined('SMS_SERVICE') ? SMS_SERVICE : 'Not configured'; ?></li>
                    <li><strong>SMS Enabled:</strong> <?php echo defined('SMS_ENABLED') ? (SMS_ENABLED ? 'Yes' : 'No') : 'Not configured'; ?></li>
                    <li><strong>Debug Mode:</strong> <?php echo defined('SMS_DEBUG') ? (SMS_DEBUG ? 'Yes' : 'No') : 'Not configured'; ?></li>
                    <li><strong>Country Code:</strong> <?php echo defined('SMS_COUNTRY_CODE') ? SMS_COUNTRY_CODE : 'Not configured'; ?></li>
                </ul>
                <p class="mb-0"><strong>Note:</strong> Update the configuration in <code>config/sms_config.php</code> to use real SMS services.</p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function testPhoneRetrieval() {
            const appointmentId = document.getElementById('testAppointmentId').value;
            if (!appointmentId) {
                alert('Please enter an appointment ID');
                return;
            }
            
            const resultDiv = document.getElementById('phoneTestResult');
            resultDiv.innerHTML = '<div class="result-info">Testing phone number retrieval...</div>';
            
            fetch('api/test_phone_retrieval.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'appointment_id=' + appointmentId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    resultDiv.innerHTML = `<div class="phone-test">
                        <strong>✓ Phone Retrieval Successful!</strong><br>
                        <strong>Appointment ID:</strong> ${data.appointment_id}<br>
                        <strong>Client ID:</strong> ${data.client_id}<br>
                        <strong>Client Name:</strong> ${data.client_name}<br>
                        <strong>Phone Found:</strong> ${data.phone_found ? 'Yes' : 'No'}<br>
                        <strong>Phone Number:</strong> ${data.phone_number || 'Not found'}<br>
                        <strong>Appointment Date:</strong> ${data.appointment_date}<br>
                        <strong>Appointment Time:</strong> ${data.appointment_time}
                    </div>`;
                } else {
                    resultDiv.innerHTML = `<div class="result-error">${data.message}</div>`;
                }
            })
            .catch(error => {
                resultDiv.innerHTML = `<div class="result-error">Error: ${error.message}</div>`;
            });
        }
        
        function testSMSService() {
            const resultDiv = document.getElementById('smsServiceResult');
            resultDiv.innerHTML = '<div class="result-info">Testing SMS service...</div>';
            
            fetch('api/test_sms_service.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        resultDiv.innerHTML = `<div class="result-success">${data.message}</div>`;
                    } else {
                        resultDiv.innerHTML = `<div class="result-error">${data.message}</div>`;
                    }
                })
                .catch(error => {
                    resultDiv.innerHTML = `<div class="result-error">Error: ${error.message}</div>`;
                });
        }
        
        function testApprovalSMS() {
            const appointmentId = document.getElementById('approvalAppointmentId').value;
            if (!appointmentId) {
                alert('Please enter an appointment ID');
                return;
            }
            
            const resultDiv = document.getElementById('approvalResult');
            resultDiv.innerHTML = '<div class="result-info">Testing approval SMS...</div>';
            
            const formData = new FormData();
            formData.append('appointment_id', appointmentId);
            formData.append('action', 'approve');
            
            fetch('api/update_appointment_status.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    resultDiv.innerHTML = `<div class="result-success">
                        <strong>Success:</strong> ${data.message}<br>
                        <strong>SMS Sent:</strong> ${data.sms_sent ? 'Yes' : 'No'}<br>
                        <strong>SMS Message:</strong> ${data.sms_message}
                    </div>`;
                } else {
                    resultDiv.innerHTML = `<div class="result-error">${data.message}</div>`;
                }
            })
            .catch(error => {
                resultDiv.innerHTML = `<div class="result-error">Error: ${error.message}</div>`;
            });
        }
        
        function testRejectionSMS() {
            const appointmentId = document.getElementById('rejectionAppointmentId').value;
            const reason = document.getElementById('rejectionReason').value;
            
            if (!appointmentId) {
                alert('Please enter an appointment ID');
                return;
            }
            
            const resultDiv = document.getElementById('rejectionResult');
            resultDiv.innerHTML = '<div class="result-info">Testing rejection SMS...</div>';
            
            const formData = new FormData();
            formData.append('appointment_id', appointmentId);
            formData.append('action', 'reject');
            formData.append('reason', reason);
            
            fetch('api/update_appointment_status.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    resultDiv.innerHTML = `<div class="result-success">
                        <strong>Success:</strong> ${data.message}<br>
                        <strong>SMS Sent:</strong> ${data.sms_sent ? 'Yes' : 'No'}<br>
                        <strong>SMS Message:</strong> ${data.sms_message}
                    </div>`;
                } else {
                    resultDiv.innerHTML = `<div class="result-error">${data.message}</div>`;
                }
            })
            .catch(error => {
                resultDiv.innerHTML = `<div class="result-error">Error: ${error.message}</div>`;
            });
        }
        
        function testRescheduleSMS() {
            const appointmentId = document.getElementById('rescheduleAppointmentId').value;
            const newDate = document.getElementById('newDate').value;
            const newTime = document.getElementById('newTime').value;
            
            if (!appointmentId || !newDate || !newTime) {
                alert('Please fill in all fields');
                return;
            }
            
            const resultDiv = document.getElementById('rescheduleResult');
            resultDiv.innerHTML = '<div class="result-info">Testing reschedule SMS...</div>';
            
            const formData = new FormData();
            formData.append('appointment_id', appointmentId);
            formData.append('action', 'reschedule');
            formData.append('new_date', newDate);
            formData.append('new_time', newTime);
            
            fetch('api/update_appointment_status.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    resultDiv.innerHTML = `<div class="result-success">
                        <strong>Success:</strong> ${data.message}<br>
                        <strong>SMS Sent:</strong> ${data.sms_sent ? 'Yes' : 'No'}<br>
                        <strong>SMS Message:</strong> ${data.sms_message}
                    </div>`;
                } else {
                    resultDiv.innerHTML = `<div class="result-error">${data.message}</div>`;
                }
            })
            .catch(error => {
                resultDiv.innerHTML = `<div class="result-error">Error: ${error.message}</div>`;
            });
        }
        
        function loadSMSLogs() {
            const resultDiv = document.getElementById('smsLogsResult');
            resultDiv.innerHTML = '<div class="result-info">Loading SMS logs...</div>';
            
            fetch('api/get_sms_logs.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        let html = '<div class="table-responsive"><table class="table table-sm">';
                        html += '<thead><tr><th>Date</th><th>Type</th><th>Phone</th><th>Success</th><th>Message</th></tr></thead><tbody>';
                        
                        data.logs.forEach(log => {
                            const successBadge = log.success ? 
                                '<span class="badge bg-success">Yes</span>' : 
                                '<span class="badge bg-danger">No</span>';
                            
                            html += `<tr>
                                <td>${new Date(log.sent_at).toLocaleString()}</td>
                                <td><span class="badge bg-info">${log.sms_type}</span></td>
                                <td>${log.phone_number}</td>
                                <td>${successBadge}</td>
                                <td>${log.message}</td>
                            </tr>`;
                        });
                        
                        html += '</tbody></table></div>';
                        resultDiv.innerHTML = html;
                    } else {
                        resultDiv.innerHTML = `<div class="result-error">${data.message}</div>`;
                    }
                })
                .catch(error => {
                    resultDiv.innerHTML = `<div class="result-error">Error: ${error.message}</div>`;
                });
        }
        
        // Set default date and time for reschedule test
        document.addEventListener('DOMContentLoaded', function() {
            const tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            document.getElementById('newDate').value = tomorrow.toISOString().split('T')[0];
            document.getElementById('newTime').value = '10:00';
        });
    </script>
</body>
</html>
