<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

// Start session if not already started
session_start_safe();

// Check if user is logged in and is admin
if (!is_logged_in() || $_SESSION['role'] !== 'admin') {
    $_SESSION['error_message'] = "You must be logged in as an administrator to view this page.";
    redirect('../login.php');
}

$success = '';
$error = '';

// Get booking ID
$booking_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($booking_id <= 0) {
    $_SESSION['error_message'] = "Invalid booking ID.";
    redirect('bookings.php');
}

// Process booking actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Change booking status
    if (isset($_POST['change_status'])) {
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
        $sql = "DELETE FROM bookings WHERE id = $booking_id";
        
        if ($conn->query($sql) === TRUE) {
            $_SESSION['success_message'] = "Booking deleted successfully.";
            redirect('bookings.php');
        } else {
            $error = "Error deleting booking: " . $conn->error;
        }
    }
    
    // Send message to user
    if (isset($_POST['send_message'])) {
        $message = $conn->real_escape_string($_POST['message']);
        $user_id = (int)$_POST['user_id'];
        $admin_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
        
        if (empty($message)) {
            $error = "Message cannot be empty.";
        } elseif ($admin_id <= 0) {
            $error = "Invalid admin session. Please login again.";
        } else {
            // Verify that sender_id exists in users table
            $verify_sql = "SELECT id FROM users WHERE id = $admin_id";
            $verify_result = $conn->query($verify_sql);
            
            if ($verify_result->num_rows === 0) {
                $error = "Admin user not found. Please login again.";
            } else {
                $sql = "INSERT INTO messages (sender_id, receiver_id, message) VALUES ($admin_id, $user_id, '$message')";
                
                if ($conn->query($sql) === TRUE) {
                    $success = "Message sent successfully.";
                } else {
                    $error = "Error sending message: " . $conn->error;
                }
            }
        }
    }
}

// Get booking details
$sql = "SELECT b.*, u.username, u.full_name, u.email, u.department, f.name as facility_name, f.type as facility_type, f.location
        FROM bookings b
        JOIN users u ON b.user_id = u.id
        JOIN facilities f ON b.facility_id = f.id
        WHERE b.id = $booking_id";
$result = $conn->query($sql);

if ($result->num_rows == 0) {
    $_SESSION['error_message'] = "Booking not found.";
    redirect('bookings.php');
}

$booking = $result->fetch_assoc();

// Get equipment for this booking
$sql = "SELECT e.name, e.type, eb.quantity
        FROM equipment_bookings eb
        JOIN equipment e ON eb.equipment_id = e.id
        WHERE eb.booking_id = $booking_id";
$equipment_result = $conn->query($sql);

// Include header
$pageTitle = "Booking Details";
include 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Booking Details</h1>
    <div>
        <a href="bookings.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Bookings
        </a>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Booking Information</h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-4 fw-bold">Booking ID:</div>
                    <div class="col-md-8"><?php echo $booking['id']; ?></div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-4 fw-bold">Facility:</div>
                    <div class="col-md-8"><?php echo $booking['facility_name']; ?> (<?php echo ucfirst($booking['facility_type']); ?>)</div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-4 fw-bold">Location:</div>
                    <div class="col-md-8"><?php echo $booking['location']; ?></div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-4 fw-bold">Date:</div>
                    <div class="col-md-8"><?php echo date('l, F j, Y', strtotime($booking['booking_date'])); ?></div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-4 fw-bold">Time:</div>
                    <div class="col-md-8"><?php echo date('g:i A', strtotime($booking['start_time'])) . ' - ' . date('g:i A', strtotime($booking['end_time'])); ?></div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-4 fw-bold">Purpose:</div>
                    <div class="col-md-8"><?php echo $booking['purpose']; ?></div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-4 fw-bold">Status:</div>
                    <div class="col-md-8">
                        <?php if ($booking['status'] == 'pending'): ?>
                            <span class="badge bg-warning">Pending</span>
                        <?php elseif ($booking['status'] == 'approved'): ?>
                            <span class="badge bg-success">Approved</span>
                        <?php elseif ($booking['status'] == 'rejected'): ?>
                            <span class="badge bg-danger">Rejected</span>
                        <?php else: ?>
                            <span class="badge bg-secondary">Cancelled</span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-4 fw-bold">Created At:</div>
                    <div class="col-md-8"><?php echo date('M j, Y g:i A', strtotime($booking['created_at'])); ?></div>
                </div>
                
                <?php if ($equipment_result->num_rows > 0): ?>
                    <hr>
                    <h6 class="fw-bold mb-3">Equipment Requested:</h6>
                    <ul class="list-group mb-3">
                        <?php while ($equipment = $equipment_result->fetch_assoc()): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span><?php echo $equipment['name']; ?> (<?php echo ucfirst($equipment['type']); ?>)</span>
                                <span class="badge bg-primary rounded-pill"><?php echo $equipment['quantity']; ?></span>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                <?php endif; ?>
                
                <hr>
                <div class="d-flex justify-content-between">
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#changeStatusModal">
                        <i class="fas fa-exchange-alt"></i> Change Status
                    </button>
                    <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteBookingModal">
                        <i class="fas fa-trash-alt"></i> Delete Booking
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">User Information</h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-5 fw-bold">Name:</div>
                    <div class="col-md-7"><?php echo $booking['full_name']; ?></div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-5 fw-bold">Username:</div>
                    <div class="col-md-7"><?php echo $booking['username']; ?></div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-5 fw-bold">Email:</div>
                    <div class="col-md-7"><?php echo $booking['email']; ?></div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-5 fw-bold">Department:</div>
                    <div class="col-md-7"><?php echo $booking['department']; ?></div>
                </div>
                
                <hr>
                <div class="d-grid gap-2">
                    <a href="../messages.php?partner=<?php echo $booking['user_id']; ?>" class="btn btn-outline-primary">
                        <i class="fas fa-envelope"></i> Message User
                    </a>
                    <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#sendMessageModal">
                        <i class="fas fa-paper-plane"></i> Quick Message
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Change Status Modal -->
<div class="modal fade" id="changeStatusModal" tabindex="-1" aria-labelledby="changeStatusModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="changeStatusModalLabel">Change Booking Status</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" action="">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status">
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
<div class="modal fade" id="deleteBookingModal" tabindex="-1" aria-labelledby="deleteBookingModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteBookingModalLabel">Delete Booking</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this booking?</p>
                <p class="text-danger">This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="post" action="">
                    <button type="submit" name="delete_booking" class="btn btn-danger">Delete Booking</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Send Message Modal -->
<div class="modal fade" id="sendMessageModal" tabindex="-1" aria-labelledby="sendMessageModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="sendMessageModalLabel">Send Message to <?php echo $booking['full_name']; ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" action="">
                <div class="modal-body">
                    <input type="hidden" name="user_id" value="<?php echo $booking['user_id']; ?>">
                    <div class="mb-3">
                        <label for="message" class="form-label">Message</label>
                        <textarea class="form-control" id="message" name="message" rows="5" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="send_message" class="btn btn-primary">Send Message</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
// Include footer
include 'includes/footer.php';
?> 