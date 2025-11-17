<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        // Update profile information
        $fullname = trim($_POST['fullname']);
        $email = trim($_POST['email']);
        
        // Basic validation
        if (!empty($fullname) && !empty($email)) {
            $update_query = $conn->prepare("UPDATE users SET fullname = ?, email = ? WHERE id = ?");
            $update_query->bind_param("ssi", $fullname, $email, $userId);
            
            if ($update_query->execute()) {
                $success_message = "Profile updated successfully!";
            } else {
                $error_message = "Error updating profile: " . $conn->error;
            }
            $update_query->close();
        } else {
            $error_message = "Please fill in all required fields.";
        }
    }
    
    if (isset($_POST['change_password'])) {
        // Change password
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Validate passwords
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error_message = "Please fill in all password fields.";
        } elseif ($new_password !== $confirm_password) {
            $error_message = "New passwords do not match.";
        } elseif (strlen($new_password) < 6) {
            $error_message = "New password must be at least 6 characters long.";
        } else {
            // Verify current password
            $check_query = $conn->prepare("SELECT password FROM users WHERE id = ?");
            $check_query->bind_param("i", $userId);
            $check_query->execute();
            $check_result = $check_query->get_result();
            $user_data = $check_result->fetch_assoc();
            $check_query->close();
            
            if ($user_data && password_verify($current_password, $user_data['password'])) {
                // Update password
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $update_password_query = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $update_password_query->bind_param("si", $hashed_password, $userId);
                
                if ($update_password_query->execute()) {
                    $success_message = "Password changed successfully!";
                } else {
                    $error_message = "Error changing password: " . $conn->error;
                }
                $update_password_query->close();
            } else {
                $error_message = "Current password is incorrect.";
            }
        }
    }
}

