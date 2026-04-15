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

// Process facility actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Add facility
    if (isset($_POST['add_facility'])) {
        $name = $conn->real_escape_string($_POST['name']);
        $type = $conn->real_escape_string($_POST['type']);
        $capacity = (int)$_POST['capacity'];
        $location = $conn->real_escape_string($_POST['location']);
        $description = $conn->real_escape_string($_POST['description']);
        $status = $conn->real_escape_string($_POST['status']);
        
        // Handle image upload
        $image_path = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $filename = $_FILES['image']['name'];
            $file_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            // Check if file extension is allowed
            if (in_array($file_ext, $allowed)) {
                // Create unique filename
                $new_filename = uniqid('facility_') . '.' . $file_ext;
                $upload_path = '../assets/img/facilities/' . $new_filename;
                
                // Create directory if it doesn't exist
                if (!file_exists('../assets/img/facilities/')) {
                    mkdir('../assets/img/facilities/', 0777, true);
                }
                
                // Upload file
                if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                    $image_path = 'assets/img/facilities/' . $new_filename;
                } else {
                    $error = "Error uploading image.";
                }
            } else {
                $error = "Invalid file type. Allowed types: " . implode(', ', $allowed);
            }
        }
        
        if (empty($error)) {
            // Insert facility
            $sql = "INSERT INTO facilities (name, type, capacity, location, description, image_path, status) 
                    VALUES ('$name', '$type', $capacity, '$location', '$description', '$image_path', '$status')";
            
            if ($conn->query($sql) === TRUE) {
                $success = "Facility added successfully.";
            } else {
                $error = "Error adding facility: " . $conn->error;
            }
        }
    }
    
    // Update facility
    if (isset($_POST['update_facility'])) {
        $facility_id = (int)$_POST['facility_id'];
        $name = $conn->real_escape_string($_POST['name']);
        $type = $conn->real_escape_string($_POST['type']);
        $capacity = (int)$_POST['capacity'];
        $location = $conn->real_escape_string($_POST['location']);
        $description = $conn->real_escape_string($_POST['description']);
        $status = $conn->real_escape_string($_POST['status']);
        
        // Get current facility data
        $sql = "SELECT image_path FROM facilities WHERE id = $facility_id";
        $result = $conn->query($sql);
        $facility = $result->fetch_assoc();
        $image_path = $facility['image_path'];
        
        // Handle image upload
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $filename = $_FILES['image']['name'];
            $file_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            // Check if file extension is allowed
            if (in_array($file_ext, $allowed)) {
                // Create unique filename
                $new_filename = uniqid('facility_') . '.' . $file_ext;
                $upload_path = '../assets/img/facilities/' . $new_filename;
                
                // Create directory if it doesn't exist
                if (!file_exists('../assets/img/facilities/')) {
                    mkdir('../assets/img/facilities/', 0777, true);
                }
                
                // Upload file
                if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                    // Delete old image if exists
                    if (!empty($image_path) && file_exists('../' . $image_path)) {
                        unlink('../' . $image_path);
                    }
                    
                    $image_path = 'assets/img/facilities/' . $new_filename;
                } else {
                    $error = "Error uploading image.";
                }
            } else {
                $error = "Invalid file type. Allowed types: " . implode(', ', $allowed);
            }
        }
        
        if (empty($error)) {
            // Update facility
            $sql = "UPDATE facilities SET 
                    name = '$name', 
                    type = '$type', 
                    capacity = $capacity, 
                    location = '$location', 
                    description = '$description', 
                    image_path = '$image_path', 
                    status = '$status' 
                    WHERE id = $facility_id";
            
            if ($conn->query($sql) === TRUE) {
                $success = "Facility updated successfully.";
            } else {
                $error = "Error updating facility: " . $conn->error;
            }
        }
    }
    
    // Delete facility
    if (isset($_POST['delete_facility'])) {
        $facility_id = (int)$_POST['facility_id'];
        
        // Get facility image path
        $sql = "SELECT image_path FROM facilities WHERE id = $facility_id";
        $result = $conn->query($sql);
        $facility = $result->fetch_assoc();
        
        // Delete facility
        $sql = "DELETE FROM facilities WHERE id = $facility_id";
        
        if ($conn->query($sql) === TRUE) {
            // Delete facility image if exists
            if (!empty($facility['image_path']) && file_exists('../' . $facility['image_path'])) {
                unlink('../' . $facility['image_path']);
            }
            
            $success = "Facility deleted successfully.";
        } else {
            $error = "Error deleting facility: " . $conn->error;
        }
    }
}

// Get action
$action = isset($_GET['action']) ? $_GET['action'] : '';
$facility_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get facility data for edit
$facility = null;
if ($action == 'edit' && $facility_id > 0) {
    $sql = "SELECT * FROM facilities WHERE id = $facility_id";
    $result = $conn->query($sql);
    $facility = $result->fetch_assoc();
    
    if (!$facility) {
        $error = "Facility not found.";
        $action = '';
    }
}

// Get all facilities
$sql = "SELECT * FROM facilities ORDER BY name ASC";
$facilities_result = $conn->query($sql);

