<?php
$page_title = "Manage Transactions";
include_once(__DIR__ . '/../includes/auth_middleware.php'); // Admin check
include_once(__DIR__ . '/includes/header.php'); // Admin header

// --- Fetch Transactions ---
// ADDED t.quantity_purchased
$sql = "
    SELECT 
        t.transaction_id, t.purchase_price, t.transaction_status, t.created_at, t.quantity_purchased,
        i.item_name,
        b.first_name AS buyer_first, b.last_name AS buyer_last,
        s.first_name AS seller_first, s.last_name AS seller_last
    FROM transactions t
    JOIN items i ON t.item_id = i.item_id
    JOIN users b ON t.buyer_id = b.user_id
    JOIN users s ON t.seller_id = s.user_id
    ORDER BY t.created_at DESC
";
$transactions_result = $conn->query($sql);
?>

<h1>Manage Transactions</h1>

<!-- REMOVED: Redundant wrapper div. The .data-table class in admin_style.css already handles overflow. -->
<table class="data-table">
    <thead>
        <tr>
            <th>Txn ID</th>
            <th>Date</th>
            <th>Item</th>
            <th>Buyer</th>
            <th>Seller</th>
            <th>Total Price</th>
            <th>Quantity</th> <!-- NEW COLUMN -->
            <th>Status</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($transactions_result->num_rows > 0): ?>
            <?php while($txn = $transactions_result->fetch_assoc()): ?>
            <tr>
                <td><?php echo $txn['transaction_id']; ?></td>
                <td><?php echo date('M j, Y g:i a', strtotime($txn['created_at'])); ?></td>
                <td><?php echo escape($txn['item_name']); ?></td>
                <td><?php echo escape($txn['buyer_first'] . ' ' . $txn['buyer_last']); ?></td>
                <td><?php echo escape($txn['seller_first'] . ' ' . $txn['seller_last']); ?></td>
                <td><?php echo formatPrice($txn['purchase_price']); ?></td>
                <td><strong><?php echo escape($txn['quantity_purchased']); ?></strong></td> <!-- NEW COLUMN -->
                <td>
                    <span class="status-<?php echo ($txn['transaction_status'] == 'completed') ? 'available' : escape($txn['transaction_status']); ?>">
                        <?php echo ucfirst(escape($txn['transaction_status'])); ?>
                    </span>
                </td>
                <td>
                    <!-- ** UPDATED: Link is now functional ** -->
                    <a href="view_transaction.php?id=<?php echo $txn['transaction_id']; ?>" class="btn btn-secondary btn-sm">View Details</a>
                </td>
            </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="9">No transactions found.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

<?php
include_once(__DIR__ . '/includes/footer.php'); // Admin footer
?>