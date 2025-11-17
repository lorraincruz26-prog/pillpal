<?php
session_start();
include 'config.php';

// 🔒 Check admin login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// 🧠 Handle Edit or Delete actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        $id = intval($_POST['id']);

        if ($action === 'edit') {
            $fullname = trim($_POST['fullname']);
            $email = trim($_POST['email']);

            $stmt = $conn->prepare("UPDATE users SET fullname = ?, email = ? WHERE id = ?");
            $stmt->bind_param("ssi", $fullname, $email, $id);
            $stmt->execute();
            $message = "✅ User updated successfully!";

        } elseif ($action === 'delete') {
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $message = "🗑️ User deleted successfully!";
        }
    }
}

// 📋 Kunin admin details
$userId = $_SESSION['user_id'];
$admin = $conn->query("SELECT fullname FROM users WHERE id = $userId")->fetch_assoc();

// 📊 Query only normal users (exclude admin)
$users = $conn->query("SELECT id, fullname, email FROM users WHERE role = 'user'");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Users</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">

  <style>
   body { 
    margin:0; padding:0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
    background: url('img/3.jpg') no-repeat center center/cover; 
    background-attachment: fixed; min-height:100vh; display:flex; flex-direction:column; position:relative;
}
body::before { 
    content:""; position:absolute; top:0; left:0; right:0; bottom:0; 
    background: linear-gradient(2deg, rgba(0,91,187,0.8), rgba(0,34,102,0.8)); 
    z-index:0;
}
.navbar { 
    background: linear-gradient(90deg, #0056b3, #00aaff) !important; 
    box-shadow:0 4px 10px rgba(0,0,0,0.3); z-index:1001; padding:15px 40px;
}
.navbar-brand { font-weight:bold; color:#fff !important; font-size:1.4rem; }
.navbar-nav .nav-link { color:#fff !important; font-weight:600; font-size:1.1rem; margin-left:15px; transition:0.3s; }
.navbar-nav .nav-link i { font-size:1.2rem; margin-right:6px; }
.navbar-nav .nav-link:hover { color:#ffd700 !important; }
.container { margin-top: 120px; position: relative; z-index: 1; }
.card-box {
  background: rgba(255,255,255,0.95);
  border-radius: 15px;
  padding: 20px;
  box-shadow: 0 8px 20px rgba(0,0,0,0.2);
}
  </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg fixed-top">
  <div class="container-fluid">
    <a class="navbar-brand" href="userdashboard.php"><i class="fa-solid fa-pills"></i> PillPal</a>
    <button class="navbar-toggler bg-light" type="button" data-bs-toggle="collapse" data-bs-target="#adminNavbar">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse justify-content-end" id="adminNavbar">
      <ul class="navbar-nav">
        <li class="nav-item"><a class="nav-link" href="admindashboard.php"><i class="fa-solid fa-home"></i> Home</a></li>
        <li class="nav-item"><a class="nav-link" href="users.php"><i class="fa-solid fa-users"></i> Users</a></li>
        <li class="nav-item"><a class="nav-link" href="adminmedicines.php"><i class="fa-solid fa-notes-medical"></i> Medicines</a></li>
        <li class="nav-item"><a class="nav-link" href="reports.php"><i class="fa-solid fa-chart-line"></i> Reports</a></li>
        <li class="nav-item"><a class="nav-link" href="adminlogs.php"><i class="fa-solid fa-bell"></i> Logs/Reminders</a></li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="userDropdown" data-bs-toggle="dropdown">
            <i class="fa-solid fa-user-circle"></i>
          </a>
          <ul class="dropdown-menu dropdown-menu-end">
            <li class="px-3 py-2 text-center"><strong><?= htmlspecialchars($admin['fullname']) ?></strong></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="adminprofile.php"><i class="fa-solid fa-gear me-2"></i> Settings</a></li>
            <li><a class="dropdown-item text-danger" href="index.php"><i class="fa-solid fa-right-from-bracket me-2"></i> Logout</a></li>
          </ul>
        </li>
      </ul>
    </div>
  </div>
</nav>

<!-- Main Content -->
<div class="container">
  <div class="card-box">
    <h3 class="mb-3"><i class="fa-solid fa-users me-2"></i> Manage Users</h3>

    <?php if (isset($message)): ?>
      <div class="alert alert-info alert-dismissible fade show" role="alert">
        <?= $message ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <div class="table-responsive">
      <table class="table table-bordered align-middle text-center">
        <thead class="table-primary">
          <tr>
            <th><i class="fas fa-user"></i> Fullname</th>
    <th><i class="fas fa-envelope"></i> Email</th>
    <th width="180"><i class="fas fa-cogs"></i> Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php while($u = $users->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($u['fullname']) ?></td>
            <td><?= htmlspecialchars($u['email']) ?></td>
            <td>
              <!-- Edit button -->
              <button class="btn btn-sm btn-warning editBtn"
                      data-id="<?= $u['id'] ?>"
                      data-fullname="<?= htmlspecialchars($u['fullname']) ?>"
                      data-email="<?= htmlspecialchars($u['email']) ?>">
                <i class="fa-solid fa-pen"></i> Edit
              </button>

              <!-- Delete button -->
              <form method="POST" style="display:inline;">
                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                <input type="hidden" name="action" value="delete">
                <button type="submit" class="btn btn-sm btn-danger"
                        onclick="return confirm('Are you sure you want to delete this user?')">
                  <i class="fa-solid fa-trash"></i> Delete
                </button>
              </form>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title"><i class="fa-solid fa-pen me-2"></i> Edit User</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="id" id="editUserId">
        <input type="hidden" name="action" value="edit">
        <div class="mb-3">
          <label class="form-label">Fullname</label>
          <input type="text" class="form-control" name="fullname" id="editFullname" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Email</label>
          <input type="email" class="form-control" name="email" id="editEmail" required>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i class="fa-solid fa-xmark"></i> Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Save Changes</button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll(".editBtn").forEach(btn => {
  btn.addEventListener("click", function() {
    document.getElementById("editUserId").value = this.dataset.id;
    document.getElementById("editFullname").value = this.dataset.fullname;
    document.getElementById("editEmail").value = this.dataset.email;
    new bootstrap.Modal(document.getElementById('editUserModal')).show();
  });
});
</script>
</body>
</html>
