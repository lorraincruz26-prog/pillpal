<?php
session_start();
include 'config.php';

// ✅ Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$userId = $_SESSION['user_id'];

// ✅ Get user info
$query = $conn->prepare("SELECT fullname, email, role FROM users WHERE id = ?");
$query->bind_param("i", $userId);
$query->execute();
$result = $query->get_result();
$user = $result->fetch_assoc();

// ✅ Count totals
$medCount = $conn->query("SELECT COUNT(*) AS total FROM medicines WHERE user_id = '$userId'")->fetch_assoc()['total'];
$remCount = $conn->query("SELECT COUNT(*) AS total FROM medicine_times WHERE medicine_id IN (SELECT id FROM medicines WHERE user_id = '$userId')")->fetch_assoc()['total'];
$takenCount = $conn->query("SELECT COUNT(*) AS total FROM medicine_times WHERE status = 'Taken' AND medicine_id IN (SELECT id FROM medicines WHERE user_id = '$userId')")->fetch_assoc()['total'];
$missedCount = $conn->query("SELECT COUNT(*) AS total FROM medicine_times WHERE status = 'Missed' AND medicine_id IN (SELECT id FROM medicines WHERE user_id = '$userId')")->fetch_assoc()['total'];

// ✅ Fetch data for modals
$takenData = $conn->query("SELECT * FROM medicine_times WHERE status = 'Taken' AND medicine_id IN (SELECT id FROM medicines WHERE user_id = '$userId')");
$missedData = $conn->query("SELECT * FROM medicine_times WHERE status = 'Missed' AND medicine_id IN (SELECT id FROM medicines WHERE user_id = '$userId')");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Patient Dashboard</title>

  <!-- Bootstrap & FontAwesome -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">

  <style>
    :root {
      --primary: #0056b3;
      --primary-light: #4dabf7;
      --accent: #00aaff;
      --success: #28a745;
      --danger: #dc3545;
      --warning: #ffc107;
    }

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
    content:""; position:absolute; top:0; left:0; right:0; bottom:0;
    background: linear-gradient(2deg, rgba(0,91,187,0.8), rgba(0,34,102,0.8));
    z-index:0;
}
.navbar { background: linear-gradient(90deg, #0056b3, #00aaff) !important;
    box-shadow:0 4px 10px rgba(0,0,0,0.3); z-index:1001; padding:15px 40px;}
.navbar-brand { font-weight:bold; color:#fff !important; font-size:1.4rem; }
.navbar-nav .nav-link { color:#fff !important; font-weight:600; font-size:1.1rem; margin-left:15px; transition:0.3s; }
.navbar-nav .nav-link:hover { color:#ffd700 !important; }
#userDropdown i { font-size:18px; }

    .main-container {
      margin-top: 100px;
      position: relative;
      z-index: 1;
      padding: 20px;
    }

    .welcome-text {
      color: #fff;
      text-align: center;
      margin-bottom: 40px;
      animation: fadeIn 1s ease-in-out;
    }

    .stats-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 25px;
      margin-bottom: 40px;
    }
    @media (max-width: 992px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 576px) { .stats-grid { grid-template-columns: 1fr; } }

    .stat-card {
      background: rgba(255, 255, 255, 0.95);
      border-radius: 20px;
      padding: 30px;
      text-align: center;
      transition: all 0.3s ease;
      cursor: pointer;
    }
    .stat-card:hover {
      transform: translateY(-6px);
      box-shadow: 0 10px 25px rgba(0,0,0,0.15);
    }
    .stat-icon {
      width: 70px;
      height: 70px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 15px;
      font-size: 2rem;
    }
    .stat-card.medicines .stat-icon { background: linear-gradient(135deg, var(--primary), var(--primary-light)); color: white; }
    .stat-card.reminders .stat-icon { background: linear-gradient(135deg, var(--warning), #f97316); color: white; }
    .stat-card.taken .stat-icon { background: linear-gradient(135deg, var(--success), #22c55e); color: white; }
    .stat-card.missed .stat-icon { background: linear-gradient(135deg, var(--danger), #ef4444); color: white; }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(20px); }
      to { opacity: 1; transform: translateY(0); }
    }
  </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg fixed-top">
<div class="container-fluid">
<a class="navbar-brand" href="userdashboard.php"><i class="fa-solid fa-pills"></i> PillPal</a>
<button class="navbar-toggler bg-light" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
<span class="navbar-toggler-icon"></span>
</button>
<div class="collapse navbar-collapse justify-content-end" id="navbarNav">
<ul class="navbar-nav">
<li class="nav-item"><a class="nav-link" href="userdashboard.php"><i class="fa-solid fa-home"></i> Home</a></li>
<li class="nav-item"><a class="nav-link" href="medicines.php"><i class="fa-solid fa-capsules"></i> Medicines</a></li>
<li class="nav-item"><a class="nav-link" href="dosage.php"><i class="fa-solid fa-clock"></i> Dosage & Time</a></li>
<li class="nav-item"><a class="nav-link" href="reminder.php"><i class="fa-solid fa-bell"></i> Reminders</a></li>
<li class="nav-item"><a class="nav-link active" href="logs.php"><i class="fa-solid fa-check-circle"></i> Logs</a></li>
<li class="nav-item dropdown">
<a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
<i class="fa-solid fa-user-circle"></i></a>
<ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
<li><a class="dropdown-item" href="userprofile.php"><i class="fa-solid fa-gear me-2"></i> Settings</a></li>
<li><a class="dropdown-item text-danger" href="index.php"><i class="fa-solid fa-right-from-bracket me-2"></i> Logout</a></li>
</ul>
</li>
</ul>
</div>
</div>
</nav>

<!-- ✅ Main Section -->
<div class="main-container container">
  <div class="welcome-text">
    <h2>Welcome back, <?= htmlspecialchars($user['fullname']) ?> 👋</h2>
    <p>Here’s your medicine overview today</p>
  </div>

  <div class="stats-grid">
    <a href="medicines.php" style="text-decoration:none; color:inherit;">
      <div class="stat-card medicines">
        <div class="stat-icon"><i class="fa-solid fa-capsules"></i></div>
        <h3>Total Medicines</h3>
        <p class="stat-value"><?= $medCount ?></p>
        <div class="text-muted">Active medications</div>
      </div>
    </a>

    <a href="reminder.php" style="text-decoration:none; color:inherit;">
      <div class="stat-card reminders">
        <div class="stat-icon"><i class="fa-solid fa-bell"></i></div>
        <h3>Scheduled Reminders</h3>
        <p class="stat-value"><?= $remCount ?></p>
        <div class="text-muted">Daily reminders</div>
      </div>
    </a>

    <div class="stat-card taken" data-bs-toggle="modal" data-bs-target="#takenModal">
      <div class="stat-icon"><i class="fa-solid fa-check-circle"></i></div>
      <h3>Doses Taken</h3>
      <p class="stat-value"><?= $takenCount ?></p>
      <div class="text-muted">Completed doses</div>
    </div>

    <div class="stat-card missed" data-bs-toggle="modal" data-bs-target="#missedModal">
      <div class="stat-icon"><i class="fa-solid fa-times-circle"></i></div>
      <h3>Doses Missed</h3>
      <p class="stat-value"><?= $missedCount ?></p>
      <div class="text-muted">Needs attention</div>
    </div>
  </div>
</div>

<!-- ✅ Taken Modal -->
<div class="modal fade" id="takenModal" tabindex="-1">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title">Doses Taken</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <table class="table table-bordered align-middle">
          <thead class="table-success">
            <tr>
              <th>ID</th><th>Medicine ID</th><th>Medicine Name</th><th>Dosage</th><th>Frequency</th>
              <th>Category</th><th>Intake Time</th><th>Created At</th><th>Updated At</th><th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php while($row = $takenData->fetch_assoc()): ?>
            <tr>
              <td><?= $row['id'] ?></td>
              <td><?= $row['medicine_id'] ?></td>
              <td><?= htmlspecialchars($row['medicine_name']) ?></td>
              <td><?= htmlspecialchars($row['dosage']) ?></td>
              <td><?= htmlspecialchars($row['frequency']) ?></td>
              <td><?= htmlspecialchars($row['category']) ?></td>
              <td><?= htmlspecialchars($row['intake_time']) ?></td>
              <td><?= htmlspecialchars($row['created_at']) ?></td>
              <td><?= htmlspecialchars($row['updated_at']) ?></td>
              <td><span class="badge bg-success"><?= htmlspecialchars($row['status']) ?></span></td>
            </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- ✅ Missed Modal -->
<div class="modal fade" id="missedModal" tabindex="-1">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header bg-danger text-white">
        <h5 class="modal-title">Doses Missed</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <table class="table table-bordered align-middle">
          <thead class="table-danger">
            <tr>
              <th>ID</th><th>Medicine ID</th><th>Medicine Name</th><th>Dosage</th><th>Frequency</th>
              <th>Category</th><th>Intake Time</th><th>Created At</th><th>Updated At</th><th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php while($row = $missedData->fetch_assoc()): ?>
            <tr>
              <td><?= $row['id'] ?></td>
              <td><?= $row['medicine_id'] ?></td>
              <td><?= htmlspecialchars($row['medicine_name']) ?></td>
              <td><?= htmlspecialchars($row['dosage']) ?></td>
              <td><?= htmlspecialchars($row['frequency']) ?></td>
              <td><?= htmlspecialchars($row['category']) ?></td>
              <td><?= htmlspecialchars($row['intake_time']) ?></td>
              <td><?= htmlspecialchars($row['created_at']) ?></td>
              <td><?= htmlspecialchars($row['updated_at']) ?></td>
              <td><span class="badge bg-danger"><?= htmlspecialchars($row['status']) ?></span></td>
            </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- ✅ Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
