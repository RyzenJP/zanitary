<?php
/**
 * API endpoint for clients to fetch their water quality data
 */

session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../db.php';

// Check if user is logged in and is a client
if (!isset($_SESSION['client_id']) || $_SESSION['role'] !== 'client') {
    http_response_code(403);
    echo json_encode(['error' => 'Access denied. Client role required.']);
    exit;
}

try {
    $client_id = $_SESSION['client_id'];
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
    
    // Get latest water quality data
    $latest_query = "
        SELECT 
            wq.*,
            fw.username as field_worker_name,
            fw.name as field_worker_full_name,
            u.username as verified_by_name
        FROM water_quality wq
        LEFT JOIN users fw ON wq.field_worker_id = fw.id
        LEFT JOIN users u ON wq.verified_by = u.id
        WHERE wq.client_id = ?
        ORDER BY wq.recorded_at DESC
        LIMIT 1
    ";
    
    $stmt = $conn->prepare($latest_query);
    $stmt->bind_param("i", $client_id);
    $stmt->execute();
    $latest_water_quality = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    // Get water quality statistics (last 30 days)
    $stats_query = "
        SELECT 
            COUNT(*) as total_tests,
            AVG(tds_value) as avg_tds,
            AVG(turbidity_value) as avg_turbidity,
            AVG(ph_value) as avg_ph,
            SUM(CASE WHEN status = 'Safe' THEN 1 ELSE 0 END) as safe_count,
            SUM(CASE WHEN status = 'Unsafe' THEN 1 ELSE 0 END) as unsafe_count,
            SUM(CASE WHEN verified_by IS NOT NULL THEN 1 ELSE 0 END) as verified_count,
            SUM(CASE WHEN verified_by IS NULL THEN 1 ELSE 0 END) as pending_count
        FROM water_quality
        WHERE client_id = ? 
            AND recorded_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    ";
    
    $stmt = $conn->prepare($stats_query);
    $stmt->bind_param("i", $client_id);
    $stmt->execute();
    $stats = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    // Get trend data for chart (last 10 readings)
    $trend_query = "
        SELECT 
            tds_value,
            turbidity_value,
            ph_value,
            recorded_at,
            status,
            verified_by
        FROM water_quality
        WHERE client_id = ?
        ORDER BY recorded_at DESC
        LIMIT 10
    ";
    
    $stmt = $conn->prepare($trend_query);
    $stmt->bind_param("i", $client_id);
    $stmt->execute();
    $trends = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    // Reverse for chronological order in chart
    $trends = array_reverse($trends);
    
    // Get recent water quality history
    $history_query = "
        SELECT 
            wq.*,
            fw.username as field_worker_name,
            fw.name as field_worker_full_name,
            u.username as verified_by_name
        FROM water_quality wq
        LEFT JOIN users fw ON wq.field_worker_id = fw.id
        LEFT JOIN users u ON wq.verified_by = u.id
        WHERE wq.client_id = ?
        ORDER BY wq.recorded_at DESC
        LIMIT ? OFFSET ?
    ";
    
    $stmt = $conn->prepare($history_query);
    $stmt->bind_param("iii", $client_id, $limit, $offset);
    $stmt->execute();
    $history = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    // Check for unread notifications
    $unread_notifications = 0;
    if ($conn->query("SHOW TABLES LIKE 'water_quality_notifications'")->num_rows > 0) {
        $notif_query = "SELECT COUNT(*) as count FROM water_quality_notifications WHERE client_id = ? AND is_read = 0";
        $stmt = $conn->prepare($notif_query);
        $stmt->bind_param("i", $client_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $unread_notifications = $result['count'];
        $stmt->close();
    }
    
    echo json_encode([
        'success' => true,
        'data' => [
            'latest_water_quality' => $latest_water_quality,
            'statistics' => $stats,
            'trends' => $trends,
            'history' => $history,
            'unread_notifications' => $unread_notifications
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error: ' . $e->getMessage()]);
}

$conn->close();
?>














