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

// Process equipment actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Add equipment
    if (isset($_POST['add_equipment'])) {
        $name = $conn->real_escape_string($_POST['name']);
        $type = $conn->real_escape_string($_POST['type']);
        $quantity = (int)$_POST['quantity'];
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
                $new_filename = uniqid('equipment_') . '.' . $file_ext;
                $upload_path = '../assets/img/equipment/' . $new_filename;
                
                // Create directory if it doesn't exist
                if (!file_exists('../assets/img/equipment/')) {
                    mkdir('../assets/img/equipment/', 0777, true);
                }
                
                // Upload file
                if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                    $image_path = 'assets/img/equipment/' . $new_filename;
                } else {
                    $error = "Error uploading image.";
                }
            } else {
                $error = "Invalid file type. Allowed types: " . implode(', ', $allowed);
            }
        }
        
        if (empty($error)) {
            // Insert equipment
            $sql = "INSERT INTO equipment (name, type, quantity, description, image_path, status) 
                    VALUES ('$name', '$type', $quantity, '$description', '$image_path', '$status')";
            
            if ($conn->query($sql) === TRUE) {
                $success = "Equipment added successfully.";
            } else {
                $error = "Error adding equipment: " . $conn->error;
            }
        }
    }
    
    // Update equipment
    if (isset($_POST['update_equipment'])) {
        $equipment_id = (int)$_POST['equipment_id'];
        $name = $conn->real_escape_string($_POST['name']);
        $type = $conn->real_escape_string($_POST['type']);
        $quantity = (int)$_POST['quantity'];
        $description = $conn->real_escape_string($_POST['description']);
        $status = $conn->real_escape_string($_POST['status']);
        
        // Get current equipment data
        $sql = "SELECT image_path FROM equipment WHERE id = $equipment_id";
        $result = $conn->query($sql);
        $equipment = $result->fetch_assoc();
        $image_path = $equipment['image_path'];
        
        // Handle image upload
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $filename = $_FILES['image']['name'];
            $file_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            // Check if file extension is allowed
            if (in_array($file_ext, $allowed)) {
                // Create unique filename
                $new_filename = uniqid('equipment_') . '.' . $file_ext;
                $upload_path = '../assets/img/equipment/' . $new_filename;
                
                // Create directory if it doesn't exist
                if (!file_exists('../assets/img/equipment/')) {
                    mkdir('../assets/img/equipment/', 0777, true);
                }
                
                // Upload file
                if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                    // Delete old image if exists
                    if (!empty($image_path) && file_exists('../' . $image_path)) {
                        unlink('../' . $image_path);
                    }
                    
                    $image_path = 'assets/img/equipment/' . $new_filename;
                } else {
                    $error = "Error uploading image.";
                }
            } else {
                $error = "Invalid file type. Allowed types: " . implode(', ', $allowed);
            }
        }
        
        if (empty($error)) {
            // Update equipment
            $sql = "UPDATE equipment SET 
                    name = '$name', 
                    type = '$type', 
                    quantity = $quantity, 
                    description = '$description', 
                    image_path = '$image_path', 
                    status = '$status' 
                    WHERE id = $equipment_id";
            
            if ($conn->query($sql) === TRUE) {
                $success = "Equipment updated successfully.";
            } else {
                $error = "Error updating equipment: " . $conn->error;
            }
        }
    }
    
    // Delete equipment
    if (isset($_POST['delete_equipment'])) {
        $equipment_id = (int)$_POST['equipment_id'];
        
        // Get equipment image path
        $sql = "SELECT image_path FROM equipment WHERE id = $equipment_id";
        $result = $conn->query($sql);
        $equipment = $result->fetch_assoc();
        
        // Delete equipment
        $sql = "DELETE FROM equipment WHERE id = $equipment_id";
        
        if ($conn->query($sql) === TRUE) {
            // Delete equipment image if exists
            if (!empty($equipment['image_path']) && file_exists('../' . $equipment['image_path'])) {
                unlink('../' . $equipment['image_path']);
            }
            
            $success = "Equipment deleted successfully.";
        } else {
            $error = "Error deleting equipment: " . $conn->error;
        }
    }
}

// Get action
$action = isset($_GET['action']) ? $_GET['action'] : '';
$equipment_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get equipment data for edit
$equipment = null;
if ($action == 'edit' && $equipment_id > 0) {
    $sql = "SELECT * FROM equipment WHERE id = $equipment_id";
    $result = $conn->query($sql);
    $equipment = $result->fetch_assoc();
    
    if (!$equipment) {
        $error = "Equipment not found.";
        $action = '';
    }
}

// Get all equipment
$sql = "SELECT * FROM equipment ORDER BY name ASC";
$equipment_result = $conn->query($sql);

