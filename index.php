<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

// Include header
$pageTitle = "Home";
include 'includes/header.php';
?>

<div class="jumbotron bg-light p-5 rounded mb-4">
    <h1 class="display-4">School Facilities Booking System</h1>
    <p class="lead">Welcome to the School Facilities Booking System. Book laboratories, halls, classrooms, and equipment with ease.</p>
    <?php if (!is_logged_in()): ?>
        <hr class="my-4">
        <p>Please login or register to book facilities and equipment.</p>
        <div class="d-flex gap-2">
            <a class="btn btn-primary btn-lg" href="login.php" role="button">Login</a>
            <a class="btn btn-outline-primary btn-lg" href="register.php" role="button">Register</a>
        </div>
    <?php else: ?>
        <hr class="my-4">
        <p>Start booking facilities and equipment for your classes and events.</p>
        <a class="btn btn-primary btn-lg" href="facilities.php" role="button">Browse Facilities</a>
    <?php endif; ?>
</div>

<?php if (is_logged_in()): ?>
    <h2 class="mb-4">Available Facilities</h2>
    
    <div class="row">
        <?php
        // Get available facilities
        $sql = "SELECT * FROM facilities WHERE status = 'available' ORDER BY name LIMIT 6";
        $result = $conn->query($sql);
        
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $image = !empty($row['image_path']) ? $row['image_path'] : 'assets/images/facility-placeholder.jpg';
                ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card facility-card h-100">
                        <img src="<?php echo $image; ?>" class="card-img-top" alt="<?php echo $row['name']; ?>">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo $row['name']; ?></h5>
                            <p class="card-text">
                                <span class="badge bg-info"><?php echo ucfirst($row['type']); ?></span>
                                <span class="badge bg-secondary">Capacity: <?php echo $row['capacity']; ?></span>
                            </p>
                            <p class="card-text"><?php echo substr($row['description'], 0, 100); ?>...</p>
                        </div>
                        <div class="card-footer bg-white border-0">
                            <a href="book_facility.php?id=<?php echo $row['id']; ?>" class="btn btn-primary">Book Now</a>
                            <a href="facility_details.php?id=<?php echo $row['id']; ?>" class="btn btn-outline-secondary">Details</a>
                        </div>
                    </div>
                </div>
                <?php
            }
        } else {
            echo '<div class="col-12"><div class="alert alert-info">No facilities available at the moment.</div></div>';
        }
        ?>
    </div>
    
    <div class="text-center mt-3 mb-5">
        <a href="facilities.php" class="btn btn-outline-primary">View All Facilities</a>
    </div>
    
    <h2 class="mb-4">Available Equipment</h2>
    
    <div class="row">
        <?php
        // Get available equipment
        $sql = "SELECT * FROM equipment WHERE status = 'available' AND quantity > 0 ORDER BY name LIMIT 6";
        $result = $conn->query($sql);
        
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $image = !empty($row['image_path']) ? $row['image_path'] : 'assets/images/equipment-placeholder.jpg';
                ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card equipment-card h-100">
                        <img src="<?php echo $image; ?>" class="card-img-top" alt="<?php echo $row['name']; ?>">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo $row['name']; ?></h5>
                            <p class="card-text">
                                <span class="badge bg-info"><?php echo ucfirst($row['type']); ?></span>
                                <span class="badge bg-secondary">Available: <?php echo $row['quantity']; ?></span>
                            </p>
                            <p class="card-text"><?php echo substr($row['description'], 0, 100); ?>...</p>
                        </div>
                        <div class="card-footer bg-white border-0">
                            <a href="equipment_details.php?id=<?php echo $row['id']; ?>" class="btn btn-outline-secondary">Details</a>
                        </div>
                    </div>
                </div>
                <?php
            }
        } else {
            echo '<div class="col-12"><div class="alert alert-info">No equipment available at the moment.</div></div>';
        }
        ?>
    </div>
    
    <div class="text-center mt-3 mb-5">
        <a href="equipment.php" class="btn btn-outline-primary">View All Equipment</a>
    </div>
<?php else: ?>
    <div class="row">
        <div class="col-md-4 mb-4">
            <div class="card h-100">
                <div class="card-body text-center">
                    <i class="fas fa-building fa-4x text-primary mb-3"></i>
                    <h3>Book Facilities</h3>
                    <p>Book laboratories, halls, classrooms, and other school premises for your classes and events.</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-4">
            <div class="card h-100">
                <div class="card-body text-center">
                    <i class="fas fa-tools fa-4x text-primary mb-3"></i>
                    <h3>Reserve Equipment</h3>
                    <p>Reserve projectors, audio systems, computers, and other equipment for your teaching needs.</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-4">
            <div class="card h-100">
                <div class="card-body text-center">
                    <i class="fas fa-calendar-check fa-4x text-primary mb-3"></i>
                    <h3>Manage Bookings</h3>
                    <p>View and manage your bookings, check availability, and cancel reservations if needed.</p>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php
// Include footer
include 'includes/footer.php';
?> 