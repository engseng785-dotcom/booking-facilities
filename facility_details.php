<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!is_logged_in()) {
    $_SESSION['error_message'] = "You must be logged in to view facility details.";
    redirect('login.php');
}

// Check if facility ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error_message'] = "Facility ID is required.";
    redirect('facilities.php');
}

$facility_id = (int)$_GET['id'];

// Get facility details
$sql = "SELECT * FROM facilities WHERE id = $facility_id";
$result = $conn->query($sql);

if ($result->num_rows != 1) {
    $_SESSION['error_message'] = "Facility not found.";
    redirect('facilities.php');
}

$facility = $result->fetch_assoc();
$image = !empty($facility['image_path']) ? $facility['image_path'] : 'assets/images/facility-placeholder.jpg';

// Get upcoming bookings for this facility
$today = date('Y-m-d');
$sql = "SELECT b.*, u.full_name FROM bookings b 
        JOIN users u ON b.user_id = u.id 
        WHERE b.facility_id = $facility_id 
        AND b.booking_date >= '$today' 
        AND b.status != 'cancelled' 
        ORDER BY b.booking_date, b.start_time 
        LIMIT 5";
$bookings_result = $conn->query($sql);

// Include header
$pageTitle = $facility['name'];
include 'includes/header.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="index.php">Home</a></li>
        <li class="breadcrumb-item"><a href="facilities.php">Facilities</a></li>
        <li class="breadcrumb-item active" aria-current="page"><?php echo $facility['name']; ?></li>
    </ol>
</nav>

<div class="row">
    <div class="col-md-8">
        <div class="card mb-4">
            <img src="<?php echo $image; ?>" class="card-img-top" alt="<?php echo $facility['name']; ?>">
            <div class="card-body">
                <h1 class="card-title"><?php echo $facility['name']; ?></h1>
                <div class="mb-3">
                    <span class="badge bg-info"><?php echo ucfirst($facility['type']); ?></span>
                    <span class="badge bg-secondary">Capacity: <?php echo $facility['capacity']; ?></span>
                </div>
                <p class="card-text"><strong>Location:</strong> <?php echo $facility['location']; ?></p>
                <p class="card-text"><?php echo nl2br($facility['description']); ?></p>
            </div>
            <div class="card-footer bg-white">
                <a href="book_facility.php?id=<?php echo $facility['id']; ?>" class="btn btn-primary">Book This Facility</a>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Upcoming Bookings</h5>
            </div>
            <div class="card-body">
                <?php if ($bookings_result->num_rows > 0): ?>
                    <div class="list-group list-group-flush">
                        <?php while ($booking = $bookings_result->fetch_assoc()): ?>
                            <div class="list-group-item">
                                <div class="d-flex w-100 justify-content-between">
                                    <h6 class="mb-1"><?php echo format_date($booking['booking_date']); ?></h6>
                                    <small class="text-muted"><?php echo format_time($booking['start_time']); ?> - <?php echo format_time($booking['end_time']); ?></small>
                                </div>
                                <p class="mb-1"><?php echo $booking['purpose']; ?></p>
                                <?php if (is_admin()): ?>
                                    <small>Booked by: <?php echo $booking['full_name']; ?></small>
                                <?php endif; ?>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted">No upcoming bookings for this facility.</p>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Facility Details</h5>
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
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        Status
                        <span class="badge bg-success">Available</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer
include 'includes/footer.php';
?> 