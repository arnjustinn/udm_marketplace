<?php
$page_title = "My Profile";
include_once(__DIR__ . '/../includes/session_check.php'); // Protect this page
include_once(__DIR__ . '/../includes/header.php');

$user_id = $_SESSION['user_id'];
$errors = [];
$success_msg = "";

// Fetch current user data
$stmt = $conn->prepare("SELECT first_name, last_name, email, student_id, profile_pic FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    
    // Basic validation
    if (empty($first_name) || empty($last_name)) {
        $errors[] = "First and Last Name cannot be empty.";
    }

    // --- ** START: Profile Picture Upload Logic ** ---
    $profile_pic_to_update = $user['profile_pic']; // Keep old image by default
    $new_image_uploaded = false;
    $image_file = $_FILES['profile_pic'];

    if (isset($image_file) && $image_file['error'] == 0) {
        $target_dir = UPLOAD_PATH; // From constants.php
        $file_ext = strtolower(pathinfo($image_file['name'], PATHINFO_EXTENSION));
        // Create a unique filename for the profile picture
        $new_filename = 'profile_' . $user_id . '_' . time() . '.' . $file_ext;
        $target_file = $target_dir . $new_filename;
        
        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif'];
        if (!in_array($file_ext, $allowed_exts)) {
            $errors[] = "Invalid image file type. Only JPG, JPEG, PNG, and GIF are allowed.";
        }
        // Set a max file size, e.g., 5MB
        if ($image_file['size'] > 5000000) { 
            $errors[] = "Image file is too large. Maximum 5MB allowed.";
        }
        
        if (empty($errors)) {
            if (move_uploaded_file($image_file['tmp_name'], $target_file)) {
                $profile_pic_to_update = $new_filename; // Set new image
                $new_image_uploaded = true;
            } else {
                $errors[] = "Failed to upload new profile picture.";
            }
        }
    }
    // --- ** END: Profile Picture Upload Logic ** ---
    
    if (empty($errors)) {
        // Updated SQL query to include profile_pic
        $sql_update = "UPDATE users SET first_name = ?, last_name = ?, profile_pic = ? WHERE user_id = ?";
        $stmt_update = $conn->prepare($sql_update);
        // Updated bind_param to "sssi"
        $stmt_update->bind_param("sssi", $first_name, $last_name, $profile_pic_to_update, $user_id);
        
        if ($stmt_update->execute()) {
            $_SESSION['first_name'] = $first_name; // Update session
            $success_msg = "Profile updated successfully!";
            
            // --- Delete Old Image (if new one was uploaded) ---
            if ($new_image_uploaded && $user['profile_pic'] != 'default_profile.png' && $user['profile_pic'] != $profile_pic_to_update) {
                // Use @ to suppress errors if file doesn't exist for some reason
                @unlink(UPLOAD_PATH . $user['profile_pic']);
            }

            // Refresh user data
            $user['first_name'] = $first_name;
            $user['last_name'] = $last_name;
            $user['profile_pic'] = $profile_pic_to_update; // Update profile pic in array
        } else {
            $errors[] = "Failed to update profile. Please try again.";
        }
        $stmt_update->close();
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $new_password_confirm = $_POST['new_password_confirm'];

    // Get current password hash
    $stmt_pass = $conn->prepare("SELECT password_hash FROM users WHERE user_id = ?");
    $stmt_pass->bind_param("i", $user_id);
    $stmt_pass->execute();
    $pass_hash = $stmt_pass->get_result()->fetch_assoc()['password_hash'];
    $stmt_pass->close();

    if (password_verify($current_password, $pass_hash)) {
        if (strlen($new_password) < 8) {
            $errors[] = "New password must be at least 8 characters long.";
        } elseif ($new_password !== $new_password_confirm) {
            $errors[] = "New passwords do not match.";
        } else {
            // All good, update password
            $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt_newpass = $conn->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
            $stmt_newpass->bind_param("si", $new_hash, $user_id);
            if ($stmt_newpass->execute()) {
                $success_msg = "Password changed successfully!";
            } else {
                $errors[] = "Failed to change password.";
            }
            $stmt_newpass->close();
        }
    } else {
        $errors[] = "Incorrect current password.";
    }
}

?>

<div class="container">
    <h1>My Profile</h1>
    
    <?php 
    if (!empty($errors)) {
        echo "<div class='message message-error'>";
        foreach ($errors as $error) {
            echo "<p>" . escape($error) . "</p>";
        }
        echo "</div>";
    }
    if ($success_msg) {
        echo "<div class='message message-success'>" . escape($success_msg) . "</div>";
    }
    ?>

    <div class="profile-grid">
        <!-- Profile Details Form -->
        <section class="profile-section">
            <h2>Profile Details</h2>
            <form action="profile.php" method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="profile_pic">Profile Picture</label>
                    <!-- ** UPDATED: Corrected path (no ../) ** -->
                    <img src="<?php echo UPLOAD_URL . escape($user['profile_pic']); ?>" alt="Profile" class="profile-pic-preview">
                    <!-- ** UPDATED: Moved input and removed small text ** -->
                    <input type="file" id="profile_pic" name="profile_pic" accept="image/*" style="margin-top: 10px;">
                </div>

                <div class="form-group">
                    <label for="email">Email (Read-only)</label>
                    <input type="email" id="email" value="<?php echo escape($user['email']); ?>" disabled>
                </div>
                
                <div class="form-group">
                    <label for="student_id">Student/Faculty ID (Read-only)</label>
                    <input type="text" id="student_id" value="<?php echo escape($user['student_id']); ?>" disabled>
                </div>

                <div class="form-group">
                    <label for="first_name">First Name</label>
                    <input type="text" id="first_name" name="first_name" value="<?php echo escape($user['first_name']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="last_name">Last Name</label>
                    <input type="text" id="last_name" name="last_name" value="<?php echo escape($user['last_name']); ?>" required>
                </div>
                
                <div class="form-group">
                    <button type="submit" name="update_profile" class="btn btn-primary">Update Profile</button>
                </div>
            </form>
        </section>
        
        <!-- Change Password Form -->
        <section class="profile-section">
            <h2>Change Password</h2>
            <form action="profile.php" method="POST">
                <div class="form-group">
                    <label for="current_password">Current Password</label>
                    <input type="password" id="current_password" name="current_password" required>
                </div>
                
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password" required>
                </div>
                
                <div class="form-group">
                    <label for="new_password_confirm">Confirm New Password</label>
                    <input type="password" id="new_password_confirm" name="new_password_confirm" required>
                </div>
                
                <div class="form-group">
                    <button type="submit" name="change_password" class="btn btn-primary">Change Password</button>
                </div>
            </form>
        </section>
    </div>
</div>

<?php
include_once(__DIR__ . '/../includes/footer.php');
?>