<?php
$page_title = "Admin Settings";
include_once(__DIR__ . '/../includes/auth_middleware.php'); // Admin check
include_once(__DIR__ . '/includes/header.php'); // Admin header

// --- Handle Add Category ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_category'])) {
    $category_name = trim($_POST['category_name']);
    if (!empty($category_name)) {
        $stmt_add = $conn->prepare("INSERT INTO categories (category_name) VALUES (?)");
        $stmt_add->bind_param("s", $category_name);
        if ($stmt_add->execute()) {
            $_SESSION['message_success'] = "Category added successfully.";
        } else {
            $_SESSION['message_error'] = "Failed to add category (it may already exist).";
        }
        $stmt_add->close();
    } else {
        $_SESSION['message_error'] = "Category name cannot be empty.";
    }
    redirect('admin/settings.php');
}

// --- Handle Delete Category ---
if (isset($_GET['action']) && $_GET['action'] == 'delete_cat' && isset($_GET['category_id'])) {
    $category_id_to_delete = (int)$_GET['category_id'];
    $stmt_delete = $conn->prepare("DELETE FROM categories WHERE category_id = ?");
    $stmt_delete->bind_param("i", $category_id_to_delete);
    
    if ($stmt_delete->execute()) {
        $_SESSION['message_success'] = "Category deleted successfully.";
    } else {
        // This will fail if items are still using this category (due to FOREIGN KEY constraint)
        $_SESSION['message_error'] = "Failed to delete category. Make sure no items are assigned to it first.";
    }
    $stmt_delete->close();
    redirect('admin/settings.php');
}

// TODO: Add logic for updating site settings (Site Name, Maintenance Mode)
// This is more complex as it involves writing to a file or a new DB table.
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_general'])) {
    // Placeholder - no logic yet
    $_SESSION['message_error'] = "Saving general settings is not yet implemented.";
    redirect('admin/settings.php');
}

?>

<h1>System Settings</h1>
<p>Manage global settings for the marketplace.</p>

<?php 
showMessage('message_success');
showMessage('message_error'); 
?>

<div class="admin-data-grid">
    <!-- Section 1: General Settings (Still Placeholder) -->
    <section class="admin-data-section">
        <h2>General Settings</h2>
        <form action="settings.php" method="POST">
            <div class="form-group">
                <label for="site_name">Site Name</label>
                <input type="text" id="site_name" name="site_name" value="<?php echo SITE_NAME; ?>" disabled>
            </div>
            <div class="form-group">
                <label for="maintenance_mode">Maintenance Mode</label>
                <select id="maintenance_mode" name="maintenance_mode" disabled>
                    <option value="0">Off</option>
                    <option value="1">On (Site disabled)</option>
                </select>
            </div>
            <div class="form-group">
                <button type="submit" name="save_general" class="btn btn-primary" disabled>Save Settings (Soon)</button>
            </div>
        </form>
    </section>
    
    <!-- Section 2: Manage Categories (Now Functional) -->
    <section class="admin-data-section">
        <h2>Manage Categories</h2>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Category ID</th>
                    <th>Category Name</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $categories_result = $conn->query("SELECT * FROM categories ORDER BY category_name");
                if ($categories_result->num_rows > 0):
                    while($cat = $categories_result->fetch_assoc()):
                ?>
                <tr>
                    <td><?php echo $cat['category_id']; ?></td>
                    <td><?php echo escape($cat['category_name']); ?></td>
                    <td>
                        <a href="#" class="btn btn-secondary btn-sm" style="margin-bottom: 5px;">Edit</a>
                        <!-- **** UPDATED: Removed onclick, added data-confirm-message **** -->
                        <a href="settings.php?action=delete_cat&category_id=<?php echo $cat['category_id']; ?>" class="btn btn-danger btn-sm" style="margin-bottom: 5px;" data-confirm-message="Are you sure you want to delete this category?">Delete</a>
                    </td>
                </tr>
                <?php 
                    endwhile;
                else:
                ?>
                <tr>
                    <td colspan="3">No categories found.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
        
        <hr style="margin: 1.5rem 0;">
        
        <h3>Add New Category</h3>
        <form action="settings.php" method="POST">
            <div class="form-group">
                <label for="category_name">New Category Name</label>
                <input type="text" id="category_name" name="category_name" required>
            </div>
            <div class="form-group">
                <button type="submit" name="add_category" class="btn btn-primary">Add Category</button>
            </div>
        </form>
    </section>
</div>

<?php
include_once(__DIR__ . '/includes/footer.php'); // Admin footer
?>