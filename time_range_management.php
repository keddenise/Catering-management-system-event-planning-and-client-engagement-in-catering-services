<?php
include 'db_connect.php'; // Include your database connection


if (isset($_POST['add_time_range'])) {
    $start_time = date("g:i A", strtotime($_POST['start_time'])); // Convert to AM/PM
    $end_time = date("g:i A", strtotime($_POST['end_time']));   // Convert to AM/PM
    $event_time = "$start_time - $end_time"; // Combine as single string

    $query = "INSERT INTO event_time_ranges (event_time) VALUES ('$event_time')";
    mysqli_query($conn, $query);
    header("Location: aevent_management.php"); // Redirect back to dashboard
}

if (isset($_POST['edit_time_range'])) {
    $id = $_POST['id'];
    $start_time = date("g:i A", strtotime($_POST['start_time']));
    $end_time = date("g:i A", strtotime($_POST['end_time']));
    $event_time = "$start_time - $end_time";

    $query = "UPDATE event_time_ranges SET event_time='$event_time' WHERE id=$id";
    mysqli_query($conn, $query);
    header("Location: aevent_management.php");
}

if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $query = "DELETE FROM event_time_ranges WHERE id=$id";
    mysqli_query($conn, $query);
    header("Location: aevent_management.php");
}
?>