// Include header
$pageTitle = "Manage Equipment";
include 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Manage Equipment</h1>
    <?php if ($action != 'add' && $action != 'edit'): ?>
        <a href="?action=add" class="btn btn-primary">
            <i class="fas fa-plus-circle"></i> Add New Equipment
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
    <!-- Add/Edit Equipment Form -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0"><?php echo $action == 'add' ? 'Add New' : 'Edit'; ?> Equipment</h5>
        </div>
        <div class="card-body">
            <form method="post" action="" enctype="multipart/form-data">
                <?php if ($action == 'edit'): ?>
                    <input type="hidden" name="equipment_id" value="<?php echo $equipment['id']; ?>">
                <?php endif; ?>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="name" class="form-label">Equipment Name</label>
                            <input type="text" class="form-control" id="name" name="name" value="<?php echo $action == 'edit' ? $equipment['name'] : ''; ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="type" class="form-label">Type</label>
                            <select class="form-select" id="type" name="type" required>
                                <option value="">Select Type</option>
                                <option value="projector" <?php echo $action == 'edit' && $equipment['type'] == 'projector' ? 'selected' : ''; ?>>Projector</option>
                                <option value="audio" <?php echo $action == 'edit' && $equipment['type'] == 'audio' ? 'selected' : ''; ?>>Audio System</option>
                                <option value="computer" <?php echo $action == 'edit' && $equipment['type'] == 'computer' ? 'selected' : ''; ?>>Computer</option>
                                <option value="other" <?php echo $action == 'edit' && $equipment['type'] == 'other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="quantity" class="form-label">Quantity</label>
                            <input type="number" class="form-control" id="quantity" name="quantity" min="1" value="<?php echo $action == 'edit' ? $equipment['quantity'] : '1'; ?>" required>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="5"><?php echo $action == 'edit' ? $equipment['description'] : ''; ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="image" class="form-label">Image</label>
                            <input type="file" class="form-control" id="image" name="image" accept="image/*">
                            <?php if ($action == 'edit' && !empty($equipment['image_path'])): ?>
                                <div class="mt-2">
                                    <img src="../<?php echo $equipment['image_path']; ?>" alt="<?php echo $equipment['name']; ?>" class="img-thumbnail" style="max-height: 100px;">
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="mb-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="available" <?php echo $action == 'edit' && $equipment['status'] == 'available' ? 'selected' : ''; ?>>Available</option>
                                <option value="maintenance" <?php echo $action == 'edit' && $equipment['status'] == 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="d-flex justify-content-between">
                    <a href="equipment.php" class="btn btn-secondary">Cancel</a>
                    <button type="submit" name="<?php echo $action == 'add' ? 'add_equipment' : 'update_equipment'; ?>" class="btn btn-primary">
                        <?php echo $action == 'add' ? 'Add' : 'Update'; ?> Equipment
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php else: ?>
    <!-- Equipment List -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Equipment</h5>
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
                            <th>Quantity</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($equipment_result->num_rows > 0): ?>
                            <?php while ($equipment = $equipment_result->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $equipment['id']; ?></td>
                                    <td>
                                        <?php if (!empty($equipment['image_path'])): ?>
                                            <img src="../<?php echo $equipment['image_path']; ?>" alt="<?php echo $equipment['name']; ?>" class="img-thumbnail" style="max-height: 50px;">
                                        <?php else: ?>
                                            <span class="text-muted">No image</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $equipment['name']; ?></td>
                                    <td><?php echo ucfirst($equipment['type']); ?></td>
                                    <td><?php echo $equipment['quantity']; ?></td>
                                    <td>
                                        <?php if ($equipment['status'] == 'available'): ?>
                                            <span class="badge bg-success">Available</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning">Maintenance</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="?action=edit&id=<?php echo $equipment['id']; ?>" class="btn btn-sm btn-primary">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteEquipmentModal<?php echo $equipment['id']; ?>">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </div>
                                        
                                        <!-- Delete Equipment Modal -->
                                        <div class="modal fade" id="deleteEquipmentModal<?php echo $equipment['id']; ?>" tabindex="-1" aria-labelledby="deleteEquipmentModalLabel<?php echo $equipment['id']; ?>" aria-hidden="true">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title" id="deleteEquipmentModalLabel<?php echo $equipment['id']; ?>">Delete Equipment</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <p>Are you sure you want to delete the equipment <strong><?php echo $equipment['name']; ?></strong>?</p>
                                                        <p class="text-danger">This action cannot be undone.</p>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                        <form method="post" action="">
                                                            <input type="hidden" name="equipment_id" value="<?php echo $equipment['id']; ?>">
                                                            <button type="submit" name="delete_equipment" class="btn btn-danger">Delete Equipment</button>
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
                                <td colspan="7" class="text-center">No equipment found.</td>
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