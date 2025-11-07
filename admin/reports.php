<?php
$page_title = "Reports";
include_once(__DIR__ . '/../includes/auth_middleware.php'); // Admin check
include_once(__DIR__ . '/includes/header.php'); // Admin header

// --- Initialize variables ---
$report_type = isset($_POST['report_type']) ? $_POST['report_type'] : '';
$date_start = isset($_POST['date_start']) ? $_POST['date_start'] : '';
$date_end = isset($_POST['date_end']) ? $_POST['date_end'] : '';

$report_title = "";
$report_html = ""; // This will store the generated table HTML

// --- Handle Report Generation ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // --- Set up date range for SQL ---
    // Use sensible defaults if dates are empty
    $sql_date_start = empty($date_start) ? '1970-01-01 00:00:00' : $date_start . ' 00:00:00';
    // Make end date inclusive of the entire day
    $sql_date_end = empty($date_end) ? date('Y-m-d H:i:s') : $date_end . ' 23:59:59';

    // --- Generate a friendly date range for the title ---
    $date_range_text = "All Time";
    if (!empty($date_start) && !empty($date_end)) {
        $date_range_text = date('M j, Y', strtotime($date_start)) . " to " . date('M j, Y', strtotime($date_end));
    } elseif (!empty($date_start)) {
        $date_range_text = "From " . date('M j, Y', strtotime($date_start));
    } elseif (!empty($date_end)) {
        $date_range_text = "Until " . date('M j, Y', strtotime($date_end));
    }

    $params = [$sql_date_start, $sql_date_end];
    $types = "ss";

    switch ($report_type) {
        
        // --- 1. Sales Summary ---
        case 'sales_summary':
            $report_title = "Sales Summary";
            $sql = "
                SELECT 
                    COUNT(transaction_id) AS total_sales_count,
                    SUM(purchase_price) AS total_revenue,
                    AVG(purchase_price) AS average_sale_value
                FROM transactions 
                WHERE 
                    transaction_status = 'completed'
                    AND created_at BETWEEN ? AND ?
            ";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result()->fetch_assoc();
            
            $report_html = '<table class="data-table"><thead><tr><th>Total Sales</th><th>Total Revenue</th><th>Average Sale Value</th></tr></thead><tbody>';
            if ($result['total_sales_count'] > 0) {
                $report_html .= '<tr>';
                $report_html .= '<td>' . $result['total_sales_count'] . '</td>';
                $report_html .= '<td>' . formatPrice($result['total_revenue']) . '</td>';
                $report_html .= '<td>' . formatPrice($result['average_sale_value']) . '</td>';
                $report_html .= '</tr>';
            } else {
                $report_html .= '<tr><td colspan="3">No sales found in this period.</td></tr>';
            }
            $report_html .= '</tbody></table>';
            $stmt->close();
            break;

        // --- 2. User Registrations ---
        case 'user_registrations':
            $report_title = "User Registrations";
            $sql = "
                SELECT user_id, first_name, last_name, email, user_role, created_at 
                FROM users 
                WHERE created_at BETWEEN ? AND ?
                ORDER BY created_at DESC
            ";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $results = $stmt->get_result();

            $report_html = '<table class="data-table"><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Date Registered</th></tr></thead><tbody>';
            if ($results->num_rows > 0) {
                while ($row = $results->fetch_assoc()) {
                    $report_html .= '<tr>';
                    $report_html .= '<td>' . escape($row['first_name'] . ' ' . $row['last_name']) . '</td>';
                    $report_html .= '<td>' . escape($row['email']) . '</td>';
                    $report_html .= '<td>' . escape(ucfirst($row['user_role'])) . '</td>';
                    $report_html .= '<td>' . date('M j, Y', strtotime($row['created_at'])) . '</td>';
                    $report_html .= '</tr>';
                }
            } else {
                $report_html .= '<tr><td colspan="4">No users registered in this period.</td></tr>';
            }
            $report_html .= '</tbody></table>';
            $stmt->close();
            break;

        // --- 3. Top Selling Items ---
        case 'top_items':
            $report_title = "Top Selling Items";
            $sql = "
                SELECT 
                    i.item_id, i.item_name,
                    SUM(t.quantity_purchased) AS total_quantity_sold,
                    SUM(t.purchase_price) AS total_revenue_from_item
                FROM transactions t
                JOIN items i ON t.item_id = i.item_id
                WHERE 
                    t.transaction_status = 'completed'
                    AND t.created_at BETWEEN ? AND ?
                GROUP BY i.item_id, i.item_name
                ORDER BY total_quantity_sold DESC
                LIMIT 20
            ";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $results = $stmt->get_result();
            
            $report_html = '<table class="data-table"><thead><tr><th>Item Name</th><th>Quantity Sold</th><th>Total Revenue</th></tr></thead><tbody>';
            if ($results->num_rows > 0) {
                while ($row = $results->fetch_assoc()) {
                    $report_html .= '<tr>';
                    $report_html .= '<td><a href="' . BASE_URL . '/marketplace/product.php?id=' . $row['item_id'] . '" target="_blank">' . escape($row['item_name']) . '</a></td>';
                    $report_html .= '<td><strong>' . $row['total_quantity_sold'] . '</strong></td>';
                    $report_html .= '<td>' . formatPrice($row['total_revenue_from_item']) . '</td>';
                    $report_html .= '</tr>';
                }
            } else {
                $report_html .= '<tr><td colspan="3">No items sold in this period.</td></tr>';
            }
            $report_html .= '</tbody></table>';
            $stmt->close();
            break;
            
        // --- 4. Top Sellers ---
        case 'top_sellers':
            $report_title = "Top Sellers";
            $sql = "
                SELECT
                    u.user_id, u.first_name, u.last_name, u.email,
                    COUNT(t.transaction_id) AS total_sales_count,
                    SUM(t.purchase_price) AS total_revenue_from_seller
                FROM transactions t
                JOIN users u ON t.seller_id = u.user_id
                WHERE
                    t.transaction_status = 'completed'
                    AND t.created_at BETWEEN ? AND ?
                GROUP BY u.user_id, u.first_name, u.last_name, u.email
                ORDER BY total_revenue_from_seller DESC
                LIMIT 20
            ";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $results = $stmt->get_result();
            
            $report_html = '<table class="data-table"><thead><tr><th>Seller Name</th><th>Email</th><th>Sales Count</th><th>Total Revenue</th></tr></thead><tbody>';
            if ($results->num_rows > 0) {
                while ($row = $results->fetch_assoc()) {
                    $report_html .= '<tr>';
                    $report_html .= '<td><a href="edit_user.php?id=' . $row['user_id'] . '">' . escape($row['first_name'] . ' ' . $row['last_name']) . '</a></td>';
                    $report_html .= '<td>' . escape($row['email']) . '</td>';
                    $report_html .= '<td>' . $row['total_sales_count'] . '</td>';
                    $report_html .= '<td><strong>' . formatPrice($row['total_revenue_from_seller']) . '</strong></td>';
                    $report_html .= '</tr>';
                }
            } else {
                $report_html .= '<tr><td colspan="4">No sellers had sales in this period.</td></tr>';
            }
            $report_html .= '</tbody></table>';
            $stmt->close();
            break;
    }
}
?>

