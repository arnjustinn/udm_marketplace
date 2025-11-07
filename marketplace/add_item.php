<?php
$page_title = "Post a New Item";
include_once(__DIR__ . '/../includes/session_check.php'); // Protect this page
include_once(__DIR__ . '/../includes/header.php');

$item_name = "";
$description = "";
$price = "";
$quantity = 1; // Default quantity
$category_id = "";
$item_condition = "";
$errors = [];

// Fetch categories for the dropdown
$categories_result = $conn->query("SELECT * FROM categories ORDER BY category_name");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get form data
    $item_name = trim($_POST['item_name']);
    $description = trim($_POST['description']);
    $price = trim($_POST['price']);
    $quantity = (int)trim($_POST['quantity']); // Get quantity
    $category_id = $_POST['category_id'];
    $item_condition = $_POST['item_condition'];
    $user_id = $_SESSION['user_id'];
    $image_file = $_FILES['item_image'];

    // --- Validation ---
    if (empty($item_name)) $errors[] = "Item name is required.";
    if (empty($description)) $errors[] = "Description is required.";
    if (empty($price) || !is_numeric($price) || $price < 0) $errors[] = "Price must be a valid number (0 or more).";
    if ($quantity <= 0) $errors[] = "Quantity must be at least 1."; // Validate quantity
    if (empty($category_id)) $errors[] = "Please select a category.";
    if (empty($item_condition)) $errors[] = "Please select the item's condition.";

    // --- Image Upload Logic ---
    $image_url = 'default_item.png'; // Default image
    if (isset($image_file) && $image_file['error'] == 0) {
        $target_dir = UPLOAD_PATH;
        $file_ext = strtolower(pathinfo($image_file['name'], PATHINFO_EXTENSION));
        $new_filename = 'item_' . $user_id . '_' . time() . '.' . $file_ext;
        $target_file = $target_dir . $new_filename;
        
        // Check file type
        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif'];
        if (!in_array($file_ext, $allowed_exts)) {
            $errors[] = "Invalid image file type. Only JPG, JPEG, PNG, and GIF are allowed.";
        }
        
        // Check file size (e.g., 5MB max)
        if ($image_file['size'] > 5000000) {
            $errors[] = "Image file is too large. Maximum 5MB allowed.";
        }
        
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
        // Added 'quantity' to the query
        $sql = "INSERT INTO items (user_id, category_id, item_name, description, price, quantity, item_condition, image_url)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        // Added "i" for quantity and $quantity variable
        $stmt->bind_param("iisssiss", $user_id, $category_id, $item_name, $description, $price, $quantity, $item_condition, $image_url);
        
        if ($stmt->execute()) {
            $new_item_id = $stmt->insert_id;
            $_SESSION['message_success'] = "Item posted successfully!";
            redirect('marketplace/product.php?id=' . $new_item_id);
        } else {
            $errors[] = "Failed to post item. Please try again. " . $stmt->error;
        }
        $stmt->close();
    }
}
?>

<div class="container">
    <h1>Post a New Item</h1>
    <p>Fill out the details below to sell your item.</p>

    <?php 
    if (!empty($errors)) {
        echo "<div class='message message-error'>";
        foreach ($errors as $error) {
            echo "<p>" . escape($error) . "</p>";
        }
        echo "</div>";
    }
    ?>

    <form action="add_item.php" method="POST" enctype="multipart/form-data" class="item-form">
        <div class="form-group">
            <label for="item_name">Item Name</label>
            <input type="text" id="item_name" name="item_name" value="<?php echo escape($item_name); ?>" required>
        </div>

        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="5" required><?php echo escape($description); ?></textarea>
        </div>

        <div class="form-group-row">
            <div class="form-group">
                <label for="price">Price (₱)</label>
                <input type="number" id="price" name="price" value="<?php echo escape($price); ?>" step="0.01" min="0" required>
            </div>
            
            <!-- NEW QUANTITY FIELD -->
            <div class="form-group">
                <label for="quantity">Quantity</label>
                <input type="number" id="quantity" name="quantity" value="<?php echo escape($quantity); ?>" step="1" min="1" required>
            </div>
            
            <div class="form-group">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id" required>
                    <option value="">-- Select Category --</option>
                    <?php while($cat = $categories_result->fetch_assoc()): ?>
                        <option value="<?php echo $cat['category_id']; ?>" data-name="<?php echo escape($cat['category_name']); ?>" <?php echo ($category_id == $cat['category_id']) ? 'selected' : ''; ?>>
                            <?php echo escape($cat['category_name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="item_condition">Condition</label>
            <select id="item_condition" name="item_condition" required>
                <option value="">-- Select Condition --</option>
                <option value="new" <?php echo ($item_condition == 'new') ? 'selected' : ''; ?>>New</option>
                <option value="used_like_new" <?php echo ($item_condition == 'used_like_new') ? 'selected' : ''; ?>>Used (Like New)</option>
                <option value="used_good" <?php echo ($item_condition == 'used_good') ? 'selected' : ''; ?>>Used (Good)</option>
                <option value="used_fair" <?php echo ($item_condition == 'used_fair') ? 'selected' : ''; ?>>Used (Fair)</option>
            </select>
        </div>

        <div class="form-group">
            <label for="item_image">Item Image</label>
            <input type="file" id="item_image" name="item_image" accept="image/*">
            <small>Optional, but highly recommended. Max 5MB.</small>
        </div>

        <div class="form-group">
            <button type="submit" class="btn btn-primary">Post Item</button>
        </div>
    </form>
</div>

<!-- Simple JS to handle "Services" category -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const categorySelect = document.getElementById('category_id');
    const quantityInput = document.getElementById('quantity');

    categorySelect.addEventListener('change', function() {
        // Get the selected category name
        const selectedOption = this.options[this.selectedIndex];
        const categoryName = selectedOption.getAttribute('data-name');
        
        if (categoryName === 'Services') {
            quantityInput.value = 99999;
            quantityInput.readOnly = true;
        } else {
            if (quantityInput.value == 99999) {
                quantityInput.value = 1; // Reset to 1 if coming from services
            }
            quantityInput.readOnly = false;
        }
    });
});
</script>

<?php
include_once(__DIR__ . '/../includes/footer.php');
?>