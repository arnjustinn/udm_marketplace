<?php
// Set header to JSON
header('Content-Type: application/json');

// Include base config
include_once(__DIR__ . '/../config/database.php');
include_once(__DIR__ . '/../config/functions.php');

// This is a basic API endpoint.
// In a real app, you'd have more robust security (e.g., API keys).

$sql = "SELECT item_id, item_name, price, description, created_at FROM items WHERE item_status = 'available'";

// Optional: Add query parameters
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
$sql .= " LIMIT ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $limit);

$stmt->execute();
$result = $stmt->get_result();
$items = [];

while($row = $result->fetch_assoc()) {
    $items[] = $row;
}

$stmt->close();
$conn->close();

// Return JSON response
if (count($items) > 0) {
    echo json_encode(['status' => 'success', 'count' => count($items), 'items' => $items]);
} else {
    echo json_encode(['status' => 'success', 'count' => 0, 'items' => []]);
}
exit();
?>