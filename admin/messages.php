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

$user_id = $_SESSION['user_id'];

// Validate user_id
if (!isset($user_id) || empty($user_id)) {
    $_SESSION['error_message'] = "User session not found. Please login again.";
    redirect('../login.php');
}

$user_id = (int)$user_id; // Ensure it's an integer

$success = '';
$error = '';

// Process new message
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['message'])) {
    $message = $conn->real_escape_string($_POST['message']);
    $receiver_id = isset($_POST['receiver_id']) ? (int)$_POST['receiver_id'] : 0;
    
    if (empty($message)) {
        $error = "Message cannot be empty.";
    } elseif ($receiver_id <= 0) {
        $error = "Invalid recipient.";
    } elseif ($user_id <= 0) {
        $error = "Invalid user session. Please login again.";
    } else {
        // Verify that sender_id exists in users table
        $verify_sql = "SELECT id FROM users WHERE id = $user_id";
        $verify_result = $conn->query($verify_sql);
        
        if ($verify_result->num_rows === 0) {
            $error = "User not found. Please login again.";
        } else {
            $sql = "INSERT INTO messages (sender_id, receiver_id, message) VALUES ($user_id, $receiver_id, '$message')";
            
            if ($conn->query($sql) === TRUE) {
                $success = "Message sent successfully.";
            } else {
                $error = "Error sending message: " . $conn->error;
            }
        }
    }
}

// Get all users for admin to message
$sql = "SELECT id, username, full_name, role FROM users WHERE id != $user_id ORDER BY role DESC, full_name ASC";
$users_result = $conn->query($sql);

// Get selected conversation
$selected_user = isset($_GET['user']) ? (int)$_GET['user'] : 0;

// If no user selected, get the first user from the list
if ($selected_user == 0 && $users_result->num_rows > 0) {
    $users_result->data_seek(0);
    $first_user = $users_result->fetch_assoc();
    $selected_user = $first_user['id'];
    // Reset the result pointer
    $users_result->data_seek(0);
}

// Mark messages as read
if ($selected_user > 0) {
    $sql = "UPDATE messages SET is_read = 1 WHERE sender_id = $selected_user AND receiver_id = $user_id";
    $conn->query($sql);
}

// Get messages for selected conversation
if ($selected_user > 0) {
    $sql = "SELECT m.*, u.username, u.role
            FROM messages m
            JOIN users u ON m.sender_id = u.id
            WHERE (m.sender_id = $user_id AND m.receiver_id = $selected_user)
            OR (m.sender_id = $selected_user AND m.receiver_id = $user_id)
            ORDER BY m.created_at ASC";
    $messages_result = $conn->query($sql);
}

// Get user details for selected user
if ($selected_user > 0) {
    $sql = "SELECT id, username, full_name, email, department, role FROM users WHERE id = $selected_user";
    $user_result = $conn->query($sql);
    $selected_user_data = $user_result->fetch_assoc();
}

// Get unread message counts for each user
$unread_counts = [];
$sql = "SELECT sender_id, COUNT(*) as unread 
        FROM messages 
        WHERE receiver_id = $user_id AND is_read = 0 
        GROUP BY sender_id";
$unread_result = $conn->query($sql);

if ($unread_result->num_rows > 0) {
    while ($row = $unread_result->fetch_assoc()) {
        $unread_counts[$row['sender_id']] = $row['unread'];
    }
}

