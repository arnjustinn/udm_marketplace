<?php
$page_title = "My Sales";
include_once(__DIR__ . '/../includes/session_check.php'); // Protect this page
include_once(__DIR__ . '/../includes/header.php');

$seller_id = $_SESSION['user_id'];
$highlight_id = isset($_GET['highlight']) ? (int)$_GET['highlight'] : 0;

// Fetch user's sales, ** PENDING orders first **
$sql = "
    SELECT 
        t.transaction_id, t.purchase_price, t.created_at, t.quantity_purchased, t.transaction_status,
        i.item_id, i.item_name, i.image_url,
        b.user_id AS buyer_id, b.first_name AS buyer_first_name, b.last_name AS buyer_last_name, b.email AS buyer_email
    FROM transactions t
    JOIN items i ON t.item_id = i.item_id
    JOIN users b ON t.buyer_id = b.user_id
    WHERE t.seller_id = ?
    ORDER BY 
        CASE t.transaction_status WHEN 'pending' THEN 1 ELSE 2 END, 
        t.created_at DESC
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $seller_id);
$stmt->execute();
$sales_result = $stmt->get_result();
?>

<div class="container">
    <h1>My Sales Management</h1>
    <?php showMessage('message_success'); ?>
    <?php showMessage('message_error'); ?>

    <?php if ($sales_result->num_rows > 0): ?>
        <!-- UPDATED: Replaced inline style with class -->
        <div class="table-responsive-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Order Status</th>
                        <th>Item</th>
                        <th>Buyer</th>
                        <th>Total Price</th>
                        <th>Quantity</th>
                        <th>Date Ordered</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($sale = $sales_result->fetch_assoc()): ?>
                        <?php 
                        $is_pending = ($sale['transaction_status'] == 'pending');
                        $row_class = $is_pending ? 'pending-order-row' : '';
                        if ($sale['transaction_id'] == $highlight_id) $row_class .= ' highlight-row';
                        ?>
                        <tr class="<?php echo $row_class; ?>">
                            <td>
                                <span class="status-<?php echo escape($sale['transaction_status']); ?>">
                                    <?php echo ucfirst(escape($sale['transaction_status'])); ?>
                                </span>
                            </td>
                            <td>
                                <img src="<?php echo UPLOAD_URL . escape($sale['image_url']); ?>" alt="<?php echo escape($sale['item_name']); ?>" class="table-thumb">
                                <a href="<?php echo BASE_URL; ?>/marketplace/product.php?id=<?php echo $sale['item_id']; ?>">
                                    <strong><?php echo escape($sale['item_name']); ?></strong>
                                </a>
                            </td>
                            <td>
                                <?php echo escape($sale['buyer_first_name'] . ' ' . $sale['buyer_last_name']); ?>
                                <br>
                                <small>(<?php echo escape($sale['buyer_email']); ?>)</small>
                            </td>
                            <td><?php echo formatPrice($sale['purchase_price']); ?></td>
                            <td><strong><?php echo escape($sale['quantity_purchased']); ?></strong></td>
                            <td><?php echo date('F j, Y, g:i a', strtotime($sale['created_at'])); ?></td>
                            <td>
                                <?php if ($is_pending): ?>
                                    <!-- **** UPDATED: Removed onclick, added data-confirm-message **** -->
                                    <a href="manage_order.php?action=confirm&id=<?php echo $sale['transaction_id']; ?>" class="btn btn-primary btn-sm" style="margin-bottom: 5px;" data-confirm-message="Confirm this sale? Stock will be permanently deducted.">Confirm Sale</a>
                                    <a href="manage_order.php?action=void&id=<?php echo $sale['transaction_id']; ?>" class="btn btn-danger btn-sm" data-confirm-message="Void this sale? Reserved stock will be returned.">Void Sale</a>
                                <?php else: ?>
                                    <a href="<?php echo BASE_URL; ?>/messages/thread.php?with=<?php echo $sale['buyer_id']; ?>&item=<?php echo $sale['item_id']; ?>" class="btn btn-secondary btn-sm">
                                        Contact Buyer
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p>You have not sold any items yet.</p>
    <?php endif; ?>
</div>

<?php
$stmt->close();
include_once(__DIR__ . '/../includes/footer.php');
?>