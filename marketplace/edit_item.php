<?php
$page_title = "Edit Item";
include_once(__DIR__ . '/../includes/session_check.php'); // Protect this page
include_once(__DIR__ . '/../includes/header.php');

$user_id = $_SESSION['user_id'];
$item_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$errors = [];

// --- Fetch Item Data ---
if ($item_id <= 0) {
    $_SESSION['message_error'] = "Invalid item ID.";
    redirect('user/my_items.php');
}

$sql_fetch = "SELECT * FROM items WHERE item_id = ? AND user_id = ?";
$stmt_fetch = $conn->prepare($sql_fetch);
$stmt_fetch->bind_param("ii", $item_id, $user_id);
$stmt_fetch->execute();
$item_result = $stmt_fetch->get_result();

if ($item_result->num_rows == 0) {
    // Item not found or doesn't belong to user
    $_SESSION['message_error'] = "Item not found or you do not have permission to edit it.";
    redirect('user/my_items.php');
}

$item = $item_result->fetch_assoc();
$stmt_fetch->close();

// --- Handle Form Submission ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get form data
    $item_name = trim($_POST['item_name']);
    $description = trim($_POST['description']);
    $price = trim($_POST['price']);
    $quantity = (int)trim($_POST['quantity']); // Get quantity
    $category_id = $_POST['category_id'];
    $item_condition = $_POST['item_condition'];
    $item_status = $_POST['item_status'];
    $image_file = $_FILES['item_image'];

    // --- Validation ---
    if (empty($item_name)) $errors[] = "Item name is required.";
    if (empty($description)) $errors[] = "Description is required.";
    if (empty($price) || !is_numeric($price) || $price < 0) $errors[] = "Price must be a valid number (0 or more).";
    if ($quantity < 0) $errors[] = "Quantity cannot be negative. Set to 0 to mark as out of stock.";
    if (empty($category_id)) $errors[] = "Please select a category.";
    if (empty($item_condition)) $errors[] = "Please select the item's condition.";
    if (empty($item_status)) $errors[] = "Please select a status.";

    // If quantity is 0, force status to 'out_of_stock'
    if ($quantity == 0) {
        $item_status = 'out_of_stock';
    }
    // If quantity > 0 but status was 'out_of_stock', set to 'available'
    if ($quantity > 0 && $item_status == 'out_of_stock') {
        $item_status = 'available';
    }

    // --- ** FIXED IMAGE UPDATE LOGIC ** ---
    $image_url = $item['image_url']; // Keep old image by default
    $new_image_uploaded = false;

    if (isset($image_file) && $image_file['error'] == 0) {
        $target_dir = UPLOAD_PATH;
        $file_ext = strtolower(pathinfo($image_file['name'], PATHINFO_EXTENSION));
        $new_filename = 'item_' . $user_id . '_' . time() . '.' . $file_ext;
        $target_file = $target_dir . $new_filename;
        
        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif'];
        if (!in_array($file_ext, $allowed_exts)) {
            $errors[] = "Invalid image file type. Only JPG, JPEG, PNG, and GIF are allowed.";
        }
        if ($image_file['size'] > 5000000) {
            $errors[] = "Image file is too large. Maximum 5MB allowed.";
        }
        
        if (empty($errors)) {
            if (move_uploaded_file($image_file['tmp_name'], $target_file)) {
                $image_url = $new_filename; // Set new image
                $new_image_uploaded = true;
            } else {
                $errors[] = "Failed to upload new image.";
            }
        }
    }
    // --- ** END OF IMAGE LOGIC ** ---
    
    // --- Update Database ---
    if (empty($errors)) {
        // Added 'quantity = ?' and 'image_url = ?'
        $sql_update = "
            UPDATE items 
            SET item_name = ?, description = ?, price = ?, quantity = ?, category_id = ?, 
                item_condition = ?, item_status = ?, image_url = ?
            WHERE item_id = ? AND user_id = ?
        ";
        $stmt_update = $conn->prepare($sql_update);
        // Updated bind_param string and variables
        $stmt_update->bind_param("ssdiisssii", 
            $item_name, $description, $price, $quantity, $category_id, 
            $item_condition, $item_status, $image_url, $item_id, $user_id);
        
        if ($stmt_update->execute()) {
            // --- Delete Old Image (if new one was uploaded) ---
            if ($new_image_uploaded && $item['image_url'] != 'default_item.png' && $item['image_url'] != $image_url) {
                // Use @ to suppress errors if file doesn't exist
                @unlink(UPLOAD_PATH . $item['image_url']);
            }

            $_SESSION['message_success'] = "Item updated successfully!";
            redirect('marketplace/product.php?id=' . $item_id);
        } else {
            $errors[] = "Failed to update item. Please try again. " . $stmt_update->error;
        }
        $stmt_update->close();
    }
    
    // On error, a new $item array is created from POST data to repopulate form
    $item['item_name'] = $item_name;
    $item['description'] = $description;
    $item['price'] = $price;
    $item['quantity'] = $quantity; // Repopulate quantity
    $item['category_id'] = $category_id;
    $item['item_condition'] = $item_condition;
    $item['item_status'] = $item_status;
}

