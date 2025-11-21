<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Connection Test</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 900px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #0d6efd;
            border-bottom: 3px solid #0d6efd;
            padding-bottom: 10px;
        }
        .success {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 5px;
            margin: 15px 0;
            border-left: 4px solid #28a745;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 5px;
            margin: 15px 0;
            border-left: 4px solid #dc3545;
        }
        .info {
            background: #d1ecf1;
            color: #0c5460;
            padding: 15px;
            border-radius: 5px;
            margin: 15px 0;
            border-left: 4px solid #17a2b8;
        }
        .warning {
            background: #fff3cd;
            color: #856404;
            padding: 15px;
            border-radius: 5px;
            margin: 15px 0;
            border-left: 4px solid #ffc107;
        }
        pre {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 4px;
            overflow-x: auto;
        }
        .step {
            margin: 20px 0;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 5px;
        }
        .step h3 {
            margin-top: 0;
            color: #0d6efd;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Database Connection Test</h1>
        
        <?php
        require_once 'config/database.php';
        
        echo "<div class='info'>";
        echo "<strong>Current Configuration:</strong><br>";
        echo "Host: " . DB_HOST . "<br>";
        echo "Port: " . DB_PORT . "<br>";
        echo "User: " . DB_USER . "<br>";
        echo "Database: " . DB_NAME . "<br>";
        echo "Password: " . (DB_PASS ? "***" : "(empty)") . "<br>";
        echo "</div>";
        
        // Test 1: Check if MySQL extension is loaded
        echo "<div class='step'>";
        echo "<h3>Test 1: PHP MySQL Extension</h3>";
        if (extension_loaded('mysqli')) {
            echo "<div class='success'>✓ MySQLi extension is loaded</div>";
        } else {
            echo "<div class='error'>✗ MySQLi extension is NOT loaded. Please install php-mysqli extension.</div>";
        }
        echo "</div>";
        
        // Test 2: Try to connect to MySQL server (without database)
        echo "<div class='step'>";
        echo "<h3>Test 2: MySQL Server Connection</h3>";
        try {
            $test_conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, '', DB_PORT);
            
            if ($test_conn->connect_error) {
                echo "<div class='error'>";
                echo "✗ Cannot connect to MySQL server<br>";
                echo "<strong>Error:</strong> " . $test_conn->connect_error . "<br><br>";
                echo "<strong>Possible causes:</strong><br>";
                echo "1. MySQL/MariaDB service is not running<br>";
                echo "2. Wrong host or port number<br>";
                echo "3. Firewall is blocking the connection<br>";
                echo "4. MySQL is not configured to accept connections<br><br>";
                echo "<strong>Solutions:</strong><br>";
                echo "• On Windows: Check if MySQL service is running in Services (services.msc)<br>";
                echo "• On XAMPP: Start MySQL from XAMPP Control Panel<br>";
                echo "• On WAMP: Start MySQL from WAMP menu<br>";
                echo "• Check if MySQL is running: <code>netstat -an | findstr 3306</code> (Windows) or <code>netstat -an | grep 3306</code> (Linux/Mac)<br>";
                echo "</div>";
            } else {
                echo "<div class='success'>✓ Successfully connected to MySQL server</div>";
                echo "<div class='info'>MySQL Server Version: " . $test_conn->server_info . "</div>";
                $test_conn->close();
            }
        } catch (mysqli_sql_exception $e) {
            echo "<div class='error'>";
            echo "✗ Cannot connect to MySQL server<br>";
            echo "<strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "<br><br>";
            echo "<strong>Possible causes:</strong><br>";
            echo "1. MySQL/MariaDB service is not running<br>";
            echo "2. Wrong host or port number<br>";
            echo "3. Firewall is blocking the connection<br>";
            echo "4. MySQL is not configured to accept connections<br><br>";
            echo "<strong>Solutions:</strong><br>";
            echo "• On Windows: Check if MySQL service is running in Services (services.msc)<br>";
            echo "• On XAMPP: Start MySQL from XAMPP Control Panel<br>";
            echo "• On WAMP: Start MySQL from WAMP menu<br>";
            echo "• Check if MySQL is running: <code>netstat -an | findstr 3306</code> (Windows) or <code>netstat -an | grep 3306</code> (Linux/Mac)<br>";
            echo "</div>";
        }
        echo "</div>";
        
        // Test 3: Check if database exists
        echo "<div class='step'>";
        echo "<h3>Test 3: Database Existence</h3>";
        try {
            $db_check = @new mysqli(DB_HOST, DB_USER, DB_PASS, '', DB_PORT);
            
            if (!$db_check->connect_error) {
                $result = $db_check->query("SHOW DATABASES LIKE '" . DB_NAME . "'");
                if ($result && $result->num_rows > 0) {
                    echo "<div class='success'>✓ Database '" . DB_NAME . "' exists</div>";
                } else {
                    echo "<div class='warning'>";
                    echo "⚠ Database '" . DB_NAME . "' does not exist<br><br>";
                    echo "<strong>Solution:</strong> Import the database schema:<br>";
                    echo "<pre>mysql -u " . DB_USER . " -p < database/schema.sql</pre>";
                    echo "Or create it manually and import the schema.sql file.";
                    echo "</div>";
                }
                $db_check->close();
            } else {
                echo "<div class='error'>Cannot check database existence: " . htmlspecialchars($db_check->connect_error) . "</div>";
            }
        } catch (mysqli_sql_exception $e) {
            echo "<div class='error'>Cannot check database existence: " . htmlspecialchars($e->getMessage()) . "</div>";
        }
        echo "</div>";
        
        // Test 4: Try full connection
        echo "<div class='step'>";
        echo "<h3>Test 4: Full Database Connection</h3>";
        try {
            $full_conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
            
            if ($full_conn->connect_error) {
                echo "<div class='error'>";
                echo "✗ Cannot connect to database '" . DB_NAME . "'<br>";
                echo "<strong>Error:</strong> " . $full_conn->connect_error . "<br><br>";
                echo "<strong>Possible causes:</strong><br>";
                echo "1. Database does not exist (see Test 3)<br>";
                echo "2. User does not have permission to access the database<br>";
                echo "3. Wrong database name in config/database.php<br>";
                echo "</div>";
            } else {
                echo "<div class='success'>✓ Successfully connected to database '" . DB_NAME . "'</div>";
                
                // Check if tables exist
                $tables_result = $full_conn->query("SHOW TABLES");
                if ($tables_result && $tables_result->num_rows > 0) {
                    echo "<div class='success'>✓ Database has " . $tables_result->num_rows . " table(s)</div>";
                    echo "<div class='info'>";
                    echo "<strong>Tables found:</strong><br>";
                    while ($row = $tables_result->fetch_array()) {
                        echo "• " . $row[0] . "<br>";
                    }
                    echo "</div>";
                } else {
                    echo "<div class='warning'>⚠ Database exists but has no tables. Please import database/schema.sql</div>";
                }
                
                $full_conn->close();
            }
        } catch (mysqli_sql_exception $e) {
            echo "<div class='error'>";
            echo "✗ Cannot connect to database '" . DB_NAME . "'<br>";
            echo "<strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "<br><br>";
            echo "<strong>Possible causes:</strong><br>";
            echo "1. Database does not exist (see Test 3)<br>";
            echo "2. User does not have permission to access the database<br>";
            echo "3. Wrong database name in config/database.php<br>";
            echo "4. MySQL/MariaDB service is not running<br>";
            echo "</div>";
        }
        echo "</div>";
        
        // Test 5: Check common ports
        echo "<div class='step'>";
        echo "<h3>Test 5: Port Availability</h3>";
        // Check configured port first, then common alternatives
        $ports_to_check = [DB_PORT, 3306, 3307, 3308];
        $ports_to_check = array_unique($ports_to_check); // Remove duplicates
        $found_port = false;
        
        foreach ($ports_to_check as $port) {
            try {
                $test_port = @new mysqli(DB_HOST, DB_USER, DB_PASS, '', $port);
                if ($test_port && !$test_port->connect_error) {
                    echo "<div class='success'>✓ MySQL is accessible on port $port</div>";
                    $found_port = true;
                    $test_port->close();
                    break;
                }
            } catch (mysqli_sql_exception $e) {
                // Silently continue to next port
                continue;
            } catch (Exception $e) {
                // Silently continue to next port
                continue;
            }
        }
        
        if (!$found_port) {
            echo "<div class='warning'>⚠ Could not connect on any of the tested ports: " . implode(', ', $ports_to_check) . "</div>";
            echo "<div class='info'>Make sure MySQL is running and check your port configuration in config/database.php</div>";
        } elseif (!in_array(DB_PORT, array_slice($ports_to_check, 0, 1))) {
            echo "<div class='info'>Note: Your configured port is " . DB_PORT . ", but MySQL is accessible on a different port.</div>";
        }
        echo "</div>";
        ?>
        
        <div class="step">
            <h3>Quick Fixes</h3>
            <div class="info">
                <strong>If using XAMPP:</strong><br>
                1. Open XAMPP Control Panel<br>
                2. Click "Start" next to MySQL<br>
                3. Wait for it to turn green<br>
                4. Refresh this page<br><br>
                
                <strong>If using WAMP:</strong><br>
                1. Click WAMP icon in system tray<br>
                2. Go to MySQL → Service → Start/Resume Service<br>
                3. Refresh this page<br><br>
                
                <strong>If using standalone MySQL:</strong><br>
                1. Open Services (Windows: services.msc)<br>
                2. Find "MySQL" or "MariaDB" service<br>
                3. Right-click → Start<br>
                4. Refresh this page<br><br>
                
                <strong>If database doesn't exist:</strong><br>
                1. Open phpMyAdmin or MySQL command line<br>
                2. Import the file: <code>database/schema.sql</code><br>
                3. Or run: <code>mysql -u root -p < database/schema.sql</code>
            </div>
        </div>
        
        <div style="margin-top: 30px; text-align: center;">
            <a href="index.php" style="padding: 10px 20px; background: #0d6efd; color: white; text-decoration: none; border-radius: 5px;">Go to Dashboard</a>
            <a href="test_connection.php" style="padding: 10px 20px; background: #6c757d; color: white; text-decoration: none; border-radius: 5px; margin-left: 10px;">Refresh Test</a>
        </div>
    </div>
</body>
</html>

