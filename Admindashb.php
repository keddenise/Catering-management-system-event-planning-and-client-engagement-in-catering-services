<?php
// Include database connection
include('db_connect.php');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if the database connection was successful
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Fetch the total number of reservations
$totalReservationsQuery = "SELECT COUNT(*) AS total_reservations FROM reservations";
$totalReservationsResult = mysqli_query($conn, $totalReservationsQuery);
$totalReservations = mysqli_fetch_assoc($totalReservationsResult)['total_reservations'];

// Fetch the total revenue
$totalRevenueQuery = "SELECT SUM(total_price) AS total_revenue FROM reservations";
$totalRevenueResult = mysqli_query($conn, $totalRevenueQuery);
$totalRevenue = mysqli_fetch_assoc($totalRevenueResult)['total_revenue'];

// Fetch upcoming events
$upcomingEventsQuery = "SELECT event_id, event_date, event_time, venue_location FROM reservations WHERE event_date > CURDATE()";
$upcomingEventsResult = mysqli_query($conn, $upcomingEventsQuery);
if (isset($_POST['fetch_reservation'])) {
    $reservation_id = $_POST['reservation_id'];

    $query = "SELECT reservation_id, customer_name, customer_email, event_date, event_time, venue_location, total_price, booking_status FROM reservations WHERE reservation_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $reservation_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $reservation = $result->fetch_assoc();

    header('Content-Type: application/json');
    echo json_encode($reservation);
    exit;
}
// Fetch cancellation requests
$cancellationRequestsQuery = "SELECT cr.id, r.reservation_id, r.customer_name, r.event_id 
                              FROM cancellation_requests cr 
                              JOIN reservations r ON cr.reservation_id = r.reservation_id
                              WHERE cr.status = 'Pending'";
$cancellationRequestsResult = mysqli_query($conn, $cancellationRequestsQuery);

$cancellationRequests = [];
while ($row = mysqli_fetch_assoc($cancellationRequestsResult)) {
    $cancellationRequests[] = $row;
}

