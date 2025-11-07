<?php
$page_title = "Admin Dashboard";
include_once(__DIR__ . '/../includes/auth_middleware.php'); // Admin check
include_once(__DIR__ . '/includes/header.php'); // Admin header

// --- Fetch Statistics ---

// 1. Total Users
$total_users = $conn->query("SELECT COUNT(user_id) AS count FROM users")->fetch_assoc()['count'];

// 2. Total Items
$total_items = $conn->query("SELECT COUNT(item_id) AS count FROM items WHERE item_status != 'deleted'")->fetch_assoc()['count'];

// 3. Total Sales (Completed)
$total_sales = $conn->query("SELECT SUM(purchase_price) AS sum FROM transactions WHERE transaction_status = 'completed'")->fetch_assoc()['sum'];
$total_sales_count = $conn->query("SELECT COUNT(transaction_id) AS count FROM transactions WHERE transaction_status = 'completed'")->fetch_assoc()['count'];

// 4. Pending Items
$pending_items = $conn->query("SELECT COUNT(item_id) AS count FROM items WHERE item_status = 'pending'")->fetch_assoc()['count'];

// 5. Recent Items
$recent_items_sql = "
    SELECT i.item_name, i.price, u.first_name, i.created_at 
    FROM items i
    JOIN users u ON i.user_id = u.user_id
    WHERE i.item_status != 'deleted'
    ORDER BY i.created_at DESC
    LIMIT 5
";
$recent_items = $conn->query($recent_items_sql);

// 6. Recent Users
$recent_users_sql = "SELECT first_name, last_name, email, created_at FROM users ORDER BY created_at DESC LIMIT 5";
$recent_users = $conn->query($recent_users_sql);
?>

<h1>Admin Dashboard</h1>
<?php showMessage('message_success'); ?>

<!-- Stats Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <h3>Total Users</h3>
        <p><?php echo $total_users; ?></p>
        <a href="manage_users.php">View Users</a>
    </div>
    <div class="stat-card">
        <h3>Total Items Listed</h3>
        <p><?php echo $total_items; ?></p>
        <a href="manage_items.php">View Items</a>
    </div>
    <div class="stat-card">
        <h3>Total Sales (Completed)</h3>
        <p><?php echo formatPrice($total_sales); ?> <small>(from <?php echo $total_sales_count; ?> transactions)</small></p>
        <a href="manage_transactions.php">View Transactions</a>
    </div>
    <div class="stat-card">
        <h3>Items Pending Review</h3>
        <p><?php echo $pending_items; ?></p>
        <a href="manage_items.php?status=pending">Review Items</a>
    </div>
</div>

<!-- Data Tables -->
<div class="admin-data-grid">
    <section class="admin-data-section">
        <h2>Recent Items</h2>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Item Name</th>
                    <th>Price</th>
                    <th>Seller</th>
                    <th>Posted</th>
                </tr>
            </thead>
            <tbody>
                <?php while($item = $recent_items->fetch_assoc()): ?>
                <tr>
                    <td><?php echo escape($item['item_name']); ?></td>
                    <td><?php echo formatPrice($item['price']); ?></td>
                    <td><?php echo escape($item['first_name']); ?></td>
                    <td><?php echo date('M j, Y', strtotime($item['created_at'])); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </section>
    
    <section class="admin-data-section">
        <h2>Recent Users</h2>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Registered</th>
                </tr>
            </thead>
            <tbody>
                <?php while($user = $recent_users->fetch_assoc()): ?>
                <tr>
                    <td><?php echo escape($user['first_name'] . ' ' . $user['last_name']); ?></td>
                    <td><?php echo escape($user['email']); ?></td>
                    <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </section>
</div>

<?php
include_once(__DIR__ . '/includes/footer.php'); // Admin footer
?>