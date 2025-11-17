<?php
session_start();
include 'config.php';

// ---------------------- Handle set_time ----------------------
if(isset($_POST['set_time'])) {
    $medicine_id = intval($_POST['medicine_id']);
    $times = isset($_POST['time']) ? (array)$_POST['time'] : [];

    if(!empty($times)) {
        $medQuery = mysqli_query($conn, "SELECT * FROM medicines WHERE id=$medicine_id");
        $med = mysqli_fetch_assoc($medQuery);

        foreach($times as $time) {
            $time_safe = date("H:i:s", strtotime($time));
            mysqli_query($conn, "
                INSERT INTO medicine_times (medicine_id, medicine_name, dosage, frequency, category, intake_time, created_at)
                VALUES (
                    {$med['id']},
                    '".mysqli_real_escape_string($conn, $med['medicine_name'])."',
                    '".mysqli_real_escape_string($conn, $med['dosage'])."',
                    '".mysqli_real_escape_string($conn, $med['frequency'])."',
                    '".mysqli_real_escape_string($conn, $med['category'])."',
                    '$time_safe',
                    NOW()
                )
            ") or die(mysqli_error($conn));
        }
    }
    header("Location: dosage.php");
    exit;
}

// ---------------------- Handle edit_time ----------------------
if(isset($_POST['edit_time_btn'])){
    $id = intval($_POST['edit_time_id']);
    $time = $_POST['edit_time'];
    if($id > 0 && !empty($time)){
        $time_safe = date("H:i:s", strtotime($time));
        mysqli_query($conn, "UPDATE medicine_times SET intake_time='$time_safe' WHERE id=$id") or die(mysqli_error($conn));
    }
    header("Location: dosage.php");
    exit;
}

// ---------------------- Handle delete_time ----------------------
if(isset($_POST['delete_time'])){
    $time_id = intval($_POST['delete_id']);
    mysqli_query($conn, "DELETE FROM medicine_times WHERE id=$time_id") or die(mysqli_error($conn));
    header("Location: dosage.php");
    exit;
}

// ---------------------- Fetch medicines ----------------------
$medicinesQuery = mysqli_query($conn, "SELECT * FROM medicines");

// ---------------------- Fetch scheduled medicines ----------------------
$scheduledQuery = mysqli_query($conn, "
    SELECT mt.id as time_id, mt.medicine_id, mt.medicine_name, mt.dosage, mt.frequency, mt.category, mt.intake_time
    FROM medicine_times mt
    ORDER BY mt.medicine_id, mt.intake_time ASC
");

$scheduledTimesAll = [];
while($row = mysqli_fetch_assoc($scheduledQuery)){
    $scheduledTimesAll[$row['medicine_id']][] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Set Dosage and Time</title>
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
    background: linear-gradient(2deg, rgba(0,91,187,0.8), rgba(0,34,102,0.8)); z-index:0;
}
.navbar { background: linear-gradient(90deg, #0056b3, #00aaff) !important; box-shadow:0 4px 10px rgba(0,0,0,0.3); z-index:1001; padding:15px 40px;}
.navbar-brand { font-weight:bold; color:#fff !important; font-size:1.4rem;}
.navbar-nav .nav-link { color:#fff !important; font-weight:600; font-size:1.1rem; margin-left:15px; transition:0.3s;}
.navbar-nav .nav-link i { font-size:1.2rem; margin-right:6px;}
.navbar-nav .nav-link:hover { color:#ffd700 !important;}
#userDropdown i { font-size:1.8rem;}
#timeInputs { display: none; } 
.card-glass { background: rgba(255,255,255,0.15); backdrop-filter: blur(15px); border-radius:15px; padding:25px; margin-top:120px; color:white; }
.table th, .table td { color:black; }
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
    <h3 class="text-white"><i class="fa-solid fa-clock"></i> Set Dosage and Time</h3>
    <p class="text-white">Select a medicine to set intake times.</p>

    <form method="POST">
      <div class="mb-3">
        <label class="form-label text-white">Select Medicine</label>
        <select class="form-select" name="medicine_id" id="medicineSelect" required>
          <option value="" disabled selected>-- Choose Medicine --</option>
          <?php 
          mysqli_data_seek($medicinesQuery, 0);
          while($row = mysqli_fetch_assoc($medicinesQuery)) { ?>
            <option value="<?= $row['id'] ?>"
                    data-dosage="<?= htmlspecialchars($row['dosage']) ?>"
                    data-frequency="<?= htmlspecialchars($row['frequency']) ?>"
                    data-category="<?= htmlspecialchars($row['category']) ?>">
              <?= htmlspecialchars($row['medicine_name']) ?>
            </option>
          <?php } ?>
        </select>
      </div>

      <div id="timeInputs">
        <div class="mb-2">
          <strong>Dosage:</strong> <span id="dosageText"></span><br>
          <strong>Frequency:</strong> <span id="frequencyText"></span><br>
          <strong>Category:</strong> <span id="categoryText"></span>
        </div>
        <div id="dynamicTimeInputs"></div>
        <div class="mt-2">
            <button type="submit" name="set_time" class="btn btn-primary"><i class="fa-solid fa-save"></i> Save Times</button>
            <button type="button" id="closeTimeInputs" class="btn btn-secondary"><i class="fa-solid fa-xmark"></i> Cancel</button>
        </div>
      </div>
    </form>

    <hr>
    <h4 class="text-white"><i class="fa-solid fa-calendar-check"></i> Scheduled Medicines</h4>
    <div class="table-responsive">
      <table class="table table-hover">
        <thead>
          <tr>
           <th><i class="fa-solid fa-capsules"></i> Medicine</th>
    <th><i class="fa-solid fa-prescription-bottle"></i> Dosage</th>
    <th><i class="fa-solid fa-clock"></i> Frequency</th>
    <th><i class="fa-solid fa-tag"></i> Category</th>
    <th><i class="fa-solid fa-calendar-day"></i> Intake Time</th>
    <th><i class="fa-solid fa-gear"></i> Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($scheduledTimesAll as $med_id => $timesArr): ?>
            <?php foreach($timesArr as $t): ?>
            <tr>
              <td><?= htmlspecialchars($t['medicine_name']) ?></td>
              <td><?= htmlspecialchars($t['dosage']) ?></td>
              <td><?= htmlspecialchars($t['frequency']) ?></td>
              <td><?= htmlspecialchars($t['category']) ?></td>
              <td><?= date("g:i A", strtotime($t['intake_time'])) ?></td>
              <td>
                <button class="btn btn-sm btn-warning me-1" data-bs-toggle="modal" data-bs-target="#editModal" 
                        data-id="<?= $t['time_id'] ?>" 
                        data-time="<?= $t['intake_time'] ?>">
                  <i class="fa-solid fa-pen"></i>
                </button>
                <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal" 
                        data-id="<?= $t['time_id'] ?>">
                  <i class="fa-solid fa-trash"></i>
                </button>
              </td>
            </tr>
            <?php endforeach; ?>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form method="POST">
      <div class="modal-content">
        <div class="modal-header bg-primary">
          <h5 class="modal-title text-white"><i class="fa-solid fa-pen"></i> Edit Intake Time</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Intake Time</label>
            <input type="time" name="edit_time" id="editTimeInput" class="form-control" required>
            <input type="hidden" name="edit_time_id" id="editTimeId">
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" name="edit_time_btn" class="btn btn-primary"><i class="fa-solid fa-save"></i> Save</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i class="fa-solid fa-xmark"></i> Cancel</button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- Delete Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form method="POST">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title text-danger"><i class="fa-solid fa-trash"></i> Confirm Delete</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">Are you sure you want to delete this medicine time?</div>
        <div class="modal-footer">
          <input type="hidden" name="delete_id" id="deleteId">
          <button type="submit" name="delete_time" class="btn btn-danger"><i class="fa-solid fa-trash"></i> Delete</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i class="fa-solid fa-xmark"></i> Cancel</button>
        </div>
      </div>
    </form>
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
const medicineSelect = document.getElementById('medicineSelect');
const timeInputs = document.getElementById('timeInputs');
const dosageText = document.getElementById('dosageText');
const frequencyText = document.getElementById('frequencyText');
const categoryText = document.getElementById('categoryText');
const dynamicTimeInputs = document.getElementById('dynamicTimeInputs');
const closeBtn = document.getElementById('closeTimeInputs');

medicineSelect.addEventListener('change', function() {
    const selectedOption = medicineSelect.selectedOptions[0];
    dosageText.textContent = selectedOption.dataset.dosage;
    frequencyText.textContent = selectedOption.dataset.frequency;
    categoryText.textContent = selectedOption.dataset.category;

    dynamicTimeInputs.innerHTML = '';
    const freq = parseInt(selectedOption.dataset.frequency);
    for(let i=1; i<=freq; i++){
        const div = document.createElement('div');
        div.classList.add('mb-3');
        div.innerHTML = `<label class="form-label">Time ${i}</label>
                         <input type="time" name="time[]" class="form-control" required>`;
        dynamicTimeInputs.appendChild(div);
    }
    timeInputs.style.display = 'block';
});

closeBtn.addEventListener('click', function() {
    timeInputs.style.display = 'none';
    medicineSelect.value = '';
    dynamicTimeInputs.innerHTML = '';
    dosageText.textContent = '';
    frequencyText.textContent = '';
    categoryText.textContent = '';
});

// Edit modal
const editModal = document.getElementById('editModal');
editModal.addEventListener('show.bs.modal', function(event){
    const button = event.relatedTarget;
    const timeId = button.getAttribute('data-id');
    const time = button.getAttribute('data-time').substring(0,5);
    document.getElementById('editTimeInput').value = time;
    document.getElementById('editTimeId').value = timeId;
});

// Delete modal
const deleteModal = document.getElementById('deleteModal');
deleteModal.addEventListener('show.bs.modal', function(event){
    const button = event.relatedTarget;
    const timeId = button.getAttribute('data-id');
    document.getElementById('deleteId').value = timeId;
});
</script>
</body>
</html>
