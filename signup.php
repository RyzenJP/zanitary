<?php
session_start();
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    $address = 'N/A';
    $status = 'active';

    // ✅ Validation
    if (empty($username) || empty($email) || empty($phone) || empty($password) || empty($confirm_password)) {
        $_SESSION['alert'] = ['type' => 'error', 'title' => 'Missing Fields', 'text' => 'Please fill in all fields.'];
        header('Location: index.php');
        exit();
    }

    if ($password !== $confirm_password) {
        $_SESSION['alert'] = ['type' => 'error', 'title' => 'Password Mismatch', 'text' => 'Passwords do not match.'];
        header('Location: index.php');
        exit();
    }

    // ✅ Check if email already exists
    $stmt = $conn->prepare("SELECT client_id FROM clients WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $_SESSION['alert'] = ['type' => 'error', 'title' => 'Email Taken', 'text' => 'This email is already in use.'];
        header('Location: index.php');
        exit();
    }
    $stmt->close();

    // ✅ Hash password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // ✅ Insert into clients table
    $stmt2 = $conn->prepare("INSERT INTO clients (name, email, contact_number, address, password, status, created_at)
                             VALUES (?, ?, ?, ?, ?, ?, NOW())");
    $stmt2->bind_param("ssssss", $username, $email, $phone, $address, $hashedPassword, $status);
    $success = $stmt2->execute();
    $stmt2->close();

    if ($success) {
        // ✅ Also insert into users table for login
        $role = 'client';
        $stmt3 = $conn->prepare("INSERT INTO users (username, name, email, password, role, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt3->bind_param("sssss", $username, $username, $email, $hashedPassword, $role);
        $stmt3->execute();
        $stmt3->close();

        $_SESSION['alert'] = [
            'type' => 'success',
            'title' => 'Signup Successful',
            'text' => 'You can now log in with your credentials.'
        ];
        header('Location: index.php');
        exit();
    } else {
        $_SESSION['alert'] = ['type' => 'error', 'title' => 'Signup Failed', 'text' => 'Something went wrong during signup.'];
        header('Location: index.php');
        exit();
    }
}
