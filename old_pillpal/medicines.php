<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$userId = $_SESSION['user_id'];

// Add medicine
if (isset($_POST['add_medicine'])) {
    $name = $_POST['medicineName'];
    $dosage = $_POST['dosage'];
    $frequency = $_POST['frequency'];
    $time = $_POST['time'];
    $startDate = $_POST['startDate'];
    $endDate = $_POST['endDate'];
    $notes = $_POST['notes'];
    $reminder = $_POST['reminder_type'];
    $category = $_POST['category'];

    $stmt = $conn->prepare("INSERT INTO medicines 
        (user_id, medicine_name, dosage, frequency, time_of_intake, start_date, end_date, notes, reminder_type, category)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssssssss", $userId, $name, $dosage, $frequency, $time, $startDate, $endDate, $notes, $reminder, $category);
    $stmt->execute();
    $stmt->close();
    header("Location: medicines.php");
    exit();
}

// Delete medicine
if (isset($_GET['delete'])) {
    $medId = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM medicines WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $medId, $userId);
    $stmt->execute();
    $stmt->close();
    header("Location: medicines.php");
    exit();
}

// Update medicine
if (isset($_POST['update_medicine'])) {
    $medId = $_POST['edit_id'];
    $name = $_POST['medicineName'];
    $dosage = $_POST['dosage'];
    $frequency = $_POST['frequency'];
    $time = $_POST['time'];
    $startDate = $_POST['startDate'];
    $endDate = $_POST['endDate'];
    $notes = $_POST['notes'];
    $reminder = $_POST['reminder_type'];
    $category = $_POST['category'];

    $stmt = $conn->prepare("UPDATE medicines SET medicine_name=?, dosage=?, frequency=?, time_of_intake=?, start_date=?, end_date=?, notes=?, reminder_type=?, category=? WHERE id=? AND user_id=?");
    $stmt->bind_param("sssssssssii", $name, $dosage, $frequency, $time, $startDate, $endDate, $notes, $reminder, $category, $medId, $userId);
    $stmt->execute();
    $stmt->close();
    header("Location: medicines.php");
    exit();
}

// Fetch medicines
$stmt = $conn->prepare("SELECT * FROM medicines WHERE user_id = ? ORDER BY start_date DESC");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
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
    margin:0; 
    padding:0; 
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
    background: url('img/3.jpg') no-repeat center center/cover; 
    background-attachment: fixed; 
    min-height:100vh; 
    display:flex; 
    flex-direction:column; 
    position:relative;
}
body::before { 
    content:""; 
    position:absolute; 
    top:0; 
    left:0; 
    right:0; 
    bottom:0; 
    background: linear-gradient(2deg, rgba(0,91,187,0.8), rgba(0,34,102,0.8)); 
    z-index:0;
}
.navbar { 
    background: linear-gradient(90deg, #0056b3, #00aaff) !important; 
    box-shadow:0 4px 10px rgba(0,0,0,0.3); 
    z-index:1001; 
    padding:15px 40px;
}
.navbar-brand { 
    font-weight:bold; 
    color:#fff !important; 
    font-size:1.4rem;
}
.navbar-nav .nav-link { 
    color:#fff !important; 
    font-weight:600; 
    font-size:1.1rem; 
    margin-left:15px; 
    transition:0.3s;
}
.navbar-nav .nav-link i { 
    font-size:1.2rem; 
    margin-right:6px;
}
.navbar-nav .nav-link:hover { 
    color:#ffd700 !important;
}
#userDropdown i { 
    font-size:1.8rem;
}
.container { 
    margin-top:120px; 
    position:relative; 
    z-index:1; 
    color:white;
}
.card-glass { 
    background: rgba(255,255,255,0.15); 
    backdrop-filter: blur(15px); 
    border-radius:15px; 
    padding:25px; 
    border:none; 
    box-shadow:0 10px 25px rgba(0,0,0,0.4);
}
.table { 
    color:white; 
    font-size:0.9rem;
}
.table thead { 
    background: rgba(0,123,255,0.5);
}
.btn-add { 
    background:#4cafef; 
    border:none; 
    color:white;
}
.btn-add:hover { 
    background:#0077cc;
}
.btn-edit { 
    background:#ffc107; 
    border:none; 
    color:black;
}
.btn-edit:hover { 
    background:#e0a800; 
    color:white;
}
.btn-delete { 
    background:#dc3545; 
    border:none; 
    color:white;
}
.btn-delete:hover { 
    background:#a71d2a;
}
.dropdown-menu { 
    background: rgba(255,255,255,0.95); 
    border-radius:10px; 
    border:none;
}
.dropdown-menu a { 
    color:#333; 
    font-weight:500; 
    font-size:1rem; 
    transition:0.3s;
}
.dropdown-menu a:hover { 
    background:#f1f1f1; 
    color:#0056b3;
}
/* Modal styling fixes */
.modal {
    z-index: 1060 !important;
}

