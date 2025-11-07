<?php
$page_title = "My Purchases";
include_once(__DIR__ . '/../includes/session_check.php'); // Protect this page
include_once(__DIR__ . '/../includes/header.php');

$buyer_id = $_SESSION['user_id'];
$highlight_id = isset($_GET['highlight']) ? (int)$_GET['highlight'] : 0;

// Fetch user's purchases
// ** ADDED t.transaction_status **
$sql = "
    SELECT 
        t.transaction_id, t.purchase_price, t.created_at, t.quantity_purchased, t.transaction_status,
        i.item_id, i.item_name, i.image_url,
        s.user_id AS seller_id, s.first_name AS seller_first_name, s.last_name AS seller_last_name, s.email AS seller_email
    FROM transactions t
    JOIN items i ON t.item_id = i.item_id
    JOIN users s ON t.seller_id = s.user_id
    WHERE t.buyer_id = ?
    ORDER BY t.created_at DESC
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $buyer_id);
$stmt->execute();
$purchases_result = $stmt->get_result();
?>

<div class="container">
    <h1>My Purchase History</h1>
    <?php showMessage('message_success'); ?>

    <?php if ($purchases_result->num_rows > 0): ?>
        <!-- UPDATED: Replaced inline style with class -->
        <div class="table-responsive-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Seller</th>
                        <th>Total Price Paid</th>
                        <th>Quantity</th>
                        <th>Date Purchased</th>
                        <th>Order Status</th> <!-- ** NEW COLUMN ** -->
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($purchase = $purchases_result->fetch_assoc()): ?>
                        <tr class="<?php echo ($purchase['transaction_id'] == $highlight_id) ? 'highlight-row' : ''; ?>">
                            <td>
                                <img src="<?php echo UPLOAD_URL . escape($purchase['image_url']); ?>" alt="<?php echo escape($purchase['item_name']); ?>" class="table-thumb">
                                <a href="product.php?id=<?php echo $purchase['item_id']; ?>">
                                    <strong><?php echo escape($purchase['item_name']); ?></strong>
                                </a>
                            </td>
                            <td>
                                <?php echo escape($purchase['seller_first_name'] . ' ' . $purchase['seller_last_name']); ?>
                            </td>
                            <td><?php echo formatPrice($purchase['purchase_price']); ?></td>
                            <td><strong><?php echo escape($purchase['quantity_purchased']); ?></strong></td>
                            <td><?php echo date('F j, Y, g:i a', strtotime($purchase['created_at'])); ?></td>
                            <td>
                                <!-- ** NEW STATUS DISPLAY ** -->
                                <span class="status-<?php echo escape($purchase['transaction_status']); ?>">
                                    <?php echo ucfirst(escape($purchase['transaction_status'])); ?>
                                </span>
                            </td>
                            <td>
                                <a href="<?php echo BASE_URL; ?>/messages/thread.php?with=<?php echo $purchase['seller_id']; ?>&item=<?php echo $purchase['item_id']; ?>" class="btn btn-secondary btn-sm">
                                    Contact Seller
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p>You have not made any purchases yet.</p>
        <a href="browse.php" class="btn btn-primary">Start Shopping</a>
    <?php endif; ?>
</div>

<?php
$stmt->close();
include_once(__DIR__ . '/../includes/footer.php');
?>