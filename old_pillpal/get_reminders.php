<?php
include 'config.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode([]);
    exit();
}

$userId = $_SESSION['user_id'];

// Kunin lahat ng upcoming reminders
$query = "SELECT t.id, m.medicine_name, TIME_FORMAT(t.intake_time, '%H:%i') as time
          FROM medicine_times t
          JOIN medicines m ON m.id = t.medicine_id
          WHERE m.user_id = $userId";
$result = mysqli_query($conn, $query);

$reminders = [];
while ($row = mysqli_fetch_assoc($result)) {
    $reminders[] = [
        "id" => $row['id'],
        "medicine" => $row['medicine_name'],
        "time" => $row['time']
    ];
}

echo json_encode($reminders);
