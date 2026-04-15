<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

// Start session if not already started
session_start_safe();

// Check if user is logged in
if (!is_logged_in()) {
    $_SESSION['error_message'] = "You must be logged in to view messages.";
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];

// Validate user_id
if (!isset($user_id) || empty($user_id)) {
    $_SESSION['error_message'] = "User session not found. Please login again.";
    redirect('login.php');
}

$user_id = (int)$user_id; // Ensure it's an integer

$success = '';
$error = '';

// Process new message
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['message'])) {
    $message = $conn->real_escape_string($_POST['message']);
    $receiver_id = isset($_POST['receiver_id']) ? (int)$_POST['receiver_id'] : 1; // Default to admin (ID 1)
    
    if (empty($message)) {
        $error = "Message cannot be empty.";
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

// Get conversation partners
$sql = "SELECT DISTINCT 
            IF(sender_id = $user_id, receiver_id, sender_id) AS partner_id,
            u.username AS partner_name,
            u.role AS partner_role,
            MAX(m.created_at) AS last_message_time
        FROM messages m
        JOIN users u ON u.id = IF(sender_id = $user_id, receiver_id, sender_id)
        WHERE sender_id = $user_id OR receiver_id = $user_id
        GROUP BY partner_id, u.username, u.role
        ORDER BY last_message_time DESC";
$partners_result = $conn->query($sql);

// Get admin user for new conversation
$sql = "SELECT id, username, full_name FROM users WHERE role = 'admin' LIMIT 1";
$admin_result = $conn->query($sql);
$admin = $admin_result->fetch_assoc();

// Get selected conversation
$selected_partner = isset($_GET['partner']) ? (int)$_GET['partner'] : ($partners_result->num_rows > 0 ? $partners_result->fetch_assoc()['partner_id'] : $admin['id']);

// Mark messages as read
if ($selected_partner) {
    $sql = "UPDATE messages SET is_read = 1 WHERE sender_id = $selected_partner AND receiver_id = $user_id";
    $conn->query($sql);
}

// Get messages for selected conversation
$sql = "SELECT m.*, u.username, u.role
        FROM messages m
        JOIN users u ON m.sender_id = u.id
        WHERE (m.sender_id = $user_id AND m.receiver_id = $selected_partner)
        OR (m.sender_id = $selected_partner AND m.receiver_id = $user_id)
        ORDER BY m.created_at ASC";
$messages_result = $conn->query($sql);

// Get partner details
$sql = "SELECT username, full_name, role FROM users WHERE id = $selected_partner";
$partner_result = $conn->query($sql);
$partner = $partner_result->fetch_assoc();

// If partner is null, use admin as default
if (!$partner && $admin) {
    $partner = [
        'username' => $admin['username'],
        'full_name' => $admin['full_name'],
        'role' => 'admin'
    ];
}

// Include header
$pageTitle = "Messages";
include 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Messages</h1>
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
            <div class="card-header">
                <h5 class="mb-0">Conversations</h5>
            </div>
            <div class="list-group list-group-flush">
                <?php
                if ($partners_result->num_rows > 0) {
                    // Reset result pointer
                    $partners_result->data_seek(0);
                    
                    while ($partner_item = $partners_result->fetch_assoc()) {
                        // Check for unread messages
                        $partner_id = $partner_item['partner_id'];
                        $sql = "SELECT COUNT(*) AS unread FROM messages WHERE sender_id = $partner_id AND receiver_id = $user_id AND is_read = 0";
                        $unread_result = $conn->query($sql);
                        $unread = $unread_result->fetch_assoc()['unread'];
                        
                        $active = $selected_partner == $partner_id ? 'active' : '';
                        ?>
                        <a href="?partner=<?php echo $partner_id; ?>" class="list-group-item list-group-item-action <?php echo $active; ?>">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <strong><?php echo $partner_item['partner_name']; ?></strong>
                                    <?php if ($partner_item['partner_role'] == 'admin'): ?>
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
                    // Show admin as default
                    ?>
                    <a href="?partner=<?php echo $admin['id']; ?>" class="list-group-item list-group-item-action active">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <strong><?php echo $admin['username']; ?></strong>
                                <span class="badge bg-primary">Admin</span>
                            </div>
                        </div>
                    </a>
                    <?php
                }
                ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    Conversation with 
                    <?php if ($partner): ?>
                    <strong><?php echo $partner['username']; ?></strong>
                    <?php if ($partner['role'] == 'admin'): ?>
                        <span class="badge bg-primary">Admin</span>
                    <?php endif; ?>
                    <?php else: ?>
                    <strong>Unknown User</strong>
                    <?php endif; ?>
                </h5>
            </div>
            <div class="card-body">
                <div class="chat-container" id="chat-container" style="height: 400px; overflow-y: auto;">
                    <?php
                    if ($messages_result->num_rows > 0) {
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
                    <input type="hidden" name="receiver_id" value="<?php echo $selected_partner; ?>">
                    <div class="form-group">
                        <textarea class="form-control" name="message" rows="3" placeholder="Type your message here..." required></textarea>
                    </div>
                    <div class="d-grid gap-2 mt-2">
                        <button type="submit" class="btn btn-primary">Send Message</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    // Scroll chat to bottom
    document.addEventListener('DOMContentLoaded', function() {
        const chatContainer = document.getElementById('chat-container');
        chatContainer.scrollTop = chatContainer.scrollHeight;
    });
</script>

<?php
// Include footer
include 'includes/footer.php';
?> 