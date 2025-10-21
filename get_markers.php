<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['username'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

include('db.php');

$role = $_SESSION['role'];
$username = $_SESSION['username'];
$user_id = $_SESSION['user_id'] ?? null;

// Define the list of barangays to ensure the scope is limited to Bago City
$bagoCityBarangays = [
    "Poblacion",
    "Abuanan",
    "Alianza",
    "Antipuluan",
    "Balingasag",
    "Bagroy",
    "Binubuhan",
    "Busay",
    "Calumangan",
    "Caridad",
    "Dulao",
    "Ilijan",
    "Lag-asan",
    "Ma-ao",
    "Malingin",
    "Napoles",
    "Pacol",
    "Sagasa",
    "Tabunan",
    "Taloc"
];

try {
    // Build query based on user role
    if ($role === 'admin' || $role === 'superadmin') {
        // Admins can see all markers
        $query = "SELECT 
            m.id, 
            m.lat, 
            m.lng, 
            m.address,
            m.status,
            m.field_worker_id,
            m.scheduled_date,
            m.remarks,
            m.created_at,
            u.username as field_worker_username,
            u.full_name as field_worker_name,
            u.email as field_worker_email,
            COALESCE(ws.survey_count, 0) as survey_count
        FROM markers m 
        LEFT JOIN users u ON m.field_worker_id = u.id 
        LEFT JOIN (
            SELECT marker_id, COUNT(*) as survey_count 
            FROM water_surveys 
            GROUP BY marker_id
        ) ws ON m.id = ws.marker_id
        WHERE m.status IS NOT NULL 
        AND m.address IN (" . implode(',', array_fill(0, count($bagoCityBarangays), '?')) . ")
        ORDER BY m.created_at DESC";
        
        $stmt = $conn->prepare($query);
        $types = str_repeat('s', count($bagoCityBarangays));
        $stmt->bind_param($types, ...$bagoCityBarangays);
    } else {
        // Field workers can only see their assigned markers
        $query = "SELECT 
            m.id, 
            m.lat, 
            m.lng, 
            m.address,
            m.status,
            m.field_worker_id,
            m.scheduled_date,
            m.remarks,
            m.created_at,
            u.username as field_worker_username,
            u.full_name as field_worker_name,
            u.email as field_worker_email,
            COALESCE(ws.survey_count, 0) as survey_count
        FROM markers m 
        LEFT JOIN users u ON m.field_worker_id = u.id 
        LEFT JOIN (
            SELECT marker_id, COUNT(*) as survey_count 
            FROM water_surveys 
            GROUP BY marker_id
        ) ws ON m.id = ws.marker_id
        WHERE m.status IS NOT NULL 
        AND m.field_worker_id = ?
        AND m.address IN (" . implode(',', array_fill(0, count($bagoCityBarangays), '?')) . ")
        ORDER BY m.created_at DESC";
        
        $stmt = $conn->prepare($query);
        $types = 'i' . str_repeat('s', count($bagoCityBarangays));
        $stmt->bind_param($types, $user_id, ...$bagoCityBarangays);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $markers = [];
    while ($row = $result->fetch_assoc()) {
        // Ensure all required fields have proper values
        $markers[] = [
            'id' => $row['id'],
            'lat' => floatval($row['lat']),
            'lng' => floatval($row['lng']),
            'address' => $row['address'] ?: 'Location not specified',
            'status' => $row['status'] ?: 'pending',
            'field_worker_id' => $row['field_worker_id'],
            'scheduled_date' => $row['scheduled_date'] ?: null,
            'remarks' => $row['remarks'] ?: 'No remarks',
            'created_at' => $row['created_at'],
            'field_worker_username' => $row['field_worker_username'] ?: 'Unassigned',
            'field_worker_name' => $row['field_worker_name'] ?: 'Unassigned',
            'field_worker_email' => $row['field_worker_email'] ?: '',
            'survey_count' => intval($row['survey_count'])
        ];
    }
    
    $stmt->close();
    
    echo json_encode([
        'success' => true,
        'markers' => $markers,
        'user_role' => $role,
        'total_count' => count($markers)
    ], JSON_NUMERIC_CHECK);
    
} catch (Exception $e) {
    error_log("Error fetching markers: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}

$conn->close();
exit();
?>```

### 3. `get_marker_coordinates.php` (New File)

Create this new file to serve as a dedicated endpoint for fetching marker coordinates.

```php
<?php
header('Content-Type: application/json');
require_once 'db.php'; // Database connection

// Default response
$response = ['success' => false, 'message' => 'Marker ID not provided.'];

if (isset($_GET['id']) && !empty($_GET['id'])) {
    $marker_id = intval($_GET['id']);

    $stmt = $conn->prepare("SELECT lat, lng FROM markers WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $marker_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $marker = $result->fetch_assoc();
            $response = [
                'success' => true,
                'lat' => $marker['lat'],
                'lng' => $marker['lng']
            ];
        } else {
            $response = ['success' => false, 'message' => 'Marker not found.'];
        }
        $stmt->close();
    } else {
        $response = ['success' => false, 'message' => 'Database query failed.'];
    }
}

$conn->close();
echo json_encode($response);
exit();
?>