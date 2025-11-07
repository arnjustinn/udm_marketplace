<?php
/*
 * UDM Marketplace - Database Connection Test
 *
 * Visit this page (e.g., http://localhost/UDM_MARKETPLACE/test_db.php)
 * to verify your database connection settings in config/database.php.
 */

echo "<h1>Database Connection Test</h1>";

// Attempt to include the database configuration
try {
    require_once(__DIR__ . '/config/database.php');
    
    // $conn variable is created in database.php
    if ($conn) {
        echo "<p style='color: green; font-weight: bold;'>Success!</p>";
        echo "<p>Connected to the `<strong>" . $dbname . "</strong>` database on " . $servername . ".</p>";
        echo "<p>Server version: " . $conn->server_info . "</p>";
        
        // Try a simple query
        $result = $conn->query("SELECT DATABASE()");
        $db_name = $result->fetch_row()[0];
        echo "<p>Current database selected: <strong>" . $db_name . "</strong></p>";
        
        $conn->close();
    } else {
        echo "<p style='color: red; font-weight: bold;'>Failure.</p>";
        echo "<p>The variable '<strong>\$conn</strong>' was not created. Check `config/database.php`.</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red; font-weight: bold;'>An error occurred:</p>";
    echo "<pre>" . $e->getMessage() . "</pre>";
    echo "<p>Please check your settings in <strong>config/database.php</strong>.</p>";
}
?>