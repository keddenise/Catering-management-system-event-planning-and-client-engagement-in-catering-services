<?php
include 'db_connect.php'; // Your database connection file

// Initialize error message variable
$errorMessage = "";

// Handle form submission for adding event types, menu items, or event sizes
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_event_type'])) {
        $event_name = $_POST['event_name'];

        // Check if the event name already exists
        $checkEventQuery = "SELECT * FROM event_types WHERE event_name = '$event_name'";
        $checkResult = mysqli_query($conn, $checkEventQuery);
        if (mysqli_num_rows($checkResult) > 0) {
            $errorMessage = "Event name already exists!";
        } else {
            // If no duplicate found, add the new event
            $query = "INSERT INTO event_types (event_name) VALUES ('$event_name')";
            mysqli_query($conn, $query);
        }
    } elseif (isset($_POST['add_menu_item'])) {
        $menu_name = $_POST['menu_name'];
        $menu_price = $_POST['menu_price'];

        // Check if menu item already exists
        $checkMenuQuery = "SELECT * FROM menu_items WHERE menu_name = '$menu_name'";
        $checkMenuResult = mysqli_query($conn, $checkMenuQuery);
        if (mysqli_num_rows($checkMenuResult) > 0) {
            // Update menu price if the item exists
            $updatePriceQuery = "UPDATE menu_items SET menu_price = '$menu_price' WHERE menu_name = '$menu_name'";
            mysqli_query($conn, $updatePriceQuery);
        } else {
            // Insert new menu item
            $query = "INSERT INTO menu_items (menu_name, menu_price) VALUES ('$menu_name', '$menu_price')";
            mysqli_query($conn, $query);
        }
    } elseif (isset($_POST['add_event_size'])) {
        $size_name = $_POST['size_name'];
        $price_multiplier = $_POST['price_multiplier'];  // Get the multiplier value from form

        // Check if the event size already exists
        $checkSizeQuery = "SELECT * FROM event_sizes WHERE size_name = '$size_name'";
        $checkSizeResult = mysqli_query($conn, $checkSizeQuery);
        if (mysqli_num_rows($checkSizeResult) > 0) {
            $errorMessage = "Event size already exists!"; // Display error if the size exists
        } else {
            // Insert new event size with multiplier
            $query = "INSERT INTO event_sizes (size_name, price_multiplier) VALUES ('$size_name', '$price_multiplier')";
            mysqli_query($conn, $query);
        }
    } elseif (isset($_POST['edit_event_type'])) {
        $event_name = $_POST['event_name'];
        $event_id = $_POST['event_id']; // Assuming the event_id is passed along in the form

        // Update event type name in event_types, but not in reservations
        $updateEventQuery = "UPDATE event_types SET event_name = '$event_name' WHERE event_id = '$event_id'";

        if (mysqli_query($conn, $updateEventQuery)) {
            echo 'Event Type updated successfully!';
        } else {
            echo 'Error: ' . mysqli_error($conn);
        }
    } elseif (isset($_POST['edit_event_size'])) {
        $size_name = $_POST['size_name'];
        $price_multiplier = $_POST['price_multiplier']; // Get the price multiplier from the form
        $size_id = $_POST['size_id']; // Assuming the size_id is passed along in the form

        // Update event size only if necessary
        $updateSizeQuery = "UPDATE event_sizes SET size_name = '$size_name', price_multiplier = '$price_multiplier' WHERE size_id = '$size_id'";

        if (mysqli_query($conn, $updateSizeQuery)) {
            echo 'Event Size updated successfully!';
        } else {
            echo 'Error: ' . mysqli_error($conn);
        }
    } elseif (isset($_POST['edit_menu_item'])) {
        $menu_id = $_POST['menu_id'];
        $menu_name = $_POST['menu_name'];
        $menu_price = $_POST['menu_price'];

        // Update menu item details
        $query = "UPDATE menu_items SET menu_name = '$menu_name', menu_price = '$menu_price' WHERE menu_id = $menu_id";
        mysqli_query($conn, $query);
    }
}

