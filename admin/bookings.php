<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is admin
if (!is_logged_in() || $_SESSION['role'] !== 'admin') {
    $_SESSION['error_message'] = "You must be logged in as an administrator to view this page.";
    redirect('../login.php');
}

$success = '';
$error = '';

// Process booking actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Change booking status
    if (isset($_POST['change_status'])) {
        $booking_id = (int)$_POST['booking_id'];
        $status = $conn->real_escape_string($_POST['status']);
        
        $sql = "UPDATE bookings SET status = '$status' WHERE id = $booking_id";
        
        if ($conn->query($sql) === TRUE) {
            $success = "Booking status updated successfully.";
        } else {
            $error = "Error updating booking status: " . $conn->error;
        }
    }
    
    // Delete booking
    if (isset($_POST['delete_booking'])) {
        $booking_id = (int)$_POST['booking_id'];
        
        $sql = "DELETE FROM bookings WHERE id = $booking_id";
        
        if ($conn->query($sql) === TRUE) {
            $success = "Booking deleted successfully.";
        } else {
            $error = "Error deleting booking: " . $conn->error;
        }
    }
}

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$date_filter = isset($_GET['date']) ? $_GET['date'] : '';
$facility_filter = isset($_GET['facility']) ? (int)$_GET['facility'] : 0;

// Build query
$sql = "SELECT b.*, u.username, u.full_name, f.name as facility_name, f.type as facility_type
        FROM bookings b
        JOIN users u ON b.user_id = u.id
        JOIN facilities f ON b.facility_id = f.id
        WHERE 1=1";

// Add filters
if (!empty($status_filter)) {
    $status_filter = $conn->real_escape_string($status_filter);
    $sql .= " AND b.status = '$status_filter'";
}

if (!empty($date_filter)) {
    $date_filter = $conn->real_escape_string($date_filter);
    $sql .= " AND b.booking_date = '$date_filter'";
}

if ($facility_filter > 0) {
    $sql .= " AND b.facility_id = $facility_filter";
}

// Order by
$sql .= " ORDER BY b.booking_date DESC, b.start_time ASC";

// Execute query
$bookings_result = $conn->query($sql);

// Get facilities for filter dropdown
$sql = "SELECT id, name FROM facilities ORDER BY name ASC";
$facilities_result = $conn->query($sql);

// Include header
$pageTitle = "Manage Bookings";
include 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Manage Bookings</h1>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<!-- Filter Form -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0">Filter Bookings</h5>
    </div>
    <div class="card-body">
        <form method="get" action="" class="row g-3">
            <div class="col-md-4">
                <label for="status" class="form-label">Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="">All Statuses</option>
                    <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="approved" <?php echo $status_filter == 'approved' ? 'selected' : ''; ?>>Approved</option>
                    <option value="rejected" <?php echo $status_filter == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                    <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                </select>
            </div>
            
            <div class="col-md-4">
                <label for="date" class="form-label">Date</label>
                <input type="date" class="form-control" id="date" name="date" value="<?php echo $date_filter; ?>">
            </div>
            
            <div class="col-md-4">
                <label for="facility" class="form-label">Facility</label>
                <select class="form-select" id="facility" name="facility">
                    <option value="0">All Facilities</option>
                    <?php while ($facility = $facilities_result->fetch_assoc()): ?>
                        <option value="<?php echo $facility['id']; ?>" <?php echo $facility_filter == $facility['id'] ? 'selected' : ''; ?>>
                            <?php echo $facility['name']; ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="col-12">
                <button type="submit" class="btn btn-primary">Apply Filters</button>
                <a href="bookings.php" class="btn btn-secondary">Clear Filters</a>
            </div>
        </form>
    </div>
</div>

<!-- Bookings List -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Bookings</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Facility</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Purpose</th>
                        <th>Status</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($bookings_result->num_rows > 0): ?>
                        <?php while ($booking = $bookings_result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $booking['id']; ?></td>
                                <td><?php echo $booking['full_name']; ?></td>
                                <td><?php echo $booking['facility_name']; ?></td>
                                <td><?php echo date('M j, Y', strtotime($booking['booking_date'])); ?></td>
                                <td><?php echo date('g:i A', strtotime($booking['start_time'])) . ' - ' . date('g:i A', strtotime($booking['end_time'])); ?></td>
                                <td><?php echo $booking['purpose']; ?></td>
                                <td>
                                    <?php if ($booking['status'] == 'pending'): ?>
                                        <span class="badge bg-warning">Pending</span>
                                    <?php elseif ($booking['status'] == 'approved'): ?>
                                        <span class="badge bg-success">Approved</span>
                                    <?php elseif ($booking['status'] == 'rejected'): ?>
                                        <span class="badge bg-danger">Rejected</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Cancelled</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($booking['created_at'])); ?></td>
                                <td>
                                    <div class="btn-group">
                                        <a href="booking_details.php?id=<?php echo $booking['id']; ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <button type="button" class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#changeStatusModal<?php echo $booking['id']; ?>">
                                            <i class="fas fa-exchange-alt"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteBookingModal<?php echo $booking['id']; ?>">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </div>
                                    
                                    <!-- Change Status Modal -->
                                    <div class="modal fade" id="changeStatusModal<?php echo $booking['id']; ?>" tabindex="-1" aria-labelledby="changeStatusModalLabel<?php echo $booking['id']; ?>" aria-hidden="true">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title" id="changeStatusModalLabel<?php echo $booking['id']; ?>">Change Booking Status</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <form method="post" action="">
                                                    <div class="modal-body">
                                                        <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                        <div class="mb-3">
                                                            <label for="status<?php echo $booking['id']; ?>" class="form-label">Status</label>
                                                            <select class="form-select" id="status<?php echo $booking['id']; ?>" name="status">
                                                                <option value="pending" <?php echo $booking['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                                <option value="approved" <?php echo $booking['status'] == 'approved' ? 'selected' : ''; ?>>Approved</option>
                                                                <option value="rejected" <?php echo $booking['status'] == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                                                <option value="cancelled" <?php echo $booking['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" name="change_status" class="btn btn-primary">Save Changes</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Delete Booking Modal -->
                                    <div class="modal fade" id="deleteBookingModal<?php echo $booking['id']; ?>" tabindex="-1" aria-labelledby="deleteBookingModalLabel<?php echo $booking['id']; ?>" aria-hidden="true">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title" id="deleteBookingModalLabel<?php echo $booking['id']; ?>">Delete Booking</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <p>Are you sure you want to delete this booking?</p>
                                                    <p class="text-danger">This action cannot be undone.</p>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <form method="post" action="">
                                                        <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                        <button type="submit" name="delete_booking" class="btn btn-danger">Delete Booking</button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center">No bookings found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
// Include footer
include 'includes/footer.php';
?> 