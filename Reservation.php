<?php
include 'db_connect.php';
session_start(); // Start the session

// Check if the user is logged in
if (!isset($_SESSION['username'])) {
    // Redirect to login page if not logged in
    header("Location: index.php");
    exit();
}

// Fetch the logged-in user's details from the database
$username = $_SESSION['username'];
$userQuery = "SELECT * FROM users WHERE username = '$username'";
$userResult = mysqli_query($conn, $userQuery);
$userData = mysqli_fetch_assoc($userResult);

// Extract user information
$customerName = $userData['name'];
$customerEmail = $userData['email'];
$username = $userData['username'];

// Initialize variables
$reservationSuccess = false;
$reservationDetails = [];
$canMakeReservation = true; // Allow new reservations by default
$cancelation_status = "No cancellation request";

// Fetch reservation details from the "reservations" table
$reservationCheckQuery = "SELECT reservation_id FROM reservations WHERE customer_email = ?"; 
$stmt = $conn->prepare($reservationCheckQuery);
$stmt->bind_param("s", $customerEmail); // Bind customer email
$stmt->execute();
$reservationResult = $stmt->get_result();

if ($reservationResult->num_rows > 0) {
    $reservationData = $reservationResult->fetch_assoc();
    $reservation_id = $reservationData['reservation_id'];

    // Query to check if a cancellation request exists
    $query = "SELECT status FROM cancellation_requests WHERE reservation_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $reservation_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $cancelation_status = $row['status'];
    }
}

$stmt->close(); // Close the statement
// Check if the user already has a reservation
$reservationCheckQuery = "SELECT * FROM reservations WHERE customer_email = '$customerEmail'";
$reservationCheckResult = mysqli_query($conn, $reservationCheckQuery);

if (mysqli_num_rows($reservationCheckResult) > 0) {
    // User already has a reservation, fetch the existing reservation details
    $reservationData = mysqli_fetch_assoc($reservationCheckResult);

    // Fetch event_name and size_name for the previous reservation using JOIN
    $eventQuery = "
        SELECT et.event_name, es.size_name 
        FROM event_types et
        LEFT JOIN event_sizes es ON es.size_id = '$reservationData[event_size]'
        WHERE et.event_id = '$reservationData[event_id]'
    ";
    $eventResult = mysqli_query($conn, $eventQuery);
    $eventData = mysqli_fetch_assoc($eventResult);

    // Store reservation details for the previous reservation
    $reservationDetails = [
        'customer_name' => $reservationData['customer_name'],
        'customer_email' => $reservationData['customer_email'],
        'customer_phone' => $reservationData['customer_phone'],
        'event_date' => $reservationData['event_date'],
        'event_time' => $reservationData['event_time'],
        'venue_location' => $reservationData['venue_location'],
        'menu_selected' => $reservationData['menu_selected'],
        'total_price' => $reservationData['total_price'],
        'booking_status' => $reservationData['booking_status'],
        'event_name' => $reservationData['event_name'], 
        'size_name' => $reservationData['size_name'], 
        'reservation_id' => $reservationData['reservation_id']
    ];

    // Set flag to disable new reservation creation
    $canMakeReservation = false;
} 

