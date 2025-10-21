<?php
session_start();
include 'db.php';
include 'partials/header.php';

if (!isset($_SESSION['client_id'])) {
  die("Client not logged in.");
}

$client_id = $_SESSION['client_id'];

// Fetch client profile
$profileSql = "SELECT * FROM clients WHERE client_id = ?";
$stmt = $conn->prepare($profileSql);
$stmt->bind_param("i", $client_id);
$stmt->execute();
$clientProfile = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
  $name = $_POST['name'] ?? '';
  $email = $_POST['email'] ?? '';
  $contact_number = $_POST['contact_number'] ?? '';
  $address = $_POST['address'] ?? '';
  
  if (empty($name) || empty($email) || empty($contact_number)) {
    $_SESSION['error'] = "Name, email, and contact number are required.";
  } else {
    try {
      $updateSql = "UPDATE clients SET name = ?, email = ?, contact_number = ?, address = ? WHERE client_id = ?";
      $stmt = $conn->prepare($updateSql);
      $stmt->bind_param("ssssi", $name, $email, $contact_number, $address, $client_id);
      
      if ($stmt->execute()) {
        $_SESSION['success'] = "Profile updated successfully!";
        header('Location: client_dashboard_main.php');
        exit();
      } else {
        $_SESSION['error'] = "Failed to update profile. Please try again.";
      }
      
      $stmt->close();
    } catch (Exception $e) {
      $_SESSION['error'] = "An error occurred. Please try again.";
    }
  }
}
?>

<style>
  .profile-card {
    background: white;
    border-radius: 20px;
    padding: 2rem;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
    transition: all 0.3s ease;
  }
  
  .profile-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
  }
  
  .form-control {
    border-radius: 15px;
    border: 2px solid #e9ecef;
    padding: 0.8rem 1rem;
    font-size: 1rem;
    transition: all 0.3s ease;
  }
  
  .form-control:focus {
    border-color: #667eea;
    box-shadow: 0 0 0 0.3rem rgba(102, 126, 234, 0.25);
    transform: translateY(-2px);
  }
  
  .btn-custom {
    border: none;
    border-radius: 15px;
    padding: 0.8rem 1.5rem;
    font-weight: 600;
    transition: all 0.3s ease;
    text-transform: uppercase;
    letter-spacing: 0.5px;
  }
  
  .btn-primary-custom {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
  }
  
  .btn-secondary-custom {
    background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
    color: white;
  }
  
  .btn-custom:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
  }
</style>

<div class="container-scroller d-flex flex-column min-vh-100">
  <?php include 'partials/navbar.php'; ?>
  <div class="container-fluid page-body-wrapper d-flex">
    <?php include 'partials/sidebar.php'; ?>

    <div class="main-panel flex-grow-1">
      <div class="content-wrapper px-4 py-4">
        
        <!-- Header -->
        <div class="mb-4">
          <div class="d-flex align-items-center mb-3">
            <a href="client_dashboard_main.php" class="btn btn-outline-secondary me-3">
              <i class="bi bi-arrow-left"></i> Back to Dashboard
            </a>
            <h1 class="fw-bold text-dark mb-0">Update Profile</h1>
          </div>
          <p class="text-muted mb-0">Update your personal information and contact details.</p>
        </div>

        <!-- Display Session Messages -->
        <?php if (isset($_SESSION['error'])): ?>
          <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle me-2"></i><?= $_SESSION['error'] ?>
          </div>
          <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <!-- Profile Form -->
        <div class="row justify-content-center">
          <div class="col-md-8">
            <div class="profile-card">
              <form method="POST" action="update_profile.php">
                <div class="row">
                  <div class="col-md-6 mb-3">
                    <label for="name" class="form-label">Full Name</label>
                    <input type="text" name="name" id="name" class="form-control" value="<?= htmlspecialchars($clientProfile['name'] ?? '') ?>" required>
                  </div>
                  <div class="col-md-6 mb-3">
                    <label for="email" class="form-label">Email Address</label>
                    <input type="email" name="email" id="email" class="form-control" value="<?= htmlspecialchars($clientProfile['email'] ?? '') ?>" required>
                  </div>
                </div>
                
                <div class="row">
                  <div class="col-md-6 mb-3">
                    <label for="contact_number" class="form-label">Contact Number</label>
                    <input type="tel" name="contact_number" id="contact_number" class="form-control" value="<?= htmlspecialchars($clientProfile['contact_number'] ?? '') ?>" required>
                  </div>
                  <div class="col-md-6 mb-3">
                    <label for="address" class="form-label">Address</label>
                    <input type="text" name="address" id="address" class="form-control" value="<?= htmlspecialchars($clientProfile['address'] ?? '') ?>">
                  </div>
                </div>
                
                <div class="d-flex justify-content-end gap-2 mt-4">
                  <a href="client_dashboard_main.php" class="btn btn-secondary-custom btn-custom">
                    <i class="bi bi-x-circle me-2"></i>Cancel
                  </a>
                  <button type="submit" class="btn btn-primary-custom btn-custom">
                    <i class="bi bi-check-circle me-2"></i>Update Profile
                  </button>
                </div>
              </form>
            </div>
          </div>
        </div>

      </div>
      <?php include 'partials/footer.php'; ?>
    </div>
  </div>
</div>

<?php include 'partials/footer-scripts.php'; ?>
