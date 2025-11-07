<?php
// This script handles removing an item from the cart.

include_once(__DIR__ . '/../includes/session_check.php');
include_once(__DIR__ . '/../config/database.php');
include_once(__DIR__ . '/../config/constants.php');
include_once(__DIR__ . '/../config/functions.php');

$user_id = $_SESSION['user_id'];
$cart_item_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($cart_item_id <= 0) {
    redirect('cart/view.php');
}

// --- Verify item belongs to user's cart and delete it ---
$sql = "
    DELETE ci FROM cart_items ci
    JOIN cart c ON ci.cart_id = c.cart_id
    WHERE ci.cart_item_id = ? AND c.user_id = ?
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $cart_item_id, $user_id);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        $_SESSION['message_success'] = "Item removed from cart.";
    } else {
        $_SESSION['message_error'] = "Item not found in your cart.";
    }
} else {
    $_SESSION['message_error'] = "Could not remove item.";
}
$stmt->close();

redirect('cart/view.php');
?>