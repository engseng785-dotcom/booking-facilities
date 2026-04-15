<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!is_logged_in()) {
    $_SESSION['error_message'] = "You must be logged in to book facilities.";
    redirect('login.php');
}

// Check if facility ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error_message'] = "Facility ID is required.";
    redirect('facilities.php');
}

$facility_id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Get facility details
$sql = "SELECT * FROM facilities WHERE id = $facility_id AND status = 'available'";
$result = $conn->query($sql);

if ($result->num_rows != 1) {
    $_SESSION['error_message'] = "Facility not found or not available.";
    redirect('facilities.php');
}

$facility = $result->fetch_assoc();

// Process booking form
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $booking_date = $conn->real_escape_string($_POST['booking_date']);
    $start_time = $conn->real_escape_string($_POST['start_time']);
    $end_time = $conn->real_escape_string($_POST['end_time']);
    $purpose = $conn->real_escape_string($_POST['purpose']);
    
    // Debug time values
    error_log("Start time: " . $start_time);
    error_log("End time: " . $end_time);
    
    // Convert time format if needed (from "10:00 AM" to "10:00:00")
    if (strpos($start_time, 'AM') !== false || strpos($start_time, 'PM') !== false) {
        $start_time = date('H:i:s', strtotime($start_time));
        $end_time = date('H:i:s', strtotime($end_time));
    }
    
    // Debug converted time values
    error_log("Converted start time: " . $start_time);
    error_log("Converted end time: " . $end_time);
    
    // Validate input
    if (empty($booking_date) || empty($start_time) || empty($end_time) || empty($purpose)) {
        $error = "Please fill in all required fields.";
    } elseif (strtotime($booking_date) < strtotime(date('Y-m-d'))) {
        $error = "Booking date cannot be in the past.";
    } elseif (strtotime($start_time) >= strtotime($end_time)) {
        $error = "End time must be after start time.";
    } else {
        // Check if time slot is available
        if (is_time_slot_available($conn, $facility_id, $booking_date, $start_time, $end_time)) {
            // Insert booking
            $sql = "INSERT INTO bookings (user_id, facility_id, booking_date, start_time, end_time, purpose, status) 
                    VALUES ($user_id, $facility_id, '$booking_date', '$start_time', '$end_time', '$purpose', 'pending')";
            
            if ($conn->query($sql) === TRUE) {
                $booking_id = $conn->insert_id;
                
                // Process equipment if selected
                if (isset($_POST['equipment']) && is_array($_POST['equipment'])) {
                    foreach ($_POST['equipment'] as $equipment_id => $quantity) {
                        $equipment_id = (int)$equipment_id;
                        $quantity = (int)$quantity;
                        
                        if ($quantity > 0) {
                            $sql = "INSERT INTO equipment_bookings (booking_id, equipment_id, quantity) 
                                    VALUES ($booking_id, $equipment_id, $quantity)";
                            $conn->query($sql);
                        }
                    }
                }
                
                $success = "Booking request submitted successfully! Your booking is pending approval.";
            } else {
                $error = "Error: " . $conn->error;
            }
        } else {
            $error = "The selected time slot is not available. Please choose another time.";
        }
    }
}

// Get available equipment
$sql = "SELECT * FROM equipment WHERE status = 'available' AND quantity > 0 ORDER BY name";
$equipment_result = $conn->query($sql);

// Include header
$pageTitle = "Book " . $facility['name'];
include 'includes/header.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="index.php">Home</a></li>
        <li class="breadcrumb-item"><a href="facilities.php">Facilities</a></li>
        <li class="breadcrumb-item"><a href="facility_details.php?id=<?php echo $facility_id; ?>"><?php echo $facility['name']; ?></a></li>
        <li class="breadcrumb-item active" aria-current="page">Book</li>
    </ol>
</nav>

<div class="row">
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header">
                <h2 class="mb-0">Book <?php echo $facility['name']; ?></h2>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                    <div class="text-center mt-4">
                        <a href="my_bookings.php" class="btn btn-primary">View My Bookings</a>
                        <a href="facilities.php" class="btn btn-outline-secondary">Browse More Facilities</a>
                    </div>
                <?php else: ?>
                    <form method="post" action="" id="booking-form">
                        <input type="hidden" id="facility-id" value="<?php echo $facility_id; ?>">
                        
                        <div class="row mb-4">
                            <div class="col-md-12">
                                <label class="form-label">Select Date</label>
                                <div class="calendar" id="booking-calendar">
                                    <div class="calendar-header">
                                        <button type="button" id="prev-month" class="btn btn-sm btn-outline-light"><i class="fas fa-chevron-left"></i></button>
                                        <span id="calendar-month-year"></span>
                                        <button type="button" id="next-month" class="btn btn-sm btn-outline-light"><i class="fas fa-chevron-right"></i></button>
                                    </div>
                                    <div class="calendar-days" id="calendar-days"></div>
                                </div>
                                <input type="hidden" name="booking_date" id="booking-date" required>
                            </div>
                        </div>
                        
                        <div class="row mb-4">
                            <div class="col-md-12">
                                <label class="form-label">Select Time Slot</label>
                                <div id="time-slots" class="d-flex flex-wrap gap-2">
                                    <div class="alert alert-info">Please select a date first.</div>
                                </div>
                                <input type="hidden" name="start_time" id="start-time" required>
                                <input type="hidden" name="end_time" id="end-time" required>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="purpose" class="form-label">Purpose of Booking</label>
                            <textarea class="form-control" id="booking-purpose" name="purpose" rows="3" required></textarea>
                        </div>
                        
                        <?php if ($equipment_result->num_rows > 0): ?>
                            <div class="mb-4">
                                <label class="form-label">Equipment Needed</label>
                                <div class="card">
                                    <div class="card-body">
                                        <div class="row">
                                            <?php while ($equipment = $equipment_result->fetch_assoc()): ?>
                                                <div class="col-md-6 mb-2">
                                                    <div class="form-check">
                                                        <input class="form-check-input equipment-item" type="checkbox" data-id="<?php echo $equipment['id']; ?>" id="equipment-<?php echo $equipment['id']; ?>">
                                                        <label class="form-check-label" for="equipment-<?php echo $equipment['id']; ?>">
                                                            <?php echo $equipment['name']; ?> (<?php echo $equipment['quantity']; ?> available)
                                                        </label>
                                                    </div>
                                                    <div class="input-group mt-1">
                                                        <span class="input-group-text">Qty</span>
                                                        <input type="number" class="form-control" name="equipment[<?php echo $equipment['id']; ?>]" id="equipment-quantity-<?php echo $equipment['id']; ?>" value="1" min="1" max="<?php echo $equipment['quantity']; ?>" disabled>
                                                    </div>
                                                </div>
                                            <?php endwhile; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">Submit Booking Request</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Facility Information</h5>
            </div>
            <div class="card-body">
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        Type
                        <span><?php echo ucfirst($facility['type']); ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        Capacity
                        <span><?php echo $facility['capacity']; ?> people</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        Location
                        <span><?php echo $facility['location']; ?></span>
                    </li>
                </ul>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Booking Instructions</h5>
            </div>
            <div class="card-body">
                <ol class="mb-0">
                    <li>Select a date from the calendar.</li>
                    <li>Choose an available time slot.</li>
                    <li>Enter the purpose of your booking.</li>
                    <li>Select any equipment you need (optional).</li>
                    <li>Submit your booking request.</li>
                </ol>
                <hr>
                <p class="text-muted mb-0">Note: All bookings require approval from an administrator.</p>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer
include 'includes/footer.php';
?> 