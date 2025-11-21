<?php
// Test Excel file upload and extraction
require_once 'config/database.php';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Excel Upload</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        pre {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            max-height: 400px;
            overflow-y: auto;
        }
    </style>
</head>
<body>
    <div class="container mt-5">
        <h1>Excel File Upload Test</h1>
        <p class="text-muted">Test if your Excel file can be uploaded and processed</p>
        
        <?php
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['test_file'])) {
            echo '<div class="alert alert-info">';
            echo '<h5>Upload Test Results</h5>';
            
            $file = $_FILES['test_file'];
            echo '<p><strong>File Name:</strong> ' . htmlspecialchars($file['name']) . '</p>';
            echo '<p><strong>File Size:</strong> ' . round($file['size'] / 1048576, 2) . ' MB</p>';
            echo '<p><strong>File Type:</strong> ' . htmlspecialchars($file['type']) . '</p>';
            echo '<p><strong>Upload Error Code:</strong> ' . $file['error'] . '</p>';
            
            if ($file['error'] == UPLOAD_ERR_OK) {
                $upload_dir = 'uploads/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $upload_path = $upload_dir . 'test_' . time() . '_' . $file['name'];
                
                if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                    echo '<div class="alert alert-success">File uploaded successfully!</div>';
                    
                    // Try to extract data
                    $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                    $data_text = '';
                    
                    if ($file_ext == 'csv') {
                        if (($handle = fopen($upload_path, "r")) !== FALSE) {
                            $row_count = 0;
                            while (($row = fgetcsv($handle, 1000, ",")) !== FALSE) {
                                $row_count++;
                                if ($row_count <= 10) {
                                    $data_text .= implode(" | ", $row) . "\n";
                                }
                            }
                            fclose($handle);
                            echo '<p><strong>CSV Rows Found:</strong> ' . $row_count . '</p>';
                        }
                    } elseif (in_array($file_ext, ['xlsx', 'xls'])) {
                        echo '<p><strong>Attempting Excel extraction...</strong></p>';
                        
                        if (class_exists('ZipArchive')) {
                            echo '<p class="text-success">✓ ZipArchive class is available</p>';
                            $zip = new ZipArchive();
                            if ($zip->open($upload_path) === TRUE) {
                                echo '<p class="text-success">✓ Excel file opened successfully</p>';
                                
                                // Check for shared strings
                                $shared_strings = $zip->getFromName('xl/sharedStrings.xml');
                                if ($shared_strings) {
                                    preg_match_all('/<t[^>]*>([^<]+)<\/t>/', $shared_strings, $matches);
                                    echo '<p><strong>Shared Strings Found:</strong> ' . count($matches[1]) . '</p>';
                                    if (!empty($matches[1])) {
                                        $data_text = "First 20 shared strings:\n" . implode("\n", array_slice($matches[1], 0, 20));
                                    }
                                } else {
                                    echo '<p class="text-warning">⚠ Shared strings not found</p>';
                                }
                                
                                // Check worksheets
                                $sheet_count = 0;
                                for ($i = 0; $i < $zip->numFiles; $i++) {
                                    $entry_name = $zip->getNameIndex($i);
                                    if (preg_match('/^xl\/worksheets\/sheet\d+\.xml$/', $entry_name)) {
                                        $sheet_count++;
                                    }
                                }
                                echo '<p><strong>Worksheets Found:</strong> ' . $sheet_count . '</p>';
                                
                                $zip->close();
                            } else {
                                echo '<p class="text-danger">✗ Could not open Excel file</p>';
                            }
                        } else {
                            echo '<p class="text-warning">⚠ ZipArchive class not available</p>';
                        }
                    }
                    
                    if (!empty($data_text)) {
                        echo '<h6>Sample Data (first 10 rows):</h6>';
                        echo '<pre>' . htmlspecialchars($data_text) . '</pre>';
                    }
                    
                    // Clean up
                    @unlink($upload_path);
                } else {
                    echo '<div class="alert alert-danger">Failed to move uploaded file</div>';
                }
            } else {
                $error_messages = [
                    UPLOAD_ERR_INI_SIZE => "File exceeds upload_max_filesize (" . ini_get('upload_max_filesize') . ")",
                    UPLOAD_ERR_FORM_SIZE => "File exceeds MAX_FILE_SIZE",
                    UPLOAD_ERR_PARTIAL => "File was only partially uploaded",
                    UPLOAD_ERR_NO_FILE => "No file was uploaded",
                    UPLOAD_ERR_NO_TMP_DIR => "Missing temporary folder",
                    UPLOAD_ERR_CANT_WRITE => "Failed to write file to disk",
                    UPLOAD_ERR_EXTENSION => "File upload stopped by extension"
                ];
                echo '<div class="alert alert-danger">';
                echo '<strong>Upload Error:</strong> ' . ($error_messages[$file['error']] ?? "Unknown error");
                echo '</div>';
            }
            
            echo '</div>';
        }
        ?>
        
        <form method="POST" enctype="multipart/form-data" class="mt-4">
            <div class="mb-3">
                <label class="form-label">Upload Your Excel File to Test</label>
                <input type="file" name="test_file" class="form-control" accept=".xlsx,.xls,.csv">
                <small class="text-muted">This will test if your file can be uploaded and if data can be extracted</small>
            </div>
            <button type="submit" class="btn btn-primary">Test Upload</button>
        </form>
        
        <div class="mt-4">
            <h5>Current PHP Settings</h5>
            <ul>
                <li><strong>upload_max_filesize:</strong> <?php echo ini_get('upload_max_filesize'); ?> (Recommended: 1GB)</li>
                <li><strong>post_max_size:</strong> <?php echo ini_get('post_max_size'); ?> (Recommended: 1GB)</li>
                <li><strong>max_execution_time:</strong> <?php echo ini_get('max_execution_time'); ?> seconds (Recommended: 3600 for large files)</li>
                <li><strong>memory_limit:</strong> <?php echo ini_get('memory_limit'); ?> (Recommended: 1GB)</li>
                <li><strong>ZipArchive:</strong> <?php echo class_exists('ZipArchive') ? '✓ Available' : '✗ Not Available'; ?></li>
            </ul>
        </div>
        
        <div class="alert alert-warning mt-4">
            <h6>If Upload Fails:</h6>
            <ol>
                <li>Check the error message above</li>
                <li>If file is too large, save as CSV format instead</li>
                <li>Check <a href="phpinfo_check.php">PHP Configuration</a></li>
                <li>Try a smaller test file first</li>
            </ol>
        </div>
    </div>
</body>
</html>

