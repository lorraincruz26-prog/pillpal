    <?php
    include 'config.php';
    session_start();

    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }

    $userId = $_SESSION['user_id'];

    // ------------------- Handle status update -------------------
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status'])) {
        $medicineId = intval($_POST['medicine_id']);
        $intakeTime = $_POST['intake_time'];
        $status = $_POST['status'];

        $stmt = $conn->prepare("UPDATE medicine_times t
                                JOIN medicines m ON m.id = t.medicine_id
                                SET t.status = ?, t.updated_at = NOW()
                                WHERE t.medicine_id = ? AND t.intake_time = ? AND m.user_id = ?");
        $stmt->bind_param("sisi", $status, $medicineId, $intakeTime, $userId);
        $stmt->execute();

        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }

    // ------------------- Fetch user logs -------------------
    $query = "SELECT 
                t.id as time_id,
                m.id as med_id,
                m.medicine_name,
                m.dosage,
                m.frequency,
                m.category,
                t.intake_time,
                t.status,
                t.updated_at
            FROM medicine_times t
            JOIN medicines m ON m.id = t.medicine_id
            WHERE m.user_id = ?
            ORDER BY 
                CASE 
                WHEN t.status = 'Pending' THEN 1
                WHEN t.status = 'Taken' THEN 2
                WHEN t.status = 'Missed' THEN 3
                ELSE 4
                END,
                t.intake_time DESC";

    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medicine Logs</title>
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
        content:""; position:absolute; top:0; left:0; right:0; bottom:0;
        background: linear-gradient(2deg, rgba(0,91,187,0.8), rgba(0,34,102,0.8));
        z-index:0;
    }
    .navbar { background: linear-gradient(90deg, #0056b3, #00aaff) !important;
        box-shadow:0 4px 10px rgba(0,0,0,0.3); z-index:1001; padding:15px 40px;}
    .navbar-brand { font-weight:bold; color:#fff !important; font-size:1.4rem; }
    .navbar-nav .nav-link { color:#fff !important; font-weight:600; font-size:1.1rem; margin-left:15px; transition:0.3s; }
    .navbar-nav .nav-link:hover { color:#ffd700 !important; }
    #userDropdown i { font-size:1.8rem; }

    .card-glass { background: rgba(255,255,255,0.15); backdrop-filter: blur(15px); border-radius:15px; padding:25px; margin-top:40px; color:white; }

    .table th, .table td { color:black; vertical-align: middle; }
    .table-hover tbody tr:hover { background-color: rgba(0,123,255,0.1); }

    .action-buttons .btn {
        padding: 4px 10px;
        font-size: 0.85rem;
    }
    @media (max-width: 768px) {
        .action-buttons { flex-direction: column; }
        .action-buttons .btn { width: 100%; }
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

    <!-- Content -->
    <div class="container my-5 pt-5">
        <div class="card-glass">
            <h3><i class="fa-solid fa-check-circle"></i> Medicine Logs</h3>
            <p>All records of your medicine reminders with their status.</p>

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
                    <?php while ($row = $result->fetch_assoc()) { ?>
                        <tr>
                            <td><?= htmlspecialchars($row['medicine_name']) ?></td>
                            <td><?= date("h:i A", strtotime($row['intake_time'])) ?></td>
                            <td>
                                <?php 
                                if (!empty($row['updated_at'])) {
                                    echo date("F d, Y", strtotime($row['updated_at']));
                                } else {
                                    echo "-";
                                }
                                ?>
                            </td>
                            <td>
                                <?php if ($row['status'] === "Taken"): ?>
                                    <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i> Taken</span>
                                <?php elseif ($row['status'] === "Missed"): ?>
                                    <span class="badge bg-danger"><i class="fa-solid fa-xmark me-1"></i> Missed</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark"><i class="fa-solid fa-hourglass-half me-1"></i> Pending</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="action-buttons d-flex gap-2">
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="medicine_id" value="<?= $row['med_id'] ?>">
                                        <input type="hidden" name="intake_time" value="<?= $row['intake_time'] ?>">
                                        <input type="hidden" name="status" value="Taken">
                                        <button type="submit" class="btn btn-success btn-sm">
                                            <i class="fa-solid fa-check"></i> Taken
                                        </button>
                                    </form>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="medicine_id" value="<?= $row['med_id'] ?>">
                                        <input type="hidden" name="intake_time" value="<?= $row['intake_time'] ?>">
                                        <input type="hidden" name="status" value="Missed">
                                        <button type="submit" class="btn btn-danger btn-sm">
                                            <i class="fa-solid fa-xmark"></i> Missed
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <audio id="alarmSound" src="img/alarm.mp3" loop preload="auto"></audio>
    <?php include 'alarm.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/js/all.min.js"></script>
    <script src="js/reminder.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    </body>
    </html>
