<?php
$page_title = "Manage Users";
include_once(__DIR__ . '/../includes/auth_middleware.php'); // Admin check
include_once(__DIR__ . '/includes/header.php'); // Admin header

// --- Handle Actions (Verify, Delete) ---
if (isset($_GET['action']) && isset($_GET['user_id'])) {
    $action = $_GET['action'];
    $user_id_to_action = (int)$_GET['user_id'];
    $current_admin_id = $_SESSION['user_id'];

    if ($action == 'verify') {
        // --- Verify User ---
        $stmt_verify = $conn->prepare("UPDATE users SET is_verified = 1 WHERE user_id = ?");
        $stmt_verify->bind_param("i", $user_id_to_action);
        if ($stmt_verify->execute()) {
            $_SESSION['message_success'] = "User verified successfully.";
        } else {
            $_SESSION['message_error'] = "Failed to verify user.";
        }
        $stmt_verify->close();
        redirect('admin/manage_users.php');

    } elseif ($action == 'delete') {
        // --- Delete User ---
        if ($user_id_to_action == $current_admin_id) {
            $_SESSION['message_error'] = "You cannot delete your own account.";
        } else {
            $stmt_delete = $conn->prepare("DELETE FROM users WHERE user_id = ?");
            $stmt_delete->bind_param("i", $user_id_to_action);
            if ($stmt_delete->execute()) {
                $_SESSION['message_success'] = "User deleted successfully.";
            } else {
                $_SESSION['message_error'] = "Failed to delete user.";
            }
            $stmt_delete->close();
        }
        redirect('admin/manage_users.php');
    }
}

// --- Fetch Users ---
$sql = "SELECT user_id, student_id, first_name, last_name, email, user_role, is_verified, created_at FROM users";
$params = [];
$types = "";

// Filter by role
$filter_role = isset($_GET['role']) ? $_GET['role'] : '';
if (!empty($filter_role)) {
    $sql .= " WHERE user_role = ?";
    $params[] = $filter_role;
    $types .= "s";
}

$sql .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$users_result = $stmt->get_result();
?>

<h1>Manage Users</h1>
<?php 
showMessage('message_success');
showMessage('message_error'); 
?>

<!-- Filter Controls -->
<div class="filter-bar">
    <a href="manage_users.php" class="btn <?php echo empty($filter_role) ? 'btn-primary' : 'btn-secondary'; ?>">All Users</a>
    <a href="manage_users.php?role=student" class="btn <?php echo ($filter_role == 'student') ? 'btn-primary' : 'btn-secondary'; ?>">Students</a>
    <a href="manage_users.php?role=faculty" class="btn <?php echo ($filter_role == 'faculty') ? 'btn-primary' : 'btn-secondary'; ?>">Faculty</a>
    <a href="manage_users.php?role=admin" class="btn <?php echo ($filter_role == 'admin') ? 'btn-primary' : 'btn-secondary'; ?>">Admins</a>
</div>

<!-- REMOVED: Redundant wrapper div. The .data-table class in admin_style.css already handles overflow. -->
<table class="data-table">
    <thead>
        <tr>
            <th>User ID</th>
            <th>Name</th>
            <th>Email</th>
            <th>Student/Faculty ID</th>
            <th>Role</th>
            <th>Verified</th>
            <th>Registered</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($users_result->num_rows > 0): ?>
            <?php while($user = $users_result->fetch_assoc()): ?>
            <tr>
                <td><?php echo $user['user_id']; ?></td>
                <td><?php echo escape($user['first_name'] . ' ' . $user['last_name']); ?></td>
                <td><?php echo escape($user['email']); ?></td>
                <td><?php echo escape($user['student_id']); ?></td>
                <td><?php echo escape(ucfirst($user['user_role'])); ?></td>
                <td>
                    <span class="status-<?php echo $user['is_verified'] ? 'available' : 'pending'; ?>">
                        <?php echo $user['is_verified'] ? 'Yes' : 'No'; ?>
                    </span>
                </td>
                <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                <td>
                    <!-- UPDATED: Links now functional -->
                    <a href="edit_user.php?id=<?php echo $user['user_id']; ?>" class="btn btn-secondary btn-sm" style="margin-bottom: 5px;">Edit</a>
                    
                    <?php if ($user['user_id'] != $_SESSION['user_id']): // Prevent deleting self ?>
                        <!-- **** UPDATED: Removed onclick, added data-confirm-message **** -->
                        <a href="manage_users.php?action=delete&user_id=<?php echo $user['user_id']; ?>" class="btn btn-danger btn-sm" style="margin-bottom: 5px;" data-confirm-message="Are you sure you want to delete this user? This cannot be undone.">Delete</a>
                    <?php endif; ?>
                    
                    <?php if (!$user['is_verified']): ?>
                        <!-- **** UPDATED: Removed onclick, added data-confirm-message **** -->
                        <a href="manage_users.php?action=verify&user_id=<?php echo $user['user_id']; ?>" class="btn btn-primary btn-sm" style="margin-bottom: 5px;" data-confirm-message="Are you sure you want to verify this user?">Verify</a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="8">No users found.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

<?php
$stmt->close();
include_once(__DIR__ . '/includes/footer.php'); // Admin footer
?>