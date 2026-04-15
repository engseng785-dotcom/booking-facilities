    </div> <!-- End of container -->

    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5>School Facilities Booking System</h5>
                    <p>A system for booking school facilities and equipment.</p>
                </div>
                <div class="col-md-3">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="index.php" class="text-white">Home</a></li>
                        <li><a href="facilities.php" class="text-white">Facilities</a></li>
                        <li><a href="equipment.php" class="text-white">Equipment</a></li>
                    </ul>
                </div>
                <div class="col-md-3">
                    <h5>Contact</h5>
                    <ul class="list-unstyled">
                        <li><i class="fas fa-phone me-2"></i> (123) 456-7890</li>
                        <li><i class="fas fa-envelope me-2"></i> contact@school.edu</li>
                    </ul>
                    <div class="mt-3">
                        <a href="https://wa.me/1234567890" target="_blank" class="text-white me-3">
                            <i class="fab fa-whatsapp fa-lg"></i>
                        </a>
                        <a href="#" class="text-white me-3" data-bs-toggle="modal" data-bs-target="#chatModal">
                            <i class="fas fa-comments fa-lg"></i>
                        </a>
                    </div>
                </div>
            </div>
            <hr>
            <div class="text-center">
                <p class="mb-0">&copy; <?php echo date('Y'); ?> School Facilities Booking System. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Chat Modal -->
    <div class="modal fade" id="chatModal" tabindex="-1" aria-labelledby="chatModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="chatModalLabel">Live Chat</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="chat-messages" class="chat-container mb-3" style="height: 300px; overflow-y: auto;">
                        <!-- Chat messages will be loaded here -->
                    </div>
                    <?php if (is_logged_in()): ?>
                        <form id="chat-form">
                            <div class="input-group">
                                <input type="text" id="chat-input" class="form-control" placeholder="Type your message...">
                                <button type="submit" class="btn btn-primary">Send</button>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-info">Please <a href="login.php">login</a> to use the chat feature.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JavaScript -->
    <script src="assets/js/script.js"></script>
    
    <?php if (is_logged_in()): ?>
    <script>
        // Check for unread messages
        function checkUnreadMessages() {
            $.ajax({
                url: 'ajax/check_messages.php',
                type: 'GET',
                dataType: 'json',
                success: function(data) {
                    if (data.unread > 0) {
                        $('#unread-count').text(data.unread).show();
                    } else {
                        $('#unread-count').hide();
                    }
                }
            });
        }

        // Load chat messages
        function loadChatMessages() {
            $.ajax({
                url: 'ajax/get_messages.php',
                type: 'GET',
                dataType: 'json',
                success: function(data) {
                    let chatHtml = '';
                    data.forEach(function(msg) {
                        const messageClass = msg.sender_id == <?php echo $_SESSION['user_id']; ?> ? 'sent' : 'received';
                        chatHtml += `<div class="message ${messageClass}">
                            <div class="message-content">
                                <div class="message-text">${msg.message}</div>
                                <div class="message-time">${msg.created_at}</div>
                            </div>
                        </div>`;
                    });
                    $('#chat-messages').html(chatHtml);
                    $('#chat-messages').scrollTop($('#chat-messages')[0].scrollHeight);
                }
            });
        }

        // Send chat message
        $('#chat-form').submit(function(e) {
            e.preventDefault();
            const message = $('#chat-input').val().trim();
            if (message) {
                $.ajax({
                    url: 'ajax/send_message.php',
                    type: 'POST',
                    data: {
                        message: message,
                        receiver_id: 1 // Admin user ID
                    },
                    dataType: 'json',
                    success: function(data) {
                        if (data.success) {
                            $('#chat-input').val('');
                            loadChatMessages();
                        }
                    }
                });
            }
        });

        // Initialize
        $(document).ready(function() {
            checkUnreadMessages();
            setInterval(checkUnreadMessages, 30000); // Check every 30 seconds
            
            $('#chatModal').on('shown.bs.modal', function() {
                loadChatMessages();
            });
        });
    </script>
    <?php endif; ?>
</body>
</html> 