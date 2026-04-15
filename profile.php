<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!is_logged_in()) {
    $_SESSION['error_message'] = "You must be logged in to view your profile.";
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Get user information
$sql = "SELECT * FROM users WHERE id = $user_id";
$result = $conn->query($sql);
$user = $result->fetch_assoc();

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get form data
    $full_name = $conn->real_escape_string($_POST['full_name']);
    $email = $conn->real_escape_string($_POST['email']);
    $department = $conn->real_escape_string($_POST['department']);
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validate input
    if (empty($full_name) || empty($email) || empty($department)) {
        $error = "Full name, email, and department are required.";
    } else {
        // Check if email already exists
        $sql = "SELECT id FROM users WHERE email = '$email' AND id != $user_id";
        $result = $conn->query($sql);
        
        if ($result->num_rows > 0) {
            $error = "Email already exists. Please use another one.";
        } else {
            // Update user information
            $sql = "UPDATE users SET full_name = '$full_name', email = '$email', department = '$department' WHERE id = $user_id";
            
            if ($conn->query($sql) === TRUE) {
                // Update session variables
                $_SESSION['full_name'] = $full_name;
                
                // Check if password change is requested
                if (!empty($current_password)) {
                    // Verify current password
                    if (password_verify($current_password, $user['password'])) {
                        // Validate new password
                        if (empty($new_password)) {
                            $error = "New password cannot be empty.";
                        } elseif ($new_password != $confirm_password) {
                            $error = "New passwords do not match.";
                        } elseif (strlen($new_password) < 6) {
                            $error = "New password must be at least 6 characters long.";
                        } else {
                            // Hash new password
                            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                            
                            // Update password
                            $sql = "UPDATE users SET password = '$hashed_password' WHERE id = $user_id";
                            
                            if ($conn->query($sql) === TRUE) {
                                $success = "Profile updated successfully with new password.";
                            } else {
                                $error = "Error updating password: " . $conn->error;
                            }
                        }
                    } else {
                        $error = "Current password is incorrect.";
                    }
                } else {
                    $success = "Profile updated successfully.";
                }
                
                // Refresh user data
                $sql = "SELECT * FROM users WHERE id = $user_id";
                $result = $conn->query($sql);
                $user = $result->fetch_assoc();
            } else {
                $error = "Error updating profile: " . $conn->error;
            }
        }
    }
}

// Include header
$pageTitle = "My Profile";
include 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>My Profile</h1>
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
                <h5 class="mb-0">Profile Information</h5>
            </div>
            <div class="card-body">
                <form method="post" action="">
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" class="form-control" id="username" value="<?php echo $user['username']; ?>" disabled>
                        <div class="form-text">Username cannot be changed.</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="full_name" class="form-label">Full Name</label>
                        <input type="text" class="form-control" id="full_name" name="full_name" value="<?php echo $user['full_name']; ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email" value="<?php echo $user['email']; ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="department" class="form-label">Department</label>
                        <select class="form-select" id="department" name="department" required>
                            <option value="">Select Department</option>
                            <option value="Mathematics" <?php echo $user['department'] == 'Mathematics' ? 'selected' : ''; ?>>Mathematics</option>
                            <option value="Science" <?php echo $user['department'] == 'Science' ? 'selected' : ''; ?>>Science</option>
                            <option value="English" <?php echo $user['department'] == 'English' ? 'selected' : ''; ?>>English</option>
                            <option value="History" <?php echo $user['department'] == 'History' ? 'selected' : ''; ?>>History</option>
                            <option value="Geography" <?php echo $user['department'] == 'Geography' ? 'selected' : ''; ?>>Geography</option>
                            <option value="Physical Education" <?php echo $user['department'] == 'Physical Education' ? 'selected' : ''; ?>>Physical Education</option>
                            <option value="Art" <?php echo $user['department'] == 'Art' ? 'selected' : ''; ?>>Art</option>
                            <option value="Music" <?php echo $user['department'] == 'Music' ? 'selected' : ''; ?>>Music</option>
                            <option value="Computer Science" <?php echo $user['department'] == 'Computer Science' ? 'selected' : ''; ?>>Computer Science</option>
                            <option value="Administration" <?php echo $user['department'] == 'Administration' ? 'selected' : ''; ?>>Administration</option>
                            <option value="Other" <?php echo $user['department'] == 'Other' ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="role" class="form-label">Role</label>
                        <input type="text" class="form-control" id="role" value="<?php echo ucfirst($user['role']); ?>" disabled>
                    </div>
                    
                    <hr>
                    <h5>Change Password</h5>
                    <p class="text-muted">Leave blank if you don't want to change your password.</p>
                    
                    <div class="mb-3">
                        <label for="current_password" class="form-label">Current Password</label>
                        <input type="password" class="form-control" id="current_password" name="current_password">
                    </div>
                    
                    <div class="mb-3">
                        <label for="new_password" class="form-label">New Password</label>
                        <input type="password" class="form-control" id="new_password" name="new_password">
                        <div class="form-text">Password must be at least 6 characters long.</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Confirm New Password</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password">
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">Update Profile</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Account Information</h5>
            </div>
            <div class="card-body">
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between">
                        <span>Username:</span>
                        <span class="fw-bold"><?php echo $user['username']; ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between">
                        <span>Role:</span>
                        <span class="fw-bold">
                            <?php echo ucfirst($user['role']); ?>
                            <?php if ($user['role'] == 'admin'): ?>
                                <span class="badge bg-primary">Admin</span>
                            <?php endif; ?>
                        </span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between">
                        <span>Member Since:</span>
                        <span class="fw-bold"><?php echo date('M j, Y', strtotime($user['created_at'])); ?></span>
                    </li>
                </ul>
                
                <?php if ($user['role'] == 'user'): ?>
                    <div class="mt-3">
                        <p class="text-muted">Need admin access? Please contact the system administrator.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer
include 'includes/footer.php';
?> 