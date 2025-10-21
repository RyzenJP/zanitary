<?php
session_start();
$conn = new mysqli("localhost", "root", "", "watersanitation");

// Ensure client is logged in
if (!isset($_SESSION['client_email'])) {
    header("Location: ../auth/login.php");
    exit;
}

$client_email = $_SESSION['client_email'];

// Fetch client ID or username if available
$stmt = $conn->prepare("SELECT client_id, name, bio, profile_pic FROM clients WHERE email = ?");
$stmt->bind_param("s", $client_email);
$stmt->execute();
$result = $stmt->get_result();
$client = $result->fetch_assoc();

if (!$client) {
    echo "Client not found.";
    exit;
}

$client_id = $client['client_id'];
$name = $client['name'];
$bio = $client['bio'] ?? '';
$profile_pic = $client['profile_pic'] ?? '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $updated_email = $_POST['email'];
    $updated_bio = $_POST['bio'];
    $new_profile_pic = $profile_pic;

    // Handle profile picture upload
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === 0) {
        $pic = $_FILES['profile_pic'];
        $ext = pathinfo($pic['name'], PATHINFO_EXTENSION);
        $safe_name = preg_replace('/[^A-Za-z0-9_.-]/', '_', pathinfo($pic['name'], PATHINFO_FILENAME));
        $new_filename = 'client_' . $client_id . '_' . time() . '.' . $ext;
        $target = 'uploads/' . $new_filename;

        if (move_uploaded_file($pic['tmp_name'], $target)) {
            $new_profile_pic = $new_filename;
            $_SESSION['profile_picture'] = $new_filename;
        }
    }

    // Update in database
    $stmt = $conn->prepare("UPDATE clients SET email = ?, bio = ?, profile_pic = ? WHERE client_id = ?");
    $stmt->bind_param("sssi", $updated_email, $updated_bio, $new_profile_pic, $client_id);
    $stmt->execute();

    $_SESSION['client_email'] = $updated_email;

    header("Location: client_update_profile.php?updated=1");
    exit;
}
?>

<?php include 'partials/header.php'; ?>
<?php include 'partials/sidebar.php'; ?>

<div class="main-panel">
    <div class="content-wrapper">
        <div class="container mt-5">
            <div class="row justify-content-center">
                <div class="col-md-6">
                    <?php if (isset($_GET['updated'])): ?>
                        <div class="alert alert-success">Profile updated successfully!</div>
                    <?php endif; ?>
                    <div class="card shadow">
                        <div class="card-header bg-success text-white text-center">
                            <h4>Update Client Profile</h4>
                        </div>
                        <div class="card-body">
                            <form method="POST" enctype="multipart/form-data">
                                <!-- Profile Picture -->
                                <div class="mb-3">
                                    <label class="form-label">Profile Picture</label>
                                    <?php if (!empty($profile_pic)): ?>
                                        <div class="mb-2">
                                            <img src="uploads/<?php echo htmlspecialchars($profile_pic); ?>" class="img-thumbnail" width="120">
                                        </div>
                                    <?php endif; ?>
                                    <input type="file" name="profile_pic" class="form-control">
                                </div>

                                <!-- Name (readonly) -->
                                <div class="mb-3">
                                    <label class="form-label">Name</label>
                                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($name); ?>" readonly>
                                </div>

                                <!-- Email -->
                                <div class="mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($client_email); ?>" required>
                                </div>

                                <!-- Bio -->
                                <div class="mb-3">
                                    <label class="form-label">Bio</label>
                                    <textarea name="bio" class="form-control" rows="3"><?php echo htmlspecialchars($bio); ?></textarea>
                                </div>

                                <button type="submit" class="btn btn-success w-100">Save Changes</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

<?php include 'partials/footer.php'; ?>
