<?php
// Set header to JSON
header('Content-Type: application/json');
include_once(__DIR__ . '/../config/database.php');
include_once(__DIR__ . '/../config/functions.php');

// This API would handle login from a JS-based form
$data = json_decode(file_get_contents('php://input'), true);

$email = isset($data['email']) ? $data['email'] : '';
$password = isset($data['password']) ? $data['password'] : '';

if (empty($email) || empty($password)) {
    echo json_encode(['status' => 'error', 'message' => 'Email and password are required.']);
    exit();
}

$sql = "SELECT user_id, email, password_hash, first_name, user_role, is_verified FROM users WHERE email = ? LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 1) {
    $user = $result->fetch_assoc();

    if (password_verify($password, $user['password_hash'])) {
        // Password is correct!
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['first_name'] = $user['first_name'];
        $_SESSION['user_role'] = $user['user_role'];
        $_SESSION['is_verified'] = $user['is_verified'];
        
        // Return success and user data (minus hash)
        unset($user['password_hash']);
        echo json_encode(['status' => 'success', 'message' => 'Login successful.', 'user' => $user]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid email or password.']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid email or password.']);
}

$stmt->close();
$conn->close();
exit();
?>