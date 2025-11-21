<?php
require_once 'config/database.php';

// Simple connection check
$status = [];
$status['connected'] = false;
$status['message'] = '';
$status['details'] = [];

try {
    $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
    
    if ($conn->connect_error) {
        $status['connected'] = false;
        $status['message'] = "Connection Failed: " . $conn->connect_error;
        $status['details'] = [
            'host' => DB_HOST,
            'port' => DB_PORT,
            'user' => DB_USER,
            'database' => DB_NAME,
            'error' => $conn->connect_error
        ];
    } else {
        $status['connected'] = true;
        $status['message'] = "Successfully Connected!";
        $status['details'] = [
            'host' => DB_HOST,
            'port' => DB_PORT,
            'user' => DB_USER,
            'database' => DB_NAME,
            'server_version' => $conn->server_info,
            'client_version' => $conn->client_info
        ];
        
        // Check if tables exist
        $tables_result = $conn->query("SHOW TABLES");
        if ($tables_result) {
            $status['tables_count'] = $tables_result->num_rows;
            $status['tables'] = [];
            while ($row = $tables_result->fetch_array()) {
                $status['tables'][] = $row[0];
            }
        }
        
        $conn->close();
    }
} catch (Exception $e) {
    $status['connected'] = false;
    $status['message'] = "Exception: " . $e->getMessage();
}

// Return JSON for AJAX or display HTML
if (isset($_GET['json'])) {
    header('Content-Type: application/json');
    echo json_encode($status);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connection Status</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 600px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .status-box {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        .success {
            color: #28a745;
            font-size: 48px;
            margin: 20px 0;
        }
        .error {
            color: #dc3545;
            font-size: 48px;
            margin: 20px 0;
        }
        .message {
            font-size: 20px;
            margin: 20px 0;
            font-weight: bold;
        }
        .details {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
            text-align: left;
        }
        .details h3 {
            margin-top: 0;
            color: #0d6efd;
        }
        .details table {
            width: 100%;
        }
        .details td {
            padding: 8px;
            border-bottom: 1px solid #dee2e6;
        }
        .details td:first-child {
            font-weight: bold;
            width: 40%;
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            margin: 10px;
            background: #0d6efd;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }
        .btn:hover {
            background: #0b5ed7;
        }
        .btn-success {
            background: #28a745;
        }
        .btn-success:hover {
            background: #218838;
        }
    </style>
</head>
<body>
    <div class="status-box">
        <?php if ($status['connected']): ?>
            <div class="success">✓</div>
            <div class="message" style="color: #28a745;"><?php echo $status['message']; ?></div>
            
            <div class="details">
                <h3>Connection Details</h3>
                <table>
                    <tr>
                        <td>Host:</td>
                        <td><?php echo htmlspecialchars($status['details']['host']); ?></td>
                    </tr>
                    <tr>
                        <td>Port:</td>
                        <td><?php echo htmlspecialchars($status['details']['port']); ?></td>
                    </tr>
                    <tr>
                        <td>User:</td>
                        <td><?php echo htmlspecialchars($status['details']['user']); ?></td>
                    </tr>
                    <tr>
                        <td>Database:</td>
                        <td><?php echo htmlspecialchars($status['details']['database']); ?></td>
                    </tr>
                    <tr>
                        <td>Server Version:</td>
                        <td><?php echo htmlspecialchars($status['details']['server_version']); ?></td>
                    </tr>
                    <?php if (isset($status['tables_count'])): ?>
                    <tr>
                        <td>Tables Found:</td>
                        <td><?php echo $status['tables_count']; ?> table(s)</td>
                    </tr>
                    <?php endif; ?>
                </table>
                
                <?php if (isset($status['tables']) && !empty($status['tables'])): ?>
                <h3 style="margin-top: 20px;">Database Tables</h3>
                <ul>
                    <?php foreach ($status['tables'] as $table): ?>
                    <li><?php echo htmlspecialchars($table); ?></li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
            
            <div style="margin-top: 30px;">
                <a href="index.php" class="btn btn-success">Go to Dashboard</a>
                <a href="check_connection.php" class="btn">Refresh Status</a>
            </div>
        <?php else: ?>
            <div class="error">✗</div>
            <div class="message" style="color: #dc3545;"><?php echo $status['message']; ?></div>
            
            <div class="details">
                <h3>Current Configuration</h3>
                <table>
                    <tr>
                        <td>Host:</td>
                        <td><?php echo htmlspecialchars($status['details']['host'] ?? DB_HOST); ?></td>
                    </tr>
                    <tr>
                        <td>Port:</td>
                        <td><?php echo htmlspecialchars($status['details']['port'] ?? DB_PORT); ?></td>
                    </tr>
                    <tr>
                        <td>User:</td>
                        <td><?php echo htmlspecialchars($status['details']['user'] ?? DB_USER); ?></td>
                    </tr>
                    <tr>
                        <td>Database:</td>
                        <td><?php echo htmlspecialchars($status['details']['database'] ?? DB_NAME); ?></td>
                    </tr>
                    <?php if (isset($status['details']['error'])): ?>
                    <tr>
                        <td>Error:</td>
                        <td style="color: #dc3545;"><?php echo htmlspecialchars($status['details']['error']); ?></td>
                    </tr>
                    <?php endif; ?>
                </table>
            </div>
            
            <div style="margin-top: 30px;">
                <a href="test_connection.php" class="btn">Run Detailed Test</a>
                <a href="check_connection.php" class="btn">Refresh Status</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>

