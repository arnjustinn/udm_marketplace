<?php
$page_title = "Edit User";
include_once(__DIR__ . '/../includes/auth_middleware.php'); // Admin check
include_once(__DIR__ . '/includes/header.php'); // Admin header

$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$errors = [];

// --- Fetch User Data ---
if ($user_id <= 0) {
    $_SESSION['message_error'] = "Invalid user ID.";
    redirect('admin/manage_users.php');
}

$sql_fetch = "SELECT * FROM users WHERE user_id = ?";
$stmt_fetch = $conn->prepare($sql_fetch);
$stmt_fetch->bind_param("i", $user_id);
$stmt_fetch->execute();
$user_result = $stmt_fetch->get_result();

if ($user_result->num_rows == 0) {
    $_SESSION['message_error'] = "User not found.";
    redirect('admin/manage_users.php');
}

$user = $user_result->fetch_assoc();
$stmt_fetch->close();

// --- Handle Form Submission ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get form data
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $user_role = $_POST['user_role'];
    $is_verified = (int)$_POST['is_verified'];

    // --- Validation ---
    if (empty($first_name)) $errors[] = "First Name is required.";
    if (empty($last_name)) $errors[] = "Last Name is required.";
    if (!in_array($user_role, ['student', 'faculty', 'admin'])) $errors[] = "Invalid user role selected.";
    if (!in_array($is_verified, [0, 1])) $errors[] = "Invalid verification status.";

    // --- Safety Check: Prevent admin from demoting their own account ---
    if ($user_id == $_SESSION['user_id'] && $user_role != 'admin') {
        $errors[] = "You cannot remove your own admin status.";
    }

    // --- Update Database ---
    if (empty($errors)) {
        $sql_update = "
            UPDATE users 
            SET first_name = ?, last_name = ?, user_role = ?, is_verified = ?
            WHERE user_id = ?
        ";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("sssii", 
            $first_name, $last_name, $user_role, $is_verified, $user_id);
        
        if ($stmt_update->execute()) {
            $_SESSION['message_success'] = "User updated successfully!";
            redirect('admin/manage_users.php');
        } else {
            $errors[] = "Failed to update user. Please try again. " . $stmt_update->error;
        }
        $stmt_update->close();
    }
    
    // On error, a new $user array is created from POST data to repopulate form
    $user['first_name'] = $first_name;
    $user['last_name'] = $last_name;
    $user['user_role'] = $user_role;
    $user['is_verified'] = $is_verified;
}
?>

<div class="container">
    <h1>Edit User: <?php echo escape($user['first_name'] . ' ' . $user['last_name']); ?></h1>

    <?php 
    if (!empty($errors)) {
        echo "<div class='message message-error'>";
        foreach ($errors as $error) {
            echo "<p>" . escape($error) . "</p>";
        }
        echo "</div>";
    }
    ?>

    <form action="edit_user.php?id=<?php echo $user_id; ?>" method="POST" class="item-form" style="max-width: 600px;">
        
        <div class="form-group">
            <label for="email">Email (Read-only)</label>
            <input type="email" id="email" value="<?php echo escape($user['email']); ?>" disabled>
        </div>
        
        <div class="form-group">
            <label for="student_id">Student/Faculty ID (Read-only)</label>
            <input type="text" id="student_id" value="<?php echo escape($user['student_id']); ?>" disabled>
        </div>

        <div class="form-group-row">
            <div class="form-group">
                <label for="first_name">First Name</label>
                <input type="text" id="first_name" name="first_name" value="<?php echo escape($user['first_name']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="last_name">Last Name</label>
                <input type="text" id="last_name" name="last_name" value="<?php echo escape($user['last_name']); ?>" required>
            </div>
        </div>

        <div class="form-group-row">
            <div class="form-group">
                <label for="user_role">User Role</label>
                <select id="user_role" name="user_role" required>
                    <option value="student" <?php echo ($user['user_role'] == 'student') ? 'selected' : ''; ?>>Student</option>
                    <option value="faculty" <?php echo ($user['user_role'] == 'faculty') ? 'selected' : ''; ?>>Faculty</option>
                    <option value="admin" <?php echo ($user['user_role'] == 'admin') ? 'selected' : ''; ?>>Admin</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="is_verified">Verified Status</label>
                <select id="is_verified" name="is_verified" required>
                    <option value="1" <?php echo ($user['is_verified'] == 1) ? 'selected' : ''; ?>>Yes (Verified)</option>
                    <option value="0" <?php echo ($user['is_verified'] == 0) ? 'selected' : ''; ?>>No (Not Verified)</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="<?php echo BASE_URL; ?>/admin/manage_users.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php
include_once(__DIR__ . '/includes/footer.php');
?>