// Fetch current user data
$query = $conn->prepare("SELECT fullname, email, role FROM users WHERE id = ?");
$query->bind_param("i", $userId);
$query->execute();
$result = $query->get_result();
$user = $result->fetch_assoc();
$query->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Patient Profile | Health Portal</title>

  <!-- Bootstrap -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- FontAwesome -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
  <!-- Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

  <style>
    :root {
      --primary: #4361ee;
      --primary-light: #4895ef;
      --secondary: #3f37c9;
      --accent: #4cc9f0;
      --dark: #1d3557;
      --light: #f8f9fa;
      --success: #4ade80;
      --warning: #f59e0b;
      --danger: #ef4444;
      --gray: #6c757d;
      --card-bg: rgba(255, 255, 255, 0.95);
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Poppins', sans-serif;
      background: linear-gradient(135deg, #061c7dff 0%, #4b4a9ea6 100%);
      background-attachment: fixed;
      min-height: 100vh;
      color: var(--dark);
      padding: 20px 0;
    }

    .profile-container {
      max-width: 1100px;
      margin: 0 auto;
      padding: 0 15px;
    }

    .profile-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 30px;
    }

    .profile-header h1 {
      color: white;
      font-weight: 600;
      font-size: 2rem;
      margin: 0;
    }

    .profile-card {
      background: var(--card-bg);
      border-radius: 20px;
      overflow: hidden;
      box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
      margin-bottom: 30px;
      transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .profile-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
    }

    .profile-left {
      background: linear-gradient(135deg, var(--primary), var(--secondary));
      text-align: center;
      padding: 40px 20px;
      color: white;
      position: relative;
      overflow: hidden;
    }

    .profile-left::before {
      content: "";
      position: absolute;
      top: -50px;
      right: -50px;
      width: 150px;
      height: 150px;
      border-radius: 50%;
      background: rgba(255, 255, 255, 0.1);
    }

    .profile-left::after {
      content: "";
      position: absolute;
      bottom: -80px;
      left: -30px;
      width: 120px;
      height: 120px;
      border-radius: 50%;
      background: rgba(255, 255, 255, 0.1);
    }

    .profile-avatar {
      width: 120px;
      height: 120px;
      border-radius: 50%;
      background: rgba(255, 255, 255, 0.2);
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 20px;
      position: relative;
      z-index: 2;
      border: 3px solid rgba(255, 255, 255, 0.3);
    }

    .profile-avatar i {
      font-size: 50px;
      color: white;
    }

    .profile-left h3 {
      font-weight: 600;
      margin: 10px 0 5px;
      position: relative;
      z-index: 2;
    }

    .profile-role {
      background: rgba(255, 255, 255, 0.2);
      padding: 5px 15px;
      border-radius: 20px;
      display: inline-block;
      font-size: 0.9rem;
      position: relative;
      z-index: 2;
    }

    .profile-right {
      padding: 40px 30px;
    }

    .section-title {
      font-size: 1.3rem;
      font-weight: 600;
      color: var(--primary);
      margin-bottom: 25px;
      padding-bottom: 10px;
      border-bottom: 2px solid rgba(67, 97, 238, 0.1);
      display: flex;
      align-items: center;
    }

    .section-title i {
      margin-right: 10px;
      font-size: 1.2rem;
    }

    .info-item {
      display: flex;
      margin-bottom: 20px;
      padding-bottom: 15px;
      border-bottom: 1px solid rgba(0, 0, 0, 0.05);
    }

    .info-icon {
      width: 40px;
      height: 40px;
      border-radius: 10px;
      background: rgba(67, 97, 238, 0.1);
      display: flex;
      align-items: center;
      justify-content: center;
      margin-right: 15px;
      flex-shrink: 0;
    }

    .info-icon i {
      color: var(--primary);
      font-size: 1.1rem;
    }

    .info-content {
      flex: 1;
    }

    .info-label {
      font-size: 0.85rem;
      color: var(--gray);
      margin-bottom: 5px;
    }

    .info-value {
      font-weight: 500;
      color: var(--dark);
      word-break: break-word;
    }

    .action-buttons {
      display: flex;
      gap: 15px;
      margin-top: 30px;
      flex-wrap: wrap;
    }

    .btn-modern {
      padding: 12px 25px;
      border-radius: 12px;
      font-weight: 500;
      display: flex;
      align-items: center;
      transition: all 0.3s ease;
      border: none;
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
    }

    .btn-modern i {
      margin-right: 8px;
      font-size: 1rem;
    }

    .btn-primary-modern {
      background: var(--primary);
      color: white;
    }

    .btn-primary-modern:hover {
      background: var(--secondary);
      transform: translateY(-2px);
      box-shadow: 0 6px 12px rgba(67, 97, 238, 0.2);
    }

    .btn-secondary-modern {
      background: white;
      color: var(--primary);
      border: 1px solid var(--primary);
    }

    .btn-secondary-modern:hover {
      background: rgba(67, 97, 238, 0.05);
      transform: translateY(-2px);
    }

    .btn-success-modern {
      background: var(--success);
      color: white;
    }

    .btn-success-modern:hover {
      background: #22c55e;
      transform: translateY(-2px);
      box-shadow: 0 6px 12px rgba(34, 197, 94, 0.2);
    }

    /* Alert Styles */
    .alert-modern {
      border-radius: 12px;
      border: none;
      padding: 15px 20px;
      margin-bottom: 20px;
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
    }

    .alert-success-modern {
      background: rgba(34, 197, 94, 0.1);
      color: #166534;
      border-left: 4px solid var(--success);
    }

    .alert-danger-modern {
      background: rgba(239, 68, 68, 0.1);
      color: #991b1b;
      border-left: 4px solid var(--danger);
    }

    /* Modal Styles */
    .modal-content {
      border-radius: 15px;
      border: none;
      overflow: hidden;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
    }

    .modal-header {
      background: linear-gradient(135deg, var(--primary), var(--secondary));
      color: white;
      border-bottom: none;
      padding: 20px 25px;
    }

    .modal-title {
      font-weight: 600;
    }

    .modal-body {
      padding: 25px;
    }

    .form-label {
      font-weight: 500;
      color: var(--dark);
      margin-bottom: 8px;
    }

    .form-control {
      padding: 12px 15px;
      border-radius: 10px;
      border: 1px solid #e0e0e0;
      transition: all 0.3s ease;
    }

    .form-control:focus {
      border-color: var(--primary);
      box-shadow: 0 0 0 0.2rem rgba(67, 97, 238, 0.15);
    }

    .password-toggle {
      position: absolute;
      right: 15px;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      color: var(--gray);
      cursor: pointer;
    }

    .password-input-group {
      position: relative;
    }

    .modal-footer {
      border-top: 1px solid #e9ecef;
      padding: 20px 25px;
    }

    /* Responsive */
    @media (max-width: 768px) {
      .profile-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 15px;
      }

      .profile-left {
        padding: 30px 15px;
      }

      .profile-right {
        padding: 30px 20px;
      }

      .action-buttons {
        flex-direction: column;
      }

      .btn-modern {
        width: 100%;
        justify-content: center;
      }
    }

    @media (max-width: 576px) {
      .profile-avatar {
        width: 100px;
        height: 100px;
      }

      .profile-avatar i {
        font-size: 40px;
      }

      .info-item {
        flex-direction: column;
      }

      .info-icon {
        margin-bottom: 10px;
      }
    }
  </style>
