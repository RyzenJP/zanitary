<?php
session_start();
include 'db.php';

echo "<h1>🔍 Check BHW Users</h1>";

// Check database connection
if ($conn->connect_error) {
    echo "<p style='color: red;'>❌ Database connection failed: " . $conn->connect_error . "</p>";
    exit;
} else {
    echo "<p style='color: green;'>✅ Database connection successful</p>";
}

// Check all users
echo "<h2>All Users in Database:</h2>";
$query = "SELECT id, username, email, role, is_active, created_at FROM users ORDER BY created_at DESC";
$result = $conn->query($query);

if ($result && $result->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background: #f0f0f0;'>";
    echo "<th>ID</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Created</th><th>Action</th>";
    echo "</tr>";
    
    while ($row = $result->fetch_assoc()) {
        $role = $row['role'];
        $roleDisplay = $role;
        
        // Determine display name
        switch ($role) {
            case 'admin': $roleDisplay = 'Admin'; break;
            case 'field_worker': $roleDisplay = 'Field Worker'; break;
            case 'client': $roleDisplay = 'Client'; break;
            case 'bhw': $roleDisplay = 'BHW Client'; break;
            default: $roleDisplay = $role ?: 'BLANK'; break;
        }
        
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . htmlspecialchars($row['username']) . "</td>";
        echo "<td>" . htmlspecialchars($row['email']) . "</td>";
        echo "<td style='color: " . ($role ? 'black' : 'red') . ";'>" . $roleDisplay . "</td>";
        echo "<td>" . ($row['is_active'] ? 'Active' : 'Inactive') . "</td>";
        echo "<td>" . $row['created_at'] . "</td>";
        echo "<td>";
        if (!$role || $role === '') {
            echo "<button onclick='fixRole(" . $row['id'] . ")'>Fix Role</button>";
        } else {
            echo "-";
        }
        echo "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: orange;'>⚠️ No users found</p>";
}

// Fix role function
if (isset($_POST['fix_role'])) {
    $user_id = $_POST['user_id'];
    $new_role = $_POST['new_role'];
    
    $stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
    $stmt->bind_param("si", $new_role, $user_id);
    
    if ($stmt->execute()) {
        echo "<p style='color: green;'>✅ Role updated successfully!</p>";
    } else {
        echo "<p style='color: red;'>❌ Error updating role: " . $stmt->error . "</p>";
    }
    
    $stmt->close();
}

echo "<h2>🚀 Quick Actions</h2>";
echo "<p>";
echo "<a href='dashboard.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>🏠 Dashboard</a>";
echo "<a href='index.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>🔑 Login</a>";
echo "<a href='test_bhw_login_simple.php' style='background: #ffc107; color: black; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🧪 Test BHW</a>";
echo "</p>";

echo "<script>
function fixRole(userId) {
    const newRole = prompt('Enter new role (admin, field_worker, client, bhw):', 'bhw');
    if (newRole) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type='hidden' name='fix_role' value='1'>
            <input type='hidden' name='user_id' value='\${userId}'>
            <input type='hidden' name='new_role' value='\${newRole}'>
        `;
        document.body.appendChild(form);
        form.submit();
    }
}
</script>";

$conn->close();
?>
