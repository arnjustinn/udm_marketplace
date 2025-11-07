<?php
$page_title = "Login";
include_once(__DIR__ . '/includes/header.php');

// Check if user is already logged in
if (isLoggedIn()) {
    redirect('user/dashboard.php');
}

$email = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Form was submitted
    $email = $_POST['email'];
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = "Email and password are required.";
    } else {
        // Use prepared statement to find user
        $sql = "SELECT user_id, email, password_hash, first_name, user_role, is_verified FROM users WHERE email = ? LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();

            // Verify password
            if (password_verify($password, $user['password_hash'])) {
                // Password is correct!
                
                // Regenerate session ID for security
                session_regenerate_id(true);

                // Store user data in session
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['first_name'] = $user['first_name'];
                $_SESSION['user_role'] = $user['user_role'];
                $_SESSION['is_verified'] = $user['is_verified'];
                
                $_SESSION['message_success'] = "Welcome back, " . escape($user['first_name']) . "!";

                // Redirect to appropriate dashboard
                if ($user['user_role'] == 'admin') {
                    redirect('admin/dashboard.php');
                } else {
                    redirect('user/dashboard.php');
                }

            } else {
                $error = "Invalid email or password.";
            }
        } else {
            $error = "Invalid email or password.";
        }
        $stmt->close();
    }
}
?>

<div class="container auth-container">
    <h1>Login to <?php echo SITE_NAME; ?></h1>
    <p>Access the UDM community marketplace.</p>

    <?php 
    if ($error) {
        echo "<div class='message message-error'>$error</div>";
    }
    // Show session-based messages (e.g., from session_check.php)
    showMessage('message_error');
    showMessage('message_success');
    ?>

    <form action="login.php" method="POST" class="auth-form">
        <div class="form-group">
            <label for="email">Email (e.g., ...@udm.edu.ph)</label>
            <input type="email" id="email" name="email" value="<?php echo escape($email); ?>" required>
        </div>
        
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>
        
        <div class="form-group">
            <button type="submit" class="btn btn-primary">Login</button>
        </div>
    </form>
    
    <div class="auth-switch">
        <p>Don't have an account? <a href="register.php">Register here</a></p>
    </div>
</div>

<?php
include_once(__DIR__ . '/includes/footer.php');
?>