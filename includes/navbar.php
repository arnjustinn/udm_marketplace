<?php
// Calculate cart item count
$cart_item_count = 0;
if (isLoggedIn()) {
    $user_id = $_SESSION['user_id'];
    $stmt_cart_count = $conn->prepare("
        SELECT COUNT(ci.cart_item_id) AS item_count
        FROM cart c
        JOIN cart_items ci ON c.cart_id = ci.cart_id
        WHERE c.user_id = ?
    ");
    $stmt_cart_count->bind_param("i", $user_id);
    $stmt_cart_count->execute();
    $result = $stmt_cart_count->get_result();
    if ($result->num_rows > 0) {
        $cart_item_count = $result->fetch_assoc()['item_count'];
    }
    $stmt_cart_count->close();
}

// Calculate unread messages count
$unread_message_count = 0;
if (isLoggedIn()) {
    $user_id = $_SESSION['user_id'];
    $stmt_msg_count = $conn->prepare("SELECT COUNT(message_id) AS unread_count FROM messages WHERE receiver_id = ? AND is_read = 0");
    $stmt_msg_count->bind_param("i", $user_id);
    $stmt_msg_count->execute();
    $result_msg = $stmt_msg_count->get_result();
    if ($result_msg->num_rows > 0) {
        $unread_message_count = $result_msg->fetch_assoc()['unread_count'];
    }
    $stmt_msg_count->close();
}
?>
<nav id="main-nav">
    <div class="container">
        <a class="nav-logo" href="<?php echo BASE_URL; ?>/marketplace/browse.php"><?php echo SITE_NAME; ?></a>
        
        <!-- ADDED: Hamburger Menu Button -->
        <button id="nav-toggle-btn" class="nav-toggle-btn">
            <i class="fas fa-bars"></i>
        </button>
        
        <!-- ADDED: ID for JS targeting -->
        <ul class="nav-links" id="nav-links-menu">
            <!-- ** Icons added to all links ** -->
            <li><a href="<?php echo BASE_URL; ?>/marketplace/browse.php"><i class="fas fa-search" style="margin-right: 5px;"></i>Browse</a></li>
            
            <?php if (isLoggedIn()): ?>
                <!-- User is logged in -->
                <li><a href="<?php echo BASE_URL; ?>/user/dashboard.php"><i class="fas fa-tachometer-alt" style="margin-right: 5px;"></i>Dashboard</a></li>
                <li><a href="<?php echo BASE_URL; ?>/marketplace/add_item.php"><i class="fas fa-plus-circle" style="margin-right: 5px;"></i>Post Item</a></li>
                <li><a href="<?php echo BASE_URL; ?>/user/profile.php"><i class="fas fa-user-circle" style="margin-right: 5px;"></i>My Profile</a></li>
                
                <!-- INBOX LINK -->
                <li>
                    <a href="<?php echo BASE_URL; ?>/messages/inbox.php">
                        <i class="fas fa-inbox" style="margin-right: 5px;"></i>Inbox
                        <?php if ($unread_message_count > 0): ?>
                            <span class="nav-badge"><?php echo $unread_message_count; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                
                <!-- CART LINK -->
                <li>
                    <a href="<?php echo BASE_URL; ?>/cart/view.php">
                        <!-- Added margin-right to existing icon -->
                        <i class="fas fa-shopping-cart" style="margin-right: 5px;"></i> Cart
                        <?php if ($cart_item_count > 0): ?>
                            <span class="nav-badge"><?php echo $cart_item_count; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                
                <?php if (isAdmin()): ?>
                    <!-- User is an Admin -->
                    <!-- ** UPDATED: Removed inline style="color: #ffc107;" ** -->
                    <li><a href="<?php echo BASE_URL; ?>/admin/dashboard.php"><i class="fas fa-user-shield" style="margin-right: 5px;"></i>Admin Panel</a></li>
                <?php endif; ?>

                <li><a href="<?php echo BASE_URL; ?>/logout.php"><i class="fas fa-sign-out-alt" style="margin-right: 5px;"></i>Logout</a></li>
            <?php else: ?>
                <!-- User is logged out -->
                <li><a href="<?php echo BASE_URL; ?>/login.php"><i class="fas fa-sign-in-alt" style="margin-right: 5px;"></i>Login</a></li>
                <li><a href="<?php echo BASE_URL; ?>/register.php"><i class="fas fa-user-plus" style="margin-right: 5px;"></i>Register</a></li>
            <?php endif; ?>
        </ul>
    </div>
</nav>