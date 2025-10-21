<?php
session_start();
if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit();
}

// Get current user data
$username = $_SESSION['username'];
$bio = isset($_SESSION['bio']) ? $_SESSION['bio'] : '';
?>
<?php include 'header.php'?>

<div class="container mt-4">
    <h3>Edit Profile</h3>
    <form action="update_profile.php" method="POST" enctype="multipart/form-data">
        <div class="mb-3">
            <label for="bio" class="form-label">Bio</label>
            <textarea class="form-control" name="bio" id="bio" rows="3"><?php echo $bio; ?></textarea>
        </div>
        <div class="mb-3">
            <label for="profile_pic" class="form-label">Profile Picture</label>
            <input type="file" class="form-control" name="profile_pic" id="profile_pic">
        </div>
        <button type="submit" class="btn btn-primary">Save Changes</button>
    </form>
</div>

<?php include 'footer.php'?>