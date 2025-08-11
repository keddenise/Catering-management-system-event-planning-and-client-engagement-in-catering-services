<?php
// Database connection
include 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reservation_id = $_POST['reservation_id'];

    // Delete reservation from the database
    $stmt = $conn->prepare("DELETE FROM reservations WHERE reservation_id = ?");
    $stmt->bind_param('i', $reservation_id);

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
