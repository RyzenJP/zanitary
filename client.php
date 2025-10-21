<?php
session_start();
require_once 'db.php';

// --- SECURITY: Ensure only logged-in users (admin or fieldworker) can access this page ---
if (!isset($_SESSION['username']) || !in_array($_SESSION['role'], ['admin', 'fieldworker'])) {
    header('Location: login.php');
    exit();
}

// Get user role for conditional rendering
$role = $_SESSION['role'];
$username = $_SESSION['username'];

// Verify required files exist
$required_files = ['client_dashboard_main.php', 'map.php', 'client.php', 'settings.php'];
foreach ($required_files as $file) {
    if (!file_exists($file)) {
        error_log("Missing file: $file");
    }
}

// --- MASTER FORM HANDLER (Corrected Logic) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $_SESSION['error_message'] = "Invalid form submission. Please try again.";
    } else {
        // Function to send notifications to clients (database + email)
        function sendClientNotification($clientId, $subject, $message, $type = 'service_request')
        {
            global $conn;

            // Get client email
            $stmt = $conn->prepare("SELECT email, name FROM clients WHERE client_id = ?");
            $stmt->bind_param("i", $clientId);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $client = $result->fetch_assoc();
                $to = $client['email'];
                $clientName = $client['name'];

                // Store notification in database with proper error handling
                try {
                    // Check if notifications table exists
                    $tableCheck = $conn->query("SHOW TABLES LIKE 'notifications'");
                    if ($tableCheck->num_rows > 0) {
                        $notificationStmt = $conn->prepare("INSERT INTO notifications (user_id, type, title, message, created_at) VALUES (?, ?, ?, ?, NOW())");
                        $notificationStmt->bind_param("isss", $clientId, $type, $subject, $message);
                        $notificationStmt->execute();
                        $notificationStmt->close();
                    }
                } catch (Exception $e) {
                    error_log("Notification table error: " . $e->getMessage());
                }

                // Email headers
                $headers = "From: no-reply@Sanitary.com\r\n";
                $headers .= "Content-Type: text/html; charset=UTF-8\r\n";

                // Email template
                $emailTemplate = "
                    <!DOCTYPE html>
                    <html>
                    <head>
                        <style>
                            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                            .header { background-color: #f8f9fa; padding: 20px; text-align: center; }
                            .content { padding: 20px; background-color: #fff; }
                            .footer { padding: 20px; text-align: center; font-size: 12px; color: #6c757d; }
                        </style>
                    </head>
                    <body>
                        <div class='container'>
                            <div class='header'>
                                <h2>From: Sanitary Office.</h2>
                            </div>
                            <div class='content'>
                                <h3>Hello $clientName,</h3>
                                $message
                                <p>If you have any questions, please contact #09304909060 (Sanitary Office).</p>
                            </div>
                            <div class='footer'>
                                <p>© " . date('Y') . " Sanitary Office. All rights reserved.</p>
                            </div>
                        </div>
                    </body>
                    </html>
                ";

                // Send email (in production, use a proper email library like PHPMailer)
                return mail($to, $subject, $emailTemplate, $headers);
            }
            return false;
        }


        // Update Client
        if (isset($_POST['update_client'])) {
            $client_id = filter_input(INPUT_POST, 'client_id', FILTER_VALIDATE_INT);
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['contact_number'] ?? '');
            $status = in_array($_POST['status'], ['active', 'inactive']) ? $_POST['status'] : 'active';
            $stmt = $conn->prepare("UPDATE clients SET name = ?, email = ?, contact_number = ?, status = ? WHERE client_id = ?");
            $stmt->bind_param("ssssi", $name, $email, $phone, $status, $client_id);

            if ($stmt->execute()) {
                $_SESSION['success_message'] = "Client updated successfully.";
                // Send notification
                $notificationMessage = "<p>Your account details have been updated. Your current status is: <strong>" . ucfirst($status) . "</strong>.</p>";
                sendClientNotification($client_id, "Account Update Notification", $notificationMessage, 'account');
            } else {
                $_SESSION['error_message'] = "Error: " . $stmt->error;
            }
            $stmt->close();
        }
        // Update Service Request
        elseif (isset($_POST['update_service_request'])) {
            $request_id = filter_input(INPUT_POST, 'request_id', FILTER_VALIDATE_INT);
            $status = trim($_POST['status'] ?? 'pending');
            $assigned_worker_id = filter_input(INPUT_POST, 'assigned_worker_id', FILTER_VALIDATE_INT);

            // Debug logging
            error_log("Service Request Update - Request ID: " . $request_id . ", Status: " . $status . ", Worker ID: " . $assigned_worker_id);
            error_log("POST data: " . print_r($_POST, true));

            // Validate request_id
            if (!$request_id) {
                $_SESSION['error_message'] = "Invalid request ID provided.";
                header("Location: " . getBaseUrl() . "?tab=service_requests&updated=1");
                exit();
            }

            // Get client ID first for notification
            $clientStmt = $conn->prepare("SELECT client_id FROM service_requests WHERE request_id = ?");
            $clientStmt->bind_param("i", $request_id);
            $clientStmt->execute();
            $clientResult = $clientStmt->get_result();

            if ($clientResult->num_rows === 0) {
                $_SESSION['error_message'] = "Service request not found.";
                header("Location: " . getBaseUrl() . "?tab=service_requests&updated=1");
                exit();
            }

            $clientId = $clientResult->fetch_assoc()['client_id'];
            $clientStmt->close();

            // Start transaction for data consistency
            $conn->begin_transaction();

            try {
                // Update the service request status and add updated_at timestamp
                $stmt = $conn->prepare("UPDATE service_requests SET status = ?, updated_at = NOW() WHERE request_id = ?");
                $stmt->bind_param("si", $status, $request_id);

                error_log("Executing UPDATE query: status='$status', request_id=$request_id");

                if (!$stmt->execute()) {
                    error_log("UPDATE failed: " . $stmt->error);
                    throw new Exception("Failed to update service request status: " . $stmt->error);
                }

                $affected_rows = $stmt->affected_rows;
                error_log("UPDATE affected rows: $affected_rows");

                $stmt->close();

                // Handle worker assignment
                if (!empty($assigned_worker_id)) {
                    // Check if assignment already exists
                    $check_stmt = $conn->prepare("SELECT * FROM service_assignments WHERE request_id = ?");
                    $check_stmt->bind_param("i", $request_id);
                    $check_stmt->execute();
                    $result = $check_stmt->get_result();

                    if ($result->num_rows > 0) {
                        // Update existing assignment
                        $update_stmt = $conn->prepare("UPDATE service_assignments SET worker_id = ?, assigned_date = NOW() WHERE request_id = ?");
                        $update_stmt->bind_param("ii", $assigned_worker_id, $request_id);
                        if (!$update_stmt->execute()) {
                            throw new Exception("Failed to update worker assignment: " . $update_stmt->error);
                        }
                        $update_stmt->close();
                    } else {
                        // Create new assignment
                        $insert_stmt = $conn->prepare("INSERT INTO service_assignments (request_id, worker_id, assigned_date) VALUES (?, ?, NOW())");
                        $insert_stmt->bind_param("ii", $request_id, $assigned_worker_id);
                        if (!$insert_stmt->execute()) {
                            throw new Exception("Failed to create worker assignment: " . $insert_stmt->error);
                        }
                        $insert_stmt->close();
                    }
                    $check_stmt->close();

                    // Get worker name for notification
                    $workerStmt = $conn->prepare("SELECT username FROM field_worker WHERE field_worker_id = ?");
                    $workerStmt->bind_param("i", $assigned_worker_id);
                    $workerStmt->execute();
                    $workerResult = $workerStmt->get_result();
                    $workerName = $workerResult->fetch_assoc()['username'];
                    $workerStmt->close();
                } else {
                    // Remove assignment if worker is set to "Not Assigned"
                    $delete_stmt = $conn->prepare("DELETE FROM service_assignments WHERE request_id = ?");
                    $delete_stmt->bind_param("i", $request_id);
                    $delete_stmt->execute();
                    $delete_stmt->close();
                    $workerName = "Not assigned yet";
                }

                // Commit transaction
                $conn->commit();

                $_SESSION['success_message'] = "Service Request #$request_id updated successfully. Status: " . ucfirst(str_replace('_', ' ', $status));

                // Send notification to client
                $notificationMessage = "<p>Your service request #$request_id status has been updated to: <strong>" . ucfirst(str_replace('_', ' ', $status)) . "</strong>.</p>";
                if (!empty($assigned_worker_id)) {
                    $notificationMessage .= "<p>Assigned field worker: <strong>$workerName</strong></p>";
                }
                sendClientNotification($clientId, "Service Request Update", $notificationMessage);

                // Redirect to refresh the page and show updated status
                header("Location: " . getBaseUrl() . "?tab=service_requests&updated=1");
                exit();
            } catch (Exception $e) {
                // Rollback transaction on error
                $conn->rollback();
                $_SESSION['error_message'] = "Error updating service request: " . $e->getMessage();
                header("Location: " . getBaseUrl() . "?tab=service_requests&updated=1");
                exit();
            }
        }
        // Handle service request actions (approve_assign, reject, update_reschedule, mark_in_progress, mark_completed)
        elseif (isset($_POST['service_request_action'])) {
            $request_id = filter_input(INPUT_POST, 'request_id', FILTER_VALIDATE_INT);
            $action = $_POST['service_request_action'];

            // Get client ID for notification
            $clientStmt = $conn->prepare("SELECT client_id FROM service_requests WHERE request_id = ?");
            $clientStmt->bind_param("i", $request_id);
            $clientStmt->execute();
            $clientResult = $clientStmt->get_result();
            $clientId = $clientResult->fetch_assoc()['client_id'];
            $clientStmt->close();

            if ($action === 'approve_assign') {
                $worker_id = filter_input(INPUT_POST, 'worker_id', FILTER_VALIDATE_INT);
                $approval_notes = $_POST['approval_notes'] ?? '';

                if (empty($worker_id)) {
                    $_SESSION['error_message'] = "Please select a field worker to assign.";
                } else {
                    // Create comprehensive approval message
                    $approval_message = "Your service request has been approved and a field worker has been assigned!";
                    if (!empty($approval_notes)) {
                        $approval_message .= " Notes: $approval_notes";
                    }

                    // Update service request status to confirmed and store admin response
                    $stmt = $conn->prepare("UPDATE service_requests SET status = 'confirmed', admin_response = ?, updated_at = NOW() WHERE request_id = ?");
                    $stmt->bind_param("si", $approval_message, $request_id);

                    if ($stmt->execute()) {
                        $stmt->close();

                        // Create or update service assignment
                        $check_stmt = $conn->prepare("SELECT * FROM service_assignments WHERE request_id = ?");
                        $check_stmt->bind_param("i", $request_id);
                        $check_stmt->execute();
                        $result = $check_stmt->get_result();

                        if ($result->num_rows > 0) {
                            // Update existing assignment
                            $update_stmt = $conn->prepare("UPDATE service_assignments SET worker_id = ?, assigned_date = NOW() WHERE request_id = ?");
                            $update_stmt->bind_param("ii", $worker_id, $request_id);
                            $update_stmt->execute();
                            $update_stmt->close();
                        } else {
                            // Create new assignment
                            $insert_stmt = $conn->prepare("INSERT INTO service_assignments (request_id, worker_id, assigned_date) VALUES (?, ?, NOW())");
                            $insert_stmt->bind_param("ii", $request_id, $worker_id);
                            $insert_stmt->execute();
                            $insert_stmt->close();
                        }
                        $check_stmt->close();

                        // Get worker name for notification
                        $workerStmt = $conn->prepare("SELECT username FROM field_worker WHERE field_worker_id = ?");
                        $workerStmt->bind_param("i", $worker_id);
                        $workerStmt->execute();
                        $workerResult = $workerStmt->get_result();
                        $workerName = $workerResult->fetch_assoc()['username'];
                        $workerStmt->close();

                        $_SESSION['success_message'] = "Service request approved and worker assigned successfully.";

                        // Send notification to client
                        $notificationMessage = "<p>Your service request #$request_id has been <strong>approved</strong> and a field worker has been assigned.</p>";
                        $notificationMessage .= "<p><strong>Assigned Worker:</strong> $workerName</p>";
                        if (!empty($approval_notes)) {
                            $notificationMessage .= "<p><strong>Notes:</strong> $approval_notes</p>";
                        }
                        sendClientNotification($clientId, "Service Request Approved", $notificationMessage, 'service_request');

                        // Redirect to refresh the page and show updated status
                        header("Location: " . getBaseUrl() . "?tab=service_requests&updated=1");
                        exit();
                    } else {
                        $_SESSION['error_message'] = "Failed to approve service request: " . $stmt->error;
                        $stmt->close();
                    }
                }
            } elseif ($action === 'reject') {
                $rejection_reason = trim($_POST['rejection_reason'] ?? '');
                error_log("Rejection action triggered. Reason: " . $rejection_reason);
                error_log("POST data: " . print_r($_POST, true));

                if (empty($rejection_reason)) {
                    $_SESSION['error_message'] = "Please provide a reason for rejection.";
                    error_log("Rejection reason is empty");
                } else {
                    // When rejecting a service request
                    $updateQuery = "UPDATE service_requests 
                                   SET status = 'rejected', 
                                       rejection_reason = ?,
                                       rejected_by = ?,
                                       rejected_at = NOW(),
                                       updated_at = NOW()
                                   WHERE request_id = ?";

                    $stmt = $conn->prepare($updateQuery);
                    $admin_id = $_SESSION['admin_id'] ?? 1; // Default admin ID if not set
                    $stmt->bind_param("sii", $rejection_reason, $admin_id, $request_id);

                    if ($stmt->execute()) {
                        $_SESSION['success_message'] = "Service request rejected successfully.";
                        error_log("Service request rejected successfully. Request ID: $request_id");

                        // Send notification to client
                        $notificationMessage = "<p>Your service request #$request_id has been <strong>rejected</strong>.</p>";
                        $notificationMessage .= "<p><strong>Reason:</strong> $rejection_reason</p>";
                        sendClientNotification($clientId, "Service Request Rejected", $notificationMessage, 'service_request');

                        // Redirect to refresh the page and show updated status
                        header("Location: " . getBaseUrl() . "?tab=service_requests&updated=1");
                        exit();
                    } else {
                        $_SESSION['error_message'] = "Failed to reject service request: " . $stmt->error;
                        error_log("Failed to reject service request: " . $stmt->error);
                    }
                    $stmt->close();
                }
            } elseif ($action === 'update_reschedule') {
                $new_preferred_date = $_POST['new_preferred_date'] ?? '';
                $new_urgency_level = $_POST['new_urgency_level'] ?? '';
                $update_reason = $_POST['update_reason'] ?? '';

                if (empty($new_preferred_date) && empty($new_urgency_level)) {
                    $_SESSION['error_message'] = "Please provide at least one update (date or urgency level).";
                } else {
                    $updateFields = [];
                    $updateParams = [];
                    $updateTypes = "";

                    if (!empty($new_preferred_date)) {
                        $updateFields[] = "preferred_date = ?";
                        $updateParams[] = $new_preferred_date;
                        $updateTypes .= "s";
                    }

                    if (!empty($new_urgency_level)) {
                        $updateFields[] = "urgency_level = ?";
                        $updateParams[] = $new_urgency_level;
                        $updateTypes .= "s";
                    }

                    // Create comprehensive reschedule message
                    $reschedule_message = "Your service request has been rescheduled and requires your confirmation.";
                    if (!empty($new_preferred_date)) {
                        $formattedDate = date('M d, Y', strtotime($new_preferred_date));
                        $reschedule_message .= " New preferred date: $formattedDate.";
                    }
                    if (!empty($new_urgency_level)) {
                        $reschedule_message .= " New urgency level: " . ucfirst($new_urgency_level) . ".";
                    }
                    if (!empty($update_reason)) {
                        $reschedule_message .= " Reason: $update_reason";
                    }
                    $reschedule_message .= " Please confirm this new schedule in your service requests dashboard.";

                    $updateFields[] = "admin_response = ?";
                    $updateFields[] = "status = 'rescheduled'";
                    $updateFields[] = "updated_at = NOW()";
                    $updateParams[] = $reschedule_message;
                    $updateParams[] = $request_id;
                    $updateTypes .= "si";

                    $sql = "UPDATE service_requests SET " . implode(", ", $updateFields) . " WHERE request_id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param($updateTypes, ...$updateParams);

                    if ($stmt->execute()) {
                        $_SESSION['success_message'] = "Service request rescheduled successfully. Client will be notified to confirm the new schedule.";

                        // Send notification to client
                        $notificationMessage = "<p>Your service request #$request_id has been <strong>rescheduled</strong> and requires your confirmation.</p>";
                        if (!empty($new_preferred_date)) {
                            $formattedDate = date('M d, Y', strtotime($new_preferred_date));
                            $notificationMessage .= "<p><strong>New Preferred Date:</strong> $formattedDate</p>";
                        }
                        if (!empty($new_urgency_level)) {
                            $notificationMessage .= "<p><strong>New Urgency Level:</strong> " . ucfirst($new_urgency_level) . "</p>";
                        }
                        if (!empty($update_reason)) {
                            $notificationMessage .= "<p><strong>Reason for Reschedule:</strong> $update_reason</p>";
                        }
                        $notificationMessage .= "<p>Please confirm this new schedule in your service requests dashboard.</p>";
                        sendClientNotification($clientId, "Service Request Rescheduled", $notificationMessage, 'service_request');

                        // Redirect to refresh the page and show updated status
                        header("Location: " . getBaseUrl() . "?tab=service_requests&updated=1");
                        exit();
                    } else {
                        $_SESSION['error_message'] = "Failed to reschedule service request: " . $stmt->error;
                    }
                    $stmt->close();
                }
            } elseif ($action === 'mark_in_progress') {
                $progress_message = "Your service request is now in progress. The field worker will begin working on your request shortly.";
                $stmt = $conn->prepare("UPDATE service_requests SET status = 'in-progress', admin_response = ?, updated_at = NOW() WHERE request_id = ?");
                $stmt->bind_param("si", $progress_message, $request_id);

                if ($stmt->execute()) {
                    $_SESSION['success_message'] = "Service request marked as in-progress successfully.";

                    // Send notification to client
                    $notificationMessage = "<p>Your service request #$request_id is now <strong>in progress</strong>.</p>";
                    $notificationMessage .= "<p>The field worker will begin working on your request shortly.</p>";
                    sendClientNotification($clientId, "Service Request In Progress", $notificationMessage, 'service_request');

                    // Redirect to refresh the page and show updated status
                    header("Location: " . getBaseUrl() . "?tab=service_requests&updated=1");
                    exit();
                } else {
                    $_SESSION['error_message'] = "Failed to mark service request as in-progress: " . $stmt->error;
                }
                $stmt->close();
            } elseif ($action === 'mark_completed') {
                $completion_message = "Your service request has been completed successfully. Thank you for using our services!";
                $stmt = $conn->prepare("UPDATE service_requests SET status = 'completed', admin_response = ?, updated_at = NOW() WHERE request_id = ?");
                $stmt->bind_param("si", $completion_message, $request_id);

                if ($stmt->execute()) {
                    $_SESSION['success_message'] = "Service request marked as completed successfully.";

                    // Send notification to client
                    $notificationMessage = "<p>Your service request #$request_id has been <strong>completed</strong>.</p>";
                    $notificationMessage .= "<p>Thank you for using our services!</p>";
                    sendClientNotification($clientId, "Service Request Completed", $notificationMessage, 'service_request');

                    // Redirect to refresh the page and show updated status
                    header("Location: " . getBaseUrl() . "?tab=service_requests&updated=1");
                    exit();
                } else {
                    $_SESSION['error_message'] = "Failed to mark service request as completed: " . $stmt->error;
                }
                $stmt->close();
            }
        }
        // Handle appointment actions (approve, reject, reschedule)
        elseif (isset($_POST['appointment_action'])) {
            $appointment_id = filter_input(INPUT_POST, 'appointment_id', FILTER_VALIDATE_INT);
            $action = $_POST['appointment_action'];

            // Get client ID for notification
            $clientStmt = $conn->prepare("SELECT client_id FROM appointments WHERE appointment_id = ?");
            $clientStmt->bind_param("i", $appointment_id);
            $clientStmt->execute();
            $clientResult = $clientStmt->get_result();
            $clientId = $clientResult->fetch_assoc()['client_id'];
            $clientStmt->close();

            if ($action === 'approve') {
                $approval_notes = $_POST['approval_notes'] ?? '';

                // Create comprehensive approval message
                $approval_message = "Your appointment has been approved!";
                if (!empty($approval_notes)) {
                    $approval_message .= " Notes: $approval_notes";
                }

                $stmt = $conn->prepare("UPDATE appointments SET status = 'approved', reason_details = ? WHERE appointment_id = ?");
                $stmt->bind_param("si", $approval_message, $appointment_id);
                if ($stmt->execute()) {
                    $_SESSION['success_message'] = "Appointment approved successfully.";

                    // Send notification to client
                    $notificationMessage = "<p>Your appointment #$appointment_id has been <strong>approved</strong>.</p>";
                    if (!empty($approval_notes)) {
                        $notificationMessage .= "<p><strong>Notes:</strong> $approval_notes</p>";
                    }
                    sendClientNotification($clientId, "Appointment Approved", $notificationMessage, 'appointment');

                    // Send email notification
                    try {
                        require_once 'includes/RealEmailService.php';
                        $emailService = new RealEmailService($conn);
                        $emailResult = $emailService->sendAppointmentApproval($appointment_id);
                        if ($emailResult['success']) {
                            error_log("Email approval notification sent successfully to appointment ID: $appointment_id");
                        } else {
                            error_log("Email approval notification failed: " . $emailResult['message']);
                        }
                    } catch (Exception $e) {
                        error_log("Email approval notification error: " . $e->getMessage());
                    }
                } else {
                    $_SESSION['error_message'] = "Failed to approve appointment: " . $stmt->error;
                }
                $stmt->close();
            } elseif ($action === 'reject') {
                $rejection_reason = trim($_POST['rejection_reason'] ?? '');
                if (empty($rejection_reason)) {
                    $_SESSION['error_message'] = "Please provide a reason for rejection.";
                } else {
                    // Create comprehensive rejection message
                    $rejection_message = "Your appointment has been rejected. Reason: $rejection_reason";

                    $stmt = $conn->prepare("UPDATE appointments SET status = 'rejected', reason_details = ? WHERE appointment_id = ?");
                    $stmt->bind_param("si", $rejection_message, $appointment_id);
                    if ($stmt->execute()) {
                        $_SESSION['success_message'] = "Appointment rejected successfully.";

                        // Send notification to client
                        $notificationMessage = "<p>Your appointment #$appointment_id has been <strong>rejected</strong>.</p>";
                        $notificationMessage .= "<p><strong>Reason:</strong> $rejection_reason</p>";
                        sendClientNotification($clientId, "Appointment Rejected", $notificationMessage, 'appointment');

                        // Send email notification
                        try {
                            require_once 'includes/RealEmailService.php';
                            $emailService = new RealEmailService($conn);
                            $emailResult = $emailService->sendAppointmentRejection($appointment_id, $rejection_reason);
                            if ($emailResult['success']) {
                                error_log("Email rejection notification sent successfully to appointment ID: $appointment_id");
                            } else {
                                error_log("Email rejection notification failed: " . $emailResult['message']);
                            }
                        } catch (Exception $e) {
                            error_log("Email rejection notification error: " . $e->getMessage());
                        }
                    } else {
                        $_SESSION['error_message'] = "Failed to reject appointment: " . $stmt->error;
                    }
                    $stmt->close();
                }
            } elseif ($action === 'reschedule') {
                $new_date = $_POST['reschedule_date'] ?? '';
                $new_time = $_POST['reschedule_time'] ?? '';
                $reschedule_reason = $_POST['reschedule_reason'] ?? '';

                if (empty($new_date) || empty($new_time)) {
                    $_SESSION['error_message'] = "Please provide both date and time for rescheduling.";
                } else {
                    // Validate it's a weekday
                    $dayOfWeek = date('N', strtotime($new_date));
                    if ($dayOfWeek >= 6) {
                        $_SESSION['error_message'] = 'Appointments can only be scheduled on weekdays (Monday-Friday).';
                    } else {
                        // Validate time is within office hours (7:30 AM - 5:00 PM)
                        $appointment_time_obj = new DateTime($new_time);
                        $start_time = new DateTime('07:30:00');
                        $end_time = new DateTime('17:00:00');

                        if ($appointment_time_obj < $start_time || $appointment_time_obj > $end_time) {
                            $_SESSION['error_message'] = 'Appointments must be between 7:30 AM and 5:00 PM.';
                        } else {
                            // Update status to rescheduled and store the new date/time
                            $formattedDate = date('M d, Y', strtotime($new_date));
                            $formattedTime = date('h:i A', strtotime($new_time));

                            // Create comprehensive reschedule message
                            $reschedule_message = "Appointment has been rescheduled to $formattedDate at $formattedTime.";
                            if (!empty($reschedule_reason)) {
                                $reschedule_message .= " Reason: $reschedule_reason";
                            }

                            $stmt = $conn->prepare("UPDATE appointments SET status = 'rescheduled', appointment_date = ?, appointment_time = ?, reason_details = ? WHERE appointment_id = ?");
                            $stmt->bind_param("sssi", $new_date, $new_time, $reschedule_message, $appointment_id);
                            if ($stmt->execute()) {
                                $_SESSION['success_message'] = "Appointment rescheduled successfully.";

                                // Send notification to client
                                $notificationMessage = "<p>Your appointment #$appointment_id has been <strong>rescheduled</strong>.</p>";
                                $notificationMessage .= "<p><strong>New Date:</strong> $formattedDate</p>";
                                $notificationMessage .= "<p><strong>New Time:</strong> $formattedTime</p>";
                                if (!empty($reschedule_reason)) {
                                    $notificationMessage .= "<p><strong>Reason:</strong> $reschedule_reason</p>";
                                }
                                $notificationMessage .= "<p>Please confirm this new schedule in your appointments dashboard.</p>";
                                sendClientNotification($clientId, "Appointment Rescheduled", $notificationMessage, 'appointment');

                                // Send email notification
                                try {
                                    require_once 'includes/RealEmailService.php';
                                    $emailService = new RealEmailService($conn);
                                    $emailResult = $emailService->sendAppointmentReschedule($appointment_id, $new_date, $new_time);
                                    if ($emailResult['success']) {
                                        error_log("Email reschedule notification sent successfully to appointment ID: $appointment_id");
                                    } else {
                                        error_log("Email reschedule notification failed: " . $emailResult['message']);
                                    }
                                } catch (Exception $e) {
                                    error_log("Email reschedule notification error: " . $e->getMessage());
                                }
                            } else {
                                $_SESSION['error_message'] = "Failed to reschedule appointment: " . $stmt->error;
                            }
                            $stmt->close();
                        }
                    }
                }
            } elseif ($action === 'mark-in-progress') {
                $progress_notes = $_POST['progress_notes'] ?? 'Appointment is now in progress. Please proceed to the office.';
                $stmt = $conn->prepare("UPDATE appointments SET status = 'in-progress', reason_details = ? WHERE appointment_id = ?");
                $stmt->bind_param("si", $progress_notes, $appointment_id);
                if ($stmt->execute()) {
                    $_SESSION['success_message'] = "Appointment marked as in-progress successfully.";

                    // Send notification to client
                    $notificationMessage = "<p>Your appointment #$appointment_id is now <strong>in progress</strong>.</p>";
                    $notificationMessage .= "<p>Please proceed to the office for your appointment.</p>";
                    sendClientNotification($clientId, "Appointment In Progress", $notificationMessage, 'appointment');
                } else {
                    $_SESSION['error_message'] = "Failed to mark appointment as in-progress: " . $stmt->error;
                }
                $stmt->close();
            } elseif ($action === 'mark-completed') {
                $completion_notes = $_POST['completion_notes'] ?? 'Appointment has been completed successfully.';
                $stmt = $conn->prepare("UPDATE appointments SET status = 'completed', reason_details = ? WHERE appointment_id = ?");
                $stmt->bind_param("si", $completion_notes, $appointment_id);
                if ($stmt->execute()) {
                    $_SESSION['success_message'] = "Appointment marked as completed successfully.";

                    // Send notification to client
                    $notificationMessage = "<p>Your appointment #$appointment_id has been <strong>completed</strong>.</p>";
                    $notificationMessage .= "<p>Thank you for visiting us!</p>";
                    sendClientNotification($clientId, "Appointment Completed", $notificationMessage, 'appointment');
                } else {
                    $_SESSION['error_message'] = "Failed to mark appointment as completed: " . $stmt->error;
                }
                $stmt->close();
            }
        }
        // Update Water Test Request
        elseif (isset($_POST['update_water_test'])) {
            $request_id = filter_input(INPUT_POST, 'request_id', FILTER_VALIDATE_INT);
            $status = trim($_POST['status'] ?? 'pending');
            $notes = trim($_POST['admin_notes'] ?? '');

            // Get client ID for notification
            $clientStmt = $conn->prepare("SELECT client_id FROM water_test_requests WHERE id = ?");
            $clientStmt->bind_param("i", $request_id);
            $clientStmt->execute();
            $clientResult = $clientStmt->get_result();
            $clientId = $clientResult->fetch_assoc()['client_id'];
            $clientStmt->close();

            $stmt = $conn->prepare("UPDATE water_test_requests SET status = ?, admin_notes = ? WHERE id = ?");
            $stmt->bind_param("ssi", $status, $notes, $request_id);

            if ($stmt->execute()) {
                $_SESSION['success_message'] = "Water Test Request updated successfully.";

                // Send notification to client
                $notificationMessage = "<p>Your water test request #$request_id status has been updated to: <strong>" . ucfirst($status) . "</strong>.</p>";
                if (!empty($notes)) {
                    $notificationMessage .= "<p><strong>Admin Notes:</strong> $notes</p>";
                }
                sendClientNotification($clientId, "Water Test Request Update", $notificationMessage);
            } else {
                $_SESSION['error_message'] = "Error: " . $stmt->error;
            }
            $stmt->close();
        }
        // Update Concern
        elseif (isset($_POST['update_concern'])) {
            // Debug logging
            error_log("Update concern triggered");
            error_log("POST data: " . print_r($_POST, true));

            $concern_id = filter_input(INPUT_POST, 'concern_id', FILTER_VALIDATE_INT);
            $status = trim($_POST['status'] ?? 'pending');
            $urgency = trim($_POST['urgency'] ?? '');
            $resolution_notes = trim($_POST['resolution_notes'] ?? '');
            $admin_notes = trim($_POST['admin_notes'] ?? '');
            $estimated_resolution_date = trim($_POST['estimated_resolution_date'] ?? '');
            $assigned_to = trim($_POST['assigned_to'] ?? '');
            $notify_client = isset($_POST['notify_client']);

            error_log("Processed data - concern_id: $concern_id, status: $status, urgency: $urgency");

            if (!$concern_id) {
                $_SESSION['error_message'] = "Invalid concern ID provided.";
            } else {
                // Get client ID and current concern details for notification
                $clientStmt = $conn->prepare("SELECT client_id, concern_type, status as current_status, urgency as current_urgency FROM client_concerns WHERE id = ?");
                $clientStmt->bind_param("i", $concern_id);
                $clientStmt->execute();
                $clientResult = $clientStmt->get_result();

                if ($clientResult->num_rows > 0) {
                    $concernData = $clientResult->fetch_assoc();
                    $clientId = $concernData['client_id'];
                    $currentStatus = $concernData['current_status'];
                    $currentUrgency = $concernData['current_urgency'];
                    $concernType = $concernData['concern_type'];

                    $clientStmt->close();

                    // Prepare the update query with additional fields
                    $updateFields = "status = ?, urgency = ?, resolution_notes = ?, admin_notes = ?, updated_at = NOW()";
                    $updateParams = [$status, $urgency, $resolution_notes, $admin_notes];
                    $updateTypes = "ssss";

                    // Add optional fields if provided
                    if (!empty($estimated_resolution_date)) {
                        $updateFields .= ", estimated_resolution_date = ?";
                        $updateParams[] = $estimated_resolution_date;
                        $updateTypes .= "s";
                    }

                    if (!empty($assigned_to)) {
                        $updateFields .= ", assigned_to = ?";
                        $updateParams[] = $assigned_to;
                        $updateTypes .= "s";
                    }

                    $updateParams[] = $concern_id;
                    $updateTypes .= "i";

                    $sql = "UPDATE client_concerns SET $updateFields WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param($updateTypes, ...$updateParams);

                    if ($stmt->execute()) {
                        $_SESSION['success_message'] = "Concern updated successfully.";

                        // Send notification if requested and if there are changes
                        if ($notify_client) {
                            $notificationMessage = "<p>Your concern #$concern_id ($concernType) has been updated:</p>";
                            $notificationMessage .= "<p><strong>Status:</strong> " . ucfirst($status) . "</p>";
                            $notificationMessage .= "<p><strong>Urgency:</strong> " . ucfirst($urgency) . "</p>";

                            if (!empty($resolution_notes)) {
                                $notificationMessage .= "<p><strong>Resolution Notes:</strong> $resolution_notes</p>";
                            }

                            if (!empty($estimated_resolution_date)) {
                                $formattedDate = date('M d, Y', strtotime($estimated_resolution_date));
                                $notificationMessage .= "<p><strong>Estimated Resolution Date:</strong> $formattedDate</p>";
                            }

                            if (!empty($assigned_to)) {
                                $notificationMessage .= "<p><strong>Assigned To:</strong> $assigned_to</p>";
                            }

                            sendClientNotification($clientId, "Concern Update", $notificationMessage, 'concern');
                        }
                    } else {
                        $_SESSION['error_message'] = "Error updating concern: " . $stmt->error;
                        error_log("Concern update error: " . $stmt->error);
                    }
                    $stmt->close();
                } else {
                    $_SESSION['error_message'] = "Concern not found.";
                }
            }
        }
        // Update Payment
        elseif (isset($_POST['update_payment'])) {
            $payment_id = filter_input(INPUT_POST, 'payment_id', FILTER_VALIDATE_INT);
            $status = trim($_POST['status'] ?? 'pending');
            $notes = trim($_POST['admin_notes'] ?? '');

            // Get client ID for notification
            $clientStmt = $conn->prepare("SELECT client_id FROM payments WHERE payment_id = ?");
            $clientStmt->bind_param("i", $payment_id);
            $clientStmt->execute();
            $clientResult = $clientStmt->get_result();
            $clientId = $clientResult->fetch_assoc()['client_id'];
            $clientStmt->close();

            $stmt = $conn->prepare("UPDATE payments SET status = ?, admin_notes = ? WHERE payment_id = ?");
            $stmt->bind_param("ssi", $status, $notes, $payment_id);

            if ($stmt->execute()) {
                $_SESSION['success_message'] = "Payment updated successfully.";

                // Send notification to client
                $notificationMessage = "<p>Your payment #$payment_id status has been updated to: <strong>" . ucfirst($status) . "</strong>.</p>";
                if (!empty($notes)) {
                    $notificationMessage .= "<p><strong>Admin Notes:</strong> $notes</p>";
                }
                sendClientNotification($clientId, "Payment Status Update", $notificationMessage);
            } else {
                $_SESSION['error_message'] = "Error: " . $stmt->error;
            }
            $stmt->close();
        }

        // Handle concern escalation (add this to your POST handling section)
        elseif (isset($_POST['escalate_concern'])) {
            $concern_id = filter_input(INPUT_POST, 'concern_id', FILTER_VALIDATE_INT);
            $priority = trim($_POST['priority'] ?? 'medium');
            $assigned_team = trim($_POST['assigned_team'] ?? '');
            $escalation_notes = trim($_POST['escalation_notes'] ?? '');

            // Get concern details
            $concernStmt = $conn->prepare("
        SELECT cc.*, c.name as client_name, c.email as client_email, c.contact_number as client_phone
        FROM client_concerns cc 
        JOIN clients c ON cc.client_id = c.client_id 
        WHERE cc.id = ?
    ");
            $concernStmt->bind_param("i", $concern_id);
            $concernStmt->execute();
            $concernResult = $concernStmt->get_result();

            if ($concernResult->num_rows > 0) {
                $concern = $concernResult->fetch_assoc();
                $clientId = $concern['client_id'];

                // Create a service request from the concern
                $serviceType = 'Concern Escalation: ' . $concern['concern_type'];
                $description = "Escalated from concern #$concern_id: " . $concern['description'];

                if (!empty($escalation_notes)) {
                    $description .= "\n\nEscalation Notes: " . $escalation_notes;
                }

                // Insert the service request
                $stmt = $conn->prepare("
            INSERT INTO service_requests 
            (client_id, service_type, description, urgency_level, preferred_date, status, created_at, updated_at) 
            VALUES (?, ?, ?, ?, NOW(), 'pending', NOW(), NOW())
        ");
                $stmt->bind_param("isss", $clientId, $serviceType, $description, $priority);

                if ($stmt->execute()) {
                    $serviceRequestId = $conn->insert_id;

                    // Update the concern status to indicate it's been escalated
                    $updateStmt = $conn->prepare("
                UPDATE client_concerns 
                SET status = 'escalated', admin_notes = CONCAT(IFNULL(admin_notes, ''), '\n\nEscalated to service request #$serviceRequestId on ', NOW()) 
                WHERE id = ?
            ");
                    $updateStmt->bind_param("i", $concern_id);
                    $updateStmt->execute();
                    $updateStmt->close();

                    $_SESSION['success_message'] = "Concern #$concern_id has been successfully escalated to service request #$serviceRequestId";
                    $_SESSION['redirect_to_service_request'] = true;

                    // Send notification to client
                    $notificationMessage = "<p>Your concern #$concern_id has been escalated to a service request (#$serviceRequestId).</p>";
                    if (!empty($escalation_notes)) {
                        $notificationMessage .= "<p><strong>Escalation Notes:</strong> $escalation_notes</p>";
                    }
                    sendClientNotification($clientId, "Concern Escalated", $notificationMessage, 'concern');
                } else {
                    $_SESSION['error_message'] = "Error creating service request: " . $stmt->error;
                }
                $stmt->close();
            } else {
                $_SESSION['error_message'] = "Concern not found.";
            }
            $concernStmt->close();

            // Redirect back to concerns tab
            header("Location: " . getBaseUrl() . "?tab=concerns");
            exit();
        }
        // Update Field Worker
        elseif (isset($_POST['update_field_worker'])) {
            $worker_id = filter_input(INPUT_POST, 'worker_id', FILTER_VALIDATE_INT);
            $username = trim($_POST['username'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $status = in_array($_POST['status'], ['active', 'inactive']) ? $_POST['status'] : 'active';

            $stmt = $conn->prepare("UPDATE field_worker SET username = ?, email = ?, phone = ?, status = ? WHERE field_worker_id = ?");
            $stmt->bind_param("ssssi", $username, $email, $phone, $status, $worker_id);

            if ($stmt->execute()) {
                $_SESSION['success_message'] = "Field Worker updated successfully.";
            } else {
                $_SESSION['error_message'] = "Error: " . $stmt->error;
            }
            $stmt->close();
        }
        // Add Field Worker
        elseif (isset($_POST['add_field_worker'])) {
            $username = trim($_POST['username'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $status = 'active';

            // Check if username or email already exists
            $checkStmt = $conn->prepare("SELECT field_worker_id FROM field_worker WHERE username = ? OR email = ?");
            $checkStmt->bind_param("ss", $username, $email);
            $checkStmt->execute();
            $result = $checkStmt->get_result();

            if ($result->num_rows > 0) {
                $_SESSION['error_message'] = "Username or email already exists.";
            } else {
                $stmt = $conn->prepare("INSERT INTO field_worker (username, email, phone, status) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $username, $email, $phone, $status);

                if ($stmt->execute()) {
                    $_SESSION['success_message'] = "Field Worker added successfully.";
                } else {
                    $_SESSION['error_message'] = "Error: " . $stmt->error;
                }
                $stmt->close();
            }
            $checkStmt->close();
        }
        // Delete Field Worker
        elseif (isset($_POST['delete_field_worker'])) {
            $worker_id = filter_input(INPUT_POST, 'worker_id', FILTER_VALIDATE_INT);

            // Check if worker has assigned service requests
            $checkStmt = $conn->prepare("SELECT COUNT(*) as assignment_count FROM service_assignments WHERE worker_id = ?");
            $checkStmt->bind_param("i", $worker_id);
            $checkStmt->execute();
            $result = $checkStmt->get_result();
            $assignmentCount = $result->fetch_assoc()['assignment_count'];

            if ($assignmentCount > 0) {
                $_SESSION['error_message'] = "Cannot delete field worker. They have $assignmentCount assigned service request(s).";
            } else {
                $stmt = $conn->prepare("DELETE FROM field_worker WHERE field_worker_id = ?");
                $stmt->bind_param("i", $worker_id);

                if ($stmt->execute()) {
                    $_SESSION['success_message'] = "Field Worker deleted successfully.";
                } else {
                    $_SESSION['error_message'] = "Error: " . $stmt->error;
                }
                $stmt->close();
            }
            $checkStmt->close();
        }
        // Update Admin
        elseif (isset($_POST['update_admin'])) {
            $admin_id = filter_input(INPUT_POST, 'admin_id', FILTER_VALIDATE_INT);
            $username = trim($_POST['username'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $role = in_array($_POST['role'], ['admin', 'super_admin']) ? $_POST['role'] : 'admin';
            $status = in_array($_POST['status'], ['active', 'inactive']) ? $_POST['status'] : 'active';

            $stmt = $conn->prepare("UPDATE admin_users SET username = ?, email = ?, role = ?, status = ? WHERE admin_id = ?");
            $stmt->bind_param("ssssi", $username, $email, $role, $status, $admin_id);

            if ($stmt->execute()) {
                $_SESSION['success_message'] = "Admin updated successfully.";
            } else {
                $_SESSION['error_message'] = "Error: " . $stmt->error;
            }
            $stmt->close();
        }
        // Add Admin
        elseif (isset($_POST['add_admin'])) {
            $username = trim($_POST['username'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = password_hash('defaultpassword123', PASSWORD_DEFAULT);
            $role = in_array($_POST['role'], ['admin', 'super_admin']) ? $_POST['role'] : 'admin';
            $status = 'active';

            // Check if username or email already exists
            $checkStmt = $conn->prepare("SELECT admin_id FROM admin_users WHERE username = ? OR email = ?");
            $checkStmt->bind_param("ss", $username, $email);
            $checkStmt->execute();
            $result = $checkStmt->get_result();

            if ($result->num_rows > 0) {
                $_SESSION['error_message'] = "Username or email already exists.";
            } else {
                $stmt = $conn->prepare("INSERT INTO admin_users (username, email, password, role, status) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("sssss", $username, $email, $password, $role, $status);

                if ($stmt->execute()) {
                    $_SESSION['success_message'] = "Admin added successfully. Default password: defaultpassword123";
                } else {
                    $_SESSION['error_message'] = "Error: " . $stmt->error;
                }
                $stmt->close();
            }
            $checkStmt->close();
        }
        // Delete Admin
        elseif (isset($_POST['delete_admin'])) {
            $admin_id = filter_input(INPUT_POST, 'admin_id', FILTER_VALIDATE_INT);

            // Prevent deleting own account
            if ($admin_id == $_SESSION['admin_id']) {
                $_SESSION['error_message'] = "You cannot delete your own account.";
            } else {
                $stmt = $conn->prepare("DELETE FROM admin_users WHERE admin_id = ?");
                $stmt->bind_param("i", $admin_id);

                if ($stmt->execute()) {
                    $_SESSION['success_message'] = "Admin deleted successfully.";
                } else {
                    $_SESSION['error_message'] = "Error: " . $stmt->error;
                }
                $stmt->close();
            }
        }
        // Update System Settings
        elseif (isset($_POST['update_settings'])) {
            $setting_name = trim($_POST['setting_name'] ?? '');
            $setting_value = trim($_POST['setting_value'] ?? '');

            // Check if setting exists
            $checkStmt = $conn->prepare("SELECT setting_name FROM system_settings WHERE setting_name = ?");
            $checkStmt->bind_param("s", $setting_name);
            $checkStmt->execute();
            $result = $checkStmt->get_result();

            if ($result->num_rows > 0) {
                // Update existing setting
                $stmt = $conn->prepare("UPDATE system_settings SET setting_value = ? WHERE setting_name = ?");
                $stmt->bind_param("ss", $setting_value, $setting_name);
            } else {
                // Insert new setting
                $stmt = $conn->prepare("INSERT INTO system_settings (setting_name, setting_value) VALUES (?, ?)");
                $stmt->bind_param("ss", $setting_name, $setting_value);
            }

            if ($stmt->execute()) {
                $_SESSION['success_message'] = "System setting updated successfully.";
            } else {
                $_SESSION['error_message'] = "Error: " . $stmt->error;
            }
            $stmt->close();
            $checkStmt->close();
        }
        // Delete System Setting
        elseif (isset($_POST['delete_setting'])) {
            $setting_name = trim($_POST['setting_name'] ?? '');

            $stmt = $conn->prepare("DELETE FROM system_settings WHERE setting_name = ?");
            $stmt->bind_param("s", $setting_name);

            if ($stmt->execute()) {
                $_SESSION['success_message'] = "System setting deleted successfully.";
            } else {
                $_SESSION['error_message'] = "Error: " . $stmt->error;
            }
            $stmt->close();
        }
        // Send Broadcast Notification
        elseif (isset($_POST['send_broadcast'])) {
            $subject = trim($_POST['broadcast_subject'] ?? '');
            $message = trim($_POST['broadcast_message'] ?? '');
            $target_audience = $_POST['target_audience'] ?? 'all';

            if (empty($subject) || empty($message)) {
                $_SESSION['error_message'] = "Please provide both subject and message for the broadcast.";
            } else {
                // Get target clients based on audience selection
                if ($target_audience === 'all') {
                    $clientQuery = "SELECT client_id, email, name FROM clients WHERE status = 'active'";
                    $stmt = $conn->prepare($clientQuery);
                } elseif ($target_audience === 'with_service_requests') {
                    $clientQuery = "SELECT DISTINCT c.client_id, c.email, c.name 
                                  FROM clients c 
                                  JOIN service_requests sr ON c.client_id = sr.client_id 
                                  WHERE c.status = 'active'";
                    $stmt = $conn->prepare($clientQuery);
                } elseif ($target_audience === 'with_pending_payments') {
                    $clientQuery = "SELECT DISTINCT c.client_id, c.email, c.name 
                                  FROM clients c 
                                  JOIN payments p ON c.client_id = p.client_id 
                                  WHERE c.status = 'active' AND p.status = 'pending'";
                    $stmt = $conn->prepare($clientQuery);
                }

                $stmt->execute();
                $result = $stmt->get_result();
                $sentCount = 0;
                $failedCount = 0;

                while ($client = $result->fetch_assoc()) {
                    $notificationMessage = "<p>$message</p>";
                    $success = sendClientNotification($client['client_id'], $subject, $notificationMessage, 'broadcast');
                    if ($success) {
                        $sentCount++;
                    } else {
                        $failedCount++;
                    }
                }

                $stmt->close();

                if ($sentCount > 0) {
                    $_SESSION['success_message'] = "Broadcast sent successfully to $sentCount clients.";
                    if ($failedCount > 0) {
                        $_SESSION['success_message'] .= " Failed to send to $failedCount clients.";
                    }
                } else {
                    $_SESSION['error_message'] = "Failed to send broadcast to any clients.";
                }
            }
        }
        // Send Individual Notification
        elseif (isset($_POST['send_individual_notification'])) {
            $client_id = filter_input(INPUT_POST, 'client_id', FILTER_VALIDATE_INT);
            $subject = trim($_POST['notification_subject'] ?? '');
            $message = trim($_POST['notification_message'] ?? '');

            if (empty($subject) || empty($message)) {
                $_SESSION['error_message'] = "Please provide both subject and message for the notification.";
            } else {
                $notificationMessage = "<p>$message</p>";
                $success = sendClientNotification($client_id, $subject, $notificationMessage, 'individual');

                if ($success) {
                    $_SESSION['success_message'] = "Notification sent successfully to client.";
                } else {
                    $_SESSION['error_message'] = "Failed to send notification to client.";
                }
            }
        }
        // Handle file upload for service request
        elseif (isset($_POST['upload_service_request_file'])) {
            $request_id = filter_input(INPUT_POST, 'request_id', FILTER_VALIDATE_INT);
            $file_type = trim($_POST['file_type'] ?? '');

            if (isset($_FILES['service_request_file']) && $_FILES['service_request_file']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['service_request_file'];
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf', 'text/plain'];
                $max_size = 5 * 1024 * 1024; // 5MB

                if (!in_array($file['type'], $allowed_types)) {
                    $_SESSION['error_message'] = "Invalid file type. Allowed types: JPEG, PNG, GIF, PDF, TXT.";
                } elseif ($file['size'] > $max_size) {
                    $_SESSION['error_message'] = "File size too large. Maximum size is 5MB.";
                } else {
                    // Create uploads directory if it doesn't exist
                    $upload_dir = 'uploads/service_requests/';
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }

                    // Generate unique filename
                    $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                    $filename = uniqid() . '_' . $request_id . '.' . $file_extension;
                    $filepath = $upload_dir . $filename;

                    if (move_uploaded_file($file['tmp_name'], $filepath)) {
                        // Store file info in database
                        $stmt = $conn->prepare("INSERT INTO service_request_files (request_id, filename, original_name, file_type, file_path, uploaded_at) VALUES (?, ?, ?, ?, ?, NOW())");
                        $stmt->bind_param("issss", $request_id, $filename, $file['name'], $file_type, $filepath);

                        if ($stmt->execute()) {
                            $_SESSION['success_message'] = "File uploaded successfully.";
                        } else {
                            $_SESSION['error_message'] = "Error saving file information: " . $stmt->error;
                            // Clean up the uploaded file
                            unlink($filepath);
                        }
                        $stmt->close();
                    } else {
                        $_SESSION['error_message'] = "Failed to upload file.";
                    }
                }
            } else {
                $_SESSION['error_message'] = "Please select a valid file to upload.";
            }
        }
        // Delete service request file
        elseif (isset($_POST['delete_service_request_file'])) {
            $file_id = filter_input(INPUT_POST, 'file_id', FILTER_VALIDATE_INT);

            // Get file info first
            $stmt = $conn->prepare("SELECT file_path FROM service_request_files WHERE id = ?");
            $stmt->bind_param("i", $file_id);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $file = $result->fetch_assoc();
                $file_path = $file['file_path'];

                // Delete file from filesystem
                if (file_exists($file_path)) {
                    unlink($file_path);
                }

                // Delete record from database
                $delete_stmt = $conn->prepare("DELETE FROM service_request_files WHERE id = ?");
                $delete_stmt->bind_param("i", $file_id);

                if ($delete_stmt->execute()) {
                    $_SESSION['success_message'] = "File deleted successfully.";
                } else {
                    $_SESSION['error_message'] = "Error deleting file record: " . $delete_stmt->error;
                }
                $delete_stmt->close();
            } else {
                $_SESSION['error_message'] = "File not found.";
            }
            $stmt->close();
        }
        // Handle file upload for water test request
        elseif (isset($_POST['upload_water_test_file'])) {
            $request_id = filter_input(INPUT_POST, 'request_id', FILTER_VALIDATE_INT);
            $file_type = trim($_POST['file_type'] ?? '');

            if (isset($_FILES['water_test_file']) && $_FILES['water_test_file']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['water_test_file'];
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf', 'text/plain'];
                $max_size = 5 * 1024 * 1024; // 5MB

                if (!in_array($file['type'], $allowed_types)) {
                    $_SESSION['error_message'] = "Invalid file type. Allowed types: JPEG, PNG, GIF, PDF, TXT.";
                } elseif ($file['size'] > $max_size) {
                    $_SESSION['error_message'] = "File size too large. Maximum size is 5MB.";
                } else {
                    // Create uploads directory if it doesn't exist
                    $upload_dir = 'uploads/water_tests/';
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }

                    // Generate unique filename
                    $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                    $filename = uniqid() . '_' . $request_id . '.' . $file_extension;
                    $filepath = $upload_dir . $filename;

                    if (move_uploaded_file($file['tmp_name'], $filepath)) {
                        // Store file info in database
                        $stmt = $conn->prepare("INSERT INTO water_test_files (request_id, filename, original_name, file_type, file_path, uploaded_at) VALUES (?, ?, ?, ?, ?, NOW())");
                        $stmt->bind_param("issss", $request_id, $filename, $file['name'], $file_type, $filepath);

                        if ($stmt->execute()) {
                            $_SESSION['success_message'] = "File uploaded successfully.";
                        } else {
                            $_SESSION['error_message'] = "Error saving file information: " . $stmt->error;
                            // Clean up the uploaded file
                            unlink($filepath);
                        }
                        $stmt->close();
                    } else {
                        $_SESSION['error_message'] = "Failed to upload file.";
                    }
                }
            } else {
                $_SESSION['error_message'] = "Please select a valid file to upload.";
            }
        }
        // Delete water test file
        elseif (isset($_POST['delete_water_test_file'])) {
            $file_id = filter_input(INPUT_POST, 'file_id', FILTER_VALIDATE_INT);

            // Get file info first
            $stmt = $conn->prepare("SELECT file_path FROM water_test_files WHERE id = ?");
            $stmt->bind_param("i", $file_id);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $file = $result->fetch_assoc();
                $file_path = $file['file_path'];

                // Delete file from filesystem
                if (file_exists($file_path)) {
                    unlink($file_path);
                }

                // Delete record from database
                $delete_stmt = $conn->prepare("DELETE FROM water_test_files WHERE id = ?");
                $delete_stmt->bind_param("i", $file_id);

                if ($delete_stmt->execute()) {
                    $_SESSION['success_message'] = "File deleted successfully.";
                } else {
                    $_SESSION['error_message'] = "Error deleting file record: " . $delete_stmt->error;
                }
                $delete_stmt->close();
            } else {
                $_SESSION['error_message'] = "File not found.";
            }
            $stmt->close();
        }
        // Handle file upload for concern
        elseif (isset($_POST['upload_concern_file'])) {
            $concern_id = filter_input(INPUT_POST, 'concern_id', FILTER_VALIDATE_INT);
            $file_type = trim($_POST['file_type'] ?? '');

            if (isset($_FILES['concern_file']) && $_FILES['concern_file']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['concern_file'];
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf', 'text/plain'];
                $max_size = 5 * 1024 * 1024; // 5MB

                if (!in_array($file['type'], $allowed_types)) {
                    $_SESSION['error_message'] = "Invalid file type. Allowed types: JPEG, PNG, GIF, PDF, TXT.";
                } elseif ($file['size'] > $max_size) {
                    $_SESSION['error_message'] = "File size too large. Maximum size is 5MB.";
                } else {
                    // Create uploads directory if it doesn't exist
                    $upload_dir = 'uploads/concerns/';
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }

                    // Generate unique filename
                    $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                    $filename = uniqid() . '_' . $concern_id . '.' . $file_extension;
                    $filepath = $upload_dir . $filename;

                    if (move_uploaded_file($file['tmp_name'], $filepath)) {
                        // Store file info in database
                        $stmt = $conn->prepare("INSERT INTO concern_files (concern_id, filename, original_name, file_type, file_path, uploaded_at) VALUES (?, ?, ?, ?, ?, NOW())");
                        $stmt->bind_param("issss", $concern_id, $filename, $file['name'], $file_type, $filepath);

                        if ($stmt->execute()) {
                            $_SESSION['success_message'] = "File uploaded successfully.";
                        } else {
                            $_SESSION['error_message'] = "Error saving file information: " . $stmt->error;
                            // Clean up the uploaded file
                            unlink($filepath);
                        }
                        $stmt->close();
                    } else {
                        $_SESSION['error_message'] = "Failed to upload file.";
                    }
                }
            } else {
                $_SESSION['error_message'] = "Please select a valid file to upload.";
            }
        }
        // Delete concern file
        elseif (isset($_POST['delete_concern_file'])) {
            $file_id = filter_input(INPUT_POST, 'file_id', FILTER_VALIDATE_INT);

            // Get file info first
            $stmt = $conn->prepare("SELECT file_path FROM concern_files WHERE id = ?");
            $stmt->bind_param("i", $file_id);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $file = $result->fetch_assoc();
                $file_path = $file['file_path'];

                // Delete file from filesystem
                if (file_exists($file_path)) {
                    unlink($file_path);
                }

                // Delete record from database
                $delete_stmt = $conn->prepare("DELETE FROM concern_files WHERE id = ?");
                $delete_stmt->bind_param("i", $file_id);

                if ($delete_stmt->execute()) {
                    $_SESSION['success_message'] = "File deleted successfully.";
                } else {
                    $_SESSION['error_message'] = "Error deleting file record: " . $delete_stmt->error;
                }
                $delete_stmt->close();
            } else {
                $_SESSION['error_message'] = "File not found.";
            }
            $stmt->close();
        }
        // Handle file upload for payment
        elseif (isset($_POST['upload_payment_file'])) {
            $payment_id = filter_input(INPUT_POST, 'payment_id', FILTER_VALIDATE_INT);
            $file_type = trim($_POST['file_type'] ?? '');

            if (isset($_FILES['payment_file']) && $_FILES['payment_file']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['payment_file'];
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf'];
                $max_size = 5 * 1024 * 1024; // 5MB

                if (!in_array($file['type'], $allowed_types)) {
                    $_SESSION['error_message'] = "Invalid file type. Allowed types: JPEG, PNG, GIF, PDF.";
                } elseif ($file['size'] > $max_size) {
                    $_SESSION['error_message'] = "File size too large. Maximum size is 5MB.";
                } else {
                    // Create uploads directory if it doesn't exist
                    $upload_dir = 'uploads/payments/';
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }

                    // Generate unique filename
                    $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                    $filename = uniqid() . '_' . $payment_id . '.' . $file_extension;
                    $filepath = $upload_dir . $filename;

                    if (move_uploaded_file($file['tmp_name'], $filepath)) {
                        // Store file info in database
                        $stmt = $conn->prepare("INSERT INTO payment_files (payment_id, filename, original_name, file_type, file_path, uploaded_at) VALUES (?, ?, ?, ?, ?, NOW())");
                        $stmt->bind_param("issss", $payment_id, $filename, $file['name'], $file_type, $filepath);

                        if ($stmt->execute()) {
                            $_SESSION['success_message'] = "File uploaded successfully.";
                        } else {
                            $_SESSION['error_message'] = "Error saving file information: " . $stmt->error;
                            // Clean up the uploaded file
                            unlink($filepath);
                        }
                        $stmt->close();
                    } else {
                        $_SESSION['error_message'] = "Failed to upload file.";
                    }
                }
            } else {
                $_SESSION['error_message'] = "Please select a valid file to upload.";
            }
        }
        // Delete payment file
        elseif (isset($_POST['delete_payment_file'])) {
            $file_id = filter_input(INPUT_POST, 'file_id', FILTER_VALIDATE_INT);

            // Get file info first
            $stmt = $conn->prepare("SELECT file_path FROM payment_files WHERE id = ?");
            $stmt->bind_param("i", $file_id);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $file = $result->fetch_assoc();
                $file_path = $file['file_path'];

                // Delete file from filesystem
                if (file_exists($file_path)) {
                    unlink($file_path);
                }

                // Delete record from database
                $delete_stmt = $conn->prepare("DELETE FROM payment_files WHERE id = ?");
                $delete_stmt->bind_param("i", $file_id);

                if ($delete_stmt->execute()) {
                    $_SESSION['success_message'] = "File deleted successfully.";
                } else {
                    $_SESSION['error_message'] = "Error deleting file record: " . $delete_stmt->error;
                }
                $delete_stmt->close();
            } else {
                $_SESSION['error_message'] = "File not found.";
            }
            $stmt->close();
        }
        // Handle file upload for appointment
        elseif (isset($_POST['upload_appointment_file'])) {
            $appointment_id = filter_input(INPUT_POST, 'appointment_id', FILTER_VALIDATE_INT);
            $file_type = trim($_POST['file_type'] ?? '');

            if (isset($_FILES['appointment_file']) && $_FILES['appointment_file']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['appointment_file'];
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf', 'text/plain'];
                $max_size = 5 * 1024 * 1024; // 5MB

                if (!in_array($file['type'], $allowed_types)) {
                    $_SESSION['error_message'] = "Invalid file type. Allowed types: JPEG, PNG, GIF, PDF, TXT.";
                } elseif ($file['size'] > $max_size) {
                    $_SESSION['error_message'] = "File size too large. Maximum size is 5MB.";
                } else {
                    // Create uploads directory if it doesn't exist
                    $upload_dir = 'uploads/appointments/';
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }

                    // Generate unique filename
                    $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                    $filename = uniqid() . '_' . $appointment_id . '.' . $file_extension;
                    $filepath = $upload_dir . $filename;

                    if (move_uploaded_file($file['tmp_name'], $filepath)) {
                        // Store file info in database
                        $stmt = $conn->prepare("INSERT INTO appointment_files (appointment_id, filename, original_name, file_type, file_path, uploaded_at) VALUES (?, ?, ?, ?, ?, NOW())");
                        $stmt->bind_param("issss", $appointment_id, $filename, $file['name'], $file_type, $filepath);

                        if ($stmt->execute()) {
                            $_SESSION['success_message'] = "File uploaded successfully.";
                        } else {
                            $_SESSION['error_message'] = "Error saving file information: " . $stmt->error;
                            // Clean up the uploaded file
                            unlink($filepath);
                        }
                        $stmt->close();
                    } else {
                        $_SESSION['error_message'] = "Failed to upload file.";
                    }
                }
            } else {
                $_SESSION['error_message'] = "Please select a valid file to upload.";
            }
        }
        // Delete appointment file
        elseif (isset($_POST['delete_appointment_file'])) {
            $file_id = filter_input(INPUT_POST, 'file_id', FILTER_VALIDATE_INT);

            // Get file info first
            $stmt = $conn->prepare("SELECT file_path FROM appointment_files WHERE id = ?");
            $stmt->bind_param("i", $file_id);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $file = $result->fetch_assoc();
                $file_path = $file['file_path'];

                // Delete file from filesystem
                if (file_exists($file_path)) {
                    unlink($file_path);
                }

                // Delete record from database
                $delete_stmt = $conn->prepare("DELETE FROM appointment_files WHERE id = ?");
                $delete_stmt->bind_param("i", $file_id);

                if ($delete_stmt->execute()) {
                    $_SESSION['success_message'] = "File deleted successfully.";
                } else {
                    $_SESSION['error_message'] = "Error deleting file record: " . $delete_stmt->error;
                }
                $delete_stmt->close();
            } else {
                $_SESSION['error_message'] = "File not found.";
            }
            $stmt->close();
        }
        // Handle file upload for field worker
        elseif (isset($_POST['upload_field_worker_file'])) {
            $worker_id = filter_input(INPUT_POST, 'worker_id', FILTER_VALIDATE_INT);
            $file_type = trim($_POST['file_type'] ?? '');

            if (isset($_FILES['field_worker_file']) && $_FILES['field_worker_file']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['field_worker_file'];
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf', 'text/plain'];
                $max_size = 5 * 1024 * 1024; // 5MB

                if (!in_array($file['type'], $allowed_types)) {
                    $_SESSION['error_message'] = "Invalid file type. Allowed types: JPEG, PNG, GIF, PDF, TXT.";
                } elseif ($file['size'] > $max_size) {
                    $_SESSION['error_message'] = "File size too large. Maximum size is 5MB.";
                } else {
                    // Create uploads directory if it doesn't exist
                    $upload_dir = 'uploads/field_workers/';
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }

                    // Generate unique filename
                    $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                    $filename = uniqid() . '_' . $worker_id . '.' . $file_extension;
                    $filepath = $upload_dir . $filename;

                    if (move_uploaded_file($file['tmp_name'], $filepath)) {
                        // Store file info in database
                        $stmt = $conn->prepare("INSERT INTO field_worker_files (worker_id, filename, original_name, file_type, file_path, uploaded_at) VALUES (?, ?, ?, ?, ?, NOW())");
                        $stmt->bind_param("issss", $worker_id, $filename, $file['name'], $file_type, $filepath);

                        if ($stmt->execute()) {
                            $_SESSION['success_message'] = "File uploaded successfully.";
                        } else {
                            $_SESSION['error_message'] = "Error saving file information: " . $stmt->error;
                            // Clean up the uploaded file
                            unlink($filepath);
                        }
                        $stmt->close();
                    } else {
                        $_SESSION['error_message'] = "Failed to upload file.";
                    }
                }
            } else {
                $_SESSION['error_message'] = "Please select a valid file to upload.";
            }
        }
        // Delete field worker file
        elseif (isset($_POST['delete_field_worker_file'])) {
            $file_id = filter_input(INPUT_POST, 'file_id', FILTER_VALIDATE_INT);

            // Get file info first
            $stmt = $conn->prepare("SELECT file_path FROM field_worker_files WHERE id = ?");
            $stmt->bind_param("i", $file_id);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $file = $result->fetch_assoc();
                $file_path = $file['file_path'];

                // Delete file from filesystem
                if (file_exists($file_path)) {
                    unlink($file_path);
                }

                // Delete record from database
                $delete_stmt = $conn->prepare("DELETE FROM field_worker_files WHERE id = ?");
                $delete_stmt->bind_param("i", $file_id);

                if ($delete_stmt->execute()) {
                    $_SESSION['success_message'] = "File deleted successfully.";
                } else {
                    $_SESSION['error_message'] = "Error deleting file record: " . $delete_stmt->error;
                }
                $delete_stmt->close();
            } else {
                $_SESSION['error_message'] = "File not found.";
            }
            $stmt->close();
        }
        // Handle file upload for admin
        elseif (isset($_POST['upload_admin_file'])) {
            $admin_id = filter_input(INPUT_POST, 'admin_id', FILTER_VALIDATE_INT);
            $file_type = trim($_POST['file_type'] ?? '');

            if (isset($_FILES['admin_file']) && $_FILES['admin_file']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['admin_file'];
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf', 'text/plain'];
                $max_size = 5 * 1024 * 1024; // 5MB

                if (!in_array($file['type'], $allowed_types)) {
                    $_SESSION['error_message'] = "Invalid file type. Allowed types: JPEG, PNG, GIF, PDF, TXT.";
                } elseif ($file['size'] > $max_size) {
                    $_SESSION['error_message'] = "File size too large. Maximum size is 5MB.";
                } else {
                    // Create uploads directory if it doesn't exist
                    $upload_dir = 'uploads/admins/';
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }

                    // Generate unique filename
                    $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                    $filename = uniqid() . '_' . $admin_id . '.' . $file_extension;
                    $filepath = $upload_dir . $filename;

                    if (move_uploaded_file($file['tmp_name'], $filepath)) {
                        // Store file info in database
                        $stmt = $conn->prepare("INSERT INTO admin_files (admin_id, filename, original_name, file_type, file_path, uploaded_at) VALUES (?, ?, ?, ?, ?, NOW())");
                        $stmt->bind_param("issss", $admin_id, $filename, $file['name'], $file_type, $filepath);

                        if ($stmt->execute()) {
                            $_SESSION['success_message'] = "File uploaded successfully.";
                        } else {
                            $_SESSION['error_message'] = "Error saving file information: " . $stmt->error;
                            // Clean up the uploaded file
                            unlink($filepath);
                        }
                        $stmt->close();
                    } else {
                        $_SESSION['error_message'] = "Failed to upload file.";
                    }
                }
            } else {
                $_SESSION['error_message'] = "Please select a valid file to upload.";
            }
        }
        // Delete admin file
        elseif (isset($_POST['delete_admin_file'])) {
            $file_id = filter_input(INPUT_POST, 'file_id', FILTER_VALIDATE_INT);

            // Get file info first
            $stmt = $conn->prepare("SELECT file_path FROM admin_files WHERE id = ?");
            $stmt->bind_param("i", $file_id);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $file = $result->fetch_assoc();
                $file_path = $file['file_path'];

                // Delete file from filesystem
                if (file_exists($file_path)) {
                    unlink($file_path);
                }

                // Delete record from database
                $delete_stmt = $conn->prepare("DELETE FROM admin_files WHERE id = ?");
                $delete_stmt->bind_param("i", $file_id);

                if ($delete_stmt->execute()) {
                    $_SESSION['success_message'] = "File deleted successfully.";
                } else {
                    $_SESSION['error_message'] = "Error deleting file record: " . $delete_stmt->error;
                }
                $delete_stmt->close();
            } else {
                $_SESSION['error_message'] = "File not found.";
            }
            $stmt->close();
        }
        // Handle password reset for client
        elseif (isset($_POST['reset_client_password'])) {
            $client_id = filter_input(INPUT_POST, 'client_id', FILTER_VALIDATE_INT);
            $new_password = trim($_POST['new_password'] ?? '');

            if (empty($new_password)) {
                $_SESSION['error_message'] = "Please provide a new password.";
            } else {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE clients SET password = ? WHERE client_id = ?");
                $stmt->bind_param("si", $hashed_password, $client_id);

                if ($stmt->execute()) {
                    $_SESSION['success_message'] = "Client password reset successfully.";

                    // Get client email for notification
                    $emailStmt = $conn->prepare("SELECT email, name FROM clients WHERE client_id = ?");
                    $emailStmt->bind_param("i", $client_id);
                    $emailStmt->execute();
                    $result = $emailStmt->get_result();

                    if ($result->num_rows > 0) {
                        $client = $result->fetch_assoc();
                        $notificationMessage = "<p>Your password has been reset by an administrator. Your new password is: <strong>$new_password</strong></p>";
                        $notificationMessage .= "<p>Please change your password after logging in for security reasons.</p>";
                        sendClientNotification($client_id, "Password Reset", $notificationMessage, 'account');
                    }
                    $emailStmt->close();
                } else {
                    $_SESSION['error_message'] = "Error resetting password: " . $stmt->error;
                }
                $stmt->close();
            }
        }
        // Handle password reset for field worker
        elseif (isset($_POST['reset_field_worker_password'])) {
            $worker_id = filter_input(INPUT_POST, 'worker_id', FILTER_VALIDATE_INT);
            $new_password = trim($_POST['new_password'] ?? '');

            if (empty($new_password)) {
                $_SESSION['error_message'] = "Please provide a new password.";
            } else {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE field_worker SET password = ? WHERE field_worker_id = ?");
                $stmt->bind_param("si", $hashed_password, $worker_id);

                if ($stmt->execute()) {
                    $_SESSION['success_message'] = "Field worker password reset successfully.";
                } else {
                    $_SESSION['error_message'] = "Error resetting password: " . $stmt->error;
                }
                $stmt->close();
            }
        }
        // Handle password reset for admin
        elseif (isset($_POST['reset_admin_password'])) {
            $admin_id = filter_input(INPUT_POST, 'admin_id', FILTER_VALIDATE_INT);
            $new_password = trim($_POST['new_password'] ?? '');

            if (empty($new_password)) {
                $_SESSION['error_message'] = "Please provide a new password.";
            } else {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE admin_users SET password = ? WHERE admin_id = ?");
                $stmt->bind_param("si", $hashed_password, $admin_id);

                if ($stmt->execute()) {
                    $_SESSION['success_message'] = "Admin password reset successfully.";
                } else {
                    $_SESSION['error_message'] = "Error resetting password: " . $stmt->error;
                }
                $stmt->close();
            }
        }
        // Handle service request deletion
        elseif (isset($_POST['delete_service_request'])) {
            $request_id = filter_input(INPUT_POST, 'request_id', FILTER_VALIDATE_INT);

            // Start transaction
            $conn->begin_transaction();

            try {
                // First delete related records
                $conn->query("DELETE FROM service_assignments WHERE request_id = $request_id");
                $conn->query("DELETE FROM service_request_files WHERE request_id = $request_id");

                // Then delete the service request
                $stmt = $conn->prepare("DELETE FROM service_requests WHERE request_id = ?");
                $stmt->bind_param("i", $request_id);

                if ($stmt->execute()) {
                    $conn->commit();
                    $_SESSION['success_message'] = "Service request deleted successfully.";
                } else {
                    throw new Exception("Error deleting service request: " . $stmt->error);
                }
                $stmt->close();
            } catch (Exception $e) {
                $conn->rollback();
                $_SESSION['error_message'] = $e->getMessage();
            }
        }
        // Handle client deletion
        elseif (isset($_POST['delete_client'])) {
            $client_id = filter_input(INPUT_POST, 'client_id', FILTER_VALIDATE_INT);

            // Check if client has any related records
            $checkStmt = $conn->prepare("
                SELECT 
                    (SELECT COUNT(*) FROM service_requests WHERE client_id = ?) as service_count,
                    (SELECT COUNT(*) FROM appointments WHERE client_id = ?) as appointment_count,
                    (SELECT COUNT(*) FROM water_test_requests WHERE client_id = ?) as water_test_count,
                    (SELECT COUNT(*) FROM client_concerns WHERE client_id = ?) as concern_count,
                    (SELECT COUNT(*) FROM payments WHERE client_id = ?) as payment_count
            ");
            $checkStmt->bind_param("iiiii", $client_id, $client_id, $client_id, $client_id, $client_id);
            $checkStmt->execute();
            $result = $checkStmt->get_result();
            $counts = $result->fetch_assoc();
            $checkStmt->close();

            if (
                $counts['service_count'] > 0 || $counts['appointment_count'] > 0 ||
                $counts['water_test_count'] > 0 || $counts['concern_count'] > 0 ||
                $counts['payment_count'] > 0
            ) {
                $_SESSION['error_message'] = "Cannot delete client. Client has related records in the system.";
            } else {
                $stmt = $conn->prepare("DELETE FROM clients WHERE client_id = ?");
                $stmt->bind_param("i", $client_id);

                if ($stmt->execute()) {
                    $_SESSION['success_message'] = "Client deleted successfully.";
                } else {
                    $_SESSION['error_message'] = "Error deleting client: " . $stmt->error;
                }
                $stmt->close();
            }
        }
        // Handle appointment deletion
        elseif (isset($_POST['delete_appointment'])) {
            $appointment_id = filter_input(INPUT_POST, 'appointment_id', FILTER_VALIDATE_INT);

            // Start transaction
            $conn->begin_transaction();

            try {
                // First delete related files
                $conn->query("DELETE FROM appointment_files WHERE appointment_id = $appointment_id");

                // Then delete the appointment
                $stmt = $conn->prepare("DELETE FROM appointments WHERE appointment_id = ?");
                $stmt->bind_param("i", $appointment_id);

                if ($stmt->execute()) {
                    $conn->commit();
                    $_SESSION['success_message'] = "Appointment deleted successfully.";
                } else {
                    throw new Exception("Error deleting appointment: " . $stmt->error);
                }
                $stmt->close();
            } catch (Exception $e) {
                $conn->rollback();
                $_SESSION['error_message'] = $e->getMessage();
            }
        }
        // Handle water test request deletion
        elseif (isset($_POST['delete_water_test'])) {
            $request_id = filter_input(INPUT_POST, 'request_id', FILTER_VALIDATE_INT);

            // Start transaction
            $conn->begin_transaction();

            try {
                // First delete related files
                $conn->query("DELETE FROM water_test_files WHERE request_id = $request_id");

                // Then delete the water test request
                $stmt = $conn->prepare("DELETE FROM water_test_requests WHERE id = ?");
                $stmt->bind_param("i", $request_id);

                if ($stmt->execute()) {
                    $conn->commit();
                    $_SESSION['success_message'] = "Water test request deleted successfully.";
                } else {
                    throw new Exception("Error deleting water test request: " . $stmt->error);
                }
                $stmt->close();
            } catch (Exception $e) {
                $conn->rollback();
                $_SESSION['error_message'] = $e->getMessage();
            }
        }
        // Handle concern deletion
        elseif (isset($_POST['delete_concern'])) {
            $concern_id = filter_input(INPUT_POST, 'concern_id', FILTER_VALIDATE_INT);

            // Start transaction
            $conn->begin_transaction();

            try {
                // First delete related files
                $conn->query("DELETE FROM concern_files WHERE concern_id = $concern_id");

                // Then delete the concern
                $stmt = $conn->prepare("DELETE FROM client_concerns WHERE id = ?");
                $stmt->bind_param("i", $concern_id);

                if ($stmt->execute()) {
                    $conn->commit();
                    $_SESSION['success_message'] = "Concern deleted successfully.";
                } else {
                    throw new Exception("Error deleting concern: " . $stmt->error);
                }
                $stmt->close();
            } catch (Exception $e) {
                $conn->rollback();
                $_SESSION['error_message'] = $e->getMessage();
            }
        }
        // Handle payment deletion
        elseif (isset($_POST['delete_payment'])) {
            $payment_id = filter_input(INPUT_POST, 'payment_id', FILTER_VALIDATE_INT);

            // Start transaction
            $conn->begin_transaction();

            try {
                // First delete related files
                $conn->query("DELETE FROM payment_files WHERE payment_id = $payment_id");

                // Then delete the payment
                $stmt = $conn->prepare("DELETE FROM payments WHERE payment_id = ?");
                $stmt->bind_param("i", $payment_id);

                if ($stmt->execute()) {
                    $conn->commit();
                    $_SESSION['success_message'] = "Payment deleted successfully.";
                } else {
                    throw new Exception("Error deleting payment: " . $stmt->error);
                }
                $stmt->close();
            } catch (Exception $e) {
                $conn->rollback();
                $_SESSION['error_message'] = $e->getMessage();
            }
        }
    }

    // Redirect back to appropriate tab
    $redirect_tab = $_POST['redirect_tab'] ?? 'clients';
    header("Location: " . getBaseUrl() . "?tab=$redirect_tab");
    exit();
}

