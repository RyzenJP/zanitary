<?php
session_start();

// Check if user is logged in and is a field worker
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'field_worker') {
    header('Location: index.php');
    exit();
}

include 'db.php';

$worker_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$role = $_SESSION['role'];
$full_name = $_SESSION['full_name'] ?? $_SESSION['username'];

// Function to extract the latest update from details
function extractLatestUpdate($details) {
    if (empty($details) || $details === 'No details provided') {
        return null;
    }
    
    // Handle old format: "--- Update on DATE by field worker ---\ntext"
    if (preg_match_all('/--- Update on ([^-]+?) by field worker ---\s*\n(.*?)(?=\n--- Update on|$)/s', $details, $matches, PREG_SET_ORDER)) {
        // Get the last update
        $lastMatch = end($matches);
        $timestamp = trim($lastMatch[1]);
        $content = trim($lastMatch[2]);
        
        // Clean up the content - remove placeholder text
        $content = preg_replace('/^(eawdas|test|placeholder|sample|dummy).*$/i', '', $content);
        $content = trim($content);
        
        // If content is empty or just placeholder, return a default message
        if (empty($content) || strlen($content) < 3) {
            return [
                'timestamp' => $timestamp,
                'content' => 'Status updated by field worker',
                'has_meaningful_content' => false
            ];
        }
        
        return [
            'timestamp' => $timestamp,
            'content' => $content,
            'has_meaningful_content' => true
        ];
    }
    
    // Handle new format with emojis
    if (preg_match('/📝 Status Update - (.+?)(?=\n|$)/', $details, $matches)) {
        $timestamp = $matches[1];
        
        // Extract status
        $status = '';
        if (preg_match('/📊 New Status: (.+?)(?=\n|$)/', $details, $statusMatches)) {
            $status = trim($statusMatches[1]);
        }
        
        // Extract remarks
        $remarks = '';
        if (preg_match('/💬 Remarks: (.+?)(?=\n|$)/s', $details, $remarksMatches)) {
            $remarks = trim($remarksMatches[1]);
        }
        
        return [
            'timestamp' => $timestamp,
            'status' => $status,
            'remarks' => $remarks,
            'has_meaningful_content' => true,
            'format' => 'new'
        ];
    }
    
    // Fallback: return cleaned original content
    $cleanContent = preg_replace('/^(eawdas|test|placeholder|sample|dummy).*$/i', '', $details);
    $cleanContent = trim($cleanContent);
    
    return [
        'content' => !empty($cleanContent) ? $cleanContent : 'No meaningful details available',
        'has_meaningful_content' => !empty($cleanContent),
        'format' => 'fallback'
    ];
}

// Function to format the latest update for display
function formatLatestUpdate($updateData) {
    if (!$updateData) {
        return '<div class="text-muted"><i class="bi bi-info-circle me-1"></i>No details available</div>';
    }
    
    // Handle new format (array with structured data)
    if (is_array($updateData)) {
        $html = '<div class="latest-update">';
        
        // Handle old format (timestamp + content)
        if (isset($updateData['timestamp']) && isset($updateData['content'])) {
            $timestamp = htmlspecialchars($updateData['timestamp']);
            $content = htmlspecialchars($updateData['content']);
            
            $html .= '<div class="update-timestamp mb-2"><i class="bi bi-clock me-1"></i><strong>Last Updated:</strong> ' . $timestamp . '</div>';
            
            if ($updateData['has_meaningful_content']) {
                $html .= '<div class="update-remarks"><i class="bi bi-chat-text me-1"></i><strong>Note:</strong> ' . $content . '</div>';
            } else {
                $html .= '<div class="update-remarks text-muted"><i class="bi bi-info-circle me-1"></i>Status updated by field worker</div>';
            }
        }
        
        // Handle new format (with status and remarks)
        elseif (isset($updateData['format']) && $updateData['format'] === 'new') {
            $timestamp = htmlspecialchars($updateData['timestamp']);
            $html .= '<div class="update-timestamp mb-2"><i class="bi bi-clock me-1"></i><strong>Last Updated:</strong> ' . $timestamp . '</div>';
            
            if (!empty($updateData['status'])) {
                $status = $updateData['status'];
                $statusClass = 'bg-secondary';
                if (strtoupper($status) === 'COMPLETED') $statusClass = 'bg-success';
                if (strtoupper($status) === 'IN PROGRESS') $statusClass = 'bg-primary';
                if (strtoupper($status) === 'PENDING') $statusClass = 'bg-warning';
                
                $html .= '<div class="update-status mb-2"><i class="bi bi-flag me-1"></i><strong>Status:</strong> <span class="badge ' . $statusClass . '">' . strtoupper($status) . '</span></div>';
            }
            
            if (!empty($updateData['remarks'])) {
                $html .= '<div class="update-remarks"><i class="bi bi-chat-text me-1"></i><strong>Latest Note:</strong> ' . htmlspecialchars($updateData['remarks']) . '</div>';
            }
        }
        
        // Handle fallback format
        elseif (isset($updateData['content'])) {
            $content = htmlspecialchars($updateData['content']);
            if (strlen($content) > 150) {
                $content = substr($content, 0, 150) . '...';
            }
            $html .= '<div class="update-remarks"><i class="bi bi-info-circle me-1"></i>' . nl2br($content) . '</div>';
        }
        
        $html .= '</div>';
        return $html;
    }
    
    // Fallback for old string format
    $update = htmlspecialchars(trim($updateData));
    if (strlen($update) > 150) {
        $update = substr($update, 0, 150) . '...';
    }
    return '<div class="text-muted"><i class="bi bi-info-circle me-1"></i>' . nl2br($update) . '</div>';
}

// Fetch field worker statistics
$stats_query = "
    SELECT 
        COUNT(DISTINCT m.id) as total_tasks,
        SUM(CASE WHEN m.status = 'completed' THEN 1 ELSE 0 END) as completed_tasks,
        SUM(CASE WHEN m.status = 'in-progress' THEN 1 ELSE 0 END) as ongoing_tasks,
        SUM(CASE WHEN m.status = 'pending' THEN 1 ELSE 0 END) as pending_tasks
    FROM markers m
    WHERE m.assigned_worker = ? OR m.field_worker_id = ?
";
$stmt = $conn->prepare($stats_query);
$stmt->bind_param("ii", $worker_id, $worker_id);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Fetch assigned tasks with location details
$tasks_query = "
    SELECT 
        m.id,
        m.address,
        m.lat,
        m.lng,
        m.status,
        m.details,
        m.scheduled_date,
        m.start_date,
        m.end_date,
        m.created_at,
        l.location_name,
        l.address as location_address
    FROM markers m
    LEFT JOIN location l ON m.id = l.location_id
    WHERE m.assigned_worker = ? OR m.field_worker_id = ?
    ORDER BY 
        CASE m.status
            WHEN 'pending' THEN 1
            WHEN 'in-progress' THEN 2
            WHEN 'completed' THEN 3
        END,
        m.scheduled_date DESC,
        m.created_at DESC
