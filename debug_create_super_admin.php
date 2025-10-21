<?php
/**
 * Debug Create Super Admin
 * This script helps debug issues with super admin creation
 */

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Debug: Super Admin Creation</h2>";

try {
    // Test database connection
    echo "<p><strong>Step 1: Testing database connection...</strong></p>";
    
    if (file_exists('db.php')) {
        include 'db.php';
        echo "<p style='color: green;'>✅ db.php file found and included</p>";
        
        if (isset($conn)) {
            echo "<p style='color: green;'>✅ Database connection variable exists</p>";
            
            if ($conn && !$conn->connect_error) {
                echo "<p style='color: green;'>✅ Database connection successful</p>";
            } else {
                echo "<p style='color: red;'>❌ Database connection failed: " . ($conn->connect_error ?? 'Unknown error') . "</p>";
                exit();
            }
        } else {
            echo "<p style='color: red;'>❌ Database connection variable not set</p>";
            exit();
        }
    } else {
        echo "<p style='color: red;'>❌ db.php file not found</p>";
        exit();
    }
    
    // Test users table structure
    echo "<p><strong>Step 2: Checking users table structure...</strong></p>";
    
    $describe = "DESCRIBE users";
    $result = $conn->query($describe);
    
    if ($result && $result->num_rows > 0) {
        echo "<p style='color: green;'>✅ Users table exists</p>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        while ($row = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['Field']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Type']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Null']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Key']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Default']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Extra']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: red;'>❌ Users table does not exist or cannot be accessed</p>";
        exit();
    }
    
    // Test role enum
    echo "<p><strong>Step 3: Checking role enum...</strong></p>";
    
    $check_role = "SHOW COLUMNS FROM users LIKE 'role'";
    $result = $conn->query($check_role);
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        echo "<p><strong>Current role enum:</strong> " . $row['Type'] . "</p>";
        
        // Parse enum values
        preg_match_all("/'([^']+)'/", $row['Type'], $matches);
        if (!empty($matches[1])) {
            echo "<p><strong>Available roles:</strong></p>";
            echo "<ul>";
            foreach ($matches[1] as $role) {
                echo "<li>" . htmlspecialchars($role) . "</li>";
            }
            echo "</ul>";
        }
    } else {
        echo "<p style='color: red;'>❌ Role column not found</p>";
        exit();
    }
    
    // Test form submission
    echo "<p><strong>Step 4: Testing form submission...</strong></p>";
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        echo "<p style='color: blue;'>📝 Form submitted</p>";
        
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $name = trim($_POST['name'] ?? '');
        
        echo "<p><strong>Form data received:</strong></p>";
        echo "<ul>";
        echo "<li>Username: " . htmlspecialchars($username) . "</li>";
        echo "<li>Email: " . htmlspecialchars($email) . "</li>";
        echo "<li>Password: " . (empty($password) ? 'Empty' : 'Provided') . "</li>";
        echo "<li>Name: " . htmlspecialchars($name) . "</li>";
        echo "</ul>";
        
        // Validation
        $errors = [];
        
        if (empty($username)) {
            $errors[] = "Username is required";
        } elseif (strlen($username) < 3) {
            $errors[] = "Username must be at least 3 characters";
        }
        
        if (empty($email)) {
            $errors[] = "Email is required";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Invalid email format";
        }
        
        if (empty($password)) {
            $errors[] = "Password is required";
        } elseif (strlen($password) < 8) {
            $errors[] = "Password must be at least 8 characters";
        }
        
        if (empty($name)) {
            $errors[] = "Name is required";
        }
        
        if (!empty($errors)) {
            echo "<p style='color: red;'>❌ Validation errors:</p>";
            echo "<ul>";
            foreach ($errors as $error) {
                echo "<li>" . htmlspecialchars($error) . "</li>";
            }
            echo "</ul>";
        } else {
            echo "<p style='color: green;'>✅ Validation passed</p>";
            
            // Check if username or email already exists
            echo "<p><strong>Step 5: Checking for existing users...</strong></p>";
            
            $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            if ($stmt) {
                $stmt->bind_param("ss", $username, $email);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows > 0) {
                    echo "<p style='color: red;'>❌ Username or email already exists</p>";
                } else {
                    echo "<p style='color: green;'>✅ Username and email are available</p>";
                    
                    // Try to create the user
                    echo "<p><strong>Step 6: Creating super admin account...</strong></p>";
                    
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $role = 'fhsis_super_admin';
                    $is_active = 1;
                    $bio = "Super Administrator Account";
                    
                    $insert_stmt = $conn->prepare("INSERT INTO users (username, email, password, role, name, bio, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
                    
                    if ($insert_stmt) {
                        $insert_stmt->bind_param("ssssssi", $username, $email, $hashed_password, $role, $name, $bio, $is_active);
                        
                        if ($insert_stmt->execute()) {
                            echo "<p style='color: green;'>✅ Super admin account created successfully!</p>";
                            echo "<p><strong>Account Details:</strong></p>";
                            echo "<ul>";
                            echo "<li><strong>Username:</strong> " . htmlspecialchars($username) . "</li>";
                            echo "<li><strong>Email:</strong> " . htmlspecialchars($email) . "</li>";
                            echo "<li><strong>Name:</strong> " . htmlspecialchars($name) . "</li>";
                            echo "<li><strong>Role:</strong> Super Administrator</li>";
                            echo "</ul>";
                        } else {
                            echo "<p style='color: red;'>❌ Failed to create super admin account: " . $insert_stmt->error . "</p>";
                        }
                    } else {
                        echo "<p style='color: red;'>❌ Failed to prepare insert statement: " . $conn->error . "</p>";
                    }
                }
            } else {
                echo "<p style='color: red;'>❌ Failed to prepare check statement: " . $conn->error . "</p>";
            }
        }
    } else {
        echo "<p style='color: blue;'>📝 No form submission yet</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><strong>Stack trace:</strong></p>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}
?>

<!-- Test Form -->
<form method="POST" style="max-width: 500px; margin: 20px 0; border: 1px solid #ddd; padding: 20px; border-radius: 5px;">
    <h3>Test Super Admin Creation</h3>
    
    <div style="margin-bottom: 15px;">
        <label for="username" style="display: block; margin-bottom: 5px; font-weight: bold;">Username:</label>
        <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($_POST['username'] ?? 'superadmin'); ?>" 
               style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;" required>
    </div>
    
    <div style="margin-bottom: 15px;">
        <label for="email" style="display: block; margin-bottom: 5px; font-weight: bold;">Email:</label>
        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? 'superadmin@test.com'); ?>" 
               style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;" required>
    </div>
    
    <div style="margin-bottom: 15px;">
        <label for="name" style="display: block; margin-bottom: 5px; font-weight: bold;">Full Name:</label>
        <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($_POST['name'] ?? 'Super Administrator'); ?>" 
               style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;" required>
    </div>
    
    <div style="margin-bottom: 15px;">
        <label for="password" style="display: block; margin-bottom: 5px; font-weight: bold;">Password:</label>
        <input type="password" id="password" name="password" value="password123" 
               style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;" required>
        <small style="color: #666;">Password must be at least 8 characters long</small>
    </div>
    
    <button type="submit" style="background: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer;">
        Test Create Super Admin Account
    </button>
</form>

<style>
body {
    font-family: Arial, sans-serif;
    margin: 20px;
    background-color: #f5f5f5;
}
h2 {
    color: #333;
    border-bottom: 2px solid #007bff;
    padding-bottom: 10px;
}
p {
    margin: 10px 0;
    line-height: 1.5;
}
table {
    margin: 10px 0;
}
th, td {
    padding: 8px;
    text-align: left;
}
th {
    background-color: #f2f2f2;
}
ul {
    margin: 10px 0;
    padding-left: 20px;
}
li {
    margin: 5px 0;
}
pre {
    background-color: #f8f9fa;
    padding: 10px;
    border-radius: 4px;
    overflow-x: auto;
}
</style>
