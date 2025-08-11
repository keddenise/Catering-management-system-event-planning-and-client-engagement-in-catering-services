<?php
include 'db_connect.php'; 

header('Content-Type: application/json');


$query = "SELECT event_date FROM reservations";
$result = mysqli_query($conn, $query);

$occupied_dates = [];
while ($row = mysqli_fetch_assoc($result)) {
    $occupied_dates[] = $row['event_date'];
}


echo json_encode($occupied_dates);
?>