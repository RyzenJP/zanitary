<?php
include('db.php');

echo "<h2>User Database Test</h2>";

// First, let's see what's in the database
echo "<h3>Current Users in Database:</h3>";
$query = "SELECT * FROM users ORDER BY id";
$result = $conn->query($query);

if ($result) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th><th>Active</th><th>Created</th></tr>";
    
    while ($row = $result->fetch_assoc()) {
        $role = $row['role'];
        $roleDisplay = $role ? $role : '<span style="color: red;">BLANK</span>';
        
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['username']}</td>";
        echo "<td>{$row['email']}</td>";
        echo "<td>{$roleDisplay}</td>";
        echo "<td>" . ($row['is_active'] ? 'Yes' : 'No') . "</td>";
        echo "<td>{$row['created_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "Error: " . $conn->error;
}

// Now let's test the AJAX endpoint directly
echo "<h3>Testing AJAX Endpoint:</h3>";

// Simulate the AJAX request
$ajax_query = "SELECT id, username, email, role, is_active, created_at FROM users ORDER BY created_at DESC";
$ajax_result = $conn->query($ajax_query);

if ($ajax_result) {
    $users = [];
    while ($row = $ajax_result->fetch_assoc()) {
        $users[] = [
            'id' => $row['id'],
            'username' => htmlspecialchars($row['username']),
            'email' => htmlspecialchars($row['email']),
            'role' => $row['role'],
            'is_active' => $row['is_active'],
            'created_at' => $row['created_at']
        ];
    }
    
    echo "<p>AJAX would return " . count($users) . " users</p>";
    
    // Show what the AJAX would return
    echo "<h4>AJAX Response Data:</h4>";
    echo "<pre>";
    print_r($users);
    echo "</pre>";
    
    // Check for blank roles
    $blankCount = 0;
    foreach ($users as $user) {
        if (empty($user['role'])) {
            $blankCount++;
        }
    }
    
    if ($blankCount > 0) {
        echo "<h4 style='color: red;'>Found {$blankCount} users with blank roles!</h4>";
        
        // Fix blank roles
        echo "<h4>Fixing blank roles...</h4>";
        $fix_query = "UPDATE users SET role = 'client' WHERE role IS NULL OR role = ''";
        if ($conn->query($fix_query)) {
            echo "<p style='color: green;'>Fixed blank roles!</p>";
        } else {
            echo "<p style='color: red;'>Error fixing roles: " . $conn->error . "</p>";
        }
    } else {
        echo "<h4 style='color: green;'>No blank roles found!</h4>";
    }
    
} else {
    echo "Error testing AJAX: " . $conn->error;
}

// Test the role functions
echo "<h3>Testing Role Functions:</h3>";

function getRoleDisplayName($role) {
    if (!$role || $role === '' || $role === null) {
        return 'No Role';
    }
    switch ($role) {
        case 'admin': return 'Admin';
        case 'field_worker': return 'Field Worker';
        case 'client': return 'Client';
        case 'bhw': return 'BHW Client';
        default: return $role;
    }
}

function getRoleBadgeColor($role) {
    if (!$role || $role === '' || $role === null) {
        return 'danger';
    }
    switch ($role) {
        case 'admin': return 'danger';
        case 'field_worker': return 'primary';
        case 'client': return 'success';
        case 'bhw': return 'warning';
        default: return 'secondary';
    }
}

// Test with sample data
$test_roles = ['admin', 'field_worker', 'client', 'bhw', '', null];
echo "<table border='1' style='border-collapse: collapse;'>";
echo "<tr><th>Role</th><th>Display Name</th><th>Badge Color</th></tr>";

foreach ($test_roles as $role) {
    $display = getRoleDisplayName($role);
    $color = getRoleBadgeColor($role);
    echo "<tr>";
    echo "<td>" . ($role ? $role : 'BLANK') . "</td>";
    echo "<td>{$display}</td>";
    echo "<td>{$color}</td>";
    echo "</tr>";
}
echo "</table>";

$conn->close();
?>
