<?php
session_start();

// Check if user is logged in and has appropriate role (admin or field_worker)
if (!isset($_SESSION['username'])) {
    header('HTTP/1.1 403 Forbidden');
    echo json_encode(['success' => false, 'error' => 'Access denied - not authenticated']);
    exit();
}

// Allow admin and field workers to view profiles (field workers can view their own)
$userRole = $_SESSION['role'] ?? 'guest';
if (!in_array($userRole, ['admin', 'field_worker'])) {
    header('HTTP/1.1 403 Forbidden');
    echo json_encode(['success' => false, 'error' => 'Access denied - insufficient permissions']);
    exit();
}

header('Content-Type: application/json');
include '../db.php';

try {
    $workerId = $_GET['worker_id'] ?? null;
    
    if (!$workerId) {
        throw new Exception("Worker ID is required");
    }
    
    // Get worker basic information
    $workerStmt = $conn->prepare("
        SELECT 
            u.id,
            u.username,
            u.email,
            u.name as fullname,
            u.bio,
            u.profile_pic,
            u.is_active,
            u.created_at as worker_since
        FROM users u
        WHERE u.id = ? AND u.role = 'field_worker'
    ");
    $workerStmt->bind_param("i", $workerId);
    $workerStmt->execute();
    $workerResult = $workerStmt->get_result();
    
    if ($workerResult->num_rows === 0) {
        throw new Exception("Worker not found");
    }
    
    $worker = $workerResult->fetch_assoc();
    $workerStmt->close();
    
    // Get current assignments
    $assignmentsStmt = $conn->prepare("
        SELECT 
            m.id as marker_id,
            m.address as location_name,
            m.status,
            m.scheduled_date,
            m.end_date as due_date,
            m.created_at as assigned_date
        FROM markers m
        WHERE m.assigned_worker = ?
        ORDER BY m.created_at DESC
        LIMIT 10
    ");
    $assignmentsStmt->bind_param("i", $workerId);
    $assignmentsStmt->execute();
    $assignmentsResult = $assignmentsStmt->get_result();
    $assignments = [];
    
    while ($row = $assignmentsResult->fetch_assoc()) {
        $assignments[] = $row;
    }
    $assignmentsStmt->close();
    
    // Get performance metrics
    $performanceStmt = $conn->prepare("
        SELECT 
            COUNT(*) as total_assignments,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_tasks,
            SUM(CASE WHEN status IN ('pending', 'ongoing') THEN 1 ELSE 0 END) as pending_tasks,
            MAX(updated_at) as last_activity
        FROM markers 
        WHERE assigned_worker = ?
    ");
    $performanceStmt->bind_param("i", $workerId);
    $performanceStmt->execute();
    $performanceResult = $performanceStmt->get_result();
    $performance = $performanceResult->fetch_assoc();
    $performanceStmt->close();
    
    // Calculate completion rate
    $totalAssignments = (int)$performance['total_assignments'];
    $completedTasks = (int)$performance['completed_tasks'];
    $completionRate = $totalAssignments > 0 ? round(($completedTasks / $totalAssignments) * 100, 1) : 0;
    
    // Get recent activity (last 30 days)
    $activityStmt = $conn->prepare("
        SELECT 
            CONCAT(mul.old_status, ' → ', mul.new_status) as action,
            mul.update_reason as details,
            mul.created_at
        FROM marker_update_logs mul
        JOIN markers m ON mul.marker_id = m.id
        WHERE m.assigned_worker = ? 
        AND mul.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ORDER BY mul.created_at DESC
        LIMIT 20
    ");
    $activityStmt->bind_param("i", $workerId);
    $activityStmt->execute();
    $activityResult = $activityStmt->get_result();
    $recentActivity = [];
    
    while ($row = $activityResult->fetch_assoc()) {
        $recentActivity[] = $row;
    }
    $activityStmt->close();
    
    // Get survey statistics
    $surveyStmt = $conn->prepare("
        SELECT 
            COUNT(*) as total_surveys,
            SUM(CASE WHEN JSON_LENGTH(water_supply_survey) > 0 THEN 1 ELSE 0 END) as surveys_with_data
        FROM markers 
        WHERE assigned_worker = ?
    ");
    $surveyStmt->bind_param("i", $workerId);
    $surveyStmt->execute();
    $surveyResult = $surveyStmt->get_result();
    $surveyStats = $surveyResult->fetch_assoc();
    $surveyStmt->close();
    
    echo json_encode([
        'success' => true,
        'worker' => $worker,
        'assignments' => $assignments,
        'performance' => [
            'total_assignments' => $totalAssignments,
            'completed_tasks' => $completedTasks,
            'pending_tasks' => (int)$performance['pending_tasks'],
            'completion_rate' => $completionRate,
            'last_activity' => $performance['last_activity'],
            'total_surveys' => (int)$surveyStats['total_surveys'],
            'surveys_with_data' => (int)$surveyStats['surveys_with_data']
        ],
        'recent_activity' => $recentActivity
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

$conn->close();
?>

