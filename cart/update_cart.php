<?php
// This script handles updating the quantity of an item in the cart.

include_once(__DIR__ . '/../includes/session_check.php');
include_once(__DIR__ . '/../config/database.php');
include_once(__DIR__ . '/../config/constants.php');
include_once(__DIR__ . '/../config/functions.php');

$user_id = $_SESSION['user_id'];
$cart_item_id = isset($_POST['cart_item_id']) ? (int)$_POST['cart_item_id'] : 0;
$new_quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 0;

if ($cart_item_id <= 0) {
    redirect('cart/view.php');
}

if ($new_quantity <= 0) {
    // If user sets quantity to 0, just remove it
    redirect('cart/remove_item.php?id=' . $cart_item_id);
}

// --- Verify item belongs to user's cart and check stock ---
$sql = "
    SELECT ci.item_id, i.quantity AS stock_quantity
    FROM cart_items ci
    JOIN cart c ON ci.cart_id = c.cart_id
    JOIN items i ON ci.item_id = i.item_id
    WHERE ci.cart_item_id = ? AND c.user_id = ?
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $cart_item_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    $_SESSION['message_error'] = "Item not found in your cart.";
    redirect('cart/view.php');
}

$item = $result->fetch_assoc();

if ($new_quantity > $item['stock_quantity']) {
    $_SESSION['message_error'] = "Not enough stock. Only " . $item['stock_quantity'] . " available.";
    redirect('cart/view.php');
}

// --- Update Quantity ---
$stmt_update = $conn->prepare("UPDATE cart_items SET quantity = ? WHERE cart_item_id = ?");
$stmt_update->bind_param("ii", $new_quantity, $cart_item_id);
if ($stmt_update->execute()) {
    $_SESSION['message_success'] = "Cart updated.";
} else {
    $_SESSION['message_error'] = "Could not update cart.";
}
$stmt_update->close();

redirect('cart/view.php');
?>