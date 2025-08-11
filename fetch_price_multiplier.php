<?php
include 'db_connect.php'; 


$data = json_decode(file_get_contents('php://input'), true);
$event_size = mysqli_real_escape_string($conn, $data['event_size']);


$sizeQuery = "SELECT price_multiplier FROM event_sizes WHERE size_name = '$event_size'";
$sizeResult = mysqli_query($conn, $sizeQuery);

if ($sizeResult && mysqli_num_rows($sizeResult) > 0) {
    $sizeRow = mysqli_fetch_assoc($sizeResult);
    echo json_encode(['price_multiplier' => $sizeRow['price_multiplier']]);
} else {
    echo json_encode(['error' => 'Event size not found']);
}
?>