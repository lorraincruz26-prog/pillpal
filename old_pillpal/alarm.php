<?php
// alarm.php
include 'config.php';
$userId = $_SESSION['user_id'];

// kuha lahat ng naka-schedule na oras
$query = "SELECT m.medicine_name, t.intake_time 
          FROM medicine_times t
          JOIN medicines m ON m.id = t.medicine_id
          WHERE m.user_id = $userId";
$result = mysqli_query($conn, $query);
?>

<!-- Hidden medicine schedule (para basahin ng JS) -->
<table id="hiddenSchedule" style="display:none;">
  <tbody>
    <?php while($row = mysqli_fetch_assoc($result)) { ?>
      <tr data-status="<?= $row['status'] ?? 'Pending' ?>">
        <td><?= htmlspecialchars($row['medicine_name']) ?></td>
        <td><?= date("H:i", strtotime($row['intake_time'])) ?></td>
      </tr>
    <?php } ?>
  </tbody>
</table>


<!-- Alarm sound -->
<audio id="alarmSound" src="img/alarm.mp3" loop preload="auto"></audio>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="js/reminder.js"></script>
