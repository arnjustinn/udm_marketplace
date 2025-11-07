<?php
// This file handles the seller's "Confirm" or "Void" actions
include_once(__DIR__ . '/../includes/session_check.php');
include_once(__DIR__ . '/../config/database.php');
include_once(__DIR__ . '/../config/constants.php');
include_once(__DIR__ . '/../config/functions.php');

$seller_id = $_SESSION['user_id'];
$action = isset($_GET['action']) ? $_GET['action'] : '';
$transaction_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($transaction_id <= 0 || !in_array($action, ['confirm', 'void'])) {
    $_SESSION['message_error'] = "Invalid action.";
    redirect('user/my_sales.php');
}

// Get transaction details
$sql_txn = "
    SELECT t.transaction_id, t.item_id, t.quantity_purchased, t.transaction_status,
           i.quantity, i.quantity_reserved
    FROM transactions t
    JOIN items i ON t.item_id = i.item_id
    WHERE t.transaction_id = ? AND t.seller_id = ?
";
$stmt_txn = $conn->prepare($sql_txn);
$stmt_txn->bind_param("ii", $transaction_id, $seller_id);
$stmt_txn->execute();
$txn = $stmt_txn->get_result()->fetch_assoc();
$stmt_txn->close();

if (!$txn) {
    $_SESSION['message_error'] = "Transaction not found or does not belong to you.";
    redirect('user/my_sales.php');
}

if ($txn['transaction_status'] != 'pending') {
    $_SESSION['message_error'] = "This order has already been processed.";
    redirect('user/my_sales.php');
}

$conn->begin_transaction();
try {
    $qty = $txn['quantity_purchased'];
    $item_id = $txn['item_id'];

    if ($action == 'confirm') {
        // --- Confirm Sale ---
        
        // 1. Update transaction status
        $stmt_update_txn = $conn->prepare("UPDATE transactions SET transaction_status = 'completed' WHERE transaction_id = ?");
        $stmt_update_txn->bind_param("i", $transaction_id);
        $stmt_update_txn->execute();
        $stmt_update_txn->close();

        // 2. Update item stock: permanently deduct quantity and remove reservation
        $stmt_update_item = $conn->prepare("
            UPDATE items 
            SET quantity = quantity - ?, quantity_reserved = quantity_reserved - ? 
            WHERE item_id = ?
        ");
        $stmt_update_item->bind_param("iii", $qty, $qty, $item_id);
        $stmt_update_item->execute();
        $stmt_update_item->close();

        $_SESSION['message_success'] = "Sale confirmed and stock updated.";

    } elseif ($action == 'void') {
        // --- Void Sale ---
        
        // 1. Update transaction status
        $stmt_update_txn = $conn->prepare("UPDATE transactions SET transaction_status = 'voided' WHERE transaction_id = ?");
        $stmt_update_txn->bind_param("i", $transaction_id);
        $stmt_update_txn->execute();
        $stmt_update_txn->close();

        // 2. Update item stock: just remove the reservation
        $stmt_update_item = $conn->prepare("
            UPDATE items 
            SET quantity_reserved = quantity_reserved - ? 
            WHERE item_id = ?
        ");
        $stmt_update_item->bind_param("ii", $qty, $item_id);
        $stmt_update_item->execute();
        $stmt_update_item->close();
        
        $_SESSION['message_success'] = "Sale voided. Reserved stock has been returned.";
    }

    $conn->commit();

} catch (Exception $e) {
    $conn->rollback();
    $_SESSION['message_error'] = "Failed to update order: " . $e->getMessage();
}

redirect('user/my_sales.php?highlight=' . $transaction_id);
?>