// Include header
$pageTitle = "Manage Facilities";
include 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Manage Facilities</h1>
    <?php if ($action != 'add' && $action != 'edit'): ?>
        <a href="?action=add" class="btn btn-primary">
            <i class="fas fa-plus-circle"></i> Add New Facility
        </a>
    <?php endif; ?>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<?php if ($action == 'add' || $action == 'edit'): ?>
    <!-- Add/Edit Facility Form -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0"><?php echo $action == 'add' ? 'Add New' : 'Edit'; ?> Facility</h5>
        </div>
        <div class="card-body">
            <form method="post" action="" enctype="multipart/form-data">
                <?php if ($action == 'edit'): ?>
                    <input type="hidden" name="facility_id" value="<?php echo $facility['id']; ?>">
                <?php endif; ?>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="name" class="form-label">Facility Name</label>
                            <input type="text" class="form-control" id="name" name="name" value="<?php echo $action == 'edit' ? $facility['name'] : ''; ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="type" class="form-label">Type</label>
                            <select class="form-select" id="type" name="type" required>
                                <option value="">Select Type</option>
                                <option value="laboratory" <?php echo $action == 'edit' && $facility['type'] == 'laboratory' ? 'selected' : ''; ?>>Laboratory</option>
                                <option value="hall" <?php echo $action == 'edit' && $facility['type'] == 'hall' ? 'selected' : ''; ?>>Hall</option>
                                <option value="classroom" <?php echo $action == 'edit' && $facility['type'] == 'classroom' ? 'selected' : ''; ?>>Classroom</option>
                                <option value="other" <?php echo $action == 'edit' && $facility['type'] == 'other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="capacity" class="form-label">Capacity</label>
                            <input type="number" class="form-control" id="capacity" name="capacity" min="1" value="<?php echo $action == 'edit' ? $facility['capacity'] : ''; ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="location" class="form-label">Location</label>
                            <input type="text" class="form-control" id="location" name="location" value="<?php echo $action == 'edit' ? $facility['location'] : ''; ?>" required>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="5"><?php echo $action == 'edit' ? $facility['description'] : ''; ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="image" class="form-label">Image</label>
                            <input type="file" class="form-control" id="image" name="image" accept="image/*">
                            <?php if ($action == 'edit' && !empty($facility['image_path'])): ?>
                                <div class="mt-2">
                                    <img src="../<?php echo $facility['image_path']; ?>" alt="<?php echo $facility['name']; ?>" class="img-thumbnail" style="max-height: 100px;">
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="mb-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="available" <?php echo $action == 'edit' && $facility['status'] == 'available' ? 'selected' : ''; ?>>Available</option>
                                <option value="maintenance" <?php echo $action == 'edit' && $facility['status'] == 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="d-flex justify-content-between">
                    <a href="facilities.php" class="btn btn-secondary">Cancel</a>
                    <button type="submit" name="<?php echo $action == 'add' ? 'add_facility' : 'update_facility'; ?>" class="btn btn-primary">
                        <?php echo $action == 'add' ? 'Add' : 'Update'; ?> Facility
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php else: ?>
    <!-- Facilities List -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Facilities</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Image</th>
                            <th>Name</th>
                            <th>Type</th>
                            <th>Capacity</th>
                            <th>Location</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($facilities_result->num_rows > 0): ?>
                            <?php while ($facility = $facilities_result->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $facility['id']; ?></td>
                                    <td>
                                        <?php if (!empty($facility['image_path'])): ?>
                                            <img src="../<?php echo $facility['image_path']; ?>" alt="<?php echo $facility['name']; ?>" class="img-thumbnail" style="max-height: 50px;">
                                        <?php else: ?>
                                            <span class="text-muted">No image</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $facility['name']; ?></td>
                                    <td><?php echo ucfirst($facility['type']); ?></td>
                                    <td><?php echo $facility['capacity']; ?></td>
                                    <td><?php echo $facility['location']; ?></td>
                                    <td>
                                        <?php if ($facility['status'] == 'available'): ?>
                                            <span class="badge bg-success">Available</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning">Maintenance</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="?action=edit&id=<?php echo $facility['id']; ?>" class="btn btn-sm btn-primary">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteFacilityModal<?php echo $facility['id']; ?>">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </div>
                                        
                                        <!-- Delete Facility Modal -->
                                        <div class="modal fade" id="deleteFacilityModal<?php echo $facility['id']; ?>" tabindex="-1" aria-labelledby="deleteFacilityModalLabel<?php echo $facility['id']; ?>" aria-hidden="true">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title" id="deleteFacilityModalLabel<?php echo $facility['id']; ?>">Delete Facility</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <p>Are you sure you want to delete the facility <strong><?php echo $facility['name']; ?></strong>?</p>
                                                        <p class="text-danger">This action cannot be undone. All bookings associated with this facility will also be deleted.</p>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                        <form method="post" action="">
                                                            <input type="hidden" name="facility_id" value="<?php echo $facility['id']; ?>">
                                                            <button type="submit" name="delete_facility" class="btn btn-danger">Delete Facility</button>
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
                                <td colspan="8" class="text-center">No facilities found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php
// Include footer
include 'includes/footer.php';
?> 