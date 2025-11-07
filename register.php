<?php
$page_title = "Register";
include_once(__DIR__ . '/includes/header.php');

// Check if user is already logged in
if (isLoggedIn()) {
    redirect('user/dashboard.php');
}

// Initialize variables
$student_id = "";
$email = "";
$first_name = "";
$last_name = "";
$user_role = "student";
$errors = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get form data
    $student_id = trim($_POST['student_id']);
    $email = trim($_POST['email']);
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $user_role = $_POST['user_role'];
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];

    // --- Validation ---
    if (empty($student_id)) {
        $errors[] = "Student/Faculty ID is required.";
    }
    if (empty($first_name)) {
        $errors[] = "First Name is required.";
    }
    if (empty($last_name)) {
        $errors[] = "Last Name is required.";
    }
    
    // Email validation
    if (empty($email)) {
        $errors[] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    } elseif (!preg_match('/@udm\.edu\.ph$/', $email)) {
        // Simple check for @udm.edu.ph domain
        // A more robust system would use email verification links
        $errors[] = "Only @udm.edu.ph emails are allowed.";
    } else {
        // Check if email is already taken
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = "This email is already registered.";
        }
        $stmt->close();
    }

    // Student ID check
    $stmt_id = $conn->prepare("SELECT user_id FROM users WHERE student_id = ?");
    $stmt_id->bind_param("s", $student_id);
    $stmt_id->execute();
    if ($stmt_id->get_result()->num_rows > 0) {
        $errors[] = "This Student/Faculty ID is already registered.";
    }
    $stmt_id->close();
    
    // Password validation
    if (empty($password)) {
        $errors[] = "Password is required.";
    } elseif (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters long.";
    } elseif ($password !== $password_confirm) {
        $errors[] = "Passwords do not match.";
    }

    // --- Process Registration ---
    if (empty($errors)) {
        // Hash the password
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        // Set verification status (for demo, we set to 1. Real app would be 0)
        $is_verified = 1; // In a real app, send verification email

        // Insert into database
        $sql = "INSERT INTO users (student_id, email, password_hash, first_name, last_name, user_role, is_verified)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssssi", $student_id, $email, $password_hash, $first_name, $last_name, $user_role, $is_verified);
        
        if ($stmt->execute()) {
            // Success
            $_SESSION['message_success'] = "Registration successful! You can now log in.";
            redirect('login.php');
        } else {
            $errors[] = "Registration failed. Please try again. " . $stmt->error;
        }
        $stmt->close();
    }
}
?>

<div class="container auth-container">
    <h1>Create an Account</h1>
    <p>Join the <?php echo SITE_NAME; ?>!</p>

    <?php 
    if (!empty($errors)) {
        echo "<div class='message message-error'>";
        foreach ($errors as $error) {
            echo "<p>" . escape($error) . "</p>";
        }
        echo "</div>";
    }
    ?>

    <form action="register.php" method="POST" class="auth-form">
        <div class="form-group">
            <label for="first_name">First Name</label>
            <input type="text" id="first_name" name="first_name" value="<?php echo escape($first_name); ?>" required>
        </div>
        
        <div class="form-group">
            <label for="last_name">Last Name</label>
            <input type="text" id="last_name" name="last_name" value="<?php echo escape($last_name); ?>" required>
        </div>
        
        <div class="form-group">
            <label for="student_id">Student or Faculty ID</label>
            <input type="text" id="student_id" name="student_id" value="<?php echo escape($student_id); ?>" required>
        </div>
        
        <div class="form-group">
            <label for="email">UDM Email (@udm.edu.ph)</label>
            <input type="email" id="email" name="email" value="<?php echo escape($email); ?>" placeholder="your.name@udm.edu.ph" required>
        </div>

        <div class="form-group">
            <label for="user_role">I am a:</label>
            <select id="user_role" name="user_role">
                <option value="student" <?php echo ($user_role == 'student') ? 'selected' : ''; ?>>Student</option>
                <option value="faculty" <?php echo ($user_role == 'faculty') ? 'selected' : ''; ?>>Faculty/Staff</option>
            </select>
        </div>
        
        <div class="form-group">
            <label for="password">Password (min 8 characters)</label>
            <input type="password" id="password" name="password" required>
        </div>
        
        <div class="form-group">
            <label for="password_confirm">Confirm Password</label>
            <input type="password" id="password_confirm" name="password_confirm" required>
        </div>
        
        <div class="form-group">
            <button type="submit" class="btn btn-primary">Register</button>
        </div>
    </form>
    
    <div class="auth-switch">
        <p>Already have an account? <a href="login.php">Login here</a></p>
    </div>
</div>

<?php
include_once(__DIR__ . '/includes/footer.php');
?>