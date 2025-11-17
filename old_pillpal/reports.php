<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Fetch admin info for dropdown
$adminId = $_SESSION['user_id'];
$adminStmt = $conn->prepare("SELECT fullname FROM users WHERE id = ?");
$adminStmt->bind_param("i", $adminId);
$adminStmt->execute();
$adminResult = $adminStmt->get_result();
$admin = $adminResult->fetch_assoc();

// Fetch medicines and their intake times
$query = "
    SELECT 
        u.fullname,
        m.medicine_name,
        m.dosage,
        m.frequency,
        m.time_of_intake,
        m.start_date,
        m.end_date,
        m.notes,
        m.reminder_type,
        m.category,
        t.intake_time,
        t.status
    FROM medicines m
    LEFT JOIN medicine_times t 
        ON m.id = t.medicine_id
    LEFT JOIN users u 
        ON m.user_id = u.id
    ORDER BY u.fullname, m.medicine_name, t.intake_time
";

$result = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Medicines Reports</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
  <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.3.6/css/buttons.bootstrap5.min.css">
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
        z-index:1001; padding:15px 20px;
      }
      .navbar-brand { font-weight:bold; color:#fff !important; font-size:1.2rem; }
      .navbar-nav .nav-link { color:#fff !important; font-weight:500; font-size:1rem; margin-left:10px; transition:0.3s; }
      .navbar-nav .nav-link i { font-size:1rem; margin-right:4px; }
      .navbar-nav .nav-link:hover { color:#ffd700 !important; }
      #userDropdown i { font-size:1.5rem; }
      .container { margin-top: 100px; position: relative; z-index: 1; }
      .card { background: rgba(255, 255, 255, 0.95); border-radius: 20px; padding: 20px; box-shadow: 0 8px 25px rgba(0,0,0,0.3); }
      .card h3 { font-weight: bold; color: #010203ff; }
      .table { border-radius: 12px; overflow: hidden; }
      .table thead { background: linear-gradient(90deg, #0056b3, #00aaff); color: #fff; }
      .table tbody tr:hover { background-color: #f1f7ff; transition: 0.3s; }
      .badge { padding: 6px 10px; font-size: 0.8rem; border-radius: 10px; }
      .dt-buttons .btn { 
        background: #0056b3 !important; 
        color: #fff !important; 
        border-radius: 8px; 
        margin-right: 5px; 
        font-weight: 600; 
        display: flex; 
        align-items: center; 
        justify-content: center; 
        flex-wrap: nowrap;
      }
      .dt-buttons .btn i { margin-right: 5px; }
      .dt-buttons .btn:hover { background: #003d80 !important; }

      /* Responsive table scroll */
      .table-responsive {
          overflow-x: auto;
      }
      .table th, .table td {
          white-space: nowrap; /* prevent wrapping */
          min-width: 120px; 
      }
      .table-responsive::-webkit-scrollbar {
          height: 8px;
      }
      .table-responsive::-webkit-scrollbar-thumb {
          background: #0056b3;
          border-radius: 4px;
      }
      .table-responsive::-webkit-scrollbar-track {
          background: #f1f1f1;
      }
      /* Adjust table font on small screens */
      @media (max-width: 768px) {
          .table th, .table td { font-size: 0.85rem; padding: 6px 8px; }
          .navbar-brand { font-size:1rem; }
          .navbar-nav .nav-link { font-size:0.9rem; margin-left:5px; }
      }
  </style>
</head>
<body>
<nav class="navbar navbar-expand-lg fixed-top">
  <div class="container-fluid">
    <a class="navbar-brand" href="userdashboard.php"><i class="fa-solid fa-pills"></i> PillPal</a>
    <button class="navbar-toggler text-white" type="button" data-bs-toggle="collapse" data-bs-target="#adminNavbar">
      <i class="fa-solid fa-bars"></i>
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

<div class="container">
  <div class="card">
    <h3><i class="fa-solid fa-chart-line me-2"></i> Medicines Reports</h3>
    <hr>
    <div class="table-responsive">
      <table id="reportTable" class="table table-bordered table-striped align-middle text-center">
        <thead>
          <tr>
            <th><i class="fas fa-user"></i> Full Name</th>
            <th><i class="fas fa-pills"></i> Medicine</th>
            <th><i class="fas fa-tablets"></i> Dosage</th>
            <th><i class="fas fa-clock"></i> Frequency</th>
            <th><i class="fas fa-hourglass-start"></i> Time of Intake</th>
            <th><i class="fas fa-calendar-alt"></i> Start Date</th>
            <th><i class="fas fa-calendar-check"></i> End Date</th>
            <th><i class="fas fa-sticky-note"></i> Notes</th>
            <th><i class="fas fa-bell"></i> Reminder Type</th>
            <th><i class="fas fa-tags"></i> Category</th>
            <th><i class="fas fa-clock"></i> Intake Time</th>
            <th><i class="fas fa-check-circle"></i> Status</th>
          </tr>
        </thead>
        <tbody>
          <?php while($row = $result->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($row['fullname']) ?></td>
            <td><?= htmlspecialchars($row['medicine_name']) ?></td>
            <td><?= htmlspecialchars($row['dosage']) ?></td>
            <td><?= htmlspecialchars($row['frequency']) ?></td>
            <td><?= htmlspecialchars($row['time_of_intake']) ?></td>
            <td><?= htmlspecialchars($row['start_date']) ?></td>
            <td><?= htmlspecialchars($row['end_date']) ?></td>
            <td><?= htmlspecialchars($row['notes']) ?></td>
            <td><?= htmlspecialchars($row['reminder_type']) ?></td>
            <td><?= htmlspecialchars($row['category']) ?></td>
            <td><?= htmlspecialchars($row['intake_time']) ?></td>
            <td>
              <?php 
                $status = strtolower(trim($row['status'])); 
                if ($status === 'taken' || $status === '1') {
                    echo '<span class="badge bg-success"><i class="fa-solid fa-check"></i> Taken</span>';
                } elseif ($status === 'missed' || $status === '2') {
                    echo '<span class="badge bg-danger"><i class="fa-solid fa-xmark"></i> Missed</span>';
                } else {
                    echo '<span class="badge bg-secondary"><i class="fa-solid fa-hourglass-half"></i> Pending</span>';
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

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.bootstrap5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.html5.min.js"></script>
<script>
$(document).ready(function() {
    $('#reportTable').DataTable({
        dom: 'Bfrtip',
        buttons: [
            { 
                extend: 'excelHtml5', 
                text: '<i class="fa-solid fa-file-excel me-2"></i> Export to Excel',
                className: 'btn btn-success',
                title: 'Medicines_Report',
                filename: 'Medicines_Report_' + new Date().toISOString().slice(0,10),
                exportOptions: { columns: ':visible' }
            }
        ],
        pageLength: 10,
        responsive: true
    });
});
</script>
</body>
</html>
