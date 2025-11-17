<?php
include 'config.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$userId = $_SESSION['user_id'];

// Kunin medicine name, intake time, status, at date kung kailan updated
$query = "SELECT m.medicine_name, t.intake_time, t.status, t.updated_at
          FROM medicine_times t
          JOIN medicines m ON m.id = t.medicine_id
          WHERE m.user_id = $userId
          ORDER BY t.intake_time ASC";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Medicine Reminders</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
/* Body + background */
body { 
    margin:0; padding:0; 
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
    background: url('img/3.jpg') no-repeat center center/cover; 
    background-attachment: fixed; 
    min-height:100vh; display:flex; flex-direction:column; position:relative;
}
body::before { 
    content:""; position:absolute; top:0; left:0; right:0; bottom:0; 
    background: linear-gradient(2deg, rgba(0,91,187,0.8), rgba(0,34,102,0.8)); 
    z-index:0;
}

/* Navbar */
.navbar { 
    background: linear-gradient(90deg, #0056b3, #00aaff) !important; 
    box-shadow:0 4px 10px rgba(0,0,0,0.3); z-index:1001; padding:15px 40px;
}
.navbar-brand { font-weight:bold; color:#fff !important; font-size:1.4rem; }
.navbar-nav .nav-link { 
    color:#fff !important; font-weight:600; font-size:1.1rem; margin-left:15px; transition:0.3s;
}
.navbar-nav .nav-link:hover { color:#ffd700 !important; }
#userDropdown i { font-size:1.8rem;}

/* Card design */
.card-glass { 
    background: rgba(255,255,255,0.15); 
    backdrop-filter: blur(15px); 
    border-radius:15px; 
    padding:25px; 
    margin-top:40px; 
    color:white; 
}
.table th, .table td { color:black; }

/* Buttons */
.btn-stop {
  background: #dc3545; color: white; border: none;
  border-radius: 6px; padding: 5px 12px;
}
.btn-stop:hover { background: #a71d2a; }
.btn-test {
  background: #198754; color: white; border: none;
  border-radius: 6px; padding: 8px 15px; margin-bottom: 15px;
}
.btn-test:hover { background: #146c43; }

/* SweetAlert hospital look */
.swal2-popup {
  border-radius: 12px !important;
  padding: 25px !important;
  border: 3px solid #ff0000 !important;
  box-shadow: 0 0 25px rgba(255,0,0,0.8), 0 0 25px rgba(0,0,255,0.6) !important;
  animation: flashing-border 1.2s infinite alternate;
}
.swal2-title { font-size: 1.4rem !important; color: #0d6efd !important; }
.swal2-html-container { font-size: 1rem !important; color: #333; }

/* 🔴🔵 Flashing alert effect */
@keyframes flashing-border {
  0% { box-shadow: 0 0 25px rgba(255,0,0,0.9), 0 0 20px rgba(0,0,255,0.3); border-color: #ff0000; }
  50% { box-shadow: 0 0 30px rgba(0,0,255,0.9), 0 0 25px rgba(255,0,0,0.3); border-color: #0000ff; }
  100% { box-shadow: 0 0 25px rgba(255,0,0,0.9), 0 0 20px rgba(0,0,255,0.3); border-color: #ff0000; }
}

/* Mobile responsiveness */
@media (max-width: 768px) {
  .card-glass { padding: 15px; }
  .table th, .table td { font-size: 0.9rem; }
  .btn-stop { padding: 4px 10px; font-size: 0.85rem; }
}
</style>
</head>
<body>
    <!-- Navbar -->
   <nav class="navbar navbar-expand-lg fixed-top">
<div class="container-fluid">
<a class="navbar-brand" href="userdashboard.php"><i class="fa-solid fa-pills"></i> PillPal</a>
<button class="navbar-toggler bg-light" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"><span class="navbar-toggler-icon"></span></button>
<div class="collapse navbar-collapse justify-content-end" id="navbarNav">
<ul class="navbar-nav">
<li class="nav-item"><a class="nav-link" href="userdashboard.php"><i class="fa-solid fa-home"></i> Home</a></li>
<li class="nav-item"><a class="nav-link" href="medicines.php"><i class="fa-solid fa-capsules"></i> Medicines</a></li>
<li class="nav-item"><a class="nav-link" href="dosage.php"><i class="fa-solid fa-clock"></i> Dosage & Time</a></li>
<li class="nav-item"><a class="nav-link active" href="reminder.php"><i class="fa-solid fa-bell"></i> Reminders</a></li>
<li class="nav-item"><a class="nav-link" href="logs.php"><i class="fa-solid fa-check-circle"></i> Logs</a></li>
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

    <!-- Content -->
    <div class="container my-5 pt-5">
        <div class="card-glass">
            <h3><i class="fa-solid fa-bell"></i> Medicine Reminders</h3>
            <p class="mb-4">The system will play an alarm until you confirm you've taken your medicine.</p>

            <div class="table-responsive">
                <table class="table table-hover align-middle table-bordered">
                   <thead class="table-light">
    <tr>
        <th><i class="fa-solid fa-pills"></i> Medicine</th>
        <th><i class="fa-solid fa-clock"></i> Time</th>
        <th><i class="fa-solid fa-calendar-days"></i> Date</th>
        <th><i class="fa-solid fa-clipboard-check"></i> Status</th>
        <th><i class="fa-solid fa-gear"></i> Action</th>
    </tr>
</thead>
<tbody>
    <?php while ($row = mysqli_fetch_assoc($result)) { ?>
    <tr>
        <td><?= htmlspecialchars($row['medicine_name']) ?></td>
        <td><?= date("h:i A", strtotime($row['intake_time'])) ?></td>
        <td>
            <?php 
            if (!empty($row['updated_at']) && ($row['status'] == 'Taken' || $row['status'] == 'Missed')) {
                echo date("F d, Y", strtotime($row['updated_at']));
            } else {
                echo '-';
            }
            ?>
        </td>
        <td>
            <?php if ($row['status'] == "Taken"): ?>
                <span class="badge bg-success">Taken</span>
            <?php elseif ($row['status'] == "Missed"): ?>
                <span class="badge bg-danger">Missed</span>
            <?php else: ?>
                <span class="badge bg-warning text-dark">Pending</span>
            <?php endif; ?>
        </td>
        <td>
            <button class="btn btn-sm btn-stop" onclick="stopAlarm(this)">
                <i class="fa-solid fa-stop"></i> Stop
            </button>
        </td>
    </tr>
    <?php } ?>
</tbody>

                </table>
            </div>
        </div>
    </div>

    <!-- Alarm sound -->
    <audio id="alarmSound" src="img/alarm.mp3" loop preload="auto"></audio>
    <?php include 'alarm.php'; ?>
   
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/js/all.min.js"></script>
<script src="js/reminder.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Add some interactive animations
  document.addEventListener('DOMContentLoaded', function() {
    // Animate stats cards on scroll
    const observerOptions = {
      threshold: 0.1,
      rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.style.opacity = '1';
          entry.target.style.transform = 'translateY(0)';
        }
      });
    }, observerOptions);

    // Animate stat cards
    const statCards = document.querySelectorAll('.stat-card');
    statCards.forEach((card, index) => {
      card.style.opacity = '0';
      card.style.transform = 'translateY(30px)';
      card.style.transition = `all 0.6s ease ${index * 0.1}s`;
      observer.observe(card);
    });

    // Animate quick actions
    const quickActions = document.querySelector('.quick-actions');
    quickActions.style.opacity = '0';
    quickActions.style.transform = 'translateY(30px)';
    quickActions.style.transition = 'all 0.6s ease 0.4s';
    
    setTimeout(() => {
      quickActions.style.opacity = '1';
      quickActions.style.transform = 'translateY(0)';
    }, 400);
  });
</script>
</body>
</html>
                                    