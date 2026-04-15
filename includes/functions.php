<?php
// Start session if not already started
function session_start_safe() {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
}

// Check if user is logged in
function is_logged_in() {
    session_start_safe();
    return isset($_SESSION['user_id']);
}

// Check if user is admin
function is_admin() {
    session_start_safe();
    return isset($_SESSION['role']) && $_SESSION['role'] == 'admin';
}

// Redirect to a specific page
function redirect($location) {
    header("Location: $location");
    exit;
}

// Display error message
function display_error($message) {
    return "<div class='alert alert-danger'>$message</div>";
}

// Display success message
function display_success($message) {
    return "<div class='alert alert-success'>$message</div>";
}

// Sanitize input
function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

// Format date for display
function format_date($date) {
    return date("F j, Y", strtotime($date));
}

// Format time for display
function format_time($time) {
    return date("g:i A", strtotime($time));
}

// Check if a time slot is available for a facility
function is_time_slot_available($conn, $facility_id, $date, $start_time, $end_time, $booking_id = null) {
    $date = $conn->real_escape_string($date);
    $start_time = $conn->real_escape_string($start_time);
    $end_time = $conn->real_escape_string($end_time);
    $facility_id = (int)$facility_id;
    
    $exclude_condition = "";
    if ($booking_id) {
        $booking_id = (int)$booking_id;
        $exclude_condition = " AND id != $booking_id";
    }
    
    $sql = "SELECT * FROM bookings 
            WHERE facility_id = $facility_id 
            AND booking_date = '$date' 
            AND status != 'cancelled'
            $exclude_condition
            AND (
                (start_time <= '$start_time' AND end_time > '$start_time') OR
                (start_time < '$end_time' AND end_time >= '$end_time') OR
                (start_time >= '$start_time' AND end_time <= '$end_time')
            )";
            
    $result = $conn->query($sql);
    return $result->num_rows === 0;
}

// Get available time slots for a facility on a specific date
function get_available_time_slots($conn, $facility_id, $date) {
    // Define all possible time slots (hourly from 8 AM to 8 PM)
    $all_slots = [
        '08:00:00' => '09:00:00',
        '09:00:00' => '10:00:00',
        '10:00:00' => '11:00:00',
        '11:00:00' => '12:00:00',
        '12:00:00' => '13:00:00',
        '13:00:00' => '14:00:00',
        '14:00:00' => '15:00:00',
        '15:00:00' => '16:00:00',
        '16:00:00' => '17:00:00',
        '17:00:00' => '18:00:00',
        '18:00:00' => '19:00:00',
        '19:00:00' => '20:00:00'
    ];
    
    // Get booked slots
    $facility_id = (int)$facility_id;
    $date = $conn->real_escape_string($date);
    
    $sql = "SELECT start_time, end_time FROM bookings 
            WHERE facility_id = $facility_id 
            AND booking_date = '$date' 
            AND status != 'cancelled'";
            
    $result = $conn->query($sql);
    
    $booked_slots = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $booked_slots[] = [
                'start' => $row['start_time'],
                'end' => $row['end_time']
            ];
        }
    }
    
    // Check which slots are available
    $available_slots = [];
    foreach ($all_slots as $start => $end) {
        $available = true;
        
        foreach ($booked_slots as $booked) {
            if (
                ($start >= $booked['start'] && $start < $booked['end']) ||
                ($end > $booked['start'] && $end <= $booked['end']) ||
                ($start <= $booked['start'] && $end >= $booked['end'])
            ) {
                $available = false;
                break;
            }
        }
        
        if ($available) {
            $available_slots[$start] = $end;
        }
    }
    
    return $available_slots;
}

// Upload an image file
function upload_image($file, $target_dir = "assets/images/") {
    // Create directory if it doesn't exist
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $target_file = $target_dir . basename($file["name"]);
    $image_file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
    
    // Generate a unique filename
    $new_filename = uniqid() . '.' . $image_file_type;
    $target_file = $target_dir . $new_filename;
    
    // Check if image file is an actual image
    $check = getimagesize($file["tmp_name"]);
    if ($check === false) {
        return ["success" => false, "message" => "File is not an image."];
    }
    
    // Check file size (limit to 5MB)
    if ($file["size"] > 5000000) {
        return ["success" => false, "message" => "File is too large. Maximum size is 5MB."];
    }
    
    // Allow only certain file formats
    if ($image_file_type != "jpg" && $image_file_type != "png" && $image_file_type != "jpeg" && $image_file_type != "gif") {
        return ["success" => false, "message" => "Only JPG, JPEG, PNG & GIF files are allowed."];
    }
    
    // Try to upload file
    if (move_uploaded_file($file["tmp_name"], $target_file)) {
        return ["success" => true, "file_path" => $target_file];
    } else {
        return ["success" => false, "message" => "There was an error uploading your file."];
    }
}
?> 