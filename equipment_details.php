<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!is_logged_in()) {
    $_SESSION['error_message'] = "You must be logged in to view equipment details.";
    redirect('login.php');
}

// Check if equipment ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error_message'] = "Equipment ID is required.";
    redirect('equipment.php');
}

$equipment_id = (int)$_GET['id'];

// Get equipment details
$sql = "SELECT * FROM equipment WHERE id = $equipment_id AND status = 'available'";
$result = $conn->query($sql);

if ($result->num_rows != 1) {
    $_SESSION['error_message'] = "Equipment not found or not available.";
    redirect('equipment.php');
}

$equipment = $result->fetch_assoc();
$image = !empty($equipment['image_path']) ? $equipment['image_path'] : 'assets/images/equipment-placeholder.jpg';

// Get facilities that have upcoming bookings with this equipment
$today = date('Y-m-d');
$sql = "SELECT f.id, f.name, f.type, COUNT(eb.id) AS booking_count 
        FROM facilities f 
        JOIN bookings b ON f.id = b.facility_id 
        JOIN equipment_bookings eb ON b.id = eb.booking_id 
        WHERE eb.equipment_id = $equipment_id 
        AND b.booking_date >= '$today' 
        AND b.status = 'approved' 
        GROUP BY f.id 
        ORDER BY booking_count DESC 
        LIMIT 5";
$facilities_result = $conn->query($sql);

// Include header
$pageTitle = $equipment['name'];
include 'includes/header.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="index.php">Home</a></li>
        <li class="breadcrumb-item"><a href="equipment.php">Equipment</a></li>
        <li class="breadcrumb-item active" aria-current="page"><?php echo $equipment['name']; ?></li>
    </ol>
</nav>

<div class="row">
    <div class="col-md-8">
        <div class="card mb-4">
            <img src="<?php echo $image; ?>" class="card-img-top" alt="<?php echo $equipment['name']; ?>">
            <div class="card-body">
                <h1 class="card-title"><?php echo $equipment['name']; ?></h1>
                <div class="mb-3">
                    <span class="badge bg-info"><?php echo ucfirst($equipment['type']); ?></span>
                    <span class="badge bg-secondary">Available: <?php echo $equipment['quantity']; ?></span>
                </div>
                <p class="card-text"><?php echo nl2br($equipment['description']); ?></p>
            </div>
            <div class="card-footer bg-white">
                <a href="facilities.php" class="btn btn-primary">Book a Facility with this Equipment</a>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Equipment Details</h5>
            </div>
            <div class="card-body">
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        Type
                        <span><?php echo ucfirst($equipment['type']); ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        Quantity Available
                        <span><?php echo $equipment['quantity']; ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        Status
                        <span class="badge bg-success">Available</span>
                    </li>
                </ul>
            </div>
        </div>
        
        <?php if ($facilities_result->num_rows > 0): ?>
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Commonly Used In</h5>
            </div>
            <div class="card-body">
                <ul class="list-group list-group-flush">
                    <?php while ($facility = $facilities_result->fetch_assoc()): ?>
                        <li class="list-group-item">
                            <a href="facility_details.php?id=<?php echo $facility['id']; ?>">
                                <?php echo $facility['name']; ?>
                            </a>
                            <span class="badge bg-info"><?php echo ucfirst($facility['type']); ?></span>
                        </li>
                    <?php endwhile; ?>
                </ul>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="alert alert-info mt-4">
    <i class="fas fa-info-circle me-2"></i>
    This equipment can be reserved when booking a facility. Browse facilities and select this equipment during the booking process.
</div>

<?php
// Include footer
include 'includes/footer.php';
?> 