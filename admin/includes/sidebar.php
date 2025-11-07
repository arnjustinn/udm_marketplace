<aside id="admin-sidebar">
    <div class="sidebar-header">
        <a href="<?php echo BASE_URL; ?>/admin/dashboard.php"><?php echo SITE_NAME; ?> Admin</a>
        <!-- ADDED: Close button for mobile -->
        <button id="admin-sidebar-close-btn" class="admin-sidebar-close-btn">&times;</button>
    </div>
    <ul class="sidebar-nav">
        <li>
            <a href="<?php echo BASE_URL; ?>/admin/dashboard.php">
                <!-- Add icon here -->
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
        </li>
        <li>
            <a href="<?php echo BASE_URL; ?>/admin/manage_users.php">
                <i class="fas fa-users"></i> Manage Users
            </a>
        </li>
        <li>
            <a href="<?php echo BASE_URL; ?>/admin/manage_items.php">
                <i class="fas fa-box-open"></i> Manage Items
            </a>
        </li>
        <li>
            <a href="<?php echo BASE_URL; ?>/admin/manage_transactions.php">
                <i class="fas fa-receipt"></i> Transactions
            </a>
        </li>
        <li>
            <a href="<?php echo BASE_URL; ?>/admin/reports.php">
                <i class="fas fa-chart-bar"></i> Reports
            </a>
        </li>
        <li>
            <a href="<?php echo BASE_URL; ?>/admin/settings.php">
                <i class="fas fa-cogs"></i> Settings
            </a>
        </li>
        <hr>
        <li>
            <a href="<?php echo BASE_URL; ?>/marketplace/browse.php" target="_blank">
                <i class="fas fa-store"></i> View Main Site
            </a>
        </li>
        <li>
            <a href="<?php echo BASE_URL; ?>/logout.php">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </li>
    </ul>
</aside>