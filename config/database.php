<?php
// Database Configuration
// Update these values according to your MySQL/MariaDB setup
define('DB_HOST', 'localhost');
define('DB_PORT', '3307'); // MySQL port (updated to 3307)
define('DB_USER', 'root');
define('DB_PASS', ''); // Update with your MySQL password
define('DB_NAME', 'flc_governance_leadership');

// Create database connection
function getDBConnection() {
    try {
        // Try connecting with port specified
        $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
        
        if ($conn->connect_error) {
            // More detailed error message
            $error_msg = "Database connection failed!\n\n";
            $error_msg .= "Error: " . $conn->connect_error . "\n\n";
            $error_msg .= "Troubleshooting steps:\n";
            $error_msg .= "1. Make sure MySQL/MariaDB service is running\n";
            $error_msg .= "2. Check if the database '" . DB_NAME . "' exists\n";
            $error_msg .= "3. Verify database credentials in config/database.php\n";
            $error_msg .= "4. Check if MySQL is listening on port " . DB_PORT . "\n\n";
            $error_msg .= "Current settings:\n";
            $error_msg .= "- Host: " . DB_HOST . "\n";
            $error_msg .= "- Port: " . DB_PORT . "\n";
            $error_msg .= "- User: " . DB_USER . "\n";
            $error_msg .= "- Database: " . DB_NAME . "\n";
            
            throw new Exception($error_msg);
        }
        
        $conn->set_charset("utf8mb4");
        return $conn;
    } catch (Exception $e) {
        // Display error in a more user-friendly way
        die("<div style='font-family: Arial, sans-serif; padding: 20px; max-width: 800px; margin: 50px auto; border: 2px solid #dc3545; border-radius: 5px; background: #f8d7da; color: #721c24;'><h2 style='color: #dc3545;'>Database Connection Error</h2><pre style='white-space: pre-wrap;'>" . htmlspecialchars($e->getMessage()) . "</pre><p><strong>Need help?</strong> Run the database test script: <a href='test_connection.php'>test_connection.php</a></p></div>");
    }
}

// Close database connection
function closeDBConnection($conn) {
    if ($conn) {
        $conn->close();
    }
}
?>

