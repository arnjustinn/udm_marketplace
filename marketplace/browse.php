<?php
$page_title = "Browse Items";
include_once(__DIR__ . '/../includes/header.php');

// --- Filtering & Searching Logic ---
// ** UPDATED: Now filters by (quantity - quantity_reserved) > 0 **
$sql_where = " WHERE i.item_status = 'available' AND (i.quantity - i.quantity_reserved) > 0 ";
$params = [];
$types = "";

// Search (UPDATED: Now searches seller names)
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
if (!empty($search_query)) {
    $sql_where .= " AND (i.item_name LIKE ? OR i.description LIKE ? OR CONCAT(u.first_name, ' ', u.last_name) LIKE ?) ";
    $search_param = "%" . $search_query . "%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param; // <-- Added for seller name
    $types .= "sss"; // <-- Updated from 'ss'
}

// Category Filter
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;
if ($category_id > 0) {
    $sql_where .= " AND i.category_id = ? ";
    $params[] = $category_id;
    $types .= "i";
}

// NEW: Condition Filter
$condition = isset($_GET['condition']) ? trim($_GET['condition']) : '';
if (!empty($condition)) {
    $sql_where .= " AND i.item_condition = ? ";
    $params[] = $condition;
    $types .= "s";
}

// NEW: Price Filters
$min_price = isset($_GET['min_price']) ? trim($_GET['min_price']) : '';
$max_price = isset($_GET['max_price']) ? trim($_GET['max_price']) : '';
if (!empty($min_price) && is_numeric($min_price)) {
    $sql_where .= " AND i.price >= ? ";
    $params[] = $min_price;
    $types .= "d";
}
if (!empty($max_price) && is_numeric($max_price)) {
    $sql_where .= " AND i.price <= ? ";
    $params[] = $max_price;
    $types .= "d";
}


// --- Base Query ---
$sql = "
    SELECT 
        i.item_id, i.item_name, i.price, i.image_url, 
        (i.quantity - i.quantity_reserved) AS available_quantity,
        c.category_name,
        u.first_name, u.last_name
    FROM items i
    JOIN users u ON i.user_id = u.user_id
    LEFT JOIN categories c ON i.category_id = c.category_id
    $sql_where
    ORDER BY i.created_at DESC
";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$items_result = $stmt->get_result();

// Fetch categories for filter dropdown
$categories_result = $conn->query("SELECT * FROM categories ORDER BY category_name");
?>

<div class="container">

    <h1>Browse Marketplace</h1>
    <?php showMessage('message_success'); ?>

    <!-- Filter Bar -->
    <div class="filter-bar">
        <!-- UPDATED: Added new fields to the form -->
        <form action="browse.php" method="GET">
            <input type="text" name="search" placeholder="Search items or sellers..." value="<?php echo escape($search_query); ?>">
            
            <select name="category">
                <option value="0">All Categories</option>
                <?php while($cat = $categories_result->fetch_assoc()): ?>
                    <option value="<?php echo $cat['category_id']; ?>" <?php echo ($category_id == $cat['category_id']) ? 'selected' : ''; ?>>
                        <?php echo escape($cat['category_name']); ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <!-- NEW: Condition Filter -->
            <select name="condition">
                <option value="">All Conditions</option>
                <option value="new" <?php echo ($condition == 'new') ? 'selected' : ''; ?>>New</option>
                <option value="used_like_new" <?php echo ($condition == 'used_like_new') ? 'selected' : ''; ?>>Used (Like New)</option>
                <option value="used_good" <?php echo ($condition == 'used_good') ? 'selected' : ''; ?>>Used (Good)</option>
                <option value="used_fair" <?php echo ($condition == 'used_fair') ? 'selected' : ''; ?>>Used (Fair)</option>
            </select>

            <!-- NEW: Price Filter -->
            <input type="number" name="min_price" placeholder="Min Price (₱)" value="<?php echo escape($min_price); ?>" min="0" step="0.01" class="price-input">
            <input type="number" name="max_price" placeholder="Max Price (₱)" value="<?php echo escape($max_price); ?>" min="0" step="0.01" class="price-input">
            
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="browse.php" class="btn btn-secondary">Clear</a>
        </form>
    </div>

    <!-- Item Grid -->
    <div class="item-grid">
        <?php if ($items_result->num_rows > 0): ?>
            <?php while($item = $items_result->fetch_assoc()): ?>
                <div class="item-card">
                    <a href="product.php?id=<?php echo $item['item_id']; ?>">
                        <img src="<?php echo UPLOAD_URL . escape($item['image_url']); ?>" alt="<?php echo escape($item['item_name']); ?>" class="item-card-image">
                        <div class="item-card-content">
                            <h3 class="item-card-title"><?php echo escape($item['item_name']); ?></h3>
                            <p class="item-card-price"><?php echo formatPrice($item['price']); ?></p>
                            <p class="item-card-seller">By <?php echo escape($item['first_name']); ?></p>
                        </div>
                    </a>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p>No items found matching your criteria.</p>
        <?php endif; ?>
    </div>
</div> 

<?php
$stmt->close();
include_once(__DIR__ . '/../includes/footer.php');
?>