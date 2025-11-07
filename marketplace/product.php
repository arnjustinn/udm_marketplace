<?php
$page_title = "View Item"; // Will be updated below
include_once(__DIR__ . '/../includes/header.php');

$item_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($item_id <= 0) {
    $_SESSION['message_error'] = "Invalid item ID.";
    redirect('marketplace/browse.php');
}

// Fetch item and seller details
$sql = "
    SELECT 
        i.*,
        u.user_id AS seller_id, u.first_name, u.last_name, u.email, u.profile_pic,
        c.category_name
    FROM items i
    JOIN users u ON i.user_id = u.user_id
    LEFT JOIN categories c ON i.category_id = c.category_id
    WHERE i.item_id = ?
    AND (i.item_status != 'deleted')
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $item_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    $_SESSION['message_error'] = "Item not found or has been deleted.";
    redirect('marketplace/browse.php');
}

$item = $result->fetch_assoc();
$stmt->close();

// Update page title
$page_title = escape($item['item_name']);

// Check if this item belongs to the logged-in user
$is_owner = (isLoggedIn() && $_SESSION['user_id'] == $item['seller_id']);

// Determine item status
$item_status = $item['item_status'];
$item_status_text = ucfirst(escape($item_status));

if ($item_status == 'available' && $item['quantity'] <= 0) {
    $item_status = 'out_of_stock';
    $item_status_text = 'Out of Stock';
}
?>

<div class="container">
    <?php showMessage('message_error'); ?>
    <?php showMessage('message_success'); ?>

    <div class="product-page-grid">
        <!-- Column 1: Image -->
        <div class="product-image-container">
            <img src="<?php echo UPLOAD_URL . escape($item['image_url']); ?>" alt="<?php echo escape($item['item_name']); ?>" class="product-image-large">
        </div>

        <!-- Column 2: Details -->
        <div class="product-details-container">
            <span class="product-category"><?php echo escape($item['category_name']); ?></span>
            <h1 class="product-title"><?php echo escape($item['item_name']); ?></h1>
            <p class="product-price"><?php echo formatPrice($item['price']); ?></p>

            <div class="product-condition">
                <strong>Condition:</strong> <?php echo escape(ucwords(str_replace('_', ' ', $item['item_condition']))); ?>
            </div>

            <div class="product-status">
                <strong>Status:</strong> <span class="status-<?php echo escape($item_status); ?>"><?php echo $item_status_text; ?></span>
            </div>
            
            <div class="product-condition">
                <strong>In Stock:</strong> <?php echo escape($item['quantity']); ?>
            </div>

            <hr>

            <div class="product-description">
                <h2>Description</h2>
                <p><?php echo nl2br(escape($item['description'])); ?></p>
            </div>

            <div class="product-seller-info">
                <h3>Seller Information</h3>
                <div class="seller-card">
                    <img src="<?php echo UPLOAD_URL . escape($item['profile_pic']); ?>" alt="Seller" class="seller-pic">
                    <div>
                        <strong><?php echo escape($item['first_name'] . ' ' . $item['last_name']); ?></strong>
                        <p><?php echo escape($item['email']); ?></p>
                    </div>
                </div>
                <!-- ADDED CONTACT SELLER BUTTON -->
                <?php if (isLoggedIn() && !$is_owner): ?>
                    <a href="<?php echo BASE_URL; ?>/messages/thread.php?with=<?php echo $item['seller_id']; ?>&item=<?php echo $item['item_id']; ?>" class="btn btn-secondary" style="margin-top: 1rem;">
                        Contact Seller
                    </a>
                <?php endif; ?>
            </div>

            <!-- Action Buttons -->
            <div class="product-actions">
                <?php if ($is_owner): ?>
                    <!-- This is the owner's item -->
                    <a href="edit_item.php?id=<?php echo $item['item_id']; ?>" class="btn btn-primary">Edit Your Item</a>
                    <p style="margin-top: 1rem;"><small>This is your listing. Others will see purchase buttons.</small></p>
                
                <?php elseif ($item_status == 'available'): ?>
                    <!-- Item is available and user is not owner -->
                    <?php if (isLoggedIn()): ?>
                        
                        <!-- ADD TO CART FORM -->
                        <form action="<?php echo BASE_URL; ?>/cart/add_to_cart.php" method="POST" style="margin-bottom: 1rem;">
                            <input type="hidden" name="item_id" value="<?php echo $item['item_id']; ?>">
                            <div class="form-group-row">
                                <div class="form-group">
                                    <label for="quantity_cart">Quantity:</label>
                                    <select name="quantity" id="quantity_cart">
                                        <?php 
                                        $max_qty = ($item['quantity'] > 10) ? 10 : $item['quantity']; // Limit dropdown to 10
                                        for ($i = 1; $i <= $max_qty; $i++): 
                                        ?>
                                            <option value="<?php echo $i; ?>"><?php echo $i; ?></option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <button type="submit" class="btn btn-primary" style="margin-top: 1.8rem;">Add to Cart</button>
                                </div>
                            </div>
                        </form>

                        <!-- BUY NOW FORM -->
                        <!-- **** UPDATED: Removed onsubmit, added data-confirm-message **** -->
                        <form action="buy_now.php" method="POST" data-confirm-message="Buy this item now?">
                            <input type="hidden" name="item_id" value="<?php echo $item['item_id']; ?>">
                            <div class="form-group-row">
                                <div class="form-group">
                                    <label for="quantity_buy">Quantity:</label>
                                    <select name="quantity" id="quantity_buy">
                                        <?php 
                                        $max_qty_buy = ($item['quantity'] > 10) ? 10 : $item['quantity'];
                                        for ($i = 1; $i <= $max_qty_buy; $i++): 
                                        ?>
                                            <option value="<?php echo $i; ?>"><?php echo $i; ?></option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <button type="submit" class="btn btn-secondary" style="margin-top: 1.8rem;">Buy Now</button>
                                </div>
                            </div>
                        </form>

                    <?php else: ?>
                        <!-- Not logged in -->
                        <a href="<?php echo BASE_URL; ?>/login.php" class="btn btn-primary btn-large">Login to Buy</a>
                        <p style="margin-top: 1rem;"><small>You must be logged in to purchase items.</small></p>
                    <?php endif; ?>
                
                <?php else: ?>
                    <!-- Item is sold or pending -->
                    <button class="btn btn-secondary btn-large" disabled>Item Not Available</button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
include_once(__DIR__ . '/../includes/footer.php');
?>