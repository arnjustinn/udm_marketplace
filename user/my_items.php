<?php
$page_title = "My Items";
include_once(__DIR__ . '/../includes/session_check.php'); // Protect this page
include_once(__DIR__ . '/../includes/header.php');

$user_id = $_SESSION['user_id'];

// Handle item deletion
if (isset($_POST['delete_item_id'])) {
    $item_id_to_delete = $_POST['delete_item_id'];
    
    // Verify item belongs to user before "deleting" (marking as deleted)
    $sql_delete = "UPDATE items SET item_status = 'deleted' WHERE item_id = ? AND user_id = ?";
    $stmt_delete = $conn->prepare($sql_delete);
    $stmt_delete->bind_param("ii", $item_id_to_delete, $user_id);
    
    if ($stmt_delete->execute() && $stmt_delete->affected_rows > 0) {
        $_SESSION['message_success'] = "Item moved to trash.";
    } else {
        $_SESSION['message_error'] = "Could not delete item or item not found.";
    }
    $stmt_delete->close();
    redirect('user/my_items.php');
}


// Fetch all user's items (except deleted)
// ADDED 'quantity' to the selection
$items_sql = "SELECT item_id, item_name, price, quantity, item_status, item_condition, created_at, image_url FROM items WHERE user_id = ? AND item_status != 'deleted' ORDER BY created_at DESC";
$stmt = $conn->prepare($items_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$items_result = $stmt->get_result();
?>

<div class="container">
    <h1>My Posted Items</h1>
    <?php showMessage('message_success'); ?>
    <?php showMessage('message_error'); ?>
    
    <a href="<?php echo BASE_URL; ?>/marketplace/add_item.php" class="btn btn-primary" style="margin-bottom: 1.5rem;">Post a New Item</a>

    <?php if ($items_result->num_rows > 0): ?>
        <!-- UPDATED: Replaced inline style with class -->
        <div class="table-responsive-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Price</th>
                        <th>Quantity</th> <!-- NEW COLUMN -->
                        <th>Status</th>
                        <th>Condition</th>
                        <th>Posted</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($item = $items_result->fetch_assoc()): ?>
                    <?php
                        // Determine item status text
                        $status_text = ucfirst(escape($item['item_status']));
                        $status_class = escape($item['item_status']);
                        if ($item['item_status'] == 'available' && $item['quantity'] <= 0) {
                            $status_text = 'Out of Stock';
                            $status_class = 'out_of_stock';
                        }
                    ?>
                    <tr>
                        <td>
                            <img src="<?php echo UPLOAD_URL . escape($item['image_url']); ?>" alt="<?php echo escape($item['item_name']); ?>" class="table-thumb">
                            <a href="<?php echo BASE_URL; ?>/marketplace/product.php?id=<?php echo $item['item_id']; ?>">
                                <strong><?php echo escape($item['item_name']); ?></strong>
                            </a>
                        </td>
                        <td><?php echo formatPrice($item['price']); ?></td>
                        <td><strong><?php echo escape($item['quantity']); ?></strong></td> <!-- NEW COLUMN -->
                        <td><span class="status-<?php echo $status_class; ?>"><?php echo $status_text; ?></span></td>
                        <td><?php echo escape(ucwords(str_replace('_', ' ', $item['item_condition']))); ?></td>
                        <td><?php echo date('M j, Y', strtotime($item['created_at'])); ?></td>
                        <td>
                            <a href="<?php echo BASE_URL; ?>/marketplace/edit_item.php?id=<?php echo $item['item_id']; ?>" class="btn btn-secondary btn-sm" style="margin-bottom: 5px;">Edit</a>
                            
                            <!-- Delete Form -->
                            <!-- **** UPDATED: Removed onsubmit, added data-confirm-message **** -->
                            <form action="my_items.php" method="POST" style="display: inline;" data-confirm-message="Are you sure you want to delete this item? This cannot be undone.">
                                <input type="hidden" name="delete_item_id" value="<?php echo $item['item_id']; ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p>You have not posted any items for sale yet.</p>
    <?php endif; ?>
</div>

<?php
$stmt->close();
include_once(__DIR__ . '/../includes/footer.php');
?>