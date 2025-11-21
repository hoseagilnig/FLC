<?php
// Quick check for PHP configuration and available extensions
header('Content-Type: text/plain');

echo "PHP Configuration Check\n";
echo "=======================\n\n";

echo "PHP Version: " . phpversion() . "\n";
echo "Memory Limit: " . ini_get('memory_limit') . "\n";
echo "Upload Max Filesize: " . ini_get('upload_max_filesize') . "\n";
echo "Post Max Size: " . ini_get('post_max_size') . "\n";
echo "Max Execution Time: " . ini_get('max_execution_time') . " seconds\n";
echo "Max Input Time: " . ini_get('max_input_time') . " seconds\n\n";

echo "Required Extensions:\n";
echo "===================\n";
echo "MySQLi: " . (extension_loaded('mysqli') ? "✓ Loaded" : "✗ NOT Loaded") . "\n";
echo "ZipArchive: " . (class_exists('ZipArchive') ? "✓ Available" : "✗ NOT Available") . "\n";
echo "zip_open: " . (function_exists('zip_open') ? "✓ Available" : "✗ NOT Available") . "\n";
echo "mbstring: " . (extension_loaded('mbstring') ? "✓ Loaded" : "✗ NOT Loaded") . "\n\n";

echo "File Upload Settings:\n";
echo "====================\n";
echo "file_uploads: " . (ini_get('file_uploads') ? "Enabled" : "Disabled") . "\n";
echo "upload_tmp_dir: " . (ini_get('upload_tmp_dir') ?: 'Default') . "\n\n";

echo "Recommendations:\n";
echo "================\n";
if (!class_exists('ZipArchive') && !function_exists('zip_open')) {
    echo "⚠ WARNING: ZipArchive or zip_open not available. Excel file extraction may be limited.\n";
    echo "   Consider installing php-zip extension.\n\n";
}

if (ini_get('upload_max_filesize') < '1024M') {
    echo "⚠ WARNING: upload_max_filesize is less than 1GB. Very large files may fail.\n";
    echo "   Consider increasing in php.ini or .htaccess\n\n";
}

if (ini_get('memory_limit') < '1024M') {
    echo "⚠ WARNING: memory_limit is less than 1GB. Very large file processing may fail.\n";
    echo "   Consider increasing in php.ini or .htaccess\n\n";
}

echo "\nFor best Excel file support, ensure:\n";
echo "1. ZipArchive class is available (php-zip extension)\n";
echo "2. Memory limit is at least 1GB (1024M)\n";
echo "3. Upload max filesize is at least 1GB (1024M)\n";
echo "4. Max execution time is at least 3600 seconds (60 minutes) for very large files\n";
?>

