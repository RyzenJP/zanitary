<?php
session_start();
include 'db.php';

echo "<h1>🔧 Debug BHW User Creation</h1>";

// Check database connection
if ($conn->connect_error) {
    echo "<p style='color: red;'>❌ Database connection failed: " . $conn->connect_error . "</p>";
    exit;
} else {
    echo "<p style='color: green;'>✅ Database connection successful</p>";
}

// Test BHW user creation
if (isset($_POST['create_test_bhw'])) {
    $username = 'testbhw_' . time();
    $email = 'testbhw_' . time() . '@example.com';
    $password = 'test123';
    $role = 'bhw';
    
    echo "<h2>Creating Test BHW User:</h2>";
    echo "<p><strong>Username:</strong> $username</p>";
    echo "<p><strong>Email:</strong> $email</p>";
    echo "<p><strong>Role:</strong> $role</p>";
    
    // Hash password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    // Insert new user
    $stmt = $conn->prepare("INSERT INTO users (username, email, password, role, is_active, created_at) VALUES (?, ?, ?, ?, 1, NOW())");
    if ($stmt) {
        $stmt->bind_param("ssss", $username, $email, $hashed_password, $role);
        
        if ($stmt->execute()) {
            $user_id = $conn->insert_id;
            echo "<p style='color: green;'>✅ Test BHW user created successfully!</p>";
            echo "<p><strong>User ID:</strong> $user_id</p>";
            
            // Verify the user was created correctly
            $verify_stmt = $conn->prepare("SELECT id, username, email, role, is_active FROM users WHERE id = ?");
            $verify_stmt->bind_param("i", $user_id);
            $verify_stmt->execute();
            $result = $verify_stmt->get_result();
            
            if ($result->num_rows > 0) {
                $user = $result->fetch_assoc();
                echo "<h3>Verification:</h3>";
                echo "<p><strong>ID:</strong> " . $user['id'] . "</p>";
                echo "<p><strong>Username:</strong> " . $user['username'] . "</p>";
                echo "<p><strong>Email:</strong> " . $user['email'] . "</p>";
                echo "<p><strong>Role:</strong> <span style='color: " . ($user['role'] ? 'green' : 'red') . ";'>" . ($user['role'] ?: 'BLANK') . "</span></p>";
                echo "<p><strong>Active:</strong> " . ($user['is_active'] ? 'Yes' : 'No') . "</p>";
            }
            
            $verify_stmt->close();
        } else {
            echo "<p style='color: red;'>❌ Error creating user: " . $stmt->error . "</p>";
        }
        $stmt->close();
    } else {
        echo "<p style='color: red;'>❌ Error preparing statement: " . $conn->error . "</p>";
    }
}

// Show current BHW users
echo "<h2>Current BHW Users:</h2>";
$query = "SELECT id, username, email, role, is_active, created_at FROM users WHERE role = 'bhw' ORDER BY created_at DESC";
$result = $conn->query($query);

if ($result && $result->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background: #f0f0f0;'>";
    echo "<th>ID</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Created</th>";
    echo "</tr>";
    
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . htmlspecialchars($row['username']) . "</td>";
        echo "<td>" . htmlspecialchars($row['email']) . "</td>";
        echo "<td style='color: " . ($row['role'] ? 'green' : 'red') . ";'>" . ($row['role'] ?: 'BLANK') . "</td>";
        echo "<td>" . ($row['is_active'] ? 'Active' : 'Inactive') . "</td>";
        echo "<td>" . $row['created_at'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: orange;'>⚠️ No BHW users found</p>";
}

// Show all users with blank roles
echo "<h2>Users with Blank Roles:</h2>";
$query = "SELECT id, username, email, role, is_active, created_at FROM users WHERE role IS NULL OR role = '' ORDER BY created_at DESC";
$result = $conn->query($query);

if ($result && $result->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background: #f0f0f0;'>";
    echo "<th>ID</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Created</th><th>Action</th>";
    echo "</tr>";
    
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . htmlspecialchars($row['username']) . "</td>";
        echo "<td>" . htmlspecialchars($row['email']) . "</td>";
        echo "<td style='color: red;'>BLANK</td>";
        echo "<td>" . ($row['is_active'] ? 'Active' : 'Inactive') . "</td>";
        echo "<td>" . $row['created_at'] . "</td>";
        echo "<td><button onclick='fixRole(" . $row['id'] . ")'>Fix as BHW</button></td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: green;'>✅ No users with blank roles found</p>";
}

// Fix blank roles
if (isset($_POST['fix_blank_role'])) {
    $user_id = $_POST['user_id'];
    
    $stmt = $conn->prepare("UPDATE users SET role = 'bhw' WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    
    if ($stmt->execute()) {
        echo "<p style='color: green;'>✅ Role fixed successfully!</p>";
    } else {
        echo "<p style='color: red;'>❌ Error fixing role: " . $stmt->error . "</p>";
    }
    
    $stmt->close();
}

echo "<h2>Test BHW Creation:</h2>";
echo "<form method='POST'>";
echo "<button type='submit' name='create_test_bhw' style='background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 5px;'>Create Test BHW User</button>";
echo "</form>";

echo "<h2>🚀 Quick Actions</h2>";
echo "<p>";
echo "<a href='dashboard.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>🏠 Dashboard</a>";
echo "<a href='index.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>🔑 Login</a>";
echo "<a href='check_bhw_users.php' style='background: #ffc107; color: black; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🔍 Check Users</a>";
echo "</p>";

echo "<script>
function fixRole(userId) {
    if (confirm('Fix this user\'s role as BHW?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type='hidden' name='fix_blank_role' value='1'>
            <input type='hidden' name='user_id' value='${userId}'>
        `;
        document.body.appendChild(form);
        form.submit();
    }
}
</script>";

$conn->close();
?>