// Fetch categories for the dropdown
$categories_result = $conn->query("SELECT * FROM categories ORDER BY category_name");
?>

<div class="container">
    <h1>Edit Item: <?php echo escape($item['item_name']); ?></h1>

    <?php 
    if (!empty($errors)) {
        echo "<div class='message message-error'>";
        foreach ($errors as $error) {
            echo "<p>" . escape($error) . "</p>";
        }
        echo "</div>";
    }
    ?>

    <form action="edit_item.php?id=<?php echo $item_id; ?>" method="POST" enctype="multipart/form-data" class="item-form">
        <div class="form-group">
            <label for="item_name">Item Name</label>
            <input type="text" id="item_name" name="item_name" value="<?php echo escape($item['item_name']); ?>" required>
        </div>

        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="5" required><?php echo escape($item['description']); ?></textarea>
        </div>

        <div class="form-group-row">
            <div class="form-group">
                <label for="price">Price (₱)</label>
                <input type="number" id="price" name="price" value="<?php echo escape($item['price']); ?>" step="0.01" min="0" required>
            </div>
            
            <!-- ADDED QUANTITY FIELD -->
            <div class="form-group">
                <label for="quantity">Quantity</label>
                <input type="number" id="quantity" name="quantity" value="<?php echo escape($item['quantity']); ?>" step="1" min="0" required>
            </div>
            
            <div class="form-group">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id" required>
                    <option value="">-- Select Category --</option>
                    <?php 
                    mysqli_data_seek($categories_result, 0); // Reset result pointer
                    while($cat = $categories_result->fetch_assoc()): 
                    ?>
                        <option value="<?php echo $cat['category_id']; ?>" data-name="<?php echo escape($cat['category_name']); ?>" <?php echo ($item['category_id'] == $cat['category_id']) ? 'selected' : ''; ?>>
                            <?php echo escape($cat['category_name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>

        <div class="form-group-row">
            <div class="form-group">
                <label for="item_condition">Condition</label>
                <select id="item_condition" name="item_condition" required>
                    <option value="new" <?php echo ($item['item_condition'] == 'new') ? 'selected' : ''; ?>>New</option>
                    <option value="used_like_new" <?php echo ($item['item_condition'] == 'used_like_new') ? 'selected' : ''; ?>>Used (Like New)</option>
                    <option value="used_good" <?php echo ($item['item_condition'] == 'used_good') ? 'selected' : ''; ?>>Used (Good)</option>
                    <option value="used_fair" <?php echo ($item['item_condition'] == 'used_fair') ? 'selected' : ''; ?>>Used (Fair)</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="item_status">Status</label>
                <select id="item_status" name="item_status" required>
                    <option value="available" <?php echo ($item['item_status'] == 'available') ? 'selected' : ''; ?>>Available</option>
                    <option value="out_of_stock" <?php echo ($item['item_status'] == 'out_of_stock') ? 'selected' : ''; ?>>Out of Stock</option>
                    <option value="pending" <?php echo ($item['item_status'] == 'pending') ? 'selected' : ''; ?>>Pending</option>
                    <!-- 'sold' is now 'out_of_stock' -->
                </select>
            </div>
        </div>

        <div class="form-group">
            <label>Current Image</label>
            <img src="<?php echo UPLOAD_URL . escape($item['image_url']); ?>" alt="Current Image" class="table-thumb" style="width: 150px; height: 150px; object-fit: cover;">
            <br>
            <label for="item_image" style="margin-top: 1rem;">Update Image</label>
            <input type="file" id="item_image" name="item_image" accept="image/*">
            <small>Optional: Only choose a new file if you want to replace the current image.</small>
        </div>

        <div class="form-group">
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="<?php echo BASE_URL; ?>/user/my_items.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<!-- Simple JS to handle "Services" category -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const categorySelect = document.getElementById('category_id');
    const quantityInput = document.getElementById('quantity');

    function checkCategory() {
        const selectedOption = categorySelect.options[categorySelect.selectedIndex];
        const categoryName = selectedOption.getAttribute('data-name');
        
        if (categoryName === 'Services') {
            quantityInput.value = 99999;
            quantityInput.readOnly = true;
        } else {
            // Only reset if it was 99999, otherwise keep the user's value
            if (quantityInput.value == 99999) { 
                quantityInput.value = <?php echo ($item['quantity'] == 99999) ? 1 : $item['quantity']; ?>; 
            }
            quantityInput.readOnly = false;
        }
    }

    categorySelect.addEventListener('change', checkCategory);
    
    // Run on page load as well
    checkCategory();
});
</script>

<?php
include_once(__DIR__ . '/../includes/footer.php');
?>