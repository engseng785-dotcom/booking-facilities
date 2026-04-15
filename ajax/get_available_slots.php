<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in
if (!is_logged_in()) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Check required parameters
if (!isset($_GET['facility_id']) || !isset($_GET['date'])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Missing parameters']);
    exit;
}

$facility_id = (int)$_GET['facility_id'];
$date = $conn->real_escape_string($_GET['date']);

// Get available time slots
$available_slots = get_available_time_slots($conn, $facility_id, $date);

// Format time slots for display
$formatted_slots = [];
foreach ($available_slots as $start => $end) {
    $formatted_slots[] = [
        'start' => format_time($start),
        'end' => format_time($end),
        'start_raw' => $start,
        'end_raw' => $end
    ];
}

// Return JSON response
header('Content-Type: application/json');
echo json_encode($formatted_slots);
?> 