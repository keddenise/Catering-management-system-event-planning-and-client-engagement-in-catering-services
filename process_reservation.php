<?php
include 'db_connection.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $decision = $_POST['decision'];
    $reservationId = $_POST['reservation_id'];

    // Example query for updating the status
    $status = ($decision === 'accept') ? 'Accepted' : 'Declined';
    $query = "UPDATE reservations SET status = '$status' WHERE reservation_id = '$reservationId'";
    $result = mysqli_query($conn, $query);

    if ($result) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false]);
    }
}
