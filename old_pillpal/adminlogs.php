<?php
session_start();
include 'config.php';

// ✅ Check kung naka-login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// ✅ Kunin admin details
$userId = $_SESSION['user_id'];
$admin = $conn->query("SELECT fullname FROM users WHERE id = $userId")->fetch_assoc();

// ✅ Fetch all medicine_times with fullname (JOIN)
$query = "
    SELECT 
        mt.*, 
        u.fullname 
    FROM medicine_times AS mt
    INNER JOIN users AS u ON mt.medicine_id = u.id
    ORDER BY mt.created_at DESC
";
$result = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Logs / Reminders</title>

  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- FontAwesome -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">

  <style>
   body { 
    margin:0; padding:0; 
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
    background: url('img/3.jpg') no-repeat center center/cover; 
    background-attachment: fixed; 
    min-height:100vh; 
    display:flex; flex-direction:column; 
    position:relative;
   }
   body::before { 
    content:""; 
    position:absolute; top:0; left:0; right:0; bottom:0; 
    background: linear-gradient(2deg, rgba(0,91,187,0.8), rgba(0,34,102,0.8)); 
    z-index:0;
   }
   .navbar { 
    background: linear-gradient(90deg, #0056b3, #00aaff) !important; 
    box-shadow:0 4px 10px rgba(0,0,0,0.3); 
    z-index:1001; padding:15px 40px;
   }
   .navbar-brand { font-weight:bold; color:#fff !important; font-size:1.4rem; }
   .navbar-nav .nav-link { color:#fff !important; font-weight:600; font-size:1.1rem; margin-left:15px; transition:0.3s; }
   .navbar-nav .nav-link i { font-size:1.2rem; margin-right:6px; }
   .navbar-nav .nav-link:hover { color:#ffd700 !important; }
   #userDropdown i { font-size:1.8rem; }

   .container { margin-top: 120px; position: relative; z-index: 1; }
   .card-box { background: rgba(255,255,255,0.95); border-radius: 15px; padding: 20px; box-shadow: 0 8px 20px rgba(0,0,0,0.2); }
  </style>
</head>
<body>

<!-- ✅ Navbar -->
<nav class="navbar navbar-expand-lg fixed-top">
  <div class="container-fluid">
    <a class="navbar-brand" href="userdashboard.php"><i class="fa-solid fa-pills"></i> PillPal</a>
    
    <!-- ✅ Mobile toggle -->
    <button class="navbar-toggler bg-light" type="button" data-bs-toggle="collapse" data-bs-target="#adminNavbar">
      <span class="navbar-toggler-icon"></span>
    </button>
    
    <div class="collapse navbar-collapse justify-content-end" id="adminNavbar">
      <ul class="navbar-nav">
        <li class="nav-item"><a class="nav-link" href="admindashboard.php"><i class="fa-solid fa-home"></i> Home</a></li>
        <li class="nav-item"><a class="nav-link" href="users.php"><i class="fa-solid fa-users"></i> Users</a></li>
        <li class="nav-item"><a class="nav-link" href="adminmedicines.php"><i class="fa-solid fa-notes-medical"></i> Medicines</a></li>
        <li class="nav-item"><a class="nav-link" href="reports.php"><i class="fa-solid fa-chart-line"></i> Reports</a></li>
        <li class="nav-item"><a class="nav-link active" href="adminlogs.php"><i class="fa-solid fa-bell"></i> Logs/Reminders</a></li>
        
        <!-- ✅ Dropdown -->
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="userDropdown" data-bs-toggle="dropdown">
            <i class="fa-solid fa-user-circle"></i>
          </a>
          <ul class="dropdown-menu dropdown-menu-end">
            <li class="px-3 py-2 text-center">
              <strong><?= htmlspecialchars($admin['fullname']) ?></strong>
            </li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="adminprofile.php"><i class="fa-solid fa-gear me-2"></i> Settings</a></li>
            <li><a class="dropdown-item text-danger" href="index.php"><i class="fa-solid fa-right-from-bracket me-2"></i> Logout</a></li>
          </ul>
        </li>
      </ul>
    </div>
  </div>
</nav>

<!-- ✅ Main Content -->
<div class="container">
  <div class="card-box">
    <h3><i class="fa-solid fa-bell me-2"></i> Logs / Reminders</h3>

    <div class="table-responsive mt-3">
      <table class="table table-bordered align-middle text-center">
        <thead class="table-primary">
          <tr>
            <th><i class="fa-solid fa-user"></i> Name</th>
            <th><i class="fa-solid fa-pills"></i> Medicine</th>
            <th><i class="fa-solid fa-capsules"></i> Dosage</th>
            <th><i class="fa-solid fa-clock"></i> Frequency</th>
            <th><i class="fa-solid fa-clock"></i> Intake Time</th>
            <th><i class="fa-solid fa-check-circle"></i> Status</th>
          </tr>
        </thead>
        <tbody>
          <?php while($row = $result->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($row['fullname']) ?></td>
            <td><?= htmlspecialchars($row['medicine_name']) ?></td>
            <td><?= htmlspecialchars($row['dosage']) ?></td>
            <td><?= htmlspecialchars($row['frequency']) ?></td>
            <td><?= htmlspecialchars($row['intake_time']) ?></td>
            <td>
              <?php 
                $status = strtolower(trim($row['status'])); 
                if ($status === 'taken' || $status === '1') {
                    echo '<span class="badge bg-success"><i class="fa-solid fa-check"></i> Taken</span>';
                } elseif ($status === 'missed' || $status === '2') {
                    echo '<span class="badge bg-danger"><i class="fa-solid fa-xmark"></i> Missed</span>';
                } else {
                    echo '<span class="badge bg-warning text-dark"><i class="fa-solid fa-hourglass-half"></i> Pending</span>';
                }
              ?>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