// Handle reservation form submission for new reservation
if (isset($_POST['submit_reservation']) && $canMakeReservation) {
    // Retrieve form inputs securely
    $customer_name = mysqli_real_escape_string($conn, $_POST['customer_name']);
    $customer_email = mysqli_real_escape_string($conn, $_POST['customer_email']);
    $customer_phone = mysqli_real_escape_string($conn, $_POST['customer_phone']);
    $event_id = mysqli_real_escape_string($conn, $_POST['event_type']);
    $event_size = mysqli_real_escape_string($conn, $_POST['event_size']);
    $event_date = mysqli_real_escape_string($conn, $_POST['event_date']);
    $event_time = mysqli_real_escape_string($conn, $_POST['event_time']);
    $venue_location = mysqli_real_escape_string($conn, $_POST['venue']);

    // Query to fetch already reserved dates
    $sql = "SELECT event_date FROM reservations WHERE event_date = '$event_date'";
    $result = mysqli_query($conn, $sql);

    // If the date is already reserved, prevent new reservation
    if (mysqli_num_rows($result) > 0) {
        // Set flag to prevent new reservation
        $canMakeReservation = false;
        echo "This date is already occupied. Please select another date.";
    }

    // Fetch size_id and price_multiplier from event_sizes table based on selected event_size
    $sizeQuery = "SELECT size_id, size_name, price_multiplier FROM event_sizes WHERE size_name = '$event_size'";
    $sizeResult = mysqli_query($conn, $sizeQuery);

    if ($sizeResult && mysqli_num_rows($sizeResult) > 0) {
        $sizeRow = mysqli_fetch_assoc($sizeResult);
        $event_size_id = $sizeRow['size_id'];
        $event_size_name = $sizeRow['size_name']; // Fetch size name
        $price_multiplier = $sizeRow['price_multiplier']; // Store price multiplier
    } else {
        // Handle case where price_multiplier is not found
        echo "<script>alert('Error: Event size not found or invalid.');</script>";
        exit();
    }

    // Handle menu items and calculate total price
    $menu_items = isset($_POST['menu_items']) ? $_POST['menu_items'] : [];
    $total_price = 0;
    $selected_menu_items = [];

    foreach ($menu_items as $menu_id) {
        $menuQuery = "SELECT menu_name, menu_price FROM menu_items WHERE menu_id = $menu_id";
        $menuResult = mysqli_query($conn, $menuQuery);

        if ($menuResult && mysqli_num_rows($menuResult) > 0) {
            $menuRow = mysqli_fetch_assoc($menuResult);
            $selected_menu_items[] = $menuRow['menu_name'];
            $menu_price = $menuRow['menu_price'];

            // Multiply the menu price by the price_multiplier for the event size
            $total_price += $menu_price * $price_multiplier;
        }
    }

    // Convert menu items to a comma-separated string
    $menu_selected = implode(", ", $selected_menu_items);

    // Check if event_id exists in the event_types table
    $eventQuery = "SELECT event_name FROM event_types WHERE event_id = '$event_id'";
    $eventResult = mysqli_query($conn, $eventQuery);

    if (mysqli_num_rows($eventResult) > 0) {
        // Event ID exists, proceed with inserting the reservation
        $eventRow = mysqli_fetch_assoc($eventResult);
        $event_name = $eventRow['event_name']; // Fetch event name

        // Now insert the reservation with event_name and static prices
        $reservationQuery = "INSERT INTO reservations 
        (customer_name, customer_email, customer_phone, event_id, venue_location, event_date, event_time, menu_selected, event_size, size_name, event_name, booking_status, total_price) 
        VALUES ('$customer_name', '$customer_email', '$customer_phone', '$event_id', '$venue_location', '$event_date', '$event_time', '$menu_selected', '$event_size_id', '$event_size_name', '$event_name', 'Pending', '$total_price')";

        // After successful reservation submission
        if (mysqli_query($conn, $reservationQuery)) {
            // Get the reservation ID (for displaying status)
            $reservation_id = mysqli_insert_id($conn);

            // Fetch the reservation details for displaying in the modal
            $reservationQuery = "SELECT * FROM reservations WHERE reservation_id = '$reservation_id'";
            $reservationResult = mysqli_query($conn, $reservationQuery);
            $reservationData = mysqli_fetch_assoc($reservationResult);

            // Store reservation details including event_name and size_name
            $reservationDetails = [
                'customer_name' => $reservationData['customer_name'],
                'customer_email' => $reservationData['customer_email'],
                'customer_phone' => $reservationData['customer_phone'],
                'event_date' => $reservationData['event_date'],
                'event_time' => $reservationData['event_time'],
                'venue_location' => $reservationData['venue_location'],
                'menu_selected' => $reservationData['menu_selected'],
                'total_price' => $reservationData['total_price'],
                'booking_status' => $reservationData['booking_status'],
                'event_name' => $reservationData['event_name'],
                'size_name' => $reservationData['size_name'],
                'reservation_id' => $reservationData['reservation_id']
            ];

            $reservationSuccess = true; // Set success flag
            // Disable reservation button after successful submission
            $canMakeReservation = false;
        } else {
            echo "<script>alert('Error: " . mysqli_error($conn) . "');</script>";
        }
    }
}
// Check if logout is requested
if (isset($_POST['logout'])) {
    session_start();
    session_unset(); // Clear session data
    session_destroy(); // Destroy the session

    // Redirect to index.php after logging out
    header("Location: index.php"); // Redirect to homepage or login page
    exit();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/themes/material_blue.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="reservation.css">
    <script type="text/javascript">
var Tawk_API=Tawk_API||{}, Tawk_LoadStart=new Date();
(function(){
    var s1=document.createElement("script"),
        s0=document.getElementsByTagName("script")[0];
    s1.async=true;
    s1.src='https://embed.tawk.to/6759d027af5bfec1dbda90c9/1ierda6th'; // Use your own Tawk.to widget ID here
    s1.charset='UTF-8';
    s1.setAttribute('crossorigin','*');
    s0.parentNode.insertBefore(s1,s0);
})();

Tawk_API.onLoad = function() {
    var customerEmail = "<?php echo $customerEmail; ?>";  // Fetch the customer email from session or database


    Tawk_API.setAttributes({
        'email': customerEmail
    }, function() {
        console.log("Customer email set to: " + customerEmail);
    });
};
</script>

    
</head>
<body>
 
<header class="py-3">
    <div class="container d-flex justify-content-between align-items-center">
        <div class="logo fw-bold">Delicious Bite</div>
        <nav class="d-flex align-items-center">
            <a href="#about" class="text-white text-decoration-none me-4">About</a>
            <a href="#features" class="text-white text-decoration-none me-4">Features</a>
            <a href="#contact" class="text-white text-decoration-none me-4">Contact</a>
            <!-- Log Out Button -->
            <button type="button" class="btn btn-outline-light" data-bs-toggle="modal" data-bs-target="#logoutModal">Log Out</button>
            
        </nav>
    </div>
</header>
<!-- Log Out Modal -->
<div class="modal fade" id="logoutModal" tabindex="-1" aria-labelledby="logoutModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="logoutModalLabel">Confirm Logout</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Are you sure you want to log out?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <!-- Redirect to index.php -->
                <form action="index.php" method="post" class="d-inline" id="logoutForm">
                    <button type="submit" class="btn btn-primary" id="logoutButton">Log Out</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    // Reset the Crisp session when logout button is clicked
    document.getElementById('logoutButton').addEventListener('click', function() {
        window.$crisp.push(["reset"]);
    });
</script>
 <!-- Main Section -->
 <section class="main text-center">
        <div class="container">
            <h1 class="display-4 fw-bold mb-4">Greetings, <?php echo $userData['username']; ?>! Let’s make your event unforgettable!</h1>
            <p class="lead mb-5">Join us in exploring mouthwatering recipes and culinary tips from around the world.</p>

        </div>

    <!-- Reservation Button -->
    <?php if ($canMakeReservation): ?>
        <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#reservationModal">Make a Reservation</button>
    <?php else: ?>
        <div class="alert alert-warning" role="alert">
        "Your reservation was successful! We'll review your booking soon. Thank you for choosing us!".
        </div>
        <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#invoiceModal">View Invoice</button>
    <?php endif; ?>
</section>
<!-- About Section -->
<section id="about" class="about-section py-5">
<div class="container">
    <div class="row align-items-center mb-5">
        <!-- About Image -->
        <div class="col-lg-6 text-center">
            <img src="https://cloudkitchens.com/static/3bbb9400de0c3a2668dcf2abb8d9f499/Blog-Stock-Images-26-convert.io_.webp" class="img-fluid rounded shadow-lg" alt="Catering Event">
        </div>
        
        <!-- About Text Content -->
        <div class="col-lg-6 text-lg-start text-center mt-4 mt-lg-0">
            <h2 class="mb-4">About Us</h2>
            <p class="lead">At <span class="highlight">Delicious Bites Catering</span>, we believe every event deserves a touch of culinary excellence. From intimate gatherings to grand celebrations, we bring passion, creativity, and precision to every dish we serve.</p>
        </div>
    </div>

    <!-- Decorative Icons Section -->
    <div class="row justify-content-center g-5">
        <!-- Personalized Service -->
        <div class="col-md-4">
            <div class="about-card p-4 border rounded shadow-sm text-center position-relative">
                <i class="bi bi-people-fill display-3 text-warning mb-4"></i>
                <h5>Personalized Service</h5>
                <p>We tailor our menus to your unique vision, making every event a personalized experience.</p>
                <img src="https://media.istockphoto.com/id/1091698288/photo/catering-service-table-set-with-food-in-event.jpg?s=612x612&w=0&k=20&c=_2D5n_j1Yq3AoZ_kPkr0dGsLgtnLO7dTQPLHG-bhP2I=" class="card-bg-img">
            </div>
        </div>

        <!-- Fresh & Quality Ingredients -->
        <div class="col-md-4">
            <div class="about-card p-4 border rounded shadow-sm text-center position-relative">
                <i class="bi bi-award-fill display-3 text-warning mb-4"></i>
                <h5>Fresh & Quality Ingredients</h5>
                <p>We use only the freshest, highest-quality ingredients to ensure every bite is a delight.</p>
                <img src="https://media.istockphoto.com/id/1364257571/photo/fresh-garden-herbs-placed-on-a-wooden-table.jpg?s=612x612&w=0&k=20&c=boNYjQDNbvXjB88edm_AmuFIfCaOOGb8E7hAbFbZaiQ=" class="card-bg-img">
            </div>
        </div>

        <!-- Expertise & Experience -->
        <div class="col-md-4">
            <div class="about-card p-4 border rounded shadow-sm text-center position-relative">
                <i class="bi bi-calendar-event-fill display-3 text-warning mb-4"></i>
                <h5>Experienced Team</h5>
                <p>Our experienced team takes care of every detail, so you can enjoy your event stress-free.</p>
                <img src="https://media.istockphoto.com/id/1287784557/photo/event-planner-and-catering-at-luxury-event.jpg?s=612x612&w=0&k=20&c=r5RHv7GVnGu5WdcKLGRo_FH_qP9UM8AC_ysbvoC5HHM=" class="card-bg-img">
            </div>
        </div>
    </div>
</div>
</section>

<!-- Features Section -->
<section id="features" class="py-5">
<div class="container">
    <h2 class="text-center mb-5">Events We Cater</h2>
    <p class="text-center mb-5">Whether it's a grand wedding, a fun-filled kids' party, or a professional corporate gathering, <span class="highlight">Delicious Bites Catering</span> ensures every event is a success with our exceptional service and delightful menus.</p>
    <div class="row g-4">
        <!-- Weddings Card -->
        <div class="col-md-4">
            <div class="card h-100 shadow-sm">
                <img src="https://www.robertcamba.com/gallery/10.jpg" class="card-img-top uniform-img" alt="Weddings">
                <div class="card-body">
                    <h5 class="card-title">Weddings</h5>
                    <p class="card-text">Create unforgettable moments on your special day with our elegant and customized wedding catering services.</p>
                </div>
            </div>
        </div>

        <!-- Kids' Parties Card -->
        <div class="col-md-4">
            <div class="card h-100 shadow-sm">
                <img src="https://i.ytimg.com/vi/Lx0GK_yZYBs/maxresdefault.jpg" class="card-img-top uniform-img" alt="Kids' Party">
                <div class="card-body">
                    <h5 class="card-title">Kids' Parties</h5>
                    <p class="card-text">Make your child's celebration fun and memorable with kid-friendly menus and exciting treats that everyone will enjoy.</p>
                </div>
            </div>
        </div>

        <!-- Debut Events Card -->
        <div class="col-md-4">
            <div class="card h-100 shadow-sm">
                <img src="https://hizonscatering.com/wp-content/uploads/2017/11/philippineweddingplanner55eventsplace03.jpg" class="card-img-top uniform-img" alt="Corporate Events">
                <div class="card-body">
                    <h5 class="card-title">Milestone Celebration</h5>
                    <p class="card-text">Celebrate your special milestone with an unforgettable debut party. Our catering services are designed to make your 18th birthday a momentous occasion.</p>
                </div>
            </div>
        </div>
    </div>
</div>
</section>

<!-- Contact Section -->
<section id="contact" class="py-5" style="background-color: #ffecb3;">
    <div class="container">
        <h2 class="text-center mb-4 text-warning">
            <i class="bi bi-telephone-fill"></i> Contact Us: 09458147240
        </h2>
        <h2 class="text-center mb-4 text-warning">
            <i class="bi bi-envelope-fill"></i> 
            Email: <a href="mailto:deliciousbite.reservation@gmail.com" class="text-warning text-decoration-none">deliciousbite.reservation@gmail.com</a>
        </h2>
        <div class="social-icons mt-3 d-flex justify-content-center gap-3">
          
            <a href="https://www.google.com/maps/place/25V4%2BX9G+Batangas+State+University+Jose+P.+Laurel+Polytechnic+College,+Malvar,+Batangas/@14.0449448,121.1559532,15z/data=!4m6!3m5!1s0x33bd6ed9735068d7:0x97fd25b226e150e7!8m2!3d14.0449448!4d121.1559532!16s%2Fg%2F11d_889hb0" target="_blank" class="text-decoration-none text-dark">
                <i class="bi bi-geo-alt"></i>
            </a>
        </div>
    </div>
</section>




    <!-- Reservation Modal -->
    <div class="modal fade" id="reservationModal" tabindex="-1" aria-labelledby="reservationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="reservationModalLabel">Make Reservation</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body custom-align">
                <form method="POST" action="">
                    <!-- Personal Details Section -->
                    <h5>Personal Details</h5>
                    <div class="mb-3">
                        <label for="customer_name" class="form-label">Full Name</label>
                        <input type="text" name="customer_name" id="customer_name" class="form-control" value="<?php echo $userData['name']; ?>" readonly required>
                    </div>
                    <div class="mb-3">
                        <label for="customer_email" class="form-label">Email Address</label>
                        <input type="email" name="customer_email" id="customer_email" class="form-control" value="<?php echo $userData['email']; ?>" readonly required>
                    </div>
                    <div class="mb-3">
                        <label for="customer_phone" class="form-label">Phone Number</label>
                        <input type="tel" name="customer_phone" id="customer_phone" class="form-control" pattern="[0-9]+" title="Please enter a valid phone number" required>
                    </div>

                    <!-- Event Details Section -->
                    <h5>Event Details</h5>
                    <div class="mb-3">
                        <label for="event_type" class="form-label">Event Type</label>
                        <select name="event_type" id="event_type" class="form-select" required>
                        <option value="" disabled selected>Select Event Type</option>
                            <?php
                                $eventQuery = "SELECT * FROM event_types";
                                $eventResult = mysqli_query($conn, $eventQuery);
                                while ($row = mysqli_fetch_assoc($eventResult)) {
                                    echo "<option value='{$row['event_id']}'>{$row['event_name']}</option>";
                                }
                            ?>
                        </select>
                    </div>

                    <div class="mb-3">
                            <label for="event_size" class="form-label">Event Size</label>
                            <select name="event_size" id="event_size" class="form-select" required>
                            <option value="" disabled selected>Select Event Size</option>
                                <?php
                                // Fetch event sizes from the database
                                $sizeQuery = "SELECT size_name FROM event_sizes"; 
                                $sizeResult = mysqli_query($conn, $sizeQuery);
                                
                                // Check if there are sizes available in the database
                                if ($sizeResult && mysqli_num_rows($sizeResult) > 0) {
                                    while ($row = mysqli_fetch_assoc($sizeResult)) {
                                        echo "<option value='{$row['size_name']}'>{$row['size_name']}</option>";
                                    }
                                } else {
                                    // Optional: Handle case where no sizes are found
                                    echo "<option value='' disabled>No event sizes available</option>";
                                }
                            ?>
                        </select>
                    </div>

                                        <!-- Menu Section -->
                                        <h5>Choose Menu</h5>
                    <div class="mb-3">
                        <?php
                            $menuQuery = "SELECT menu_id, menu_name, menu_price FROM menu_items";
                            $menuResult = mysqli_query($conn, $menuQuery);
                            while ($row = mysqli_fetch_assoc($menuResult)) {
                                echo "<div class='form-check'>
                                        <input class='form-check-input' type='checkbox' name='menu_items[]' value='{$row['menu_id']}' id='menu_{$row['menu_id']}' data-price='{$row['menu_price']}'>
                                        <label class='form-check-label' for='menu_{$row['menu_id']}'>
                                            {$row['menu_name']}
                                        </label>
                                    </div>";
                            }
                        ?>
                    </div>

                        <div class="mb-3">
                        <label for="event_date" class="form-label">Event Date</label>
                        <input type="date" name="event_date" id="event_date" class="form-control" required>
                    
                        <?php
                            // Fetch reserved dates from the database
                    $reservedDatesQuery = "SELECT event_date FROM reservations";
                    $reservedDatesResult = mysqli_query($conn, $reservedDatesQuery);

                    $reservedDates = [];
                    while ($row = mysqli_fetch_assoc($reservedDatesResult)) {
                        $reservedDates[] = $row['event_date']; // Store reserved dates
                    }

                    // Convert reserved dates to JavaScript array format
                    $reservedDatesJson = json_encode($reservedDates);
                            ?>
                    </div>


                    <div class="mb-3">
                    <label for="event_time" class="form-label">Event Time</label>
                    <select name="event_time" id="event_time" class="form-select" required>
                    <option value="" disabled selected>Select Event Time</option>
                        <?php
                            // Fetch event times from the database
                            $sizeQuery = "SELECT event_time FROM event_time_ranges"; 
                            $sizeResult = mysqli_query($conn, $sizeQuery);
                            
                            // Check if there are times available in the database
                            if ($sizeResult && mysqli_num_rows($sizeResult) > 0) {
                                while ($row = mysqli_fetch_assoc($sizeResult)) {
                                    echo "<option value='{$row['event_time']}'>{$row['event_time']}</option>";
                                }
                            } else {
                                // Optional: Handle case where no times are found
                                echo "<option value='' disabled>No Event Time available</option>";
                            }
                        ?>
                    </select>
                    
                        </div>
                            <h5>Event Details</h5>
                            <div class="mb-3">
                        <label class="form-label">Province </label>
                        <select name="province" class="form-control" id="province" onchange="updateMunicipalities(); updateAddress();">
                            <option value="">Select a province</option>
                            <option value="batangas">Batangas</option>
                        </select>
                        <input type="hidden" class="form-control" name="province_text" id="province-text" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">City / Municipality </label>
                        <select name="city" class="form-control" id="municipality" onchange="updateBarangays(); updateAddress();">
                            <option value="">Select a municipality</option>
                        </select>
                        <input type="hidden" class="form-control" name="city_text" id="city-text" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Barangay *</label>
                        <select name="barangay" class="form-control" id="barangay" onchange="updateAddress();">
                            <option value="">Select a barangay</option>
                        </select>
                        <input type="hidden" class="form-control" name="barangay_text" id="barangay-text" required>
                    </div>

                    <div class="mb-3">
                        <label for="street-text" class="form-label">Street (Optional)</label>
                        <input type="text" class="form-control" name="street_text" id="street-text" onchange="updateAddress();">
                    </div>

                    <!-- Combined address field -->
                    <div class="mb-3">
                    <label for="venue" class="form-label">Venue Location</label>
                    <input type="text" name="venue" id="venue" class="form-control" readonly><!-- Readonly for display -->
                    </div>

                    <div class="mb-3">
                        <h5>Price Breakdown</h5>
                        <div id="menuPreview"></div> 
                        <p id="totalPricePreview"><strong>Total: ₱0.00</strong></p> 
                    </div>

                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="termsCheckbox" required>
                        <label class="form-check-label" for="termsCheckbox">
                            I agree to the <a href="#" data-bs-toggle="modal" data-bs-target="#termsModal">Terms and Conditions</a>.
                        </label>
                    </div>
                    <button type="submit" name="submit_reservation" class="btn btn-primary" id="submitReservation" <?php echo $canMakeReservation ? '' : 'disabled'; ?>> Submit Reservation
                    </button>
                    <button type="button" class="btn btn-secondary" id="clearButton">Clear</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Terms and Conditions Modal -->
<div class="modal fade" id="termsModal" tabindex="-1" aria-labelledby="termsModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="termsModalLabel">Terms and Conditions</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
              <p>
                    Please ensure all information entered is accurate. Any changes to the reservation must be 
                    communicated at least 7 days before the event date.
                </p>
                
                <h5>Cancellation Policy</h5>
                <p>
                    Cancellations must be made at least 7 days in advance . Cancellations 
                    made after this period may incur penalties.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Invoice Modal -->
<div class="modal fade" id="invoiceModal" tabindex="-1" aria-labelledby="invoiceModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="invoiceModalLabel">Invoice</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body custom-align">
                <h5>Customer Information:</h5>
                <p>Name: <?php echo $reservationDetails['customer_name']; ?></p>
                <p>Email: <?php echo $reservationDetails['customer_email']; ?></p>
                <p>Phone: <?php echo $reservationDetails['customer_phone']; ?></p>

                <h5>Event Details:</h5>
                <p>Event Type: <?php echo $reservationDetails['event_name']; ?></p> 
                <p>Event Size: <?php echo $reservationDetails['size_name']; ?></p> 
                <p>Date: <?php echo $reservationDetails['event_date']; ?></p>
                <p>Time: <?php echo $reservationDetails['event_time']; ?></p>
                <p>Venue: <?php echo $reservationDetails['venue_location']; ?></p>

                <h5>Menu Selected:</h5>
                <h5>Menu:</h5>
<ul>
    <?php
    // Split the menu string into individual items
    $menuItems = explode(", ", $reservationDetails['menu_selected']);
    
    // Loop through each item and display it as a list item
    foreach ($menuItems as $item) {
        echo "<li>" . htmlspecialchars($item) . "</li>";
    }
    ?>
</ul>


                <h5>Total Price:</h5>
                <p>₱<?php echo number_format($reservationDetails['total_price'], 2); ?></p>

                    <h5>Reservation Status:</h5>
                    <p class="badge bg-secondary"><?php echo $reservationDetails['booking_status']; ?></p>
                    <h5>Cancellation Status:</h5>
                    <p class="badge bg-secondary"><?php echo htmlspecialchars($cancelation_status); ?></p>
                <!-- Cancel Reservation Button -->
                <button id="cancelReservationBtn" 
                        data-reservation-id="<?php echo $reservationDetails['reservation_id']; ?>" 
                        data-customer-name="<?php echo $reservationDetails['customer_name']; ?>">
                        Cancel Reservation
                </button>
            </div>            
        </div>         
    </div>    
</div>

<!-- Modal for Cancellation Result -->
<div class="modal fade" id="cancelResultModal" tabindex="-1" aria-labelledby="cancelResultModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="cancelResultModalLabel">Cancellation Request Result</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="cancelMessage"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Cancel Message Modal -->
<div class="modal fade" id="cancelMessageModal" tabindex="-1" aria-labelledby="cancelMessageModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="cancelMessageModalLabel">Cancellation Status</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="cancelMessageModalBody">
                <!-- The message will be dynamically inserted here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>   
</div>

<!-- Privacy Policy Modal -->
<div class="modal fade" id="privacyPolicyModal" tabindex="-1" aria-labelledby="privacyPolicyModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="privacyPolicyModalLabel">Privacy Policy</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>
                    At Delicious Bites, we respect your privacy and are committed to protecting your personal information.
                    This Privacy Policy explains how we collect, use, and protect your data.
                </p>
                
                <h5>Data Collection</h5>
                <p>
                    We collect personal data such as your name, email address, phone number, and event details when you 
                    make a reservation or interact with our website.
                </p>

                <h5>Data Usage</h5>
                <p>
                    Your data is used to process reservations, communicate with you about your bookings, and improve 
                    our services.
                </p>

                <h5>Data Protection</h5>
                <p>
                    We use industry-standard security measures to protect your personal data and ensure it is stored safely.
                </p>

                <h5>Third Parties</h5>
                <p>
                    We may share your data with trusted third parties to complete your 
                    reservations. We will never sell your personal information to third parties.
                </p>

                <h5>Your Rights</h5>
                <p>
                    You have the right to request  for deletion of your personal information from our system. If you have any questions 
                    about your data or wish to exercise your rights, please contact us.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- New Terms and Conditions Modal -->
<div class="modal fade" id="termsAndConditionsModal" tabindex="-1" aria-labelledby="termsAndConditionsModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="termsAndConditionsModalLabel">Terms and Conditions</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>
                    Please ensure all information entered is accurate. Any changes to the reservation must be 
                    communicated at least 7 days before the event date.
                </p>
                
                <h5>Cancellation Policy</h5>
                <p>
                    Cancellations must be made at least 7 days in advance. Cancellations 
                    made after this period may incur penalties.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<footer class="py-4">
    <div class="container d-flex justify-content-between align-items-center">
        <p class="text-white mb-0">&copy; 2024 Delicious Bites</p>
        <nav>
            <a href="#" class="text-white text-decoration-none me-3" data-bs-toggle="modal" data-bs-target="#termsAndConditionsModal">Terms & Conditions</a>
            <a href="#" class="text-white text-decoration-none" data-bs-toggle="modal" data-bs-target="#privacyPolicyModal">Privacy Policy</a>
        </nav>
    </div>
</footer>

<!-- Include Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.6/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>

<script>


////clear
document.addEventListener("DOMContentLoaded", function () {
        const reservationModal = document.getElementById("reservationModal");
        const clearButton = document.getElementById("clearButton");

        // Ensure the clear button works only when the modal is present
        if (reservationModal && clearButton) {
            clearButton.addEventListener("click", function () {
                // Confirm before clearing
                const userConfirmed = confirm("Are you sure you want to clear all the fields?");
                if (userConfirmed) {
                    // Clear all input fields inside the modal except name and email
                    const formElements = reservationModal.querySelectorAll("input, select, textarea");

                    // Reset form elements except name and email
                    formElements.forEach(element => {
                        if (element.id !== "customer_name" && element.id !== "customer_email") {
                            if (element.type === "checkbox" || element.type === "radio") {
                                element.checked = false; // Uncheck checkboxes and radio buttons
                            } else {
                                element.value = ""; // Clear input and select values
                            }
                        }
                    });

                    // Reset the terms and condition checkbox
                    const termsCheckbox = document.getElementById("termsCheckbox");
                    if (termsCheckbox) {
                        termsCheckbox.checked = false;
                    }

                    // Reset any dynamic content like menu preview and price preview
                    const menuPreview = document.getElementById("menuPreview");
                    const totalPricePreview = document.getElementById("totalPricePreview");

                    if (menuPreview) menuPreview.innerHTML = ""; // Clear menu preview
                    if (totalPricePreview) totalPricePreview.innerText = "Total: ₱0.00"; // Reset total price

                   
                }
            });
        } else {
            console.error("Reservation modal or clear button not found.");
        }
    });
    //T/c
 document.addEventListener("DOMContentLoaded", function () {
        const reservationModal = new bootstrap.Modal(document.getElementById("reservationModal"));
        const termsModal = new bootstrap.Modal(document.getElementById("termsModal"));

        // Prevent reservation modal from disappearing when terms modal opens
        document.getElementById("termsModal").addEventListener("hidden.bs.modal", function () {
            reservationModal.show(); // Reopen the reservation modal when the terms modal is closed
        });

        // Ensure reservation modal stays open when navigating to terms modal
        document.querySelector('[data-bs-target="#termsModal"]').addEventListener("click", function () {
            reservationModal.hide(); // Hide reservation modal temporarily
        });
    });

//DELETEEEE

    $(document).ready(function () {
    // Check for no reservation flag
    if (typeof noReservation !== "undefined" && noReservation) {
        $('#noReservationMessage').text('No reservation found. Please make a reservation.');
        return;
    }

    $(document).on('click', '#cancelReservationBtn', function () {
        const reservationId = $(this).data('reservation-id');
        const customerName = $(this).data('customer-name');

        if (!reservationId || !customerName) {
            $('#cancelMessage').text('Error: Missing reservation details.');
            return;
        }

        if (confirm('Are you sure you want to cancel this reservation?')) {
            $('#cancelMessage').text('Processing cancellation...');
            const cancelModal = new bootstrap.Modal(document.getElementById('cancelResultModal'));
            cancelModal.show();

            // AJAX to cancel reservation
            $.ajax({
                url: 'cancel_reservation.php',
                type: 'POST',
                data: { reservation_id: reservationId, customer_name: customerName },
                success: function (response) {
                    const result = JSON.parse(response);
                    if (result.success) {
                        $('#cancelMessage').text(result.message);
                        setTimeout(() => cancelModal.hide(), 2000); // Close modal
                        history.replaceState(null, '', location.href); // Prevent form resubmission
                    } else {
                        $('#cancelMessage').text(result.message);
                    }
                },
                error: function () {
                    $('#cancelMessage').text('There was an error. Please try again.');
                }
            });
        }
    });
});



//////MENU SELECTION

document.addEventListener('DOMContentLoaded', function () {
    const menuItemsContainer = document.getElementById('menuPreview');
    const totalPriceElement = document.getElementById('totalPricePreview');
    const menuInputs = document.querySelectorAll("input[name='menu_items[]']");
    const eventSizeSelect = document.getElementById('event_size'); 

    // Function to update the total price and menu breakdown
    function updatePricePreview() {
        let totalPrice = 0;
        let menuDetails = '';
        const selectedEventSize = eventSizeSelect.value; // Get the selected event size

        // Fetch the price multiplier based on the selected event size
        fetch('fetch_price_multiplier.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ event_size: selectedEventSize })
        })
        .then(response => response.json())
        .then(data => {
            const priceMultiplier = data.price_multiplier; // Get the price multiplier

            // Loop through each selected menu item
            menuInputs.forEach(input => {
                if (input.checked) {
                    const menuId = input.value;
                    const menuLabel = input.nextElementSibling.innerText; // Get the label text (menu name)
                    const menuPrice = parseFloat(input.getAttribute('data-price')); // Get the price from the data attribute

                    // Calculate price for the selected item
                    const itemPrice = menuPrice * priceMultiplier;

                    // Add the item to the price breakdown
                    menuDetails += `<p>${menuLabel} - ₱${itemPrice.toFixed(2)}</p>`;

                    // Add to the total price
                    totalPrice += itemPrice;
                }
            });

            // Update the menu preview and total price
            menuItemsContainer.innerHTML = menuDetails || "<p>No menu items selected.</p>";
            totalPriceElement.innerHTML = `<strong>Total: ₱${totalPrice.toFixed(2)}</strong>`;
        })
        .catch(error => {
            console.error('Error fetching price multiplier:', error);
        });
    }

    // Add event listeners to update the preview when a menu item is selected or deselected
    menuInputs.forEach(input => {
        input.addEventListener('change', updatePricePreview);
    });

    // Update price preview when event size is changed
    eventSizeSelect.addEventListener('change', updatePricePreview);
});
 
 //date
 document.addEventListener("DOMContentLoaded", function() {
    // Reserved dates from PHP
    var reservedDates = <?php echo $reservedDatesJson; ?>;

    // Get today's date
    var today = new Date();

    // Format today's date to YYYY-MM-DD
    var todayFormatted = today.toISOString().split("T")[0];

    // Generate the next 7 days as disabled dates
    var disabledDatesNext7Days = [];
    for (var i = 0; i < 7; i++) {
        var date = new Date(today);
        date.setDate(today.getDate() + i);
        disabledDatesNext7Days.push(date.toISOString().split("T")[0]); // Format as YYYY-MM-DD
    }

    // Combine reserved dates, next 7 days, and past dates (disable past dates)
    var allDisabledDates = reservedDates.concat(disabledDatesNext7Days);

    // Initialize Flatpickr with disabled dates (including past dates)
    flatpickr("#event_date", {
        disable: [
            function(date) {
                // Disable past dates
                return date < today; // Disable any date before today
            },
            ...allDisabledDates, // Disable reserved and next 7 days dates
        ], 
        dateFormat: "Y-m-d", // Ensure correct date format for input
    });
});