<h1>Reports</h1>
<p>This section is for generating sales and usage reports.</p>

<div class="report-generator-form" style="background-color: #fff; padding: 2rem; border-radius: var(--border-radius); box-shadow: var(--box-shadow);">
    <form action="reports.php" method="POST">
        <div class="form-group">
            <label for="report_type">Report Type:</label>
            <select name="report_type" id="report_type" required>
                <option value="">-- Select a Report --</option>
                <option value="sales_summary" <?php echo ($report_type == 'sales_summary') ? 'selected' : ''; ?>>Sales Summary</option>
                <option value="user_registrations" <?php echo ($report_type == 'user_registrations') ? 'selected' : ''; ?>>User Registrations</option>
                <option value="top_items" <?php echo ($report_type == 'top_items') ? 'selected' : ''; ?>>Top Items</option>
                <!-- ** ADDED "Top Sellers" from TODO ** -->
                <option value="top_sellers" <?php echo ($report_type == 'top_sellers') ? 'selected' : ''; ?>>Top Sellers</option>
            </select>
        </div>
        <div class="form-group-row">
            <div class="form-group">
                <label for="date_start">Start Date:</label>
                <input type="date" id="date_start" name="date_start" value="<?php echo escape($date_start); ?>">
            </div>
            <div class="form-group">
                <label for="date_end">End Date:</label>
                <input type="date" id="date_end" name="date_end" value="<?php echo escape($date_end); ?>">
            </div>
        </div>
        <div class="form-group">
            <button type="submit" class="btn btn-primary">Generate Report</button>
        </div>
    </form>
</div>

<div class="report-results" style="margin-top: 2rem;">
    <?php if (!empty($report_html)): ?>
        
        <h2>Report: <?php echo escape($report_title); ?></h2>
        <p><strong>Date Range:</strong> <?php echo escape($date_range_text); ?></p>
        <!-- REMOVED: Redundant wrapper div. The .data-table class in admin_style.css already handles overflow. -->
        <?php echo $report_html; // Display the generated table ?>

    <?php else: ?>

        <h2>Report Results</h2>
        <p>Please generate a report using the form above.</p>

    <?php endif; ?>
</div>

<?php
include_once(__DIR__ . '/includes/footer.php'); // Admin footer
?>