// Handle deleting data
if (isset($_GET['delete_event_type'])) {
    $event_id = $_GET['delete_event_type'];

    // Check if any reservations use this event_type
    $checkReservationsQuery = "SELECT * FROM reservations WHERE event_id = $event_id";
    $checkReservationsResult = mysqli_query($conn, $checkReservationsQuery);

    if (mysqli_num_rows($checkReservationsResult) > 0) {
        // Event is used in reservations, prevent deletion or set references to NULL
        $errorMessage = "This Event  is currently selected in active reservations. Deleting it will make it unavailable for future bookings, but will not affect existing reservations.";

        // Set event_id to NULL in related reservations (don't delete the event)
        mysqli_query($conn, "UPDATE reservations SET event_id = NULL WHERE event_id = $event_id");
    } else {
        // If no reservations are using the event type, we can safely delete it
        mysqli_query($conn, "DELETE FROM event_types WHERE event_id = $event_id");
        header("Location: aevent_management.php");
    }
}

if (isset($_GET['delete_menu_item'])) {
    $menu_id = $_GET['delete_menu_item'];

    // Check if there are any active reservations using this menu item (use menu_selected field)
    $checkReservationsQuery = "SELECT * FROM reservations WHERE menu_selected = $menu_id";
    $checkReservationsResult = mysqli_query($conn, $checkReservationsQuery);

    if (mysqli_num_rows($checkReservationsResult) > 0) {
        // Menu item is used in reservations, prevent deletion or set references to NULL
        $errorMessage = "This menu is currently selected in active reservations. Deleting it will make it unavailable for future bookings, but will not affect existing reservations.";

        // Set menu_selected to NULL in related reservations (don't delete the menu item)
        mysqli_query($conn, "UPDATE reservations SET menu_selected = NULL WHERE menu_selected = $menu_id");
    } else {
        // If no reservations are using the menu item, we can safely delete it
        mysqli_query($conn, "DELETE FROM menu_items WHERE menu_id = $menu_id");
        header("Location: aevent_management.php");
    }
}


if (isset($_GET['delete_event_size'])) {
    $size_id = $_GET['delete_event_size'];

    // Check if there are any active reservations using this event size
    $checkReservationsQuery = "SELECT * FROM reservations WHERE event_size = $size_id";
    $checkReservationsResult = mysqli_query($conn, $checkReservationsQuery);

    if (mysqli_num_rows($checkReservationsResult) > 0) {
        // Event size is used in reservations, prevent deletion or set references to NULL
        $errorMessage = "This event size is currently selected in active reservations. Deleting it will make it unavailable for future bookings, but will not affect existing reservations.";

        // Set event_size to NULL in related reservations (don't delete the event size)
        mysqli_query($conn, "UPDATE reservations SET event_size = NULL WHERE event_size = $size_id");
    } else {
        // If no reservations are using the event size, we can safely delete it
        mysqli_query($conn, "DELETE FROM event_sizes WHERE size_id = $size_id");
        header("Location: aevent_management.php");
    }
}

// Fetch updated data for event types, menu items, and event sizes
$eventTypesResult = mysqli_query($conn, "SELECT * FROM event_types");
$menuItemsResult = mysqli_query($conn, "SELECT * FROM menu_items");
$eventSizesResult = mysqli_query($conn, "SELECT * FROM event_sizes");

// Fetch existing time ranges from the database
$query = "SELECT * FROM event_time_ranges ORDER BY created_at DESC";
$result = mysqli_query($conn, $query);
?>




<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="aevent.css">
</head>
<body>
     <!-- Sidebar -->
     <div class="sidebar">
        <div class="d-flex align-items-center mb-4 px-3">
            <h4 class="text-white">Catering Admin</h4>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link " href="Admindashb.php">Dashboard</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="areservations.php">Manage Reservations</a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="aevent_management.php">Manage Events</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="reports.php">Reports</a>
            </li>
        </ul>
        <button class="logout-btn" data-bs-toggle="modal" data-bs-target="#logoutModal">Log Out</button>
    </div>

