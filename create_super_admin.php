<?php
session_start();
include 'db.php';

// Check if database connection is successful
if (!$conn || $conn->connect_error) {
    die("Database connection failed: " . ($conn->connect_error ?? 'Connection variable not set'));
}

echo "<h2>Super Admin Account Creation</h2>";

try {
    // Step 1: Update the users table to include super_admin in the role enum
    echo "<p>Step 1: Updating database schema...</p>";
    
    $alter_sql = "ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'field_worker', 'client', 'fhsis_super_admin') NOT NULL";
    
    if ($conn->query($alter_sql)) {
        echo "<p style='color: green;'>✅ Database schema updated successfully!</p>";
    } else {
        echo "<p style='color: red;'>❌ Failed to update database schema: " . $conn->error . "</p>";
        exit();
    }
    
    // Step 2: Check if super admin already exists
    echo "<p>Step 2: Checking for existing super admin...</p>";
    
    $check_sql = "SELECT id, username, email FROM users WHERE role = 'fhsis_super_admin'";
    $result = $conn->query($check_sql);
    
    if ($result && $result->num_rows > 0) {
        echo "<p style='color: orange;'>⚠️ Super admin account already exists:</p>";
        while ($row = $result->fetch_assoc()) {
            echo "<p>- Username: " . htmlspecialchars($row['username']) . " | Email: " . htmlspecialchars($row['email']) . "</p>";
        }
        echo "<p>If you want to create a new super admin account, please provide the details below:</p>";
    } else {
        echo "<p style='color: green;'>✅ No existing super admin found. Ready to create one.</p>";
    }
    
    // Step 3: Create super admin account
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        echo "<p>Step 3: Creating super admin account...</p>";
        
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $name = trim($_POST['name'] ?? '');
        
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
        } elseif (strlen($password)) {
            $errors[] = "Password must be at least 8 characters";
        }
        
        if (empty($name)) {
            $errors[] = "Name is required";
        }
        
        // Check if username or email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $errors[] = "Username or email already exists";
        }
        
        if (empty($errors)) {
            // Create super admin account
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $role = 'fhsis_super_admin';
            $is_active = 1;
            
            $stmt = $conn->prepare("INSERT INTO users (username, email, password, role, name, bio, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
            $bio = "Super Administrator Account";
            $stmt->bind_param("ssssssi", $username, $email, $hashed_password, $role, $name, $bio, $is_active);
            
            if ($stmt->execute()) {
                echo "<p style='color: green;'>✅ Super admin account created successfully!</p>";
                echo "<p><strong>Account Details:</strong></p>";
                echo "<ul>";
                echo "<li><strong>Username:</strong> " . htmlspecialchars($username) . "</li>";
                echo "<li><strong>Email:</strong> " . htmlspecialchars($email) . "</li>";
                echo "<li><strong>Name:</strong> " . htmlspecialchars($name) . "</li>";
                echo "<li><strong>Role:</strong> Super Administrator</li>";
                echo "</ul>";
                echo "<p style='color: blue;'>You can now log in with these credentials at the main login page.</p>";
                echo "<p><a href='index.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Login Page</a></p>";
            } else {
                echo "<p style='color: red;'>❌ Failed to create super admin account: " . $conn->error . "</p>";
            }
        } else {
            echo "<p style='color: red;'>❌ Validation errors:</p>";
            echo "<ul>";
            foreach ($errors as $error) {
                echo "<li>" . htmlspecialchars($error) . "</li>";
            }
            echo "</ul>";
        }
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

// Show the form if not submitted or if there were errors
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !empty($errors)) {
?>
    <form method="POST" style="max-width: 500px; margin: 20px 0;">
        <h3>Create Super Admin Account</h3>
        
        <div style="margin-bottom: 15px;">
            <label for="username" style="display: block; margin-bottom: 5px; font-weight: bold;">Username:</label>
            <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" 
                   style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;" required>
        </div>
        
        <div style="margin-bottom: 15px;">
            <label for="email" style="display: block; margin-bottom: 5px; font-weight: bold;">Email:</label>
            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" 
                   style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;" required>
        </div>
        
        <div style="margin-bottom: 15px;">
            <label for="name" style="display: block; margin-bottom: 5px; font-weight: bold;">Full Name:</label>
            <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" 
                   style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;" required>
        </div>
        
        <div style="margin-bottom: 15px;">
            <label for="password" style="display: block; margin-bottom: 5px; font-weight: bold;">Password:</label>
            <input type="password" id="password" name="password" 
                   style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;" required>
            <small style="color: #666;">Password must be at least 8 characters long</small>
        </div>
        
        <button type="submit" style="background: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer;">
            Create Super Admin Account
        </button>
    </form>
<?php
}
?>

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
ul {
    margin: 10px 0;
    padding-left: 20px;
}
li {
    margin: 5px 0;
}
</style>