//venue
const municipalities = {
            batangas: {
            'Agoncillo': ['Adia', 'Bagong Sikat', 'Balangon', 'Banyaga', 'Bangin', 'Barigon', 'Bilibinwang', 'Coral na Munti', 'Guitna', 'Mabini', 'Pamiga', 'Panhulan', 'Pansipit', 'Poblacion', 'Pook', 'San Jacinto', 'San Teodoro', 'Santa Cruz', 'Santo Tomas', 'Subic Ibaba', 'Subic Ilaya'],
             'Alitagtag': ['Balagbag', 'Concepcion', 'Concordia', 'Dalipit East', 'Dalipit West', 'Dominador East', 'Dominador West', 'Munlawin Norte', 'Munlawin Sur', 'Muzon Primero', 'Muzon Segundo', 'Pinagkurusan', 'Ping-As', 'Poblacion East', 'Poblacion West', 'San Jose', 'Santa Cruz', 'Tadlac'],
            'Balayan': ['Baclaran', 'Barangay 1', 'Barangay 10', 'Barangay 11', 'Barangay 12', 'Barangay 2', 'Barangay 3', 'Barangay 4', 'Barangay 5', 'Barangay 6', 'Barangay 7', 'Barangay 8', 'Barangay 9', 'Calan', 'Caloocan', 'Calzada', 'Canda', 'Carenahan', 'Caybunga', 'Cayponce', 'Dalig', 'Dao', 'Dilao', 'Duhatan', 'Durungao', 'Gimalas', 'Gumamela', 'Lagnas', 'Lanatan', 'Langgangan', 'Lucban Pook', 'Lucban Putol', 'Magabe', 'Malalay', 'Munting Tubig', 'Navotas', 'Palikpikan', 'Patugo', 'Pooc', 'Sambat', 'Sampaga', 'San Juan', 'San Piro', 'Santol', 'Sukol', 'Tactac'],
            'Balete': ['Alangilan', 'Calawit', 'Looc', 'Magapi', 'Makina', 'Malabanan', 'Paligawan', 'Palsara', 'Poblacion', 'Sala', 'Sampalocan', 'Solis', 'San Sebastian'],
            'Buan': ['Aplaya', 'As-Is', 'Bagong Silang', 'Bambang', 'Bauang', 'Biga', 'Buhangin', 'Calatagan', 'Cansubong', 'Dela Paz', 'Gulod', 'Ilijan', 'Lalawigan', 'Lumbang Calzada', 'Lumbang Na Bata', 'Madalunot', 'Malaking Pook', 'Maligaya', 'Mansalay', 'Munting Tubig', 'Pahinga', 'Poblacion I', 'Poblacion II', 'Puting Bato East', 'Puting Bato West'],
            'Calatagan': ['Bagong Silang', 'Baha', 'Balibago', 'Balitoc', 'Barangay 1', 'Barangay 2', 'Barangay 3', 'Barangay 4', 'Biga', 'Bucal', 'Carlosa', 'Carretunan', 'Encarnacion', 'Gulod', 'Hukay', 'Lucsuhin', 'Luya', 'Paraiso', 'Quilitisan', 'Real', 'Sambungan', 'Santa Ana', 'Talibayog', 'Talisay'],
            'Cuenca': ['Balagbag', 'Poblacion 1', 'Poblacion 2', 'Poblacion 3', 'Poblacion 4', 'Poblacion 5', 'Poblacion 6', 'Poblacion 7', 'Poblacion 8', 'Bungahan', 'Calumayin', 'Dalipit East', 'Dalipit West', 'Dita', 'Don Juan', 'Emmanuel', 'Ibabao', 'Labac', 'Pinagkaisahan', 'San Felipe', 'San Isidro'],
            'Ibaan': ['Bago', 'Balanga', 'Bungahan', 'Calamias', 'Catandala', 'Coliat', 'Dayapan', 'Lapu-lapu', 'Lucsuhin', 'Mabalor', 'Malainin', 'Matala', 'Munting Tubig', 'Palindan', 'Pangao', 'Panghayaan', 'Poblacion', 'Quilo', 'Sabang', 'Salaban I', 'Salaban II', 'San Agustin', 'Sandalan', 'Sto. Niño', 'Talaibon', 'Tulay Na Patpat'],
            'Laurel': ['As-Is', 'Balakilong', 'Barangay 1', 'Barangay 2', 'Barangay 3', 'Barangay 4', 'Barangay 5', 'Berinayan', 'Bugaan', 'Dayap Itaas', 'Gulod', 'J. Leviste', 'Molinete', 'Niyugan', 'Paliparan', 'San Gabriel', 'San Gregorio', 'Santa Maria', 'Ticub'],
            'Lemery': ['Anak-Dagat', 'Arumahan', 'Ayao-iyao', 'Bagong Pook', 'Bagong Sikat', 'Balanga', 'Bukal', 'Cahilan I', 'Cahilan II', 'Dayapan', 'Dita', 'Gulod', 'Lucky', 'Maguihan', 'Mahabang Dahilig', 'Mahayahay', 'Maigsing Dahilig', 'Maligaya', 'Malinis', 'Masalisi', 'Mataas Na Bayan', 'Matingain I', 'Matingain II', 'Mayasang', 'Niugan', 'Nonong Casto', 'Palanas', 'Payapa Ibaba', 'Payapa Ilaya', 'District I', 'District II', 'District III', 'District IV', 'Rizal', 'Sambal Ibaba', 'Sambal Ilaya', 'San Isidro Ibaba', 'San Isidro Itaas', 'Sangalang', 'Sinisian East', 'Sinisian West', 'Talaga', 'Tubigan', 'Tubuan', 'Wawa Ibaba', 'Wawa Ilaya'],
            'Lian': ['Bagong Pook', 'Balibago', 'Barangay 1', 'Barangay 2', 'Barangay 3', 'Barangay 4', 'Barangay 5', 'Binubusan', 'Bungahan', 'Cumba', 'Humayingan', 'Kapito', 'Lumaniag', 'Luyahan', 'Malaruhatan', 'Matabungkay', 'Prenza', 'Puting-Kahoy', 'San Diego'],
               'Lipa City': ['Adya', 'Anilao', 'Anilao-Labac', 'Antipolo del Norte', 'Antipolo del Sur', 'Bagong Pook', 'Balintawak', 'Bañadero', 'Biclat', 'Bolbok', 'Bugtong na Pulo', 'Bulacnin', 'Calamias', 'Cumba', 'Duhatan', 'Halang', 'Inosloban', 'Kayumanggi', 'Latag', 'Lodlod', 'Lumbang', 'Mabini', 'Malagonlong', 'Malitlit', 'Marawoy', 'Mataas na Lupa', 'Munting Pulo', 'Pagolingin Bata', 'Pagolingin East', 'Pagolingin West', 'Pangao', 'Pinagkawitan', 'Pinagtongulan'],
               'Lobo': ['Apar', 'Balibago', 'Baha', 'Bignay', 'Buhangin', 'Calumpit', 'Durungao', 'Fabrica', 'Jaybanga', 'Lagadlarin', 'Mabilog na Bundok', 'Malabrigo', 'Malalim na Sanog', 'Malapad na Parang', 'Masaguitsit', 'Nagtalongtong', 'Nagtoctoc', 'Olo-olo', 'Pinaghawanan', 'San Miguel', 'San Nicolas', 'Tayuman'],
               'Mabini': ['Anilao East', 'Anilao Proper', 'Bagalangit', 'Bulacan', 'Calamias', 'Estrella', 'Gasang', 'Laurel', 'Ligaya', 'Mainaga', 'Mainit', 'Majuben', 'Malimatoc I', 'Malimatoc II', 'Nag-Iba', 'Pilahan', 'Poblacion', 'Pulang Lupa', 'Pulong Anahao', 'Pulong Balibaguhan', 'Pulong Niogan', 'Saguing', 'Sampaguita', 'San Francisco', 'San Jose', 'San Juan', 'San Teodoro', 'Santa Ana', 'Santa Mesa', 'Santo Niño', 'Santo Tomas', 'Solo', 'Talaga East', 'Talaga Proper'],
               'Malvar': ['Bagong Pook', 'Bilucao', 'Bulihan', 'Luta del Norte', 'Luta del Sur', 'Poblacion', 'San Andres', 'San Fernando', 'San Gregorio', 'San Isidro East', 'San Juan', 'San Pedro I', 'San Pedro II', 'San Pioquinto', 'Santiago'],
               'Mataas Na Kahoy': ['Aga', 'Bayorbor', 'Bubuyan', 'Calingatan', 'District I', 'District II', 'District III', 'District IV', 'Kinalaglagan', 'Loob', 'Lumang Lipa', 'Manggahan', 'Nangkaan', 'San Sebastian', 'Santol', 'Upa'],
               'Nasugbu': ['Aga', 'Balaytigui', 'Banilad', 'Barangay 1', 'Barangay 2', 'Barangay 3', 'Barangay 4', 'Barangay 5', 'Barangay 6', 'Barangay 7', 'Barangay 8', 'Barangay 9', 'Barangay 10', 'Barangay 11', 'Barangay 12', 'Bilaran', 'Bucana', 'Bulihan', 'Bunducan', 'Butucan', 'Calayo', 'Catandaan', 'Cogunan', 'Dayap', 'Kaylaway', 'Kayrilaw', 'Latag', 'Looc', 'Lumbangan', 'Malapad na Bato', 'Mataas na Pulo', 'Maugat', 'Munting Indan', 'Natipuan', 'Pantalan', 'Papaya', 'Putat', 'Reparo', 'Talangan', 'Tumalim', 'Utod', 'Wawa'],
               'Padre Garcia': ['Banaba', 'Banay-banay', 'Bawi', 'Bukal', 'Castillo', 'Cawongan', 'Manggas', 'Maugat East', 'Maugat West', 'Pansol', 'Payapa', 'Poblacion', 'Quilo-quilo North', 'Quilo-quilo South', 'San Felipe', 'San Miguel', 'Tamak', 'Tangob'],
               'San Jose': ['Bagong Pook', 'Bañadero', 'Biga', 'Bolbok', 'Buhangin', 'Calao', 'Calubcub I', 'Calubcub II', 'Duhatan', 'Ibaba', 'Lumbang', 'Mabini', 'Malabanan', 'Mataas na Lupa', 'Poblacion I', 'Poblacion II', 'San Isidro', 'San Juan', 'San Luis', 'San Miguel', 'San Pedro', 'Santo Niño'],
               'San Juan': ['Abung', 'Balagbag', 'Bataan', 'Barualte', 'Buhaynasapa', 'Bulsa', 'Calicanto', 'Calitcalit', 'Calubcub 1.0', 'Calubcub 2.0', 'Catmon', 'Coloconto', 'Escribano', 'Hugom', 'Imelda', 'Janaojanao', 'Laiya Aplaya', 'Laiya Ibabao', 'Libato', 'Lipahan', 'Mabalanoy', 'Maraykit', 'Muzon', 'Nagsaulay', 'Palahanan I', 'Palahanan II', 'Palingowak', 'Pinagbayanan', 'Poblacion', 'Poctol', 'Pulangbato', 'Putingbuhangin', 'Quipot', 'Sampiro', 'Sapangan', 'Sico 1.0', 'Sico 2.0', 'Subukin', 'Talahiban 1.0', 'Talahiban 2.0', 'Ticalan', 'Tipas'],
               'San Nicolas': ['Abelo', 'Alas-as', 'Balete', 'Baluk-baluk', 'Bañadero', 'Buhangin', 'Calao', 'Cawit', 'Concepcion', 'Dapdap', 'Dela Paz', 'Gulod', 'Ibaba', 'Lumbangan', 'Mabini', 'Malalim', 'Mangalang', 'Poblacion', 'San Antonio'],
               'Santo Tomas City': ['Barangay I', 'Barangay II', 'Barangay III', 'Barangay IV', 'San Agustin', 'San Antonio', 'San Bartolome', 'San Felix', 'San Fernando', 'San Francisco', 'San Isidro Norte', 'San Isidro Sur', 'San Joaquin', 'San Jose', 'San Juan', 'San Luis', 'San Miguel', 'San Pablo', 'San Pedro', 'San Rafael', 'San Roque', 'San Vicente', 'Sta. Ana', 'Sta. Anastacia', 'Sta. Clara', 'Sta. Cruz', 'Sta. Elena', 'Sta. Maria', 'Sta. Teresita', 'Santiago'],
               'Taal': ['Apacay', 'Balisong', 'Bihis', 'Bolbok', 'Buli', 'Calubcub', 'Caysasay', 'Caylaway', 'Dapdap', 'Gahol', 'Ilog', 'Imamawo', 'Ipil', 'Laguile', 'Latag', 'Lumbang', 'Mahabang Parang', 'Malalim', 'Mangalang', 'Mataas na Bayan', 'Niyugan', 'Pooc', 'Poblacion I', 'Poblacion II', 'San Antonio', 'San Isidro', 'Santa Ana'],
               'Talisay': ['Aya', 'Balas', 'Banga', 'Buco', 'Caloocan', 'Leynes', 'Miranda', 'Poblacion 1', 'Poblacion 2', 'Poblacion 3', 'Poblacion 4', 'Poblacion 5', 'Poblacion 6', 'Poblacion 7', 'Poblacion 8', 'Quiling', 'Sampaloc', 'San Guillermo', 'Santa Maria', 'Tranca', 'Tumaway'],
                'Tanauan City': ['Altura Bata', 'Altura Matanda', 'Altura-South', 'Ambulong', 'Bañadero', 'Bagbag', 'Bagumbayan', 'Balele', 'Banjo East (Bungkalot)', 'Banjo West (Banjo Laurel)', 'Bilog-bilog', 'Boot', 'Cale', 'Darasa', 'Gonzales', 'Hidalgo', 'Janopol', 'Janopol Oriental', 'Laurel', 'Luyos', 'Mabini', 'Malaking Pulo', 'Maria Paz', 'Maugat', 'Montaña (Ik-ik)', 'Natatas', 'Pagaspas (Balokbalok)', 'Pantay Matanda', 'Pantay Bata', 'Poblacion 1', 'Poblacion 2', 'Poblacion 3', 'Poblacion 4', 'Poblacion 5', 'Poblacion 6', 'Poblacion 7', 'Sala', 'Sambat', 'San Jose', 'Santol (Doña Jacoba Garcia)', 'Santor', 'Sulpoc', 'Suplang', 'Talaga', 'Tinurik', 'Trapiche', 'Ulango', 'Wawa'],
                'Tuy': ['Acle', 'Bayudbud', 'Bolboc', 'Burgos', 'Dalima', 'Dao', 'Duhatan', 'Gimalas', 'Gumamela', 'Lagnas', 'Lanatan', 'Langgangan', 'Lucban Pook', 'Lucban Putol', 'Magabe', 'Malalay', 'Munting Tubig', 'Navotas', 'Palikpikan', 'Patugo']

                // Add more municipalities and barangays here as needed
            }
        };

        function updateMunicipalities() {
            const province = document.getElementById('province').value;
            const municipalitySelect = document.getElementById('municipality');
            const barangaySelect = document.getElementById('barangay');

            municipalitySelect.innerHTML = '<option value="">Select a municipality</option>';
            barangaySelect.innerHTML = '<option value="">Select a barangay</option>';

            if (province && municipalities[province]) {
                for (const [key] of Object.entries(municipalities[province])) {
                    municipalitySelect.innerHTML += `<option value="${key}">${key}</option>`;
                }
            }
            updateAddress();
        }

        function updateBarangays() {
            const province = document.getElementById('province').value;
            const municipality = document.getElementById('municipality').value;
            const barangaySelect = document.getElementById('barangay');

            barangaySelect.innerHTML = '<option value="">Select a barangay</option>';

            if (province && municipality && municipalities[province][municipality]) {
                municipalities[province][municipality].forEach(barangay => {
                    barangaySelect.innerHTML += `<option value="${barangay}">${barangay}</option>`;
                });
            }
            updateAddress();
        }

        function updateAddress() {
            const province = document.getElementById('province').value || '';
            const municipality = document.getElementById('municipality').value || '';
            const barangay = document.getElementById('barangay').value || '';
            const street = document.getElementById('street-text').value || '';

            const fullAddress = [street, barangay, municipality, province].filter(Boolean).join(', ');
            document.getElementById('venue').value = fullAddress;
        }
    // Phone input validation
document.getElementById('customer_phone').addEventListener('input', function(event) {
    // Remove non-numeric characters
    this.value = this.value.replace(/[^0-9]/g, '');

    // Validate phone number format
    const phonePattern = /^09\d{0,9}$/; // Must start with 09 and allow up to 11 characters
    if (!phonePattern.test(this.value) || this.value.length > 11) {
        this.setCustomValidity('Invalid Phone Number');
    } else {
        this.setCustomValidity(''); // Clear error
    }
});

    </script>


</body>

</html>