// Handling cancellation request accept/decline
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['request_id'], $_POST['reservation_id'], $_POST['action'])) {
    include('db_connect.php'); // Reconnect the database for POST handling

    if (!$conn) {
        die("Database connection failed: " . mysqli_connect_error());
    }

    $request_id = $_POST['request_id'];
    $reservation_id = $_POST['reservation_id'];
    $action = $_POST['action'];

    $response = [];
    if ($action == 'accept') {
        // Start transaction to ensure atomicity
        $conn->begin_transaction();

        try {
            // Delete the reservation directly from the reservations table
            $stmt = $conn->prepare("DELETE FROM reservations WHERE reservation_id = ?");
            $stmt->bind_param('i', $reservation_id);
            $stmt->execute();

            // Delete the cancellation request
            $stmt = $conn->prepare("DELETE FROM cancellation_requests WHERE id = ?");
            $stmt->bind_param('i', $request_id);
            $stmt->execute();

            // Commit transaction
            $conn->commit();

            $response = [
                'success' => true,
                'message' => 'Reservation has been cancelled and deleted successfully.',
                'action' => 'accepted', // Indicating the cancellation request was accepted
                'redirect_url' => 'Reservation.php' // Redirect to customer dashboard after action
            ];
        } catch (Exception $e) {
            // Rollback transaction on error
            $conn->rollback();
            $response = ['success' => false, 'message' => 'Failed to cancel and delete reservation: ' . $e->getMessage()];
        }
        $stmt->close();
    } elseif ($action == 'decline') {
        // Decline the cancellation request
        $stmt = $conn->prepare("UPDATE cancellation_requests SET status = 'Declined' WHERE id = ?");
        $stmt->bind_param('i', $request_id);
        if ($stmt->execute()) {
            $response = [
                'success' => true,
                'message' => 'Cancellation request has been declined.',
                'action' => 'declined', // Indicating the cancellation request was declined
            ];
        } else {
            $response = ['success' => false, 'message' => 'Failed to decline cancellation request.'];
        }
        $stmt->close();
    }

    $conn->close();
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Fetch upcoming events for the calendar
$events = [];
foreach ($upcomingEventsResult as $row) {
    $events[] = [
        'title' => 'Event #' . $row['event_id'],
        'start' => $row['event_date'] . 'T' . $row['event_time'],
        'description' => 'Venue: ' . $row['venue_location']
    ];
}

// Fetch monthly revenue data for the current year
$monthlyRevenueQuery = "
    SELECT MONTH(event_date) AS month, SUM(total_price) AS monthly_revenue
    FROM reservations
    WHERE YEAR(event_date) = YEAR(CURDATE())
    GROUP BY MONTH(event_date)
    ORDER BY month ASC
";
$monthlyRevenueResult = mysqli_query($conn, $monthlyRevenueQuery);

// Prepare the data for the revenue chart
$monthlyRevenueData = [];
$monthlyLabels = [];
while ($row = mysqli_fetch_assoc($monthlyRevenueResult)) {
    $monthlyLabels[] = date('F', mktime(0, 0, 0, $row['month'], 10)); // Convert month number to month name
    $monthlyRevenueData[] = (float)$row['monthly_revenue']; // Add revenue value
}

// Close the database connection
mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Catering System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.1/moment.min.js"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/fullcalendar/3.2.0/fullcalendar.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="admindashb.css">
    
    <style>
        /* Custom styling for the collapsible container */
        .collapse {
            transition: max-height 0.3s ease-out;
        }
        .collapse.show {
            max-height: 500px; /* Adjust height for expanded state */
        }
        .collapse:not(.show) {
            max-height: 0;
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="d-flex align-items-center mb-4 px-3">
            <h4 class="text-white">Catering Admin</h4>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link active" href="admindashb.php">Dashboard</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="areservations.php">Manage Reservations</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="aevent_management.php">Manage Events</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="reports.php">Reports</a>
            </li>
        </ul>
        <button class="logout-btn" data-bs-toggle="modal" data-bs-target="#logoutModal">Log Out</button>
    </div>

    
    <div class="content">
        <h2 class="text-center mb-4">Admin Dashboard</h2>
        <div class="row mb-4">
            <!-- Total Reservations Card -->
            <div class="col-md-3">
                <div class="card">
                    <div class="card-header">Total Reservations</div>
                    <div class="card-body">
                        <h3><?php echo $totalReservations; ?></h3>
                        <p>Current total number of reservations</p>
                    </div>
                </div>
            </div>
            <!-- Total Revenue Card -->
            <div class="col-md-3">
                <div class="card">
                    <div class="card-header">Total Revenue</div>
                    <div class="card-body">
                        <h3>₱<?php echo number_format($totalRevenue ?? 0, 2); ?></h3>
                        <p>Total revenue generated from all bookings</p>
                    </div>
                </div>
            </div>
            <!-- Upcoming Events Card -->
            <div class="col-md-3">
                <div class="card">
                    <div class="card-header">Upcoming Events</div>
                    <div class="card-body">
                        <h3><?php echo count($events); ?></h3>
                        <p>Upcoming events scheduled</p>
                    </div>
                </div>
            </div>
             <!-- Revenue Trend Card -->
             <div class="col-md-3">
                <div class="card">
                    <div class="card-header">Revenue Trend</div>
                    <div class="card-body">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>
            </div>
     
        <!-- Collapsible Pending Cancellation Requests Section -->
        <h3>
            <button id="pendingCancellationButton" class="btn btn-info" type="button" data-bs-toggle="collapse" data-bs-target="#cancellationRequests" aria-expanded="false" aria-controls="cancellationRequests">
        Pending Cancellation Requests (<span id="requestCount"><?php echo count($cancellationRequests); ?></span>)
    </button>
        </h3>
        <div class="collapse" id="cancellationRequests">
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Reservation ID</th>
                            <th>Customer Name</th>
                            <th>Event ID</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cancellationRequests as $request): ?>
                        <tr>
                            <td><?php echo $request['reservation_id']; ?></td>
                            <td><?php echo $request['customer_name']; ?></td>
                            <td><?php echo $request['event_id']; ?></td>
                            <td>
    <button class="btn btn-info btn-view" data-reservation-id="<?php echo $request['reservation_id']; ?>">View</button>
</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="modal fade" id="viewReservationModal" tabindex="-1" aria-labelledby="viewReservationModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewReservationModalLabel">Reservation Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p><strong>Reservation ID:</strong> <span id="resId"></span></p>
                <p><strong>Customer Name:</strong> <span id="customerName"></span></p>
                <p><strong>Email:</strong> <span id="customerEmail"></span></p>
                <p><strong>Event Date:</strong> <span id="eventDate"></span></p>
                <p><strong>Event Time:</strong> <span id="eventTime"></span></p>
                <p><strong>Venue:</strong> <span id="venueLocation"></span></p>
                <p><strong>Total Price:</strong> ₱<span id="totalPrice"></span></p>
                <p><strong>Status:</strong> <span id="bookingStatus"></span></p>
            </div>
        <div>
                                <button class="btn btn-success btn-accept" data-id="<?php echo $request['id']; ?>" data-reservation-id="<?php echo $request['reservation_id']; ?>" data-action="accept">Accept</button>
                                <button class="btn btn-danger btn-decline" data-id="<?php echo $request['id']; ?>" data-reservation-id="<?php echo $request['reservation_id']; ?>" data-action="decline">Decline</button>
                                </div>

        </div>
    </div>
</div>

<!-- Confirmation Modal -->
<div class="modal fade" id="confirmationModal" tabindex="-1" aria-labelledby="confirmationModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="confirmationModalLabel">Confirm Action</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        Are you sure you want to <span id="action-type"></span> this request?
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary" id="confirm-action">Confirm</button>
      </div>
    </div>
  </div>
</div>
        <div class="modal fade" id="actionResultModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Action Result</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div id="modalMessage"></div>
                    </div>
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

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        
        $(document).on('click', '.btn-accept, .btn-decline', function () {
    var requestId = $(this).data('id');
    var reservationId = $(this).data('reservation-id');
    var action = $(this).data('action');
    
    // Set the action type in the modal
    $('#action-type').text(action.charAt(0).toUpperCase() + action.slice(1));

    // Show the confirmation modal
    $('#confirmationModal').modal('show');

    // Store the action and data in the confirmation modal for later use
    $('#confirm-action').data('request-id', requestId);
    $('#confirm-action').data('reservation-id', reservationId);
    $('#confirm-action').data('action', action);
});

$('#confirm-action').on('click', function () {
    var requestId = $(this).data('request-id');
    var reservationId = $(this).data('reservation-id');
    var action = $(this).data('action');

    $.ajax({
        url: 'Admindashb.php',
        type: 'POST',
        data: { request_id: requestId, reservation_id: reservationId, action: action },
        success: function (response) {
            $('#modalMessage').text(response.message);
            $('#actionResultModal').modal('show');
            if (response.success) {
                // Update the request count dynamically
                var newRequestCount = $('#requestCount').text() - 1;
                $('#requestCount').text(newRequestCount);

                setTimeout(() => location.reload(), 2000);
            }
        },
        error: function (xhr, status, error) {
            console.error(error);
            alert('An error occurred: ' + error);
        }
    });

    // Close the confirmation modal after the action is confirmed
    $('#confirmationModal').modal('hide');


        });
        $(document).on('click', '.btn-view', function () {
    var reservationId = $(this).data('reservation-id');

    $.ajax({
        url: 'Admindashb.php',
        type: 'POST',
        data: { fetch_reservation: true, reservation_id: reservationId },
        success: function (data) {
            $('#resId').text(data.reservation_id);
            $('#customerName').text(data.customer_name);
            $('#customerEmail').text(data.customer_email);
            $('#eventDate').text(data.event_date);
            $('#eventTime').text(data.event_time);
            $('#venueLocation').text(data.venue_location);
            $('#totalPrice').text(data.total_price);
            $('#bookingStatus').text(data.booking_status);

            $('#viewReservationModal').modal('show');
        },
        error: function (xhr, status, error) {
            alert('Error fetching details: ' + error);
        }
    });
});

    // PHP data for monthly revenue
    var revenueLabels = <?php echo json_encode($monthlyLabels); ?>;
    var revenueData = <?php echo json_encode($monthlyRevenueData); ?>;

    // Render the revenue trend chart
    var ctx = document.getElementById('revenueChart').getContext('2d');
    var revenueChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: revenueLabels, // Month names
            datasets: [{
                label: 'Monthly Revenue',
                data: revenueData, // Corresponding revenue data
                borderColor: 'rgba(75, 192, 192, 1)',
                borderWidth: 2,
                fill: false
            }]
        },
        options: {
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
    </script>
</body>
</html>
