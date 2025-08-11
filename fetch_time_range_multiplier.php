<?php
include 'db_connect.php'; // Include your database connection file

// Read the POSTed time_range
$time_range = json_decode(file_get_contents('php://input'), true)['time_range'];

// Initialize response array
$response = array();

// Check if time_range is provided
if (!empty($time_range)) {
    // Query to get the time pricing for the selected time range
    $query = "SELECT time_pricing FROM event_time_ranges WHERE time_range_id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $time_range); // Bind the time_range as an integer parameter
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $time_pricing);
    
    if (mysqli_stmt_fetch($stmt)) {
        // Return the time pricing as a JSON response
        $response['time_pricing'] = $time_pricing;
    } else {
        // If no time pricing found, send an error response
        $response['error'] = 'No time pricing found for the selected time range.';
    }
    mysqli_stmt_close($stmt);
} else {
    // If no time_range is provided, return an error
    $response['error'] = 'Invalid time range.';
}

// Send the response as JSON
header('Content-Type: application/json');
echo json_encode($response);

?>
