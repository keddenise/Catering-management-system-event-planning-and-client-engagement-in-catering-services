<?php
session_start();
include 'db_connect.php'; // Your database connection

// Check if the user is logged in
if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}

// Fetch the logged-in user's details
$username = $_SESSION['username'];
$userQuery = "SELECT * FROM users WHERE username = ?";
$stmt = $conn->prepare($userQuery);
$stmt->bind_param("s", $username);
$stmt->execute();
$userResult = $stmt->get_result();
$userData = $userResult->fetch_assoc();
$stmt->close();

$customerEmail = $userData['email'];

// Check for existing reservation
$reservationQuery = "SELECT * FROM reservations WHERE customer_email = ?";
$stmt = $conn->prepare($reservationQuery);
$stmt->bind_param("s", $customerEmail);
$stmt->execute();
$reservationResult = $stmt->get_result();
$stmt->close();

if ($reservationResult->num_rows === 0) {
    // Set session flag and respond to the client
    $_SESSION['no_reservation'] = true;

    echo json_encode([
        'success' => false,
        'message' => 'No reservation found for the user.'
    ]);
    exit();
}

// Process cancellation request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reservationData = $reservationResult->fetch_assoc();
    $reservationId = $reservationData['reservation_id'];
    $customerName = $reservationData['customer_name'];

    // Check for pending or declined cancellation requests
    $checkQuery = "SELECT * FROM cancellation_requests WHERE reservation_id = ? AND (status = 'Pending' OR status = 'Declined')";
    $stmt = $conn->prepare($checkQuery);
    $stmt->bind_param("i", $reservationId);
    $stmt->execute();
    $checkResult = $stmt->get_result();

    if ($checkResult->num_rows > 0) {
        $requestData = $checkResult->fetch_assoc();
        if ($requestData['status'] == 'Declined') {
            echo json_encode([
                'success' => false,
                'message' => 'The admin declined the reservation. Please contact the admin.'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'You already have a pending cancellation request.'
            ]);
        }
    } else {
        $insertQuery = "INSERT INTO cancellation_requests (reservation_id, customer_name, status) VALUES (?, ?, 'Pending')";
        $stmt = $conn->prepare($insertQuery);
        $stmt->bind_param("is", $reservationId, $customerName);

        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'message' => 'Your cancellation request has been submitted successfully.'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Failed to submit cancellation request. Please try again.'
            ]);
        }
        $stmt->close();
    }
}

mysqli_close($conn);
?>
