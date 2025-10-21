<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in and is admin
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    echo json_encode([
        'success' => false,
        'error' => 'Unauthorized access. Admin privileges required.'
    ]);
    exit();
}

include '../db.php';

// Get the action parameter
$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'get_surveys':
        getSurveys($conn);
        break;
    case 'add_survey':
        addSurvey($conn);
        break;
    case 'update_survey':
        updateSurvey($conn);
        break;
    case 'delete_survey':
        deleteSurvey($conn);
        break;
    case 'get_statistics':
        getStatistics($conn);
        break;
    case 'export_data':
        exportData($conn);
        break;
    default:
        echo json_encode([
            'success' => false,
            'error' => 'Invalid action specified'
        ]);
        break;
}

$conn->close();

// Function to get all surveys for a marker
function getSurveys($conn) {
    $marker_id = $_GET['marker_id'] ?? 0;
    
    if ($marker_id <= 0) {
        echo json_encode([
            'success' => false,
            'error' => 'Invalid marker ID'
        ]);
        return;
    }
    
    $stmt = $conn->prepare("SELECT water_supply_survey, address, status, assigned_worker FROM markers WHERE id = ?");
    $stmt->bind_param("i", $marker_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $surveys = [];
        if (!empty($row['water_supply_survey'])) {
            $surveys = json_decode($row['water_supply_survey'], true);
            if (!is_array($surveys)) {
                $surveys = [];
            }
        }
        
        echo json_encode([
            'success' => true,
            'surveys' => $surveys,
            'location' => $row['address'],
            'status' => $row['status'],
            'assigned_worker' => $row['assigned_worker'],
            'total_count' => count($surveys)
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'error' => 'Marker not found'
        ]);
    }
    
    $stmt->close();
}

// Function to add a new survey
function addSurvey($conn) {
    $marker_id = $_POST['marker_id'] ?? 0;
    $survey_data = $_POST['survey_data'] ?? '';
    
    if ($marker_id <= 0) {
        echo json_encode([
            'success' => false,
            'error' => 'Invalid marker ID'
        ]);
        return;
    }
    
    if (empty($survey_data)) {
        echo json_encode([
            'success' => false,
            'error' => 'Survey data is required'
        ]);
        return;
    }
    
    // Decode the survey data
    $new_survey = json_decode($survey_data, true);
    if (!$new_survey) {
        echo json_encode([
            'success' => false,
            'error' => 'Invalid survey data format'
        ]);
        return;
    }
    
    // Get existing surveys
    $stmt = $conn->prepare("SELECT water_supply_survey FROM markers WHERE id = ?");
    $stmt->bind_param("i", $marker_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $surveys = [];
    if ($row = $result->fetch_assoc()) {
        if (!empty($row['water_supply_survey'])) {
            $surveys = json_decode($row['water_supply_survey'], true);
            if (!is_array($surveys)) {
                $surveys = [];
            }
        }
    }
    $stmt->close();
    
    // Add timestamp to new survey
    $new_survey['created_at'] = date('Y-m-d H:i:s');
    $new_survey['created_by'] = $_SESSION['username'];
    $new_survey['created_by_role'] = 'admin';
    
    // Add new survey to array
    $surveys[] = $new_survey;
    
    // Update database
    $surveys_json = json_encode($surveys);
    $stmt = $conn->prepare("UPDATE markers SET water_supply_survey = ? WHERE id = ?");
    $stmt->bind_param("si", $surveys_json, $marker_id);
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Survey added successfully',
            'surveys' => $surveys,
            'total_count' => count($surveys)
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'error' => 'Failed to save survey: ' . $stmt->error
        ]);
    }
    
    $stmt->close();
}

// Function to update an existing survey
function updateSurvey($conn) {
    $marker_id = $_POST['marker_id'] ?? 0;
    $survey_index = $_POST['survey_index'] ?? -1;
    $survey_data = $_POST['survey_data'] ?? '';
    
    if ($marker_id <= 0) {
        echo json_encode([
            'success' => false,
            'error' => 'Invalid marker ID'
        ]);
        return;
    }
    
    if ($survey_index < 0) {
        echo json_encode([
            'success' => false,
            'error' => 'Invalid survey index'
        ]);
        return;
    }
    
    if (empty($survey_data)) {
        echo json_encode([
            'success' => false,
            'error' => 'Survey data is required'
        ]);
        return;
    }
    
    // Decode the survey data
    $updated_survey = json_decode($survey_data, true);
    if (!$updated_survey) {
        echo json_encode([
            'success' => false,
            'error' => 'Invalid survey data format'
        ]);
        return;
    }
    
    // Get existing surveys
    $stmt = $conn->prepare("SELECT water_supply_survey FROM markers WHERE id = ?");
    $stmt->bind_param("i", $marker_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $surveys = json_decode($row['water_supply_survey'], true);
        if (!is_array($surveys) || !isset($surveys[$survey_index])) {
            echo json_encode([
                'success' => false,
                'error' => 'Survey not found at specified index'
            ]);
            $stmt->close();
            return;
        }
        
        // Preserve original creation data
        $updated_survey['created_at'] = $surveys[$survey_index]['created_at'] ?? date('Y-m-d H:i:s');
        $updated_survey['created_by'] = $surveys[$survey_index]['created_by'] ?? 'unknown';
        $updated_survey['created_by_role'] = $surveys[$survey_index]['created_by_role'] ?? 'unknown';
        
        // Add update metadata
        $updated_survey['updated_at'] = date('Y-m-d H:i:s');
        $updated_survey['updated_by'] = $_SESSION['username'];
        $updated_survey['updated_by_role'] = 'admin';
        
        // Update the survey
        $surveys[$survey_index] = $updated_survey;
        
        // Save to database
        $surveys_json = json_encode($surveys);
        $stmt = $conn->prepare("UPDATE markers SET water_supply_survey = ? WHERE id = ?");
        $stmt->bind_param("si", $surveys_json, $marker_id);
        
        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'message' => 'Survey updated successfully',
                'surveys' => $surveys,
                'total_count' => count($surveys)
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'error' => 'Failed to update survey: ' . $stmt->error
            ]);
        }
        
        $stmt->close();
    } else {
        echo json_encode([
            'success' => false,
            'error' => 'Marker not found'
        ]);
    }
}

