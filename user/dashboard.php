<?php
$page_title = "User Dashboard";
include_once(__DIR__ . '/../includes/session_check.php'); // Protect this page
include_once(__DIR__ . '/../includes/header.php');

$user_id = $_SESSION['user_id'];

// Fetch user's items
$items_sql = "SELECT item_id, item_name, price, item_status FROM items WHERE user_id = ? AND item_status != 'deleted'";
$stmt_items = $conn->prepare($items_sql);
$stmt_items->bind_param("i", $user_id);
$stmt_items->execute();
$items_result = $stmt_items->get_result();

// Fetch user's purchases (Limit 5 for dashboard)
$purchases_sql = "
    SELECT t.transaction_id, i.item_name, t.purchase_price, t.created_at
    FROM transactions t
    JOIN items i ON t.item_id = i.item_id
    WHERE t.buyer_id = ?
    ORDER BY t.created_at DESC
    LIMIT 5
";
$stmt_purchases = $conn->prepare($purchases_sql);
$stmt_purchases->bind_param("i", $user_id);
$stmt_purchases->execute();
$purchases_result = $stmt_purchases->get_result();

// --- ** NEW: Fetch user's sales (Limit 5 for dashboard) ** ---
$sales_sql = "
    SELECT t.transaction_id, i.item_name, t.purchase_price, t.created_at
    FROM transactions t
    JOIN items i ON t.item_id = i.item_id
    WHERE t.seller_id = ?
    ORDER BY t.created_at DESC
    LIMIT 5
";
$stmt_sales = $conn->prepare($sales_sql);
$stmt_sales->bind_param("i", $user_id);
$stmt_sales->execute();
$sales_result = $stmt_sales->get_result();
// --- ** END NEW ** ---

?>

<div class="container">
    <h1>Welcome to your Dashboard, <?php echo escape($_SESSION['first_name']); ?>!</h1>
    <?php showMessage('message_success'); ?>
    <?php showMessage('message_error'); ?>

    <div class="dashboard-grid">
        <!-- Section 1: My Items for Sale -->
        <section class="dashboard-section">
            <h2>My Items for Sale</h2>
            <?php if ($items_result->num_rows > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Item Name</th>
                            <th>Price</th>
                            <!-- ** UPDATED: Combined Status and Actions ** -->
                            <th>Status / Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($item = $items_result->fetch_assoc()): ?>
                        <tr>
                            <td><a href="<?php echo BASE_URL; ?>/marketplace/product.php?id=<?php echo $item['item_id']; ?>"><?php echo escape($item['item_name']); ?></a></td>
                            <td><?php echo formatPrice($item['price']); ?></td>
                            <!-- ** UPDATED: Combined Status and Actions ** -->
                            <td>
                                <span class="status-<?php echo escape($item['item_status']); ?>" style="display: block; margin-bottom: 5px;"><?php echo ucfirst(escape($item['item_status'])); ?></span>
                                <a href="<?php echo BASE_URL; ?>/marketplace/edit_item.php?id=<?php echo $item['item_id']; ?>" class="btn btn-secondary btn-sm">Edit</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                 <!-- ** UPDATED: Changed class to btn-primary ** -->
                 <a href="<?php echo BASE_URL; ?>/user/my_items.php" class="btn btn-primary" style="margin-top: 1rem;">View All My Items</a>
            <?php else: ?>
                <p>You have not posted any items yet.</p>
            <?php endif; ?>
            <a href="<?php echo BASE_URL; ?>/marketplace/add_item.php" class="btn btn-primary" style="margin-top: 1rem;">Post a New Item</a>
        </section>

        <!-- Section 2: My Purchases -->
        <section class="dashboard-section">
            <h2>My Purchase History</h2>
            <?php if ($purchases_result->num_rows > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Item Name</th>
                            <th>Price Paid</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($purchase = $purchases_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo escape($purchase['item_name']); ?></td>
                            <td><?php echo formatPrice($purchase['purchase_price']); ?></td>
                            <td><?php echo date('F j, Y', strtotime($purchase['created_at'])); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <!-- ** UPDATED: Changed class to btn-primary ** -->
                <a href="<?php echo BASE_URL; ?>/marketplace/my_purchases.php" class="btn btn-primary" style="margin-top: 1rem;">View All Purchases</a>
            <?php else: ?>
                <p>You have not purchased any items yet.</p>
            <?php endif; ?>
        </section>

        <!-- ** NEW Section 3: My Sales ** -->
        <section class="dashboard-section">
            <h2>My Sales History</h2>
            <?php if ($sales_result->num_rows > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Item Name</th>
                            <th>Price Sold</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($sale = $sales_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo escape($sale['item_name']); ?></td>
                            <td><?php echo formatPrice($sale['purchase_price']); ?></td>
                            <td><?php echo date('F j, Y', strtotime($sale['created_at'])); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <!-- ** UPDATED: Changed class to btn-primary ** -->
                <a href="<?php echo BASE_URL; ?>/user/my_sales.php" class="btn btn-primary" style="margin-top: 1rem;">View All Sales</a>
            <?php else: ?>
                <p>You have not sold any items yet.</p>
            <?php endif; ?>
        </section>
        <!-- ** END NEW Section ** -->
    </div>
</div>

<?php
$stmt_items->close();
$stmt_purchases->close();
$stmt_sales->close(); // Close the new statement
include_once(__DIR__ . '/../includes/footer.php');
?>