// Include header
$pageTitle = "Admin Messages";
include 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Admin Messages</h1>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Users</h5>
                <span class="badge bg-primary"><?php echo $users_result->num_rows; ?> users</span>
            </div>
            <div class="list-group list-group-flush" style="max-height: 500px; overflow-y: auto;">
                <?php
                if ($users_result->num_rows > 0) {
                    while ($user = $users_result->fetch_assoc()) {
                        $active = $selected_user == $user['id'] ? 'active' : '';
                        $unread = isset($unread_counts[$user['id']]) ? $unread_counts[$user['id']] : 0;
                        ?>
                        <a href="?user=<?php echo $user['id']; ?>" class="list-group-item list-group-item-action <?php echo $active; ?>">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <strong><?php echo $user['full_name']; ?></strong>
                                    <small class="d-block text-muted">@<?php echo $user['username']; ?></small>
                                    <?php if ($user['role'] == 'admin'): ?>
                                        <span class="badge bg-primary">Admin</span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($unread > 0): ?>
                                    <span class="badge bg-danger rounded-pill"><?php echo $unread; ?></span>
                                <?php endif; ?>
                            </div>
                        </a>
                        <?php
                    }
                } else {
                    echo '<div class="list-group-item">No users found.</div>';
                }
                ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <?php if ($selected_user > 0 && isset($selected_user_data)): ?>
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            Conversation with <strong><?php echo $selected_user_data['full_name']; ?></strong>
                            <?php if ($selected_user_data['role'] == 'admin'): ?>
                                <span class="badge bg-primary">Admin</span>
                            <?php endif; ?>
                        </h5>
                        <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#userDetails">
                            User Details <i class="fas fa-chevron-down"></i>
                        </button>
                    </div>
                </div>
                
                <div class="collapse" id="userDetails">
                    <div class="card-body bg-light">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Username:</strong> <?php echo $selected_user_data['username']; ?></p>
                                <p><strong>Email:</strong> <?php echo $selected_user_data['email']; ?></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Department:</strong> <?php echo $selected_user_data['department']; ?></p>
                                <p><strong>Role:</strong> <?php echo ucfirst($selected_user_data['role']); ?></p>
                            </div>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="users.php?action=edit&id=<?php echo $selected_user_data['id']; ?>" class="btn btn-sm btn-outline-secondary">
                                <i class="fas fa-edit"></i> Edit User
                            </a>
                            <a href="bookings.php?user=<?php echo $selected_user_data['id']; ?>" class="btn btn-sm btn-outline-info">
                                <i class="fas fa-calendar-alt"></i> View Bookings
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="card-body">
                    <div class="chat-container" id="chat-container" style="height: 400px; overflow-y: auto;">
                        <?php
                        if (isset($messages_result) && $messages_result->num_rows > 0) {
                            while ($message = $messages_result->fetch_assoc()) {
                                $is_sender = $message['sender_id'] == $user_id;
                                $message_class = $is_sender ? 'sent' : 'received';
                                ?>
                                <div class="message <?php echo $message_class; ?>">
                                    <div class="message-content">
                                        <div class="message-text"><?php echo nl2br($message['message']); ?></div>
                                        <div class="message-time"><?php echo date('M j, g:i a', strtotime($message['created_at'])); ?></div>
                                    </div>
                                </div>
                                <?php
                            }
                        } else {
                            echo '<div class="text-center text-muted">No messages yet. Start a conversation!</div>';
                        }
                        ?>
                    </div>
                    
                    <form method="post" action="" class="mt-3">
                        <input type="hidden" name="receiver_id" value="<?php echo $selected_user; ?>">
                        <div class="form-group">
                            <textarea class="form-control" name="message" rows="3" placeholder="Type your message here..." required></textarea>
                        </div>
                        <div class="d-grid gap-2 mt-2">
                            <button type="submit" class="btn btn-primary">Send Message</button>
                        </div>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="fas fa-comments fa-4x text-muted mb-3"></i>
                    <h4>Select a user to start messaging</h4>
                    <p class="text-muted">Choose a user from the list on the left to view or start a conversation.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    // Scroll chat to bottom
    document.addEventListener('DOMContentLoaded', function() {
        const chatContainer = document.getElementById('chat-container');
        if (chatContainer) {
            chatContainer.scrollTop = chatContainer.scrollHeight;
        }
    });
</script>

<?php
// Include footer
include 'includes/footer.php';
?> 