";
$stmt = $conn->prepare($tasks_query);
$stmt->bind_param("ii", $worker_id, $worker_id);
$stmt->execute();
$tasks_result = $stmt->get_result();
$tasks = [];
while ($row = $tasks_result->fetch_assoc()) {
    $tasks[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <meta name="description" content="Field Worker Dashboard - Manage your assigned tasks and locations">
    <meta name="theme-color" content="#3b82f6">
    <title>Field Worker Dashboard | Sanitary System</title>
    
    <!-- PWA Meta Tags -->
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Field Worker Dashboard">

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Leaflet CSS for Map -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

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
        }

        .sidebar-link i {
            margin-right: 0.75rem;
            font-size: 1.25rem;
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

        .page-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            border-radius: var(--border-radius-lg);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-md);
            position: relative;
            overflow: hidden;
        }

        .page-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 1px, transparent 1px);
            background-size: 50px 50px;
            animation: floatBubbles 20s linear infinite;
            pointer-events: none;
        }

        .page-header::after {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.05) 1px, transparent 1px);
            background-size: 30px 30px;
            animation: floatBubbles 25s linear infinite reverse;
            pointer-events: none;
        }

        @keyframes floatBubbles {
            0% {
                transform: translateY(0) rotate(0deg);
            }
            100% {
                transform: translateY(-100px) rotate(360deg);
            }
        }

        /* Floating bubble elements */
        .bubble {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            box-shadow: 0 0 10px rgba(255, 255, 255, 0.2);
            pointer-events: none;
            z-index: 1;
        }

        .bubble:nth-child(1) {
            width: 20px;
            height: 20px;
            left: 20%;
            animation: bubbleFloat 8s ease-in-out infinite;
        }

        .bubble:nth-child(2) {
            width: 15px;
            height: 15px;
            left: 50%;
            animation: bubbleFloat 12s ease-in-out infinite 2s;
        }

        .bubble:nth-child(3) {
            width: 25px;
            height: 25px;
            left: 80%;
            animation: bubbleFloat 10s ease-in-out infinite 4s;
        }

        .bubble:nth-child(4) {
            width: 18px;
            height: 18px;
            left: 30%;
            animation: bubbleFloat 14s ease-in-out infinite 1s;
        }

        .bubble:nth-child(5) {
            width: 22px;
            height: 22px;
            left: 70%;
            animation: bubbleFloat 9s ease-in-out infinite 3s;
        }

        @keyframes bubbleFloat {
            0%, 100% {
                transform: translateY(0) scale(1);
                opacity: 0.3;
                box-shadow: 0 0 5px rgba(255, 255, 255, 0.1);
            }
            50% {
                transform: translateY(-30px) scale(1.2);
                opacity: 0.7;
                box-shadow: 0 0 15px rgba(255, 255, 255, 0.3);
            }
        }

        .page-header h1 {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            position: relative;
            z-index: 2;
        }

        .page-header p {
            opacity: 0.9;
            font-size: 1.1rem;
            margin: 0;
            position: relative;
            z-index: 2;
        }


        .content-card {
            background: var(--card-bg);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-sm);
            margin-bottom: 2rem;
            border: 1px solid var(--border-color);
            transition: box-shadow 0.3s ease;
        }

        .content-card:hover {
            box-shadow: var(--shadow-md);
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

        .stats-card {
            border-radius: var(--border-radius);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: none;
            overflow: hidden;
        }

        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }

        .stats-card .small-box {
            position: relative;
            display: block;
            padding: 20px;
            color: white;
            border-radius: var(--border-radius);
        }

        .stats-card .inner h3 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .stats-card .inner p {
            font-size: 1.1rem;
            opacity: 0.9;
            margin: 0;
        }

        .stats-card .icon {
            position: absolute;
            top: 15px;
            right: 15px;
            font-size: 60px;
            opacity: 0.3;
        }


        .task-card {
            border-radius: var(--border-radius);
            margin-bottom: 15px;
            border-left: 4px solid #007bff;
            transition: all 0.3s ease;
            background: white;
            box-shadow: var(--shadow-sm);
        }

        .task-card:hover {
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            transform: translateX(5px);
        }

        .task-card.pending {
            border-left-color: #ffc107;
        }

        .task-card.in-progress {
            border-left-color: #17a2b8;
        }

        .task-card.completed {
            border-left-color: #28a745;
        }

        .status-badge {
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }

        .status-in-progress {
            background-color: #d1ecf1;
            color: #0c5460;
        }

        .status-completed {
            background-color: #d4edda;
            color: #155724;
        }

        #map {
            height: 600px;
            min-height: 500px;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            z-index: 1;
        }

        /* Enhanced Leaflet Popup Styles */
        .custom-popup .leaflet-popup-content-wrapper {
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            padding: 0;
            min-width: 320px;
        }

        .custom-popup .leaflet-popup-content {
            margin: 0;
            padding: 0;
            max-width: 350px;
        }

        .popup-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 1rem;
            border-radius: 15px 15px 0 0;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .popup-header i {
            font-size: 1.5rem;
        }

        .popup-header-content h6 {
            margin: 0;
            font-weight: 600;
            font-size: 0.95rem;
        }

        .popup-header-content p {
            margin: 0;
            font-size: 0.75rem;
            opacity: 0.9;
        }

        .popup-body {
            padding: 1rem;
        }

        .popup-info-row {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            margin-bottom: 0.75rem;
            padding-bottom: 0.75rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .popup-info-row:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }

        .popup-info-icon {
            width: 2rem;
            height: 2rem;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .popup-info-icon i {
            font-size: 1rem;
            color: white;
        }

        .popup-info-content {
            flex: 1;
        }

        .popup-info-label {
            font-size: 0.7rem;
            color: var(--text-muted);
            text-transform: uppercase;
            font-weight: 600;
            margin-bottom: 0.15rem;
        }

        .popup-info-value {
            font-size: 0.875rem;
            color: var(--text-primary);
            font-weight: 500;
        }

        .popup-footer {
            padding: 0.75rem 1rem;
            background: var(--light-bg);
            border-radius: 0 0 15px 15px;
            display: flex;
            gap: 0.5rem;
        }

        .popup-btn {
            flex: 1;
            padding: 0.5rem 0.75rem;
            border-radius: 8px;
            border: none;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .popup-btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
        }

        .popup-btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        }

        .popup-btn-secondary {
            background: white;
            color: var(--primary-color);
            border: 2px solid var(--primary-color);
        }

        .popup-btn-secondary:hover {
            background: rgba(59, 130, 246, 0.1);
        }

        .map-legend {
            position: absolute;
            bottom: 30px;
            right: 20px;
            background: white;
            padding: 1rem;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-md);
            z-index: 1000;
        }

        .map-legend h6 {
            margin: 0 0 0.75rem 0;
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--text-primary);
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 0.5rem;
        }

        .legend-item:last-child {
            margin-bottom: 0;
        }

        .legend-marker {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid white;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }

        .legend-marker i {
            font-size: 0.75rem;
            color: white;
        }

        .legend-text {
            font-size: 0.8rem;
            color: var(--text-secondary);
        }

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

        .task-details-list {
            list-style: none;
            padding: 0;
        }

        .task-details-list li {
            padding: 10px 0;
            border-bottom: 1px solid #e9ecef;
        }

        .task-details-list li:last-child {
            border-bottom: none;
        }

        .task-details-list strong {
            color: #495057;
            display: inline-block;
            width: 150px;
        }

        .btn-update {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            border: none;
            border-radius: 25px;
            padding: 10px 30px;
            color: white;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-update:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(59, 130, 246, 0.4);
            color: white;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }

        .empty-state i {
            font-size: 80px;
            margin-bottom: 20px;
            opacity: 0.3;
        }

        .bg-info {
            background: linear-gradient(135deg, #17a2b8 0%, #138496 100%) !important;
        }

        .bg-warning {
            background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%) !important;
        }

        .bg-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%) !important;
        }

        .bg-success {
            background: linear-gradient(135deg, var(--success-color) 0%, #059669 100%) !important;
        }

        /* Custom Leaflet Popup Styles */
        .leaflet-popup-content-wrapper {
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        .leaflet-popup-content {
            margin: 0;
            padding: 0;
        }

        .custom-popup .leaflet-popup-content-wrapper {
            padding: 0;
        }

        @media (max-width: 992px) {
            .main-content {
                margin-left: 0;
                padding: 1rem;
            }

            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.show {
                transform: translateX(0);
            }
        }

        /* Water Quality Section Styles */
        .water-quality-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
            border: 2px solid #e2e8f0;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .water-quality-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #3b82f6, #2563eb);
        }

        .water-quality-card.excellent::before {
            background: linear-gradient(90deg, #10b981, #059669);
        }

        .water-quality-card.good::before {
            background: linear-gradient(90deg, #3b82f6, #2563eb);
        }

        .water-quality-card.fair::before {
            background: linear-gradient(90deg, #f59e0b, #d97706);
        }

        .water-quality-card.poor::before {
            background: linear-gradient(90deg, #ef4444, #dc2626);
        }

        .water-quality-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .quality-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
        }

        .water-quality-card.excellent .quality-icon {
            color: #10b981;
        }

        .water-quality-card.good .quality-icon {
            color: #3b82f6;
        }

        .water-quality-card.fair .quality-icon {
            color: #f59e0b;
        }

        .water-quality-card.poor .quality-icon {
            color: #ef4444;
        }

        .quality-content h4 {
            font-size: 2rem;
            font-weight: 700;
            margin: 0 0 5px 0;
            color: var(--text-primary);
        }

        .quality-content p {
            margin: 0;
            font-weight: 600;
            color: var(--secondary-color);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .sensor-data-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e2e8f0;
        }

        .sensor-data-header h6 {
            margin: 0;
            color: var(--text-primary);
            font-weight: 600;
        }

        .connection-status .badge {
            font-size: 0.875rem;
            padding: 8px 12px;
            border-radius: 20px;
        }

        .sensor-reading-card {
            background: white;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            transition: all 0.3s ease;
            position: relative;
        }

        .sensor-reading-card:hover {
            border-color: var(--primary-color);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(59, 130, 246, 0.1);
        }

        .sensor-reading-card.live {
            border-color: #10b981;
            background: linear-gradient(135deg, #ffffff 0%, #f0fdf4 100%);
        }

        .sensor-reading-card.warning {
            border-color: #f59e0b;
            background: linear-gradient(135deg, #ffffff 0%, #fffbeb 100%);
        }

        .sensor-reading-card.danger {
            border-color: #ef4444;
            background: linear-gradient(135deg, #ffffff 0%, #fef2f2 100%);
        }

        .sensor-icon {
            font-size: 2rem;
            margin-bottom: 10px;
        }

        .sensor-reading-card.live .sensor-icon {
            color: #10b981;
            animation: pulse 2s infinite;
        }

        .sensor-reading-card.warning .sensor-icon {
            color: #f59e0b;
        }

        .sensor-reading-card.danger .sensor-icon {
            color: #ef4444;
        }

        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.7; }
            100% { opacity: 1; }
        }

        .sensor-value {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 5px;
            color: var(--text-primary);
        }

        .sensor-label {
            font-size: 0.875rem;
            color: var(--secondary-color);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .sensor-unit {
            font-size: 0.75rem;
            color: var(--secondary-color);
            margin-top: 5px;
        }

        .water-test-status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-excellent {
            background: #d1fae5;
            color: #065f46;
        }

        .status-good {
            background: #dbeafe;
            color: #1e40af;
        }

        .status-fair {
            background: #fef3c7;
            color: #92400e;
        }

        .status-poor {
            background: #fee2e2;
            color: #991b1b;
        }

        .header-actions {
            display: flex;
            gap: 10px;
        }

        .header-actions .btn {
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .header-actions .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        /* Water Test Modal Styles */
        .water-test-modal .modal-dialog {
            max-width: 800px;
        }

        .water-test-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }

        .form-section {
            background: #f8fafc;
            border-radius: 12px;
            padding: 20px;
            border: 2px solid #e2e8f0;
        }

        .form-section h6 {
            color: var(--primary-color);
            font-weight: 600;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e2e8f0;
        }

        .form-section h6 i {
            margin-right: 8px;
        }

        .input-group {
            margin-bottom: 15px;
        }

        .input-group-text {
            background: var(--primary-color);
            color: white;
            border: none;
            font-weight: 600;
        }

        .form-control:focus + .input-group-text {
            background: var(--primary-dark);
        }

        .sensor-reading-input {
            position: relative;
        }

        .sensor-reading-input .live-indicator {
            position: absolute;
            top: 50%;
            right: 15px;
            transform: translateY(-50%);
            width: 8px;
            height: 8px;
            background: #10b981;
            border-radius: 50%;
            animation: pulse 2s infinite;
        }

        .test-location-selector {
            background: #f0f9ff;
            border: 2px solid #0ea5e9;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .location-option {
            display: flex;
            align-items: center;
            padding: 15px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .location-option:hover {
            border-color: var(--primary-color);
            background: #f8fafc;
        }

        .location-option.selected {
            border-color: var(--primary-color);
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
        }

        .location-option input[type="radio"] {
            margin-right: 12px;
            transform: scale(1.2);
        }

        .location-info {
            flex: 1;
        }

        .location-name {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 5px;
        }

        .location-address {
            font-size: 0.875rem;
            color: var(--secondary-color);
        }

        .location-coordinates {
            font-size: 0.75rem;
            color: var(--secondary-color);
            font-family: monospace;
        }

        /* Enhanced Update Status Button */
        .update-status-btn {
            background: linear-gradient(135deg, #007bff, #0056b3);
            border: none;
            color: white;
            box-shadow: 0 4px 15px rgba(0, 123, 255, 0.3);
            position: relative;
            overflow: hidden;
        }

        .update-status-btn:hover {
            background: linear-gradient(135deg, #0056b3, #004085);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 123, 255, 0.4);
            color: white;
        }

        .update-status-btn:active {
            transform: translateY(0);
        }

        .update-status-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }

        .update-status-btn:hover::before {
            left: 100%;
        }

        /* Enhanced Textarea Styles */
        .enhanced-textarea {
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            padding: 15px;
            font-size: 14px;
            line-height: 1.6;
            transition: all 0.3s ease;
            resize: vertical;
            min-height: 100px;
        }

        .enhanced-textarea:focus {
            border-color: #007bff;
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
            outline: none;
        }

        .enhanced-textarea::placeholder {
            color: #6c757d;
            font-style: italic;
        }

        .character-count {
            font-size: 12px;
            color: #6c757d;
            font-weight: 500;
        }

        .character-count.warning {
            color: #f59e0b;
        }

        .character-count.danger {
            color: #ef4444;
        }

        /* Form Label Enhancements */
        .form-label {
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
        }

        .form-label i {
            color: #007bff;
        }

        /* Task Details Enhancement */
        .task-details {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 12px;
            border-left: 4px solid #007bff;
        }

        .status-update-header {
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: white;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 0.85rem;
            margin-bottom: 8px;
        }

        .task-details .text-primary {
            color: #007bff !important;
        }

        .task-details .text-success {
            color: #28a745 !important;
        }

        .task-details .text-info {
            color: #17a2b8 !important;
        }

        .task-details .badge {
            font-size: 0.75rem;
            padding: 4px 8px;
        }

        /* Scrollbar styling for task details */
        .task-details::-webkit-scrollbar {
            width: 6px;
        }

        .task-details::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 3px;
        }

        .task-details::-webkit-scrollbar-thumb {
            background: #007bff;
            border-radius: 3px;
        }

        .task-details::-webkit-scrollbar-thumb:hover {
            background: #0056b3;
        }

        /* Latest Update Styling */
        .latest-update {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-radius: 8px;
            padding: 12px;
            border-left: 4px solid #007bff;
        }

        .update-timestamp {
            color: #6c757d;
            font-size: 0.85rem;
        }

        .update-status {
            color: #495057;
        }

        .update-remarks {
            color: #495057;
            font-style: italic;
            background: rgba(255, 255, 255, 0.7);
            padding: 8px;
            border-radius: 6px;
            margin-top: 8px;
        }

        .latest-update .badge {
            font-size: 0.75rem;
            padding: 4px 8px;
            font-weight: 600;
        }

        /* Equal Height Rows */
        .row-eq-height {
            display: flex;
            flex-wrap: wrap;
        }

        .row-eq-height > [class*='col-'] {
            display: flex;
            flex-direction: column;
        }

        /* Task Card Consistency */
        .task-card {
            min-height: 400px;
            transition: all 0.3s ease;
            height: 100%;
            border: 1px solid #e9ecef;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .task-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        .task-card .card-body {
            padding: 1.25rem;
            display: flex;
            flex-direction: column;
        }

        .task-card .card-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.75rem;
        }

        /* Ensure consistent spacing between cards */
        .row > .col-md-6.col-lg-4.mb-3 {
            margin-bottom: 1.5rem !important;
        }

        /* Make details section consistent height */
        .task-details {
            min-height: 60px;
            max-height: 100px;
            overflow-y: auto;
        }

        /* Status badge consistency */
        .status-badge {
            font-size: 0.75rem;
            padding: 0.375rem 0.75rem;
            font-weight: 600;
            border-radius: 0.375rem;
        }

        /* Button consistency */
        .task-card .btn {
            font-size: 0.875rem;
            padding: 0.5rem 1rem;
            border-radius: 0.375rem;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .water-quality-card {
                margin-bottom: 15px;
            }

            .sensor-data-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }

            .header-actions {
                width: 100%;
                justify-content: space-between;
            }

            .header-actions .btn {
                flex: 1;
            }

            .water-test-form {
                grid-template-columns: 1fr;
            }

            .form-section {
                padding: 15px;
            }

            .update-status-btn {
                width: 100%;
                margin-bottom: 10px;
            }

            /* Mobile card adjustments */
            .task-card {
                min-height: 350px;
            }

            .row > .col-md-6.col-lg-4.mb-3 {
                margin-bottom: 1rem !important;
            }
        }

        @media (max-width: 576px) {
            .task-card {
                min-height: 320px;
            }

            .task-card .card-body {
                padding: 1rem;
            }

            .task-card .card-title {
                font-size: 1rem;
            }
        }
    </style>
</head>

<body>
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand text-white fw-bold" href="field_worker_dashboard.php">
                <i class="bi bi-hard-hat"></i> Field Worker Dashboard
            </a>
            <button class="sidebar-toggle" id="sidebarToggle">
                <i class="bi bi-list"></i>
            </button>
            <div class="navbar-nav ms-auto">
                <div class="d-flex align-items-center text-white">
                    <span class="me-3"><?php echo htmlspecialchars($full_name); ?></span>
                    <a href="#" class="btn btn-outline-light btn-sm" id="logoutBtn">
                        <i class="bi bi-box-arrow-right me-1"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Logout Confirmation Modal -->
    <div class="modal fade" id="logoutConfirmModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Logout</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    Are you sure you want to logout?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <a href="logout.php" class="btn btn-primary">Logout</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Container -->
    <div class="main-container">
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <ul class="list-unstyled p-3">
                <li>
                    <a href="field_worker_dashboard.php" class="sidebar-link active">
                        <i class="bi bi-speedometer2"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="#mapSection" class="sidebar-link">
                        <i class="bi bi-map"></i>
                        <span>Location Map</span>
                    </a>
                </li>
                <li>
                    <a href="#tasksSection" class="sidebar-link">
                        <i class="bi bi-clipboard-check"></i>
                        <span>My Assignments</span>
                    </a>
                </li>
                <li>
                    <a href="field_worker_water_quality_enhanced.php" class="sidebar-link">
                        <i class="bi bi-droplet-half"></i>
                        <span>Water Quality</span>
                    </a>
                </li>
                <li>
                    <a href="sensor/device/tds/dashboard.php" class="sidebar-link">
                        <i class="bi bi-activity"></i>
                        <span>Water Sensor</span>
                    </a>
                </li>
                <!-- <li>
                    <a href="field_worker_water_quality_submit.php" class="sidebar-link">
                        <i class="bi bi-plus-circle"></i>
                        <span>Submit Water Test</span>
                    </a>
                </li> -->
                <li>
                    <a href="field_worker_profile.php" class="sidebar-link">
                        <i class="bi bi-person"></i>
                        <span>My Profile</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="bubble"></div>
                <div class="bubble"></div>
                <div class="bubble"></div>
                <div class="bubble"></div>
                <div class="bubble"></div>
                <h1><i class="bi bi-hand-wave"></i> Welcome back, <?php echo htmlspecialchars($full_name); ?>!</h1>
                <p>Here's an overview of your assigned tasks and locations</p>
            </div>

            <!-- Statistics Cards -->
            <div class="row mb-4 stats-row">
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="stats-card">
                        <div class="small-box bg-info">
                            <div class="inner">
                                <h3><?php echo $stats['total_tasks'] ?? 0; ?></h3>
                                <p>Total Tasks</p>
                            </div>
                            <div class="icon">
                                <i class="bi bi-list-check"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="stats-card">
                        <div class="small-box bg-warning">
                            <div class="inner">
                                <h3><?php echo $stats['pending_tasks'] ?? 0; ?></h3>
                                <p>Pending Tasks</p>
                            </div>
                            <div class="icon">
                                <i class="bi bi-clock"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="stats-card">
                        <div class="small-box bg-primary">
                            <div class="inner">
                                <h3><?php echo $stats['ongoing_tasks'] ?? 0; ?></h3>
                                <p>In Progress</p>
                            </div>
                            <div class="icon">
                                <i class="bi bi-arrow-repeat"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="stats-card">
                        <div class="small-box bg-success">
                            <div class="inner">
                                <h3><?php echo $stats['completed_tasks'] ?? 0; ?></h3>
                                <p>Completed</p>
                            </div>
                            <div class="icon">
                                <i class="bi bi-check-circle"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Enhanced Map Section -->
            <div class="content-card" id="mapSection">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="bi bi-geo-alt-fill me-2"></i>
                        Interactive Location Map - My Assigned Tasks
                    </h5>
                </div>
                <div class="card-body p-0" style="position: relative;">
                    <div id="map"></div>
                    <div class="map-legend">
                        <h6><i class="bi bi-info-circle me-2"></i>Map Status:</h6>
                        <div class="legend-item">
                            <div class="legend-marker" style="background-color: #ffc107;">
                                <i class="bi bi-clock-fill"></i>
                            </div>
                            <span class="legend-text">Pending</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-marker" style="background-color: #17a2b8;">
                                <i class="bi bi-arrow-repeat"></i>
                            </div>
                            <span class="legend-text">In Progress</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-marker" style="background-color: #28a745;">
                                <i class="bi bi-check-circle-fill"></i>
                            </div>
                            <span class="legend-text">Completed</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tasks Section -->
            <div class="content-card" id="tasksSection">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="bi bi-list-check me-2"></i>
                        Assigned Tasks
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (count($tasks) > 0): ?>
                        <div class="row row-eq-height">
                            <?php foreach ($tasks as $task): ?>
                                    <div class="col-md-6 col-lg-4 mb-3 d-flex">
                                    <div class="card task-card <?php echo strtolower($task['status']); ?> w-100 d-flex flex-column">
                                        <div class="card-body d-flex flex-column flex-grow-1">
                                            <div class="d-flex justify-content-between align-items-start mb-3">
                                                <h5 class="card-title mb-0">
                                                    <i class="bi bi-geo-alt-fill text-danger me-2"></i>
                                                    <?php echo htmlspecialchars($task['address'] ?? 'Location #' . $task['id']); ?>
                                                </h5>
                                                <span class="status-badge status-<?php echo strtolower($task['status']); ?>">
                                                    <?php echo ucfirst($task['status']); ?>
                                                </span>
                                            </div>

                                            <div class="card-text text-muted mb-2">
                                                <div class="d-flex align-items-start">
                                                    <i class="bi bi-info-circle me-2 mt-1"></i>
                                                    <div class="flex-grow-1">
                                                        <strong>Details:</strong>
                                                        <div class="task-details mt-1" style="font-size: 0.9rem; line-height: 1.4; min-height: 60px; max-height: 100px; overflow-y: auto;">
                                                            <?php 
                                                            $details = $task['details'] ?? 'No details provided';
                                                            if ($details && $details !== 'No details provided') {
                                                                // Check if there are multiple updates
                                                                $hasMultipleUpdates = substr_count($details, str_repeat('-', 50)) > 0;
                                                                
                                                                // Extract only the latest update
                                                                $latestUpdate = extractLatestUpdate($details);
                                                                if ($latestUpdate) {
                                                                    echo formatLatestUpdate($latestUpdate);
                                                                    
                                                                    // Show "View Full History" button if there are multiple updates
                                                                    if ($hasMultipleUpdates) {
                                                                        echo '<div class="mt-2">';
                                                                        echo '<button class="btn btn-sm btn-outline-secondary" onclick="showFullHistory(' . $task['id'] . ')" style="font-size: 0.75rem;">';
                                                                        echo '<i class="bi bi-clock-history me-1"></i>View Full History';
                                                                        echo '</button>';
                                                                        echo '</div>';
                                                                    }
                                                                } else {
                                                                    // Fallback to showing basic details if no structured updates found
                                                                    $cleanDetails = htmlspecialchars(trim($details));
                                                                    if (strlen($cleanDetails) > 150) {
                                                                        $cleanDetails = substr($cleanDetails, 0, 150) . '...';
                                                                    }
                                                                    echo '<div class="text-muted"><i class="bi bi-info-circle me-1"></i>' . nl2br($cleanDetails) . '</div>';
                                                                }
                                                            } else {
                                                                echo '<em class="text-muted">No details provided</em>';
                                                            }
                                                            ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <?php if ($task['scheduled_date']): ?>
                                                <p class="card-text text-muted mb-2">
                                                    <i class="bi bi-calendar-event me-1"></i>
                                                    <strong>Scheduled:</strong> <?php echo date('M d, Y', strtotime($task['scheduled_date'])); ?>
                                                </p>
                                            <?php endif; ?>

                                            <div class="mt-auto pt-3">
                                                <button class="btn btn-sm btn-primary w-100 view-task-btn"
                                                    data-task-id="<?php echo $task['id']; ?>"
                                                    data-task='<?php echo htmlspecialchars(json_encode($task)); ?>'>
                                                    <i class="bi bi-eye me-1"></i> View & Update
                                                </button>
                                                <?php if ($task['lat'] && $task['lng']): ?>
                                                    <button class="btn btn-sm btn-outline-info w-100 locate-task-btn mt-2"
                                                        data-lat="<?php echo $task['lat']; ?>"
                                                        data-lng="<?php echo $task['lng']; ?>"
                                                        data-task-id="<?php echo $task['id']; ?>">
                                                        <i class="bi bi-geo-alt me-1"></i> Show on Map
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="bi bi-inbox"></i>
                            <h4>No Tasks Assigned</h4>
                            <p>You don't have any assigned tasks at the moment. Check back later!</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Marquee Banner -->
    <div class="top-banner-marquee">
        <div class="banner-items">
            <div class="banner-inner-item">
                <h4>Field Worker Dashboard</h4>
            </div>
            <div class="banner-inner-item">
                <h4>Real Time Water Monitoring System</h4>
            </div>
            <div class="banner-inner-item">
                <h4>Digital Sanitation Management</h4>
            </div>
            <div class="banner-inner-item">
                <h4>Click on Map Markers for Details</h4>
            </div>
        </div>
        <div class="banner-items">
            <div class="banner-inner-item">
                <h4>Field Worker Dashboard</h4>
            </div>
            <div class="banner-inner-item">
                <h4>Real Time Water Monitoring System</h4>
            </div>
            <div class="banner-inner-item">
                <h4>Digital Sanitation Management</h4>
            </div>
            <div class="banner-inner-item">
                <h4>Click on Map Markers for Details</h4>
            </div>
        </div>
    </div>

    <!-- Marker Popup Modal -->
    <div class="modal fade" id="markerPopupModal" tabindex="-1" aria-labelledby="markerPopupLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content shadow rounded-4">
                <!-- Address -->
                <div class="text-center mt-2">
                    <h3 class="text-muted mb-0">
                        <i class="bi bi-geo-alt-fill text-danger me-1"></i>
                        <span id="popupMarkerAddress">Loading location...</span>
                    </h3>
                </div>

                <div class="modal-body text-center">
                    <!-- Water Survey Form -->
                    <div class="row g-3">
                        <div class="col-12">
                            <!-- Header with Logo and Title -->
                            <div class="mb-4">
                                <div class="d-flex align-items-center justify-content-center mb-3">
                                    <img src="includes/doh.png" alt="DOH Logo" class="me-2" style="height: 30px; width: auto;">
                                    <h4 class="fw-bold text-primary mb-0">Water Survey Form</h4>
                                </div>
                                <p class="text-muted mb-0">Please select the appropriate survey for this location.</p>
                            </div>
                            
                            <!-- Video Container with Enhanced Styling -->
                            <div class="position-relative mb-4">
                                <div class="ratio ratio-16x9 rounded-3 overflow-hidden shadow-sm" style="border: 2px solid #e9ecef;">
                                    <iframe width="1920" height="778"
                                        src="https://www.youtube.com/embed/lY5jIjGMXD4?autoplay=1&controls=0&mute=1"
                                        title="Bagonhon Excellence in the Frontlines - Local Public Healthcare" frameborder="0"
                                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                        referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
                                </div>
                                <!-- Video Overlay Badge -->
                                <div class="position-absolute top-0 start-0 m-2">
                                    <span class="badge bg-success px-2 py-1" style="font-size: 0.7rem;">BEST OF BAGO!</span>
                                </div>
                                <!-- Video Title Overlay -->
                                <div class="position-absolute bottom-0 start-0 end-0 p-2" style="background: linear-gradient(transparent, rgba(0,0,0,0.8));">
                                    <div class="text-white text-center">
                                        <small class="fw-bold">BAGONHON EXCELLENCE IN THE FRONTLINES</small>
                                        <br>
                                        <small>LOCAL PUBLIC HEALTHCARE</small>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Enhanced Water Survey Button -->
                            <button id="btnWaterSanitation" class="btn btn-primary btn-lg w-100 py-3 rounded-pill shadow-sm" style="font-weight: 600; letter-spacing: 0.5px;">
                                <i class="bi bi-droplet-fill me-2"></i>Water Survey
                            </button>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-0 justify-content-center align-items-center">
                    <div class="row w-100 align-items-center">
                        <div class="col-12 text-center">
                            <button class="btn btn-outline-primary btn-lg px-4 py-2 update-status-btn" id="updateStatusBtn" style="border-radius: 25px; font-weight: 600; transition: all 0.3s ease;">
                                <i class="bi bi-pencil-square me-2"></i>Update Task Status
                            </button>
                            <div id="markerStatusContainer" class="small text-muted mt-2">
                                <span id="popup_status_badge" class="badge"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Water Sanitation Survey Modal -->
    <div class="modal fade" id="sanitationModal" tabindex="-1" aria-labelledby="sanitationModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content printable-survey">
                <div class="modal-header">
                    <h5 class="modal-title d-flex align-items-center" id="sanitationModalLabel">
                        <img src="includes/doh.png" alt="DOH Logo" class="me-2" style="height: 30px; width: auto;">
                        Water Supply & Sanitation Survey
                    </h5>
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
                        <!-- Left Column: Survey Form -->
                        <div class="col-lg-12" id="surveyFormColumn">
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

                                    <!-- Additional Water Fields Group -->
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

                                    <!-- Test and Validation Group -->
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
                                <input type="hidden" id="editIndex" value="-1">

                                <div class="mt-4">
                                    <button type="submit" class="btn btn-primary" id="saveSurveyBtn">Add Entry</button>
                                    <button type="button" class="btn btn-outline-primary ms-2" id="printSurveyBtn" title="Print Survey Form">
                                        <i class="bi bi-printer-fill"></i> Print
                                    </button>
                                    <button type="button" class="btn btn-secondary" id="cancelEditBtn" style="display: none;">Cancel Edit</button>
                                </div>
                            </form>
                        </div>

                        <!-- Right Column: Existing Surveys Table (Initially Hidden) -->
                        <div class="col-lg-6 d-none" id="surveyListColumn">
                            <div id="surveyListColumnContent">
                                <h5>Existing Survey Entries</h5>
                                <div class="table-responsive" style="max-height: 60vh; overflow-y: auto;">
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

                        <div class="row g-3">
                            <div class="col-md-12">
                                <label for="updateAddress" class="form-label">Address *</label>
                                <input type="text" class="form-control" id="updateAddress" name="address" required readonly>
                                <div class="form-text">Selected address in Bago City</div>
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
                                <label for="updateRemarks" class="form-label">
                                    <i class="bi bi-chat-text me-2"></i>Remarks for Assignee *
                                    <span class="text-muted small ms-2">(Required)</span>
                                </label>
                                <div class="position-relative">
                                    <textarea class="form-control enhanced-textarea" id="updateRemarks" name="remarks" rows="4" required 
                                              placeholder="Enter your latest update, observations, or comments about this task..."></textarea>
                                    <div class="form-text">
                                        <i class="bi bi-info-circle me-1"></i>
                                        <span class="character-count">
                                            <span id="remarksCount">0</span>/500 characters
                                        </span>
                                        <span class="text-muted ms-2">• Shows latest update only</span>
                                    </div>
                                </div>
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

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        // Sidebar toggle functionality
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.querySelector('.main-content');

            sidebar.classList.toggle('collapsed');
            mainContent.classList.toggle('sidebar-collapsed');

            if (window.innerWidth <= 992) {
                sidebar.classList.toggle('show');
            }
        });

        // Logout button functionality
        document.getElementById('logoutBtn').addEventListener('click', function(e) {
            e.preventDefault();
            const logoutModal = new bootstrap.Modal(document.getElementById('logoutConfirmModal'));
            logoutModal.show();
        });

        // Initialize Enhanced Map with Detailed Markers
        const map = L.map('map').setView([10.5378, 122.8360], 13); // Bago City coordinates

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors',
            maxZoom: 19
        }).addTo(map);

        // Custom marker icons with enhanced styling
        const markerIcons = {
            pending: L.divIcon({
                className: 'custom-marker',
                html: '<div style="background-color: #ffc107; width: 40px; height: 40px; border-radius: 50%; border: 3px solid white; box-shadow: 0 4px 15px rgba(255, 193, 7, 0.5); display: flex; align-items: center; justify-content: center;"><i class="bi bi-clock-fill" style="color: white; font-size: 18px;"></i></div>',
                iconSize: [40, 40],
                iconAnchor: [20, 20]
            }),
            'in-progress': L.divIcon({
                className: 'custom-marker',
                html: '<div style="background-color: #17a2b8; width: 40px; height: 40px; border-radius: 50%; border: 3px solid white; box-shadow: 0 4px 15px rgba(23, 162, 184, 0.5); display: flex; align-items: center; justify-content: center;"><i class="bi bi-arrow-repeat" style="color: white; font-size: 18px;"></i></div>',
                iconSize: [40, 40],
                iconAnchor: [20, 20]
            }),
            completed: L.divIcon({
                className: 'custom-marker',
                html: '<div style="background-color: #28a745; width: 40px; height: 40px; border-radius: 50%; border: 3px solid white; box-shadow: 0 4px 15px rgba(40, 167, 69, 0.5); display: flex; align-items: center; justify-content: center;"><i class="bi bi-check-circle-fill" style="color: white; font-size: 18px;"></i></div>',
                iconSize: [40, 40],
                iconAnchor: [20, 20]
            })
        };

        // Function to extract latest update from JavaScript (for popup and remarks field)
        function extractLatestUpdateFromJS(details) {
            if (!details) return '';
            
            // Handle old format: "--- Update on DATE by field worker ---\ntext"
            const updatePattern = /--- Update on ([^-]+?) by field worker ---\s*\n(.*?)(?=\n--- Update on|$)/gs;
            const matches = [...details.matchAll(updatePattern)];
            
            if (matches.length > 0) {
                // Get the last update
                const lastMatch = matches[matches.length - 1];
                const content = lastMatch[2].trim();
                
                // Clean up placeholder text
                const cleanContent = content.replace(/^(eawdas|test|placeholder|sample|dummy).*$/gmi, '').trim();
                
                // If content is empty or just placeholder, return empty string for new input
                if (!cleanContent || cleanContent.length < 3) {
                    return '';
                }
                
                return cleanContent;
            }
            
            // Handle new format with emojis
            if (details.includes('📝 Status Update')) {
                const remarksMatch = details.match(/💬 Remarks: (.+?)(?=\n|$)/s);
                if (remarksMatch) {
                    return remarksMatch[1].trim();
                }
            }
            
            // Fallback: clean and return original content
            const cleanContent = details.replace(/^(eawdas|test|placeholder|sample|dummy).*$/gmi, '').trim();
            
            if (cleanContent.length > 200) {
                return cleanContent.substring(0, 200) + '...';
            }
            
            return cleanContent;
        }

        // Function to create detailed popup content
        function createPopupContent(task) {
            const statusColors = {
                'pending': { bg: '#ffc107', icon: 'bi-clock-fill', text: 'Pending' },
                'in-progress': { bg: '#17a2b8', icon: 'bi-arrow-repeat', text: 'In Progress' },
                'completed': { bg: '#28a745', icon: 'bi-check-circle-fill', text: 'Completed' }
            };
            
            const status = statusColors[task.status] || statusColors['pending'];
            
            return `
                <div class="custom-popup">
                    <div class="popup-header" style="background: linear-gradient(135deg, ${status.bg} 0%, ${status.bg}dd 100%);">
                        <i class="bi ${status.icon}"></i>
                        <div class="popup-header-content">
                            <h6>${task.address || 'Location #' + task.id}</h6>
                            <p>Task ID: #${task.id}</p>
                        </div>
                    </div>
                    <div class="popup-body">
                        <div class="popup-info-row">
                            <div class="popup-info-icon" style="background: linear-gradient(135deg, #3b82f6, #2563eb);">
                                <i class="bi bi-info-circle-fill"></i>
                            </div>
                            <div class="popup-info-content">
                                <div class="popup-info-label">Status</div>
                                <div class="popup-info-value">${status.text}</div>
                            </div>
                        </div>
                        ${task.details ? `
                        <div class="popup-info-row">
                            <div class="popup-info-icon" style="background: linear-gradient(135deg, #8b5cf6, #7c3aed);">
                                <i class="bi bi-card-text"></i>
                            </div>
                            <div class="popup-info-content">
                                <div class="popup-info-label">Latest Update</div>
                                <div class="popup-info-value">${extractLatestUpdateFromJS(task.details)}</div>
                            </div>
                        </div>
                        ` : ''}
                        ${task.scheduled_date ? `
                        <div class="popup-info-row">
                            <div class="popup-info-icon" style="background: linear-gradient(135deg, #f59e0b, #d97706);">
                                <i class="bi bi-calendar-event"></i>
                            </div>
                            <div class="popup-info-content">
                                <div class="popup-info-label">Scheduled Date</div>
                                <div class="popup-info-value">${new Date(task.scheduled_date).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' })}</div>
                            </div>
                        </div>
                        ` : ''}
                        <div class="popup-info-row">
                            <div class="popup-info-icon" style="background: linear-gradient(135deg, #ef4444, #dc2626);">
                                <i class="bi bi-geo-alt-fill"></i>
                            </div>
                            <div class="popup-info-content">
                                <div class="popup-info-label">Coordinates</div>
                                <div class="popup-info-value">${task.lat.toFixed(6)}, ${task.lng.toFixed(6)}</div>
                            </div>
                        </div>
                        ${task.location_name ? `
                        <div class="popup-info-row">
                            <div class="popup-info-icon" style="background: linear-gradient(135deg, #10b981, #059669);">
                                <i class="bi bi-pin-map-fill"></i>
                            </div>
                            <div class="popup-info-content">
                                <div class="popup-info-label">Location Name</div>
                                <div class="popup-info-value">${task.location_name}</div>
                            </div>
                        </div>
                        ` : ''}
                    </div>
                    <div class="popup-footer">
                        <button class="popup-btn popup-btn-primary" onclick="openTaskModal(${task.id})">
                            <i class="bi bi-eye"></i> View Details
                        </button>
                        <button class="popup-btn popup-btn-secondary" onclick="openSurveyModal(${task.id})">
                            <i class="bi bi-droplet"></i> Survey
                        </button>
                    </div>
                </div>
            `;
        }

        // Add markers to map with enhanced popups
        const tasks = <?php echo json_encode($tasks); ?>;
        const markers = [];
        const markerGroup = L.featureGroup();

        tasks.forEach(task => {
            if (task.lat && task.lng) {
                const icon = markerIcons[task.status] || markerIcons['pending'];
                const marker = L.marker([task.lat, task.lng], {
                    icon: icon,
                    taskId: task.id
                }).addTo(map);

                // Create detailed popup
                const popupContent = createPopupContent(task);
                marker.bindPopup(popupContent, {
                    maxWidth: 350,
                    className: 'custom-popup'
                });

                // Add click event to show popup
                marker.on('click', function() {
                    this.openPopup();
                });

                markers.push(marker);
                markerGroup.addLayer(marker);
            }
        });

        // Fit map to show all markers
        if (markers.length > 0) {
            map.fitBounds(markerGroup.getBounds().pad(0.1));
        }

        // Function to open task modal from map popup
        window.openTaskModal = function(taskId) {
            const task = tasks.find(t => t.id === taskId);
            if (task) {
                    window.selectedMarkerData = task;
                    currentMarkerId = task.id;

                    // Populate marker popup modal
                    document.getElementById('popupMarkerAddress').textContent = task.address || 'Location #' + task.id;

                    // Set status badge
                    const statusBadge = document.getElementById('popup_status_badge');
                    const statusColors = {
                    'pending': { class: 'bg-warning', text: 'Pending' },
                    'in-progress': { class: 'bg-info', text: 'In Progress' },
                    'completed': { class: 'bg-success', text: 'Completed' }
                };
                const statusInfo = statusColors[task.status] || { class: 'bg-secondary', text: 'Unknown' };
                    statusBadge.className = 'badge ' + statusInfo.class;
                    statusBadge.textContent = statusInfo.text;

                    // Show marker popup modal
                    const popupModal = new bootstrap.Modal(document.getElementById('markerPopupModal'));
                    popupModal.show();
            }
        };

        // Function to open survey modal from map popup
        window.openSurveyModal = function(taskId) {
            const task = tasks.find(t => t.id === taskId);
            if (task) {
                window.selectedMarkerData = task;
                currentMarkerId = task.id;

                // Set marker ID and address
                document.getElementById('marker_id').value = task.id;
                document.getElementById('marker_address').value = task.address || 'Location #' + task.id;

                // Show location info
                const locationInfo = document.getElementById('locationInfoAlert');
                const locationText = document.getElementById('surveyLocationText');
                locationInfo.style.display = 'block';
                locationText.textContent = `Address: ${task.address || 'N/A'} | Coordinates: ${task.lat}, ${task.lng}`;

                // Reset form
                resetForm();

                // Load existing surveys for this location
                loadExistingSurveys(task.id);

                // Show sanitation modal
                const sanitationModal = new bootstrap.Modal(document.getElementById('sanitationModal'));
                sanitationModal.show();
            }
        };

        // Global variable to store selected marker data
        window.selectedMarkerData = null;
        let currentMarkerId = null;
        let currentSurveys = [];

        // View task button handler - Opens marker popup modal
        document.addEventListener('click', function(e) {
            if (e.target.closest('.view-task-btn')) {
                const button = e.target.closest('.view-task-btn');
                const taskData = JSON.parse(button.getAttribute('data-task'));

                console.log('Task data loaded:', taskData);

                // Store selected marker data
                window.selectedMarkerData = taskData;
                currentMarkerId = taskData.id;

                // Populate marker popup modal
                document.getElementById('popupMarkerAddress').textContent = taskData.address || 'Location #' + taskData.id;

                // Set status badge
                const statusBadge = document.getElementById('popup_status_badge');
                const statusColors = {
                    'pending': {
                        class: 'bg-warning',
                        text: 'Pending'
                    },
                    'in-progress': {
                        class: 'bg-info',
                        text: 'In Progress'
                    },
                    'completed': {
                        class: 'bg-success',
                        text: 'Completed'
                    }
                };
                const statusInfo = statusColors[taskData.status] || {
                    class: 'bg-secondary',
                    text: 'Unknown'
                };
                statusBadge.className = 'badge ' + statusInfo.class;
                statusBadge.textContent = statusInfo.text;

                // Show marker popup modal
                const popupModal = new bootstrap.Modal(document.getElementById('markerPopupModal'));
                popupModal.show();
            }
        });

        // Water Survey button handler
        document.getElementById('btnWaterSanitation').addEventListener('click', function() {
            if (!window.selectedMarkerData || !window.selectedMarkerData.id) {
                Swal.fire('Error', 'No location selected. Please select a marker first.', 'error');
                return;
            }

            // Close popup modal
            const popupModal = bootstrap.Modal.getInstance(document.getElementById('markerPopupModal'));
            if (popupModal) {
                popupModal.hide();
            }

            // Set marker ID and address
            document.getElementById('marker_id').value = window.selectedMarkerData.id;
            document.getElementById('marker_address').value = window.selectedMarkerData.address || 'Location #' + window.selectedMarkerData.id;

            // Show location info
            const locationInfo = document.getElementById('locationInfoAlert');
            const locationText = document.getElementById('surveyLocationText');
            locationInfo.style.display = 'block';
            locationText.textContent = `Address: ${window.selectedMarkerData.address || 'N/A'} | Coordinates: ${window.selectedMarkerData.lat}, ${window.selectedMarkerData.lng}`;

            // Reset form
            resetForm();

            // Load existing surveys for this location
            loadExistingSurveys(window.selectedMarkerData.id);

            // Show sanitation modal
            const sanitationModal = new bootstrap.Modal(document.getElementById('sanitationModal'));
            sanitationModal.show();
        });

        // Toggle survey list visibility
        document.getElementById('toggleSurveyListBtn').addEventListener('click', function() {
            const listColumn = document.getElementById('surveyListColumn');
            const formColumn = document.getElementById('surveyFormColumn');

            if (listColumn.classList.contains('d-none')) {
                listColumn.classList.remove('d-none');
                formColumn.classList.remove('col-lg-12');
                formColumn.classList.add('col-lg-6');
                this.textContent = 'Hide Existing Surveys';
            } else {
                listColumn.classList.add('d-none');
                formColumn.classList.remove('col-lg-6');
                formColumn.classList.add('col-lg-12');
                this.textContent = 'View Existing Surveys';
            }
        });

        // Load existing surveys
        function loadExistingSurveys(markerId) {
            fetch('fetch_survey_data.php?marker_id=' + markerId)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.data && data.data.water_supply_survey && data.data.water_supply_survey.length > 0) {
                        currentSurveys = data.data.water_supply_survey;
                        renderSurveyTable(data.data.water_supply_survey);
                    } else {
                        currentSurveys = [];
                        document.getElementById('noSurveysMessage').style.display = 'block';
                    }
                })
                .catch(error => {
                    console.error('Error loading surveys:', error);
                    currentSurveys = [];
                    document.getElementById('noSurveysMessage').style.display = 'block';
                });
        }

        // Render survey table
        function renderSurveyTable(surveys) {
            const tbody = document.querySelector('#existingSurveysTable tbody');
            tbody.innerHTML = '';

            if (!surveys || surveys.length === 0) {
                document.getElementById('noSurveysMessage').style.display = 'block';
                return;
            }

            document.getElementById('noSurveysMessage').style.display = 'none';

            surveys.forEach((survey, index) => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>${survey.purok_name || 'N/A'}</td>
                    <td>${survey.first_name || 'N/A'}</td>
                    <td>${survey.last_name || 'N/A'}</td>
                    <td>${survey.level1_point_source || 'N/A'}</td>
                    <td>${survey.level2_communal_faucet || 'N/A'}</td>
                    <td>${survey.level3_individual_connection || 'N/A'}</td>
                    <td>${survey.others_specify || 'N/A'}</td>
                    <td>${survey.has_access_basic_water || 'N/A'}</td>
                    <td>${survey.within_premises || 'N/A'}</td>
                    <td>${survey.available_24_7 || 'N/A'}</td>
                    <td>${survey.validation_date || 'N/A'}</td>
                    <td>${survey.test_date || 'N/A'}</td>
                    <td>${survey.e_coli_result || 'N/A'}</td>
                    <td>${survey.test_result || 'N/A'}</td>
                    <td>${survey.safely_managed_service || 'N/A'}</td>
                    <td>${survey.flush_septic_tank || 'N/A'}</td>
                    <td>${survey.septic_sewerage_connected || 'N/A'}</td>
                    <td>${survey.ventilated_pit_latrine || 'N/A'}</td>
                    <td>${survey.nhts_number || 'N/A'}</td>
                    <td>${survey.non_nhts_number || 'N/A'}</td>
                    <td>
                        <button class="btn btn-sm btn-outline-primary edit-survey-btn" data-index="${index}">
                            <i class="bi bi-pencil"></i> Edit
                        </button>
                    </td>
                `;
                tbody.appendChild(row);
            });

            // Add event listeners to edit buttons
            document.querySelectorAll('.edit-survey-btn').forEach(button => {
                button.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    const indexToEdit = parseInt(this.getAttribute('data-index'));
                    
                    if (typeof indexToEdit !== 'undefined' && currentSurveys[indexToEdit]) {
                        const surveyToEdit = currentSurveys[indexToEdit];
                        populateFormForEdit(surveyToEdit, indexToEdit);
                        
                        // Hide survey list and show full form
                        const listColumn = document.getElementById('surveyListColumn');
                        const formColumn = document.getElementById('surveyFormColumn');
                        const toggleBtn = document.getElementById('toggleSurveyListBtn');
                        
                        listColumn.classList.add('d-none');
                        formColumn.classList.remove('col-lg-6');
                        formColumn.classList.add('col-lg-12');
                        toggleBtn.textContent = 'View Existing Surveys';
                        
                        // Scroll to form
                        const formElement = document.getElementById('waterSanitationForm');
                        if (formElement) {
                            formElement.scrollIntoView({
                                behavior: 'smooth',
                                block: 'start'
                            });
                        }
                    }
                });
            });
        }

        // Water Sanitation Form Submission
        document.getElementById('waterSanitationForm').addEventListener('submit', function(e) {
            e.preventDefault();

            // Validate that we have marker data
            if (!window.selectedMarkerData || !window.selectedMarkerData.id) {
                Swal.fire('Error', 'No location selected. Please select a marker first.', 'error');
                return;
            }

            const editIndex = parseInt(document.getElementById('editIndex').value, 10);

            const surveyEntry = {
                location_id: window.selectedMarkerData.id,
                location_coordinates: {
                    lat: window.selectedMarkerData.lat,
                    lng: window.selectedMarkerData.lng
                },
                purok_name: document.getElementById('purok_name').value.trim(),
                first_name: document.getElementById('first_name').value.trim(),
                last_name: document.getElementById('last_name').value.trim(),
                level1_point_source: document.getElementById('level1_point_source').value || null,
                level2_communal_faucet: document.getElementById('level2_communal_faucet').value || null,
                level3_individual_connection: document.getElementById('level3_individual_connection').value || null,
                others_specify: document.getElementById('others_specify').value.trim(),
                has_access_basic_water: document.getElementById('has_access_basic_water').value || null,
                within_premises: document.getElementById('within_premises').value || null,
                available_24_7: document.getElementById('available_24_7').value || null,
                validation_date: document.getElementById('validation_date').value,
                e_coli_result: document.getElementById('e_coli_result').value || null,
                test_result: document.getElementById('test_result').value || null,
                safely_managed_service: document.getElementById('safely_managed_service').value || null,
                flush_septic_tank: document.getElementById('flush_septic_tank').value || null,
                septic_sewerage_connected: document.getElementById('septic_sewerage_connected').value || null,
                ventilated_pit_latrine: document.getElementById('ventilated_pit_latrine').value || null,
                nhts_number: document.getElementById('nhts_number').value || null,
                non_nhts_number: document.getElementById('non_nhts_number').value || null,
                test_date: document.getElementById('test_date').value
            };

            if (editIndex >= 0 && editIndex < currentSurveys.length) {
                currentSurveys[editIndex] = surveyEntry;
            } else {
                currentSurveys.push(surveyEntry);
            }

            // Save to database
            const formData = new FormData();
            formData.append('marker_id', window.selectedMarkerData.id);
            formData.append('survey_data', JSON.stringify(currentSurveys));

            console.log('Submitting survey data:', {
                marker_id: window.selectedMarkerData.id,
                survey_count: currentSurveys.length
            });

            fetch('save_survey_data.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Success!',
                            text: 'Survey data saved successfully',
                            timer: 2000,
                            showConfirmButton: false
                        });
                        resetForm();
                        renderSurveyTable(currentSurveys);
                    } else {
                        Swal.fire('Error', data.message || 'Failed to save survey', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire('Error', 'Failed to save survey data', 'error');
                });
        });

        // Reset form function
        function resetForm() {
            document.getElementById('waterSanitationForm').reset();
            document.getElementById('editIndex').value = '-1';
            document.getElementById('formTitle').textContent = 'Add New Survey Entry';
            document.getElementById('saveSurveyBtn').textContent = 'Add Entry';
            document.getElementById('cancelEditBtn').style.display = 'none';
        }

        // Populate form for editing
        function populateFormForEdit(survey, index) {
            document.getElementById('editIndex').value = index;
            document.getElementById('formTitle').textContent = 'Edit Survey Entry';
            document.getElementById('saveSurveyBtn').textContent = 'Update Entry';
            document.getElementById('cancelEditBtn').style.display = 'inline-block';

            // Populate fields
            document.getElementById('purok_name').value = survey.purok_name ?? '';
            document.getElementById('first_name').value = survey.first_name ?? '';
            document.getElementById('last_name').value = survey.last_name ?? '';
            document.getElementById('level1_point_source').value = survey.level1_point_source ?? '';
            document.getElementById('level2_communal_faucet').value = survey.level2_communal_faucet ?? '';
            document.getElementById('level3_individual_connection').value = survey.level3_individual_connection ?? '';
            document.getElementById('others_specify').value = survey.others_specify ?? '';
            document.getElementById('has_access_basic_water').value = survey.has_access_basic_water ?? '';
            document.getElementById('within_premises').value = survey.within_premises ?? '';
            document.getElementById('available_24_7').value = survey.available_24_7 ?? '';
            document.getElementById('validation_date').value = survey.validation_date ?? '';
            document.getElementById('e_coli_result').value = survey.e_coli_result ?? '';
            document.getElementById('test_result').value = survey.test_result ?? '';
            document.getElementById('safely_managed_service').value = survey.safely_managed_service ?? '';
            document.getElementById('flush_septic_tank').value = survey.flush_septic_tank ?? '';
            document.getElementById('septic_sewerage_connected').value = survey.septic_sewerage_connected ?? '';
            document.getElementById('ventilated_pit_latrine').value = survey.ventilated_pit_latrine ?? '';
            document.getElementById('nhts_number').value = survey.nhts_number ?? '';
            document.getElementById('non_nhts_number').value = survey.non_nhts_number ?? '';
            document.getElementById('test_date').value = survey.test_date ?? '';
        }

        // Cancel edit button
        document.getElementById('cancelEditBtn').addEventListener('click', function() {
            resetForm();
        });

        // Enhanced status update button functionality
        document.getElementById('updateStatusBtn').addEventListener('click', function(e) {
            e.preventDefault();
            
            // Add button animation
            this.style.transform = 'scale(0.95)';
            setTimeout(() => {
                this.style.transform = 'scale(1)';
            }, 150);
            
            // Open status update modal
            if (!window.selectedMarkerData) {
                Swal.fire('Error', 'No location selected. Please select a marker first.', 'error');
                return;
            }

            // Close popup modal
            const popupModal = bootstrap.Modal.getInstance(document.getElementById('markerPopupModal'));
            if (popupModal) {
                popupModal.hide();
            }

            // Populate status update form
            document.getElementById('updateMarkerId').value = window.selectedMarkerData.id;
            document.getElementById('updateAddress').value = window.selectedMarkerData.address || 'Location #' + window.selectedMarkerData.id;
            document.getElementById('updateStatus').value = window.selectedMarkerData.status || 'pending';
            document.getElementById('updateInspectionDate').value = window.selectedMarkerData.scheduled_date || new Date().toISOString().split('T')[0];
            // Extract only the latest update for the remarks field
            const latestUpdate = extractLatestUpdateFromJS(window.selectedMarkerData.details || '');
            document.getElementById('updateRemarks').value = latestUpdate;

            // Show status update modal
            const statusModal = new bootstrap.Modal(document.getElementById('statusUpdateModal'));
            statusModal.show();
        });

        // Character count for remarks textarea
        document.getElementById('updateRemarks').addEventListener('input', function() {
            const maxLength = 500;
            const currentLength = this.value.length;
            const countElement = document.getElementById('remarksCount');
            const countContainer = countElement.parentElement;
            
            countElement.textContent = currentLength;
            
            // Update color based on character count
            countContainer.classList.remove('warning', 'danger');
            if (currentLength > maxLength * 0.8) {
                countContainer.classList.add('warning');
            }
            if (currentLength > maxLength) {
                countContainer.classList.add('danger');
                this.value = this.value.substring(0, maxLength);
                countElement.textContent = maxLength;
            }
        });

        // Enhanced textarea auto-resize
        document.getElementById('updateRemarks').addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = Math.max(100, this.scrollHeight) + 'px';
        });

        // Show full history modal
        function showFullHistory(taskId) {
            // Find the task details
            const taskCards = document.querySelectorAll('.task-card');
            let taskDetails = '';
            
            taskCards.forEach(card => {
                if (card.querySelector('.locate-task-btn') && 
                    card.querySelector('.locate-task-btn').onclick.toString().includes(taskId)) {
                    const detailsElement = card.querySelector('.task-details');
                    if (detailsElement) {
                        // Get the original details from a data attribute or fetch from server
                        // For now, we'll show a placeholder
                        taskDetails = 'Full history will be displayed here...';
                    }
                }
            });
            
            Swal.fire({
                title: 'Complete Update History',
                html: `
                    <div style="text-align: left; max-height: 400px; overflow-y: auto; background: #f8f9fa; padding: 15px; border-radius: 8px; font-family: monospace; font-size: 0.9rem;">
                        ${taskDetails || 'No full history available'}
                    </div>
                `,
                width: '600px',
                showConfirmButton: true,
                confirmButtonText: 'Close',
                confirmButtonColor: '#007bff'
            });
        }

        // Save status update with enhanced validation
        document.getElementById('saveStatusUpdate').addEventListener('click', function() {
            const remarks = document.getElementById('updateRemarks').value.trim();
            const status = document.getElementById('updateStatus').value;
            const inspectionDate = document.getElementById('updateInspectionDate').value;
            
            // Enhanced validation
            if (!status) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Status Required',
                    text: 'Please select a status for the task.',
                    confirmButtonColor: '#007bff'
                });
                return;
            }
            
            if (!remarks) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Remarks Required',
                    text: 'Please provide detailed remarks for this status update.',
                    confirmButtonColor: '#007bff'
                });
                document.getElementById('updateRemarks').focus();
                return;
            }
            
            if (remarks.length < 10) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Insufficient Details',
                    text: 'Please provide more detailed remarks (at least 10 characters).',
                    confirmButtonColor: '#007bff'
                });
                document.getElementById('updateRemarks').focus();
                return;
            }
            
            // Validate against placeholder text
            const invalidPatterns = ['eawdas', 'test', 'placeholder', 'sample', 'dummy'];
            const lowerRemarks = remarks.toLowerCase();
            if (invalidPatterns.some(pattern => lowerRemarks.includes(pattern))) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Invalid Input',
                    text: 'Please provide meaningful, professional remarks instead of placeholder text.',
                    confirmButtonColor: '#007bff'
                });
                document.getElementById('updateRemarks').focus();
                return;
            }
            
            if (!inspectionDate) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Date Required',
                    text: 'Please select an inspection date.',
                    confirmButtonColor: '#007bff'
                });
                document.getElementById('updateInspectionDate').focus();
                return;
            }

            const formData = {
                task_id: document.getElementById('updateMarkerId').value,
                status: status,
                remarks: remarks,
                inspection_date: inspectionDate
            };

            // Show enhanced loading
            Swal.fire({
                title: 'Updating Task Status',
                html: `
                    <div class="text-center">
                        <div class="spinner-border text-primary mb-3" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p>Please wait while we process your status update...</p>
                    </div>
                `,
                allowOutsideClick: false,
                showConfirmButton: false,
                didOpen: () => {
                    // Add a progress indicator
                    setTimeout(() => {
                        const content = Swal.getHtmlContainer();
                        if (content) {
                            content.innerHTML += '<div class="progress mt-3"><div class="progress-bar progress-bar-striped progress-bar-animated" style="width: 100%"></div></div>';
                        }
                    }, 500);
                }
            });

            // Send AJAX request
            fetch('update_task_status.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: new URLSearchParams(formData)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Status Updated Successfully!',
                            html: `
                                <div class="text-center">
                                    <i class="bi bi-check-circle text-success" style="font-size: 3rem;"></i>
                                    <p class="mt-3">Your task status has been updated and the admin has been notified.</p>
                                </div>
                            `,
                            timer: 3000,
                            showConfirmButton: false,
                            timerProgressBar: true
                        }).then(() => {
                            // Close modal
                            const modal = bootstrap.Modal.getInstance(document.getElementById('statusUpdateModal'));
                            if (modal) {
                                modal.hide();
                            }
                            // Reload page to show updated data
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Update Failed',
                            text: data.message || 'Failed to update task status. Please try again.',
                            confirmButtonColor: '#dc3545'
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Connection Error',
                        text: 'Unable to connect to the server. Please check your internet connection and try again.',
                        confirmButtonColor: '#dc3545'
                    });
                });
        });

        // Locate task on map - Enhanced version
        document.addEventListener('click', function(e) {
            if (e.target.closest('.locate-task-btn')) {
                const button = e.target.closest('.locate-task-btn');
                const lat = parseFloat(button.getAttribute('data-lat'));
                const lng = parseFloat(button.getAttribute('data-lng'));
                const taskId = parseInt(button.getAttribute('data-task-id'));

                if (lat && lng) {
                    // Zoom to marker
                    map.setView([lat, lng], 17);

                    // Find and open the corresponding marker popup
                    markers.forEach(marker => {
                        const markerLatLng = marker.getLatLng();
                        if (markerLatLng.lat === lat && markerLatLng.lng === lng) {
                            // Highlight with animation
                            setTimeout(() => {
                            marker.openPopup();
                            }, 500);
                        }
                    });

                    // Scroll to map smoothly
                    document.getElementById('mapSection').scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });

                    // Show notification
                    Swal.fire({
                        icon: 'success',
                        title: 'Location Found!',
                        text: 'The marker has been highlighted on the map.',
                        timer: 2000,
                        showConfirmButton: false,
                        toast: true,
                        position: 'top-end'
                    });
                }
            }
        });

        // Print Survey Form
        document.getElementById('printSurveyBtn').addEventListener('click', function() {
            const formData = {
                purok_name: document.getElementById('purok_name').value,
                first_name: document.getElementById('first_name').value,
                last_name: document.getElementById('last_name').value,
                level1_point_source: document.getElementById('level1_point_source').value,
                level2_communal_faucet: document.getElementById('level2_communal_faucet').value,
                level3_individual_connection: document.getElementById('level3_individual_connection').value,
                others_specify: document.getElementById('others_specify').value,
                has_access_basic_water: document.getElementById('has_access_basic_water').value,
                within_premises: document.getElementById('within_premises').value,
                available_24_7: document.getElementById('available_24_7').value,
                validation_date: document.getElementById('validation_date').value,
                test_date: document.getElementById('test_date').value,
                e_coli_result: document.getElementById('e_coli_result').value,
                test_result: document.getElementById('test_result').value,
                safely_managed_service: document.getElementById('safely_managed_service').value,
                flush_septic_tank: document.getElementById('flush_septic_tank').value,
                septic_sewerage_connected: document.getElementById('septic_sewerage_connected').value,
                ventilated_pit_latrine: document.getElementById('ventilated_pit_latrine').value,
                nhts_number: document.getElementById('nhts_number').value,
                non_nhts_number: document.getElementById('non_nhts_number').value,
                marker_address: document.getElementById('marker_address').value
            };

            const printWindow = window.open('', '_blank');
            const printDate = new Date().toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });

            const printContent = `
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Water Supply & Sanitation Survey - Print</title>
                    <style>
                        @page { size: A4; margin: 20mm; }
                        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; }
                        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #333; padding-bottom: 15px; }
                        .header h1 { margin: 10px 0; font-size: 18px; }
                        .header p { margin: 5px 0; font-size: 12px; }
                        .form-section { margin-bottom: 25px; }
                        .form-section h3 { background: #f0f0f0; padding: 8px; margin-bottom: 15px; font-size: 14px; }
                        .form-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-bottom: 10px; }
                        .form-field { margin-bottom: 10px; }
                        .form-label { font-weight: bold; font-size: 11px; color: #555; display: block; margin-bottom: 3px; }
                        .form-value { border-bottom: 1px solid #ccc; padding: 5px 0; min-height: 20px; font-size: 12px; }
                        .signature-section { display: grid; grid-template-columns: repeat(2, 1fr); gap: 30px; margin-top: 50px; }
                        .signature-box { text-align: center; }
                        .signature-line { border-top: 1px solid #000; padding-top: 5px; margin-top: 40px; }
                    </style>
                </head>
                <body>
                    <div class="header">
                        <div style="display: flex; align-items: center; justify-content: center; margin-bottom: 10px;">
                            <img src="includes/doh.png" alt="DOH Logo" style="height: 40px; width: auto; margin-right: 15px;">
                            <h1 style="margin: 0;">WATER SUPPLY & SANITATION SURVEY</h1>
                        </div>
                        <p>Bago City Health Office</p>
                        <p>Printed on: ${printDate}</p>
                    </div>

                    <div class="form-section">
                        <h3>Personal Information</h3>
                        <div class="form-row">
                            <div class="form-field">
                                <label class="form-label">Purok Name:</label>
                                <div class="form-value">${formData.purok_name || ''}</div>
                            </div>
                            <div class="form-field">
                                <label class="form-label">First Name:</label>
                                <div class="form-value">${formData.first_name || ''}</div>
                            </div>
                            <div class="form-field">
                                <label class="form-label">Last Name:</label>
                                <div class="form-value">${formData.last_name || ''}</div>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h3>Water Source</h3>
                        <div class="form-row">
                            <div class="form-field">
                                <label class="form-label">Level 1 (Point Source):</label>
                                <div class="form-value">${formData.level1_point_source || ''}</div>
                            </div>
                            <div class="form-field">
                                <label class="form-label">Level 2 (Communal Faucet):</label>
                                <div class="form-value">${formData.level2_communal_faucet || ''}</div>
                            </div>
                            <div class="form-field">
                                <label class="form-label">Level 3 (Individual Connection):</label>
                                <div class="form-value">${formData.level3_individual_connection || ''}</div>
                            </div>
                        </div>
                        <div class="form-field">
                            <label class="form-label">Others (Specify):</label>
                            <div class="form-value">${formData.others_specify || ''}</div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h3>Water Access Details</h3>
                        <div class="form-row">
                            <div class="form-field">
                                <label class="form-label">Has Basic Access:</label>
                                <div class="form-value">${formData.has_access_basic_water || ''}</div>
                            </div>
                            <div class="form-field">
                                <label class="form-label">Within Premises:</label>
                                <div class="form-value">${formData.within_premises || ''}</div>
                            </div>
                            <div class="form-field">
                                <label class="form-label">Available 24/7:</label>
                                <div class="form-value">${formData.available_24_7 || ''}</div>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h3>Testing & Validation</h3>
                        <div class="form-row">
                            <div class="form-field">
                                <label class="form-label">Validation Date:</label>
                                <div class="form-value">${formData.validation_date || ''}</div>
                            </div>
                            <div class="form-field">
                                <label class="form-label">Test Date:</label>
                                <div class="form-value">${formData.test_date || ''}</div>
                            </div>
                            <div class="form-field">
                                <label class="form-label">E. Coli Result:</label>
                                <div class="form-value">${formData.e_coli_result || ''}</div>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-field">
                                <label class="form-label">Overall Test Result:</label>
                                <div class="form-value">${formData.test_result || ''}</div>
                            </div>
                            <div class="form-field">
                                <label class="form-label">Safely Managed Service:</label>
                                <div class="form-value">${formData.safely_managed_service || ''}</div>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h3>Sanitation Facilities</h3>
                        <div class="form-row">
                            <div class="form-field">
                                <label class="form-label">Flush/Septic Tank:</label>
                                <div class="form-value">${formData.flush_septic_tank || ''}</div>
                            </div>
                            <div class="form-field">
                                <label class="form-label">Septic/Sewer Connected:</label>
                                <div class="form-value">${formData.septic_sewerage_connected || ''}</div>
                            </div>
                            <div class="form-field">
                                <label class="form-label">Ventilated Pit Latrine:</label>
                                <div class="form-value">${formData.ventilated_pit_latrine || ''}</div>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h3>Household Information</h3>
                        <div class="form-row">
                            <div class="form-field">
                                <label class="form-label">NHTS Households:</label>
                                <div class="form-value">${formData.nhts_number || ''}</div>
                            </div>
                            <div class="form-field">
                                <label class="form-label">Non-NHTS Households:</label>
                                <div class="form-value">${formData.non_nhts_number || ''}</div>
                            </div>
                        </div>
                        <div class="form-field">
                            <label class="form-label">Address (General Location):</label>
                            <div class="form-value">${formData.marker_address || ''}</div>
                        </div>
                    </div>

                    <div class="signature-section">
                        <div class="signature-box">
                            <div class="signature-line"></div>
                            <label>Surveyor Signature</label>
                        </div>
                        <div class="signature-box">
                            <div class="signature-line"></div>
                            <label>Date</label>
                        </div>
                    </div>
                </body>
                </html>
            `;

            printWindow.document.write(printContent);
            printWindow.document.close();

            setTimeout(function() {
                printWindow.print();
                printWindow.close();
            }, 250);
        });

        // ==================== WATER QUALITY FUNCTIONALITY ====================

        // Global variables for water quality
        let waterQualityData = [];
        let sensorData = [];
        let waterSources = [];
        let clientLocations = [];
        let autoRefreshInterval = null;
        let predictionAutoRefresh = null;

        // Initialize water quality section
        function initWaterQuality() {
            loadClientLocations();
            loadWaterTests();
            loadSensorData();
            loadDeviceStatus();
            
            // Set up auto-refresh for sensor data every 30 seconds
            setInterval(loadSensorData, 30000);
            setInterval(loadDeviceStatus, 60000);
        }

        // Load client locations for testing
        function loadClientLocations() {
            fetch('api/sensor_integration.php?action=get_client_locations')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        clientLocations = data.data;
                        updateClientLocationSelector();
                    } else {
                        console.error('Error loading client locations:', data.error);
                    }
                })
                .catch(error => {
                    console.error('Error loading client locations:', error);
                });
        }

        // Load device status
        function loadDeviceStatus() {
            fetch('api/sensor_integration.php?action=get_device_status')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        updateDeviceStatus(data.data);
                    }
                })
                .catch(error => {
                    console.error('Error loading device status:', error);
                });
        }

        // Update device status display
        function updateDeviceStatus(deviceData) {
            const connectionStatus = document.getElementById('connectionStatus');
            if (deviceData.overall_status === 'online') {
                connectionStatus.className = 'badge bg-success';
                connectionStatus.innerHTML = '<i class="bi bi-wifi"></i> Connected';
            } else {
                connectionStatus.className = 'badge bg-danger';
                connectionStatus.innerHTML = '<i class="bi bi-wifi-off"></i> Offline';
            }
        }

        // Load water test results
        function loadWaterTests() {
            fetch('api/field_worker_water_test.php?action=get_tests&limit=10')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        waterQualityData = data.data;
                        updateWaterTestTable();
                        updateQualityCounts();
                    } else {
                        console.error('Error loading water tests:', data.error);
                    }
                })
                .catch(error => {
                    console.error('Error loading water tests:', error);
                });
        }

        // Load sensor data
        function loadSensorData() {
            fetch('api/sensor_integration.php?action=get_live_sensor_data')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        sensorData = data.data;
                        updateSensorDisplay(data.data);
                        updateConnectionStatus(true);
                    } else {
                        updateConnectionStatus(false);
                    }
                })
                .catch(error => {
                    console.error('Error loading sensor data:', error);
                    updateConnectionStatus(false);
                });
        }

        // Sync sensor data
        function syncSensorData() {
            Swal.fire({
                title: 'Syncing Sensor Data',
                text: 'Please wait while we sync sensor data...',
                allowOutsideClick: false,
                showConfirmButton: false,
                willOpen: () => {
                    Swal.showLoading();
                }
            });

            fetch('api/sensor_integration.php?action=sync_sensor_data', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                Swal.close();
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Sync Complete',
                        text: data.message,
                        timer: 2000,
                        showConfirmButton: false
                    });
                    loadWaterTests();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Sync Failed',
                        text: data.error
                    });
                }
            })
            .catch(error => {
                Swal.close();
                Swal.fire({
                    icon: 'error',
                    title: 'Sync Error',
                    text: 'Failed to sync sensor data: ' + error.message
                });
            });
        }

        // Update connection status indicator
        function updateConnectionStatus(connected) {
            const statusElement = document.getElementById('connectionStatus');
            if (connected) {
                statusElement.className = 'badge bg-success';
                statusElement.innerHTML = '<i class="bi bi-wifi"></i> Connected';
            } else {
                statusElement.className = 'badge bg-danger';
                statusElement.innerHTML = '<i class="bi bi-wifi-off"></i> Disconnected';
            }
        }

        // Update sensor display
        function updateSensorDisplay(data) {
            const container = document.getElementById('sensorDataContainer');
            if (!container) return;

            if (!data || (!data.tds && !data.turbidity)) {
                container.innerHTML = '<div class="col-12"><p class="text-muted text-center">No sensor data available</p></div>';
                return;
            }

            const waterQuality = data.water_quality || {};
            const status = waterQuality.status || 'Safe';
            const statusClass = status === 'Safe' ? 'live' : 'danger';

            container.innerHTML = `
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="sensor-reading-card ${statusClass}">
                        <div class="sensor-icon">
                            <i class="bi bi-droplet-half"></i>
                        </div>
                        <div class="sensor-value">${data.tds ? data.tds.current.toFixed(1) : 'N/A'}</div>
                        <div class="sensor-label">TDS Level</div>
                        <div class="sensor-unit">${data.tds ? data.tds.current.toFixed(1) : 'N/A'} ppm</div>
                        <div class="sensor-unit">Last: ${data.tds && data.tds.last_reading ? new Date(data.tds.last_reading).toLocaleTimeString() : 'N/A'}</div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="sensor-reading-card ${statusClass}">
                        <div class="sensor-icon">
                            <i class="bi bi-eye"></i>
                        </div>
                        <div class="sensor-value">${data.turbidity ? data.turbidity.current.toFixed(2) : 'N/A'}</div>
                        <div class="sensor-label">Turbidity</div>
                        <div class="sensor-unit">${data.turbidity ? data.turbidity.current.toFixed(2) : 'N/A'} NTU</div>
                        <div class="sensor-unit">Last: ${data.turbidity && data.turbidity.last_reading ? new Date(data.turbidity.last_reading).toLocaleTimeString() : 'N/A'}</div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="sensor-reading-card ${statusClass}">
                        <div class="sensor-icon">
                            <i class="bi bi-thermometer-half"></i>
                        </div>
                        <div class="sensor-value">${data.tds && data.tds.voltage ? data.tds.voltage.toFixed(2) : 'N/A'}</div>
                        <div class="sensor-label">TDS Voltage</div>
                        <div class="sensor-unit">${data.tds && data.tds.voltage ? data.tds.voltage.toFixed(2) : 'N/A'} V</div>
                        <div class="sensor-unit">Analog: ${data.tds && data.tds.analog_value ? data.tds.analog_value : 'N/A'}</div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="sensor-reading-card ${statusClass}">
                        <div class="sensor-icon">
                            <i class="bi bi-shield-check"></i>
                        </div>
                        <div class="sensor-value">${waterQuality.status || 'Unknown'}</div>
                        <div class="sensor-label">Water Status</div>
                        <div class="sensor-unit">Last Updated:</div>
                        <div class="sensor-unit">${waterQuality.last_updated ? new Date(waterQuality.last_updated).toLocaleTimeString() : 'N/A'}</div>
                    </div>
                </div>
            `;
        }

        // Update water test table
        function updateWaterTestTable() {
            const tbody = document.getElementById('waterTestTableBody');
            if (!tbody) return;

            if (waterQualityData.length === 0) {
                tbody.innerHTML = '<tr><td colspan="8" class="text-center text-muted">No test results available</td></tr>';
                return;
            }

            tbody.innerHTML = '';
            waterQualityData.forEach(test => {
                const row = createTestTableRow(test);
                tbody.innerHTML += row;
            });
        }

        // Create test table row
        function createTestTableRow(test) {
            const statusClass = `status-${test.quality_status}`;
            const testDate = new Date(test.test_date).toLocaleDateString();
            
            return `
                <tr>
                    <td><strong>${test.location_name || 'Unknown Location'}</strong></td>
                    <td>${testDate}</td>
                    <td>${test.ph_level}</td>
                    <td>${test.tds_level}</td>
                    <td>${test.turbidity}</td>
                    <td>${test.temperature}</td>
                    <td><span class="water-test-status ${statusClass}">${test.quality_status}</span></td>
                    <td>
                        <button class="btn btn-sm btn-outline-primary" onclick="viewTestDetails(${test.id})">
                            <i class="bi bi-eye"></i>
                        </button>
                    </td>
                </tr>
            `;
        }

        // Update quality counts
        function updateQualityCounts() {
            const counts = { excellent: 0, good: 0, fair: 0, poor: 0 };
            
            waterQualityData.forEach(test => {
                counts[test.quality_status] = (counts[test.quality_status] || 0) + 1;
            });

            document.getElementById('excellentCount').textContent = counts.excellent;
            document.getElementById('goodCount').textContent = counts.good;
            document.getElementById('fairCount').textContent = counts.fair;
            document.getElementById('poorCount').textContent = counts.poor;
        }

        // Open water test modal
        function openWaterTestModal() {
            const modalHtml = createWaterTestModal();
            
            Swal.fire({
                title: 'Water Quality Test',
                html: modalHtml,
                width: '800px',
                showConfirmButton: true,
                confirmButtonText: 'Submit Test',
                confirmButtonColor: '#007bff',
                showCancelButton: true,
                cancelButtonText: 'Cancel',
                allowOutsideClick: false,
                preConfirm: () => {
                    return validateAndSubmitWaterTest();
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    submitWaterTest(result.value);
                }
            });

            // Set up location selector
            setTimeout(() => {
                setupLocationSelector();
                setupSensorInputs();
            }, 100);
        }

        // Create water test modal HTML
        function createWaterTestModal() {
            return `
                <div class="water-test-modal">
                    <div class="test-location-selector">
                        <h6><i class="bi bi-geo-alt-fill me-2"></i>Select Test Location</h6>
                        <div id="locationSelector">
                            <!-- Location options will be populated here -->
                        </div>
                    </div>

                    <div class="water-test-form">
                        <div class="form-section">
                            <h6><i class="bi bi-calendar-event me-2"></i>Test Information</h6>
                            <div class="input-group">
                                <span class="input-group-text">Test Date</span>
                                <input type="datetime-local" id="testDate" class="form-control" value="${new Date().toISOString().slice(0, 16)}">
                            </div>
                            <div class="input-group">
                                <span class="input-group-text">Notes</span>
                                <textarea id="testNotes" class="form-control" rows="3" placeholder="Additional notes about the test..."></textarea>
                            </div>
                        </div>

                        <div class="form-section">
                            <h6><i class="bi bi-droplet-half me-2"></i>Water Quality Parameters</h6>
                            <div class="input-group sensor-reading-input">
                                <span class="input-group-text">pH Level</span>
                                <input type="number" id="phLevel" class="form-control" step="0.1" min="0" max="14" placeholder="7.0">
                                <div class="live-indicator"></div>
                            </div>
                            <div class="input-group sensor-reading-input">
                                <span class="input-group-text">TDS (mg/L)</span>
                                <input type="number" id="tdsLevel" class="form-control" step="0.1" min="0" max="5000" placeholder="300">
                                <div class="live-indicator"></div>
                            </div>
                            <div class="input-group sensor-reading-input">
                                <span class="input-group-text">Turbidity (NTU)</span>
                                <input type="number" id="turbidity" class="form-control" step="0.1" min="0" max="100" placeholder="1.0">
                                <div class="live-indicator"></div>
                            </div>
                            <div class="input-group sensor-reading-input">
                                <span class="input-group-text">Temperature (°C)</span>
                                <input type="number" id="temperature" class="form-control" step="0.1" min="-10" max="50" placeholder="25.0">
                                <div class="live-indicator"></div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }

        // Setup location selector
        function setupLocationSelector() {
            const selector = document.getElementById('locationSelector');
            if (!selector || clientLocations.length === 0) {
                selector.innerHTML = '<p class="text-muted">No client locations available for testing</p>';
                return;
            }

            selector.innerHTML = '';
            clientLocations.forEach(client => {
                const option = document.createElement('div');
                option.className = 'location-option';
                option.innerHTML = `
                    <input type="radio" name="testLocation" value="${client.client_id}" id="location_${client.client_id}">
                    <div class="location-info">
                        <div class="location-name">${client.client_name}</div>
                        <div class="location-address">${client.location_name || client.address || 'No address'}</div>
                        <div class="location-coordinates">${client.lat || 'N/A'}, ${client.lng || 'N/A'}</div>
                        <div class="location-coordinates">Client ID: ${client.client_id}</div>
                    </div>
                `;
                selector.appendChild(option);

                // Add click handler
                option.addEventListener('click', function() {
                    document.querySelectorAll('.location-option').forEach(opt => opt.classList.remove('selected'));
                    this.classList.add('selected');
                    this.querySelector('input[type="radio"]').checked = true;
                });
            });
        }

        // Setup sensor inputs with live indicators
        function setupSensorInputs() {
            // Add live indicator animation to inputs
            document.querySelectorAll('.sensor-reading-input input').forEach(input => {
                input.addEventListener('input', function() {
                    // Simulate live reading indicator
                    const indicator = this.parentElement.querySelector('.live-indicator');
                    if (indicator) {
                        indicator.style.animation = 'none';
                        setTimeout(() => {
                            indicator.style.animation = 'pulse 2s infinite';
                        }, 10);
                    }
                });
            });
        }

        // Validate and submit water test
        function validateAndSubmitWaterTest() {
            const selectedLocation = document.querySelector('input[name="testLocation"]:checked');
            if (!selectedLocation) {
                Swal.showValidationMessage('Please select a test location');
                return false;
            }

            const phLevel = document.getElementById('phLevel').value;
            const tdsLevel = document.getElementById('tdsLevel').value;
            const turbidity = document.getElementById('turbidity').value;
            const temperature = document.getElementById('temperature').value;
            const testDate = document.getElementById('testDate').value;
            const notes = document.getElementById('testNotes').value;

            if (!phLevel || !tdsLevel || !turbidity || !temperature) {
                Swal.showValidationMessage('Please fill in all water quality parameters');
                return false;
            }

            // Get the selected location data
            const locationOption = document.querySelector(`label[for="location_${selectedLocation.value}"]`).closest('.location-option');
            const locationName = locationOption ? locationOption.querySelector('.location-name').textContent : 'Unknown';

            return {
                client_id: parseInt(selectedLocation.value),
                location: locationName,
                tds_value: parseFloat(tdsLevel),
                turbidity_value: parseFloat(turbidity),
                ph_value: parseFloat(phLevel),
                temperature: parseFloat(temperature),
                test_date: testDate,
                remarks: notes
            };
        }

        // Submit water test
        function submitWaterTest(testData) {
            Swal.fire({
                title: 'Submitting Test...',
                text: 'Please wait while we process your water quality test.',
                allowOutsideClick: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            // Use sensor_integration.php for field worker submissions
            fetch('api/sensor_integration.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'submit_field_reading',
                    ...testData
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        title: 'Test Submitted!',
                        html: `
                            <p>Your water quality test has been submitted successfully.</p>
                            <div class="alert alert-${data.data.status === 'Safe' ? 'success' : 'danger'} mt-3">
                                <strong>Water Status:</strong> ${data.data.status}
                            </div>
                        `,
                        icon: 'success',
                        confirmButtonText: 'OK',
                        confirmButtonColor: '#28a745'
                    }).then(() => {
                        // Refresh data
                        loadWaterTests();
                        loadSensorData();
                    });
                } else {
                    Swal.fire("Error", data.error || "Failed to submit water test.", "error");
                }
            })
            .catch(error => {
                console.error('Error submitting water test:', error);
                Swal.fire("Error", "Could not submit water test. Please try again.", "error");
            });
        }

        // Refresh water quality data
        function refreshWaterQualityData() {
            loadWaterTests();
            loadSensorData();
            loadWaterSources();
            
            // Show refresh feedback
            const refreshBtn = document.querySelector('button[onclick="refreshWaterQualityData()"]');
            if (refreshBtn) {
                const originalText = refreshBtn.innerHTML;
                refreshBtn.innerHTML = '<i class="bi bi-arrow-clockwise me-1"></i>Refreshing...';
                refreshBtn.disabled = true;
                
                setTimeout(() => {
                    refreshBtn.innerHTML = originalText;
                    refreshBtn.disabled = false;
                }, 2000);
            }
        }

        // View test details
        function viewTestDetails(testId) {
            const test = waterQualityData.find(t => t.id == testId);
            if (!test) return;

            Swal.fire({
                title: 'Water Test Details',
                html: `
                    <div class="text-start">
                        <div class="row mb-3">
                            <div class="col-6"><strong>Location:</strong></div>
                            <div class="col-6">${test.location_name}</div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-6"><strong>Test Date:</strong></div>
                            <div class="col-6">${new Date(test.test_date).toLocaleString()}</div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-6"><strong>pH Level:</strong></div>
                            <div class="col-6">${test.ph_level}</div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-6"><strong>TDS Level:</strong></div>
                            <div class="col-6">${test.tds_level} mg/L</div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-6"><strong>Turbidity:</strong></div>
                            <div class="col-6">${test.turbidity} NTU</div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-6"><strong>Temperature:</strong></div>
                            <div class="col-6">${test.temperature}°C</div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-6"><strong>Quality Status:</strong></div>
                            <div class="col-6"><span class="water-test-status status-${test.quality_status}">${test.quality_status}</span></div>
                        </div>
                        ${test.notes ? `
                        <div class="row mb-3">
                            <div class="col-12"><strong>Notes:</strong><br>${test.notes}</div>
                        </div>
                        ` : ''}
                    </div>
                `,
                confirmButtonText: 'Close',
                confirmButtonColor: '#007bff'
            });
        }

        // ==================== PREDICTIVE ANALYTICS ====================

        // Update predictions
        function updatePredictions() {
            const horizon = document.getElementById('predictionHorizon').value;
            
            fetch(`api/sensor_integration.php?action=get_predictive_data&horizon_hours=${horizon}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ horizon_hours: parseInt(horizon) })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayPredictions(data.data);
                } else {
                    console.error('Prediction error:', data.error);
                }
            })
            .catch(error => {
                console.error('Prediction error:', error);
            });
        }

        // Display prediction results
        function displayPredictions(data) {
            const container = document.getElementById('predictionResults');
            const predictions = data.predictions;
            
            container.innerHTML = `
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <h6 class="card-title">
                                <i class="bi bi-droplet me-2"></i>TDS Predictions
                            </h6>
                            <div class="row">
                                <div class="col-6">
                                    <div class="text-center">
                                        <h6>Current</h6>
                                        <div class="h4 text-primary">${predictions.tds.current.toFixed(1)}</div>
                                        <small class="text-muted">ppm</small>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="text-center">
                                        <h6>Predicted</h6>
                                        <div class="h4 text-success">${predictions.tds.predicted.toFixed(1)}</div>
                                        <small class="text-muted">ppm</small>
                                        <div class="trend-indicator">
                                            ${predictions.tds.trend === 'increasing' ? '↗️' : predictions.tds.trend === 'decreasing' ? '↘️' : '→'}
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-2">
                                <small class="text-muted">
                                    Confidence: ${predictions.tds.confidence_lower.toFixed(1)} - ${predictions.tds.confidence_upper.toFixed(1)} ppm
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <h6 class="card-title">
                                <i class="bi bi-eye me-2"></i>Turbidity Predictions
                            </h6>
                            <div class="row">
                                <div class="col-6">
                                    <div class="text-center">
                                        <h6>Current</h6>
                                        <div class="h4 text-primary">${predictions.turbidity.current.toFixed(1)}</div>
                                        <small class="text-muted">NTU</small>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="text-center">
                                        <h6>Predicted</h6>
                                        <div class="h4 text-success">${predictions.turbidity.predicted.toFixed(1)}</div>
                                        <small class="text-muted">NTU</small>
                                        <div class="trend-indicator">
                                            ${predictions.turbidity.trend === 'increasing' ? '↗️' : predictions.turbidity.trend === 'decreasing' ? '↘️' : '→'}
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-2">
                                <small class="text-muted">
                                    Confidence: ${predictions.turbidity.confidence_lower.toFixed(1)} - ${predictions.turbidity.confidence_upper.toFixed(1)} NTU
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12 mt-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <h6 class="card-title">
                                <i class="bi bi-shield-check me-2"></i>Quality Assessment
                            </h6>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="text-center">
                                        <h6>Predicted Quality</h6>
                                        <span class="badge bg-${getQualityBadgeColor(predictions.quality_risk.predicted_quality)} fs-6">
                                            ${predictions.quality_risk.predicted_quality}
                                        </span>
                                        <div class="mt-2">
                                            <small class="text-muted">
                                                Confidence: ${(predictions.quality_risk.confidence * 100).toFixed(1)}%
                                            </small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="text-center">
                                        <h6>Risk Score</h6>
                                        <div class="h4 text-${predictions.quality_risk.risk_score > 70 ? 'danger' : predictions.quality_risk.risk_score > 30 ? 'warning' : 'success'}">
                                            ${predictions.quality_risk.risk_score.toFixed(1)}%
                                        </div>
                                        <small class="text-muted">Contamination Risk</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="text-center">
                                        <h6>Horizon</h6>
                                        <div class="h4 text-info">${predictions.tds.horizon_hours}h</div>
                                        <small class="text-muted">Prediction Ahead</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            // Display alerts if any
            if (data.alerts && data.alerts.length > 0) {
                displayAlerts(data.alerts);
            }
        }

        // Get quality badge color
        function getQualityBadgeColor(quality) {
            switch (quality.toLowerCase()) {
                case 'excellent': return 'success';
                case 'good': return 'primary';
                case 'fair': return 'warning';
                case 'poor': return 'danger';
                case 'unsafe': return 'danger';
                default: return 'secondary';
            }
        }

        // Display alerts
        function displayAlerts(alerts) {
            const container = document.getElementById('predictionResults');
            let alertsHtml = '<div class="col-12 mt-3">';
            
            alerts.forEach(alert => {
                const alertClass = alert.type === 'critical' ? 'danger' : 'warning';
                alertsHtml += `
                    <div class="alert alert-${alertClass} alert-dismissible fade show">
                        <i class="bi bi-exclamation-triangle me-2"></i>
                        <strong>${alert.type.toUpperCase()}:</strong> ${alert.message}
                    </div>
                `;
            });
            
            alertsHtml += '</div>';
            container.innerHTML += alertsHtml;
        }

        // Set auto refresh for predictions
        function setAutoRefresh() {
            if (predictionAutoRefresh) {
                clearInterval(predictionAutoRefresh);
            }
            
            const interval = parseInt(document.getElementById('autoRefreshInterval').value);
            if (interval > 0) {
                predictionAutoRefresh = setInterval(updatePredictions, interval);
            }
        }

        // Show prediction details modal
        function showPredictionDetails() {
            Swal.fire({
                title: 'AI Prediction Details',
                html: `
                    <div class="text-start">
                        <h6>Model Information</h6>
                        <ul>
                            <li><strong>Algorithm:</strong> Random Forest Regression</li>
                            <li><strong>Features:</strong> Historical sensor data, time patterns, rolling averages</li>
                            <li><strong>Accuracy:</strong> 85-92% (R² Score)</li>
                            <li><strong>Training Data:</strong> 500+ sensor readings</li>
                        </ul>
                        <h6 class="mt-3">Quality Standards</h6>
                        <ul>
                            <li><strong>TDS:</strong> < 600 ppm (Good), < 900 ppm (Fair), > 900 ppm (Poor)</li>
                            <li><strong>Turbidity:</strong> < 1 NTU (Good), < 5 NTU (Fair), > 5 NTU (Poor)</li>
                            <li><strong>pH:</strong> 6.5 - 8.5 (Optimal)</li>
                        </ul>
                    </div>
                `,
                width: '600px',
                confirmButtonText: 'Close'
            });
        }

        // Initialize water quality when page loads
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize water quality after a short delay to ensure DOM is ready
            setTimeout(initWaterQuality, 1000);
        });
    </script>
    
    <!-- Prevent Browser Warning Script -->
    <script>
    // Prevent form resubmission warning
    if (window.history.replaceState) {
        window.history.replaceState(null, null, window.location.href);
    }
    
    // Handle page show event (when navigating back from cache)
    window.addEventListener('pageshow', function(event) {
        if (event.persisted) {
            window.location.reload();
        }
    });
    
    // Prevent back button issues on form submission pages
    window.addEventListener('load', function() {
        if (typeof window.history.pushState === 'function') {
            window.history.pushState('forward', null, window.location.href);
        }
    });
    
    // Handle back button navigation
    window.addEventListener('popstate', function(event) {
        if (event.state === 'forward') {
            window.location.href = window.location.href;
        }
    });
    </script>
</body>

</html>