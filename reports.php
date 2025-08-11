<?php
include 'db_connect.php';

$sortColumn = 'r.event_date';
$sortOrder = 'ASC';

if (isset($_GET['sort_by'])) {
    $sort_by = $_GET['sort_by'];
    switch ($sort_by) {
        case 'date_asc':
            $sortColumn = 'r.event_date';
            $sortOrder = 'ASC';
            break;
        case 'date_desc':
            $sortColumn = 'r.event_date';
            $sortOrder = 'DESC';
            break;
        case 'price_asc':
            $sortColumn = 'r.total_price';
            $sortOrder = 'ASC';
            break;
        case 'price_desc':
            $sortColumn = 'r.total_price';
            $sortOrder = 'DESC';
            break;
        case 'event_type':
            $sortColumn = 'r.event_name';  // Use the event_name from reservations table
            $sortOrder = 'ASC';
            break;
        case 'status':
            $sortColumn = 'r.booking_status';
            $sortOrder = 'ASC';
            break;
        case 'reservation_id': 
            $sortColumn = 'r.reservation_id';
            $sortOrder = 'ASC';
            break;
    }
}

// Fetch sorted reservations directly from the reservations table
$reservationsQuery = "SELECT r.reservation_id, r.customer_name, r.event_date, r.event_time, r.event_name, r.size_name, r.menu_selected, r.total_price, r.booking_status
    FROM reservations r
    ORDER BY $sortColumn $sortOrder";

$reservationsResult = mysqli_query($conn, $reservationsQuery);
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Reports</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="reports.css">
    <body>
    <div class="sidebar">
        <div class="d-flex align-items-center mb-4 px-3">
            <h4 class="text-white">Catering Admin</h4>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link" href="Admindashb.php">Dashboard</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="areservations.php">Manage Reservations</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="aevent_management.php">Manage Events</a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="reports.php">Reports</a>
            </li>
        </ul>
        <button class="logout-btn" data-bs-toggle="modal" data-bs-target="#logoutModal">Logout</button>
    </div>
    
    <div class="container">
    <h1 style="color: #E65100; font-size: 2rem; margin-bottom: 20px; text-align: Center;">Report</h1>

        <!-- Reservations Table -->
        <div class="card mt-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Reservations</h4>
                <form method="GET" class="sort-dropdown">
                    <select name="sort_by" onchange="this.form.submit()" class="form-select" style="width: 200px;">
                        <option value="">Sort by...</option>
                        <option value="date_asc">Event Date (Ascending)</option>
                        <option value="date_desc">Event Date (Descending)</option>
                        <option value="price_asc">Total Price (Low to High)</option>
                        <option value="price_desc">Total Price (High to Low)</option>
                        <option value="event_type">Event Type</option>
                        <option value="status">Booking Status</option>
                        <option value="reservation_id">Reservation ID</option>
                    </select>
                </form>
            </div>
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Reservation ID</th>
                            <th>Customer Name</th>
                            <th>Event Date</th>
                            <th>Event Time</th>
                            <th>Event Type</th>
                            <th>Event Size</th>
                            <th>Total Price</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($reservationsResult)) { ?>
                            <tr>
                                <td><?php echo $row['reservation_id']; ?></td>
                                <td><?php echo $row['customer_name']; ?></td>
                                <td><?php echo $row['event_date']; ?></td>
                                <td><?php echo $row['event_time']; ?></td>
                                <td><?php echo $row['event_name']; ?></td>
                                <td><?php echo $row['size_name']; ?></td>
                                <td>₱<?php echo number_format($row['total_price'], 2); ?></td>
                                <td><?php echo $row['booking_status']; ?></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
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
                    <a href="index.php" class="btn btn-primary">Yes, Logout</a>
                </div>
            </div>
        </div>
    </div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
