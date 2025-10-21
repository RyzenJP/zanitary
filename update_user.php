<?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_pic'])) {
    $userId = $_POST['userId'];
    $username = $_POST['username'];
    $email = $_POST['email'];
    $bio = $_POST['bio'];
    $profilePic = $_FILES['profile_pic'];

    // Check if a new profile picture is uploaded
    if ($profilePic['error'] === UPLOAD_ERR_OK) {
        $targetDir = "uploads/";
        $targetFile = $targetDir . basename($profilePic['name']);
        if (move_uploaded_file($profilePic['tmp_name'], $targetFile)) {
            $profilePicPath = $targetFile;
        } else {
            $profilePicPath = null; // No file uploaded
        }
    }

    // Update user details in the database
    $stmt = $conn->prepare("UPDATE users SET username = ?, email = ?, bio = ?, profile_pic = ? WHERE id = ?");
    $stmt->bind_param("ssssi", $username, $email, $bio, $profilePicPath, $userId);
    if ($stmt->execute()) {
        echo json_encode(["success" => true]);
    } else {
        echo json_encode(["error" => "Failed to update user"]);
    }
}