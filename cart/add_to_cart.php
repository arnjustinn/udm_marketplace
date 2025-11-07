<?php
// This script handles adding an item to the cart.

include_once(__DIR__ . '/../includes/session_check.php'); // Ensures user is logged in
include_once(__DIR__ . '/../config/database.php');
include_once(__DIR__ . '/../config/constants.php');
include_once(__DIR__ . '/../config/functions.php');

$user_id = $_SESSION['user_id'];
$item_id = isset($_POST['item_id']) ? (int)$_POST['item_id'] : 0;
$quantity_to_add = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 0;
$redirect_url = 'marketplace/product.php?id=' . $item_id; // Default redirect back

if ($item_id <= 0 || $quantity_to_add <= 0) {
    $_SESSION['message_error'] = "Invalid item or quantity.";
    redirect($redirect_url);
}

// --- Get Item Stock ---
$stmt_stock = $conn->prepare("SELECT quantity, user_id FROM items WHERE item_id = ? AND item_status = 'available'");
$stmt_stock->bind_param("i", $item_id);
$stmt_stock->execute();
$item_result = $stmt_stock->get_result();
if ($item_result->num_rows == 0) {
    $_SESSION['message_error'] = "Item not found or is not available.";
    redirect($redirect_url);
}
$item = $item_result->fetch_assoc();
$item_stock = $item['quantity'];
$seller_id = $item['user_id'];
$stmt_stock->close();

if ($seller_id == $user_id) {
    $_SESSION['message_error'] = "You cannot add your own item to the cart.";
    redirect($redirect_url);
}

// --- Get or Create Cart ---
$cart_id = 0;
$stmt_cart = $conn->prepare("SELECT cart_id FROM cart WHERE user_id = ?");
$stmt_cart->bind_param("i", $user_id);
$stmt_cart->execute();
$cart_result = $stmt_cart->get_result();

if ($cart_result->num_rows > 0) {
    $cart_id = $cart_result->fetch_assoc()['cart_id'];
} else {
    $stmt_create_cart = $conn->prepare("INSERT INTO cart (user_id) VALUES (?)");
    $stmt_create_cart->bind_param("i", $user_id);
    $stmt_create_cart->execute();
    $cart_id = $stmt_create_cart->insert_id;
    $stmt_create_cart->close();
}
$stmt_cart->close();

if ($cart_id == 0) {
    $_SESSION['message_error'] = "Could not create or find your cart.";
    redirect($redirect_url);
}

// --- Check Existing Cart Item ---
$stmt_existing = $conn->prepare("SELECT quantity FROM cart_items WHERE cart_id = ? AND item_id = ?");
$stmt_existing->bind_param("ii", $cart_id, $item_id);
$stmt_existing->execute();
$existing_result = $stmt_existing->get_result();
$existing_quantity = 0;
if ($existing_result->num_rows > 0) {
    $existing_quantity = $existing_result->fetch_assoc()['quantity'];
}
$stmt_existing->close();

$total_quantity = $existing_quantity + $quantity_to_add;

// Check against stock
if ($total_quantity > $item_stock) {
    $_SESSION['message_error'] = "You cannot add that many. Only $item_stock are in stock, and you already have $existing_quantity in your cart.";
    redirect($redirect_url);
}

// --- Insert or Update Cart Item ---
try {
    if ($existing_quantity > 0) {
        // Update
        $stmt_update = $conn->prepare("UPDATE cart_items SET quantity = ? WHERE cart_id = ? AND item_id = ?");
        $stmt_update->bind_param("iii", $total_quantity, $cart_id, $item_id);
        $stmt_update->execute();
        $stmt_update->close();
    } else {
        // Insert
        $stmt_insert = $conn->prepare("INSERT INTO cart_items (cart_id, item_id, quantity) VALUES (?, ?, ?)");
        $stmt_insert->bind_param("iii", $cart_id, $item_id, $quantity_to_add);
        $stmt_insert->execute();
        $stmt_insert->close();
    }
    
    $_SESSION['message_success'] = "Item added to your cart!";
    redirect('cart/view.php'); // Redirect to cart

} catch (Exception $e) {
    $_SESSION['message_error'] = "Error adding item to cart: " . $e->getMessage();
    redirect($redirect_url);
}
?>