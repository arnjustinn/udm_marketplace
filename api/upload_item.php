<?php
// Set header to JSON
header('Content-Type: application/json');
include_once(__DIR__ . '/../config/database.php');
include_once(__DIR__ . '/../config/constants.php');
include_once(__DIR__ . '/../config/functions.php');

// This API would handle item creation from a JS-based form
if (!isLoggedIn()) {
    echo json_encode(['status' => 'error', 'message' => 'Authentication required.']);
    exit();
}

// This endpoint assumes form-data, not JSON, due to file upload
$errors = [];
$user_id = $_SESSION['user_id'];
$item_name = trim($_POST['item_name']);
$description = trim($_POST['description']);
$price = trim($_POST['price']);
$quantity = (int)trim($_POST['quantity']); // Get quantity
$category_id = $_POST['category_id'];
$item_condition = $_POST['item_condition'];
$image_file = $_FILES['item_image'];

// --- Validation ---
if (empty($item_name)) $errors[] = "Item name is required.";
// ... (add all other validations from add_item.php) ...
if (empty($price) || !is_numeric($price) || $price < 0) $errors[] = "Price must be a valid number.";
if ($quantity <= 0) $errors[] = "Quantity must be at least 1."; // Validate quantity

// --- Image Upload Logic ---
$image_url = 'default_item.png';
if (isset($image_file) && $image_file['error'] == 0) {
    $target_dir = UPLOAD_PATH;
    $file_ext = strtolower(pathinfo($image_file['name'], PATHINFO_EXTENSION));
    $new_filename = 'item_' . $user_id . '_' . time() . '.' . $file_ext;
    $target_file = $target_dir . $new_filename;
    
    $allowed_exts = ['jpg', 'jpeg', 'png', 'gif'];
    if (!in_array($file_ext, $allowed_exts)) $errors[] = "Invalid image file type.";
    if ($image_file['size'] > 5000000) $errors[] = "Image file is too large (max 5MB).";
    
    if (empty($errors)) {
        if (move_uploaded_file($image_file['tmp_name'], $target_file)) {
            $image_url = $new_filename;
        } else {
            $errors[] = "Failed to upload image.";
        }
    }
}

// --- Insert into Database ---
if (empty($errors)) {
    // Added quantity
    $sql = "INSERT INTO items (user_id, category_id, item_name, description, price, quantity, item_condition, image_url)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    // Added "i" for quantity and $quantity
    $stmt->bind_param("iisssiss", $user_id, $category_id, $item_name, $description, $price, $quantity, $item_condition, $image_url);
    
    if ($stmt->execute()) {
        $new_item_id = $stmt->insert_id;
        echo json_encode(['status' => 'success', 'message' => 'Item posted!', 'item_id' => $new_item_id]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $stmt->error]);
    }
    $stmt->close();
} else {
    // Send back validation errors
    echo json_encode(['status' => 'error', 'message' => 'Validation failed', 'errors' => $errors]);
}

$conn->close();
exit();
?>