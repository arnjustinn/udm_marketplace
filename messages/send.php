<?php
include_once(__DIR__ . '/../includes/session_check.php');
include_once(__DIR__ . '/../config/database.php');
include_once(__DIR__ . '/../config/constants.php');
include_once(__DIR__ . '/../config/functions.php');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $sender_id = $_SESSION['user_id'];
    $receiver_id = isset($_POST['receiver_id']) ? (int)$_POST['receiver_id'] : 0;
    $item_id = isset($_POST['item_id']) && !empty($_POST['item_id']) ? (int)$_POST['item_id'] : null;
    $message_content = trim($_POST['message_content']);
    
    $image_file = $_FILES['chat_image'];
    $image_url = null; // Default to no image
    $errors = [];

    // --- Redirect URL ---
    $redirect_url = 'messages/thread.php?with=' . $receiver_id;
    if ($item_id) {
        $redirect_url .= '&item=' . $item_id;
    }

    if ($receiver_id == 0) {
        $_SESSION['message_error'] = "Invalid recipient.";
        redirect('inbox.php');
    }

    // --- Check if message is empty ---
    if (empty($message_content) && (!isset($image_file) || $image_file['error'] != 0)) {
        $_SESSION['message_error'] = "Message cannot be empty.";
        redirect($redirect_url);
    }

    // --- Handle Image Upload ---
    if (isset($image_file) && $image_file['error'] == 0) {
        $target_dir = UPLOAD_PATH;
        $file_ext = strtolower(pathinfo($image_file['name'], PATHINFO_EXTENSION));
        // Create a unique filename for the chat image
        $new_filename = 'chat_' . $sender_id . '_' . time() . '.' . $file_ext;
        $target_file = $target_dir . $new_filename;
        
        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif'];
        if (!in_array($file_ext, $allowed_exts)) {
            $errors[] = "Invalid image file type. Only JPG, JPEG, PNG, and GIF are allowed.";
        }
        
        // Check file size (e.g., 5MB max)
        $max_size = 5 * 1024 * 1024; // 5MB
        if ($image_file['size'] > $max_size) {
            $errors[] = "Image file is too large. Maximum 5MB allowed.";
        }
        
        if (empty($errors)) {
            if (move_uploaded_file($image_file['tmp_name'], $target_file)) {
                $image_url = $new_filename; // Set image for database
            } else {
                $errors[] = "Failed to upload image.";
            }
        }
    }

    // --- Insert into Database ---
    if (empty($errors)) {
        // UPDATED: Added `image_url`
        $sql = "INSERT INTO messages (sender_id, receiver_id, item_id, message_content, image_url) VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        // UPDATED: Bind param string is now "iiiss"
        $stmt->bind_param("iiiss", $sender_id, $receiver_id, $item_id, $message_content, $image_url);
        
        if ($stmt->execute()) {
            // Success
        } else {
            $_SESSION['message_error'] = "Failed to send message.";
        }
        $stmt->close();
    } else {
        // Show upload errors
        $_SESSION['message_error'] = implode(" ", $errors);
    }
    
    redirect($redirect_url);

} else {
    redirect('inbox.php');
}
?>