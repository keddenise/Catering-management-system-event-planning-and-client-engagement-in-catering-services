<?php
include('db_connect.php'); // Include database connection

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'];
    $edit_id = $_POST['edit_id'];

    // Add event type
    if ($action === 'add' && isset($_POST['event_name'])) {
        $event_name = $_POST['event_name'];
        $sql = "INSERT INTO events (event_name) VALUES ('$event_name')";
        if (mysqli_query($conn, $sql)) {
            echo 'Event Type added successfully!';
        } else {
            echo 'Error: ' . mysqli_error($conn);
        }
    }

    // Add event size
    if ($action === 'add' && isset($_POST['event_size'])) {
        $event_size = $_POST['event_size'];
        $sql = "INSERT INTO events (event_size) VALUES ('$event_size')";
        if (mysqli_query($conn, $sql)) {
            echo 'Event Size added successfully!';
        } else {
            echo 'Error: ' . mysqli_error($conn);
        }
    }

    // Add menu
    if ($action === 'add' && isset($_POST['menu_name'])) {
        $menu_name = $_POST['menu_name'];
        $sql = "INSERT INTO menus (menu_name) VALUES ('$menu_name')";
        if (mysqli_query($conn, $sql)) {
            echo 'Menu added successfully!';
        } else {
            echo 'Error: ' . mysqli_error($conn);
        }
    }

    // Edit event type
    if ($action === 'edit' && isset($_POST['event_name'])) {
        $event_name = $_POST['event_name'];
        $sql = "UPDATE events SET event_name = '$event_name' WHERE event_name = '$edit_id'";
        if (mysqli_query($conn, $sql)) {
            echo 'Event Type updated successfully!';
        } else {
            echo 'Error: ' . mysqli_error($conn);
        }
    }

    // Edit event size
    if ($action === 'edit' && isset($_POST['event_size'])) {
        $event_size = $_POST['event_size'];
        $sql = "UPDATE events SET event_size = '$event_size' WHERE event_size = '$edit_id'";
        if (mysqli_query($conn, $sql)) {
            echo 'Event Size updated successfully!';
        } else {
            echo 'Error: ' . mysqli_error($conn);
        }
    }

    // Edit menu
    if ($action === 'edit' && isset($_POST['menu_name'])) {
        $menu_name = $_POST['menu_name'];
        $sql = "UPDATE menus SET menu_name = '$menu_name' WHERE menu_name = '$edit_id'";
        if (mysqli_query($conn, $sql)) {
            echo 'Menu updated successfully!';
        } else {
            echo 'Error: ' . mysqli_error($conn);
        }
    }

    // Delete event type
    if ($action === 'delete' && isset($edit_id)) {
        $sql = "DELETE FROM events WHERE event_name = '$edit_id'";
        if (mysqli_query($conn, $sql)) {
            echo 'Event Type deleted successfully!';
        } else {
            echo 'Error: ' . mysqli_error($conn);
        }
    }

    // Delete event size
    if ($action === 'delete' && isset($edit_id)) {
        $sql = "DELETE FROM events WHERE event_size = '$edit_id'";
        if (mysqli_query($conn, $sql)) {
            echo 'Event Size deleted successfully!';
        } else {
            echo 'Error: ' . mysqli_error($conn);
        }
    }

    // Delete menu
    if ($action === 'delete' && isset($edit_id)) {
        $sql = "DELETE FROM menus WHERE menu_name = '$edit_id'";
        if (mysqli_query($conn, $sql)) {
            echo 'Menu deleted successfully!';
        } else {
            echo 'Error: ' . mysqli_error($conn);
        }
    }
}
?>
