<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!is_logged_in()) {
    $_SESSION['error_message'] = "You must be logged in to view equipment.";
    redirect('login.php');
}

// Get filter parameters
$type_filter = isset($_GET['type']) ? $_GET['type'] : '';
$search_query = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';

// Build SQL query
$sql = "SELECT * FROM equipment WHERE status = 'available' AND quantity > 0";

if (!empty($type_filter)) {
    $sql .= " AND type = '$type_filter'";
}

if (!empty($search_query)) {
    $sql .= " AND (name LIKE '%$search_query%' OR description LIKE '%$search_query%')";
}

$sql .= " ORDER BY name";

// Execute query
$result = $conn->query($sql);

// Include header
$pageTitle = "Equipment";
include 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Equipment</h1>
</div>

<!-- Filter Form -->
<div class="card mb-4">
    <div class="card-body">
        <form method="get" action="" class="row g-3">
            <div class="col-md-6">
                <label for="search" class="form-label">Search</label>
                <input type="text" class="form-control" id="search" name="search" value="<?php echo $search_query; ?>" placeholder="Search equipment...">
            </div>
            <div class="col-md-4">
                <label for="type" class="form-label">Type</label>
                <select class="form-select" id="type" name="type">
                    <option value="">All Types</option>
                    <option value="projector" <?php echo $type_filter == 'projector' ? 'selected' : ''; ?>>Projector</option>
                    <option value="audio" <?php echo $type_filter == 'audio' ? 'selected' : ''; ?>>Audio</option>
                    <option value="computer" <?php echo $type_filter == 'computer' ? 'selected' : ''; ?>>Computer</option>
                    <option value="other" <?php echo $type_filter == 'other' ? 'selected' : ''; ?>>Other</option>
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <div class="d-grid gap-2 w-100">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="equipment.php" class="btn btn-outline-secondary">Reset</a>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Equipment List -->
<div class="row">
    <?php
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
        echo '<div class="col-12"><div class="alert alert-info">No equipment found matching your criteria.</div></div>';
    }
    ?>
</div>

<div class="alert alert-info mt-4">
    <i class="fas fa-info-circle me-2"></i>
    Equipment can be reserved when booking a facility. Browse facilities and select equipment during the booking process.
</div>

<?php
// Include footer
include 'includes/footer.php';
?> 