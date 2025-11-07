<?php
$page_title = "Conversation";
include_once(__DIR__ . '/../includes/session_check.php');
include_once(__DIR__ . '/../includes/header.php');

// SET TIMEZONE for accurate date comparison
date_default_timezone_set('Asia/Manila');
$today_date = date('Y-m-d');

$user_id = $_SESSION['user_id'];
$receiver_id = isset($_GET['with']) ? (int)$_GET['with'] : 0;
$item_id = isset($_GET['item']) ? (int)$_GET['item'] : 0; // Optional item context

if ($receiver_id == 0) {
    $_SESSION['message_error'] = "No user selected.";
    redirect('messages/inbox.php'); // <-- FIXED PATH
}

if ($receiver_id == $user_id) {
    $_SESSION['message_error'] = "You cannot message yourself.";
    redirect('messages/inbox.php'); // <-- FIXED PATH
}

// Fetch receiver's info
$stmt_user = $conn->prepare("SELECT user_id, first_name, last_name FROM users WHERE user_id = ?");
$stmt_user->bind_param("i", $receiver_id);
$stmt_user->execute();
$receiver_result = $stmt_user->get_result();
if ($receiver_result->num_rows == 0) {
    $_SESSION['message_error'] = "User not found.";
    redirect('messages/inbox.php'); // <-- FIXED PATH
}
$receiver = $receiver_result->fetch_assoc();
$page_title = "Chat with " . escape($receiver['first_name']);
$stmt_user->close();

// Mark messages as read
$stmt_mark_read = $conn->prepare("UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ? AND is_read = 0");
$stmt_mark_read->bind_param("ii", $receiver_id, $user_id);
$stmt_mark_read->execute();
$stmt_mark_read->close();

// Fetch message history
// UPDATED: Added `image_url` to SELECT
$sql_msgs = "
    SELECT message_content, image_url, sender_id, created_at 
    FROM messages 
    WHERE (sender_id = ? AND receiver_id = ?) 
       OR (sender_id = ? AND receiver_id = ?)
    ORDER BY created_at ASC
";
$stmt_msgs = $conn->prepare($sql_msgs);
$stmt_msgs->bind_param("iiii", $user_id, $receiver_id, $receiver_id, $user_id);
$stmt_msgs->execute();
$messages = $stmt_msgs->get_result();
?>

<div class="container">
    <h1>Chat with <?php echo escape($receiver['first_name'] . ' ' . $receiver['last_name']); ?></h1>
    <?php showMessage('message_success'); ?>
    <?php showMessage('message_error'); ?>

    <div class="chat-container">
        <div class="chat-box" id="chat-box">
            <?php if ($messages->num_rows > 0): ?>
                <?php while($msg = $messages->fetch_assoc()): ?>
                    <?php
                    $bubble_class = ($msg['sender_id'] == $user_id) ? 'message-sent' : 'message-received';
                    
                    // --- Date Formatting Logic ---
                    $msg_timestamp = strtotime($msg['created_at']);
                    $msg_date = date('Y-m-d', $msg_timestamp);
                    
                    if ($msg_date == $today_date) {
                        // It's today, just show time
                        $display_time = date('g:i a', $msg_timestamp);
                    } else {
                        // It's not today, show date and time
                        $display_time = date('M j, g:i a', $msg_timestamp);
                    }
                    // --- End Date Logic ---
                    ?>
                    
                    <!-- Message Bubble -->
                    <div class="message-bubble <?php echo $bubble_class; ?>">
                        
                        <!-- UPDATED: Logic to show image -->
                        <?php if (!empty($msg['image_url'])): ?>
                            <a href="<?php echo UPLOAD_URL . escape($msg['image_url']); ?>" target="_blank" class="chat-image-link">
                                <img src="<?php echo UPLOAD_URL . escape($msg['image_url']); ?>" alt="Chat Image" class="chat-image">
                            </a>
                        <?php endif; ?>
                        
                        <!-- UPDATED: Logic to show text -->
                        <?php if (!empty($msg['message_content'])): ?>
                            <p><?php echo nl2br(escape($msg['message_content'])); ?></p>
                        <?php endif; ?>

                        <span class="message-date"><?php echo $display_time; ?></span>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="text-align: center; color: #777;">Start the conversation!</p>
            <?php endif; ?>
        </div>

        <!-- UPDATED: Added enctype and file input -->
        <form action="send.php" method="POST" class="chat-form" enctype="multipart/form-data">
            <input type="hidden" name="receiver_id" value="<?php echo $receiver_id; ?>">
            <input type="hidden" name="item_id" value="<?php echo $item_id; ?>">
            
            <textarea name="message_content" id="message_content" placeholder="Type your message..." rows="1"></textarea>
            
            <!-- ADDED: File input button -->
            <label for="chat_image" class="btn chat-file-label" title="Attach Image">
                <i class="fas fa-paperclip"></i>
            </label>
            <input type="file" name="chat_image" id="chat_image" accept="image/*" class="chat-file-input">
            
            <button type="submit" class="btn btn-primary">Send</button>
        </form>
        <!-- ADDED: Image preview area -->
        <div id="image-preview-container" class="image-preview-container"></div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const chatBox = document.getElementById('chat-box');
    const messageInput = document.getElementById('message_content');
    const fileInput = document.getElementById('chat_image');
    const previewContainer = document.getElementById('image-preview-container');

    // Auto-scroll to the bottom of the chat box
    chatBox.scrollTop = chatBox.scrollHeight;

    // Auto-resize textarea
    messageInput.addEventListener('input', function() {
        this.style.height = 'auto';
        this.style.height = (this.scrollHeight) + 'px';
    });

    // Image preview logic
    fileInput.addEventListener('change', function() {
        previewContainer.innerHTML = ''; // Clear previous preview
        if (this.files && this.files[0]) {
            const file = this.files[0];
            
            // Check size (5MB)
            if (file.size > 5 * 1024 * 1024) {
                previewContainer.innerHTML = '<span class="preview-error">File is too large (Max 5MB)</span>';
                this.value = ''; // Clear the input
                return;
            }

            const reader = new FileReader();
            reader.onload = function(e) {
                // Create preview element
                const previewWrapper = document.createElement('div');
                previewWrapper.className = 'preview-wrapper';
                
                const img = document.createElement('img');
                img.src = e.target.result;
                img.className = 'preview-image';
                
                const closeBtn = document.createElement('button');
                closeBtn.innerHTML = '&times;';
                closeBtn.className = 'preview-close-btn';
                closeBtn.title = 'Remove image';
                closeBtn.onclick = function() {
                    fileInput.value = ''; // Clear the file input
                    previewContainer.innerHTML = ''; // Remove the preview
                };
                
                previewWrapper.appendChild(img);
                previewWrapper.appendChild(closeBtn);
                previewContainer.appendChild(previewWrapper);
            }
            reader.readAsDataURL(file);
        }
    });
});
</script>

<?php
$stmt_msgs->close();
include_once(__DIR__ . '/../includes/footer.php');
?>