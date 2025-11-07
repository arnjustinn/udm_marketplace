<?php
/*
 * UDM Marketplace - One-Time Test User Creator
 *
 * !! VISIT THIS PAGE ONCE in your browser to create/fix all test accounts !!
 * e.g., http://localhost/udm_marketplace/config/create_test_users.php
 *
 * This script will:
 * 1. Create a valid hash for "password123" using YOUR server's PHP.
 * 2. Create or UPDATE the 3 main test accounts (admin, juan, maria).
 * 3. Create or UPDATE the 30 bulk student accounts.
 *
 * This is safer and more reliable than running SQL with pre-hashed passwords.
 */

// Set max execution time to 5 minutes, just in case
set_time_limit(300);

echo "<h1>Test User Creator</h1>";
echo "<p>Please wait... this may take a moment.</p><hr>";

// 1. Include the database
include_once(__DIR__ . '/database.php');
if (!isset($conn)) {
    die("<strong style='color: red;'>ERROR: Could not connect to database. Check config/database.php</strong>");
}
echo "<p style='color: green;'>Database connection successful.</p>";

// 2. The One Password for All Test Accounts
$plain_password = 'password123';
$password_hash = password_hash($plain_password, PASSWORD_DEFAULT);
echo "<p>Generated valid password hash for 'password123'.</p>";

// 3. Define a helper function to create or update a user
function createOrUpdateUser($conn, $hash, $student_id, $email, $first, $last, $role) {
    // Check if user exists
    $stmt_check = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
    $stmt_check->bind_param("s", $email);
    $stmt_check->execute();
    $result = $stmt_check->get_result();
    
    if ($result->num_rows > 0) {
        // --- User Exists: UPDATE them ---
        $user_id = $result->fetch_assoc()['user_id'];
        $stmt_check->close();
        
        $sql_update = "UPDATE users SET student_id = ?, password_hash = ?, first_name = ?, last_name = ?, user_role = ?, is_verified = 1 WHERE user_id = ?";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("sssssi", $student_id, $hash, $first, $last, $role, $user_id);
        
        if ($stmt_update->execute()) {
            echo "<p style='color: blue;'>UPDATED: $first $last ($email) - Password reset to 'password123'.</p>";
        } else {
            echo "<p style='color: red;'>FAILED to update $email: " . $stmt_update->error . "</p>";
        }
        $stmt_update->close();
        
    } else {
        // --- User Doesn't Exist: INSERT them ---
        $stmt_check->close();
        $is_verified = 1;
        
        $sql_insert = "INSERT INTO users (student_id, email, password_hash, first_name, last_name, user_role, is_verified) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt_insert = $conn->prepare($sql_insert);
        $stmt_insert->bind_param("ssssssi", $student_id, $email, $hash, $first, $last, $role, $is_verified);
        
        if ($stmt_insert->execute()) {
            echo "<p style='color: green;'>CREATED: $first $last ($email) - Password set to 'password123'.</p>";
        } else {
            echo "<p style='color: red;'>FAILED to create $email: " . $stmt_insert->error . "</p>";
        }
        $stmt_insert->close();
    }
}

