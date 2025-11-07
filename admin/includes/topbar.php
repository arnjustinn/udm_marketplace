<header id="admin-topbar">
    <div class="topbar-left">
        <!-- ADDED: Admin Hamburger Menu Button -->
        <button id="admin-sidebar-toggle-btn" class="admin-nav-toggle-btn">
            <i class="fas fa-bars"></i>
        </button>
        <h2><?php echo isset($page_title) ? escape($page_title) : 'Admin Panel'; ?></h2>
    </div>
    <div class="topbar-right">
        <div class="user-info">
            <img src="<?php echo UPLOAD_URL . 'default_profile.png'; ?>" alt="Admin" class="user-pic">
<span>Welcome, <?php echo escape($_SESSION['first_name']); ?></span>
        </div>
    </div>
</header>