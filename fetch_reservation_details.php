<?php
$conn = mysqli_connect('localhost', 'root', '', 'catering_db');
$reservation_id = $_POST['reservation_id'];

$query = "SELECT * FROM reservationstest WHERE id = $reservation_id";
$result = mysqli_query($conn, $query);
$row = mysqli_fetch_assoc($result);

echo "<p><strong>Customer Name:</strong> {$row['customer_name']}</p>";
echo "<p><strong>Event Name:</strong> {$row['event_name']}</p>";
echo "<p><strong>Event Date:</strong> {$row['event_date']}</p>";
echo "<p><strong>Venue:</strong> {$row['venue']}</p>";
?>
