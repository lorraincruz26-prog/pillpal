<?php
session_start();
include 'config.php';

// ✅ Check admin login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// ✅ Get admin info
$userId = $_SESSION['user_id'];
$admin = $conn->query("SELECT fullname FROM users WHERE id = $userId")->fetch_assoc();

// ✅ Query counts
$totalUsers = $conn->query("SELECT COUNT(*) as total FROM users")->fetch_assoc()['total'];
$totalMedicines = $conn->query("SELECT COUNT(*) as total FROM medicines")->fetch_assoc()['total'];
$totalReminders = $conn->query("SELECT COUNT(*) as total FROM medicine_times")->fetch_assoc()['total'];
$totalTaken = $conn->query("SELECT COUNT(*) as total FROM medicine_times WHERE status = 'Taken'")->fetch_assoc()['total'];
$totalMissed = $conn->query("SELECT COUNT(*) as total FROM medicine_times WHERE status = 'Missed'")->fetch_assoc()['total'];

// ✅ Users breakdown (by role)
$userRoles = $conn->query("SELECT role, COUNT(*) as total FROM users GROUP BY role");
$roleLabels = [];
$roleCounts = [];
while ($row = $userRoles->fetch_assoc()) {
    $roleLabels[] = $row['role'];
    $roleCounts[] = $row['total'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard</title>

  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- FontAwesome -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
  <!-- Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

  <style>
    body { 
      margin:0; padding:0; 
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
      background: url('img/3.jpg') no-repeat center center/cover; 
      background-attachment: fixed; 
      min-height:100vh; display:flex; flex-direction:column; 
      position:relative;
    }
    body::before { 
      content:""; position:absolute; top:0; left:0; right:0; bottom:0; 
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
    .navbar-nav .nav-link:hover { color:#ffd700 !important; }
    #userDropdown i { font-size:1.8rem; }

    .container { margin-top: 120px; position: relative; z-index: 1; }

    .welcome-box {
      background: rgba(255,255,255,0.9);
      border-radius: 15px;
      padding: 20px 30px;
      margin-bottom: 30px;
      text-align: center;
      box-shadow: 0 8px 20px rgba(0,0,0,0.2);
    }
    .welcome-box h3 { font-weight: bold; color: #0056b3; }

    .stat-card {
      background: rgba(255,255,255,0.95);
      border-radius: 15px;
      padding: 25px;
      text-align: center;
      box-shadow: 0 8px 20px rgba(0,0,0,0.2);
      transition: 0.3s;
      height: 100%;
      min-height: 200px;
      display: flex;
      flex-direction: column;
      justify-content: center;
    }
    .stat-card:hover { transform: translateY(-8px); cursor: pointer; }
    .stat-card i { font-size: 40px; margin-bottom: 10px; color: #0056b3; }
    .stat-value { font-size: 2rem; font-weight: bold; }

    .chart-card {
      background: rgba(255,255,255,0.95);
      border-radius: 15px;
      padding: 20px;
      box-shadow: 0 8px 20px rgba(0,0,0,0.2);
      height: 400px;
      display: flex;
      flex-direction: column;
      justify-content: center;
    }
  </style>
</head>
<body>

<!-- ✅ Navbar -->
<nav class="navbar navbar-expand-lg fixed-top">
  <div class="container-fluid">
    <a class="navbar-brand" href="admindashboard.php"><i class="fa-solid fa-pills"></i> PillPal</a>
    <button class="navbar-toggler bg-light" type="button" data-bs-toggle="collapse" data-bs-target="#adminNavbar">
      <span class="navbar-toggler-icon"></span>
    </button>
    
    <div class="collapse navbar-collapse justify-content-end" id="adminNavbar">
      <ul class="navbar-nav">
        <li class="nav-item"><a class="nav-link" href="admindashboard.php"><i class="fa-solid fa-home"></i> Home</a></li>
        <li class="nav-item"><a class="nav-link" href="users.php"><i class="fa-solid fa-users"></i> Users</a></li>
        <li class="nav-item"><a class="nav-link" href="adminmedicines.php"><i class="fa-solid fa-capsules"></i> Medicines</a></li>
        <li class="nav-item"><a class="nav-link" href="reports.php"><i class="fa-solid fa-chart-line"></i> Reports</a></li>
        <li class="nav-item"><a class="nav-link" href="adminlogs.php"><i class="fa-solid fa-bell"></i> Logs/Reminders</a></li>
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

<!-- ✅ Dashboard -->
<div class="container">
  <div class="welcome-box">
    <h3>👋 Welcome back, <?= htmlspecialchars($admin['fullname']); ?>!</h3>
    <p>Here’s an overview of today’s activity.</p>
  </div>

  <div class="row g-4">
    <div class="col-md-2 col-sm-6">
      <a href="users.php" class="text-decoration-none text-dark">
        <div class="stat-card">
          <i class="fa-solid fa-users"></i>
          <h6>Total Users</h6>
          <p class="stat-value"><?= $totalUsers ?></p>
        </div>
      </a>
    </div>

    <div class="col-md-2 col-sm-6">
      <a href="adminmedicines.php" class="text-decoration-none text-dark">
        <div class="stat-card">
          <i class="fa-solid fa-capsules"></i>
          <h6>Total Medicines</h6>
          <p class="stat-value"><?= $totalMedicines ?></p>
        </div>
      </a>
    </div>

    <div class="col-md-2 col-sm-6">
      <a href="adminlogs.php" class="text-decoration-none text-dark">
        <div class="stat-card">
          <i class="fa-solid fa-bell"></i>
          <h6>Reminders</h6>
          <p class="stat-value"><?= $totalReminders ?></p>
        </div>
      </a>
    </div>

    <!-- ✅ Taken Doses Modal Trigger -->
    <div class="col-md-3 col-sm-6">
      <div class="stat-card" data-bs-toggle="modal" data-bs-target="#takenModal">
        <i class="fa-solid fa-check-circle text-success"></i>
        <h6>Taken Doses</h6>
        <p class="stat-value"><?= $totalTaken ?></p>
      </div>
    </div>

    <!-- ✅ Missed Doses Modal Trigger -->
    <div class="col-md-3 col-sm-6">
      <div class="stat-card" data-bs-toggle="modal" data-bs-target="#missedModal">
        <i class="fa-solid fa-times-circle text-danger"></i>
        <h6>Missed Doses</h6>
        <p class="stat-value"><?= $totalMissed ?></p>
      </div>
    </div>
  </div>

  <!-- ✅ Charts -->
  <div class="row g-4 mt-4">
    <div class="col-md-6">
      <div class="chart-card">
        <h5><i class="fa-solid fa-chart-pie me-2"></i> Taken vs Missed</h5>
        <canvas id="takenMissedChart"></canvas>
      </div>
    </div>

    <div class="col-md-6">
      <div class="chart-card">
        <h5><i class="fa-solid fa-chart-column me-2"></i> Users by Role</h5>
        <canvas id="usersChart"></canvas>
      </div>
    </div>
  </div>
</div>

<!-- ✅ Taken Modal -->
<div class="modal fade" id="takenModal" tabindex="-1" aria-labelledby="takenModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title" id="takenModalLabel"><i class="fa-solid fa-check-circle me-2"></i>Taken Doses</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <table class="table table-bordered table-striped text-center align-middle">
          <thead class="table-success">
            <tr>
              <th>ID</th>
              <th>Medicine ID</th>
              <th>Medicine Name</th>
              <th>Dosage</th>
              <th>Frequency</th>
              <th>Category</th>
              <th>Intake Time</th>
              <th>Created At</th>
              <th>Updated At</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php
            $takenList = $conn->query("SELECT * FROM medicine_times WHERE status='Taken'");
            while ($row = $takenList->fetch_assoc()):
            ?>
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
              <td><span class="badge bg-success"><?= $row['status'] ?></span></td>
            </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- ✅ Missed Modal -->
<div class="modal fade" id="missedModal" tabindex="-1" aria-labelledby="missedModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-danger text-white">
        <h5 class="modal-title" id="missedModalLabel"><i class="fa-solid fa-times-circle me-2"></i>Missed Doses</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <table class="table table-bordered table-striped text-center align-middle">
          <thead class="table-danger">
            <tr>
              <th>ID</th>
              <th>Medicine ID</th>
              <th>Medicine Name</th>
              <th>Dosage</th>
              <th>Frequency</th>
              <th>Category</th>
              <th>Intake Time</th>
              <th>Created At</th>
              <th>Updated At</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php
            $missedList = $conn->query("SELECT * FROM medicine_times WHERE status='Missed'");
            while ($row = $missedList->fetch_assoc()):
            ?>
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
              <td><span class="badge bg-danger"><?= $row['status'] ?></span></td>
            </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const takenMissedCtx = document.getElementById('takenMissedChart').getContext('2d');
new Chart(takenMissedCtx, {
    type: 'doughnut',
    data: {
        labels: ['Taken', 'Missed'],
        datasets: [{
            data: [<?= $totalTaken ?>, <?= $totalMissed ?>],
            backgroundColor: ['#28a745', '#dc3545'],
        }]
    },
    options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
});

const usersCtx = document.getElementById('usersChart').getContext('2d');
new Chart(usersCtx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($roleLabels) ?>,
        datasets: [{
            label: 'Users',
            data: <?= json_encode($roleCounts) ?>,
            backgroundColor: '#007bff'
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true } }
    }
});
</script>
</body>
</html>
