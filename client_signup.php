<?php
session_start();
require 'db.php'; // adjust path if needed

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Basic validation
    if (empty($name) || empty($email) || empty($phone) || empty($password) || empty($confirmPassword)) {
        $_SESSION['alert'] = [
            'type' => 'error',
            'title' => 'Missing Fields',
            'text' => 'Please fill in all required fields.'
        ];
        header('Location: index.php');
        exit();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['alert'] = [
            'type' => 'error',
            'title' => 'Invalid Email',
            'text' => 'Please enter a valid email address.'
        ];
        header('Location: index.php');
        exit();
    }

    if ($password !== $confirmPassword) {
        $_SESSION['alert'] = [
            'type' => 'error',
            'title' => 'Password Mismatch',
            'text' => 'Passwords do not match.'
        ];
        header('Location: index.php');
        exit();
    }

    if (strlen($password) < 8 || !preg_match('/\d/', $password)) {
        $_SESSION['alert'] = [
            'type' => 'error',
            'title' => 'Weak Password',
            'text' => 'Password must be at least 8 characters long and include a number.'
        ];
        header('Location: index.php');
        exit();
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // Check if email already exists in users table
    $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $result = $check->get_result();

    if ($result && $result->num_rows > 0) {
        $_SESSION['alert'] = [
            'type' => 'error',
            'title' => 'Email Exists',
            'text' => 'An account with this email already exists.'
        ];
        header('Location: index.php');
        exit();
    }

    // Insert into users table
    $role = 'client';
    $stmt = $conn->prepare("INSERT INTO users (email, password, role, name) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $email, $hashedPassword, $role, $name);

    if (!$stmt->execute()) {
        $_SESSION['alert'] = [
            'type' => 'error',
            'title' => 'Registration Failed',
            'text' => 'There was a problem creating your account.'
        ];
        header('Location: index.php');
        exit();
    }

    $userId = $stmt->insert_id;
    $stmt->close();

    // Insert into clients table
    $stmt2 = $conn->prepare("INSERT INTO clients (name, email, phone, password) VALUES (?, ?, ?, ?)");
    $stmt2->bind_param("ssss", $name, $email, $phone, $hashedPassword);
    $stmt2->execute();
    $stmt2->close();

    $_SESSION['alert'] = [
        'type' => 'success',
        'title' => 'Registration Complete',
        'text' => 'You can now log in with your account.'
    ];
    header('Location: index.php');
    exit();
}
?>