// --- HELPER FUNCTIONS ---

// Function to get base URL
function getBaseUrl()
{
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $script = dirname($_SERVER['SCRIPT_NAME']);
    return $protocol . '://' . $host . $script . '/client_dashboard_main.php';
}

// Function to get all field workers
function getFieldWorkers($conn)
{
    $workers = [];
    $result = $conn->query("SELECT field_worker_id, username FROM field_worker WHERE status = 'active' ORDER BY username");
    while ($row = $result->fetch_assoc()) {
        $workers[] = $row;
    }
    return $workers;
}

// Function to get all admins
function getAdmins($conn)
{
    $admins = [];
    $result = $conn->query("SELECT admin_id, username, email, role, status FROM admin_users ORDER BY username");
    while ($row = $result->fetch_assoc()) {
        $admins[] = $row;
    }
    return $admins;
}

// Function to get system settings
function getSystemSettings($conn)
{
    $settings = [];
    $result = $conn->query("SELECT setting_name, setting_value FROM system_settings ORDER BY setting_name");
    while ($row = $result->fetch_assoc()) {
        $settings[$row['setting_name']] = $row['setting_value'];
    }
    return $settings;
}

// Function to get service request details
function getServiceRequest($conn, $request_id)
{
    $stmt = $conn->prepare("
        SELECT sr.*, c.name as client_name, c.email as client_email, 
               c.contact_number as client_phone, fw.username as assigned_worker
        FROM service_requests sr
        LEFT JOIN clients c ON sr.client_id = c.client_id
        LEFT JOIN service_assignments sa ON sr.request_id = sa.request_id
        LEFT JOIN field_worker fw ON sa.worker_id = fw.field_worker_id
        WHERE sr.request_id = ?
    ");
    $stmt->bind_param("i", $request_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// Function to get appointment details
function getAppointment($conn, $appointment_id)
{
    $stmt = $conn->prepare("
        SELECT a.*, c.name as client_name, c.email as client_email, 
               c.contact_number as client_phone
        FROM appointments a
        LEFT JOIN clients c ON a.client_id = c.client_id
        WHERE a.appointment_id = ?
    ");
    $stmt->bind_param("i", $appointment_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// Function to get water test request details
function getWaterTestRequest($conn, $request_id)
{
    $stmt = $conn->prepare("
        SELECT wtr.*, c.name as client_name, c.email as client_email, 
               c.contact_number as client_phone
        FROM water_test_requests wtr
        LEFT JOIN clients c ON wtr.client_id = c.client_id
        WHERE wtr.id = ?
    ");
    $stmt->bind_param("i", $request_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// Function to get concern details
function getConcern($conn, $concern_id)
{
    $stmt = $conn->prepare("
        SELECT cc.*, c.name as client_name, c.email as client_email, 
               c.contact_number as client_phone
        FROM client_concerns cc
        LEFT JOIN clients c ON cc.client_id = c.client_id
        WHERE cc.id = ?
    ");
    $stmt->bind_param("i", $concern_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// Function to get payment details
function getPayment($conn, $payment_id)
{
    $stmt = $conn->prepare("
        SELECT p.*, c.name as client_name, c.email as client_email, 
               c.contact_number as client_phone
        FROM payments p
        LEFT JOIN clients c ON p.client_id = c.client_id
        WHERE p.payment_id = ?
    ");
    $stmt->bind_param("i", $payment_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// Function to get client details
function getClient($conn, $client_id)
{
    $stmt = $conn->prepare("
        SELECT * FROM clients WHERE client_id = ?
    ");
    $stmt->bind_param("i", $client_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// Function to get field worker details
function getFieldWorker($conn, $worker_id)
{
    $stmt = $conn->prepare("
        SELECT * FROM field_worker WHERE field_worker_id = ?
    ");
    $stmt->bind_param("i", $worker_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// Function to get admin details
function getAdmin($conn, $admin_id)
{
    $stmt = $conn->prepare("
        SELECT * FROM admin_users WHERE admin_id = ?
    ");
    $stmt->bind_param("i", $admin_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// Function to get files for a service request
function getServiceRequestFiles($conn, $request_id)
{
    $files = [];
    $stmt = $conn->prepare("SELECT * FROM service_request_files WHERE request_id = ? ORDER BY uploaded_at DESC");
    $stmt->bind_param("i", $request_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $files[] = $row;
    }
    return $files;
}

// Function to get files for a water test request
function getWaterTestFiles($conn, $request_id)
{
    $files = [];
    $stmt = $conn->prepare("SELECT * FROM water_test_files WHERE request_id = ? ORDER BY uploaded_at DESC");
    $stmt->bind_param("i", $request_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $files[] = $row;
    }
    return $files;
}

// Function to get files for a concern
function getConcernFiles($conn, $concern_id)
{
    $files = [];
    $stmt = $conn->prepare("SELECT * FROM concern_files WHERE concern_id = ? ORDER BY uploaded_at DESC");
    $stmt->bind_param("i", $concern_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $files[] = $row;
    }
    return $files;
}

// Function to get files for a payment
function getPaymentFiles($conn, $payment_id)
{
    $files = [];
    $stmt = $conn->prepare("SELECT * FROM payment_files WHERE payment_id = ? ORDER BY uploaded_at DESC");
    $stmt->bind_param("i", $payment_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $files[] = $row;
    }
    return $files;
}

// Function to get files for an appointment
function getAppointmentFiles($conn, $appointment_id)
{
    $files = [];
    $stmt = $conn->prepare("SELECT * FROM appointment_files WHERE appointment_id = ? ORDER BY uploaded_at DESC");
    $stmt->bind_param("i", $appointment_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $files[] = $row;
    }
    return $files;
}

// Function to get files for a field worker
function getFieldWorkerFiles($conn, $worker_id)
{
    $files = [];
    $stmt = $conn->prepare("SELECT * FROM field_worker_files WHERE worker_id = ? ORDER BY uploaded_at DESC");
    $stmt->bind_param("i", $worker_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $files[] = $row;
    }
    return $files;
}

// Function to get files for an admin
function getAdminFiles($conn, $admin_id)
{
    $files = [];
    $stmt = $conn->prepare("SELECT * FROM admin_files WHERE admin_id = ? ORDER BY uploaded_at DESC");
    $stmt->bind_param("i", $admin_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $files[] = $row;
    }
    return $files;
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
// --- EMAIL HELPER FUNCTIONS ---
function applyEmailTemplate($template, $body, $client_id)
{
    $templates = [
        'welcome' => '
        <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
            <div style="background: linear-gradient(135deg, #007bff, #0056b3); color: white; padding: 20px; text-align: center;">
                <h1>Welcome to Sanitary System!</h1>
            </div>
            <div style="padding: 30px; background: #f8f9fa;">
                <p>Dear Client,</p>
                <p>Welcome to our sanitary system! We are excited to have you as part of our community.</p>
                <div style="background: white; padding: 20px; border-radius: 8px; margin: 20px 0;">
                    ' . $body . '
                </div>
                <p>Thank you for choosing our services!</p>
                <div style="text-align: center; margin-top: 30px; color: #6c757d;">
                    <p>Best regards,<br><strong>Sanitary System Team</strong></p>
                </div>
            </div>
        </div>',
        'appointment_reminder' => '
        <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
            <div style="background: linear-gradient(135deg, #ffc107, #e0a800); color: white; padding: 20px; text-align: center;">
                <h1>📅 Appointment Reminder</h1>
            </div>
            <div style="padding: 30px; background: #f8f9fa;">
                <p>Dear Client,</p>
                <p>This is a friendly reminder about your upcoming appointment.</p>
                <div style="background: white; padding: 20px; border-radius: 8px; margin: 20px 0;">
                    ' . $body . '
                </div>
                <p>Please arrive 10 minutes early for your appointment.</p>
                <div style="text-align: center; margin-top: 30px; color: #6c757d;">
                    <p>Best regards,<br><strong>Sanitary System Team</strong></p>
                </div>
            </div>
        </div>',
        'service_update' => '
        <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
            <div style="background: linear-gradient(135deg, #28a745, #20c955ff); color: white; padding: 20px; text-align: center;">
                <h1>🔧 Service Update</h1>
            </div>
            <div style="padding: 30px; background: #f8f9fa;">
                <p>Dear Client,</p>
                <p>We have an important service update for you.</p>
                <div style="background: white; padding: 20px; border-radius: 8px; margin: 20px 0;">
                    ' . $body . '
                </div>
                <p>If you have any questions, please don\'t hesitate to contact us.</p>
                <div style="text-align: center; margin-top: 30px; color: #6c757d;">
                    <p>Best regards,<br><strong>Sanitary System Team</strong></p>
                </div>
            </div>
        </div>',
        'general_notice' => '
        <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
            <div style="background: linear-gradient(135deg, #6c757d, #495057); color: white; padding: 20px; text-align: center;">
                <h1>📢 General Notice</h1>
            </div>
            <div style="padding: 30px; background: #f8f9fa;">
                <p>Dear Client,</p>
                <div style="background: white; padding: 20px; border-radius: 8px; margin: 20px 0;">
                    ' . $body . '
                </div>
                <div style="text-align: center; margin-top: 30px; color: #6c757d;">
                    <p>Best regards,<br><strong>Sanitary System Team</strong></p>
                </div>
            </div>
        </div>'
    ];

    return $templates[$template] ?? $body;
}

function getBulkEmailRecipients($type, $conn)
{
    $recipients = [];

    switch ($type) {
        case 'all':
            $query = "SELECT client_id, name, email FROM clients WHERE email IS NOT NULL AND email != ''";
            break;
        case 'active':
            $query = "SELECT client_id, name, email FROM clients WHERE status = 'active' AND email IS NOT NULL AND email != ''";
            break;
        case 'gmail':
            $query = "SELECT client_id, name, email FROM clients WHERE email LIKE '%@gmail.com' AND email IS NOT NULL AND email != ''";
            break;
        case 'recent':
            $query = "SELECT client_id, name, email FROM clients WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) AND email IS NOT NULL AND email != ''";
            break;
        default:
            return $recipients;
    }

    $result = $conn->query($query);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $recipients[] = $row;
        }
    }

    return $recipients;
}
// --- DATA FETCHING ---
$waterTestCount = $conn->query("SELECT COUNT(*) as c FROM water_test_requests")->fetch_assoc()['c'];
$clients = $conn->query("SELECT c.*, b.brgy_name FROM clients c LEFT JOIN barangays b ON c.barangay_id = b.barangay_id ORDER BY c.created_at DESC")->fetch_all(MYSQLI_ASSOC);
$activeTab = $_GET['tab'] ?? 'clients';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Management | Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #3b82f6;
            --primary-dark: #2563eb;
            --secondary-color: #64748b;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --light-bg: #f8fafc;
            --card-bg: #ffffff;
            --border-color: #e2e8f0;
            --text-primary: #1e293b;
            --text-secondary: #475569;
            --text-muted: #64748b;
            --shadow-sm: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px -1px rgba(0, 0, 0, 0.1);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -2px rgba(0, 0, 0, 0.1);
            --border-radius: 12px;
            --border-radius-lg: 16px;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: var(--light-bg);
            color: var(--text-primary);
            padding-top: 76px;
            min-height: 100vh;
        }

        .navbar {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
        }

        .sidebar {
            width: 260px;
            background: var(--card-bg);
            border-right: 1px solid var(--border-color);
            height: calc(100vh - 76px);
            position: fixed;
            top: 76px;
            left: 0;
            transition: all 0.3s ease;
            overflow-y: auto;
            z-index: 1000;
        }

        .sidebar.collapsed {
            width: 70px;
        }

        .sidebar.collapsed .sidebar-link span {
            display: none;
        }

        .sidebar.collapsed .sidebar-link {
            justify-content: center;
            padding: 0.75rem;
        }

        .sidebar.collapsed .sidebar-link i {
            margin-right: 0;
            font-size: 1.5rem;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            padding: 0.75rem 1rem;
            color: var(--text-secondary);
            text-decoration: none;
            border-radius: var(--border-radius);
            transition: all 0.3s ease;
            margin-bottom: 0.5rem;
        }

        .sidebar-link:hover,
        .sidebar-link.active {
            background-color: var(--primary-color);
            color: white;
            transform: translateX(5px);
            box-shadow: 0 2px 8px rgba(59, 130, 246, 0.3);
        }

        .sidebar-link i {
            margin-right: 0.75rem;
            font-size: 1.25rem;
        }

        .sidebar-link .ms-auto {
            margin-left: auto;
        }

        #fieldWorkerSubmenu {
            transition: all 0.3s ease;
        }

        #fieldWorkerSubmenu .sidebar-link {
            padding: 0.5rem 1rem;
            font-size: 0.9rem;
            margin-bottom: 0.25rem;
        }

        #fieldWorkerSubmenu .sidebar-link:hover {
            background-color: rgba(59, 130, 246, 0.1);
            color: var(--primary-color);
        }

        .main-content {
            flex: 1;
            padding: 2rem;
            transition: all 0.3s ease;
            margin-left: 260px;
        }

        .main-content.sidebar-collapsed {
            margin-left: 70px;
        }

        /* Marquee Styles */
        .top-banner-marquee {
            display: flex;
            justify-content: center;
            overflow: hidden;
            white-space: nowrap;
            gap: 20px;
            position: fixed;
            width: 100%;
            padding: 4px;
            background-color: #007bff;
            z-index: 999;
            bottom: 0;
        }

        .banner-items {
            display: flex;
            gap: 35px;
            align-items: center;
            animation: marquee 60s linear infinite;
        }

        @keyframes marquee {
            0% {
                transform: translateX(100%);
            }

            100% {
                transform: translateX(-100%);
            }
        }

        .banner-inner-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .banner-inner-item h4 {
            font-size: 20px;
            line-height: 26px;
            color: #fff;
            font-weight: 400;
            margin: 0 !important;
            text-transform: uppercase;
        }

        .banner-inner-item img {
            width: 15px;
        }

        .page-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            border-radius: var(--border-radius-lg);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-md);
        }

        .content-card {
            background: var(--card-bg);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-sm);
            margin-bottom: 2rem;
            border: 1px solid var(--border-color);
        }

        .card-header {
            background: var(--light-bg);
            border-bottom: 1px solid var(--border-color);
            padding: 1.25rem 1.5rem;
            border-radius: var(--border-radius-lg) var(--border-radius-lg) 0 0;
        }

        .card-body {
            padding: 1.5rem;
        }

        .btn {
            border-radius: var(--border-radius);
            font-weight: 600;
            padding: 0.75rem 1.5rem;
            border: none;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .btn-success {
            background: linear-gradient(135deg, var(--success-color) 0%, #059669 100%);
        }

        .btn-warning {
            background: linear-gradient(135deg, var(--warning-color) 0%, #d97706 100%);
        }

        .btn-danger {
            background: linear-gradient(135deg, var(--danger-color) 0%, #dc2626 100%);
        }

        .main-container {
            display: flex;
            flex: 1;
        }

        .sidebar-toggle {
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: var(--border-radius);
            margin-right: 1rem;
            transition: all 0.3s ease;
        }

        .sidebar-toggle:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }

        /* Modal Styles */
        .modal-content {
            border: none;
            border-radius: 20px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .modal-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            border-radius: 20px 20px 0 0;
            border-bottom: none;
            padding: 1.5rem 2rem;
        }

        .modal-title {
            font-weight: 600;
            display: flex;
            align-items: center;
        }

        .modal-title i {
            margin-right: 0.75rem;
        }

        .modal-header .btn-close {
            filter: invert(1);
            opacity: 0.8;
        }

        .modal-header .btn-close:hover {
            opacity: 1;
            background-color: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
        }

        .modal-body {
            padding: 2rem;
        }

        .modal-footer {
            border-top: 1px solid var(--border-color);
            padding: 1.5rem 2rem;
            border-radius: 0 0 20px 20px;
        }

        .form-label {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .form-control,
        .form-select {
            border: 2px solid var(--border-color);
            border-radius: var(--border-radius);
            padding: 0.875rem 1rem;
            transition: all 0.3s ease;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        /* Alert Styles */
        .alert {
            border: none;
            border-radius: var(--border-radius);
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow-sm);
            display: flex;
            align-items: center;
        }

        .alert-success {
            background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
            color: #065f46;
            border-left: 4px solid var(--success-color);
        }

        .alert-danger {
            background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);
            color: #991b1b;
            border-left: 4px solid var(--danger-color);
        }

        .alert i {
            font-size: 1.25rem;
            margin-right: 0.75rem;
        }

        /* Table Styles */
        .table {
            border-collapse: separate;
            border-spacing: 0;
            width: 100%;
        }

        .table th {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            font-weight: 600;
            padding: 1rem 1.25rem;
            text-align: left;
            border: none;
        }

        .table td {
            padding: 1rem 1.25rem;
            border-bottom: 1px solid var(--border-color);
            vertical-align: middle;
        }

        .table tr:hover {
            background-color: #f8fafc;
        }

        .table-hover tbody tr:hover {
            background-color: rgba(59, 130, 246, 0.05);
        }

        /* Toast Styles */
        .toast {
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-md);
            border: none;
        }

        .toast-header {
            background: transparent;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        /* Nav Tabs */
        .nav-tabs {
            border-bottom: 2px solid var(--border-color);
        }

        .nav-tabs .nav-link {
            border: none;
            color: var(--text-muted);
            font-weight: 500;
            padding: 1rem 1.5rem;
            border-radius: 0;
        }

        .nav-tabs .nav-link.active {
            color: var(--primary-color);
            background: transparent;
            border-bottom: 3px solid var(--primary-color);
        }

        .nav-tabs .nav-link:hover {
            color: var(--primary-dark);
            border-color: transparent;
        }

        /* Action Buttons */
        .btn-action {
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
        }

        /* Bubble animation inside header */
        .page-header {
            position: relative;
            overflow: hidden;
        }

        .page-header .bubble {
            position: absolute;
            bottom: -100px;
            background: rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            animation: rise 10s infinite ease-in;
        }

        @keyframes rise {
            0% {
                transform: translateY(0) scale(1);
                opacity: 0.7;
            }

            50% {
                opacity: 1;
            }

            100% {
                transform: translateY(-600px) scale(1.5);
                opacity: 0;
            }
        }

        /* Map specific styles */
        #map {
            height: calc(100vh - 200px);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-sm);
        }

        .footer {
            display: none;
        }

        /* Print Styles for Water Survey Form */
        @media print {
            body * {
                visibility: hidden;
            }
            
            .printable-survey, .printable-survey * {
                visibility: visible;
            }
            
            .printable-survey {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                background: white;
                padding: 20px;
                font-size: 12px;
                line-height: 1.4;
            }
            
            .printable-survey .form-label {
                font-weight: bold;
                margin-bottom: 2px;
            }
            
            .printable-survey .form-control {
                border: 1px solid #000;
                padding: 4px;
                margin-bottom: 8px;
                background: white;
            }
            
            .printable-survey .row {
                margin-bottom: 10px;
            }
            
            .printable-survey h5 {
                color: #000;
                border-bottom: 2px solid #000;
                padding-bottom: 5px;
                margin-bottom: 15px;
            }
            
            .printable-survey .alert {
                border: 1px solid #000;
                background: #f8f9fa;
                padding: 10px;
                margin-bottom: 15px;
            }
            
            .printable-survey .btn {
                display: none;
            }
            
            .printable-survey .modal-header,
            .printable-survey .modal-footer {
                border: none;
                padding: 0;
                margin: 0;
            }
            
            .printable-survey .modal-body {
                padding: 0;
            }
            
            .printable-survey .table {
                font-size: 10px;
            }
            
            .printable-survey .table th,
            .printable-survey .table td {
                border: 1px solid #000;
                padding: 4px;
            }
        }

        /* Splash Screen Styles */
        #splash {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .water-fill {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
        }

        .wave {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 100%;
            animation: wave 3s ease-in-out infinite;
        }

        .wave-back {
            animation-delay: 0s;
        }

        .wave-middle {
            animation-delay: 1s;
        }

        .wave-front {
            animation-delay: 2s;
        }

        @keyframes wave {

            0%,
            100% {
                transform: translateY(0);
            }

            50% {
                transform: translateY(-20px);
            }
        }

        .splash-content {
            position: relative;
            z-index: 10;
            opacity: 0;
            transform: scale(0.8);
        }

        /* Marker Styles */
        .pulse-marker,
        .normal-marker {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
            border: 3px solid white;
        }

        .pulse-marker {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(255, 193, 7, 0.7);
            }

            70% {
                box-shadow: 0 0 0 10px rgba(255, 193, 7, 0);
            }

            100% {
                box-shadow: 0 0 0 0 rgba(255, 193, 7, 0);
            }
        }

        .marker-div,
        .marker-div-pm,
        .marker-div-admin {
            text-align: center;
            cursor: pointer;
        }

        .marker-div h6,
        .marker-div-pm h6,
        .marker-div-admin h6 {
            margin: 5px 0 0 0;
            font-size: 10px;
            font-weight: 600;
            color: #333;
            background: white;
            padding: 2px 6px;
            border-radius: 10px;
            white-space: nowrap;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .blur-marker {
            filter: blur(2px);
            opacity: 0.3;
        }

        .match-found-animation {
            animation: bounce 0.6s ease-in-out;
        }

        @keyframes bounce {

            0%,
            20%,
            50%,
            80%,
            100% {
                transform: translateY(0);
            }

            40% {
                transform: translateY(-10px);
            }

            60% {
                transform: translateY(-5px);
            }
        }

        .custom-user-location {
            width: 20px;
            height: 20px;
            background: #dc3545;
            border-radius: 50%;
            border: 3px solid white;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
            animation: userPulse 2s infinite;
        }

        @keyframes userPulse {
            0% {
                box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.7);
            }

            70% {
                box-shadow: 0 0 0 10px rgba(220, 53, 69, 0);
            }

            100% {
                box-shadow: 0 0 0 0 rgba(220, 53, 69, 0);
            }
        }

        /* Consistent badge for worker name */
        .worker-badge {
            display: inline-block;
            background: rgba(0, 0, 0, 0.8);
            color: #fff;
            padding: 6px 10px;
            border-radius: 12px;
            line-height: 1.1;
            font-size: 14px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.35);
            white-space: nowrap;
        }

        .worker-label {
            display: inline-block;
            background: rgba(0, 0, 0, 0.8);
            color: #fff;
            padding: 6px 10px;
            border-radius: 12px;
            line-height: 1.1;
            font-size: 12px;
            margin-right: 6px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.35);
            white-space: nowrap;
        }

        .marker-text .status-line {
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.35);
        }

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

        /* Ensure table headers stay visible when scrolling */
        #existingSurveysTable thead.sticky-top th {
            background-color: #f8f9fa;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        /* Improve table responsiveness */
        #existingSurveysTable {
            font-size: 0.75rem;
        }

        #existingSurveysTable th {
            font-size: 0.7rem;
            font-weight: 600;
            white-space: nowrap;
        }

        #existingSurveysTable td {
            vertical-align: middle;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 80px;
        }

        /* Smooth transitions for layout changes */
        #surveyFormColumn,
        #surveyListColumn {
            transition: all 0.3s ease;
        }


        .navbar {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
        }

        /* Sidebar Styles */
        .sidebar {
            width: 260px;
            background: var(--card-bg);
            border-right: 1px solid var(--border-color);
            height: calc(100vh - 76px);
            position: fixed;
            top: 76px;
            left: 0;
            transition: all 0.3s ease;
            overflow-y: auto;
            z-index: 1000;
        }

        .sidebar.collapsed {
            width: 70px;
        }

        .sidebar.collapsed .sidebar-link span {
            display: none;
        }

        .sidebar.collapsed .sidebar-link {
            justify-content: center;
            padding: 0.75rem;
        }

        .sidebar.collapsed .sidebar-link i {
            margin-right: 0;
            font-size: 1.5rem;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            padding: 0.75rem 1rem;
            color: var(--text-secondary);
            text-decoration: none;
            border-radius: var(--border-radius);
            transition: all 0.3s ease;
            margin-bottom: 0.5rem;
        }

        .sidebar-link:hover,
        .sidebar-link.active {
            background-color: var(--primary-color);
            color: white;
            transform: translateX(5px);
            box-shadow: 0 2px 8px rgba(59, 130, 246, 0.3);
        }

        .sidebar-link i {
            margin-right: 0.75rem;
            font-size: 1.25rem;
        }

        .sidebar-link .ms-auto {
            margin-left: auto;
        }

        #fieldWorkerSubmenu {
            transition: all 0.3s ease;
        }

        #fieldWorkerSubmenu .sidebar-link {
            padding: 0.5rem 1rem;
            font-size: 0.9rem;
            margin-bottom: 0.25rem;
        }

        #fieldWorkerSubmenu .sidebar-link:hover {
            background-color: rgba(59, 130, 246, 0.1);
            color: var(--primary-color);
        }

        .main-content {
            flex: 1;
            padding: 2rem;
            transition: all 0.3s ease;
            margin-left: 260px;
        }

        .main-content.sidebar-collapsed {
            margin-left: 70px;
        }

        .main-container {
            display: flex;
            flex: 1;
        }

        .sidebar-toggle {
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: var(--border-radius);
            margin-right: 1rem;
            transition: all 0.3s ease;
        }

        .sidebar-toggle:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }

        /* Responsive Styles */
        @media (max-width: 992px) {
            .sidebar {
                position: fixed;
                top: 76px;
                left: 0;
                z-index: 1000;
                transform: translateX(-100%);
                height: calc(100vh - 76px);
                box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
            }

            .sidebar.show {
                transform: translateX(0);
            }
            
            .sidebar-link {
                padding: 1rem;
                font-size: 1.1rem;
            }
            
            .sidebar-link i {
                font-size: 1.5rem;
                margin-right: 1rem;
            }

            .main-content {
                margin-left: 0;
                padding: 1.5rem;
            }

            .overlay {
                display: none;
                position: fixed;
                top: 76px;
                left: 0;
                right: 0;
                bottom: 0;
                background-color: rgba(0, 0, 0, 0.5);
                z-index: 999;
            }

            .overlay.show {
                display: block;
            }
        }

        @media (max-width: 768px) {
            body {
                padding-top: 70px;
            }

            .navbar {
                padding: 0.5rem 1rem;
            }

            .main-content {
                padding: 1rem;
            }

            .page-header {
                padding: 1.5rem;
            }

            .page-header h1 {
                font-size: 1.75rem;
            }

            .modal-body {
                padding: 1.5rem;
            }
        }

        .page-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            border-radius: var(--border-radius-lg);
            padding: 1.5rem 2rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow-md);
        }

        /* Desktop responsive page header */
        @media (min-width: 1200px) {
            .page-header {
                padding: 2rem 2.5rem;
                margin-bottom: 2rem;
            }
        }

        /* Tablet responsive page header */
        @media (max-width: 991px) {
            .page-header {
                padding: 1.25rem 1.5rem;
                margin-bottom: 1.25rem;
            }
        }

        @media (max-width: 768px) {
            .page-header {
                padding: 1rem 1.25rem;
                margin-bottom: 1rem;
            }
        }

        @media (max-width: 576px) {
            .page-header {
                padding: 0.875rem 1rem;
                margin-bottom: 0.875rem;
            }
        }

        .content-card {
            background: var(--card-bg);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-sm);
            margin-bottom: 1.5rem;
            border: 1px solid var(--border-color);
        }

        /* Desktop responsive content cards */
        @media (min-width: 1200px) {
            .content-card {
                margin-bottom: 2rem;
            }
        }

        /* Tablet responsive content cards */
        @media (max-width: 991px) {
            .content-card {
                margin-bottom: 1.25rem;
            }
        }

        @media (max-width: 768px) {
            .content-card {
                margin-bottom: 1rem;
            }
        }

        @media (max-width: 576px) {
            .content-card {
                margin-bottom: 0.875rem;
            }
        }

        .card-header {
            background: var(--light-bg);
            border-bottom: 1px solid var(--border-color);
            padding: 1rem 1.25rem;
            border-radius: var(--border-radius-lg) var(--border-radius-lg) 0 0;
        }

        .card-body {
            padding: 1.25rem;
        }

        /* Desktop responsive card spacing */
        @media (min-width: 1200px) {
            .card-header {
                padding: 1.5rem 2rem;
            }

            .card-body {
                padding: 2rem;
            }
        }

        /* Tablet responsive card spacing */
        @media (max-width: 991px) {
            .card-header {
                padding: 1.125rem 1.375rem;
            }

            .card-body {
                padding: 1.375rem;
            }
        }

        @media (max-width: 768px) {
            .card-header {
                padding: 1rem 1.25rem;
            }

            .card-body {
                padding: 1.25rem;
            }
        }

        @media (max-width: 576px) {
            .card-header {
                padding: 0.875rem 1rem;
            }

            .card-body {
                padding: 1rem;
            }
        }

        .btn {
            border-radius: var(--border-radius);
            font-weight: 600;
            padding: 0.75rem 1.5rem;
            border: none;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .btn-success {
            background: linear-gradient(135deg, var(--success-color) 0%, #059669 100%);
        }

        .btn-warning {
            background: linear-gradient(135deg, var(--warning-color) 0%, #d97706 100%);
        }

        .btn-danger {
            background: linear-gradient(135deg, var(--danger-color) 0%, #dc2626 100%);
        }

        .main-container {
            display: flex;
            flex: 1;
        }

        .sidebar-toggle {
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: var(--border-radius);
            margin-right: 1rem;
            transition: all 0.3s ease;
        }

        .sidebar-toggle:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }


        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            display: inline-block;
            text-align: center;
            min-width: 90px;
        }

        .status-pending {
            background: #f59e0b;
            color: white;
        }

        .status-confirmed {
            background: var(--success-color);
            color: white;
        }

        .status-completed {
            background: #22c55e;
            color: white;
        }

        .status-cancelled {
            background: var(--danger-color);
            color: white;
        }

        .status-open {
            background: var(--warning-color);
            color: white;
        }

        .status-in-progress {
            background: var(--primary-color);
            color: white;
        }

        .status-resolved {
            background: var(--success-color);
            color: white;
        }

        .status-closed {
            background: var(--secondary-color);
            color: white;
        }

        /* Appointment Status Styles */
        .status-approved {
            background-color: #d1fae5 !important;
            color: rgb(10, 151, 5) !important;
            border: 2px solidrgb(13, 177, 73) !important;
        }

        .status-rejected {
            background: var(--danger-color);
            color: white;
        }

        .status-rescheduled {
            background: #ea580c;
            color: white;
        }

        .status-reschedule {
            background: #ea580c;
            color: white;
        }

        .status-inprogress {
            background: #06b6d4;
            color: white;
        }

        /* Service Request Status Styles */
        .status-confirmed {
            background: var(--success-color);
            color: white;
        }

        .status-rejected {
            background: var(--danger-color);
            color: white;
        }

        /* Modal Styles */
        .modal-content {
            border: none;
            border-radius: 20px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .modal-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            border-radius: 20px 20px 0 0;
            border-bottom: none;
            padding: 1.5rem 2rem;
        }

        .modal-title {
            font-weight: 600;
            display: flex;
            align-items: center;
        }

        .modal-title i {
            margin-right: 0.75rem;
        }

        .modal-header .btn-close {
            filter: invert(1);
            opacity: 0.8;
        }

        .modal-header .btn-close:hover {
            opacity: 1;
            background-color: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
        }

        .modal-body {
            padding: 2rem;
        }

        .modal-footer {
            border-top: 1px solid var(--border-color);
            padding: 1.5rem 2rem;
            border-radius: 0 0 20px 20px;
        }

        /* Enhanced Concerns Table Styles */
        .table-hover tbody tr:hover {
            background-color: rgba(59, 130, 246, 0.05);
            transform: translateY(-1px);
            transition: all 0.2s ease;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .btn-group .btn {
            border-radius: 0.375rem;
            margin-right: 2px;
            transition: all 0.2s ease;
        }

        .btn-group .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.15);
        }

        .btn-group .btn:last-child {
            margin-right: 0;
        }

        .badge {
            font-size: 0.75rem;
            padding: 0.375rem 0.75rem;
            font-weight: 600;
            letter-spacing: 0.025em;
        }

        .table-dark th {
            background: linear-gradient(135deg, #343a40 0%, #495057 100%);
            border-color: #454d55;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 0.875rem;
        }

        .table-striped>tbody>tr:nth-of-type(odd)>td {
            background-color: rgba(0, 0, 0, 0.02);
        }

        /* Avatar styles */
        .avatar-sm {
            width: 32px;
            height: 32px;
            font-size: 0.875rem;
        }

        /* Enhanced Status Badge Styling */
        .status-badge {
            font-weight: 600;
            font-size: 0.75rem;
            padding: 0.375rem 0.75rem;
            border-radius: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border: 2px solid transparent;
            transition: all 0.3s ease;
        }

        .status-badge:hover {
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
        }

        .status-pending {
            background-color: #fef3c7;
            color: #92400e;
            border-color: #f59e0b;
        }

        .status-confirmed {
            background-color: #d1fae5;
            color: #065f46;
            border-color: rgb(8, 205, 15);
        }

        .status-in-progress {
            background-color: #dbeafe;
            color: #1e40af;
            border-color: #3b82f6;
        }

        .status-completed {
            background-color: #d1fae5;
            color: #065f46;
            border-color: #10b981;
        }

        .status-rejected {
            background-color: #fee2e2;
            color: #991b1b;
            border-color: #ef4444;
        }

        .status-cancelled {
            background-color: #f3f4f6;
            color: #374151;
            border-color: #6b7280;
        }

        .status-rescheduled {
            background-color: #fef3c7;
            color: #92400e;
            border-color: #f59e0b;
        }

        /* Ensure all service request status classes are properly defined */
        .status-badge.status-pending {
            background-color: #fef3c7 !important;
            color: #92400e !important;
            border: 2px solid #f59e0b !important;
        }

        .status-badge.status-confirmed {
            background-color: #d1fae5 !important;
            color: #065f46 !important;
            border: 2px solid #10b981 !important;
        }

        .status-badge.status-in-progress {
            background-color: #dbeafe !important;
            color: #1e40af !important;
            border: 2px solid #3b82f6 !important;
        }

        .status-badge.status-completed {
            background-color: #d1fae5 !important;
            color: #065f46 !important;
            border: 2px solid #10b981 !important;
        }

        .status-badge.status-rejected {
            background-color: #fee2e2 !important;
            color: #991b1b !important;
            border: 2px solid #ef4444 !important;
        }

        .status-badge.status-rescheduled {
            background-color: #fef3c7 !important;
            color: #92400e !important;
            border: 2px solid #f59e0b !important;
        }


        /* Mobile responsive adjustments */
        @media (max-width: 768px) {

            /* Hide sidebar on mobile or make it collapsible */
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }

            .sidebar.show {
                transform: translateX(0);
            }

            /* Smaller status badges on mobile */
            .status-badge {
                font-size: 0.65rem;
                padding: 0.25rem 0.5rem;
            }
        }

        /* Enhanced button styles */
        .btn-outline-primary:hover {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
        }

        .btn-outline-warning:hover {
            background-color: #ffc107;
            border-color: #ffc107;
            color: #000;
        }

        .btn-outline-success:hover {
            background-color: #198754;
            border-color: #198754;
            color: white;
        }

        .btn-outline-info:hover {
            background-color: #0dcaf0;
            border-color: #0dcaf0;
            color: white;
        }

        /* Status badge enhancements */
        .badge.bg-warning {
            background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%) !important;
        }

        .badge.bg-primary {
            background: linear-gradient(135deg, #0d6efd 0%, #0b5ed7 100%) !important;
        }

        .badge.bg-success {
            background: linear-gradient(135deg, #198754 0%, #157347 100%) !important;
        }

        .badge.bg-danger {
            background: linear-gradient(135deg, #dc3545 0%, #bb2d3b 100%) !important;
        }

        .badge.bg-info {
            background: linear-gradient(135deg, #0dcaf0 0%, #0ac03bff 100%) !important;
        }

        .form-label {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .form-control,
        .form-select {
            border: 2px solid var(--border-color);
            border-radius: var(--border-radius);
            padding: 0.875rem 1rem;
            transition: all 0.3s ease;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        /* Alert Styles */
        .alert {
            border: none;
            border-radius: var(--border-radius);
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow-sm);
            display: flex;
            align-items: center;
        }

        .alert-success {
            background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
            color: #065f46;
            border-left: 4px solid var(--success-color);
        }

        .alert-danger {
            background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);
            color: #991b1b;
            border-left: 4px solid var(--danger-color);
        }

        .alert i {
            font-size: 1.25rem;
            margin-right: 0.75rem;
        }

        /* Enhanced Table Styles */
        .table {
            border-collapse: separate;
            border-spacing: 0;
            width: 100%;
            background-color: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .table th {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            color: #ffffff;
            font-weight: 700;
            padding: 1.25rem 1.5rem;
            text-align: left;
            border: none;
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .table td {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid #e5e7eb;
            vertical-align: middle;
            color: #374151;
            font-size: 0.95rem;
            line-height: 1.5;
            background-color: #ffffff;
        }

        .table tbody tr {
            transition: all 0.2s ease;
        }

        .table tbody tr:hover {
            background-color: #f8fafc;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .table tbody tr:nth-child(even) {
            background-color: #f9fafb;
        }

        .table tbody tr:nth-child(even):hover {
            background-color: #f1f5f9;
        }

        /* Enhanced table text visibility */
        .table td strong {
            color: #1f2937;
            font-weight: 600;
        }

        .table td small {
            color: #6b7280;
            font-size: 0.875rem;
        }

        .table td .badge {
            font-weight: 600;
            padding: 0.5rem 0.75rem;
            border-radius: 6px;
        }

        /* Action buttons in tables */
        .table .btn-group .btn {
            margin: 0 2px;
            border-radius: 6px;
            font-size: 0.875rem;
            padding: 0.5rem 0.75rem;
        }

        /* Toast Styles */
        .toast {
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-md);
            border: none;
        }

        .toast-header {
            background: transparent;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        /* Nav Tabs - Completely Locked Layout */
        .nav-tabs {
            border-bottom: 2px solid var(--border-color);
            display: block;
            margin-bottom: 0;
            padding-left: 0;
            list-style: none;
            position: relative;
            width: 100%;
            height: 60px;
            background: #fff;
            z-index: 10;
            overflow: hidden;
        }

        .nav-tabs .nav-item {
            position: absolute;
            top: 0;
            height: 60px;
            width: 25%;
            margin: 0;
            padding: 0;
        }

        .nav-tabs .nav-item:nth-child(1) {
            left: 0%;
        }

        .nav-tabs .nav-item:nth-child(2) {
            left: 25%;
        }

        .nav-tabs .nav-item:nth-child(3) {
            left: 50%;
        }

        .nav-tabs .nav-item:nth-child(4) {
            left: 75%;
        }

        .nav-tabs .nav-link {
            border: none;
            color: var(--text-muted);
            font-weight: 500;
            padding: 0.75rem 1rem;
            border-radius: 0;
            cursor: pointer;
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            text-align: center;
            font-size: 0.9rem;
            width: 100%;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            background: transparent;
            border-bottom: 3px solid transparent;
            box-sizing: border-box;
            transition: none;
        }

        .nav-tabs .nav-link:hover {
            color: var(--primary-dark);
            background-color: rgba(59, 130, 246, 0.1);
        }

        .nav-tabs .nav-link.active {
            color: var(--primary-color);
            background: transparent;
            border-bottom: 3px solid var(--primary-color);
            font-weight: 600;
        }

        .nav-tabs .nav-link:focus {
            outline: none;
        }

        /* Ensure tab buttons are clickable */
        .nav-tabs .nav-link button {
            background: none;
            border: none;
            color: inherit;
            font-weight: inherit;
            padding: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }

        /* Tab icon and text styling */
        .nav-tabs .nav-link i {
            font-size: 1rem;
            vertical-align: middle;
        }

        .nav-tabs .nav-link .me-1 {
            margin-right: 0.25rem !important;
        }

        /* Responsive adjustments for tabs - Absolute Layout */
        @media (max-width: 768px) {
            .nav-tabs .nav-link {
                padding: 0.6rem 0.5rem;
                font-size: 0.85rem;
            }

            .nav-tabs .nav-link i {
                font-size: 0.9rem;
            }
        }

        @media (max-width: 576px) {
            .nav-tabs .nav-link {
                padding: 0.5rem 0.3rem;
                font-size: 0.8rem;
            }

            .nav-tabs .nav-link i {
                font-size: 0.85rem;
            }
        }

        @media (max-width: 480px) {
            .nav-tabs .nav-link {
                padding: 0.4rem 0.2rem;
                font-size: 0.75rem;
            }

            .nav-tabs .nav-link i {
                font-size: 0.8rem;
            }
        }

        @media (max-width: 360px) {
            .nav-tabs .nav-link {
                padding: 0.3rem 0.1rem;
                font-size: 0.7rem;
            }

            .nav-tabs .nav-link i {
                font-size: 0.75rem;
            }
        }

        /* Complete isolation from content */
        .nav-tabs {
            position: sticky;
            top: 0;
            z-index: 1000;
            background: #fff;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        /* Ensure tab content doesn't affect tab layout */
        .tab-content {
            position: relative;
            z-index: 1;
            margin-top: 0;
        }

        /* Action Buttons */
        .btn-action {
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
        }

        /* Enhanced DataTables Customization */
        .dataTables_wrapper {
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .dataTables_wrapper .dataTables_length,
        .dataTables_wrapper .dataTables_filter,
        .dataTables_wrapper .dataTables_info,
        .dataTables_wrapper .dataTables_paginate {
            padding: 1.25rem 1.5rem;
            color: #374151;
            background-color: #f8fafc;
            border-bottom: 1px solid #e5e7eb;
        }

        .dataTables_wrapper .dataTables_length label,
        .dataTables_wrapper .dataTables_filter label {
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }

        .dataTables_wrapper .dataTables_filter input {
            border: 2px solid #d1d5db;
            border-radius: 8px;
            padding: 0.75rem 1rem;
            font-size: 0.95rem;
            transition: all 0.2s ease;
            background-color: #ffffff;
        }

        .dataTables_wrapper .dataTables_filter input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
            outline: none;
        }

        .dataTables_wrapper .dataTables_length select {
            border: 2px solid #d1d5db;
            border-radius: 6px;
            padding: 0.5rem;
            background-color: #ffffff;
            color: #374151;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button {
            border: 1px solid #d1d5db;
            border-radius: 6px;
            margin: 0 0.25rem;
            padding: 0.5rem 0.75rem;
            background-color: #ffffff;
            color: #374151;
            transition: all 0.2s ease;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
            background-color: #f3f4f6;
            border-color: #9ca3af;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button.current {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            color: white !important;
            border-color: #3b82f6;
        }

        .dataTables_wrapper .dataTables_info {
            color: #6b7280;
            font-weight: 500;
        }

        /* Bubble animation inside header */
        .page-header {
            position: relative;
            overflow: hidden;
        }

        .page-header .bubble {
            position: absolute;
            bottom: -100px;
            background: rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            animation: rise 10s infinite ease-in;
        }

        @keyframes rise {
            0% {
                transform: translateY(0) scale(1);
                opacity: 0.7;
            }

            50% {
                opacity: 1;
            }

            100% {
                transform: translateY(-600px) scale(1.5);
                opacity: 0;
            }
        }

        /* Modal form enhancements */
        .modal-body .form-label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 0.5rem;
        }

        .modal-body .form-select,
        .modal-body .form-control {
            border: 2px solid #e9ecef;
            border-radius: 0.5rem;
            padding: 0.75rem 1rem;
            transition: all 0.3s ease;
        }

        .modal-body .form-select:focus,
        .modal-body .form-control:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 0.2rem rgba(59, 130, 246, 0.25);
        }

        .modal-body .form-text {
            font-size: 0.875rem;
            color: #6c757d;
        }

        .modal-body .form-check-label {
            font-weight: 500;
            color: #495057;
        }

        .page-header h1 {
            font-size: 1.75rem;
        }


        .modal-body {
            padding: 1.5rem;
        }

        /* Statistics Dashboard Styles */
        .bg-gradient-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .stat-icon {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }

        .stat-icon.bg-primary {
            background: var(--primary-color) !important;
        }

        .stat-icon.bg-warning {
            background: var(--warning-color) !important;
        }

        .stat-icon.bg-info {
            background: #06b6d4 !important;
        }

        .stat-icon.bg-success {
            background: var(--success-color) !important;
        }

        /* Tab Content Stability */
        .tab-content {
            position: relative;
            overflow: hidden;
        }

        .tab-pane {
            position: relative;
            min-height: 500px;
        }

        /* Fixed header areas to prevent movement */
        .tab-header-fixed {
            min-height: 50px;
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
        }

        .tab-alert-fixed {
            min-height: 50px;
            margin-bottom: 1rem;
        }

        /* Ensure tables don't cause layout shifts */
        .table-responsive {
            min-height: 300px;
        }

        /* Smooth transitions for tab switching */
        .tab-pane.fade {
            transition: opacity 0.15s linear;
        }

        .tab-pane.fade:not(.show) {
            opacity: 0;
        }

        .tab-pane.fade.show {
            opacity: 1;
        }

        /* Enhanced Button Styles */
        .btn-sm {
            padding: 0.375rem 0.75rem;
            font-size: 0.875rem;
            border-radius: 0.375rem;
        }

        .btn-group .btn {
            border-radius: 0.375rem;
            margin-right: 2px;
        }

        .btn-group .btn:last-child {
            margin-right: 0;
        }

        /* Professional Table Enhancements */
        .table-hover tbody tr:hover {
            background-color: rgba(59, 130, 246, 0.05);
            transform: translateY(-1px);
            transition: all 0.2s ease;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .table-dark th {
            background: linear-gradient(135deg, #343a40 0%, #495057 100%);
            border-color: #454d55;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.875rem;
            letter-spacing: 0.5px;
        }

        /* Enhanced Table Functionality Styles - Horizontal Scrolling Focus */
        .table-responsive {
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            background-color: #ffffff;
            overflow-x: auto;
            overflow-y: hidden;
            position: relative;
            scroll-behavior: smooth;
            -webkit-overflow-scrolling: touch;
            white-space: nowrap;
        }

        /* Custom scrollbar for table containers */
        .table-responsive::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        .table-responsive::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }

        .table-responsive::-webkit-scrollbar-thumb {
            background: #c1c1c1;
            border-radius: 4px;
            transition: background 0.3s ease;
        }

        .table-responsive::-webkit-scrollbar-thumb:hover {
            background: #a8a8a8;
        }

        /* Ensure table maintains proper width for horizontal scrolling */
        .table-responsive table {
            min-width: 100%;
            margin-bottom: 0;
            width: max-content;
            table-layout: auto;
        }

        /* Force table columns to maintain minimum width */
        .table-responsive table th,
        .table-responsive table td {
            white-space: nowrap;
            min-width: 120px;
            padding: 0.75rem 1rem;
        }

        /* Specific column width adjustments for better horizontal scrolling */
        .table-responsive table th:first-child,
        .table-responsive table td:first-child {
            min-width: 80px;
            width: 80px;
        }

        .table-responsive table th:last-child,
        .table-responsive table td:last-child {
            min-width: 150px;
            width: 150px;
        }

        /* Ensure sidebar stability during table scrolling */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            z-index: 1000;
            overflow-y: auto;
            scroll-behavior: smooth;
        }

        /* Navigation tabs remain fixed */
        .nav-tabs-container {
            position: sticky;
            top: 0;
            z-index: 999;
            background: #fff;
            border-radius: 12px 12px 0 0;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        /* Main content area adjustments */
        .main-content {
            position: relative;
            z-index: 1;
        }

        /* Tab content with proper scrolling */
        .tab-content {
            position: relative;
            background: #fff;
            border-radius: 0 0 12px 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            min-height: 500px;
            overflow: hidden;
        }

        /* Ensure table containers don't affect navigation */
        .tab-pane {
            position: relative;
            padding: 1.5rem;
            transition: all 0.3s ease;
        }

        /* Mobile responsiveness for horizontal table scrolling */
        @media (max-width: 768px) {
            .table-responsive {
                overflow-x: auto;
                overflow-y: hidden;
                scroll-snap-type: x mandatory;
            }

            .table-responsive table th,
            .table-responsive table td {
                min-width: 100px;
                padding: 0.5rem 0.75rem;
            }

            .nav-tabs-container {
                position: sticky;
                top: 0;
                z-index: 999;
            }

            .sidebar {
                z-index: 1001;
            }
        }

        @media (max-width: 576px) {
            .table-responsive {
                overflow-x: auto;
                overflow-y: hidden;
                font-size: 0.875rem;
            }

            .table-responsive table {
                font-size: 0.8rem;
            }

            .table-responsive table th,
            .table-responsive table td {
                min-width: 80px;
                padding: 0.4rem 0.5rem;
                font-size: 0.75rem;
            }

            /* Make action buttons smaller on mobile */
            .table-responsive .btn-group .btn {
                padding: 0.25rem 0.5rem;
                font-size: 0.7rem;
            }
        }

        /* Table container improvements */
        .table-container {
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            margin-bottom: 2rem;
        }

        /* Status badges in tables */
        .table .badge {
            font-size: 0.8rem;
            padding: 0.5rem 0.75rem;
            border-radius: 6px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .table .badge.bg-success {
            background-color: #10b981 !important;
            color: white;
        }

        .table .badge.bg-warning {
            background-color: #f59e0b !important;
            color: white;
        }

        .table .badge.bg-danger {
            background-color: #ef4444 !important;
            color: white;
        }

        .table .badge.bg-info {
            background-color: #3b82f6 !important;
            color: white;
        }

        .table .badge.bg-secondary {
            background-color: #6b7280 !important;
            color: white;
        }

        /* Enhanced text visibility in table cells */
        .table td {
            font-weight: 500;
        }

        .table td a {
            color: #3b82f6;
            text-decoration: none;
            font-weight: 600;
        }

        .table td a:hover {
            color: #1d4ed8;
            text-decoration: underline;
        }

        .table {
            margin-bottom: 0;
        }

        .table th {
            border-top: none;
            font-weight: 600;
            color: #495057;
            background-color: #f8f9fa;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .table td {
            vertical-align: middle;
            border-color: #e9ecef;
        }

        .avatar-lg {
            width: 70px;
            height: 70px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        #recentActivityTable {
            font-size: 0.875rem;
        }

        #recentActivityTable th {
            background-color: #f8f9fa;
        }

        /* DataTables Custom Styling */
        .dataTables_wrapper .dataTables_length,
        .dataTables_wrapper .dataTables_filter,
        .dataTables_wrapper .dataTables_info,
        .dataTables_wrapper .dataTables_processing,
        .dataTables_wrapper .dataTables_paginate {
            margin-bottom: 1rem;
        }

        .dataTables_wrapper .dataTables_filter input {
            border: 1px solid #ced4da;
            border-radius: 0.375rem;
            padding: 0.375rem 0.75rem;
            margin-left: 0.5rem;
        }

        .dataTables_wrapper .dataTables_length select {
            border: 1px solid #ced4da;
            border-radius: 0.375rem;
            padding: 0.375rem 0.75rem;
            margin: 0 0.5rem;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button {
            border-radius: 0.375rem;
            margin: 0 2px;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button.current {
            background: #0d6efd !important;
            border-color: #0d6efd !important;
            color: white !important;
        }

        /* Filter Controls Styling */
        .form-select-sm,
        .form-control-sm {
            border-radius: 0.375rem;
            border: 1px solid #ced4da;
        }

        .form-label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 0.5rem;
        }

        /* Export and Refresh Button Styling */
        .btn-outline-success,
        .btn-outline-info,
        .btn-outline-warning,
        .btn-outline-primary {
            border-width: 1px;
            font-weight: 500;
        }

        .btn-outline-success:hover {
            background-color: #198754;
            border-color: #198754;
            color: white;
        }

        .btn-outline-info:hover {
            background-color: #0dcaf0;
            border-color: #0dcaf0;
            color: white;
        }

        .btn-outline-warning:hover {
            background-color: #ffc107;
            border-color: #ffc107;
            color: #000;
        }

        .btn-outline-primary:hover {
            background-color: #0d6efd;
            border-color: #0d6efd;
            color: white;
        }

        /* Status Badge Enhancements */
        .status-badge {
            font-size: 0.75rem;
            padding: 0.375rem 0.75rem;
            border-radius: 1rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Update urgency badge colors */
        .urgency-low {
            background-color: #ffc107 !important;
            /* Yellow */
            color: #000 !important;
            /* Black text for better contrast */
            border: 2px solid #ff9800 !important;
        }

        .urgency-medium {
            background-color: #fd7e14 !important;
            /* Orange */
            color: white !important;
            border: 2px solid #e36407 !important;
        }

        .urgency-high,
        .urgency-danger,
        .urgency-critical,
        .urgency-emergency {
            background-color: #dc3545 !important;
            /* Red */
            color: white !important;
            border: 2px solid #b02a37 !important;
        }

        .status-pending {
            background-color: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }

        .status-confirmed {
            background-color: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }

        .status-in-progress {
            background-color: #cce5ff;
            color: #004085;
            border: 1px solid #b3d7ff;
        }

        .status-completed {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .status-rejected {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .status-cancelled {
            background-color: #e2e3e5;
            color: #383d41;
            border: 1px solid #d6d8db;
        }

        /* Loading States */
        .table-loading {
            opacity: 0.6;
            pointer-events: none;
        }

        .table-loading::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 20px;
            height: 20px;
            margin: -10px 0 0 -10px;
            border: 2px solid #f3f3f3;
            border-top: 2px solid #3498db;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }

        /* Table Controls Styling */
        .table-controls {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 0.5rem;
            padding: 1rem;
            margin-bottom: 1rem;
        }

        .table-controls .btn-group .btn {
            margin-right: 0.5rem;
        }

        .table-controls .btn-group .btn:last-child {
            margin-right: 0;
        }

        /* Enhanced Table Interactions */
        .table tbody tr {
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .table tbody tr:hover {
            background-color: rgba(59, 130, 246, 0.1);
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .table tbody tr:active {
            transform: translateY(0);
        }

        /* Action Button Enhancements */
        .btn-action {
            transition: all 0.2s ease;
            border-radius: 0.375rem;
        }

        .btn-action:hover {
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }

        .btn-action:active {
            transform: translateY(0);
        }

        /* DataTables Enhancement */
        .dataTables_wrapper {
            padding-top: 1rem;
        }

        .dataTables_wrapper .dataTables_length,
        .dataTables_wrapper .dataTables_filter {
            margin-bottom: 1rem;
        }

        .dataTables_wrapper .dataTables_filter input {
            border: 1px solid #ced4da;
            border-radius: 0.375rem;
            padding: 0.375rem 0.75rem;
            margin-left: 0.5rem;
        }

        .dataTables_wrapper .dataTables_length select {
            border: 1px solid #ced4da;
            border-radius: 0.375rem;
            padding: 0.375rem 0.75rem;
            margin: 0 0.5rem;
        }

        .badge {
            font-size: 0.75rem;
            padding: 0.375rem 0.75rem;
            font-weight: 500;
        }

        /* Card Enhancements */
        .card {
            border: none;
            box-shadow: var(--shadow-sm);
            transition: all 0.3s ease;
        }

        .card:hover {
            box-shadow: var(--shadow-md);
        }

        .card-header {
            border-bottom: none;
            font-weight: 600;
        }

        /* Status Badge Styles for Concerns Table */
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-pending {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: white;
        }

        .status-confirmed {
            background: linear-gradient(135deg, #07ff28ff 0%, #69CCA4 100%);
            color: white;
        }

        .status-in-progress {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
        }

        .status-completed {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }

        .status-cancelled {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
        }

        /* Fixed Tab Navigation Styles */
        .nav-tabs-container {
            background: #fff;
            border-radius: 12px 12px 0 0;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
            overflow-x: auto;
            scrollbar-width: thin;
            scrollbar-color: #e9ecef transparent;
        }

        .nav-tabs-container::-webkit-scrollbar {
            height: 4px;
        }

        .nav-tabs-container::-webkit-scrollbar-track {
            background: transparent;
        }

        .nav-tabs-container::-webkit-scrollbar-thumb {
            background: #e9ecef;
            border-radius: 2px;
        }

        .nav-tabs {
            border-bottom: 2px solid #e9ecef;
            display: flex;
            margin: 0;
            padding: 0;
            list-style: none;
            background: #fff;
            border-radius: 12px 12px 0 0;
            overflow: hidden;
            min-width: max-content;
        }

        .nav-tabs .nav-item {
            flex: 1;
            text-align: center;
            margin: 0;
            min-width: 150px;
        }

        .nav-tabs .nav-link {
            border: none;
            border-radius: 0;
            color: #6c757d;
            font-weight: 500;
            padding: 1rem 0.5rem;
            text-decoration: none;
            transition: all 0.3s ease;
            background: transparent;
            border-bottom: 3px solid transparent;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            width: 100%;
            height: 100%;
            margin: 0;
            font-size: 0.95rem;
            white-space: nowrap;
            cursor: pointer;
        }

        .nav-tabs .nav-link:hover {
            color: #3b82f6;
            background-color: rgba(59, 130, 246, 0.05);
            border-bottom-color: rgba(59, 130, 246, 0.3);
            transform: translateY(-1px);
        }

        .nav-tabs .nav-link.active {
            color: #3b82f6;
            background-color: rgba(59, 130, 246, 0.1);
            border-bottom-color: #3b82f6;
            font-weight: 600;
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(59, 130, 246, 0.1);
        }

        .nav-tabs .nav-link:focus {
            outline: none;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.2);
        }

        .nav-tabs .nav-link i {
            font-size: 1.1rem;
            min-width: 20px;
        }

        /* Ensure consistent spacing */
        .nav-tabs .nav-link span {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Smooth scrolling for navigation */
        html {
            scroll-behavior: smooth;
        }

        /* Mobile responsiveness */
        @media (max-width: 768px) {
            .nav-tabs-container {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }

            .nav-tabs .nav-item {
                min-width: 120px;
            }

            .nav-tabs .nav-link {
                padding: 0.75rem 0.25rem;
                font-size: 0.9rem;
                flex-direction: column;
                gap: 0.25rem;
            }

            .nav-tabs .nav-link i {
                font-size: 1rem;
                margin-bottom: 0.1rem;
            }

            .nav-tabs .nav-link span {
                font-size: 0.8rem;
            }
        }

        @media (max-width: 576px) {
            .nav-tabs .nav-item {
                min-width: 100px;
            }

            .nav-tabs .nav-link {
                padding: 0.6rem 0.1rem;
                font-size: 0.8rem;
            }

            .nav-tabs .nav-link i {
                font-size: 0.9rem;
            }

            .nav-tabs .nav-link span {
                font-size: 0.75rem;
            }
        }

        /* Tab content stability */
        .tab-content {
            position: relative;
            background: #fff;
            border-radius: 0 0 12px 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            min-height: 500px;
            overflow: hidden;
        }

        .tab-pane {
            position: relative;
            padding: 1.5rem;
            transition: all 0.3s ease;
        }

        /* Prevent layout shifts with improved transitions */
        .tab-pane.fade {
            transition: opacity 0.3s ease, transform 0.3s ease;
        }

        .tab-pane.fade:not(.show) {
            opacity: 0;
            transform: translateY(10px);
            pointer-events: none;
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            z-index: -1;
        }

        .tab-pane.fade.show {
            opacity: 1;
            transform: translateY(0);
            pointer-events: auto;
            position: relative;
            z-index: 1;
        }

        /* Ensure consistent spacing */
        .tab-pane .d-flex {
            min-height: 50px;
            align-items: center;
        }

        /* Force Dashboard link to be visible */
        .sidebar ul li:first-child {
            display: block !important;
            visibility: visible !important;
            opacity: 1 !important;
        }

        .sidebar ul li:first-child a {
            display: flex !important;
            visibility: visible !important;
            opacity: 1 !important;
        }
    </style>
</head>

<body>
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand text-white fw-bold" href="client_dashboard_main.php">
                <i class="bi bi-droplet-half"></i> Water Quality System - Admin
            </a>
            <button class="sidebar-toggle" id="sidebarToggle">
                <i class="bi bi-list"></i>
            </button>
            <div class="navbar-nav ms-auto">
                <div class="d-flex align-items-center text-white">
                    <a href="#" class="btn btn-outline-light btn-sm" id="logoutBtn">
                        <i class="bi bi-box-arrow-right me-1"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Add this modal for logout confirmation -->
    <div class="modal fade" id="logoutConfirmModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Logout</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to logout from your account?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <a href="logout.php" class="btn btn-primary">Yes, Logout</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Overlay for mobile -->
    <div class="overlay" id="overlay"></div>

    <!-- Main Container -->
    <div class="main-container">
       <!-- Sidebar -->
     <div class="sidebar" id="sidebar">
            <ul class="list-unstyled p-3">
                <li style="display: block !important; visibility: visible !important; opacity: 1 !important; margin-bottom: 0.5rem !important;">
                    <a href="dashboard.php" class="sidebar-link" style="display: flex !important; visibility: visible !important; opacity: 1 !important; padding: 0.75rem 1rem !important; color: var(--text-secondary) !important; text-decoration: none !important; border-radius: var(--border-radius) !important; transition: all 0.3s ease !important; margin-bottom: 0.5rem !important;">
                        <i class="bi bi-speedometer2" style="margin-right: 0.75rem !important; font-size: 1.25rem !important; display: inline-block !important; visibility: visible !important;"></i>
                        <span style="display: inline-block !important; visibility: visible !important;">Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="map.php" class="sidebar-link">
                        <i class="bi bi-map"></i>
                        <span>Map View</span>
                    </a>
                </li>
                <li>
                    <a href="admin_water_quality_monitoring.php" class="sidebar-link">
                        <i class="bi bi-droplet-fill"></i>
                        <span>Water Quality</span>
                    </a>
                </li>
                <li>
                    <a href="client.php" class="sidebar-link active">
                        <i class="bi bi-geo-alt"></i>
                        <span>Clients</span>
                    </a>
                </li>
                <li>
                    <a href="settings.php" class="sidebar-link">
                        <i class="bi bi-gear"></i>
                        <span>Settings</span>
                    </a>
                </li>
                <li>
                    <a href="fhsis_reports.php" class="sidebar-link">
                        <i class="bi bi-file-earmark-text"></i>
                        <span>FHSIS Reports</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
                <!-- Page Header -->
                <div class="page-header">
                    <div class="bubble" style="left: 5%; width: 80px; height: 80px; animation-delay: 0s;"></div>
                    <div class="bubble" style="left: 35%; width: 60px; height: 60px; animation-delay: 2s;"></div>
                    <div class="bubble" style="left: 70%; width: 100px; height: 100px; animation-delay: 4s;"></div>
                    <div class="bubble" style="left: 90%; width: 50px; height: 50px; animation-delay: 6s;"></div>

                    <h1 class="mb-2">Client Management </h1>
                    <p class="mb-0">Manage all client accounts and appointments</p>
                </div>


                <!-- Alerts for Success/Error Messages -->
                <?php if (isset($_SESSION['success_message'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle-fill"></i>
                        <?php echo $_SESSION['success_message']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php unset($_SESSION['success_message']); ?>
                <?php endif; ?>

                <?php if (isset($_SESSION['error_message'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <?php echo $_SESSION['error_message']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php unset($_SESSION['error_message']); ?>
                <?php endif; ?>
                <!-- Content Card -->
                <div class="content-card">
                    <div class="card-header">
                        <h5 class="mb-0">Client Management Dashboard</h5>
                    </div>
                    <div class="card-body">
                        <!-- Navigation Tabs - Fixed Consistent Layout -->
                        <!-- Navigation Tabs - Fixed Consistent Layout -->
                        <div class="nav-tabs-container mb-4">
                            <ul class="nav nav-tabs" id="clientTabs" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link <?php echo $activeTab === 'clients' ? 'active' : ''; ?>"
                                        id="clients-tab"
                                        data-bs-toggle="tab"
                                        data-bs-target="#clients"
                                        type="button"
                                        role="tab"
                                        aria-controls="clients"
                                        aria-selected="<?php echo $activeTab === 'clients' ? 'true' : 'false'; ?>">
                                        <i class="bi bi-people me-1"></i>
                                        <span>Clients</span>
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link <?php echo $activeTab === 'appointments' ? 'active' : ''; ?>"
                                        id="appointments-tab"
                                        data-bs-toggle="tab"
                                        data-bs-target="#appointments"
                                        type="button"
                                        role="tab"
                                        aria-controls="appointments"
                                        aria-selected="<?php echo $activeTab === 'appointments' ? 'true' : 'false'; ?>">
                                        <i class="bi bi-calendar-check me-1"></i>
                                        <span>Appointments</span>
                                    </button>
                                </li>
                                
                            </ul>
                        </div>

                        <!-- Tab Content -->
                        <div class="tab-content pt-4" id="clientTabsContent" style="min-height: 600px;">
                            <!-- Clients Tab -->
                            <div class="tab-pane fade <?php echo $activeTab === 'clients' ? 'show active' : ''; ?>" id="clients" role="tabpanel">
                                <!-- Fixed header section -->
                                <div class="d-flex justify-content-between align-items-center mb-3" style="min-height: 50px;">
                                    <h5>Client Management</h5>
                                    <div>
                                        <!-- <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#bulkEmailModal">
                                            <i class="bi bi-envelope-plus"></i> Send Bulk Email
                                        </button>
                                        <button class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#sendEmailModal">
                                            <i class="bi bi-envelope"></i> Send Email
                                        </button> -->
                                    </div>
                                </div>
                                <!-- Fixed alert area -->
                                <div id="clients-alert-area" style="min-height: 50px;">
                                    <!-- Alerts will be placed here -->
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-hover" id="clientsTable">
                                        <thead>
                                            <tr>
                                                <th class="text-white">ID</th>
                                                <th class="text-white">Name</th>
                                                <th class="text-white">Email</th>
                                                <th class="text-white">Phone</th>
                                                <th class="text-white">Address</th>
                                                <th class="text-white">Status</th>
                                                <th class="text-white">Registered</th>
                                                <th class="text-white">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($clients as $client): 
                                                // Format address
                                                $address_parts = [];
                                                if (!empty($client['brgy_name'])) {
                                                    $address_parts[] = 'Barangay ' . $client['brgy_name'];
                                                }
                                                if (!empty($client['purok'])) {
                                                    $address_parts[] = $client['purok'];
                                                }
                                                $formatted_address = !empty($address_parts) ? implode(', ', $address_parts) : 'Not specified';
                                            ?>
                                                <tr>
                                                    <td><?php echo $client['client_id']; ?></td>
                                                    <td><?php echo htmlspecialchars($client['name']); ?></td>
                                                    <td><?php echo htmlspecialchars($client['email']); ?></td>
                                                    <td><?php echo htmlspecialchars($client['contact_number']); ?></td>
                                                    <td>
                                                        <small class="text-muted">
                                                            <i class="bi bi-geo-alt-fill me-1"></i><?php echo htmlspecialchars($formatted_address); ?>
                                                        </small>
                                                    </td>
                                                    <td>
                                                        <span class="status-badge <?php echo $client['status'] === 'active' ? 'status-confirmed' : 'status-cancelled'; ?>">
                                                            <?php echo ucfirst($client['status']); ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo date('M d, Y', strtotime($client['created_at'])); ?></td>
                                                    <td>
                                                        <div class="btn-group" role="group">
                                                            <button class="btn btn-sm btn-primary btn-action view-client"
                                                                data-client-id="<?php echo $client['client_id']; ?>"
                                                                data-bs-toggle="tooltip" title="View Details">
                                                                <i class="bi bi-eye"></i>
                                                            </button>
                                                            <button class="btn btn-sm btn-warning btn-action edit-client"
                                                                data-client-id="<?php echo $client['client_id']; ?>"
                                                                data-bs-toggle="tooltip" title="Edit Client">
                                                                <i class="bi bi-pencil"></i>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Appointments Tab -->
                            <div class="tab-pane fade <?php echo $activeTab === 'appointments' ? 'show active' : ''; ?>" id="appointments" role="tabpanel">
                                <?php
                                // Count recent cancellations (last 24 hours)
                                $recentCancellations = $conn->query("
                                    SELECT COUNT(*) as count 
                                    FROM appointments 
                                    WHERE status = 'cancelled' 
                                    AND updated_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
                                ")->fetch_assoc()['count'];

                                // Get recent cancellation details for notification
                                $recentCancellationDetails = $conn->query("
                                    SELECT a.appointment_id, a.cancellation_reason, a.updated_at, c.name as client_name
                                    FROM appointments a 
                                    JOIN clients c ON a.client_id = c.client_id 
                                    WHERE a.status = 'cancelled' 
                                    AND a.updated_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
                                    ORDER BY a.updated_at DESC
                                    LIMIT 5
                                ")->fetch_all(MYSQLI_ASSOC);

                                // Fetch appointments including completed ones for tracking
                                // Order by most recent first (created_at DESC, then updated_at DESC)
                                $appointments = $conn->query("
                                    SELECT a.*, c.name as client_name, c.email as client_email, c.contact_number as client_phone,
                                           l.location_name as barangay, a.cancellation_reason, a.purok
                                    FROM appointments a 
                                    JOIN clients c ON a.client_id = c.client_id 
                                    LEFT JOIN location l ON a.location_id = l.location_id
                                    ORDER BY a.created_at DESC, a.updated_at DESC, a.appointment_date DESC, a.appointment_time DESC
                                ")->fetch_all(MYSQLI_ASSOC);
                                ?>

                                <!-- Fixed header section -->
                                <div class="d-flex justify-content-between align-items-center mb-3" style="min-height: 50px;">
                                    <h5>Appointment Management</h5>
                                    <div>
                                        <!-- Action buttons can be added here -->
                                    </div>
                                </div>

                                <!-- Fixed alert area -->
                                <div id="appointments-alert-area" style="min-height: 50px;">
                                    <?php if ($recentCancellations > 0): ?>
                                        <div class="alert alert-warning alert-dismissible fade show mb-3" role="alert">
                                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                                            <strong>Recent Cancellations:</strong> <?php echo $recentCancellations; ?> appointment(s) cancelled in the last 24 hours.
                                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-hover" id="appointmentsTable">
                                        <thead>
                                            <tr>
                                                <th class="text-white">ID</th>
                                                <th class="text-white">Client</th>
                                                <th class="text-white">Date & Time</th>
                                                <th class="text-white">Purok</th>
                                                <th class="text-white">Barangay</th>
                                                <th class="text-white">Purpose</th>
                                                <th class="text-white">Status</th>
                                                <th class="text-white">Requested</th>
                                                <th class="text-white">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($appointments as $appointment): ?>
                                                <tr data-reason-details="<?php echo htmlspecialchars($appointment['reason_details'] ?? ''); ?>"
                                                    data-cancellation-reason="<?php echo htmlspecialchars($appointment['cancellation_reason'] ?? ''); ?>">
                                                    <td><?php echo $appointment['appointment_id']; ?></td>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($appointment['client_name']); ?></strong><br>
                                                        <small class="text-muted">
                                                            <i class="bi bi-envelope me-1"></i><?php echo htmlspecialchars($appointment['client_email']); ?><br>
                                                            <i class="bi bi-telephone me-1"></i><?php echo htmlspecialchars($appointment['client_phone']); ?>
                                                        </small>
                                                    </td>
                                                    <td>
                                                        <strong><?php echo date('M d, Y', strtotime($appointment['appointment_date'])); ?></strong><br>
                                                        <small class="text-muted"><?php echo date('h:i A', strtotime($appointment['appointment_time'])); ?></small>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-secondary"><?php echo htmlspecialchars($appointment['purok'] ?? 'Not specified'); ?></span>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-info"><?php echo htmlspecialchars($appointment['barangay']); ?></span>
                                                    </td>
                                                    <td>
                                                        <div class="text-truncate" style="max-width: 200px;" title="<?php echo htmlspecialchars($appointment['reason']); ?>">
                                                            <?php echo htmlspecialchars($appointment['reason']); ?>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <?php
                                                        $statusMapping = [
                                                            'pending' => 'status-pending',
                                                            'approved' => 'status-confirmed',
                                                            'confirmed' => 'status-confirmed',
                                                            'rejected' => 'status-rejected',
                                                            'completed' => 'status-completed',
                                                            'in_progress' => 'status-in-progress',
                                                            'rescheduled' => 'status-rescheduled',
                                                            'cancelled' => 'status-cancelled'
                                                        ];

                                                        $status = $appointment['status'];
                                                        $statusClass = $statusMapping[$status] ?? 'status-pending';
                                                        $statusText = ucfirst(str_replace('-', ' ', $status));
                                                        ?>
                                                        <span class="status-badge <?php echo $statusClass; ?>">
                                                            <?php echo $statusText; ?>
                                                        </span>
                                                        <?php if (in_array($appointment['status'], ['in-progress', 'completed']) && !empty($appointment['updated_at']) && $appointment['updated_at'] !== $appointment['created_at']): ?>
                                                            <br><small class="text-success"><i class="bi bi-check-circle"></i> Status: <?php echo $statusText; ?> by admin</small>
                                                        <?php endif; ?>
                                                        <?php if ($appointment['status'] === 'cancelled' && !empty($appointment['cancellation_reason'])): ?>
                                                            <br><small class="text-danger"><i class="bi bi-exclamation-triangle"></i> Cancelled by client</small>
                                                            <br><small class="text-muted" title="<?php echo htmlspecialchars($appointment['cancellation_reason']); ?>">
                                                                <i class="bi bi-chat-text"></i> Reason: <?php echo strlen($appointment['cancellation_reason']) > 30 ? substr($appointment['cancellation_reason'], 0, 30) . '...' : $appointment['cancellation_reason']; ?>
                                                            </small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?php echo date('M d, Y', strtotime($appointment['created_at'])); ?></td>
                                                    <td>
                                                        <div class="btn-group" role="group">
                                                            <button class="btn btn-sm btn-primary btn-action view-appointment"
                                                                data-appointment-id="<?php echo $appointment['appointment_id']; ?>"
                                                                data-bs-toggle="tooltip" title="View Details">
                                                                <i class="bi bi-eye"></i>
                                                            </button>

                                                            <?php if ($appointment['status'] === 'pending'): ?>
                                                                <button class="btn btn-sm btn-success btn-action approve-appointment"
                                                                    data-appointment-id="<?php echo $appointment['appointment_id']; ?>"
                                                                    data-bs-toggle="tooltip" title="Approve">
                                                                    <i class="bi bi-check-lg"></i>
                                                                </button>
                                                                <button class="btn btn-sm btn-danger btn-action reject-appointment"
                                                                    data-appointment-id="<?php echo $appointment['appointment_id']; ?>"
                                                                    data-bs-toggle="tooltip" title="Reject">
                                                                    <i class="bi bi-x-lg"></i>
                                                                </button>
                                                                <button class="btn btn-sm btn-warning btn-action reschedule-appointment"
                                                                    data-appointment-id="<?php echo $appointment['appointment_id']; ?>"
                                                                    data-bs-toggle="tooltip" title="Reschedule">
                                                                    <i class="bi bi-calendar-week"></i>
                                                                </button>
                                                            <?php endif; ?>

                                                            <?php if ($appointment['status'] === 'approved'): ?>
                                                                <button class="btn btn-sm btn-info btn-action mark-in-progress"
                                                                    data-appointment-id="<?php echo $appointment['appointment_id']; ?>"
                                                                    data-bs-toggle="tooltip" title="Mark as In Progress">
                                                                    <i class="bi bi-play-circle"></i>
                                                                </button>
                                                            <?php endif; ?>

                                                            <?php if ($appointment['status'] === 'in-progress'): ?>
                                                                <button class="btn btn-sm btn-success btn-action mark-completed"
                                                                    data-appointment-id="<?php echo $appointment['appointment_id']; ?>"
                                                                    data-bs-toggle="tooltip" title="Mark as Completed">
                                                                    <i class="bi bi-check-circle"></i>
                                                                </button>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <!-- Service Requests Tab -->
                            <div class="tab-pane fade <?php echo $activeTab === 'service-requests' ? 'show active' : ''; ?>" id="service-requests" role="tabpanel">
                                <?php
                                // Count pending requests for notification
                                $pendingRequests = $conn->query("
                                     SELECT COUNT(*) as count 
                                     FROM service_requests 
                                     WHERE status = 'pending'
                                 ")->fetch_assoc()['count'];

                                // Fetch service requests with all related data - ENHANCED QUERY
                                $serviceRequests = $conn->query("
                                      SELECT 
                                          sr.*,
                                          c.name as client_name, 
                                          c.email as client_email, 
                                          c.contact_number as client_phone,
                                          l.location_name, 
                                          fw.username as assigned_worker, 
                                          fw.field_worker_id,
                                          sa.assignment_id, 
                                          sa.assigned_date, 
                                          sr.admin_response,
                                          sr.description,
                                          sr.preferred_time,
                                          sr.purok,
                                          sr.street,
                                          sr.landmark
                            FROM service_requests sr 
                            JOIN clients c ON sr.client_id = c.client_id 
                                      LEFT JOIN location l ON sr.location_id = l.location_id
                            LEFT JOIN service_assignments sa ON sr.request_id = sa.request_id
                            LEFT JOIN field_worker fw ON sa.worker_id = fw.field_worker_id
                            WHERE sr.status != 'completed'
                            ORDER BY sr.created_at DESC
                        ")->fetch_all(MYSQLI_ASSOC);

                                // Fetch available field workers for assignment
                                $fieldWorkers = $conn->query("SELECT field_worker_id, username FROM field_worker")->fetch_all(MYSQLI_ASSOC);
                                ?>

                                <!-- Fixed header section -->
                                <div class="d-flex justify-content-between align-items-center mb-3" style="min-height: 50px;">
                                    <h5>Service Request Management</h5>
                                    <div>
                                        <!-- Action buttons can be added here -->
                                    </div>
                                </div>

                                <!-- Fixed alert area -->
                                <div id="service-requests-alert-area" style="min-height: 50px;">
                                    <?php if ($pendingRequests > 0): ?>
                                        <div class="alert alert-warning alert-dismissible fade show mb-3" role="alert">
                                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                                            <strong>Pending Requests:</strong> <?php echo $pendingRequests; ?> service request(s) awaiting admin review and worker assignment.
                                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-hover" id="serviceRequestsTable">
                                        <thead>
                                            <tr>
                                                <th class="text-white">Request ID</th>
                                                <th class="text-white">Client Details</th>
                                                <th class="text-white">Service Type</th>
                                                <th class="text-white">Location</th>
                                                <th class="text-white">Urgency</th>
                                                <th class="text-white">Status</th>
                                                <th class="text-white">Assigned Worker</th>
                                                <th class="text-white">Preferred Date</th>
                                                <th class="text-white">Created</th>
                                                <th class="text-white">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($serviceRequests as $request): ?>
                                                <tr>
                                                    <td><strong>#<?php echo $request['request_id']; ?></strong></td>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($request['client_name']); ?></strong><br>
                                                        <small class="text-muted">
                                                            <i class="bi bi-envelope me-1"></i><?php echo htmlspecialchars($request['client_email']); ?><br>
                                                            <i class="bi bi-telephone me-1"></i><?php echo htmlspecialchars($request['client_phone']); ?>
                                                        </small>
                                                    </td>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($request['service_type']); ?></strong><br>
                                                        <small class="text-muted"><?php echo htmlspecialchars(substr($request['description'], 0, 50)) ?>...</small>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($request['location_name'] ?? 'Not specified'); ?></td>
                                                    <td>
                                                        <span class="badge bg-<?php echo $request['urgency_level'] === 'high' ? 'danger' : ($request['urgency_level'] === 'medium' ? 'warning' : 'info'); ?>">
                                                            <?php echo ucfirst($request['urgency_level']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php
                                                        // Handle empty or null status values
                                                        $status = !empty($request['status']) ? trim($request['status']) : 'pending';
                                                        $status = strtolower($status); // Normalize to lowercase
                                                        $statusClass = '';

                                                        // Map all possible statuses to their corresponding CSS classes
                                                        $statusMapping = [
                                                            'pending' => 'status-pending',
                                                            'confirmed' => 'status-confirmed',
                                                            'approved' => 'status-confirmed',
                                                            'in_progress' => 'status-in-progress',
                                                            'completed' => 'status-completed',
                                                            'rejected' => 'status-rejected',
                                                            '' => 'status-pending',
                                                            null => 'status-pending'
                                                        ];

                                                        // Get the appropriate status class, default to pending if not found
                                                        $statusClass = $statusMapping[$status] ?? 'status-pending';

                                                        // Format the status text for display
                                                        $statusText = ucfirst(str_replace(['-', '_'], ' ', $status));
                                                        ?>
                                                        <span class="status-badge <?php echo $statusClass; ?>">
                                                            <?php echo $statusText; ?>
                                                        </span>
                                                        <?php if (!empty($request['updated_at']) && $request['updated_at'] !== $request['created_at']): ?>
                                                            <br><small class="text-success">
                                                                <i class="bi bi-check-circle me-1"></i>Status: <?php echo $statusText; ?> by admin
                                                            </small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php if ($request['assigned_worker']): ?>
                                                            <span class="badge bg-success"><?php echo htmlspecialchars($request['assigned_worker']); ?></span>
                                                            <br><small class="text-muted">Assigned: <?php echo date('M j, Y', strtotime($request['assigned_date'])); ?></small>
                                                        <?php else: ?>
                                                            <span class="text-muted">Not assigned</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <strong><?php echo date('M j, Y', strtotime($request['preferred_date'])); ?></strong>
                                                    </td>
                                                    <td><?php echo date('M j, Y', strtotime($request['created_at'])); ?></td>
                                                    <td>
                                                        <div class="btn-group" role="group">
                                                            <button class="btn btn-sm btn-primary btn-action view-service-request"
                                                                data-request='<?php echo json_encode($request); ?>'
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#viewServiceRequestModal"
                                                                data-bs-toggle="tooltip" title="View Details">
                                                                <i class="bi bi-eye"></i>
                                                            </button>

                                                            <?php if ($request['status'] === 'pending'): ?>
                                                                <button class="btn btn-sm btn-success btn-action approve-assign-worker"
                                                                    data-request-id="<?php echo $request['request_id']; ?>"
                                                                    data-client-name="<?php echo htmlspecialchars($request['client_name']); ?>"
                                                                    data-service-type="<?php echo htmlspecialchars($request['service_type']); ?>"
                                                                    data-client-email="<?php echo htmlspecialchars($request['client_email']); ?>"
                                                                    data-client-phone="<?php echo htmlspecialchars($request['client_phone']); ?>"
                                                                    data-description="<?php echo htmlspecialchars($request['description']); ?>"
                                                                    data-location="<?php echo htmlspecialchars($request['location_name'] ?? ''); ?>"
                                                                    data-urgency="<?php echo htmlspecialchars($request['urgency_level']); ?>"
                                                                    data-preferred-date="<?php echo htmlspecialchars($request['preferred_date']); ?>"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#approveAssignWorkerModal"
                                                                    data-bs-toggle="tooltip" title="Approve & Assign Worker">
                                                                    <i class="bi bi-check-lg"></i>
                                                                </button>

                                                                <button class="btn btn-sm btn-danger btn-action reject-service-request"
                                                                    data-request-id="<?php echo $request['request_id']; ?>"
                                                                    data-client-name="<?php echo htmlspecialchars($request['client_name']); ?>"
                                                                    data-service-type="<?php echo htmlspecialchars($request['service_type']); ?>"
                                                                    data-client-email="<?php echo htmlspecialchars($request['client_email']); ?>"
                                                                    data-client-phone="<?php echo htmlspecialchars($request['client_phone']); ?>"
                                                                    data-description="<?php echo htmlspecialchars($request['description']); ?>"
                                                                    data-location="<?php echo htmlspecialchars($request['location_name'] ?? ''); ?>"
                                                                    data-urgency="<?php echo htmlspecialchars($request['urgency_level']); ?>"
                                                                    data-preferred-date="<?php echo htmlspecialchars($request['preferred_date']); ?>"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#rejectServiceRequestModal"
                                                                    data-bs-toggle="tooltip" title="Reject Request">
                                                                    <i class="bi bi-x-lg"></i>
                                                                </button>

                                                                <button class="btn btn-sm btn-warning btn-action reschedule-service-request"
                                                                    data-request-id="<?php echo $request['request_id']; ?>"
                                                                    data-client-name="<?php echo htmlspecialchars($request['client_name']); ?>"
                                                                    data-service-type="<?php echo htmlspecialchars($request['service_type']); ?>"
                                                                    data-preferred-date="<?php echo htmlspecialchars($request['preferred_date']); ?>"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#rescheduleServiceRequestModal"
                                                                    data-bs-toggle="tooltip" title="Reschedule Request">
                                                                    <i class="bi bi-calendar-week"></i>
                                                                </button>
                                                            <?php endif; ?>

                                                            <?php if ($request['status'] === 'confirmed'): ?>
                                                                <button class="btn btn-sm btn-info btn-action mark-in-progress-service"
                                                                    data-request-id="<?php echo $request['request_id']; ?>"
                                                                    data-bs-toggle="tooltip" title="Mark as In Progress">
                                                                    <i class="bi bi-play-circle"></i>
                                                                </button>
                                                            <?php endif; ?>

                                                            <?php if ($request['status'] === 'in-progress'): ?>
                                                                <button class="btn btn-sm btn-success btn-action mark-completed-service"
                                                                    data-request-id="<?php echo $request['request_id']; ?>"
                                                                    data-bs-toggle="tooltip" title="Mark as Completed">
                                                                    <i class="bi bi-check-circle"></i>
                                                                </button>
                                                            <?php endif; ?>

                                                            <button class="btn btn-sm btn-warning btn-action update-service-request"
                                                                data-request='<?php echo json_encode($request); ?>'
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#updateServiceRequestModal"
                                                                data-bs-toggle="tooltip" title="Update/Reschedule">
                                                                <i class="bi bi-pencil"></i>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Concerns Tab -->
                            <div class="tab-pane fade <?php echo $activeTab === 'concerns' ? 'show active' : ''; ?>" id="concerns" role="tabpanel">
                                <?php
                                // Count concerns by status for overview
                                $pendingConcerns = $conn->query("SELECT COUNT(*) as count FROM client_concerns WHERE status = 'pending'")->fetch_assoc()['count'];
                                $inProgressConcerns = $conn->query("SELECT COUNT(*) as count FROM client_concerns WHERE status = 'in_progress'")->fetch_assoc()['count'];
                                $resolvedConcerns = $conn->query("SELECT COUNT(*) as count FROM client_concerns WHERE status = 'resolved'")->fetch_assoc()['count'];
                                $rejectedConcerns = $conn->query("SELECT COUNT(*) as count FROM client_concerns WHERE status = 'rejected'")->fetch_assoc()['count'];
                                $totalConcerns = $conn->query("SELECT COUNT(*) as count FROM client_concerns")->fetch_assoc()['count'];

                                // Fetch concerns with client and location information
                                $concerns = $conn->query("
                                    SELECT cc.*, c.name as client_name, c.email as client_email, 
                                           c.contact_number as client_phone, l.location_name
                                    FROM client_concerns cc 
                                    JOIN clients c ON cc.client_id = c.client_id 
                                    LEFT JOIN location l ON cc.location_id = l.location_id
                                    WHERE cc.status != 'resolved'
                                    ORDER BY cc.created_at DESC
                                ")->fetch_all(MYSQLI_ASSOC);
                                ?>

                                <!-- Fixed header section -->
                                <div class="d-flex justify-content-between align-items-center mb-3" style="min-height: 50px;">
                                    <h5>Concern Management</h5>
                                    <div>
                                        <!-- Action buttons can be added here -->
                                    </div>
                                </div>

                                <?php if ($pendingConcerns > 0): ?>
                                    <div class="alert alert-warning alert-dismissible fade show mb-3" role="alert">
                                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                                        <strong>Pending Concerns:</strong> <?php echo $pendingConcerns; ?> concern(s) awaiting admin review and response.
                                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                    </div>
                                <?php endif; ?>

                                <div class="table-responsive">
                                    <table class="table table-hover" id="concernsTable">
                                        <thead>
                                            <tr>
                                                <th class="text-white"><i class="bi bi-hash me-1"></i>ID</th>
                                                <th class="text-white"><i class="bi bi-person me-1"></i>Client</th>
                                                <th class="text-white"><i class="bi bi-flag me-1"></i>Type</th>
                                                <th class="text-white"><i class="bi bi-geo-alt me-1"></i>Location</th>
                                                <th class="text-white"><i class="bi bi-exclamation-triangle me-1"></i>Urgency</th>
                                                <th class="text-white"><i class="bi bi-clock me-1"></i>Status</th>
                                                <th class="text-white"><i class="bi bi-calendar me-1"></i>Submitted</th>
                                                <th class="text-white"><i class="bi bi-gear me-1"></i>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($concerns as $concern): ?>
                                                <tr>
                                                    <td>
                                                        <span class="badge bg-secondary">#<?php echo $concern['id']; ?></span>
                                                    </td>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="avatar-sm bg-primary rounded-circle d-flex align-items-center justify-content-center me-2">
                                                                <i class="bi bi-person text-white"></i>
                                                            </div>
                                                            <div>
                                                                <strong class="d-block"><?php echo htmlspecialchars($concern['client_name']); ?></strong>
                                                                <small class="text-muted">
                                                                    <i class="bi bi-envelope me-1"></i><?php echo htmlspecialchars($concern['client_email']); ?><br>
                                                                    <i class="bi bi-telephone me-1"></i><?php echo htmlspecialchars($concern['client_phone']); ?>
                                                                </small>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-info">
                                                            <i class="bi bi-flag me-1"></i><?php echo htmlspecialchars($concern['concern_type']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <i class="bi bi-geo-alt text-primary me-1"></i>
                                                        <?php echo htmlspecialchars($concern['location_name'] ?? 'Not specified'); ?>
                                                    </td>
                                                    <td>
                                                        <?php
                                                        $urgencyClass = '';
                                                        switch (strtolower($concern['urgency'])) {
                                                            case 'critical':
                                                            case 'emergency':
                                                            case 'danger':
                                                            case 'high':
                                                                $urgencyClass = 'urgency-danger';
                                                                break;
                                                            case 'medium':
                                                                $urgencyClass = 'urgency-medium';
                                                                break;
                                                            case 'low':
                                                                $urgencyClass = 'urgency-low';
                                                                break;
                                                            default:
                                                                $urgencyClass = 'urgency-low';
                                                        }
                                                        ?>
                                                        <span class="badge <?php echo $urgencyClass; ?>">
                                                            <i class="bi bi-exclamation-triangle me-1"></i>
                                                            <?php echo ucfirst(strtolower($concern['urgency'])); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php
                                                        $statusClass = '';
                                                        $statusIcon = '';
                                                        switch ($concern['status']) {
                                                            case 'pending':
                                                                $statusClass = 'bg-warning';
                                                                $statusIcon = 'bi-clock';
                                                                break;
                                                            case 'in_progress':
                                                                $statusClass = 'bg-primary';
                                                                $statusIcon = 'bi-arrow-clockwise';
                                                                break;
                                                            case 'resolved':
                                                                $statusClass = 'bg-success';
                                                                $statusIcon = 'bi-check-circle-fill';
                                                                break;
                                                            case 'rejected':
                                                                $statusClass = 'bg-danger';
                                                                $statusIcon = 'bi-x-circle-fill';
                                                                break;
                                                            default:
                                                                $statusClass = 'bg-secondary';
                                                                $statusIcon = 'bi-question-circle';
                                                        }

                                                        // Check if concern has admin responses or resolution notes
                                                        $hasTransmission = (!empty($concern['admin_notes']) || !empty($concern['resolution_notes']));
                                                        ?>
                                                        <div class="d-flex align-items-center">
                                                            <span class="badge <?php echo $statusClass; ?>">
                                                                <i class="bi <?php echo $statusIcon; ?> me-1"></i><?php echo ucfirst(str_replace('_', ' ', $concern['status'])); ?>
                                                            </span>
                                                            <?php if ($hasTransmission): ?>
                                                                <i class="bi bi-check-circle-fill text-success ms-2"
                                                                    data-bs-toggle="tooltip"
                                                                    title="Response sent to client"></i>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <small class="text-muted">
                                                            <i class="bi bi-calendar3 me-1"></i><?php echo date('M j, Y', strtotime($concern['created_at'])); ?>
                                                        </small>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group" role="group">
                                                            <button type="button" class="btn btn-sm btn-outline-primary view-concern"
                                                                data-concern-id="<?php echo $concern['id']; ?>"
                                                                data-concern-type="<?php echo htmlspecialchars($concern['concern_type']); ?>"
                                                                data-client-name="<?php echo htmlspecialchars($concern['client_name']); ?>"
                                                                data-bs-toggle="tooltip" title="View Details">
                                                                <i class="bi bi-eye"></i>
                                                            </button>

                                                            <button type="button" class="btn btn-sm btn-outline-warning update-concern"
                                                                data-concern-id="<?php echo $concern['id']; ?>"
                                                                data-concern-type="<?php echo htmlspecialchars($concern['concern_type']); ?>"
                                                                data-client-name="<?php echo htmlspecialchars($concern['client_name']); ?>"
                                                                data-bs-toggle="tooltip" title="Update & Respond">
                                                                <i class="bi bi-pencil"></i>
                                                            </button>

                                                            <?php if ($concern['status'] === 'pending'): ?>
                                                                <button type="button" class="btn btn-sm btn-outline-success escalate-concern"
                                                                    data-concern-id="<?php echo $concern['id']; ?>"
                                                                    data-concern-type="<?php echo htmlspecialchars($concern['concern_type']); ?>"
                                                                    data-client-name="<?php echo htmlspecialchars($concern['client_name']); ?>"
                                                                    data-bs-toggle="tooltip" title="Escalate to Service Request">
                                                                    <i class="bi bi-arrow-up-circle"></i>
                                                                </button>
                                                            <?php endif; ?>

                                                            <?php if ($concern['status'] === 'in_progress'): ?>
                                                                <button type="button" class="btn btn-sm btn-outline-info complete-concern"
                                                                    data-concern-id="<?php echo $concern['id']; ?>"
                                                                    data-concern-type="<?php echo htmlspecialchars($concern['concern_type']); ?>"
                                                                    data-client-name="<?php echo htmlspecialchars($concern['client_name']); ?>"
                                                                    data-bs-toggle="tooltip" title="Mark as Resolved">
                                                                    <i class="bi bi-check-circle"></i>
                                                                </button>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Include all the modal files -->
        <?php include 'modals/client_modals.php'; ?>
        <?php include 'modals/appointment_modals.php'; ?>
        <?php include 'modals/service_request_modals.php'; ?>
        <?php include 'modals/concern_modals.php'; ?>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
        <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
        <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script src="js/bootstrap.bundle.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
        <script>
            $(document).ready(function() {
                // Custom sorting function for status (pending first)
                $.fn.dataTable.ext.order['status-priority'] = function(settings, col) {
                    return this.api().column(col, {
                        order: 'index'
                    }).nodes().map(function(td, i) {
                        const status = $(td).text().toLowerCase();
                        let priority = 99;

                        if (status.includes('pending')) priority = 0;
                        else if (status.includes('confirmed') || status.includes('approved')) priority = 1;
                        else if (status.includes('in-progress') || status.includes('in_progress')) priority = 2;
                        else if (status.includes('completed')) priority = 3;
                        else if (status.includes('rejected') || status.includes('cancelled')) priority = 4;
                        else if (status.includes('rescheduled')) priority = 5;

                        return priority;
                    });
                };

                // Clients Table
                $('#clientsTable').DataTable({
                    responsive: true,
                    pageLength: 25,
                    lengthMenu: [
                        [10, 25, 50, 100, -1],
                        [10, 25, 50, 100, "All"]
                    ],
                    order: [
                        [5, 'asc'],
                        [0, 'desc']
                    ], // Sort by status then by ID
                    columnDefs: [{
                            targets: [0],
                            type: 'num'
                        },
                        {
                            targets: [5],
                            orderDataType: 'status-priority',
                            type: 'string'
                        },
                        {
                            targets: [7],
                            orderable: false
                        } // Actions column
                    ],
                    language: {
                        search: "_INPUT_",
                        searchPlaceholder: "Search clients...",
                    }
                });

                // Appointments Table
                $('#appointmentsTable').DataTable({
                    responsive: true,
                    pageLength: 25,
                    lengthMenu: [
                        [10, 25, 50, 100, -1],
                        [10, 25, 50, 100, "All"]
                    ],
                    order: [
                        [5, 'asc'],
                        [0, 'desc']
                    ], // Sort by status then by ID
                    columnDefs: [{
                            targets: [0],
                            type: 'num'
                        },
                        {
                            targets: [5],
                            orderDataType: 'status-priority',
                            type: 'string'
                        },
                        {
                            targets: [7],
                            orderable: false
                        } // Actions column
                    ],
                    language: {
                        search: "_INPUT_",
                        searchPlaceholder: "Search appointments...",
                    }
                });

                // Service Requests Table (removed)
                if (false && $('#serviceRequestsTable').length) $('#serviceRequestsTable').DataTable({
                    responsive: true,
                    pageLength: 25,
                    lengthMenu: [
                        [10, 25, 50, 100, -1],
                        [10, 25, 50, 100, "All"]
                    ],
                    order: [
                        [5, 'asc'],
                        [0, 'desc']
                    ], // Sort by status then by ID
                    columnDefs: [{
                            targets: [0],
                            type: 'num'
                        },
                        {
                            targets: [5],
                            orderDataType: 'status-priority',
                            type: 'string'
                        },
                        {
                            targets: [9],
                            orderable: false
                        } // Actions column
                    ],
                    language: {
                        search: "_INPUT_",
                        searchPlaceholder: "Search service requests...",
                    }
                });

                // Concerns Table (removed)
                if (false && $('#concernsTable').length) $('#concernsTable').DataTable({
                    responsive: true,
                    pageLength: 25,
                    lengthMenu: [
                        [10, 25, 50, 100, -1],
                        [10, 25, 50, 100, "All"]
                    ],
                    order: [
                        [5, 'asc'],
                        [0, 'desc']
                    ], // Sort by status then by ID
                    columnDefs: [{
                            targets: [0],
                            type: 'num'
                        },
                        {
                            targets: [5],
                            orderDataType: 'status-priority',
                            type: 'string'
                        },
                        {
                            targets: [7],
                            orderable: false
                        } // Actions column
                    ],
                    language: {
                        search: "_INPUT_",
                        searchPlaceholder: "Search concerns...",
                    }
                });

                // Initialize tooltips
                $('[data-bs-toggle="tooltip"]').tooltip();

                // Add basic table functionality
                addBasicTableControls();

                // Initialize table action handlers
                initializeTableActions();

                // Sidebar toggle functionality (Vanilla JS)
                document.getElementById('sidebarToggle').addEventListener('click', function() {
                    const sidebar = document.getElementById('sidebar');
                    const overlay = document.getElementById('overlay');
                    const mainContent = document.querySelector('.main-content');

                    sidebar.classList.toggle('collapsed');
                    mainContent.classList.toggle('sidebar-collapsed');

                    if (window.innerWidth <= 992) {
                        sidebar.classList.toggle('show');
                        overlay.classList.toggle('show');
                    }
                });

                // Overlay click to close sidebar on mobile
                document.getElementById('overlay').addEventListener('click', function() {
                    const sidebar = document.getElementById('sidebar');
                    const overlay = document.getElementById('overlay');

                    sidebar.classList.remove('show');
                    overlay.classList.remove('show');
                });

                // Logout button functionality
                document.getElementById('logoutBtn').addEventListener('click', function(e) {
                    e.preventDefault();
                    const logoutModal = new bootstrap.Modal(document.getElementById('logoutConfirmModal'));
                    logoutModal.show();
                });

                // Field Worker Submenu Toggle
                window.toggleFieldWorkerSubmenu = function() {
                    const submenu = document.getElementById('fieldWorkerSubmenu');
                    const chevron = document.getElementById('fieldWorkerChevron');

                    if (submenu.style.display === 'none' || submenu.style.display === '') {
                        submenu.style.display = 'block';
                        chevron.classList.remove('bi-chevron-down');
                        chevron.classList.add('bi-chevron-up');
                    } else {
                        submenu.style.display = 'none';
                        chevron.classList.remove('bi-chevron-up');
                        chevron.classList.add('bi-chevron-down');
                    }
                };

                // FHSIS Reports Section
                window.showFHSISReportSection = function() {
                    alert('FHSIS Reports section would be shown here. This functionality can be implemented as needed.');
                };

                // Example route configuration for client-side navigation
                const routes = [
                    { path: '/dashboard', component: 'DashboardComponent', url: 'client_dashboard_main.php' },
                    { path: '/map-view', component: 'MapViewComponent', url: 'map.php' },
                    { path: '/water-quality', component: 'WaterQualityComponent', url: 'sensor/device/tds/dashboard.php' },
                    { path: '/clients', component: 'ClientsComponent', url: 'client.php' },
                    { path: '/settings', component: 'SettingsComponent', url: 'settings.php' }
                ];

                // Simple router function
                function navigateToRoute(path) {
                    const route = routes.find(r => r.path === path);
                    if (route) {
                        // For now, use traditional navigation
                        window.location.href = route.url;
                        
                        // Future: Load component dynamically
                        // loadComponent(route.component);
                    }
                }

                // Ensure Dashboard link is visible on page load
                document.addEventListener('DOMContentLoaded', function() {
                    const dashboardLink = document.querySelector('.sidebar ul li:first-child a');
                    const dashboardItem = document.querySelector('.sidebar ul li:first-child');
                    
                    if (dashboardLink) {
                        dashboardLink.style.display = 'flex';
                        dashboardLink.style.visibility = 'visible';
                        dashboardLink.style.opacity = '1';
                        dashboardLink.style.pointerEvents = 'auto';
                        dashboardLink.style.cursor = 'pointer';
                        console.log('Dashboard link made visible');
                    }
                    
                    if (dashboardItem) {
                        dashboardItem.style.display = 'block';
                        dashboardItem.style.visibility = 'visible';
                        dashboardItem.style.opacity = '1';
                        console.log('Dashboard item made visible');
                    }
                });

                // Also force visibility after a short delay
                setTimeout(function() {
                    const dashboardLink = document.querySelector('.sidebar ul li:first-child a');
                    const dashboardItem = document.querySelector('.sidebar ul li:first-child');
                    
                    if (dashboardLink) {
                        dashboardLink.style.display = 'flex';
                        dashboardLink.style.visibility = 'visible';
                        dashboardLink.style.opacity = '1';
                        console.log('Dashboard link forced visible after delay');
                    }
                    
                    if (dashboardItem) {
                        dashboardItem.style.display = 'block';
                        dashboardItem.style.visibility = 'visible';
                        dashboardItem.style.opacity = '1';
                        console.log('Dashboard item forced visible after delay');
                    }
                }, 1000);



                // Add click handlers for sidebar navigation
                document.querySelectorAll('.sidebar-link[href]').forEach(link => {
                    link.addEventListener('click', function(e) {
                        e.preventDefault();
                        const href = this.getAttribute('href');
                        
                        // Map PHP files to routes
                        const routeMap = {
                            'client_dashboard_main.php': '/dashboard',
                            'map.php': '/map-view',
                            'sensor/device/tds/dashboard.php': '/water-quality',
                            'client.php': '/clients',
                            'settings.php': '/settings'
                        };
                        
                        const route = routeMap[href];
                        if (route) {
                            navigateToRoute(route);
                        } else {
                            // Fallback to traditional navigation
                            window.location.href = href;
                        }
                    });
                });

                // Synchronize appointments data between pages
                function syncAppointments() {
                    // Check if we're on the appointments tab
                    const appointmentsTab = document.getElementById('appointments-tab');
                    if (appointmentsTab && appointmentsTab.classList.contains('active')) {
                        // Refresh appointments table data
                        if (typeof refreshAppointmentsTable === 'function') {
                            refreshAppointmentsTable();
                        }
                        
                        // Update appointment counts if they exist
                        updateAppointmentCounts();
                    }
                }

                // Function to refresh appointments table
                function refreshAppointmentsTable() {
                    // Reload the appointments data via AJAX
                    fetch('get_appointments_data.php')
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                // Update the appointments table
                                updateAppointmentsTable(data.appointments);
                            }
                        })
                        .catch(error => {
                            console.error('Error refreshing appointments:', error);
                        });
                }

                // Function to update appointment counts
                function updateAppointmentCounts() {
                    fetch('get_appointment_counts.php')
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                // Update count badges if they exist
                                const countElements = document.querySelectorAll('.appointment-count');
                                countElements.forEach(element => {
                                    element.textContent = data.total;
                                });
                            }
                        })
                        .catch(error => {
                            console.error('Error updating appointment counts:', error);
                        });
                }

                // Auto-refresh appointments every 30 seconds when on appointments tab
                setInterval(syncAppointments, 30000);

                // Function to update appointments table with new data
                function updateAppointmentsTable(appointments) {
                    const tbody = document.querySelector('#appointmentsTable tbody');
                    if (!tbody) return;

                    // Clear existing rows
                    tbody.innerHTML = '';

                    // Add new rows
                    appointments.forEach(appointment => {
                        const row = document.createElement('tr');
                        row.setAttribute('data-reason-details', appointment.reason_details || '');
                        row.setAttribute('data-cancellation-reason', appointment.cancellation_reason || '');
                        
                        // Format appointment date and time
                        const appointmentDate = new Date(appointment.appointment_date);
                        const appointmentTime = new Date('1970-01-01T' + appointment.appointment_time);
                        const formattedDate = appointmentDate.toLocaleDateString('en-US', { 
                            year: 'numeric', month: 'short', day: 'numeric' 
                        });
                        const formattedTime = appointmentTime.toLocaleTimeString('en-US', { 
                            hour: 'numeric', minute: '2-digit', hour12: true 
                        });

                        // Status badge
                        let statusBadge = '';
                        switch(appointment.status) {
                            case 'pending':
                                statusBadge = '<span class="badge bg-warning">Pending</span>';
                                break;
                            case 'approved':
                                statusBadge = '<span class="badge bg-success">Approved</span>';
                                break;
                            case 'completed':
                                statusBadge = '<span class="badge bg-info">Completed</span>';
                                break;
                            case 'cancelled':
                                statusBadge = '<span class="badge bg-danger">Cancelled</span>';
                                break;
                            default:
                                statusBadge = '<span class="badge bg-secondary">' + appointment.status + '</span>';
                        }

                        row.innerHTML = `
                            <td>${appointment.appointment_id}</td>
                            <td>
                                <strong>${appointment.client_name}</strong><br>
                                <small class="text-muted">${appointment.client_email}</small>
                            </td>
                            <td>
                                <strong>${formattedDate}</strong><br>
                                <small class="text-muted">${formattedTime}</small>
                            </td>
                            <td><span class="badge bg-secondary">${appointment.purok || 'Not specified'}</span></td>
                            <td><span class="badge bg-info">${appointment.barangay || 'N/A'}</span></td>
                            <td>${appointment.reason || 'N/A'}</td>
                            <td>${statusBadge}</td>
                            <td>${new Date(appointment.created_at).toLocaleDateString()}</td>
                            <td>
                                <div class="btn-group" role="group">
                                    <button class="btn btn-sm btn-outline-primary" onclick="viewAppointment(${appointment.appointment_id})">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-success" onclick="approveAppointment(${appointment.appointment_id})">
                                        <i class="bi bi-check"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger" onclick="cancelAppointment(${appointment.appointment_id})">
                                        <i class="bi bi-x"></i>
                                    </button>
                                </div>
                            </td>
                        `;
                        
                        tbody.appendChild(row);
                    });
                }

                // Handle tab persistence on form submission
                $('form').on('submit', function() {
                    const activeTab = $('#clientTabs .nav-link.active').attr('id').split('-')[0];
                    $('<input>').attr({
                        type: 'hidden',
                        name: 'active_tab',
                        value: activeTab
                    }).appendTo(this);
                });

                // Handle service request form submissions with SweetAlert
                $('#approveAssignWorkerModal form').on('submit', function(e) {
                    e.preventDefault();

                    const workerId = $('#worker_id').val();
                    if (!workerId) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Worker Assignment Required',
                            text: 'Please select a field worker to assign to this service request.',
                            confirmButtonText: 'OK'
                        });
                        return;
                    }

                    Swal.fire({
                        title: 'Processing...',
                        text: 'Approving service request and assigning worker...',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    // Submit the form
                    this.submit();
                });

                $('#rejectServiceRequestModal form').on('submit', function(e) {
                    e.preventDefault();

                    const rejectionReason = $('#rejection_reason').val().trim();
                    console.log('Rejection reason:', rejectionReason);
                    console.log('Form data:', $(this).serialize());

                    if (!rejectionReason) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Rejection Reason Required',
                            text: 'Please provide a reason for rejecting this service request.',
                            confirmButtonText: 'OK'
                        });
                        return;
                    }

                    Swal.fire({
                        title: 'Processing...',
                        text: 'Rejecting service request...',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    // Submit the form
                    console.log('Submitting form...');
                    this.submit();
                });

                $('#rescheduleServiceRequestModal form').on('submit', function(e) {
                    e.preventDefault();

                    const newDate = $('#new_preferred_date').val();
                    const newUrgency = $('#new_urgency_level').val();
                    const updateReason = $('#update_reason').val().trim();

                    if (!newDate && !newUrgency) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Reschedule Required',
                            text: 'Please provide at least one update (date or urgency level).',
                            confirmButtonText: 'OK'
                        });
                        return;
                    }

                    if (!updateReason) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Reason Required',
                            text: 'Please provide a reason for rescheduling this service request.',
                            confirmButtonText: 'OK'
                        });
                        return;
                    }

                    Swal.fire({
                        title: 'Processing...',
                        text: 'Rescheduling service request...',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    // Submit the form
                    this.submit();
                });

                $('#updateServiceRequestModal form').on('submit', function(e) {
                    // Get form data
                    const status = $('#update_status').val();
                    const workerId = $('#update_worker_id').val();
                    const requestId = $('#update_request_id').val();

                    console.log('Form submission data:', {
                        status: status,
                        workerId: workerId,
                        requestId: requestId
                    });

                    // Validate required fields
                    if (!status) {
                        e.preventDefault();
                        Swal.fire({
                            icon: 'error',
                            title: 'Status Required',
                            text: 'Please select a status for the service request.',
                            confirmButtonText: 'OK'
                        });
                        return;
                    }

                    // Show loading message
                    Swal.fire({
                        title: 'Processing...',
                        text: 'Updating service request...',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    // Allow form to submit normally
                    console.log('Submitting form normally...');
                });

                // Handle appointment form submissions with SweetAlert
                $('#approveAppointmentModal form').on('submit', function(e) {
                    e.preventDefault();

                    Swal.fire({
                        title: 'Processing...',
                        text: 'Approving appointment...',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    // Submit the form
                    this.submit();
                });

                $('#rejectAppointmentModal form').on('submit', function(e) {
                    e.preventDefault();

                    const rejectionReason = $('#rejection_reason').val().trim();
                    if (!rejectionReason) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Rejection Reason Required',
                            text: 'Please provide a reason for rejecting this appointment.',
                            confirmButtonText: 'OK'
                        });
                        return;
                    }

                    Swal.fire({
                        title: 'Processing...',
                        text: 'Rejecting appointment...',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    // Submit the form
                    this.submit();
                });

                $('#rescheduleAppointmentModal form').on('submit', function(e) {
                    e.preventDefault();

                    const newDate = $('#reschedule_date').val();
                    const newTime = $('#reschedule_time').val();

                    if (!newDate || !newTime) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Missing Information',
                            text: 'Please select both a new date and time for rescheduling.'
                        });
                        return;
                    }

                    // Validate that it's a weekday
                    const selectedDate = new Date(newDate);
                    const dayOfWeek = selectedDate.getDay();
                    if (dayOfWeek === 0 || dayOfWeek === 6) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Invalid Date',
                            text: 'Appointments can only be scheduled on weekdays (Monday-Friday).'
                        });
                        return;
                    }

                    Swal.fire({
                        title: 'Processing...',
                        text: 'Rescheduling appointment...',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    // Submit the form
                    this.submit();
                });

                // Handle new appointment status actions (using event delegation)
                $(document).on('click', '.mark-in-progress', function() {
                    const appointmentId = $(this).data('appointment-id');
                    const clientName = $(this).closest('tr').find('td:eq(1) strong').text().trim();
                    const appointmentDate = $(this).closest('tr').find('td:eq(2) strong').text().trim();

                    Swal.fire({
                        title: 'Mark as In Progress',
                        html: `Are you sure you want to mark the appointment for <strong>${clientName}</strong> as in progress?<br><br>
                               <strong>Date:</strong> ${appointmentDate}<br>
                               <strong>Status:</strong> Will be changed to "In Progress"`,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#04AA6D',
                        cancelButtonColor: '#6b7280',
                        confirmButtonText: 'Yes, Mark In Progress',
                        cancelButtonText: 'Cancel',
                        showConfirmButton: true,
                        allowOutsideClick: false,
                        allowEscapeKey: true
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // Create and submit form
                            const form = $('<form method="POST"></form>');
                            form.append('<input type="hidden" name="csrf_token" value="<?php echo $_SESSION["csrf_token"]; ?>">');
                            form.append('<input type="hidden" name="appointment_action" value="mark-in-progress">');
                            form.append('<input type="hidden" name="appointment_id" value="' + appointmentId + '">');
                            form.append('<input type="hidden" name="active_tab" value="appointments">');
                            $('body').append(form);
                            form.submit();
                        }
                    });
                });

                $(document).on('click', '.mark-completed', function() {
                    const appointmentId = $(this).data('appointment-id');
                    const clientName = $(this).closest('tr').find('td:eq(1) strong').text().trim();
                    const appointmentDate = $(this).closest('tr').find('td:eq(2) strong').text().trim();

                    Swal.fire({
                        title: 'Mark as Completed',
                        html: `Are you sure you want to mark the appointment for <strong>${clientName}</strong> as completed?<br><br>
                               <strong>Date:</strong> ${appointmentDate}<br>
                               <strong>Status:</strong> Will be changed to "Completed"`,
                        icon: 'success',
                        showCancelButton: true,
                        confirmButtonColor: '#10b981',
                        cancelButtonColor: '#6b7280',
                        confirmButtonText: 'Yes, Mark Completed',
                        cancelButtonText: 'Cancel'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // Create and submit form
                            const form = $('<form method="POST"></form>');
                            form.append('<input type="hidden" name="csrf_token" value="<?php echo $_SESSION["csrf_token"]; ?>">');
                            form.append('<input type="hidden" name="appointment_action" value="mark-completed">');
                            form.append('<input type="hidden" name="appointment_id" value="' + appointmentId + '">');
                            form.append('<input type="hidden" name="active_tab" value="appointments">');
                            $('body').append(form);
                            form.submit();
                        }
                    });
                });
                // Add this JavaScript code to handle the client modals
                console.log('Client modal handlers initializing...');

                // Debug: Check if modals exist
                console.log('View Client Modal exists:', $('#viewClientModal').length > 0);
                console.log('Edit Client Modal exists:', $('#editClientModal').length > 0);

                // Debug: Check if buttons exist
                console.log('View Client buttons found:', $('.view-client').length);
                console.log('Edit Client buttons found:', $('.edit-client').length);

                // Keep default Bootstrap tab behavior; only adjust tables when a tab becomes visible
                $('button[data-bs-toggle="tab"]').off('shown.bs.tab').on('shown.bs.tab', function() {
                    if (typeof $.fn.DataTable !== 'undefined') {
                        $('.tab-pane.active table.dataTable').each(function() {
                            try {
                                $(this).DataTable().columns.adjust();
                            } catch (e) {
                                /* ignore */
                            }
                        });
                    }
                });

                // View Client Details
                $(document).on('click', '.view-client', function() {
                    const clientId = $(this).data('client-id');
                    console.log('View client clicked, ID:', clientId);

                    // Show loading state
                    Swal.fire({
                        title: 'Loading...',
                        text: 'Fetching client details',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    // Fetch client details via AJAX
                    $.ajax({
                        url: 'ajax/get_client_details.php',
                        type: 'GET',
                        data: {
                            client_id: clientId
                        },
                        dataType: 'json',
                        success: function(response) {
                            console.log('View client AJAX response:', response);
                            Swal.close();

                            if (response.success) {
                                const client = response.client;

                                // Populate the view modal
                                $('#viewClientId').text('#' + client.client_id);
                                $('#viewClientName').text(client.name);
                                $('#viewClientNameTitle').text(client.name);
                                $('#viewClientEmailText').text(client.email);
                                $('#viewClientPhoneText').text(client.contact_number);
                                $('#viewClientAddressText').text(client.formatted_address || 'Not specified');

                                // Set profile picture
                                if (client.profile_pic) {
                                    $('#viewClientProfilePic').attr('src', 'uploads/profiles/' + client.profile_pic);
                                } else {
                                    // Use default avatar if no profile picture
                                    $('#viewClientProfilePic').attr('src', 'https://ui-avatars.com/api/?name=' + encodeURIComponent(client.name) + '&size=120&background=3b82f6&color=fff&bold=true');
                                }

                                // Set status badge
                                const statusClass = client.status === 'active' ? 'status-confirmed' : 'status-cancelled';
                                const statusText = client.status === 'active' ? 'Active' : 'Inactive';
                                const badgeClass = client.status === 'active' ? 'bg-success' : 'bg-secondary';
                                $('#viewClientStatus').removeClass().addClass(`status-badge ${statusClass}`).text(statusText);
                                $('#viewClientStatusBadge').removeClass().addClass(`badge ${badgeClass}`).text(statusText);

                                // Set dates
                                $('#viewClientCreatedText').text(new Date(client.created_at).toLocaleDateString('en-US', {
                                    year: 'numeric',
                                    month: 'long',
                                    day: 'numeric'
                                }));

                                if (client.updated_at && client.updated_at !== client.created_at) {
                                    $('#viewClientUpdatedText').text(new Date(client.updated_at).toLocaleDateString('en-US', {
                                        year: 'numeric',
                                        month: 'long',
                                        day: 'numeric'
                                    }));
                                    $('#viewClientUpdated').show();
                                } else {
                                    $('#viewClientUpdated').hide();
                                }

                                // Set activity counts
                                $('#viewAppointmentCount').text(client.appointment_count || 0);
                                $('#viewServiceRequestCount').text(client.service_request_count || 0);
                                $('#viewConcernCount').text(client.concern_count || 0);

                                // Store client ID for edit functionality
                                $('#viewClientModal').data('client-id', clientId);

                                // Show the modal
                                $('#viewClientModal').modal('show');
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error',
                                    text: response.message || 'Failed to load client details',
                                    confirmButtonText: 'OK'
                                });
                            }
                        },
                        error: function(xhr, status, error) {
                            console.log('View client AJAX error:', xhr, status, error);
                            Swal.close();
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: 'Failed to load client details. Please try again.',
                                confirmButtonText: 'OK'
                            });
                        }
                    });
                });

                // Edit Client from View Modal
                $(document).on('click', '.edit-from-client-view', function() {
                    const clientId = $('#viewClientModal').data('client-id');
                    $('#viewClientModal').modal('hide');

                    // Populate edit form with current data
                    const clientName = $('#viewClientName').text();
                    const clientEmail = $('#viewClientEmailText').text();
                    const clientPhone = $('#viewClientPhoneText').text();
                    const clientStatus = $('#viewClientStatus').text().toLowerCase();

                    $('#editClientId').val(clientId);
                    $('#editName').val(clientName);
                    $('#editEmail').val(clientEmail);
                    $('#editContactNumber').val(clientPhone);
                    $('#editStatus').val(clientStatus);

                    // Show edit modal
                    $('#editClientModal').modal('show');
                });

                // Edit Client directly from table
                $(document).on('click', '.edit-client', function() {
                    const clientId = $(this).data('client-id');
                    console.log('Edit client clicked, ID:', clientId);

                    // Show loading state
                    Swal.fire({
                        title: 'Loading...',
                        text: 'Fetching client information',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    // Fetch client details via AJAX
                    $.ajax({
                        url: 'ajax/get_client_details.php',
                        type: 'GET',
                        data: {
                            client_id: clientId
                        },
                        dataType: 'json',
                        success: function(response) {
                            console.log('Edit client AJAX response:', response);
                            Swal.close();

                            if (response.success) {
                                const client = response.client;

                                // Populate edit form
                                $('#editClientId').val(client.client_id);
                                $('#editName').val(client.name);
                                $('#editEmail').val(client.email);
                                $('#editContactNumber').val(client.contact_number);
                                $('#editStatus').val(client.status);

                                // Show edit modal
                                $('#editClientModal').modal('show');
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error',
                                    text: response.message || 'Failed to load client information',
                                    confirmButtonText: 'OK'
                                });
                            }
                        },
                        error: function() {
                            Swal.close();
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: 'Failed to load client information. Please try again.',
                                confirmButtonText: 'OK'
                            });
                        }
                    });
                });

                // Handle Edit Client form submission
                $('#editClientModal form').on('submit', function(e) {
                    e.preventDefault();

                    const formData = $(this).serialize();

                    Swal.fire({
                        title: 'Updating Client',
                        text: 'Please wait while we update the client information...',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    $.ajax({
                        url: 'ajax/update_client.php',
                        type: 'POST',
                        data: formData,
                        dataType: 'json',
                        success: function(response) {
                            Swal.close();

                            if (response.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Success!',
                                    text: response.message || 'Client updated successfully',
                                    confirmButtonText: 'OK'
                                }).then(() => {
                                    $('#editClientModal').modal('hide');
                                    location.reload(); // Reload to see changes
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error',
                                    text: response.message || 'Failed to update client',
                                    confirmButtonText: 'OK'
                                });
                            }
                        },
                        error: function() {
                            Swal.close();
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: 'Failed to update client. Please try again.',
                                confirmButtonText: 'OK'
                            });
                        }
                    });
                });
                // Handle appointment action buttons with SweetAlert confirmations (using event delegation)
                $(document).on('click', '.approve-appointment', function() {
                    const appointmentId = $(this).data('appointment-id');
                    const row = $(this).closest('tr');
                    const clientName = row.find('td:eq(1) strong').text().trim();
                    // Extract email and phone properly from the HTML structure
                    const smallText = row.find('td:eq(1) small').html();
                    const emailMatch = smallText.match(/<i class="bi bi-envelope[^>]*><\/i>([^<]*)/);
                    const phoneMatch = smallText.match(/<i class="bi bi-telephone[^>]*><\/i>([^<]*)/);
                    const clientEmail = emailMatch ? emailMatch[1].trim() : '';
                    const clientPhone = phoneMatch ? phoneMatch[1].trim() : '';
                    const appointmentDate = row.find('td:eq(2) strong').text().trim();
                    const appointmentTime = row.find('td:eq(2) small').text().trim();
                    const barangay = row.find('td:eq(3) .badge').text().trim();
                    const reason = row.find('td:eq(4) div').text().trim();

                    // Populate the approve modal details
                    $('#approveAppointmentDetails').html(`
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Client:</strong></td>
                                <td>${clientName}</td>
                            </tr>
                            <tr>
                                <td><strong>Email:</strong></td>
                                <td>${clientEmail}</td>
                            </tr>
                            <tr>
                                <td><strong>Phone:</strong></td>
                                <td>${clientPhone}</td>
                            </tr>
                            <tr>
                                <td><strong>Date:</strong></td>
                                <td>${appointmentDate}</td>
                            </tr>
                            <tr>
                                <td><strong>Time:</strong></td>
                                <td>${appointmentTime}</td>
                            </tr>
                            <tr>
                                <td><strong>Barangay:</strong></td>
                                <td>${barangay}</td>
                            </tr>
                            <tr>
                                <td><strong>Purpose:</strong></td>
                                <td>${reason}</td>
                            </tr>
                        </table>
                    `);

                    $('#approveAppointmentId').val(appointmentId);
                    $('#approveAppointmentModal').modal('show');
                });
                $(document).on('click', '.reject-appointment', function() {
                    const appointmentId = $(this).data('appointment-id');
                    const row = $(this).closest('tr');
                    const clientName = row.find('td:eq(1) strong').text().trim();
                    const appointmentDate = row.find('td:eq(2) strong').text().trim();
                    const appointmentTime = row.find('td:eq(2) small').text().trim();

                    // Populate the reject modal details
                    $('#rejectAppointmentDetails').html(`
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Client:</strong></td>
                                <td>${clientName}</td>
                            </tr>
                            <tr>
                                <td><strong>Date:</strong></td>
                                <td>${appointmentDate}</td>
                            </tr>
                            <tr>
                                <td><strong>Time:</strong></td>
                                <td>${appointmentTime}</td>
                            </tr>
                        </table>
                    `);

                    $('#rejectAppointmentId').val(appointmentId);
                    $('#rejectAppointmentModal').modal('show');
                });

                $(document).on('click', '.reschedule-appointment', function() {
                    const appointmentId = $(this).data('appointment-id');
                    const row = $(this).closest('tr');
                    const clientName = row.find('td:eq(1) strong').text().trim();
                    const appointmentDate = row.find('td:eq(2) strong').text().trim();
                    const appointmentTime = row.find('td:eq(2) small').text().trim();

                    // Populate the reschedule modal details
                    $('#rescheduleAppointmentDetails').html(`
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Client:</strong></td>
                                <td>${clientName}</td>
                            </tr>
                            <tr>
                                <td><strong>Current Date:</strong></td>
                                <td>${appointmentDate}</td>
                            </tr>
                            <tr>
                                <td><strong>Current Time:</strong></td>
                                <td>${appointmentTime}</td>
                            </tr>
                        </table>
                    `);

                    $('#rescheduleAppointmentId').val(appointmentId);
                    $('#rescheduleAppointmentModal').modal('show');
                });

                // Handle water test update button (using event delegation)
                $(document).on('click', '.update-water-test', function() {
                    const testId = $(this).data('test-id');
                    $('#updateWaterTestId').val(testId);

                    // Fetch water test data via AJAX
                    $.ajax({
                        url: 'ajax/get_water_test.php',
                        type: 'GET',
                        data: {
                            test_id: testId
                        },
                        success: function(response) {
                            const test = JSON.parse(response);
                            $('#updateWaterTestStatus').val(test.status);
                            $('#updateWaterTestNotes').val(test.admin_notes);
                            $('#updateWaterTestModal').modal('show');
                        }
                    });
                });

                // Note: Service request update button handler is defined later in the file

                // Handle concern update button (using event delegation)
                $(document).on('click', '.update-concern', function() {
                    const concernId = $(this).data('concern-id');
                    $('#updateConcernId').val(concernId);

                    // Fetch concern data via AJAX
                    $.ajax({
                        url: 'ajax/get_concern.php',
                        type: 'GET',
                        data: {
                            concern_id: concernId
                        },
                        success: function(response) {
                            const concern = JSON.parse(response);
                            $('#updateConcernStatus').val(concern.status);
                            $('#updateConcernResolution').val(concern.resolution_notes);
                            $('#updateConcernNotes').val(concern.admin_notes);
                            $('#updateConcernModal').modal('show');
                        }
                    });
                });

                // View appointment details (using event delegation)
                $(document).on('click', '.view-appointment', function() {
                    const appointmentId = $(this).data('appointment-id');
                    const row = $(this).closest('tr');

                    // Get data from the table row
                    const clientName = row.find('td:eq(1) strong').text().trim();
                    // Extract email and phone properly from the HTML structure
                    const smallText = row.find('td:eq(1) small').html();
                    const emailMatch = smallText.match(/<i class="bi bi-envelope[^>]*><\/i>([^<]*)/);
                    const phoneMatch = smallText.match(/<i class="bi bi-telephone[^>]*><\/i>([^<]*)/);
                    const clientEmail = emailMatch ? emailMatch[1].trim() : '';
                    const clientPhone = phoneMatch ? phoneMatch[1].trim() : '';
                    const appointmentDate = row.find('td:eq(2) strong').text().trim();
                    const appointmentTime = row.find('td:eq(2) small').text().trim();
                    const barangay = row.find('td:eq(3) .badge').text().trim();
                    const reason = row.find('td:eq(4) div').text().trim();
                    const status = row.find('td:eq(5) .status-badge').text().trim();

                    // Get admin feedback and cancellation reason from data attributes
                    const adminFeedback = row.data('reason-details') || '';
                    const cancellationReason = row.data('cancellation-reason') || '';

                    // Populate the modal
                    $('#clientName').text(clientName);
                    $('#clientEmail').text(clientEmail);
                    $('#clientPhone').text(clientPhone);
                    $('#appointmentDate').text(appointmentDate);
                    $('#appointmentTime').text(appointmentTime);
                    $('#appointmentBarangay').text(barangay);
                    $('#appointmentStatus').html('<span class="status-badge status-' + status.toLowerCase().replace(' ', '-') + '">' + status + '</span>');
                    $('#appointmentReason').text(reason);

                    // Show admin feedback if available
                    if (adminFeedback) {
                        $('#adminFeedback').show();
                        $('#adminFeedbackContent').text(adminFeedback);
                    } else {
                        $('#adminFeedback').hide();
                    }

                    // Show cancellation reason if cancelled
                    if (cancellationReason) {
                        $('#cancellationInfo').show();
                        $('#cancellationInfoContent').html(`
                            <div class="d-flex align-items-start">
                                <i class="bi bi-exclamation-triangle-fill me-2 mt-1 text-danger"></i>
                                <div>
                                    <strong>Cancelled by Client</strong><br>
                                    <span class="text-muted">${cancellationReason}</span>
                                </div>
                            </div>
                        `);
                    } else {
                        $('#cancellationInfo').hide();
                    }

                    $('#viewAppointmentModal').modal('show');
                });
                // Service Request Modal Handlers
                $(document).on('click', '.view-service-request', function() {
                    let request;
                    try {
                        const requestData = $(this).data('request');
                        if (typeof requestData === 'string') {
                            request = JSON.parse(requestData);
                        } else {
                            request = requestData;
                        }
                        console.log('Service Request Data:', request); // Debug log
                    } catch (error) {
                        console.error('Error parsing service request data:', error);
                        console.log('Raw data:', $(this).data('request'));
                        Swal.fire({
                            icon: 'error',
                            title: 'Error Loading Details',
                            text: 'Unable to load service request details. Please try again.',
                            confirmButtonText: 'OK'
                        });
                        return;
                    }

                    // Determine the appropriate alert style based on status
                    let adminResponseHtml = '';
                    if (request.admin_response) {
                        let alertClass = 'alert-info';
                        let icon = 'bi-megaphone';

                        if (request.status === 'rejected') {
                            alertClass = 'alert-danger';
                            icon = 'bi-x-circle';
                        } else if (request.status === 'confirmed') {
                            alertClass = 'alert-success';
                            icon = 'bi-check-circle';
                        } else if (request.status === 'in-progress') {
                            alertClass = 'alert-primary';
                            icon = 'bi-play-circle';
                        } else if (request.status === 'completed') {
                            alertClass = 'alert-success';
                            icon = 'bi-check-circle-fill';
                        } else if (request.status === 'rescheduled') {
                            alertClass = 'alert-warning';
                            icon = 'bi-calendar-week';
                        }

                        adminResponseHtml = `
                             <div class="mb-4">
                                 <h6 class="fw-bold mb-2"><i class="bi bi-chat-dots me-2"></i>Admin Response</h6>
                                 <div class="alert ${alertClass} p-3">
                                     <i class="bi ${icon} me-2"></i>
                                     <strong>${request.status.charAt(0).toUpperCase() + request.status.slice(1).replace('-', ' ')}</strong><br>
                                     ${request.admin_response}
                                 </div>
                             </div>
                         `;
                    }

                    const detailsHtml = `
                         <div class="request-details">
                             <!-- Request Header -->
                             <div class="row mb-4">
                                 <div class="col-md-4">
                                     <div class="d-flex align-items-center mb-2">
                                         <i class="bi bi-hash me-2 text-primary"></i>
                                         <strong class="me-2">Request ID:</strong>
                                         <span class="badge bg-primary fs-6">#${request.request_id}</span>
                                     </div>
                                 </div>
                                 <div class="col-md-4">
                                     <div class="d-flex align-items-center mb-2">
                                         <i class="bi bi-flag me-2 text-primary"></i>
                                         <strong class="me-2">Status:</strong>
                                         <span class="status-badge status-${request.status}">
                                             ${request.status.charAt(0).toUpperCase() + request.status.slice(1).replace('-', ' ')}
                                         </span>
                                     </div>
                                 </div>
                                 <div class="col-md-4">
                                     <div class="d-flex align-items-center mb-2">
                                         <i class="bi bi-calendar me-2 text-primary"></i>
                                         <strong class="me-2">Created:</strong>
                                         <span class="fs-6">${new Date(request.created_at).toLocaleDateString()}</span>
                                     </div>
                                 </div>
                             </div>
                             
                             <!-- Client Information -->
                             <div class="card mb-4">
                                 <div class="card-header bg-light">
                                     <h6 class="mb-0"><i class="bi bi-person-circle me-2"></i>Client Information</h6>
                                 </div>
                                 <div class="card-body">
                                     <div class="row">
                                         <div class="col-md-6">
                                             <div class="mb-3">
                                                 <strong class="text-primary">Client Name:</strong><br>
                                                 <span class="fs-6">${request.client_name}</span>
                                             </div>
                                             <div class="mb-3">
                                                 <strong class="text-primary">Email Address:</strong><br>
                                                 <span class="fs-6">
                                                     <i class="bi bi-envelope me-1"></i>${request.client_email}
                                                 </span>
                                             </div>
                                         </div>
                                         <div class="col-md-6">
                                             <div class="mb-3">
                                                 <strong class="text-primary">Contact Number:</strong><br>
                                                 <span class="fs-6">
                                                     <i class="bi bi-telephone me-1"></i>${request.client_phone}
                                                 </span>
                                             </div>
                                             <div class="mb-3">
                                                 <strong class="text-primary">Service Type:</strong><br>
                                                 <span class="fs-6 badge bg-info">${request.service_type}</span>
                                             </div>
                                         </div>
                                     </div>
                                 </div>
                             </div>
                             
                             <!-- Service Details -->
                             <div class="card mb-4">
                                 <div class="card-header bg-light">
                                     <h6 class="mb-0"><i class="bi bi-geo-alt me-2"></i>Service Details</h6>
                                 </div>
                                 <div class="card-body">
                                     <div class="row">
                                         <div class="col-md-6">
                                             <div class="mb-3">
                                                 <strong class="text-primary">Location:</strong><br>
                                                 <span class="fs-6">
                                                     <i class="bi bi-geo-alt me-1"></i>${request.location_name || 'Not specified'}
                                                 </span>
                                             </div>
                                             <div class="mb-3">
                                                 <strong class="text-primary">Purok/Street:</strong><br>
                                                 <span class="fs-6">
                                                     <i class="bi bi-house me-1"></i>${request.purok || 'Not specified'} ${request.street ? ' - ' + request.street : ''}
                                                 </span>
                                             </div>
                                             <div class="mb-3">
                                                 <strong class="text-primary">Landmark:</strong><br>
                                                 <span class="fs-6">
                                                     <i class="bi bi-geo-alt me-1"></i>${request.landmark || 'Not specified'}
                                                 </span>
                                             </div>
                                             <div class="mb-3">
                                                 <strong class="text-primary">Urgency Level:</strong><br>
                                                 <span class="badge bg-${request.urgency_level === 'high' ? 'danger' : (request.urgency_level === 'medium' ? 'warning' : 'info')} fs-6">
                                                     <i class="bi bi-exclamation-triangle me-1"></i>${request.urgency_level.charAt(0).toUpperCase() + request.urgency_level.slice(1)}
                                                 </span>
                                             </div>
                                         </div>
                                         <div class="col-md-6">
                                             <div class="mb-3">
                                                 <strong class="text-primary">Preferred Date:</strong><br>
                                                 <span class="fs-6">
                                                     <i class="bi bi-calendar-event me-1"></i>${new Date(request.preferred_date).toLocaleDateString('en-US', { 
                                                         year: 'numeric', 
                                                         month: 'long', 
                                                         day: 'numeric' 
                                                     })}
                                                 </span>
                                             </div>
                                             <div class="mb-3">
                                                 <strong class="text-primary">Preferred Time:</strong><br>
                                                 <span class="fs-6">
                                                     <i class="bi bi-clock me-1"></i>${request.preferred_time || 'Not specified'}
                                                 </span>
                                             </div>
                                             <div class="mb-3">
                                                 <strong class="text-primary">Assigned Worker:</strong><br>
                                                 ${request.assigned_worker ? 
                                                     `<span class="badge bg-success fs-6"><i class="bi bi-person-check me-1"></i>${request.assigned_worker}</span>
                                                     <br><small class="text-muted">Assigned: ${request.assigned_date ? new Date(request.assigned_date).toLocaleDateString() : 'Not specified'}</small>` : 
                                                     '<span class="text-muted fs-6"><i class="bi bi-person-x me-1"></i>Not assigned yet</span>'
                                                 }
                                             </div>
                                         </div>
                                     </div>
                                 </div>
                             </div>
                             
                             <!-- Description -->
                             <div class="card mb-4">
                                 <div class="card-header bg-light">
                                     <h6 class="mb-0"><i class="bi bi-file-text me-2"></i>Service Description</h6>
                                 </div>
                                 <div class="card-body">
                                     <div class="border rounded p-3 bg-light">
                                         <p class="mb-0">${request.description}</p>
                                     </div>
                                 </div>
                             </div>
                             
                             <!-- Admin Response -->
                             ${adminResponseHtml}
                             
                             <!-- Timestamps -->
                             <div class="card">
                                 <div class="card-header bg-light">
                                     <h6 class="mb-0"><i class="bi bi-clock-history me-2"></i>Timeline</h6>
                                 </div>
                                 <div class="card-body">
                                     <div class="row">
                                         <div class="col-md-6">
                                             <div class="mb-2">
                                                 <strong class="text-primary">Created:</strong><br>
                                                 <span class="fs-6">
                                                     <i class="bi bi-calendar-plus me-1"></i>${new Date(request.created_at).toLocaleString()}
                                                 </span>
                                             </div>
                                         </div>
                                         ${request.updated_at && request.updated_at !== request.created_at ? `
                                         <div class="col-md-6">
                                             <div class="mb-2">
                                                 <strong class="text-primary">Last Updated:</strong><br>
                                                 <span class="fs-6">
                                                     <i class="bi bi-calendar-check me-1"></i>${new Date(request.updated_at).toLocaleString()}
                                                 </span>
                                             </div>
                                         </div>
                                         ` : ''}
                                     </div>
                                 </div>
                             </div>
                         </div>
                     `;
                    document.getElementById('serviceRequestDetails').innerHTML = detailsHtml;
                });

                // Approve & Assign Worker Modal
                $(document).on('click', '.approve-assign-worker', function() {
                    const requestId = $(this).data('request-id');
                    const clientName = $(this).data('client-name');
                    const serviceType = $(this).data('service-type');
                    const clientEmail = $(this).data('client-email');
                    const clientPhone = $(this).data('client-phone');
                    const description = $(this).data('description');
                    const location = $(this).data('location');
                    const urgency = $(this).data('urgency');
                    const preferredDate = $(this).data('preferred-date');

                    $('#approve_request_id').val(requestId);
                    $('#approveRequestDetails').html(`
                         <div class="card">
                             <div class="card-header bg-success text-white">
                                 <h6 class="mb-0"><i class="bi bi-info-circle me-2"></i>Request Details</h6>
                             </div>
                             <div class="card-body">
                                 <div class="row">
                                     <div class="col-md-6">
                                         <div class="mb-3">
                                             <strong class="text-success">Client Name:</strong><br>
                                             <span class="fs-6">${clientName}</span>
                                         </div>
                                         <div class="mb-3">
                                             <strong class="text-success">Email:</strong><br>
                                             <span class="fs-6"><i class="bi bi-envelope me-1"></i>${clientEmail}</span>
                                         </div>
                                         <div class="mb-3">
                                             <strong class="text-success">Phone:</strong><br>
                                             <span class="fs-6"><i class="bi bi-telephone me-1"></i>${clientPhone}</span>
                                         </div>
                                     </div>
                                     <div class="col-md-6">
                                         <div class="mb-3">
                                             <strong class="text-success">Service Type:</strong><br>
                                             <span class="fs-6 badge bg-info">${serviceType}</span>
                                         </div>
                                         <div class="mb-3">
                                             <strong class="text-success">Location:</strong><br>
                                             <span class="fs-6"><i class="bi bi-geo-alt me-1"></i>${location || 'Not specified'}</span>
                                         </div>
                                         <div class="mb-3">
                                             <strong class="text-success">Urgency:</strong><br>
                                             <span class="badge bg-${urgency === 'high' ? 'danger' : (urgency === 'medium' ? 'warning' : 'info')} fs-6">${urgency.charAt(0).toUpperCase() + urgency.slice(1)}</span>
                                         </div>
                                         <div class="mb-3">
                                             <strong class="text-success">Preferred Date:</strong><br>
                                             <span class="fs-6"><i class="bi bi-calendar me-1"></i>${new Date(preferredDate).toLocaleDateString()}</span>
                                         </div>
                                     </div>
                                 </div>
                                 <div class="row">
                                     <div class="col-12">
                                         <div class="mb-3">
                                             <strong class="text-success">Description:</strong><br>
                                             <div class="border rounded p-2 bg-light">
                                                 <span class="fs-6">${description}</span>
                                             </div>
                                         </div>
                                     </div>
                                 </div>
                             </div>
                         </div>
                     `);
                });

                // Reject Service Request Modal
                $(document).on('click', '.reject-service-request', function() {
                    const requestId = $(this).data('request-id');
                    const clientName = $(this).data('client-name');
                    const serviceType = $(this).data('service-type');

                    $('#reject_request_id').val(requestId);
                    $('#rejectRequestDetails').html(`
                         <div class="alert alert-danger mb-3">
                             <i class="bi bi-exclamation-triangle me-2"></i>
                             You are about to reject the service request from <strong>${clientName}</strong>
                             for <strong>${serviceType}</strong>. Please provide a reason below.
                         </div>
                     `);

                    // Clear previous rejection reason
                    $('#rejection_reason').val('');
                });

                // Reschedule Service Request Modal
                $(document).on('click', '.reschedule-service-request', function() {
                    const requestId = $(this).data('request-id');
                    const clientName = $(this).data('client-name');
                    const serviceType = $(this).data('service-type');
                    const preferredDate = $(this).data('preferred-date');

                    $('#reschedule_request_id').val(requestId);
                    $('#rescheduleRequestDetails').html(`
                         <div class="alert alert-info">
                             <i class="bi bi-info-circle me-2"></i>
                             Rescheduling service request for <strong>${clientName}</strong><br>
                             Service: <strong>${serviceType}</strong><br>
                             Original Date: <strong>${new Date(preferredDate).toLocaleDateString()}</strong>
                         </div>
                     `);

                    // Set minimum date to tomorrow
                    const tomorrow = new Date();
                    tomorrow.setDate(tomorrow.getDate() + 1);
                    $('#new_preferred_date').attr('min', tomorrow.toISOString().split('T')[0]);
                });

                // Update/Reschedule Service Request Modal
                $(document).on('click', '.update-service-request', function() {
                    const request = JSON.parse($(this).data('request'));

                    $('#update_request_id').val(request.request_id);
                    $('#updateRequestDetails').html(`
                         <div class="card">
                             <div class="card-header bg-warning text-dark">
                                 <h6 class="mb-0"><i class="bi bi-pencil-square me-2"></i>Current Request Details</h6>
                             </div>
                             <div class="card-body">
                                 <div class="row">
                                     <div class="col-md-6">
                                         <div class="mb-3">
                                             <strong class="text-warning">Client Name:</strong><br>
                                             <span class="fs-6">${request.client_name}</span>
                                         </div>
                                         <div class="mb-3">
                                             <strong class="text-warning">Email:</strong><br>
                                             <span class="fs-6"><i class="bi bi-envelope me-1"></i>${request.client_email}</span>
                                         </div>
                                         <div class="mb-3">
                                             <strong class="text-warning">Phone:</strong><br>
                                             <span class="fs-6"><i class="bi bi-telephone me-1"></i>${request.client_phone}</span>
                                         </div>
                                         <div class="mb-3">
                                             <strong class="text-warning">Service Type:</strong><br>
                                             <span class="fs-6 badge bg-info">${request.service_type}</span>
                                         </div>
                                     </div>
                                     <div class="col-md-6">
                                         <div class="mb-3">
                                             <strong class="text-warning">Location:</strong><br>
                                             <span class="fs-6"><i class="bi bi-geo-alt me-1"></i>${request.location_name || 'Not specified'}</span>
                                         </div>
                                         <div class="mb-3">
                                             <strong class="text-warning">Current Preferred Date:</strong><br>
                                             <span class="fs-6">
                                                 <i class="bi bi-calendar-event me-1"></i>${new Date(request.preferred_date).toLocaleDateString()}
                                             </span>
                                         </div>
                                         <div class="mb-3">
                                             <strong class="text-warning">Current Urgency:</strong><br>
                                             <span class="fs-6 badge bg-${request.urgency_level === 'high' ? 'danger' : (request.urgency_level === 'medium' ? 'warning' : 'info')}">
                                                 ${request.urgency_level.charAt(0).toUpperCase() + request.urgency_level.slice(1)}
                                             </span>
                                         </div>
                                         <div class="mb-3">
                                             <strong class="text-warning">Status:</strong><br>
                                             <span class="fs-6 badge bg-${request.status === 'pending' ? 'warning' : (request.status === 'confirmed' ? 'success' : 'info')}">
                                                 ${request.status.charAt(0).toUpperCase() + request.status.slice(1).replace('-', ' ')}
                                             </span>
                                         </div>
                                     </div>
                                 </div>
                                 <div class="row">
                                     <div class="col-12">
                                         <div class="mb-3">
                                             <strong class="text-warning">Description:</strong><br>
                                             <div class="border rounded p-2 bg-light">
                                                 <span class="fs-6">${request.description}</span>
                                             </div>
                                         </div>
                                     </div>
                                 </div>
                             </div>
                         </div>
                     `);

                    // Populate the form fields with current values
                    $('#update_status').val(request.status);

                    // Set current assigned worker if exists
                    if (request.assigned_worker_id) {
                        $('#update_worker_id').val(request.assigned_worker_id);
                    } else {
                        $('#update_worker_id').val(''); // Not assigned
                    }

                    // Show the modal
                    $('#updateServiceRequestModal').modal('show');
                });

                // Note: Form submission handlers are already defined above in the main handlers section

                // Note: Form submission handlers are already defined above in the main handlers section

                // Mark In Progress Service Request
                $(document).on('click', '.mark-in-progress-service', function() {
                    const requestId = $(this).data('request-id');

                    Swal.fire({
                        title: 'Mark as In Progress?',
                        text: 'This will update the service request status to "In Progress"',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#06b6d4',
                        cancelButtonColor: '#6b7280',
                        confirmButtonText: 'Yes, Mark In Progress'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            const form = $('<form method="POST"></form>');
                            form.append('<input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">');
                            form.append('<input type="hidden" name="service_request_action" value="mark_in_progress">');
                            form.append('<input type="hidden" name="request_id" value="' + requestId + '">');
                            $('body').append(form);
                            form.submit();
                        }
                    });
                });

                // Mark Completed Service Request
                $(document).on('click', '.mark-completed-service', function() {
                    const requestId = $(this).data('request-id');

                    Swal.fire({
                        title: 'Mark as Completed?',
                        text: 'This will update the service request status to "Completed"',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#10b981',
                        cancelButtonColor: '#6b7280',
                        confirmButtonText: 'Yes, Mark Completed'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            const form = $('<form method="POST"></form>');
                            form.append('<input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">');
                            form.append('<input type="hidden" name="service_request_action" value="mark_completed">');
                            form.append('<input type="hidden" name="request_id" value="' + requestId + '">');
                            $('body').append(form);
                            form.submit();
                        }
                    });
                });

                // View detail modals for other items
                // $('.view-client, .view-water-test').click(function() {
                //     // This would be implemented to show detailed view modals
                //     // Implementation would depend on your specific requirements
                //     alert('View details functionality would be implemented here');
                // });
                // Success Message Handlers for Service Requests
                <?php if (isset($_SESSION['success_message'])): ?>
                    document.addEventListener('DOMContentLoaded', function() {
                        const message = '<?php echo addslashes($_SESSION['success_message']); ?>';

                        if (message.includes('approved') || message.includes('assigned')) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Service Request Approved!',
                                text: message,
                                confirmButtonText: 'OK'
                            });
                        } else if (message.includes('rejected')) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Service Request Rejected!',
                                text: message,
                                confirmButtonText: 'OK'
                            });
                        } else if (message.includes('rescheduled')) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Service Request Rescheduled!',
                                text: message,
                                confirmButtonText: 'OK'
                            });
                        } else if (message.includes('in-progress')) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Service Request In Progress!',
                                text: message,
                                confirmButtonText: 'OK'
                            });
                        } else if (message.includes('completed')) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Service Request Completed!',
                                text: message,
                                confirmButtonText: 'OK'
                            });
                        } else if (message.includes('concern')) {
                            if (message.includes('completed')) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Concern Completed!',
                                    text: message,
                                    confirmButtonText: 'OK'
                                });
                            } else if (message.includes('escalated')) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Concern Escalated!',
                                    text: message,
                                    confirmButtonText: 'OK'
                                });
                            } else if (message.includes('created')) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Concern Created!',
                                    text: message,
                                    confirmButtonText: 'OK'
                                });
                            } else {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Concern Updated!',
                                    text: message,
                                    confirmButtonText: 'OK'
                                });
                            }
                        }
                    });
                <?php endif; ?>

                // Communication Flow Management
                // Handle appointment management
                $('.manage-appointment').click(function() {
                    const appointmentId = $(this).data('appointment-id');
                    $('#manageAppointmentId').val(appointmentId);

                    // Fetch appointment data
                    $.ajax({
                        url: 'ajax/get_appointment.php',
                        type: 'GET',
                        data: {
                            appointment_id: appointmentId
                        },
                        success: function(response) {
                            const appointment = JSON.parse(response);
                            $('#manageAppointmentStatus').val(appointment.status);
                            $('#manageAppointmentNotes').val(appointment.admin_notes);
                            $('#manageAppointmentModal').modal('show');
                        }
                    });
                });
                // Handle service request management
                $('.manage-service-request').click(function() {
                    const requestId = $(this).data('request-id');
                    $('#manageServiceRequestId').val(requestId);

                    // Fetch service request data
                    $.ajax({
                        url: 'ajax/get_service_request.php',
                        type: 'GET',
                        data: {
                            request_id: requestId
                        },
                        success: function(response) {
                            const request = JSON.parse(response);
                            $('#manageServiceRequestStatus').val(request.status);
                            $('#manageServiceRequestNotes').val(request.admin_notes);
                            $('#manageServiceRequestModal').modal('show');
                        }
                    });
                });

                // Handle concern management
                $('.manage-concern').click(function() {
                    const concernId = $(this).data('concern-id');
                    $('#manageConcernId').val(concernId);

                    // Fetch concern data
                    $.ajax({
                        url: 'ajax/get_concern.php',
                        type: 'GET',
                        data: {
                            concern_id: concernId
                        },
                        success: function(response) {
                            const concern = JSON.parse(response);
                            $('#manageConcernStatus').val(concern.status);
                            $('#manageConcernResponse').val(concern.admin_response);
                            $('#manageConcernModal').modal('show');
                        }
                    });
                });
                // Show success/error messages with SweetAlert
                <?php if (isset($_SESSION['success_message'])): ?>
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: '<?= addslashes($_SESSION['success_message']) ?>',
                        confirmButtonColor: '#10b981'
                    }).then((result) => {
                        // If this is a concern-related success message and we're on the concerns tab, update the alert
                        const message = '<?= addslashes($_SESSION['success_message']) ?>';
                        if ((message.includes('Concern updated') || message.includes('Concern escalated') ||
                                message.includes('Concern marked as completed') || message.includes('New concern')) &&
                            $('#concerns').hasClass('active')) {
                            // Reload the page to update the success alert and table
                            setTimeout(() => {
                                location.reload();
                            }, 1500);
                        }

                        // Check if this is an escalation success message and redirect to service requests
                        <?php if (isset($_SESSION['redirect_to_service_request'])): ?>
                            if (message.includes('escalated to Service Request')) {
                                setTimeout(() => {
                                    // Redirect to service requests page
                                    // Redirect removed: Service Requests page deprecated
                                }, 2000);
                            }
                        <?php unset($_SESSION['redirect_to_service_request']);
                        endif; ?>
                    });
                <?php unset($_SESSION['success_message']);
                endif; ?>

                <?php if (isset($_SESSION['error_message'])): ?>
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: '<?= addslashes($_SESSION['error_message']) ?>',
                        confirmButtonColor: '#ef4444'
                    });
                <?php unset($_SESSION['error_message']);
                endif; ?>

                // Reinitialize tooltips after any content changes
                function reinitializeTooltips() {
                    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
                    var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
                        return new bootstrap.Tooltip(tooltipTriggerEl);
                    });
                }

                // Initialize tooltips on page load
                reinitializeTooltips();

                // Enhanced tab stability and consistency
                const navTabs = document.querySelectorAll('.nav-tabs .nav-link');

                // Prevent layout shifts during tab transitions
                navTabs.forEach(function(tab) {
                    // Set fixed positioning
                    tab.style.position = 'relative';
                    tab.style.zIndex = '1';
                    tab.style.transform = 'translateZ(0)';
                    tab.style.backfaceVisibility = 'hidden';
                    tab.style.isolation = 'isolate';

                    tab.addEventListener('click', function(e) {
                        // Add smooth transition class
                        this.style.transition = 'all 0.3s ease';

                        // Ensure consistent positioning
                        this.style.transform = 'translateZ(0)';
                        this.style.backfaceVisibility = 'hidden';
                    });

                    // Add stability on hover
                    tab.addEventListener('mouseenter', function() {
                        this.style.transform = 'translateZ(0)';
                    });

                    tab.addEventListener('mouseleave', function() {
                        this.style.transform = 'translateZ(0)';
                    });
                });

                // Ensure tab container stability
                const tabContainer = document.querySelector('.nav-tabs');
                if (tabContainer) {
                    tabContainer.style.contain = 'layout';
                    tabContainer.style.willChange = 'auto';
                    tabContainer.style.position = 'sticky';
                    tabContainer.style.top = '0';
                    tabContainer.style.zIndex = '1000';
                    tabContainer.style.background = '#fff';
                    tabContainer.style.boxShadow = '0 2px 4px rgba(0,0,0,0.1)';
                }

                // Prevent content from affecting tab layout
                const tabContent = document.querySelector('.tab-content');
                if (tabContent) {
                    tabContent.style.position = 'relative';
                    tabContent.style.zIndex = '1';
                    tabContent.style.marginTop = '0';
                }

                // Reinitialize tooltips after pagination or content changes
                $(document).on('click', '.page-link', function() {
                    setTimeout(function() {
                        reinitializeTooltips();
                    }, 100);
                });

                // Concern Management JavaScript - Using Event Delegation
                // View Concern Modal - Event Delegation
                $(document).on('click', '.view-concern', function(e) {
                    e.preventDefault();
                    const concernId = $(this).data('concern-id');
                    fetchConcernDetails(concernId, 'view');
                });

                // Update Concern Modal - Event Delegation
                $(document).on('click', '.update-concern', function(e) {
                    e.preventDefault();
                    const concernId = $(this).data('concern-id');
                    fetchConcernDetails(concernId, 'update');
                });

                // Escalate Concern Modal - Event Delegation
                $(document).on('click', '.escalate-concern', function(e) {
                    e.preventDefault();
                    const concernId = $(this).data('concern-id');
                    const concernType = $(this).data('concern-type');
                    const clientName = $(this).data('client-name');

                    $('#escalateConcernId').val(concernId);

                    // Update modal title with concern details
                    $('#escalateConcernModal .modal-title').html(`
        <i class="bi bi-arrow-up-circle me-2"></i>Escalate Concern #${concernId}
        <br><small class="text-muted">${concernType} - ${clientName}</small>
    `);

                    // Show the modal
                    const escalateModal = new bootstrap.Modal(document.getElementById('escalateConcernModal'));
                    escalateModal.show();
                });

                // Handle form submission
                $('#escalateConcernModal form').on('submit', function(e) {
                    e.preventDefault();

                    const form = this;
                    const assignedTeam = $('select[name="assigned_team"]').val();

                    if (!assignedTeam) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Team Assignment Required',
                            text: 'Please select a team to assign this concern to.',
                            confirmButtonText: 'OK'
                        });
                        return;
                    }

                    // Show confirmation dialog
                    Swal.fire({
                        title: 'Escalate Concern',
                        html: `Are you sure you want to escalate this concern to a service request?<br><br>
               It will be assigned to <strong>${assignedTeam}</strong> and the client will be notified.`,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#fd7e14',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: 'Yes, Escalate',
                        cancelButtonText: 'Cancel'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // Show loading state
                            Swal.fire({
                                title: 'Processing...',
                                text: 'Escalating concern to service request...',
                                allowOutsideClick: false,
                                didOpen: () => {
                                    Swal.showLoading();
                                }
                            });

                            // Submit the form
                            form.submit();
                        }
                    });
                });
                // Complete Concern Modal - Event Delegation
                $(document).on('click', '.complete-concern', function(e) {
                    e.preventDefault();
                    const concernId = $(this).data('concern-id');
                    const concernType = $(this).data('concern-type');
                    const clientName = $(this).data('client-name');

                    $('#completeConcernId').val(concernId);

                    // Show confirmation with details
                    Swal.fire({
                        title: 'Resolve Concern',
                        html: `Are you ready to mark this concern as resolved?<br><br>
                               <strong>Client:</strong> ${clientName}<br>
                               <strong>Type:</strong> ${concernType}<br>
                               <strong>ID:</strong> #${concernId}`,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#28a745',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: 'Yes, Resolve',
                        cancelButtonText: 'Cancel'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            const completeModal = new bootstrap.Modal(document.getElementById('completeConcernModal'));
                            completeModal.show();
                        }
                    });
                });

                // Edit from View Modal - Event Delegation
                $(document).on('click', '.edit-from-view', function(e) {
                    e.preventDefault();
                    const concernId = $('#viewConcernId').val();
                    if (concernId) {
                        fetchConcernDetails(concernId, 'update');
                    }
                });

                // Escalate from View Modal - Event Delegation
                $(document).on('click', '.escalate-from-view', function(e) {
                    e.preventDefault();
                    const concernId = $('#viewConcernId').val();
                    if (!concernId) return;

                    // After the view modal hides, open escalate modal with context
                    const viewModalEl = document.getElementById('viewConcernModal');
                    const existingViewInstance = bootstrap.Modal.getInstance(viewModalEl);
                    if (existingViewInstance) {
                        viewModalEl.addEventListener('hidden.bs.modal', function onHidden() {
                            viewModalEl.removeEventListener('hidden.bs.modal', onHidden);

                            // Set id and title context; fetch minimal details for header if needed
                            $('#escalateConcernId').val(concernId);
                            $('#escalateConcernModal .modal-title').html(`
                                <i class="bi bi-arrow-up-circle me-2"></i>Escalate Concern #${concernId}
                            `);
                            const escalateModal = new bootstrap.Modal(document.getElementById('escalateConcernModal'));
                            escalateModal.show();
                        });
                        existingViewInstance.hide();
                    } else {
                        $('#escalateConcernId').val(concernId);
                        const escalateModal = new bootstrap.Modal(document.getElementById('escalateConcernModal'));
                        escalateModal.show();
                    }
                });

                // Update notification status when checkbox changes
                $(document).on('change', '#notifyClient', function() {
                    updateNotificationStatus();
                });

                // Concern Modal Form Submissions
                $('#updateConcernModal form').on('submit', function(e) {
                    e.preventDefault();

                    const form = this;
                    const status = $('#updateConcernStatus').val();
                    const urgency = $('#updateConcernUrgency').val();
                    const notes = $('#updateConcernNotes').val().trim();
                    const resolution = $('#updateConcernResolution').val().trim();
                    const notifyClient = $('#notifyClient').is(':checked');

                    console.log('Form submission triggered');
                    console.log('Status:', status);
                    console.log('Urgency:', urgency);
                    console.log('Notes:', notes);
                    console.log('Resolution:', resolution);
                    console.log('Notify Client:', notifyClient);

                    if (!status) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Status Required',
                            text: 'Please select a status for this concern.',
                            confirmButtonText: 'OK'
                        });
                        return;
                    }

                    // Show confirmation dialog
                    Swal.fire({
                        title: 'Update Concern',
                        text: `Are you sure you want to update this concern to "${status}" status?${notifyClient ? ' The client will be notified.' : ''}`,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#3085d6',
                        cancelButtonColor: '#d33',
                        confirmButtonText: 'Yes, Update',
                        cancelButtonText: 'Cancel'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            console.log('User confirmed update');

                            // Show loading state
                            Swal.fire({
                                title: 'Processing...',
                                text: 'Updating concern...',
                                allowOutsideClick: false,
                                didOpen: () => {
                                    Swal.showLoading();
                                }
                            });

                            // Submit the form using the stored reference
                            console.log('Submitting form...');
                            form.submit();
                        }
                    });
                });

                $('#escalateConcernModal form').on('submit', function(e) {
                    e.preventDefault();

                    const form = this;
                    const priority = $('select[name="priority"]').val();
                    const assignedTeam = $('select[name="assigned_team"]').val();
                    const escalationNotes = $('textarea[name="escalation_notes"]').val().trim();

                    if (!assignedTeam) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Team Assignment Required',
                            text: 'Please select a team to assign this concern to.',
                            confirmButtonText: 'OK'
                        });
                        return;
                    }

                    // Show confirmation dialog
                    Swal.fire({
                        title: 'Escalate Concern',
                        text: `Are you sure you want to escalate this concern to a service request? It will be assigned to ${assignedTeam} with ${priority} priority.`,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#3085d6',
                        cancelButtonColor: '#d33',
                        confirmButtonText: 'Yes, Escalate',
                        cancelButtonText: 'Cancel'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // Show loading state
                            Swal.fire({
                                title: 'Processing...',
                                text: 'Escalating concern to service request...',
                                allowOutsideClick: false,
                                didOpen: () => {
                                    Swal.showLoading();
                                }
                            });

                            // Submit the form using the stored reference
                            form.submit();
                        }
                    });
                });

                $('#completeConcernModal form').on('submit', function(e) {
                    e.preventDefault();

                    const form = this;
                    const resolution = $('#completeResolutionNotes').val().trim();

                    if (!resolution) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Resolution Required',
                            text: 'Please provide a resolution summary to resolve this concern.',
                            confirmButtonText: 'OK'
                        });
                        return;
                    }

                    Swal.fire({
                        title: 'Processing...',
                        text: 'Resolving concern...',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    // Submit the form using the stored reference
                    form.submit();
                });

                // Helper function to get urgency badge class
                function getUrgencyBadgeClass(urgency) {
                    switch (urgency.toLowerCase()) {
                        case 'critical':
                        case 'emergency':
                        case 'danger':
                        case 'high':
                            return 'urgency-danger';
                        case 'medium':
                            return 'urgency-medium';
                        case 'low':
                            return 'urgency-low';
                        default:
                            return 'urgency-low';
                    }
                }

                // Helper function to get status badge class
                function getStatusBadgeClass(status) {
                    switch (status.toLowerCase()) {
                        case 'pending':
                            return 'warning';
                        case 'in_progress':
                            return 'primary';
                        case 'resolved':
                            return 'success';
                        case 'rejected':
                            return 'danger';
                        default:
                            return 'secondary';
                    }
                }

                // Function to update notification status
                function updateNotificationStatus() {
                    const isChecked = $('#notifyClient').is(':checked');
                    const statusElement = $('#notificationStatus');

                    if (isChecked) {
                        statusElement.text('Send notification to client').removeClass('text-muted').addClass('text-success');
                    } else {
                        statusElement.text('No notification will be sent').removeClass('text-success').addClass('text-muted');
                    }
                }

                function fetchConcernDetails(concernId, action) {
                    // Show loading state
                    Swal.fire({
                        title: 'Loading...',
                        text: 'Fetching concern details',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    $.ajax({
                        url: `ajax/get_concern_details.php?id=${concernId}`,
                        type: 'GET',
                        dataType: 'json',
                        success: function(data) {
                            Swal.close();

                            if (data.success) {
                                const concern = data.concern;

                                if (action === 'view') {
                                    // Populate view modal with comprehensive details (scoped to modal to avoid ID collisions)
                                    const $vc = $('#viewConcernModal');
                                    $vc.find('#viewClientName').text(concern.client_name);
                                    $vc.find('#viewClientEmail').text(concern.client_email);
                                    $vc.find('#viewClientPhone').text(concern.client_phone);
                                    $vc.find('#viewConcernType').text(concern.concern_type);
                                    $vc.find('#viewLocation').text(concern.location_name || 'N/A');

                                    // Set urgency with proper badge class
                                    const urgencyClass = getUrgencyBadgeClass(concern.urgency);
                                    $vc.find('#viewUrgency').removeClass().addClass(`badge bg-${urgencyClass}`).text(concern.urgency.charAt(0).toUpperCase() + concern.urgency.slice(1));

                                    // Set status with proper badge class
                                    const statusClass = getStatusBadgeClass(concern.status);
                                    $vc.find('#viewStatus').removeClass().addClass(`badge bg-${statusClass}`).text(concern.status.charAt(0).toUpperCase() + concern.status.slice(1));
                                    $vc.find('#viewDescription').text(concern.description);
                                    $vc.find('#viewContactPreference').text(concern.contact_preference || 'Not specified');

                                    // Enhanced admin notes display
                                    if (concern.admin_notes && concern.admin_notes.trim() !== '' && concern.admin_notes !== 'null') {
                                        $vc.find('#viewAdminNotes').html(`
                                            <div class="alert alert-info mb-0">
                                                <strong><i class="bi bi-shield-check me-2"></i>Internal Notes:</strong><br>
                                                ${concern.admin_notes.replace(/\n/g, '<br>')}
                                            </div>
                                        `);
                                    } else {
                                        $vc.find('#viewAdminNotes').html('<p class="text-muted mb-0"><small>No admin notes available</small></p>');
                                    }

                                    // Enhanced resolution notes display
                                    if (concern.resolution_notes && concern.resolution_notes.trim() !== '' && concern.resolution_notes !== 'null') {
                                        $vc.find('#viewResolutionNotes').html(`
                                            <div class="alert alert-success mb-0">
                                                <strong><i class="bi bi-check-circle me-2"></i>Resolution Notes:</strong><br>
                                                ${concern.resolution_notes.replace(/\n/g, '<br>')}
                                            </div>
                                        `);
                                    } else {
                                        $vc.find('#viewResolutionNotes').html('<p class="text-muted mb-0"><small>No resolution notes available</small></p>');
                                    }

                                    $vc.find('#viewCreatedAt').text(new Date(concern.created_at).toLocaleString());
                                    $vc.find('#viewUpdatedAt').text(new Date(concern.updated_at).toLocaleString());

                                    // Show/hide updated timestamp row
                                    if (concern.updated_at && concern.updated_at !== concern.created_at) {
                                        $vc.find('#viewUpdatedAtRow').show();
                                    } else {
                                        $vc.find('#viewUpdatedAtRow').hide();
                                    }

                                    // Handle desired outcome
                                    if (concern.desired_outcome && concern.desired_outcome.trim() !== '') {
                                        $vc.find('#viewDesiredOutcome').text(concern.desired_outcome);
                                        $vc.find('#viewDesiredOutcomeRow').show();
                                    } else {
                                        $vc.find('#viewDesiredOutcomeRow').hide();
                                    }

                                    // Handle additional information
                                    let hasAdditionalInfo = false;

                                    if (concern.estimated_resolution_date && concern.estimated_resolution_date.trim() !== '') {
                                        $vc.find('#viewEstimatedDate').text(new Date(concern.estimated_resolution_date).toLocaleDateString());
                                        $vc.find('#viewEstimatedDateContainer').show();
                                        hasAdditionalInfo = true;
                                    } else {
                                        $vc.find('#viewEstimatedDateContainer').hide();
                                    }

                                    if (concern.assigned_to && concern.assigned_to.trim() !== '') {
                                        $vc.find('#viewAssignedTo').text(concern.assigned_to);
                                        $vc.find('#viewAssignedToContainer').show();
                                        hasAdditionalInfo = true;
                                    } else {
                                        $vc.find('#viewAssignedToContainer').hide();
                                    }

                                    if (hasAdditionalInfo) {
                                        $vc.find('#viewAdditionalInfoRow').show();
                                    } else {
                                        $vc.find('#viewAdditionalInfoRow').hide();
                                    }

                                    // Enhanced photo display
                                    const photoContainer = $vc.find('#viewPhotoContainer');
                                    if (concern.photo && concern.photo.trim() !== '' && concern.photo !== 'null') {
                                        photoContainer.html(`
                                            <div class="text-center">
                                                <img src="uploads/concerns/${concern.photo}" class="img-fluid rounded" 
                                                     style="max-height: 300px; cursor: pointer;" 
                                                     alt="Concern Photo" 
                                                     onclick="window.open('uploads/concerns/${concern.photo}', '_blank')">
                                                <br><small class="text-muted mt-2">Click to view full size</small>
                                            </div>
                                        `);
                                    } else {
                                        photoContainer.html('<p class="text-muted mb-0">No photo attached</p>');
                                    }

                                    // Store concern ID for edit action
                                    $vc.find('#viewConcernId').val(concernId);

                                    const viewModal = new bootstrap.Modal(document.getElementById('viewConcernModal'));
                                    viewModal.show();
                                } else if (action === 'update') {
                                    // Populate update modal with comprehensive data
                                    $('#updateConcernId').val(concernId);

                                    // Populate current concern information
                                    $('#updateClientName').text(concern.client_name);
                                    $('#updateConcernType').text(concern.concern_type);
                                    $('#updateLocation').text(concern.location_name || 'N/A');

                                    // Set current status and urgency with badges
                                    const currentStatusClass = getStatusBadgeClass(concern.status);
                                    $('#updateCurrentStatus').removeClass().addClass(`badge bg-${currentStatusClass}`).text(concern.status.charAt(0).toUpperCase() + concern.status.slice(1));

                                    const currentUrgencyClass = getUrgencyBadgeClass(concern.urgency);
                                    $('#updateCurrentUrgency').removeClass().addClass(`badge bg-${currentUrgencyClass}`).text(concern.urgency.charAt(0).toUpperCase() + concern.urgency.slice(1));

                                    $('#updateSubmittedDate').text(new Date(concern.created_at).toLocaleString());

                                    // Populate form fields
                                    $('#updateConcernStatus').val(concern.status);
                                    $('#updateConcernUrgency').val(concern.urgency);
                                    $('#updateConcernNotes').val(concern.admin_notes || '');
                                    $('#updateConcernResolution').val(concern.resolution_notes || '');
                                    $('#updateEstimatedDate').val(concern.estimated_resolution_date || '');
                                    $('#updateAssignedTo').val(concern.assigned_to || '');

                                    // Update notification status
                                    updateNotificationStatus();

                                    // If the view modal is open, hide it before opening the update modal to avoid overlay
                                    const viewModalEl = document.getElementById('viewConcernModal');
                                    const existingViewInstance = bootstrap.Modal.getInstance(viewModalEl);
                                    if (existingViewInstance) {
                                        viewModalEl.addEventListener('hidden.bs.modal', function onHidden() {
                                            viewModalEl.removeEventListener('hidden.bs.modal', onHidden);
                                            const updateModal = new bootstrap.Modal(document.getElementById('updateConcernModal'));
                                            updateModal.show();
                                        });
                                        existingViewInstance.hide();
                                    } else {
                                        const updateModal = new bootstrap.Modal(document.getElementById('updateConcernModal'));
                                        updateModal.show();
                                    }
                                }
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error',
                                    text: data.message || 'Failed to load concern details'
                                });
                            }
                        },
                        error: function(xhr, status, error) {
                            Swal.close();
                            console.error('Error:', error);
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: 'An error occurred while fetching concern details.'
                            });
                        }
                    });
                }
            });

            // Email functionality
            // Handle send email button click
            $('.send-email').on('click', function() {
                const clientId = $(this).data('client-id');
                const clientName = $(this).data('client-name');
                const clientEmail = $(this).data('client-email');

                $('#email_client_id').val(clientId);
                $('#email_recipient').val(clientEmail);
                $('#email_subject').val('');
                $('#email_body').val('');
                $('#email_template').val('');
                $('#email_priority').prop('checked', false);
            });

            // Handle email template selection
            $('#email_template, #bulk_template').on('change', function() {
                const template = $(this).val();
                const bodyField = $(this).attr('id') === 'email_template' ? '#email_body' : '#bulk_body';

                if (template) {
                    let templateBody = '';
                    switch (template) {
                        case 'welcome':
                            templateBody = 'Welcome to our sanitary system! We are excited to have you as part of our community. Please feel free to explore our services and don\'t hesitate to contact us if you have any questions.';
                            break;
                        case 'appointment_reminder':
                            templateBody = 'This is a friendly reminder about your upcoming appointment. Please make sure to arrive 10 minutes early and bring any required documents.';
                            break;
                        case 'service_update':
                            templateBody = 'We have an important service update for you. Please review the information below and contact us if you have any questions.';
                            break;
                        case 'general_notice':
                            templateBody = 'We would like to inform you about the following important information. Please take a moment to read through the details below.';
                            break;
                        case 'newsletter':
                            templateBody = 'Dear {name},\n\nWe hope this message finds you well. We have some exciting updates and news to share with you.\n\nBest regards,\nSanitary System Team';
                            break;
                        case 'service_announcement':
                            templateBody = 'Dear {name},\n\nWe are pleased to announce new services and improvements to our sanitary system. Please review the information below.\n\nBest regards,\nSanitary System Team';
                            break;
                        case 'maintenance_notice':
                            templateBody = 'Dear {name},\n\nWe would like to inform you about scheduled maintenance that may affect our services. Please see the details below.\n\nBest regards,\nSanitary System Team';
                            break;
                        case 'holiday_greeting':
                            templateBody = 'Dear {name},\n\nWe hope you are having a wonderful time! We wanted to take a moment to wish you well and thank you for being part of our community.\n\nBest regards,\nSanitary System Team';
                            break;
                    }
                    $(bodyField).val(templateBody);
                }
            });

            // Handle email form submission
            $('#sendEmailForm').on('submit', function(e) {
                e.preventDefault();

                const formData = new FormData(this);

                Swal.fire({
                    title: 'Sending Email...',
                    text: 'Please wait while we send your email.',
                    allowOutsideClick: false,
                    showConfirmButton: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                $.ajax({
                    url: 'client.php',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        Swal.close();
                        $('#sendEmailModal').modal('hide');
                        location.reload();
                    },
                    error: function() {
                        Swal.close();
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Failed to send email. Please try again.'
                        });
                    }
                });
            });

            // Handle bulk email form submission
            $('#bulkEmailForm').on('submit', function(e) {
                e.preventDefault();

                const recipients = $('#bulk_recipients').val();
                const subject = $('#bulk_subject').val();
                const body = $('#bulk_body').val();

                if (!recipients || !subject || !body) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Missing Information',
                        text: 'Please fill in all required fields.'
                    });
                    return;
                }

                Swal.fire({
                    title: 'Send Bulk Email?',
                    text: `This will send an email to ${recipients} clients. Are you sure?`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, Send Email',
                    cancelButtonText: 'Cancel'
                }).then((result) => {
                    if (result.isConfirmed) {
                        const formData = new FormData(this);

                        Swal.fire({
                            title: 'Sending Bulk Email...',
                            text: 'Please wait while we send emails to all recipients.',
                            allowOutsideClick: false,
                            showConfirmButton: false,
                            didOpen: () => {
                                Swal.showLoading();
                            }
                        });

                        $.ajax({
                            url: 'client.php',
                            type: 'POST',
                            data: formData,
                            processData: false,
                            contentType: false,
                            success: function(response) {
                                Swal.close();
                                $('#bulkEmailModal').modal('hide');
                                location.reload();
                            },
                            error: function() {
                                Swal.close();
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error',
                                    text: 'Failed to send bulk email. Please try again.'
                                });
                            }
                        });
                    }
                });
            });
            // Enhanced Table Functionality Helper Functions

            function addStatusFilters() {
                // Add status filter for Appointments table
                if ($('#appointmentsTable').length) {
                    const appointmentsFilter = `
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="appointmentStatusFilter" class="form-label">Filter by Status:</label>
                                <select id="appointmentStatusFilter" class="form-select form-select-sm">
                                    <option value="">All Statuses</option>
                                    <option value="pending">Pending</option>
                                    <option value="approved">Approved</option>
                                    <option value="rejected">Rejected</option>
                                    <option value="completed">Completed</option>
                                    <option value="cancelled">Cancelled</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="appointmentDateFilter" class="form-label">Filter by Date:</label>
                                <input type="date" id="appointmentDateFilter" class="form-control form-control-sm">
                            </div>
                        </div>
                    `;
                    $('#appointmentsTable').closest('.table-responsive').before(appointmentsFilter);

                    // Apply filters
                    $('#appointmentStatusFilter, #appointmentDateFilter').on('change', function() {
                        const table = $('#appointmentsTable').DataTable();
                        const statusFilter = $('#appointmentStatusFilter').val();
                        const dateFilter = $('#appointmentDateFilter').val();

                        // Clear existing filters
                        table.columns().search('');

                        // Apply status filter
                        if (statusFilter) {
                            table.column(5).search(statusFilter, true, false);
                        }

                        // Apply date filter
                        if (dateFilter) {
                            table.column(2).search(dateFilter, true, false);
                        }

                        table.draw();
                    });
                }

                // Add status filter for Service Requests table
                if ($('#serviceRequestsTable').length) {
                    const serviceRequestsFilter = `
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label for="serviceStatusFilter" class="form-label">Filter by Status:</label>
                                <select id="serviceStatusFilter" class="form-select form-select-sm">
                                    <option value="">All Statuses</option>
                                    <option value="pending">Pending</option>
                                    <option value="confirmed">Confirmed</option>
                                    <option value="in-progress">In Progress</option>
                                    <option value="completed">Completed</option>
                                    <option value="rejected">Rejected</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="serviceUrgencyFilter" class="form-label">Filter by Urgency:</label>
                                <select id="serviceUrgencyFilter" class="form-select form-select-sm">
                                    <option value="">All Urgency Levels</option>
                                    <option value="high">High</option>
                                    <option value="medium">Medium</option>
                                    <option value="low">Low</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="serviceDateFilter" class="form-label">Filter by Date:</label>
                                <input type="date" id="serviceDateFilter" class="form-control form-control-sm">
                            </div>
                        </div>
                    `;
                    $('#serviceRequestsTable').closest('.table-responsive').before(serviceRequestsFilter);

                    // Apply filters
                    $('#serviceStatusFilter, #serviceUrgencyFilter, #serviceDateFilter').on('change', function() {
                        const table = $('#serviceRequestsTable').DataTable();
                        const statusFilter = $('#serviceStatusFilter').val();
                        const urgencyFilter = $('#serviceUrgencyFilter').val();
                        const dateFilter = $('#serviceDateFilter').val();

                        // Clear existing filters
                        table.columns().search('');

                        // Apply status filter
                        if (statusFilter) {
                            table.column(5).search(statusFilter, true, false);
                        }

                        // Apply urgency filter
                        if (urgencyFilter) {
                            table.column(4).search(urgencyFilter, true, false);
                        }

                        // Apply date filter
                        if (dateFilter) {
                            table.column(8).search(dateFilter, true, false);
                        }

                        table.draw();
                    });
                }

                // Add status filter for Concerns table
                if ($('#concernsTable').length) {
                    const concernsFilter = `
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label for="concernStatusFilter" class="form-label">Filter by Status:</label>
                                <select id="concernStatusFilter" class="form-select form-select-sm">
                                    <option value="">All Statuses</option>
                                    <option value="pending">Pending</option>
                                    <option value="in_progress">In Progress</option>
                                    <option value="resolved">Resolved</option>
                                    <option value="rejected">Rejected</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="concernUrgencyFilter" class="form-label">Filter by Urgency:</label>
                                <select id="concernUrgencyFilter" class="form-select form-select-sm">
                                    <option value="">All Urgency Levels</option>
                                    <option value="critical">Critical</option>
                                    <option value="emergency">Emergency</option>
                                    <option value="high">High</option>
                                    <option value="medium">Medium</option>
                                    <option value="low">Low</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="concernDateFilter" class="form-label">Filter by Date:</label>
                                <input type="date" id="concernDateFilter" class="form-control form-control-sm">
                            </div>
                        </div>
                    `;
                    $('#concernsTable').closest('.table-responsive').before(concernsFilter);

                    // Apply filters
                    $('#concernStatusFilter, #concernUrgencyFilter, #concernDateFilter').on('change', function() {
                        const table = $('#concernsTable').DataTable();
                        const statusFilter = $('#concernStatusFilter').val();
                        const urgencyFilter = $('#concernUrgencyFilter').val();
                        const dateFilter = $('#concernDateFilter').val();

                        // Clear existing filters
                        table.columns().search('');

                        // Apply status filter
                        if (statusFilter) {
                            table.column(5).search(statusFilter, true, false);
                        }

                        // Apply urgency filter
                        if (urgencyFilter) {
                            table.column(4).search(urgencyFilter, true, false);
                        }

                        // Apply date filter
                        if (dateFilter) {
                            table.column(6).search(dateFilter, true, false);
                        }

                        table.draw();
                    });
                }
            }

            function addExportButtons() {
                // Add export buttons for each table
                const exportButtons = `
                    <div class="btn-group mb-3" role="group">
                        <button type="button" class="btn btn-outline-success btn-sm" onclick="exportTable('appointmentsTable', 'appointments')">
                            <i class="bi bi-download me-1"></i>Export Appointments
                        </button>
                        <button type="button" class="btn btn-outline-info btn-sm" onclick="exportTable('serviceRequestsTable', 'service_requests')">
                            <i class="bi bi-download me-1"></i>Export Service Requests
                        </button>
                        <button type="button" class="btn btn-outline-warning btn-sm" onclick="exportTable('concernsTable', 'concerns')">
                            <i class="bi bi-download me-1"></i>Export Concerns
                        </button>
                    </div>
                `;

                // Add export buttons before the first table
                $('.table-responsive').first().before(exportButtons);
            }

            function addRefreshButtons() {
                // Add refresh functionality
                const refreshButtons = `
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <button type="button" class="btn btn-outline-primary btn-sm" onclick="refreshTables()">
                                <i class="bi bi-arrow-clockwise me-1"></i>Refresh All Tables
                            </button>
                        </div>
                        <div>
                            <small class="text-muted">Last updated: <span id="lastUpdated">${new Date().toLocaleString()}</span></small>
                        </div>
                    </div>
                `;

                // Add refresh buttons before the first table
                $('.table-responsive').first().before(refreshButtons);
            }

            // Export table function
            function exportTable(tableId, filename) {
                const table = $(`#${tableId}`).DataTable();
                const data = table.data().toArray();

                // Convert to CSV
                let csv = '';
                const headers = [];

                // Get headers
                $(`#${tableId} thead th`).each(function() {
                    if (!$(this).hasClass('no-export')) {
                        headers.push($(this).text().trim());
                    }
                });

                csv += headers.join(',') + '\n';

                // Get data rows
                data.forEach(function(row) {
                    const csvRow = [];
                    row.forEach(function(cell, index) {
                        if (index < headers.length) {
                            // Remove HTML tags and clean data
                            const cleanCell = $(cell).text().trim().replace(/,/g, ';');
                            csvRow.push(`"${cleanCell}"`);
                        }
                    });
                    csv += csvRow.join(',') + '\n';
                });

                // Download CSV
                const blob = new Blob([csv], {
                    type: 'text/csv'
                });
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = `${filename}_${new Date().toISOString().split('T')[0]}.csv`;
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                window.URL.revokeObjectURL(url);

                Swal.fire({
                    icon: 'success',
                    title: 'Export Complete',
                    text: `${filename} data has been exported successfully.`,
                    timer: 2000,
                    showConfirmButton: false
                });
            }

            // Refresh tables function
            function refreshTables() {
                Swal.fire({
                    title: 'Refreshing Tables...',
                    text: 'Please wait while we refresh all data.',
                    allowOutsideClick: false,
                    showConfirmButton: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                // Reload the page to refresh all data
                setTimeout(() => {
                    location.reload();
                }, 1000);
            }

            // Auto-refresh tables every 5 minutes
            setInterval(() => {
                $('#lastUpdated').text(new Date().toLocaleString());
            }, 300000); // 5 minutes

            // Basic table controls function
            function addBasicTableControls() {
                console.log('Adding basic table controls...');

                // Add export and refresh buttons above each table
                $('.table-responsive').each(function() {
                    const tableId = $(this).find('table').attr('id');
                    if (tableId && !$(this).prev('.table-controls').length) {
                        const controls = `
                            <div class="table-controls mb-3">
                                <div class="row">
                                    <div class="col-md-8">
                                        <div class="btn-group" role="group">
                                            <button type="button" class="btn btn-outline-success btn-sm" onclick="exportTableData('${tableId}')">
                                                <i class="bi bi-download me-1"></i>Export
                                            </button>
                                            <button type="button" class="btn btn-outline-primary btn-sm" onclick="refreshTableData()">
                                                <i class="bi bi-arrow-clockwise me-1"></i>Refresh
                                            </button>
                                        </div>
                                    </div>
                                    <div class="col-md-4 text-end">
                                        <small class="text-muted">Last updated: <span class="table-timestamp">${new Date().toLocaleString()}</span></small>
                                    </div>
                                </div>
                            </div>
                        `;
                        $(this).before(controls);
                    }
                });
            }

            // Initialize table action handlers
            function initializeTableActions() {
                console.log('Initializing table action handlers...');

                // Re-initialize tooltips for dynamically added content
                $('[data-bs-toggle="tooltip"]').tooltip();

                // Handle appointment actions
                $(document).on('click', '.view-appointment', function() {
                    const appointmentId = $(this).data('appointment-id');
                    console.log('View appointment:', appointmentId);
                    // Add your view appointment logic here
                });

                $(document).on('click', '.approve-appointment', function() {
                    const appointmentId = $(this).data('appointment-id');
                    console.log('Approve appointment:', appointmentId);
                    // Add your approve appointment logic here
                });

                $(document).on('click', '.reject-appointment', function() {
                    const appointmentId = $(this).data('appointment-id');
                    console.log('Reject appointment:', appointmentId);
                    // Add your reject appointment logic here
                });

                // Handle service request actions
                $(document).on('click', '.view-service-request', function() {
                    const requestData = $(this).data('request');
                    console.log('View service request:', requestData);
                    // Add your view service request logic here
                });

                $(document).on('click', '.approve-assign-worker', function() {
                    const requestId = $(this).data('request-id');
                    console.log('Approve and assign worker:', requestId);
                    // Add your approve assign worker logic here
                });

                // Handle concern actions
                $(document).on('click', '.view-concern', function() {
                    const concernId = $(this).data('concern-id');
                    console.log('View concern:', concernId);
                    // Add your view concern logic here
                });

                $(document).on('click', '.update-concern', function() {
                    const concernId = $(this).data('concern-id');
                    console.log('Update concern:', concernId);
                    // Add your update concern logic here
                });

                $(document).on('click', '.escalate-concern', function() {
                    const concernId = $(this).data('concern-id');
                    console.log('Escalate concern:', concernId);
                    // Add your escalate concern logic here
                });

                console.log('Table action handlers initialized successfully!');
            }

            // Export table data function
            function exportTableData(tableId) {
                console.log('Exporting table data for:', tableId);

                const table = document.getElementById(tableId);
                if (!table) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Table not found!'
                    });
                    return;
                }

                let csv = '';
                const rows = table.querySelectorAll('tr');

                rows.forEach(function(row) {
                    const cells = row.querySelectorAll('th, td');
                    const rowData = [];
                    cells.forEach(function(cell) {
                        // Skip action buttons column
                        if (!cell.querySelector('.btn-group')) {
                            rowData.push('"' + cell.textContent.trim().replace(/"/g, '""') + '"');
                        }
                    });
                    if (rowData.length > 0) {
                        csv += rowData.join(',') + '\n';
                    }
                });

                const blob = new Blob([csv], {
                    type: 'text/csv'
                });
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = tableId + '_' + new Date().toISOString().split('T')[0] + '.csv';
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                window.URL.revokeObjectURL(url);

                Swal.fire({
                    icon: 'success',
                    title: 'Export Complete',
                    text: 'Table data has been exported successfully!',
                    timer: 2000,
                    showConfirmButton: false
                });
            }

            // Refresh table data function
            function refreshTableData() {
                console.log('Refreshing table data...');

                Swal.fire({
                    title: 'Refreshing Data...',
                    text: 'Please wait while we refresh the table data.',
                    allowOutsideClick: false,
                    showConfirmButton: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                // Update timestamps
                $('.table-timestamp').text(new Date().toLocaleString());

                setTimeout(() => {
                    Swal.close();
                    location.reload();
                }, 1000);
            }
        </script>

        <!-- Add Client Modal -->
        <div class="modal fade" id="addClientModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Add New Client</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="POST" action="">
                        <div class="modal-body">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            <div class="mb-3">
                                <label for="name" class="form-label">Full Name</label>
                                <input type="text" class="form-control" id="name" name="name" required>
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label">Email Address</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>
                            <div class="mb-3">
                                <label for="contact_number" class="form-label">Contact Number</label>
                                <input type="tel" class="form-control" id="contact_number" name="contact_number" required>
                            </div>
                            <div class="mb-3">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select" id="status" name="status" required>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary" name="add_client">Add Client</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>


        <!-- Add Worker Modal -->
        <div class="modal fade" id="addWorkerModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Add New Field Worker</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="POST" action="">
                        <div class="modal-body">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            <div class="mb-3">
                                <label for="worker_name" class="form-label">Full Name</label>
                                <input type="text" class="form-control" id="worker_name" name="username" required>
                            </div>
                            <div class="mb-3">
                                <label for="worker_email" class="form-label">Email Address</label>
                                <input type="email" class="form-control" id="worker_email" name="email" required>
                            </div>
                            <div class="mb-3">
                                <label for="worker_phone" class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" id="worker_phone" name="phone" required>
                            </div>
                            <div class="mb-3">
                                <label for="worker_specialization" class="form-label">Specialization</label>
                                <input type="text" class="form-control" id="worker_specialization" name="specialization" required>
                            </div>
                            <div class="mb-3">
                                <label for="worker_password" class="form-label">Password</label>
                                <input type="password" class="form-control" id="worker_password" name="password" required>
                            </div>
                            <div class="mb-3">
                                <label for="worker_status" class="form-label">Status</label>
                                <select class="form-select" id="worker_status" name="status" required>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary" name="add_worker">Add Worker</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Edit Worker Modal -->
        <div class="modal fade" id="editWorkerModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Field Worker</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="POST" action="">
                        <div class="modal-body">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            <input type="hidden" name="worker_id" id="edit_worker_id">
                            <div class="mb-3">
                                <label for="edit_worker_name" class="form-label">Full Name</label>
                                <input type="text" class="form-control" id="edit_worker_name" name="username" required>
                            </div>
                            <div class="mb-3">
                                <label for="edit_worker_email" class="form-label">Email Address</label>
                                <input type="email" class="form-control" id="edit_worker_email" name="email" required>
                            </div>
                            <div class="mb-3">
                                <label for="edit_worker_phone" class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" id="edit_worker_phone" name="phone" required>
                            </div>
                            <div class="mb-3">
                                <label for="edit_worker_specialization" class="form-label">Specialization</label>
                                <input type="text" class="form-control" id="edit_worker_specialization" name="specialization" required>
                            </div>
                            <div class="mb-3">
                                <label for="edit_worker_status" class="form-label">Status</label>
                                <select class="form-select" id="edit_worker_status" name="status" required>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary" name="update_worker">Update Worker</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Delete Worker Confirmation Modal -->
        <div class="modal fade" id="deleteWorkerModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Confirm Deletion</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p>Are you sure you want to delete field worker: <strong id="delete_worker_name"></strong>?</p>
                        <p class="text-danger">This action cannot be undone. All assigned service requests will be unassigned.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <form method="POST" action="" style="display: inline;">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            <input type="hidden" name="worker_id" id="delete_worker_id">
                            <button type="submit" class="btn btn-danger" name="delete_worker">Delete Worker</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- JavaScript for Modal Interactions -->
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                // Edit Worker Modal
                const editWorkerButtons = document.querySelectorAll('.edit-worker');
                editWorkerButtons.forEach(button => {
                    button.addEventListener('click', function() {
                        const workerId = this.getAttribute('data-worker-id');
                        const username = this.getAttribute('data-username');
                        const email = this.getAttribute('data-email');
                        const phone = this.getAttribute('data-phone');
                        const specialization = this.getAttribute('data-specialization');
                        const status = this.getAttribute('data-status');

                        document.getElementById('edit_worker_id').value = workerId;
                        document.getElementById('edit_worker_name').value = username;
                        document.getElementById('edit_worker_email').value = email;
                        document.getElementById('edit_worker_phone').value = phone;
                        document.getElementById('edit_worker_specialization').value = specialization;
                        document.getElementById('edit_worker_status').value = status;

                        new bootstrap.Modal(document.getElementById('editWorkerModal')).show();
                    });
                });

                // Delete Worker Modal
                const deleteWorkerButtons = document.querySelectorAll('.delete-worker');
                deleteWorkerButtons.forEach(button => {
                    button.addEventListener('click', function() {
                        const workerId = this.getAttribute('data-worker-id');
                        const username = this.getAttribute('data-username');

                        document.getElementById('delete_worker_id').value = workerId;
                        document.getElementById('delete_worker_name').textContent = username;

                        new bootstrap.Modal(document.getElementById('deleteWorkerModal')).show();
                    });
                });


            });

            // Enhanced Tab Handling for Stability
            document.addEventListener('DOMContentLoaded', function() {
                const tabs = document.querySelectorAll('#clientTabs .nav-link');
                const tabPanes = document.querySelectorAll('.tab-pane');

                // Initialize all tabs as hidden except active one
                tabPanes.forEach(pane => {
                    if (!pane.classList.contains('show')) {
                        pane.style.display = 'none';
                    }
                });

                tabs.forEach(tab => {
                    tab.addEventListener('click', function(e) {
                        e.preventDefault();

                        const targetId = this.getAttribute('data-bs-target');
                        const targetPane = document.querySelector(targetId);

                        // Hide all panes first
                        tabPanes.forEach(pane => {
                            pane.style.display = 'none';
                            pane.classList.remove('show', 'active');
                        });

                        // Remove active class from all tabs
                        tabs.forEach(t => {
                            t.classList.remove('active');
                            t.setAttribute('aria-selected', 'false');
                        });

                        // Show target pane and activate tab
                        this.classList.add('active');
                        this.setAttribute('aria-selected', 'true');
                        targetPane.style.display = 'block';

                        // Use setTimeout to allow display change before adding show class
                        setTimeout(() => {
                            targetPane.classList.add('show', 'active');
                        }, 10);

                        // Update URL without page reload
                        const tabName = targetId.replace('#', '');
                        const newUrl = window.location.pathname + '?tab=' + tabName;
                        window.history.replaceState(null, null, newUrl);

                        // Adjust DataTables if they exist
                        setTimeout(() => {
                            const table = targetPane.querySelector('table.dataTable');
                            if (table && $.fn.DataTable) {
                                const dataTable = $(table).DataTable();
                                if (dataTable) {
                                    dataTable.columns.adjust().responsive.recalc();
                                }
                            }
                        }, 100);
                    });
                });

                // Handle browser back/forward buttons
                window.addEventListener('popstate', function() {
                    const urlParams = new URLSearchParams(window.location.search);
                    const activeTab = urlParams.get('tab') || 'clients';
                    const targetTab = document.querySelector(`[data-bs-target="#${activeTab}"]`);

                    if (targetTab) {
                        targetTab.click();
                    }
                });

                // Initialize correct tab on page load
                const urlParams = new URLSearchParams(window.location.search);
                const activeTab = urlParams.get('tab') || 'clients';
                const initialTab = document.querySelector(`[data-bs-target="#${activeTab}"]`);

                if (initialTab && !initialTab.classList.contains('active')) {
                    initialTab.click();
                }

                // Add smooth scrolling and enhanced navigation
                const navTabsContainer = document.querySelector('.nav-tabs-container');
                if (navTabsContainer) {
                    navTabsContainer.style.scrollBehavior = 'smooth';
                }

                // Add keyboard navigation support
                document.addEventListener('keydown', function(e) {
                    if (e.ctrlKey || e.metaKey) {
                        const activeTab = document.querySelector('#clientTabs .nav-link.active');
                        if (activeTab) {
                            const currentIndex = Array.from(tabs).indexOf(activeTab);
                            let newIndex = currentIndex;

                            if (e.key === 'ArrowLeft' && currentIndex > 0) {
                                newIndex = currentIndex - 1;
                            } else if (e.key === 'ArrowRight' && currentIndex < tabs.length - 1) {
                                newIndex = currentIndex + 1;
                            }

                            if (newIndex !== currentIndex) {
                                e.preventDefault();
                                tabs[newIndex].click();
                            }
                        }
                    }
                });

                // Add smooth scrolling to content when switching tabs
                tabs.forEach(tab => {
                    const originalClick = tab.onclick;
                    tab.addEventListener('click', function() {
                        setTimeout(() => {
                            const contentCard = document.querySelector('.content-card');
                            if (contentCard) {
                                contentCard.scrollIntoView({ 
                                    behavior: 'smooth', 
                                    block: 'start' 
                                });
                            }
                        }, 100);
                    });
                });

                // Enhanced horizontal table scrolling functionality
                function initializeTableScrolling() {
                    const tableContainers = document.querySelectorAll('.table-responsive');
                    
                    tableContainers.forEach(container => {
                        // Add smooth horizontal scrolling behavior
                        container.style.scrollBehavior = 'smooth';
                        
                        // Add horizontal scroll indicators
                        const leftIndicator = document.createElement('div');
                        leftIndicator.className = 'scroll-indicator-left';
                        leftIndicator.innerHTML = '<i class="bi bi-arrow-left"></i>';
                        leftIndicator.style.cssText = `
                            position: absolute;
                            left: 10px;
                            top: 50%;
                            transform: translateY(-50%);
                            background: rgba(0,0,0,0.7);
                            color: white;
                            padding: 8px;
                            border-radius: 50%;
                            font-size: 12px;
                            z-index: 10;
                            opacity: 0;
                            transition: opacity 0.3s ease;
                            pointer-events: none;
                        `;
                        
                        const rightIndicator = document.createElement('div');
                        rightIndicator.className = 'scroll-indicator-right';
                        rightIndicator.innerHTML = '<i class="bi bi-arrow-right"></i>';
                        rightIndicator.style.cssText = `
                            position: absolute;
                            right: 10px;
                            top: 50%;
                            transform: translateY(-50%);
                            background: rgba(0,0,0,0.7);
                            color: white;
                            padding: 8px;
                            border-radius: 50%;
                            font-size: 12px;
                            z-index: 10;
                            opacity: 0;
                            transition: opacity 0.3s ease;
                            pointer-events: none;
                        `;
                        
                        container.style.position = 'relative';
                        container.appendChild(leftIndicator);
                        container.appendChild(rightIndicator);
                        
                        // Show/hide horizontal scroll indicators
                        function updateScrollIndicators() {
                            const isAtLeft = container.scrollLeft <= 5;
                            const isAtRight = container.scrollLeft + container.clientWidth >= container.scrollWidth - 5;
                            
                            leftIndicator.style.opacity = isAtLeft ? '0' : '1';
                            rightIndicator.style.opacity = isAtRight ? '0' : '1';
                        }
                        
                        // Update indicators on scroll
                        container.addEventListener('scroll', updateScrollIndicators);
                        
                        // Initial check
                        updateScrollIndicators();
                        
                        // Add keyboard navigation for horizontal scrolling
                        container.addEventListener('keydown', function(e) {
                            if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') {
                                e.preventDefault();
                                const scrollAmount = 200;
                                if (e.key === 'ArrowLeft') {
                                    this.scrollLeft -= scrollAmount;
                                } else {
                                    this.scrollLeft += scrollAmount;
                                }
                            }
                        });
                        
                        // Add touch/swipe support for mobile
                        let startX = 0;
                        let startY = 0;
                        
                        container.addEventListener('touchstart', function(e) {
                            startX = e.touches[0].clientX;
                            startY = e.touches[0].clientY;
                        });
                        
                        container.addEventListener('touchmove', function(e) {
                            if (!startX || !startY) return;
                            
                            const diffX = startX - e.touches[0].clientX;
                            const diffY = startY - e.touches[0].clientY;
                            
                            // Only prevent default if horizontal scroll is more significant
                            if (Math.abs(diffX) > Math.abs(diffY)) {
                                e.preventDefault();
                            }
                        });
                        
                        // Make container focusable for keyboard navigation
                        container.setAttribute('tabindex', '0');
                    });
                }

                // Initialize table scrolling when DOM is ready
                initializeTableScrolling();
            });
        </script>

</body>

</html>