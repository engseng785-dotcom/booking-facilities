<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!is_logged_in()) {
    $_SESSION['error_message'] = "You must be logged in to view booking details.";
    redirect('login.php');
}

// Check if booking ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error_message'] = "Booking ID is required.";
    redirect('my_bookings.php');
}

$booking_id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Process booking cancellation
if (isset($_POST['cancel_booking'])) {
    // Check if booking belongs to the user
    $sql = "SELECT * FROM bookings WHERE id = $booking_id AND user_id = $user_id";
    $result = $conn->query($sql);
    
    if ($result->num_rows == 1) {
        $booking = $result->fetch_assoc();
        
        // Check if booking can be cancelled (not in the past and not already cancelled)
        if ($booking['status'] != 'cancelled' && strtotime($booking['booking_date']) >= strtotime(date('Y-m-d'))) {
            $sql = "UPDATE bookings SET status = 'cancelled' WHERE id = $booking_id";
            
            if ($conn->query($sql) === TRUE) {
                $success = "Booking cancelled successfully.";
            } else {
                $error = "Error cancelling booking: " . $conn->error;
            }
        } else {
            $error = "This booking cannot be cancelled.";
        }
    } else {
        $error = "Invalid booking.";
    }
}

// Get booking details
$sql = "SELECT b.*, f.name AS facility_name, f.type AS facility_type, f.location, f.capacity, u.full_name AS user_name 
        FROM bookings b 
        JOIN facilities f ON b.facility_id = f.id 
        JOIN users u ON b.user_id = u.id 
        WHERE b.id = $booking_id AND (b.user_id = $user_id OR " . (is_admin() ? "1=1" : "1=0") . ")";
$result = $conn->query($sql);

if ($result->num_rows != 1) {
    $_SESSION['error_message'] = "Booking not found or you don't have permission to view it.";
    redirect('my_bookings.php');
}

$booking = $result->fetch_assoc();

// Get equipment for this booking
$sql = "SELECT eb.quantity, e.name, e.type 
        FROM equipment_bookings eb 
        JOIN equipment e ON eb.equipment_id = e.id 
        WHERE eb.booking_id = $booking_id";
$equipment_result = $conn->query($sql);

// Include header
$pageTitle = "Booking Details";
include 'includes/header.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="index.php">Home</a></li>
        <li class="breadcrumb-item"><a href="my_bookings.php">My Bookings</a></li>
        <li class="breadcrumb-item active" aria-current="page">Booking Details</li>
    </ol>
</nav>

<?php if ($success): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="mb-0">Booking Details</h2>
                <?php
                $status_class = '';
                switch ($booking['status']) {
                    case 'pending':
                        $status_class = 'bg-warning text-dark';
                        break;
                    case 'approved':
                        $status_class = 'bg-success';
                        break;
                    case 'rejected':
                        $status_class = 'bg-danger';
                        break;
                    case 'cancelled':
                        $status_class = 'bg-secondary';
                        break;
                }
                ?>
                <span class="badge <?php echo $status_class; ?>"><?php echo ucfirst($booking['status']); ?></span>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-4 fw-bold">Facility:</div>
                    <div class="col-md-8">
                        <a href="facility_details.php?id=<?php echo $booking['facility_id']; ?>">
                            <?php echo $booking['facility_name']; ?>
                        </a>
                        <span class="badge bg-info ms-2"><?php echo ucfirst($booking['facility_type']); ?></span>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-4 fw-bold">Location:</div>
                    <div class="col-md-8"><?php echo $booking['location']; ?></div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-4 fw-bold">Date:</div>
                    <div class="col-md-8"><?php echo format_date($booking['booking_date']); ?></div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-4 fw-bold">Time:</div>
                    <div class="col-md-8"><?php echo format_time($booking['start_time']); ?> - <?php echo format_time($booking['end_time']); ?></div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-4 fw-bold">Purpose:</div>
                    <div class="col-md-8"><?php echo nl2br($booking['purpose']); ?></div>
                </div>
                
                <?php if (is_admin()): ?>
                <div class="row mb-3">
                    <div class="col-md-4 fw-bold">Booked By:</div>
                    <div class="col-md-8"><?php echo $booking['user_name']; ?></div>
                </div>
                <?php endif; ?>
                
                <div class="row mb-3">
                    <div class="col-md-4 fw-bold">Booking Date:</div>
                    <div class="col-md-8"><?php echo format_date($booking['created_at']); ?></div>
                </div>
                
                <?php if ($equipment_result->num_rows > 0): ?>
                <div class="row mb-3">
                    <div class="col-md-4 fw-bold">Equipment:</div>
                    <div class="col-md-8">
                        <ul class="list-group">
                            <?php while ($equipment = $equipment_result->fetch_assoc()): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <?php echo $equipment['name']; ?>
                                    <span class="badge bg-primary rounded-pill"><?php echo $equipment['quantity']; ?></span>
                                </li>
                            <?php endwhile; ?>
                        </ul>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <div class="card-footer">
                <div class="d-flex justify-content-between">
                    <a href="my_bookings.php" class="btn btn-outline-secondary">Back to My Bookings</a>
                    
                    <?php if ($booking['status'] != 'cancelled' && $booking['status'] != 'rejected' && strtotime($booking['booking_date']) >= strtotime(date('Y-m-d'))): ?>
                        <form method="post" action="" onsubmit="return confirm('Are you sure you want to cancel this booking?');">
                            <button type="submit" name="cancel_booking" class="btn btn-danger">Cancel Booking</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Facility Information</h5>
            </div>
            <div class="card-body">
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        Type
                        <span><?php echo ucfirst($booking['facility_type']); ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        Capacity
                        <span><?php echo $booking['capacity']; ?> people</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        Location
                        <span><?php echo $booking['location']; ?></span>
                    </li>
                </ul>
                <div class="mt-3">
                    <a href="facility_details.php?id=<?php echo $booking['facility_id']; ?>" class="btn btn-outline-primary w-100">View Facility</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer
include 'includes/footer.php';
?> 