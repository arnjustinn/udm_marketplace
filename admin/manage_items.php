<?php
$page_title = "Manage Items";
include_once(__DIR__ . '/../includes/auth_middleware.php'); // Admin check
include_once(__DIR__ . '/includes/header.php'); // Admin header

// --- Fetch Items ---
// ADDED i.quantity
$sql = "
    SELECT 
        i.item_id, i.item_name, i.price, i.item_status, i.quantity,
        u.first_name, u.last_name,
        c.category_name
    FROM items i
    JOIN users u ON i.user_id = u.user_id
    LEFT JOIN categories c ON i.category_id = c.category_id
";
$params = [];
$types = "";

// Filter by status
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';
if (!empty($filter_status)) {
    $sql .= " WHERE i.item_status = ?";
    $params[] = $filter_status;
    $types .= "s";
} else {
    // Default: don't show deleted
    $sql .= " WHERE i.item_status != 'deleted'";
}

$sql .= " ORDER BY i.created_at DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$items_result = $stmt->get_result();
?>

<h1>Manage Items</h1>

<!-- Filter Controls (Updated status names) -->
<div class="filter-bar">
    <a href="manage_items.php" class="btn <?php echo empty($filter_status) ? 'btn-primary' : 'btn-secondary'; ?>">All Items</a>
    <a href="manage_items.php?status=available" class="btn <?php echo ($filter_status == 'available') ? 'btn-primary' : 'btn-secondary'; ?>">Available</a>
    <a href="manage_items.php?status=out_of_stock" class="btn <?php echo ($filter_status == 'out_of_stock') ? 'btn-primary' : 'btn-secondary'; ?>">Out of Stock</a>
    <a href="manage_items.php?status=pending" class="btn <?php echo ($filter_status == 'pending') ? 'btn-primary' : 'btn-secondary'; ?>">Pending</a>
    <a href="manage_items.php?status=deleted" class="btn <?php echo ($filter_status == 'deleted') ? 'btn-primary' : 'btn-secondary'; ?>">Deleted</a>
</div>

<!-- REMOVED: Redundant wrapper div. The .data-table class in admin_style.css already handles overflow. -->
<table class="data-table">
    <thead>
        <tr>
            <th>Item ID</th>
            <th>Item Name</th>
            <th>Seller</th>
            <th>Category</th>
            <th>Price</th>
            <th>Quantity</th> <!-- NEW COLUMN -->
            <th>Status</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($items_result->num_rows > 0): ?>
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
                <td><?php echo $item['item_id']; ?></td>
                <td>
                    <a href="<?php echo BASE_URL; ?>/marketplace/product.php?id=<?php echo $item['item_id']; ?>" target="_blank">
                        <?php echo escape($item['item_name']); ?>
                    </a>
                </td>
                <td><?php echo escape($item['first_name'] . ' ' . $item['last_name']); ?></td>
                <td><?php echo escape($item['category_name']); ?></td>
                <td><?php echo formatPrice($item['price']); ?></td>
                <td><strong><?php echo escape($item['quantity']); ?></strong></td> <!-- NEW COLUMN -->
                <td>
                    <span class="status-<?php echo $status_class; ?>">
                        <?php echo $status_text; ?>
                    </span>
                </td>
                <td>
                    <a href="<?php echo BASE_URL; ?>/marketplace/edit_item.php?id=<?php echo $item['item_id']; ?>" class="btn btn-secondary btn-sm" style="margin-bottom: 5px;">Edit</a>
                    <a href="#" class="btn btn-danger btn-sm">Delete</a>
                </td>
            </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="8">No items found.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

<?php
$stmt->close();
include_once(__DIR__ . '/includes/footer.php'); // Admin footer
?>