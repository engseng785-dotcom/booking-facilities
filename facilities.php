<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!is_logged_in()) {
    $_SESSION['error_message'] = "You must be logged in to view facilities.";
    redirect('login.php');
}

// Get filter parameters
$type_filter = isset($_GET['type']) ? $_GET['type'] : '';
$capacity_filter = isset($_GET['capacity']) ? (int)$_GET['capacity'] : 0;
$search_query = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';

// Build SQL query
$sql = "SELECT * FROM facilities WHERE status = 'available'";

if (!empty($type_filter)) {
    $sql .= " AND type = '$type_filter'";
}

if ($capacity_filter > 0) {
    $sql .= " AND capacity >= $capacity_filter";
}

if (!empty($search_query)) {
    $sql .= " AND (name LIKE '%$search_query%' OR description LIKE '%$search_query%' OR location LIKE '%$search_query%')";
}

$sql .= " ORDER BY name";

// Execute query
$result = $conn->query($sql);

// Include header
$pageTitle = "Facilities";
include 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Facilities</h1>
</div>

<!-- Filter Form -->
<div class="card mb-4">
    <div class="card-body">
        <form method="get" action="" class="row g-3">
            <div class="col-md-4">
                <label for="search" class="form-label">Search</label>
                <input type="text" class="form-control" id="search" name="search" value="<?php echo $search_query; ?>" placeholder="Search facilities...">
            </div>
            <div class="col-md-3">
                <label for="type" class="form-label">Type</label>
                <select class="form-select" id="type" name="type">
                    <option value="">All Types</option>
                    <option value="laboratory" <?php echo $type_filter == 'laboratory' ? 'selected' : ''; ?>>Laboratory</option>
                    <option value="hall" <?php echo $type_filter == 'hall' ? 'selected' : ''; ?>>Hall</option>
                    <option value="classroom" <?php echo $type_filter == 'classroom' ? 'selected' : ''; ?>>Classroom</option>
                    <option value="other" <?php echo $type_filter == 'other' ? 'selected' : ''; ?>>Other</option>
                </select>
            </div>
            <div class="col-md-3">
                <label for="capacity" class="form-label">Min. Capacity</label>
                <input type="number" class="form-control" id="capacity" name="capacity" value="<?php echo $capacity_filter; ?>" min="0">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <div class="d-grid gap-2 w-100">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="facilities.php" class="btn btn-outline-secondary">Reset</a>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Facilities List -->
<div class="row">
    <?php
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
                        <p class="card-text"><strong>Location:</strong> <?php echo $row['location']; ?></p>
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
        echo '<div class="col-12"><div class="alert alert-info">No facilities found matching your criteria.</div></div>';
    }
    ?>
</div>

<?php
// Include footer
include 'includes/footer.php';
?> 