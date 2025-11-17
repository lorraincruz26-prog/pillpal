<?php
session_start();
include 'config.php';

// ✅ Check if logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// ✅ Get admin fullname securely
$userId = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT fullname FROM users WHERE id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
$admin = $result->fetch_assoc();
$stmt->close();

$fullname = $admin['fullname'] ?? 'Administrator';

// ✅ Delete medicine
if (isset($_GET['delete'])) {
    $medId = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM medicines WHERE id = ?");
    $stmt->bind_param("i", $medId);
    $stmt->execute();
    $stmt->close();
    header("Location: adminmedicines.php");
    exit();
}

// ✅ Update medicine
if (isset($_POST['update_medicine'])) {
    $medId = $_POST['id'];
    $name = $_POST['medicine_name'];
    $dosage = $_POST['dosage'];
    $frequency = $_POST['frequency'];
    $time = $_POST['time_of_intake'];
    $startDate = $_POST['start_date'];
    $endDate = $_POST['end_date'];
    $notes = $_POST['notes'];
    $category = $_POST['category'];

    $stmt = $conn->prepare("UPDATE medicines 
        SET medicine_name=?, dosage=?, frequency=?, time_of_intake=?, start_date=?, end_date=?, notes=?, category=? 
        WHERE id=?");
    $stmt->bind_param("ssssssssi", $name, $dosage, $frequency, $time, $startDate, $endDate, $notes, $category, $medId);
    $stmt->execute();
    $stmt->close();
    header("Location: adminmedicines.php");
    exit();
}

// ✅ Fetch medicines with user fullname
$query = "
    SELECT medicines.*, users.fullname 
    FROM medicines 
    INNER JOIN users ON medicines.user_id = users.id 
    ORDER BY medicines.created_at DESC
";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Medicines</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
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
            <li class="px-3 py-2 text-center">
              <strong><?= htmlspecialchars($fullname) ?></strong>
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

<!-- Main Content -->
<div class="container">
  <div class="card-box">
    <h3><i class="fa-solid fa-notes-medical me-2"></i> Manage Medicines</h3>

    <div class="table-responsive mt-3">
      <table class="table table-bordered align-middle text-center">
        <thead class="table-primary">
         <tr>
            <th><i class="fa-solid fa-user"></i> Name</th>
            <th><i class="fa-solid fa-pills"></i> Medicine</th>
            <th><i class="fa-solid fa-capsules"></i> Dosage</th>
            <th><i class="fa-solid fa-clock"></i> Frequency</th>
            <th><i class="fa-solid fa-clock"></i> Time</th>
            <th><i class="fa-solid fa-calendar-days"></i> Start</th>
            <th><i class="fa-solid fa-calendar-days"></i> End</th>
            <th><i class="fa-solid fa-note-sticky"></i> Notes</th>
            <th><i class="fa-solid fa-tags"></i> Category</th>
            <th><i class="fa-solid fa-gear"></i> Actions</th>
         </tr>
        </thead>
        <tbody>
<?php while ($row = $result->fetch_assoc()): ?>
<tr>
  <td><?= htmlspecialchars($row['fullname']) ?></td>
  <td><?= htmlspecialchars($row['medicine_name']) ?></td>
  <td><?= htmlspecialchars($row['dosage']) ?></td>
  <td><?= htmlspecialchars($row['frequency']) ?></td>
  <td><?= htmlspecialchars($row['time_of_intake']) ?></td>
  <td><?= htmlspecialchars($row['start_date']) ?></td>
  <td><?= htmlspecialchars($row['end_date']) ?></td>
  <td><?= htmlspecialchars($row['notes']) ?></td>
  <td><?= htmlspecialchars($row['category']) ?></td>
  <td>
    <button class="btn btn-sm btn-warning editBtn" 
            data-id="<?= $row['id'] ?>"
            data-name="<?= htmlspecialchars($row['medicine_name']) ?>"
            data-dosage="<?= htmlspecialchars($row['dosage']) ?>"
            data-frequency="<?= htmlspecialchars($row['frequency']) ?>"
            data-time="<?= htmlspecialchars($row['time_of_intake']) ?>"
            data-start="<?= htmlspecialchars($row['start_date']) ?>"
            data-end="<?= htmlspecialchars($row['end_date']) ?>"
            data-notes="<?= htmlspecialchars($row['notes']) ?>"
            data-category="<?= htmlspecialchars($row['category']) ?>">
      <i class="fa-solid fa-pen"></i>
    </button>
    <a href="adminmedicines.php?delete=<?= $row['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this medicine?')">
      <i class="fa-solid fa-trash"></i>
    </a>
  </td>
</tr>
<?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Edit Medicine Modal -->
<div class="modal fade" id="editMedicineModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <form method="POST" action="adminmedicines.php" class="modal-content">
      <div class="modal-header bg-primary text-dark">
        <h5 class="modal-title"><i class="fa-solid fa-pen"></i> Edit Medicine</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="id" id="editId">
        <div class="row g-3">
          <div class="col-md-6">
            <label><i class="fa-solid fa-pills"></i> Medicine Name</label>
            <input type="text" class="form-control" name="medicine_name" id="editName" required>
          </div>
          <div class="col-md-6">
            <label><i class="fa-solid fa-capsules"></i> Dosage</label>
            <input type="text" class="form-control" name="dosage" id="editDosage" required>
          </div>
          <div class="col-md-6">
            <label><i class="fa-solid fa-clock"></i> Frequency</label>
            <input type="text" class="form-control" name="frequency" id="editFrequency" required>
          </div>
          <div class="col-md-6">
            <label><i class="fa-solid fa-clock"></i> Time of Intake</label>
            <input type="time" class="form-control" name="time_of_intake" id="editTime" required>
          </div>
          <div class="col-md-6">
            <label><i class="fa-solid fa-calendar-day"></i> Start Date</label>
            <input type="date" class="form-control" name="start_date" id="editStart" required>
          </div>
          <div class="col-md-6">
            <label><i class="fa-solid fa-calendar-check"></i> End Date</label>
            <input type="date" class="form-control" name="end_date" id="editEnd">
          </div>
          <div class="col-md-12">
            <label><i class="fa-solid fa-note-sticky"></i> Notes</label>
            <textarea class="form-control" name="notes" id="editNotes"></textarea>
          </div>
          <div class="col-md-6">
            <label><i class="fa-solid fa-tags"></i> Category</label>
            <select class="form-select" name="category" id="editCategory">
              <option value="">-- Select --</option>
              <option>Tablet</option>
              <option>Capsule</option>
              <option>Syrup</option>
              <option>Injection</option>
            </select>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i class="fa-solid fa-xmark"></i> Cancel</button>
        <button type="submit" name="update_medicine" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Save</button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll(".editBtn").forEach(btn => {
  btn.addEventListener("click", function() {
    document.getElementById("editId").value = this.dataset.id;
    document.getElementById("editName").value = this.dataset.name;
    document.getElementById("editDosage").value = this.dataset.dosage;
    document.getElementById("editFrequency").value = this.dataset.frequency;
    document.getElementById("editTime").value = this.dataset.time;
    document.getElementById("editStart").value = this.dataset.start;
    document.getElementById("editEnd").value = this.dataset.end;
    document.getElementById("editNotes").value = this.dataset.notes;
    document.getElementById("editCategory").value = this.dataset.category;

    new bootstrap.Modal(document.getElementById("editMedicineModal")).show();
  });
});
</script>

</body>
</html>
