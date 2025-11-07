<?php
$page_title = "My Shopping Cart";
include_once(__DIR__ . '/../includes/session_check.php'); // Protect this page
include_once(__DIR__ . '/../includes/header.php');

$user_id = $_SESSION['user_id'];
$cart_total = 0;

// Get Cart ID
$stmt_cart = $conn->prepare("SELECT cart_id FROM cart WHERE user_id = ?");
$stmt_cart->bind_param("i", $user_id);
$stmt_cart->execute();
$cart_result = $stmt_cart->get_result();
$cart_id = 0;
if ($cart_result->num_rows > 0) {
    $cart_id = $cart_result->fetch_assoc()['cart_id'];
}
$stmt_cart->close();

// Fetch Cart Items
$cart_items = [];
if ($cart_id > 0) {
    $sql = "
        SELECT 
            ci.cart_item_id, ci.quantity AS cart_quantity,
            i.item_id, i.item_name, i.price, i.image_url, i.quantity AS stock_quantity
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
    }
    $stmt_items->close();
}
?>

<div class="container">
    <h1>My Shopping Cart</h1>
    <?php showMessage('message_success'); ?>
    <?php showMessage('message_error'); ?>

    <?php if (empty($cart_items)): ?>
        <p>Your cart is empty.</p>
        <a href="<?php echo BASE_URL; ?>/marketplace/browse.php" class="btn btn-primary">Start Shopping</a>
    <?php else: ?>
        <!-- UPDATED: Replaced inline style with class -->
        <div class="table-responsive-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th colspan="2">Item</th>
                        <th>Unit Price</th>
                        <th>Quantity</th>
                        <th>Subtotal</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cart_items as $item): ?>
                        <?php $subtotal = $item['price'] * $item['cart_quantity']; $cart_total += $subtotal; ?>
                        <tr>
                            <td style="width: 80px;">
                                <img src="<?php echo UPLOAD_URL . escape($item['image_url']); ?>" alt="<?php echo escape($item['item_name']); ?>" class="table-thumb">
                            </td>
                            <td>
                                <a href="<?php echo BASE_URL; ?>/marketplace/product.php?id=<?php echo $item['item_id']; ?>">
                                    <strong><?php echo escape($item['item_name']); ?></strong>
                                </a>
                                <br>
                                <small>In Stock: <?php echo $item['stock_quantity']; ?></small>
                            </td>
                            <td><?php echo formatPrice($item['price']); ?></td>
                            <td>
                                <form action="update_cart.php" method="POST" style="display: flex; align-items: center; gap: 5px;">
                                    <input type="hidden" name="cart_item_id" value="<?php echo $item['cart_item_id']; ?>">
                                    <input type="number" name="quantity" value="<?php echo $item['cart_quantity']; ?>" min="1" max="<?php echo $item['stock_quantity']; ?>" style="width: 70px; padding: 0.5rem;">
                                    <button type="submit" class="btn btn-secondary btn-sm">Update</button>
                                </form>
                            </td>
                            <td><strong><?php echo formatPrice($subtotal); ?></strong></td>
                            <td>
                                <!-- **** UPDATED: Removed onclick, added data-confirm-message **** -->
                                <a href="remove_item.php?id=<?php echo $item['cart_item_id']; ?>" class="btn btn-danger btn-sm" data-confirm-message="Remove this item from your cart?">Remove</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4" style="text-align: right;"><strong>Total:</strong></td>
                        <td colspan="2"><strong><?php echo formatPrice($cart_total); ?></strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        
        <div style="text-align: right; margin-top: 2rem;">
            <!-- UPDATED: Removed btn-large class -->
            <a href="checkout.php" class="btn btn-primary">Proceed to Checkout</a>
        </div>
    <?php endif; ?>
</div>

<?php
include_once(__DIR__ . '/../includes/footer.php');
?>