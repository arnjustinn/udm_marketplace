<?php
// Set header to JSON
header('Content-Type: application/json');
include_once(__DIR__ . '/../config/database.php');
include_once(__DIR__ . '/../config/functions.php');

// This API endpoint would be for a JavaScript-based purchase (e.g., using fetch)
// It mirrors the logic from buy_now.php but returns JSON.

// 1. Check if user is logged in (session must be active)
if (!isLoggedIn()) {
    echo json_encode(['status' => 'error', 'message' => 'Authentication required.']);
    exit();
}

// 2. Get data from POST request (e.g., from a fetch body)
$data = json_decode(file_get_contents('php://input'), true);
$item_id = isset($data['item_id']) ? (int)$data['item_id'] : 0;
$quantity_to_buy = isset($data['quantity']) ? (int)$data['quantity'] : 0; // Get quantity
$buyer_id = $_SESSION['user_id'];

if ($item_id <= 0 || $quantity_to_buy <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid item ID or quantity.']);
    exit();
}

// 3. Fetch item to validate
$stmt_item = $conn->prepare("SELECT user_id AS seller_id, price, item_status, quantity FROM items WHERE item_id = ?");
$stmt_item->bind_param("i", $item_id);
$stmt_item->execute();
$item = $stmt_item->get_result()->fetch_assoc();
$stmt_item->close();

if (!$item) {
    echo json_encode(['status' => 'error', 'message' => 'Item not found.']);
    exit();
}

// 4. Sanity checks
if ($item['seller_id'] == $buyer_id) {
    echo json_encode(['status' => 'error', 'message' => 'You cannot buy your own item.']);
    exit();
}
if ($item['item_status'] != 'available') {
    echo json_encode(['status' => 'error', 'message' => 'Item is no longer available.']);
    exit();
}
// NEW Quantity Check
if ($item['quantity'] < $quantity_to_buy) {
    echo json_encode(['status' => 'error', 'message' => 'Not enough items in stock.']);
    exit();
}

// 5. Process transaction
$conn->begin_transaction();
try {
    // 1. Decrease the item quantity
    $sql_update_item = "UPDATE items SET quantity = quantity - ? WHERE item_id = ? AND item_status = 'available' AND quantity >= ?";
    $stmt_update = $conn->prepare($sql_update_item);
    $stmt_update->bind_param("iii", $quantity_to_buy, $item_id, $quantity_to_buy);
    $stmt_update->execute();
    
    if ($stmt_update->affected_rows == 0) throw new Exception("Item availability changed.");

    // 2. Set status to 'out_of_stock' if quantity is now 0
    $new_quantity = $item['quantity'] - $quantity_to_buy;
    if ($new_quantity == 0) {
        $stmt_stock = $conn->prepare("UPDATE items SET item_status = 'out_of_stock' WHERE item_id = ?");
        $stmt_stock->bind_param("i", $item_id);
        $stmt_stock->execute();
    }

    // 3. Create a transaction log
    $purchase_price_total = $item['price'] * $quantity_to_buy;
    $sql_insert_txn = "INSERT INTO transactions (item_id, buyer_id, seller_id, purchase_price, quantity_purchased, transaction_status) VALUES (?, ?, ?, ?, ?, 'completed')";
    $stmt_txn = $conn->prepare($sql_insert_txn);
    $stmt_txn->bind_param("iiidi", $item_id, $buyer_id, $item['seller_id'], $purchase_price_total, $quantity_to_buy);
    $stmt_txn->execute();
    
    if ($stmt_txn->affected_rows == 0) throw new Exception("Failed to log transaction.");

    $conn->commit();
    $transaction_id = $stmt_txn->insert_id;
    
    echo json_encode(['status' => 'success', 'message' => 'Purchase successful!', 'transaction_id' => $transaction_id]);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['status' => 'error', 'message' => 'Purchase failed: ' . $e->getMessage()]);
}

$conn->close();
exit();
?>