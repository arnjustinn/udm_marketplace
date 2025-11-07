<?php
$page_title = "My Inbox";
include_once(__DIR__ . '/../includes/session_check.php');
include_once(__DIR__ . '/../includes/header.php');

$user_id = $_SESSION['user_id'];
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$conversations = null;
$search_results = null;

if (!empty($search_query)) {
    // --- Perform a User Search ---
    $search_param = "%" . $search_query . "%";
    $sql_search = "
        SELECT user_id, first_name, last_name, profile_pic 
        FROM users 
        WHERE (CONCAT(first_name, ' ', last_name) LIKE ? OR first_name LIKE ? OR last_name LIKE ?)
          AND user_id != ?
        ORDER BY first_name ASC
        LIMIT 20
    ";
    $stmt_search = $conn->prepare($sql_search);
    $stmt_search->bind_param("sssi", $search_param, $search_param, $search_param, $user_id);
    $stmt_search->execute();
    $search_results = $stmt_search->get_result();
    
} else {
    // --- Fetch Existing Conversations ---
    // Query to get all distinct conversations
    $sql = "
        SELECT 
            m.other_user_id,
            m.message_content,
            m.created_at,
            m.is_read,
            m.sender_id,
            u.first_name,
            u.last_name,
            u.profile_pic
        FROM (
            SELECT 
                message_id, 
                IF(sender_id = ?, receiver_id, sender_id) AS other_user_id,
                message_content, 
                created_at, 
                is_read,
                sender_id,
                ROW_NUMBER() OVER(PARTITION BY IF(sender_id = ?, receiver_id, sender_id) ORDER BY created_at DESC) as rn
            FROM messages
            WHERE sender_id = ? OR receiver_id = ?
        ) m
        JOIN users u ON m.other_user_id = u.user_id
        WHERE m.rn = 1
        ORDER BY m.created_at DESC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iiii", $user_id, $user_id, $user_id, $user_id);
    $stmt->execute();
    $conversations = $stmt->get_result();
}
?>

<div class="container">
    <h1>My Inbox</h1>

    <!-- ADDED: Search Bar -->
    <div class="inbox-search-bar">
        <form action="inbox.php" method="GET">
            <input type="search" name="search" placeholder="Find a user to start a chat..." value="<?php echo escape($search_query); ?>" class="form-control">
            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i></button>
            <?php if (!empty($search_query)): ?>
                <a href="inbox.php" class="btn btn-secondary">Clear Search</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- UPDATED: Logic to show search or inbox -->
    <div class="inbox-container">
        <?php if (!empty($search_query)): ?>
            <!-- Show Search Results -->
            <h2>Search Results</h2>
            <?php if ($search_results && $search_results->num_rows > 0): ?>
                <?php while($user = $search_results->fetch_assoc()): ?>
                    <a href="thread.php?with=<?php echo $user['user_id']; ?>" class="inbox-item">
                        <img src="<?php echo UPLOAD_URL . escape($user['profile_pic']); ?>" alt="Profile" class="inbox-user-pic">
                        <div class="inbox-content">
                            <strong class="inbox-user-name"><?php echo escape($user['first_name'] . ' ' . $user['last_name']); ?></strong>
                            <p class="inbox-snippet">Click to start a new conversation.</p>
                        </div>
                    </a>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="padding: 1.5rem;">No users found matching "<?php echo escape($search_query); ?>".</p>
            <?php endif; ?>

        <?php else: ?>
            <!-- Show Existing Conversations -->
            <h2>Conversations</h2>
            <?php if ($conversations && $conversations->num_rows > 0): ?>
                <?php while($convo = $conversations->fetch_assoc()): ?>
                    <?php
                    $is_unread = (!$convo['is_read'] && $convo['sender_id'] != $user_id);
                    $snippet = (strlen($convo['message_content']) > 50) ? substr($convo['message_content'], 0, 50) . '...' : $convo['message_content'];
                    $sender_prefix = ($convo['sender_id'] == $user_id) ? "You: " : "";
                    ?>
                    <a href="thread.php?with=<?php echo $convo['other_user_id']; ?>" class="inbox-item <?php echo $is_unread ? 'inbox-unread' : ''; ?>">
                        <img src="<?php echo UPLOAD_URL . escape($convo['profile_pic']); ?>" alt="Profile" class="inbox-user-pic">
                            <div class="inbox-content">
                            <div class="inbox-header">
                                <strong class="inbox-user-name"><?php echo escape($convo['first_name'] . ' ' . $convo['last_name']); ?></strong>
                                <span class="inbox-date"><?php echo date('M j, Y g:i a', strtotime($convo['created_at'])); ?></span>
                            </div>
                            <p class="inbox-snippet">
                                <?php if ($is_unread): ?>
                                    <strong><?php echo $sender_prefix . escape($snippet); ?></strong>
                                <?php else: ?>
                                    <?php echo $sender_prefix . escape($snippet); ?>
                                <?php endif; ?>
                            </p>
                        </div>
                    </a>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="padding: 1.5rem;">You have no messages.</p>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php
if ($conversations) $conversations->close();
if ($search_results) $search_results->close();
include_once(__DIR__ . '/../includes/footer.php');
?>