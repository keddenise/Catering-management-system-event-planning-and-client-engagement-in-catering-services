<?php

include('db_connect.php');

// Query to get reservation details
$reservationQuery = "
    SELECT 
        reservations.*,  -- All columns from reservations table
        reservations.venue_location,  -- Venue location
        reservations.menu_selected,    -- Menu selection
        reservations.event_time  -- Event time
    FROM 
        reservations";

// Run the query
$reservationResult = mysqli_query($conn, $reservationQuery);

// Check for query errors
if (!$reservationResult) {
    die("Query failed: " . mysqli_error($conn));
}

// Function to generate XML 
function generateXML($reservations) {
    $xml = new SimpleXMLElement('<reservations/>');
    while ($reservation = mysqli_fetch_assoc($reservations)) {
        $reservationXML = $xml->addChild('reservation');
        $reservationXML->addChild('reservation_id', $reservation['reservation_id']);
        $reservationXML->addChild('customer_name', $reservation['customer_name']);
        $reservationXML->addChild('event_name', $reservation['event_name']);  // Already present in the reservations table
        $reservationXML->addChild('event_date', $reservation['event_date']);
        $reservationXML->addChild('booking_status', $reservation['booking_status']);
        $reservationXML->addChild('size_name', $reservation['size_name']);  // Already present in the reservations table
        $reservationXML->addChild('venue_location', $reservation['venue_location']);
        $reservationXML->addChild('menu_selected', $reservation['menu_selected']);
        $reservationXML->addChild('event_time', $reservation['event_time']);
        $reservationXML->addChild('total_price', number_format($reservation['total_price'], 2));
    }
    return $xml->asXML();
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catering Admin Dashboard</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <link rel="stylesheet" href="areservation.css">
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
                <a class="nav-link active" href="areservations.php">Manage Reservations</a>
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
        <h1 style="color: #E65100; font-size: 2rem; margin-bottom: 20px; text-align: Center;">Reservation List</h1>

        <!-- Reservation Table -->
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Reservation ID</th>
                    <th>Customer Name</th>
                    <th>Event Name</th>
                    <th>Event Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Loop through each reservation to display them in the table
                while ($reservation = mysqli_fetch_assoc($reservationResult)) {
                ?>
                <tr>
                    <td><?php echo $reservation['reservation_id']; ?></td>
                    <td><?php echo $reservation['customer_name']; ?></td>
                    <td><?php echo $reservation['event_name']; ?></td>
                    <td><?php echo $reservation['event_date']; ?></td>
                    <td><?php echo $reservation['booking_status']; ?></td>
                    <td>
                        <button class="btn btn-info" data-bs-toggle="modal" data-bs-target="#viewModal<?php echo $reservation['reservation_id']; ?>">View</button>
                        <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#editModal<?php echo $reservation['reservation_id']; ?>">Edit</button>
                        <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?php echo $reservation['reservation_id']; ?>">Delete</button>
                    </td>
                </tr>

           
<!-- View Modal -->
<div class="modal fade" id="viewModal<?php echo $reservation['reservation_id']; ?>" tabindex="-1" aria-labelledby="viewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg"> <!-- Make the modal larger to fit the map -->
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewModalLabel">View Reservation</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p><strong>Reservation ID:</strong> <?php echo $reservation['reservation_id']; ?></p>
                <p><strong>Customer Name:</strong> <?php echo $reservation['customer_name']; ?></p>
                <p><strong>Event Name:</strong> <?php echo $reservation['event_name']; ?></p>
                <p><strong>Event Date:</strong> <?php echo $reservation['event_date']; ?></p>
                <p><strong>Event Time:</strong> <?php echo $reservation['event_time']; ?></p>
                <p><strong>Status:</strong> <?php echo $reservation['booking_status']; ?></p>
                <p><strong>Size:</strong> <?php echo $reservation['size_name']; ?></p>
                <p><strong>Venue:</strong> <?php echo $reservation['venue_location']; ?></p>
                <p><strong>Menu:</strong> <?php echo $reservation['menu_selected']; ?></p>
                <p><strong>Total Price:</strong> <?php echo number_format($reservation['total_price'], 2); ?></p>

                <!-- Map Container -->
                <div id="map<?php echo $reservation['reservation_id']; ?>" style="width: 100%; height: 400px; margin-top: 20px;"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modalId = 'viewModal<?php echo $reservation['reservation_id']; ?>';
        const mapElementId = 'map<?php echo $reservation['reservation_id']; ?>';
        const venueLocation = "<?php echo $reservation['venue_location']; ?>";

        // Initialize map when the modal is shown
        document.getElementById(modalId).addEventListener('shown.bs.modal', function () {
            const map = L.map(mapElementId).setView([0, 0], 15); // Initialize map with a default location
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors'
            }).addTo(map);

            // Fetch geolocation from Nominatim API
            fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(venueLocation)}`)
                .then(response => response.json())
                .then(data => {
                    if (data.length > 0) {
                        const lat = data[0].lat;
                        const lon = data[0].lon;
                        map.setView([lat, lon], 15); // Center map on the location
                        L.marker([lat, lon]).addTo(map).bindPopup(venueLocation).openPopup(); // Add a marker
                    } else {
                        alert('Location not found. Please check the venue address.');
                    }
                })
                .catch(err => {
                    console.error('Error fetching location:', err);
                    alert('An error occurred while fetching the map data.');
                });
        });
    });
</script>

               <!-- Edit Modal -->
<div class="modal fade" id="editModal<?php echo $reservation['reservation_id']; ?>" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editModalLabel">Edit Reservation</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form action="edit_reservation.php" method="POST">
                    <input type="hidden" name="reservation_id" value="<?php echo $reservation['reservation_id']; ?>">

                   <!-- Booking Status Input -->
                <div class="mb-3">
                    <label for="booking_status_<?php echo $reservation['reservation_id']; ?>" class="form-label">Booking Status</label>
                    <select class="form-select" id="booking_status_<?php echo $reservation['reservation_id']; ?>" name="booking_status">
                        <option value="Pending" <?php echo ($reservation['booking_status'] == 'Pending') ? 'selected' : ''; ?>>Pending</option>
                        <option value="Confirmed" <?php echo ($reservation['booking_status'] == 'Confirmed') ? 'selected' : ''; ?>>Confirmed</option>
                        <option value="Completed" <?php echo ($reservation['booking_status'] == 'Completed') ? 'selected' : ''; ?>>Completed</option>
                    </select>
                </div>


                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
                <!-- Delete Modal -->
                <div class="modal fade" id="deleteModal<?php echo $reservation['reservation_id']; ?>" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="deleteModalLabel">Delete Reservation</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <p>Are you sure you want to delete this reservation?</p>
                            </div>
                            <div class="modal-footer">
                                <form action="delete_reservation.php" method="POST">
                                    <input type="hidden" name="reservation_id" value="<?php echo $reservation['reservation_id']; ?>">
                                    <button type="submit" class="btn btn-danger">Delete</button>
                                </form>
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            </div>
                        </div>
                    </div>
                </div>

                <?php } ?>
            </tbody>
        </table>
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

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