// 4. Define All Test Users
$test_users = [
    // Main Accounts
    ['student_id' => 'ADMIN-001', 'email' => 'admin@udm.edu.ph', 'first' => 'Admin', 'last' => 'User', 'role' => 'admin'],
    ['student_id' => '2024-00123', 'email' => 'juan.delacruz@udm.edu.ph', 'first' => 'Juan', 'last' => 'Dela Cruz', 'role' => 'student'],
    ['student_id' => 'FACULTY-101', 'email' => 'maria.santos@udm.edu.ph', 'first' => 'Maria', 'last' => 'Santos', 'role' => 'faculty'],
    
    // 30 Bulk Students
    ['student_id' => '22-22-001', 'email' => 'angelo.reyes@udm.edu.ph', 'first' => 'Angelo', 'last' => 'Reyes', 'role' => 'student'],
    ['student_id' => '22-22-002', 'email' => 'bea.santos@udm.edu.ph', 'first' => 'Bea', 'last' => 'Santos', 'role' => 'student'],
    ['student_id' => '22-22-003', 'email' => 'carlos.garcia@udm.edu.ph', 'first' => 'Carlos', 'last' => 'Garcia', 'role' => 'student'],
    ['student_id' => '22-22-004', 'email' => 'diana.cruz@udm.edu.ph', 'first' => 'Diana', 'last' => 'Cruz', 'role' => 'student'],
    ['student_id' => '22-22-005', 'email' => 'eliza.bautista@udm.edu.ph', 'first' => 'Eliza', 'last' => 'Bautista', 'role' => 'student'],
    ['student_id' => '22-22-006', 'email' => 'felix.mercado@udm.edu.ph', 'first' => 'Felix', 'last' => 'Mercado', 'role' => 'student'],
    ['student_id' => '22-22-007', 'email' => 'gabriela.fernandez@udm.edu.ph', 'first' => 'Gabriela', 'last' => 'Fernandez', 'role' => 'student'],
    ['student_id' => '22-22-008', 'email' => 'hugo.perez@udm.edu.ph', 'first' => 'Hugo', 'last' => 'Perez', 'role' => 'student'],
    ['student_id' => '22-22-009', 'email' => 'isabel.gonzales@udm.edu.ph', 'first' => 'Isabel', 'last' => 'Gonzales', 'role' => 'student'],
    ['student_id' => '22-22-010', 'email' => 'javier.tan@udm.edu.ph', 'first' => 'Javier', 'last' => 'Tan', 'role' => 'student'],
    ['student_id' => '22-22-011', 'email' => 'kyla.lim@udm.edu.ph', 'first' => 'Kyla', 'last' => 'Lim', 'role' => 'student'],
    ['student_id' => '22-22-012', 'email' => 'luis.aquino@udm.edu.ph', 'first' => 'Luis', 'last' => 'Aquino', 'role' => 'student'],
    ['student_id' => '22-22-013', 'email' => 'mia.soriano@udm.edu.ph', 'first' => 'Mia', 'last' => 'Soriano', 'role' => 'student'],
    ['student_id' => '22-22-014', 'email' => 'nico.castillo@udm.edu.ph', 'first' => 'Nico', 'last' => 'Castillo', 'role' => 'student'],
    ['student_id' => '22-22-015', 'email' => 'olivia.deleon@udm.edu.ph', 'first' => 'Olivia', 'last' => 'De Leon', 'role' => 'student'],
    ['student_id' => '22-22-016', 'email' => 'paolo.villanueva@udm.edu.ph', 'first' => 'Paolo', 'last' => 'Villanueva', 'role' => 'student'],
    ['student_id' => '22-22-017', 'email' => 'queenie.ramos@udm.edu.ph', 'first' => 'Queenie', 'last' => 'Ramos', 'role' => 'student'],
    ['student_id' => '22-22-018', 'email' => 'rafael.mendoza@udm.edu.ph', 'first' => 'Rafael', 'last' => 'Mendoza', 'role' => 'student'],
    ['student_id' => '22-22-019', 'email' => 'sofia.tolentino@udm.edu.ph', 'first' => 'Sofia', 'last' => 'Tolentino', 'role' => 'student'],
    ['student_id' => '22-22-020', 'email' => 'theo.andres@udm.edu.ph', 'first' => 'Theo', 'last' => 'Andres', 'role' => 'student'],
    ['student_id' => '22-22-021', 'email' => 'uma.diaz@udm.edu.ph', 'first' => 'Uma', 'last' => 'Diaz', 'role' => 'student'],
    ['student_id' => '22-22-022', 'email' => 'victor.salazar@udm.edu.ph', 'first' => 'Victor', 'last' => 'Salazar', 'role' => 'student'],
    ['student_id' => '22-22-023', 'email' => 'wila.chua@udm.edu.ph', 'first' => 'Wila', 'last' => 'Chua', 'role' => 'student'],
    ['student_id' => '22-22-024', 'email' => 'xander.domingo@udm.edu.ph', 'first' => 'Xander', 'last' => 'Domingo', 'role' => 'student'],
    ['student_id' => '22-22-025', 'email' => 'yara.manalo@udm.edu.ph', 'first' => 'Yara', 'last' => 'Manalo', 'role' => 'student'],
    ['student_id' => '22-22-026', 'email' => 'zack.pascual@udm.edu.ph', 'first' => 'Zack', 'last' => 'Pascual', 'role' => 'student'],
    ['student_id' => '22-22-027', 'email' => 'althea.bernardo@udm.edu.ph', 'first' => 'Althea', 'last' => 'Bernardo', 'role' => 'student'],
    ['student_id' => '22-22-028', 'email' => 'ben.gomez@udm.edu.ph', 'first' => 'Ben', 'last' => 'Gomez', 'role' => 'student'],
    ['student_id' => '22-22-029', 'email' => 'chloe.marquez@udm.edu.ph', 'first' => 'Chloe', 'last' => 'Marquez', 'role' => 'student'],
    ['student_id' => '22-22-030', 'email' => 'david.lozano@udm.edu.ph', 'first' => 'David', 'last' => 'Lozano', 'role' => 'student'],
];

// 5. Execute the function for all users
echo "<hr><strong>Processing " . count($test_users) . " users...</strong><br>";
foreach ($test_users as $user) {
    createOrUpdateUser($conn, $password_hash, $user['student_id'], $user['email'], $user['first'], $user['last'], $user['role']);
}
echo "<hr><strong>All done!</strong> You can now log in with any of these accounts using the password 'password123'.";
echo "<br><strong>Please DELETE this file (`config/create_test_users.php`) now for security.</strong>";

// Close the connection
$conn->close();
?>