<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is admin
if (!is_logged_in() || $_SESSION['role'] !== 'admin') {
    $_SESSION['error_message'] = "You must be logged in as an administrator to view this page.";
    redirect('../login.php');
}

// Get statistics
// Total users
$sql = "SELECT COUNT(*) as total FROM users WHERE role = 'user'";
$result = $conn->query($sql);
$total_users = $result->fetch_assoc()['total'];

// Total facilities
$sql = "SELECT COUNT(*) as total FROM facilities";
$result = $conn->query($sql);
$total_facilities = $result->fetch_assoc()['total'];

// Total equipment
$sql = "SELECT COUNT(*) as total FROM equipment";
$result = $conn->query($sql);
$total_equipment = $result->fetch_assoc()['total'];

// Pending bookings
$sql = "SELECT COUNT(*) as total FROM bookings WHERE status = 'pending'";
$result = $conn->query($sql);
$pending_bookings = $result->fetch_assoc()['total'];

// Recent bookings
$sql = "SELECT b.*, u.username, u.full_name, f.name as facility_name
        FROM bookings b
        JOIN users u ON b.user_id = u.id
        JOIN facilities f ON b.facility_id = f.id
        ORDER BY b.created_at DESC
        LIMIT 5";
$recent_bookings = $conn->query($sql);

// Unread messages
$sql = "SELECT COUNT(*) as total FROM messages WHERE receiver_id = {$_SESSION['user_id']} AND is_read = 0";
$result = $conn->query($sql);
$unread_messages = $result->fetch_assoc()['total'];

// Include header
$pageTitle = "Admin Dashboard";
include 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Admin Dashboard</h1>
</div>

<div class="row">
    <div class="col-md-3 mb-4">
        <div class="card bg-primary text-white h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-uppercase">Total Users</h6>
                        <h2><?php echo $total_users; ?></h2>
                    </div>
                    <i class="fas fa-users fa-2x"></i>
                </div>
            </div>
            <div class="card-footer d-flex align-items-center justify-content-between">
                <a href="users.php" class="text-white">View Details</a>
                <i class="fas fa-angle-right"></i>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-4">
        <div class="card bg-success text-white h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-uppercase">Facilities</h6>
                        <h2><?php echo $total_facilities; ?></h2>
                    </div>
                    <i class="fas fa-building fa-2x"></i>
                </div>
            </div>
            <div class="card-footer d-flex align-items-center justify-content-between">
                <a href="facilities.php" class="text-white">View Details</a>
                <i class="fas fa-angle-right"></i>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-4">
        <div class="card bg-warning text-white h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-uppercase">Equipment</h6>
                        <h2><?php echo $total_equipment; ?></h2>
                    </div>
                    <i class="fas fa-tools fa-2x"></i>
                </div>
            </div>
            <div class="card-footer d-flex align-items-center justify-content-between">
                <a href="equipment.php" class="text-white">View Details</a>
                <i class="fas fa-angle-right"></i>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-4">
        <div class="card bg-danger text-white h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-uppercase">Pending Bookings</h6>
                        <h2><?php echo $pending_bookings; ?></h2>
                    </div>
                    <i class="fas fa-calendar-check fa-2x"></i>
                </div>
            </div>
            <div class="card-footer d-flex align-items-center justify-content-between">
                <a href="bookings.php" class="text-white">View Details</a>
                <i class="fas fa-angle-right"></i>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Recent Bookings</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Facility</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($recent_bookings->num_rows > 0): ?>
                                <?php while ($booking = $recent_bookings->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $booking['full_name']; ?></td>
                                        <td><?php echo $booking['facility_name']; ?></td>
                                        <td><?php echo date('M j, Y', strtotime($booking['booking_date'])); ?></td>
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
                                        <td>
                                            <a href="booking_details.php?id=<?php echo $booking['id']; ?>" class="btn btn-sm btn-primary">View</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center">No recent bookings found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer">
                <a href="bookings.php" class="btn btn-outline-primary">View All Bookings</a>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="list-group">
                    <a href="facilities.php?action=add" class="list-group-item list-group-item-action">
                        <i class="fas fa-plus-circle me-2"></i> Add New Facility
                    </a>
                    <a href="equipment.php?action=add" class="list-group-item list-group-item-action">
                        <i class="fas fa-plus-circle me-2"></i> Add New Equipment
                    </a>
                    <a href="users.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-users-cog me-2"></i> Manage Users
                    </a>
                    <a href="messages.php" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-envelope me-2"></i> Messages</span>
                        <?php if ($unread_messages > 0): ?>
                            <span class="badge bg-danger rounded-pill"><?php echo $unread_messages; ?></span>
                        <?php endif; ?>
                    </a>
                </div>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">System Information</h5>
            </div>
            <div class="card-body">
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between">
                        <span>PHP Version:</span>
                        <span class="fw-bold"><?php echo phpversion(); ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between">
                        <span>MySQL Version:</span>
                        <span class="fw-bold"><?php echo $conn->server_info; ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between">
                        <span>Server:</span>
                        <span class="fw-bold"><?php echo $_SERVER['SERVER_SOFTWARE']; ?></span>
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