.modal-backdrop {
    z-index: 1050 !important;
}

/* Ensure modals don't interfere with each other */
.modal.fade {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
}
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg fixed-top">
<div class="container-fluid">
<a class="navbar-brand" href="userdashboard.php"><i class="fa-solid fa-pills"></i> PillPal</a>
<button class="navbar-toggler bg-light" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"><span class="navbar-toggler-icon"></span></button>
<div class="collapse navbar-collapse justify-content-end" id="navbarNav">
<ul class="navbar-nav">
<li class="nav-item"><a class="nav-link" href="userdashboard.php"><i class="fa-solid fa-home"></i> Home</a></li>
<li class="nav-item"><a class="nav-link" href="medicines.php"><i class="fa-solid fa-capsules"></i> Medicines</a></li>
<li class="nav-item"><a class="nav-link" href="dosage.php"><i class="fa-solid fa-clock"></i> Dosage & Time</a></li>
<li class="nav-item"><a class="nav-link" href="reminder.php"><i class="fa-solid fa-bell"></i> Reminders</a></li>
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

<div class="container">
<div class="card-glass">
<h3><i class="fa-solid fa-capsules"></i> Manage Medicines</h3>
<p>Users can manage their list of medicines.</p>
<button class="btn btn-add mb-3" data-bs-toggle="modal" data-bs-target="#addMedicineModal"><i class="fa-solid fa-plus"></i> Add Medicine</button>

<div class="table-responsive">
<table class="table table-hover align-middle">
<thead>
<tr>
 <th><i class="fa-solid fa-pills"></i> Medicine Name</th>
            <th><i class="fa-solid fa-capsules"></i> Dosage</th>
            <th><i class="fa-solid fa-clock"></i> Frequency</th>
            <th><i class="fa-solid fa-clock"></i> Time of Intake</th>
            <th><i class="fa-solid fa-calendar-days"></i> Start Date</th>
            <th><i class="fa-solid fa-calendar-days"></i> End Date</th>
            <th><i class="fa-solid fa-note-sticky"></i> Notes</th>
            <!-- <th><i class="fa-solid fa-bell"></i> Reminder Type</th> -->
            <th><i class="fa-solid fa-tags"></i> Category</th>
            <th><i class="fa-solid fa-gear"></i> Actions</th>
</tr>
</thead>
<tbody>
<?php 
while ($row = mysqli_fetch_assoc($result)) { 
?>
<tr>
<td><?= htmlspecialchars($row['medicine_name']) ?></td>
<td><?= htmlspecialchars($row['dosage']) ?></td>
<td><?= htmlspecialchars($row['frequency']) ?></td>
<td><?= htmlspecialchars($row['time_of_intake']) ?></td>
<td><?= htmlspecialchars($row['start_date']) ?></td>
<td><?= htmlspecialchars($row['end_date']) ?></td>
<td><?= htmlspecialchars($row['notes']) ?></td>
<!-- <td><?= htmlspecialchars($row['reminder_type']) ?></td> -->
<td><?= htmlspecialchars($row['category']) ?></td>
<td>
<button class="btn btn-sm btn-edit" data-bs-toggle="modal" data-bs-target="#editMedicineModal" 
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
<a href="medicines.php?delete=<?= $row['id'] ?>" class="btn btn-sm btn-delete" onclick="return confirm('Delete this medicine?')"><i class="fa-solid fa-trash"></i></a>
</td>
</tr>
<?php } ?>
</tbody>
</table>
</div>
</div>
</div>

<!-- Add Medicine Modal -->
<div class="modal fade" id="addMedicineModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content text-dark">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title"><i class="fa-solid fa-plus"></i> Add Medicine</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form method="POST">
          <div class="row g-3">
            <div class="col-md-6">
              <label>Medicine Name</label>
              <input type="text" class="form-control" name="medicineName" placeholder="Enter medicine name" required>
            </div>
            <div class="col-md-6">
              <label>Dosage</label>
              <input type="text" class="form-control" name="dosage" placeholder="Enter dosage (e.g., 500mg)" required>
            </div>
            <div class="col-md-6">
              <label>Frequency</label>
              <input type="text" class="form-control" name="frequency" placeholder="Enter frequency (e.g., 2x/day)" required>
            </div>
            <div class="col-md-6">
              <label>Time of Intake</label>
              <input type="time" class="form-control" name="time" required>
            </div>
            <div class="col-md-6">
              <label>Start Date</label>
              <input type="date" class="form-control" name="startDate" required>
            </div>
            <div class="col-md-6">
              <label>End Date</label>
              <input type="date" class="form-control" name="endDate" placeholder="Optional">
            </div>
            <div class="col-md-12">
              <label>Notes</label>
              <textarea class="form-control" name="notes" placeholder="Enter any notes or instructions"></textarea>
            </div>
            <!-- <div class="col-md-6">
              <label>Reminder Type</label>
              <select class="form-select" name="reminder_type" required>
                <option value="">-- Select Reminder --</option>
                <option>Alarm Sound</option>
                <option>Vibration</option>
                <option>Pop-up Notification</option>
              </select>
            </div> -->
            <div class="col-md-6">
              <label>Category</label>
              <select class="form-select" name="category">
                <option value="">-- Select Category --</option>
                <option>Tablet</option>
                <option>Capsule</option>
                <option>Syrup</option>
                <option>Injection</option>
              </select>
            </div>
          </div>
          <div class="mt-3">
            <button type="submit" name="add_medicine" class="btn btn-primary w-100">
              <i class="fa-solid fa-floppy-disk"></i> Save
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>


