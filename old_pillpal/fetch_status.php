<?php
include 'config.php';

$status = $_GET['status'] ?? '';

$stmt = $conn->prepare("SELECT medicine_name, dosage, frequency, category, intake_time, status 
                        FROM medicine_times WHERE status = ?");
$stmt->bind_param("s", $status);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo "<tr>
                <td>".htmlspecialchars($row['medicine_name'])."</td>
                <td>".htmlspecialchars($row['dosage'])."</td>
                <td>".htmlspecialchars($row['frequency'])."</td>
                <td>".htmlspecialchars($row['category'])."</td>
                <td>".htmlspecialchars($row['intake_time'])."</td>
                <td><span class='badge ".($status=='Taken'?'bg-success':'bg-danger')."'>".$status."</span></td>
              </tr>";
    }
} else {
    echo "<tr><td colspan='6' class='text-center text-muted'>No records found</td></tr>";
}
?>