<div class="container">
    <div class="row">
    <h1 style="color: #E65100; font-size: 2rem;  margin-bottom: 20px; text-align: Center;">Event Management</h1>

    <!-- Display error message if event name already exists -->
    <?php if (!empty($errorMessage)) { ?>
        <div class="alert alert-danger"><?php echo $errorMessage; ?></div>
    <?php } ?>

    <!-- Event Types Card -->
<div class="col-md-6">
    <div class="card">
        <div class="card-header">
            Event Types
            <button class="btn btn-primary btn-sm float-end" data-bs-toggle="modal" data-bs-target="#addEventModal">Add Event Type</button>
        </div>
        <div class="card-body">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Event Name</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($eventTypesResult)) { ?>
                        <tr>
                            <td><?php echo $row['event_name']; ?></td>
                            <td>
                                <!-- Edit button triggers modal -->
                                <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editEventModal<?php echo $row['event_id']; ?>">Edit</button>
                                <!-- Delete button triggers modal -->
                                <a href="javascript:void(0);" class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteEventModal<?php echo $row['event_id']; ?>">Delete</a>

                                <!-- Edit Modal -->
                                <div class="modal fade" id="editEventModal<?php echo $row['event_id']; ?>" tabindex="-1" aria-labelledby="editEventModalLabel<?php echo $row['event_id']; ?>" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title" id="editEventModalLabel<?php echo $row['event_id']; ?>">Edit Event Type</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body">
                                                <form action="aevent_management.php" method="post">
                                                    <input type="hidden" name="event_id" value="<?php echo $row['event_id']; ?>">
                                                    <div class="mb-3">
                                                    <label for="event_name_<?php echo $row['event_id']; ?>" class="form-label">Event Name</label>
                                                    <input type="text" name="event_name" id="event_name_<?php echo $row['event_id']; ?>" class="form-control" value="<?php echo $row['event_name']; ?>" required>
                                                    </div>
                                                    <button type="submit" class="btn btn-primary" name="edit_event_type">Update Event Type</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Delete Modal -->
                                <div class="modal fade" id="deleteEventModal<?php echo $row['event_id']; ?>" tabindex="-1" aria-labelledby="deleteEventModalLabel<?php echo $row['event_id']; ?>" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title" id="deleteEventModalLabel<?php echo $row['event_id']; ?>">Delete Event Type</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body">
                                                <p>Are you sure you want to delete this event type?</p>
                                            </div>
                                            <div class="modal-footer">
                                                <a href="aevent_management.php?delete_event_type=<?php echo $row['event_id']; ?>" class="btn btn-danger">Yes, Delete</a>
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Event Sizes Card -->
<div class="col-md-6">
    <div class="card">
        <div class="card-header">
            Event Sizes
            <button class="btn btn-primary btn-sm float-end" data-bs-toggle="modal" data-bs-target="#addEventSizeModal">Add Event Size</button>
        </div>
        <div class="card-body">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Size Name</th>
                        <th>Price Multiplier</th> <!-- New column for multiplier -->
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($eventSizesResult)) { ?>
                        <tr>
                            <td><?php echo $row['size_name']; ?></td>
                            <td><?php echo $row['price_multiplier']; ?></td> <!-- Display the price multiplier -->
                            <td>
                                <!-- Edit button triggers modal -->
                                <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editSizeModal<?php echo $row['size_id']; ?>">Edit</button>
                                <!-- Delete button triggers modal -->
                                <a href="javascript:void(0);" class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteSizeModal<?php echo $row['size_id']; ?>">Delete</a>

                               <!-- Edit Modal -->
                                <div class="modal fade" id="editSizeModal<?php echo $row['size_id']; ?>" tabindex="-1" aria-labelledby="editSizeModalLabel<?php echo $row['size_id']; ?>" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title" id="editSizeModalLabel<?php echo $row['size_id']; ?>">Edit Event Size</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body">
                                                <form action="aevent_management.php" method="post">
                                                    <!-- Hidden input for size_id -->
                                                    <input type="hidden" name="size_id" value="<?php echo $row['size_id']; ?>">

                                                    <div class="mb-3">
                                                        <label for="size_name_<?php echo $row['size_id']; ?>" class="form-label">Size Name</label>
                                                        <input type="text" name="size_name" id="size_name_<?php echo $row['size_id']; ?>" class="form-control" value="<?php echo $row['size_name']; ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label for="price_multiplier_<?php echo $row['size_id']; ?>" class="form-label">Price Multiplier</label>
                                                        <input type="number" name="price_multiplier" id="price_multiplier_<?php echo $row['size_id']; ?>" class="form-control" step="0.01" min="0" value="<?php echo $row['price_multiplier']; ?>" required>
                                                    </div>
                                                    <button type="submit" class="btn btn-primary" name="edit_event_size">Update Event Size</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Delete Modal -->
                                <div class="modal fade" id="deleteSizeModal<?php echo $row['size_id']; ?>" tabindex="-1" aria-labelledby="deleteSizeModalLabel<?php echo $row['size_id']; ?>" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title" id="deleteSizeModalLabel<?php echo $row['size_id']; ?>">Delete Event Size</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body">
                                                Are you sure you want to delete this event size?
                                            </div>
                                            <div class="modal-footer">
                                                <a href="aevent_management.php?delete_event_size=<?php echo $row['size_id']; ?>" class="btn btn-danger">Delete</a>
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Menu Items Card -->
<div class="col-md-6">
<div class="card">
        <div class="card-header">
            Menu Items
            <button class="btn btn-primary btn-sm float-end" data-bs-toggle="modal" data-bs-target="#addMenuItemModal">Add Menu Item</button>
        </div>
        <div class="card-body">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Menu Name</th>
                        <th>Menu Price</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($menuItemsResult)) { ?>
                        <tr>
                            <td><?php echo $row['menu_name']; ?></td>
                            <td><?php echo $row['menu_price']; ?></td>
                            <td>
                                <!-- Edit button triggers modal -->
                                <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editMenuItemModal<?php echo $row['menu_id']; ?>">Edit</button>
                                <!-- Delete button triggers modal -->
                                <a href="javascript:void(0);" class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteMenuItemModal<?php echo $row['menu_id']; ?>">Delete</a>

                                <!-- Edit Modal -->
                                <div class="modal fade" id="editMenuItemModal<?php echo $row['menu_id']; ?>" tabindex="-1" aria-labelledby="editMenuItemModalLabel<?php echo $row['menu_id']; ?>" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title" id="editMenuItemModalLabel<?php echo $row['menu_id']; ?>">Edit Menu Item</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body">
                                                <form action="aevent_management.php" method="post">
                                                    <input type="hidden" name="menu_id" value="<?php echo $row['menu_id']; ?>">
                                                    <div class="mb-3">
                                                    <label for="menu_name_<?php echo $row['menu_id']; ?>" class="form-label">Menu Name</label>
                                                    <input type="text" name="menu_name" class="form-control" id="menu_name_<?php echo $row['menu_id']; ?>" value="<?php echo $row['menu_name']; ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label for="menu_price_<?php echo $row['menu_id']; ?>" class="form-label">Menu Price</label>
                                                        <input type="number" name="menu_price" class="form-control" id="menu_price_<?php echo $row['menu_id']; ?>" value="<?php echo $row['menu_price']; ?>" required>
                                                    </div>
                                                    <button type="submit" class="btn btn-primary" name="edit_menu_item">Update Menu Item</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Delete Modal -->
                                <div class="modal fade" id="deleteMenuItemModal<?php echo $row['menu_id']; ?>" tabindex="-1" aria-labelledby="deleteMenuItemModalLabel<?php echo $row['menu_id']; ?>" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title" id="deleteMenuItemModalLabel<?php echo $row['menu_id']; ?>">Delete Menu Item</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body">
                                                <p>Are you sure you want to delete this menu item?</p>
                                            </div>
                                            <div class="modal-footer">
                                                <a href="aevent_management.php?delete_menu_item=<?php echo $row['menu_id']; ?>" class="btn btn-danger">Yes, Delete</a>
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
    </div>


<!-- Time Ranges Card -->
<div class="col-md-6">
    <div class="card">
        <div class="card-header">
            Time Ranges
            <button class="btn btn-primary btn-sm float-end" data-bs-toggle="modal" data-bs-target="#addTimeRangeModal">Add Time Range</button>
        </div>
        <div class="card-body">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Event Time</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($result)) { ?>
                        <tr>
                            <td><?php echo $row['event_time']; ?></td>
                            <td>
                                <!-- Edit Button -->
                                <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editTimeRangeModal<?php echo $row['id']; ?>">Edit</button>

                                <!-- Delete Button -->
                                <button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteTimeRangeModal<?php echo $row['id']; ?>">Delete</button>

                                <!-- Edit Modal -->
                                <div class="modal fade" id="editTimeRangeModal<?php echo $row['id']; ?>" tabindex="-1" aria-labelledby="editTimeRangeModalLabel<?php echo $row['id']; ?>" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title" id="editTimeRangeModalLabel<?php echo $row['id']; ?>">Edit Time Range</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body">
                                                <form action="time_range_management.php" method="post">
                                                    <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                                    <div class="mb-3">
                                                        <label for="edit_start_time_<?php echo $row['id']; ?>" class="form-label">Start Time</label>
                                                        <input type="time" id="edit_start_time_<?php echo $row['id']; ?>" name="start_time" class="form-control" value="<?php echo $row['start_time']; ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label for="edit_end_time_<?php echo $row['id']; ?>" class="form-label">End Time</label>
                                                        <input type="time" id="edit_end_time_<?php echo $row['id']; ?>" name="end_time" class="form-control" value="<?php echo $row['end_time']; ?>" required>
                                                    </div>
                                                    <button type="submit" class="btn btn-primary" name="edit_time_range">Update Time Range</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Delete Modal -->
                                <div class="modal fade" id="deleteTimeRangeModal<?php echo $row['id']; ?>" tabindex="-1" aria-labelledby="deleteTimeRangeModalLabel<?php echo $row['id']; ?>" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title" id="deleteTimeRangeModalLabel<?php echo $row['id']; ?>">Delete Time Range</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body">
                                                <p>Are you sure you want to delete this time range?</p>
                                            </div>
                                            <div class="modal-footer">
                                                <a href="time_range_management.php?delete=<?php echo $row['id']; ?>" class="btn btn-danger">Yes, Delete</a>
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Time Range Modal -->
<div class="modal fade" id="addTimeRangeModal" tabindex="-1" aria-labelledby="addTimeRangeModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addTimeRangeModalLabel">Add Time Range</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form action="time_range_management.php" method="post" onsubmit="return validateTimeRange()">
                    <div class="mb-3">
                        <label for="start_time" class="form-label">Start Time</label>
                        <input type="time" id="start_time" name="start_time" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="end_time" class="form-label">End Time</label>
                        <input type="time" id="end_time" name="end_time" class="form-control" required>
                    </div>
                    
                    <!-- Align button inside modal-body -->
                    <div class="d-flex justify-content-right mt-3">
                        <button type="submit" class="btn btn-primary" name="add_time_range">Add Time Range</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Add Event Type Modal -->
<div class="modal fade" id="addEventModal" tabindex="-1" aria-labelledby="addEventModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addEventModalLabel">Add Event Type</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form action="aevent_management.php" method="POST">
                    <div class="mb-3">
                        <label for="event_name" class="form-label">Event Name</label>
                        <input type="text" name="event_name" class="form-control" id="event_name" required>
                    </div>
                    <button type="submit" class="btn btn-primary" name="add_event_type">Add Event Type</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Add Menu Item Modal -->
<div class="modal fade" id="addMenuItemModal" tabindex="-1" aria-labelledby="addMenuItemModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addMenuItemModalLabel">Add Menu Item</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form action="aevent_management.php" method="POST">
                <div class="mb-3">
                    <label for="menu_name" class="form-label">Menu Name</label>
                    <input type="text" name="menu_name" class="form-control" id="menu_name" pattern="[A-Za-z\s]+"  required>
                </div>
                <div class="mb-3">
                    <label for="menu_price" class="form-label">Menu Price</label>
                    <input type="number" name="menu_price" class="form-control" id="menu_price" required>
                </div>

                    <button type="submit" class="btn btn-primary" name="add_menu_item">Add Menu Item</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Add Event Size Modal -->
<div class="modal fade" id="addEventSizeModal" tabindex="-1" aria-labelledby="addEventSizeModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addEventSizeModalLabel">Add Event Size</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <!-- Display error message if event size already exists -->
                <?php if (!empty($errorMessage)): ?>
                    <div class="alert alert-danger">
                        <?php echo $errorMessage; ?>
                    </div>
                <?php endif; ?>

                <form action="aevent_management.php" method="POST">
                <div class="mb-3">
                    <label for="size_name" class="form-label">Size Name</label>
                    <input type="text" name="size_name" class="form-control" id="size_name" required>
                </div>
                <div class="mb-3">
                    <label for="price_multiplier" class="form-label">Price Multiplier</label>
                    <input type="number" name="price_multiplier" class="form-control" id="price_multiplier" step="0.01" min="0" value="1" required>
                </div>
                    <button type="submit" class="btn btn-primary" name="add_event_size">Add Event Size</button>
                </form>
            </div>
        </div>
    </div>
</div>




<!-- Logout Confirmation Modal -->
<div class="modal fade" id="logoutModal" tabindex="-1" aria-labelledby="logoutModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="logoutModalLabel">Logout Confirmation</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    Are you sure you want to Log Out?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <a href="index.php" class="btn btn-primary">Yes, Log Out</a>
                </div>
            </div>
        </div>
    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // JavaScript: Validate time range
    function validateTimeRange() {
        const startTime = document.getElementById('start_time').value;
        const endTime = document.getElementById('end_time').value;

        if (startTime >= endTime) {
            alert('Start time must be earlier than end time.');
            return false;
        }
        return true;
    }

    // JavaScript: Validate edited time range
    function validateEditTimeRange(id) {
        const startTime = document.getElementById(`edit_start_time_${id}`).value;
        const endTime = document.getElementById(`edit_end_time_${id}`).value;

        if (startTime >= endTime) {
            alert('Start time must be earlier than end time.');
            return false;
        }
        return true;
    }


    // Restrict numeric input in 'event_name' field

document.getElementById('event_name').addEventListener('input', function(e) {
    // Remove any numeric characters from input
    this.value = this.value.replace(/[0-9]/g, '');
});

// Restrict numeric input in 'menu_name' field
document.getElementById('menu_name').addEventListener('input', function(e) {
    // Remove any number characters from input
    this.value = this.value.replace(/[0-9]/g, '');
});

document.querySelectorAll('[id^="event_name_"]').forEach(function(input) {
    input.addEventListener('input', function(e) {
        // Remove any numeric characters from input
        this.value = this.value.replace(/[0-9]/g, '');
    });
});

// Restrict numeric input in 'menu_name' fields
document.querySelectorAll('[id^="menu_name_"]').forEach(function(input) {
    input.addEventListener('input', function(e) {
        // Remove any numeric characters from input
        this.value = this.value.replace(/[0-9]/g, '');
    });
});

</script>
</body>
</html>
