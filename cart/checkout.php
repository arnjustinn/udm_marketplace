<?php
$page_title = "Checkout";
include_once(__DIR__ . '/../includes/session_check.php'); // Protect this page
include_once(__DIR__ . '/../includes/header.php');

$user_id = $_SESSION['user_id'];
$cart_total = 0;
$cart_items = [];
$errors = [];

// --- Get Cart ID ---
$stmt_cart = $conn->prepare("SELECT cart_id FROM cart WHERE user_id = ?");
$stmt_cart->bind_param("i", $user_id);
$stmt_cart->execute();
$cart_result = $stmt_cart->get_result();
$cart_id = 0;
if ($cart_result->num_rows > 0) {
    $cart_id = $cart_result->fetch_assoc()['cart_id'];
}
$stmt_cart->close();

// --- Fetch Cart Items ---
if ($cart_id > 0) {
    $sql = "
        SELECT 
            ci.cart_item_id, ci.quantity AS cart_quantity,
            i.item_id, i.item_name, i.price, i.quantity AS stock_quantity, i.quantity_reserved, i.user_id AS seller_id
        FROM cart_items ci
        JOIN items i ON ci.item_id = i.item_id
        WHERE ci.cart_id = ? AND i.item_status = 'available'
    ";
    $stmt_items = $conn->prepare($sql);
    $stmt_items->bind_param("i", $cart_id);
    $stmt_items->execute();
    $items_result = $stmt_items->get_result();
    while($row = $items_result->fetch_assoc()) {
        $cart_items[] = $row;
        // ** NEW STOCK CHECK: Check against *available* stock **
        $available_stock = $row['stock_quantity'] - $row['quantity_reserved'];
        if ($row['cart_quantity'] > $available_stock) {
            $errors[] = "Not enough stock for '" . escape($row['item_name']) . "'. Only " . $available_stock . " available. Please update your cart.";
        }
    }
    $stmt_items->close();
}

if (empty($cart_items) && empty($errors)) {
    $_SESSION['message_error'] = "Your cart is empty. Nothing to check out.";
    redirect('cart/view.php');
}

// --- Handle Purchase Confirmation ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['confirm_purchase']) && empty($errors)) {
    
    $conn->begin_transaction();
    try {
        $total_transactions = 0;
        
        foreach ($cart_items as $item) {
            // ** NEW STOCK CHECK: Check *available* stock **
            $available_stock = $item['stock_quantity'] - $item['quantity_reserved'];
            if ($item['cart_quantity'] > $available_stock) {
                throw new Exception("Stock for '" . escape($item['item_name']) . "' changed. Please try again.");
            }

            // 1. **RESERVE** item quantity
            $stmt_update = $conn->prepare("UPDATE items SET quantity_reserved = quantity_reserved + ? WHERE item_id = ?");
            $stmt_update->bind_param("ii", $item['cart_quantity'], $item['item_id']);
            $stmt_update->execute();
            $stmt_update->close();

            // 2. Create **PENDING** transaction log
            $purchase_price_total = $item['price'] * $item['cart_quantity'];
            $sql_insert_txn = "
                INSERT INTO transactions (item_id, buyer_id, seller_id, purchase_price, quantity_purchased, transaction_status)
                VALUES (?, ?, ?, ?, ?, 'pending')
            ";
            $stmt_txn = $conn->prepare($sql_insert_txn);
            $stmt_txn->bind_param("iiidi", $item['item_id'], $user_id, $item['seller_id'], $purchase_price_total, $item['cart_quantity']);
            $stmt_txn->execute();
            $stmt_txn->close();
            
            $total_transactions++;
        }

        // 3. Clear the cart
        $stmt_clear = $conn->prepare("DELETE FROM cart_items WHERE cart_id = ?");
        $stmt_clear->bind_param("i", $cart_id);
        $stmt_clear->execute();
        $stmt_clear->close();
        
        $conn->commit();
        
        $_SESSION['message_success'] = "Purchase of $total_transactions item(s) placed! It is now pending seller confirmation.";
        redirect('marketplace/my_purchases.php');

    } catch (Exception $e) {
        $conn->rollback();
        $errors[] = "Purchase failed: " . $e->getMessage();
    }
}
?>

<div class="container">

    <h1>Confirm Your Purchase</h1>

    <?php 
    if (!empty($errors)) {
        echo "<div class='message message-error'>";
        foreach ($errors as $error) {
            echo "<p>" . escape($error) . "</p>";
        }
        echo "<a href='view.php' class='btn btn-secondary' style='margin-top: 10px;'>Return to Cart</a>";
        echo "</div>";
    }
    ?>
    
    <div class="profile-grid">
        <section class="profile-section">
            <h2>Order Summary</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Quantity</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cart_items as $item): ?>
                        <?php $subtotal = $item['price'] * $item['cart_quantity']; $cart_total += $subtotal; ?>
                        <tr>
                            <td><?php echo escape($item['item_name']); ?></td>
                            <td><?php echo $item['cart_quantity']; ?></td>
                            <td><?php echo formatPrice($subtotal); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2" style="text-align: right;"><strong>Total:</strong></td>
                        <td><strong><?php echo formatPrice($cart_total); ?></strong></td>
                    </tr>
                </tfoot>
            </table>
        </section>

        <section class="profile-section">
            <h2>Payment</h2>
            <p>This marketplace operates on an honor system. Clicking "Confirm Purchase" will notify the seller.</p>
            <p>Please arrange for payment and pickup with the seller directly (e.g., in-person at UDM).</p>
            
            <form action="checkout.php" method="POST">
                <div class="form-group">
                    <!-- ** UPDATED: Removed btn-large for consistency and added a wrapper div ** -->
                    <div class="checkout-actions">
                        <button type="submit" name="confirm_purchase" class="btn btn-primary" <?php echo !empty($errors) ? 'disabled' : ''; ?>>
                            Confirm Purchase
                        </button>
                        <a href="view.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </div>
            </form>
        </section>
    </div>
</div>

<?php
include_once(__DIR__ . '/../includes/footer.php');
?>