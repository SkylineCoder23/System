<?php
// Quick database connection test
require_once 'config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    if ($db) {
        echo "<h2 style='color: green;'>✅ Database Connection Successful!</h2>";
        echo "<p>You can now run the Skyline Techworks application.</p>";
        echo "<p><a href='login.php'>Go to Login Page</a></p>";
    } else {
        echo "<h2 style='color: red;'>❌ Database Connection Failed!</h2>";
        echo "<p>Please check your database configuration in config/database.php</p>";
    }
} catch (Exception $e) {
    echo "<h2 style='color: red;'>❌ Error: " . $e->getMessage() . "</h2>";
    echo "<p>Please check your database settings and ensure MySQL is running.</p>";
}
?>
