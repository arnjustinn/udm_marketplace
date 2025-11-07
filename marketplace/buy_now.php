<?php
$page_title = "Process Purchase";
include_once(__DIR__ . '/../includes/session_check.php'); // Protect this page
include_once(__DIR__ . '/../includes/header.php');

$item_id = isset($_POST['item_id']) ? (int)$_POST['item_id'] : 0;
$quantity_to_buy = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 0;
$buyer_id = $_SESSION['user_id'];
$errors = [];

if ($item_id <= 0 || $quantity_to_buy <= 0) {
    $_SESSION['message_error'] = "Invalid item ID or quantity.";
    redirect('marketplace/browse.php');
}

// --- Fetch Item Details ---
$sql_item = "
    SELECT item_id, item_name, price, user_id AS seller_id, item_status, quantity, quantity_reserved
    FROM items 
    WHERE item_id = ?
";
$stmt_item = $conn->prepare($sql_item);
$stmt_item->bind_param("i", $item_id);
$stmt_item->execute();
$item_result = $stmt_item->get_result();

if ($item_result->num_rows == 0) {
    $_SESSION['message_error'] = "Item not found.";
    redirect('marketplace/browse.php');
}

$item = $item_result->fetch_assoc();
$stmt_item->close();

// --- Sanity Checks ---
if ($item['seller_id'] == $buyer_id) {
    $_SESSION['message_error'] = "You cannot buy your own item.";
    redirect('marketplace/product.php?id=' . $item_id);
}

if ($item['item_status'] != 'available') {
    $_SESSION['message_error'] = "Sorry, this item is not available.";
    redirect('marketplace/product.php?id=' . $item_id);
}

// ** NEW STOCK CHECK: Check against *available* stock **
$available_stock = $item['quantity'] - $item['quantity_reserved'];
if ($available_stock < $quantity_to_buy) {
    $_SESSION['message_error'] = "Sorry, there are only " . $available_stock . " items available.";
    redirect('marketplace/product.php?id=' . $item_id);
}


// --- Process the Purchase (Transaction) ---
$conn->begin_transaction();

try {
    // 1. **RESERVE** the item quantity, don't deduct
    $sql_update_item = "
        UPDATE items 
        SET quantity_reserved = quantity_reserved + ? 
        WHERE item_id = ? AND (quantity - quantity_reserved) >= ?
    ";
    $stmt_update = $conn->prepare($sql_update_item);
    $stmt_update->bind_param("iii", $quantity_to_buy, $item_id, $quantity_to_buy);
    $stmt_update->execute();

    if ($stmt_update->affected_rows == 0) {
        throw new Exception("Item stock was updated just before your purchase. Please try again.");
    }

    // 2. Create a **PENDING** transaction log
    $purchase_price_total = $item['price'] * $quantity_to_buy;
    $sql_insert_txn = "
        INSERT INTO transactions (item_id, buyer_id, seller_id, purchase_price, quantity_purchased, transaction_status)
        VALUES (?, ?, ?, ?, ?, 'pending')
    ";
    $stmt_txn = $conn->prepare($sql_insert_txn);
    $stmt_txn->bind_param("iiidi", $item['item_id'], $buyer_id, $item['seller_id'], $purchase_price_total, $quantity_to_buy);
    $stmt_txn->execute();

    if ($stmt_txn->affected_rows == 0) {
        throw new Exception("Failed to create the pending transaction.");
    }
    
    $conn->commit();
    
    $transaction_id = $stmt_txn->insert_id;
    
    $_SESSION['message_success'] = "Order placed! It is now pending seller confirmation.";
    redirect('marketplace/my_purchases.php?highlight=' . $transaction_id);

} catch (Exception $e) {
    $conn->rollback();
    $_SESSION['message_error'] = "Purchase failed: " . $e->getMessage();
    redirect('marketplace/product.php?id=' . $item_id);
}

?>