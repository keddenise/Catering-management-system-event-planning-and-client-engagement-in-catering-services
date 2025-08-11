<?php
// Database connection
include 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reservation_id = $_POST['reservation_id'];
    $booking_status = $_POST['booking_status'];

    // Update reservation in the database
    $stmt = $conn->prepare("UPDATE reservations SET booking_status = ? WHERE reservation_id = ?");
    $stmt->bind_param('si', $booking_status, $reservation_id);

    if ($stmt->execute()) {
        // Regenerate XML
        include 'generate_reservations_xml.php';
        header('Location: areservations.php?success=1');
        exit;
    } else {
        header('Location: areservations.php?error=1');
        exit;
    }
}
?>