</head>
<body>

<div class="profile-container">
  <div class="profile-header">
    <h1><i class="fa-solid fa-user-circle me-2"></i>Patient Profile</h1>
    <a href="userdashboard.php" class="btn btn-secondary-modern btn-modern">
      <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
    </a>
  </div>

  <!-- Success/Error Messages -->
  <?php if ($success_message): ?>
    <div class="alert alert-success-modern alert-modern">
      <i class="fa-solid fa-circle-check me-2"></i><?= htmlspecialchars($success_message) ?>
    </div>
  <?php endif; ?>

  <?php if ($error_message): ?>
    <div class="alert alert-danger-modern alert-modern">
      <i class="fa-solid fa-circle-exclamation me-2"></i><?= htmlspecialchars($error_message) ?>
    </div>
  <?php endif; ?>

  <div class="profile-card row g-0">
    
    <!-- Left Panel -->
    <div class="col-md-4 profile-left">
      <div class="profile-avatar">
        <i class="fa-solid fa-user-md"></i>
      </div>
      <h3><?= htmlspecialchars($user['fullname']) ?></h3>
      <div class="profile-role">Patient</div>
    </div>

    <!-- Right Panel -->
    <div class="col-md-8 profile-right">
      <div class="section-title">
        <i class="fa-solid fa-id-card"></i> Personal Information
      </div>

      <div class="info-item">
        <div class="info-icon">
          <i class="fa-solid fa-user"></i>
        </div>
        <div class="info-content">
          <div class="info-label">Full Name</div>
          <div class="info-value"><?= htmlspecialchars($user['fullname']) ?></div>
        </div>
      </div>

      <div class="info-item">
        <div class="info-icon">
          <i class="fa-solid fa-envelope"></i>
        </div>
        <div class="info-content">
          <div class="info-label">Email Address</div>
          <div class="info-value"><?= htmlspecialchars($user['email']) ?></div>
        </div>
      </div>

      <div class="info-item">
        <div class="info-icon">
          <i class="fa-solid fa-user-shield"></i>
        </div>
        <div class="info-content">
          <div class="info-label">Account Role</div>
          <div class="info-value">Patient</div>
        </div>
      </div>

      <!-- Action Buttons -->
      <div class="action-buttons">
        <button class="btn btn-primary-modern btn-modern" data-bs-toggle="modal" data-bs-target="#editModal">
          <i class="fa-solid fa-pen-to-square"></i> Edit Profile
        </button>
        <button class="btn btn-success-modern btn-modern" data-bs-toggle="modal" data-bs-target="#passwordModal">
          <i class="fa-solid fa-key"></i> Change Password
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Edit Profile Modal -->
<div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST" action="">
        <div class="modal-header">
          <h5 class="modal-title"><i class="fa-solid fa-pen-to-square me-2"></i>Edit Profile</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Full Name</label>
            <input type="text" class="form-control" name="fullname" value="<?= htmlspecialchars($user['fullname']) ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Email Address</label>
            <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary-modern btn-modern" data-bs-dismiss="modal">
            <i class="fa-solid fa-xmark"></i> Cancel
          </button>
          <button type="submit" name="update_profile" class="btn btn-primary-modern btn-modern">
            <i class="fa-solid fa-floppy-disk"></i> Save Changes
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Change Password Modal -->
<div class="modal fade" id="passwordModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST" action="">
        <div class="modal-header">
          <h5 class="modal-title"><i class="fa-solid fa-key me-2"></i>Change Password</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Current Password</label>
            <div class="password-input-group">
              <input type="password" class="form-control" name="current_password" required>
              <button type="button" class="password-toggle" onclick="togglePassword(this)">
                <i class="fa-solid fa-eye"></i>
              </button>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">New Password</label>
            <div class="password-input-group">
              <input type="password" class="form-control" name="new_password" required>
              <button type="button" class="password-toggle" onclick="togglePassword(this)">
                <i class="fa-solid fa-eye"></i>
              </button>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Confirm New Password</label>
            <div class="password-input-group">
              <input type="password" class="form-control" name="confirm_password" required>
              <button type="button" class="password-toggle" onclick="togglePassword(this)">
                <i class="fa-solid fa-eye"></i>
              </button>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary-modern btn-modern" data-bs-dismiss="modal">
            <i class="fa-solid fa-xmark"></i> Cancel
          </button>
          <button type="submit" name="change_password" class="btn btn-success-modern btn-modern">
            <i class="fa-solid fa-key"></i> Change Password
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
  // Add some interactive elements
  document.addEventListener('DOMContentLoaded', function() {
    // Add animation to profile card on load
    const profileCard = document.querySelector('.profile-card');
    profileCard.style.opacity = '0';
    profileCard.style.transform = 'translateY(20px)';
    
    setTimeout(() => {
      profileCard.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
      profileCard.style.opacity = '1';
      profileCard.style.transform = 'translateY(0)';
    }, 300);
    
    // Add hover effect to info items
    const infoItems = document.querySelectorAll('.info-item');
    infoItems.forEach(item => {
      item.addEventListener('mouseenter', function() {
        this.style.backgroundColor = 'rgba(67, 97, 238, 0.03)';
        this.style.borderRadius = '10px';
        this.style.paddingLeft = '10px';
        this.style.paddingRight = '10px';
      });
      
      item.addEventListener('mouseleave', function() {
        this.style.backgroundColor = '';
        this.style.borderRadius = '';
        this.style.paddingLeft = '';
        this.style.paddingRight = '';
      });
    });

    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert-modern');
    alerts.forEach(alert => {
      setTimeout(() => {
        alert.style.transition = 'opacity 0.5s ease';
        alert.style.opacity = '0';
        setTimeout(() => alert.remove(), 500);
      }, 5000);
    });
  });

  // Password toggle function
  function togglePassword(button) {
    const input = button.parentElement.querySelector('input');
    const icon = button.querySelector('i');
    
    if (input.type === 'password') {
      input.type = 'text';
      icon.classList.remove('fa-eye');
      icon.classList.add('fa-eye-slash');
    } else {
      input.type = 'password';
      icon.classList.remove('fa-eye-slash');
      icon.classList.add('fa-eye');
    }
  }

  // Clear form when modal is closed
  document.addEventListener('DOMContentLoaded', function() {
    const passwordModal = document.getElementById('passwordModal');
    passwordModal.addEventListener('hidden.bs.modal', function () {
      const form = this.querySelector('form');
      form.reset();
    });
  });
</script>
</body>
</html>