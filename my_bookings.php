<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!is_logged_in()) {
    $_SESSION['error_message'] = "You must be logged in to view your bookings.";
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Process booking cancellation
if (isset($_POST['cancel_booking']) && isset($_POST['booking_id'])) {
    $booking_id = (int)$_POST['booking_id'];
    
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

// Get user's bookings
$sql = "SELECT b.*, f.name AS facility_name, f.type AS facility_type 
        FROM bookings b 
        JOIN facilities f ON b.facility_id = f.id 
        WHERE b.user_id = $user_id 
        ORDER BY b.booking_date DESC, b.start_time DESC";
$result = $conn->query($sql);

// Include header
$pageTitle = "My Bookings";
include 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>My Bookings</h1>
    <a href="facilities.php" class="btn btn-primary">Book New Facility</a>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <ul class="nav nav-tabs" id="bookingTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="upcoming-tab" data-bs-toggle="tab" data-bs-target="#upcoming" type="button" role="tab" aria-controls="upcoming" aria-selected="true">Upcoming</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="past-tab" data-bs-toggle="tab" data-bs-target="#past" type="button" role="tab" aria-controls="past" aria-selected="false">Past</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="cancelled-tab" data-bs-toggle="tab" data-bs-target="#cancelled" type="button" role="tab" aria-controls="cancelled" aria-selected="false">Cancelled</button>
            </li>
        </ul>
        <div class="tab-content pt-4" id="bookingTabsContent">
            <!-- Upcoming Bookings -->
            <div class="tab-pane fade show active" id="upcoming" role="tabpanel" aria-labelledby="upcoming-tab">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Facility</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Purpose</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $today = date('Y-m-d');
                            $has_upcoming = false;
                            
                            if ($result->num_rows > 0) {
                                // Reset result pointer
                                $result->data_seek(0);
                                
                                while ($row = $result->fetch_assoc()) {
                                    if ($row['status'] != 'cancelled' && $row['booking_date'] >= $today) {
                                        $has_upcoming = true;
                                        $status_class = '';
                                        
                                        switch ($row['status']) {
                                            case 'pending':
                                                $status_class = 'bg-warning text-dark';
                                                break;
                                            case 'approved':
                                                $status_class = 'bg-success';
                                                break;
                                            case 'rejected':
                                                $status_class = 'bg-danger';
                                                break;
                                        }
                                        ?>
                                        <tr>
                                            <td>
                                                <a href="facility_details.php?id=<?php echo $row['facility_id']; ?>">
                                                    <?php echo $row['facility_name']; ?>
                                                </a>
                                                <span class="badge bg-info"><?php echo ucfirst($row['facility_type']); ?></span>
                                            </td>
                                            <td><?php echo format_date($row['booking_date']); ?></td>
                                            <td><?php echo format_time($row['start_time']); ?> - <?php echo format_time($row['end_time']); ?></td>
                                            <td><?php echo $row['purpose']; ?></td>
                                            <td><span class="badge <?php echo $status_class; ?>"><?php echo ucfirst($row['status']); ?></span></td>
                                            <td>
                                                <a href="booking_details.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-secondary">Details</a>
                                                
                                                <?php if ($row['status'] != 'rejected'): ?>
                                                    <form method="post" action="" class="d-inline" onsubmit="return confirm('Are you sure you want to cancel this booking?');">
                                                        <input type="hidden" name="booking_id" value="<?php echo $row['id']; ?>">
                                                        <button type="submit" name="cancel_booking" class="btn btn-sm btn-outline-danger">Cancel</button>
                                                    </form>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php
                                    }
                                }
                            }
                            
                            if (!$has_upcoming) {
                                echo '<tr><td colspan="6" class="text-center">No upcoming bookings.</td></tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Past Bookings -->
            <div class="tab-pane fade" id="past" role="tabpanel" aria-labelledby="past-tab">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Facility</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Purpose</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $has_past = false;
                            
                            if ($result->num_rows > 0) {
                                // Reset result pointer
                                $result->data_seek(0);
                                
                                while ($row = $result->fetch_assoc()) {
                                    if ($row['status'] != 'cancelled' && $row['booking_date'] < $today) {
                                        $has_past = true;
                                        $status_class = '';
                                        
                                        switch ($row['status']) {
                                            case 'pending':
                                                $status_class = 'bg-warning text-dark';
                                                break;
                                            case 'approved':
                                                $status_class = 'bg-success';
                                                break;
                                            case 'rejected':
                                                $status_class = 'bg-danger';
                                                break;
                                        }
                                        ?>
                                        <tr>
                                            <td>
                                                <a href="facility_details.php?id=<?php echo $row['facility_id']; ?>">
                                                    <?php echo $row['facility_name']; ?>
                                                </a>
                                                <span class="badge bg-info"><?php echo ucfirst($row['facility_type']); ?></span>
                                            </td>
                                            <td><?php echo format_date($row['booking_date']); ?></td>
                                            <td><?php echo format_time($row['start_time']); ?> - <?php echo format_time($row['end_time']); ?></td>
                                            <td><?php echo $row['purpose']; ?></td>
                                            <td><span class="badge <?php echo $status_class; ?>"><?php echo ucfirst($row['status']); ?></span></td>
                                            <td>
                                                <a href="booking_details.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-secondary">Details</a>
                                            </td>
                                        </tr>
                                        <?php
                                    }
                                }
                            }
                            
                            if (!$has_past) {
                                echo '<tr><td colspan="6" class="text-center">No past bookings.</td></tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Cancelled Bookings -->
            <div class="tab-pane fade" id="cancelled" role="tabpanel" aria-labelledby="cancelled-tab">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Facility</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Purpose</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $has_cancelled = false;
                            
                            if ($result->num_rows > 0) {
                                // Reset result pointer
                                $result->data_seek(0);
                                
                                while ($row = $result->fetch_assoc()) {
                                    if ($row['status'] == 'cancelled') {
                                        $has_cancelled = true;
                                        ?>
                                        <tr>
                                            <td>
                                                <a href="facility_details.php?id=<?php echo $row['facility_id']; ?>">
                                                    <?php echo $row['facility_name']; ?>
                                                </a>
                                                <span class="badge bg-info"><?php echo ucfirst($row['facility_type']); ?></span>
                                            </td>
                                            <td><?php echo format_date($row['booking_date']); ?></td>
                                            <td><?php echo format_time($row['start_time']); ?> - <?php echo format_time($row['end_time']); ?></td>
                                            <td><?php echo $row['purpose']; ?></td>
                                            <td>
                                                <a href="booking_details.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-secondary">Details</a>
                                            </td>
                                        </tr>
                                        <?php
                                    }
                                }
                            }
                            
                            if (!$has_cancelled) {
                                echo '<tr><td colspan="5" class="text-center">No cancelled bookings.</td></tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer
include 'includes/footer.php';
?> 