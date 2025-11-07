<?php
$page_title = "View Transaction";
include_once(__DIR__ . '/../includes/auth_middleware.php'); // Admin check
include_once(__DIR__ . '/includes/header.php'); // Admin header

$transaction_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($transaction_id <= 0) {
    $_SESSION['message_error'] = "Invalid transaction ID.";
    redirect('admin/manage_transactions.php');
}

// Fetch transaction details
$sql = "
    SELECT 
        t.*, 
        i.item_name, i.image_url, i.item_id,
        b.first_name AS buyer_first, b.last_name AS buyer_last, b.email AS buyer_email,
        s.first_name AS seller_first, s.last_name AS seller_last, s.email AS seller_email
    FROM transactions t
    LEFT JOIN items i ON t.item_id = i.item_id
    LEFT JOIN users b ON t.buyer_id = b.user_id
    LEFT JOIN users s ON t.seller_id = s.user_id
    WHERE t.transaction_id = ?
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $transaction_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    $_SESSION['message_error'] = "Transaction not found.";
    redirect('admin/manage_transactions.php');
}

$txn = $result->fetch_assoc();
$stmt->close();

$page_title = "Transaction #" . $txn['transaction_id'];
?>

<div class="container">
    <h1>Transaction #<?php echo $txn['transaction_id']; ?></h1>
    <a href="manage_transactions.php" class="btn btn-secondary" style="margin-bottom: 1.5rem;">&larr; Back to Transactions</a>

    <div class="profile-grid">
        <!-- Transaction Summary -->
        <section class="profile-section">
            <h2>Transaction Summary</h2>
            <table class="data-table">
                <tbody>
                    <tr>
                        <td><strong>Transaction ID:</strong></td>
                        <td><?php echo $txn['transaction_id']; ?></td>
                    </tr>
                    <tr>
                        <td><strong>Date:</strong></td>
                        <td><?php echo date('F j, Y, g:i a', strtotime($txn['created_at'])); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Status:</strong></td>
                        <td>
                            <span class="status-<?php echo ($txn['transaction_status'] == 'completed') ? 'available' : escape($txn['transaction_status']); ?>">
                                <?php echo ucfirst(escape($txn['transaction_status'])); ?>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <td><strong>Item:</strong></td>
                        <td>
                            <a href="<?php echo BASE_URL; ?>/marketplace/product.php?id=<?php echo $txn['item_id']; ?>" target="_blank">
                                <img src="<?php echo UPLOAD_URL . escape($txn['image_url']); ?>" alt="<?php echo escape($txn['item_name']); ?>" class="table-thumb">
                                <?php echo escape($txn['item_name']); ?>
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td><strong>Quantity:</strong></td>
                        <td><?php echo escape($txn['quantity_purchased']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Total Price Paid:</strong></td>
                        <td><strong><?php echo formatPrice($txn['purchase_price']); ?></strong></td>
                    </tr>
                </tbody>
            </table>
        </section>

        <!-- Parties Involved -->
        <section class="profile-section">
            <h2>Parties Involved</h2>
            
            <h3>Buyer Details</h3>
            <table class="data-table" style="margin-bottom: 1.5rem;">
                <tbody>
                    <tr>
                        <td><strong>Name:</strong></td>
                        <td><?php echo escape($txn['buyer_first'] . ' ' . $txn['buyer_last']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Email:</strong></td>
                        <td><?php echo escape($txn['buyer_email']); ?></td>
                    </tr>
                </tbody>
            </table>
            
            <h3>Seller Details</h3>
            <table class="data-table">
                <tbody>
                    <tr>
                        <td><strong>Name:</strong></td>
                        <td><?php echo escape($txn['seller_first'] . ' ' . $txn['seller_last']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Email:</strong></td>
                        <td><?php echo escape($txn['seller_email']); ?></td>
                    </tr>
                </tbody>
            </table>

        </section>
    </div>
</div>

<?php
include_once(__DIR__ . '/includes/footer.php');
?>