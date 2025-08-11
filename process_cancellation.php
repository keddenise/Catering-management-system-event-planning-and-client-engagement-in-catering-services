<?php
// Database connection
$conn = mysqli_connect("localhost", "root", "", "reservation_system");
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Check if required data is sent
if (isset($_POST['reservation_id'])) {
    $reservationId = $_POST['reservation_id'];
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    // If customer is requesting cancellation
    if (isset($_POST['customer_name'])) {
        $customerName = $_POST['customer_name'];

        // Update the reservation status to pending cancellation
        $query = "UPDATE reservations SET cancel_status = 'pending' WHERE reservation_id = $reservationId";
        if (mysqli_query($conn, $query)) {
            echo json_encode(['success' => true, 'message' => 'Cancellation request submitted successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to submit cancellation request.']);
        }
    }
    
    // If admin approves or declines the cancellation
    elseif ($action == 'approve') {
        // Update the reservation status to cancelled
        $query = "UPDATE reservations SET cancel_status = 'accepted', booking_status = 'cancelled' WHERE reservation_id = $reservationId";
        if (mysqli_query($conn, $query)) {
            echo json_encode(['success' => true, 'message' => 'Cancellation request approved. Reservation cancelled.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to approve cancellation request.']);
        }
    } elseif ($action == 'decline') {
        // Decline the cancellation request
        $query = "UPDATE reservations SET cancel_status = 'declined' WHERE reservation_id = $reservationId";
        if (mysqli_query($conn, $query)) {
            echo json_encode(['success' => true, 'message' => 'Cancellation request declined. Please contact the admin directly.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to decline cancellation request.']);
        }
    }
}
?>