<!-- Single Edit Medicine Modal -->
<div class="modal fade" id="editMedicineModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content text-dark">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title"><i class="fa-solid fa-pen"></i> Edit Medicine</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form method="POST">
          <input type="hidden" name="edit_id" id="edit_id">
          <div class="row g-3">
            <div class="col-md-6">
              <label>Medicine Name</label>
              <input type="text" class="form-control" name="medicineName" id="edit_medicineName" placeholder="Enter medicine name" required>
            </div>
            <div class="col-md-6">
              <label>Dosage</label>
              <input type="text" class="form-control" name="dosage" id="edit_dosage" placeholder="Enter dosage (e.g., 500mg)" required>
            </div>
            <div class="col-md-6">
              <label>Frequency</label>
              <input type="text" class="form-control" name="frequency" id="edit_frequency" placeholder="Enter frequency (e.g., 2x/day)" required>
            </div>
            <div class="col-md-6">
              <label>Time of Intake</label>
              <input type="time" class="form-control" name="time" id="edit_time" required>
            </div>
            <div class="col-md-6">
              <label>Start Date</label>
              <input type="date" class="form-control" name="startDate" id="edit_startDate" required>
            </div>
            <div class="col-md-6">
              <label>End Date</label>
              <input type="date" class="form-control" name="endDate" id="edit_endDate" placeholder="Optional">
            </div>
            <div class="col-md-12">
              <label>Notes</label>
              <textarea class="form-control" name="notes" id="edit_notes" placeholder="Enter any notes or instructions"></textarea>
            </div>
            <!-- <div class="col-md-6">
              <label>Reminder Type</label>
              <select class="form-select" name="reminder_type" id="edit_reminder_type" required>
                <option value="">-- Select Reminder --</option>
                <option value="Alarm">Alarm Sound</option>
                <option value="Vibration">Vibration</option>
                <option value="Popup">Pop-up Notification</option>
              </select>
            </div> -->
            <div class="col-md-6">
              <label>Category</label>
              <select class="form-select" name="category" id="edit_category">
                <option value="">-- Select Category --</option>
                <option value="Tablet">Tablet</option>
                <option value="Capsule">Capsule</option>
                <option value="Syrup">Syrup</option>
                <option value="Injection">Injection</option>
              </select>
            </div>
          </div>
          <div class="mt-3">
            <button type="submit" name="update_medicine" class="btn btn-primary w-100">
              <i class="fa-solid fa-floppy-disk"></i> Update
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
 <!-- Alarm sound -->
    <audio id="alarmSound" src="img/alarm.mp3" loop preload="auto"></audio>
    <?php include 'alarm.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/js/all.min.js"></script>
<script src="js/reminder.js"></script>
<script>
// JavaScript to populate the edit modal with data
document.addEventListener('DOMContentLoaded', function() {
    const editModal = document.getElementById('editMedicineModal');
    
    editModal.addEventListener('show.bs.modal', function(event) {
        const button = event.relatedTarget;
        
        // Extract data from button attributes
        const id = button.getAttribute('data-id');
        const name = button.getAttribute('data-name');
        const dosage = button.getAttribute('data-dosage');
        const frequency = button.getAttribute('data-frequency');
        const time = button.getAttribute('data-time');
        const startDate = button.getAttribute('data-start');
        const endDate = button.getAttribute('data-end');
        const notes = button.getAttribute('data-notes');
        const reminder = button.getAttribute('data-reminder_type');
        const category = button.getAttribute('data-category');
        
        // Update the modal's content
        document.getElementById('edit_id').value = id;
        document.getElementById('edit_medicineName').value = name;
        document.getElementById('edit_dosage').value = dosage;
        document.getElementById('edit_frequency').value = frequency;
        document.getElementById('edit_time').value = time;
        document.getElementById('edit_startDate').value = startDate;
        document.getElementById('edit_endDate').value = endDate;
        document.getElementById('edit_notes').value = notes;
        document.getElementById('edit_reminder_type').value = reminder;
        document.getElementById('edit_category').value = category;
    });
});
</script>
</body>
</html>