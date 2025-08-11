<?php
// Database connection
include 'db_connect.php';

// Fetch reservations from the database
$result = $conn->query("SELECT * FROM reservations");
$reservationsXML = new SimpleXMLElement('<reservations/>');

while ($row = $result->fetch_assoc()) {
    $reservation = $reservationsXML->addChild('reservation');
    $reservation->addChild('reservation_id', $row['reservation_id']);
    $reservation->addChild('customer_name', $row['customer_name']);
    $reservation->addChild('event_name', $row['event_name']);
    $reservation->addChild('event_date', $row['event_date']);
    $reservation->addChild('booking_status', $row['booking_status']);
}

$reservationsXML->asXML('reservations.xml');
?>