// Function to delete a survey
function deleteSurvey($conn) {
    $marker_id = $_POST['marker_id'] ?? 0;
    $survey_index = $_POST['survey_index'] ?? -1;
    
    
    if ($marker_id <= 0) {
        echo json_encode([
            'success' => false,
            'error' => 'Invalid marker ID'
        ]);
        return;
    }
    
    if ($survey_index < 0) {
        echo json_encode([
            'success' => false,
            'error' => 'Invalid survey index'
        ]);
        return;
    }
    
    // Get existing surveys
    $stmt = $conn->prepare("SELECT water_supply_survey FROM markers WHERE id = ?");
    $stmt->bind_param("i", $marker_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $surveys = json_decode($row['water_supply_survey'], true);
        
        if (!is_array($surveys)) {
            echo json_encode([
                'success' => false,
                'error' => 'Survey data is not in expected format'
            ]);
            $stmt->close();
            return;
        }
        
        if (!isset($surveys[$survey_index])) {
            echo json_encode([
                'success' => false,
                'error' => 'Survey not found at specified index'
            ]);
            $stmt->close();
            return;
        }
        
        // Remove the survey
        array_splice($surveys, $survey_index, 1);
        
        // Save to database
        $surveys_json = json_encode($surveys);
        $stmt2 = $conn->prepare("UPDATE markers SET water_supply_survey = ? WHERE id = ?");
        
        if (!$stmt2) {
            echo json_encode([
                'success' => false,
                'error' => 'Database error: Failed to prepare UPDATE statement'
            ]);
            $stmt->close();
            return;
        }
        
        $stmt2->bind_param("si", $surveys_json, $marker_id);
        
        if ($stmt2->execute()) {
            echo json_encode([
                'success' => true,
                'message' => 'Survey deleted successfully',
                'surveys' => $surveys,
                'total_count' => count($surveys)
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'error' => 'Failed to delete survey: ' . $stmt2->error
            ]);
        }
        
        $stmt->close();
        $stmt2->close();
    } else {
        echo json_encode([
            'success' => false,
            'error' => 'Marker not found'
        ]);
    }
}

// Function to get survey statistics
function getStatistics($conn) {
    $marker_id = $_GET['marker_id'] ?? 0;
    
    if ($marker_id <= 0) {
        echo json_encode([
            'success' => false,
            'error' => 'Invalid marker ID'
        ]);
        return;
    }
    
    $stmt = $conn->prepare("SELECT water_supply_survey FROM markers WHERE id = ?");
    $stmt->bind_param("i", $marker_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $surveys = [];
        if (!empty($row['water_supply_survey'])) {
            $surveys = json_decode($row['water_supply_survey'], true);
            if (!is_array($surveys)) {
                $surveys = [];
            }
        }
        
        $total = count($surveys);
        $completed = 0;
        $pending = 0;
        $lastDate = 'N/A';
        
        foreach ($surveys as $survey) {
            if (!empty($survey['validation_date']) || !empty($survey['test_date'])) {
                $completed++;
            } else {
                $pending++;
            }
        }
        
        // Find the most recent date
        $dates = [];
        foreach ($surveys as $survey) {
            if (!empty($survey['validation_date'])) {
                $dates[] = $survey['validation_date'];
            }
            if (!empty($survey['test_date'])) {
                $dates[] = $survey['test_date'];
            }
        }
        
        if (!empty($dates)) {
            rsort($dates);
            $lastDate = $dates[0];
        }
        
        echo json_encode([
            'success' => true,
            'statistics' => [
                'total' => $total,
                'completed' => $completed,
                'pending' => $pending,
                'last_survey_date' => $lastDate
            ]
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'error' => 'Marker not found'
        ]);
    }
    
    $stmt->close();
}

// Function to export data (returns JSON for client-side CSV generation)
function exportData($conn) {
    $marker_id = $_GET['marker_id'] ?? 0;
    
    if ($marker_id <= 0) {
        echo json_encode([
            'success' => false,
            'error' => 'Invalid marker ID'
        ]);
        return;
    }
    
    $stmt = $conn->prepare("SELECT m.*, u.username as field_worker_name, u.name as field_worker_fullname 
                           FROM markers m 
                           LEFT JOIN users u ON m.assigned_worker = u.id 
                           WHERE m.id = ?");
    $stmt->bind_param("i", $marker_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $surveys = [];
        if (!empty($row['water_supply_survey'])) {
            $surveys = json_decode($row['water_supply_survey'], true);
            if (!is_array($surveys)) {
                $surveys = [];
            }
        }
        
        echo json_encode([
            'success' => true,
            'surveys' => $surveys,
            'location' => $row['address'],
            'status' => $row['status'],
            'field_worker' => $row['field_worker_name'],
            'field_worker_fullname' => $row['field_worker_fullname']
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'error' => 'Marker not found'
        ]);
    }
    
    $stmt->close();
}
?>

