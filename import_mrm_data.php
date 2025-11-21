<?php
require_once 'config/database.php';

$conn = getDBConnection();

// Get all programs (not just MRM - support all programs)
$programs_result = $conn->query("SELECT * FROM programs WHERE is_active = 1");
$all_programs_db = [];
while ($row = $programs_result->fetch_assoc()) {
    $all_programs_db[$row['program_code']] = $row;
}

// Default to MRM if exists, but system will handle all programs
$mrm_program = isset($all_programs_db['MRM']) ? $all_programs_db['MRM'] : null;

$import_results = [
    'students' => 0,
    'units' => 0,
    'results' => 0,
    'enrollments' => 0,
    'errors' => [],
    'messages' => []
];

// Function to read CSV file
function readCSV($file_path) {
    $data = [];
    if (($handle = fopen($file_path, "r")) !== FALSE) {
        while (($row = fgetcsv($handle, 1000, ",")) !== FALSE) {
            $data[] = $row;
        }
        fclose($handle);
    }
    return $data;
}

// Function to read Excel-like text file (tab-separated)
function readTextFile($file_path) {
    $data = [];
    $lines = file($file_path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        // Try tab-separated first, then space-separated
        $row = preg_split('/\t+/', $line);
        if (count($row) == 1) {
            $row = preg_split('/\s{2,}/', $line); // Multiple spaces
        }
        $data[] = $row;
    }
    return $data;
}

// Function to extract data from file content
function extractDataFromContent($content) {
    $lines = array_filter(array_map('trim', explode("\n", $content)));
    return $lines;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['import_data'])) {
    $data_text = '';
    
    // Handle file upload
    if (isset($_FILES['data_file']) && $_FILES['data_file']['error'] == UPLOAD_ERR_OK) {
        // Check file size
        $file_size = $_FILES['data_file']['size'];
        $file_size_mb = round($file_size / 1048576, 2);
        $import_results['messages'][] = "File uploaded successfully. Size: {$file_size_mb}MB";
        $upload_dir = 'uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_name = $_FILES['data_file']['name'];
        $file_tmp = $_FILES['data_file']['tmp_name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        // Validate file type
        $allowed_extensions = ['csv', 'txt', 'xlsx', 'xls', 'doc', 'docx', 'ppt', 'pptx'];
        if (!in_array($file_ext, $allowed_extensions)) {
            $import_results['errors'][] = "Invalid file type. Allowed: CSV, TXT, XLSX, XLS, DOC, DOCX, PPT, PPTX";
        } elseif ($file_size > 1073741824) { // 1GB
            $import_results['errors'][] = "File is too large ({$file_size_mb}MB). Maximum allowed: 1024MB (1GB). Please save as CSV format or split the file.";
        } else {
            $upload_path = $upload_dir . uniqid() . '_' . $file_name;
            
            if (move_uploaded_file($file_tmp, $upload_path)) {
                // Read file based on extension
                if ($file_ext == 'csv') {
                    $import_results['messages'][] = "Reading CSV file...";
                    $file_data = readCSV($upload_path);
                    // Convert to text format for processing
                    foreach ($file_data as $row) {
                        if (!empty($row)) {
                            $data_text .= implode("\t", $row) . "\n";
                        }
                    }
                    $import_results['messages'][] = "CSV file read successfully. Extracted " . count($file_data) . " rows.";
                } elseif ($file_ext == 'txt') {
                    $import_results['messages'][] = "Reading text file...";
                    $data_text = file_get_contents($upload_path);
                    $import_results['messages'][] = "Text file read successfully.";
                } elseif (in_array($file_ext, ['xlsx', 'xls'])) {
                    $import_results['messages'][] = "Extracting data from Excel file with multiple sheets... This may take a moment for large files.";
                    // For Excel files - process each sheet separately
                    $sheets_data = [];
                    $shared_strings_map = [];
                    
                    if (class_exists('ZipArchive')) {
                        // Use ZipArchive for better performance with large files
                        $zip = new ZipArchive();
                        if ($zip->open($upload_path) === TRUE) {
                            // First, extract shared strings (XLSX) - this contains all text values
                            $shared_strings = $zip->getFromName('xl/sharedStrings.xml');
                            if ($shared_strings) {
                                // Extract all text values and create a map
                                preg_match_all('/<si><t[^>]*>([^<]+)<\/t><\/si>/', $shared_strings, $string_matches);
                                if (!empty($string_matches[1])) {
                                    foreach ($string_matches[1] as $idx => $str) {
                                        $shared_strings_map[$idx] = html_entity_decode($str, ENT_QUOTES, 'UTF-8');
                                    }
                                }
                            }
                            
                            // Get sheet names from workbook
                            $workbook = $zip->getFromName('xl/workbook.xml');
                            $sheet_names = [];
                            if ($workbook) {
                                preg_match_all('/<sheet[^>]*name="([^"]+)"[^>]*sheetId="(\d+)"/', $workbook, $sheet_info);
                                if (!empty($sheet_info[1])) {
                                    foreach ($sheet_info[1] as $idx => $name) {
                                        $sheet_id = $sheet_info[2][$idx];
                                        $sheet_names[$sheet_id] = $name;
                                    }
                                }
                            }
                            
                            // Process all worksheets to get cell data - process each sheet separately
                            $sheet_files = [];
                            for ($i = 0; $i < $zip->numFiles; $i++) {
                                $entry_name = $zip->getNameIndex($i);
                                if (preg_match('/^xl\/worksheets\/sheet(\d+)\.xml$/', $entry_name, $sheet_match)) {
                                    $sheet_num = $sheet_match[1];
                                    $sheet_name = isset($sheet_names[$sheet_num]) ? $sheet_names[$sheet_num] : "Sheet$sheet_num";
                                    $sheet_files[$sheet_num] = ['file' => $entry_name, 'name' => $sheet_name];
                                }
                            }
                            
                            // Process each sheet separately
                            foreach ($sheet_files as $sheet_num => $sheet_info) {
                                $sheet_file = $sheet_info['file'];
                                $sheet_name = $sheet_info['name'];
                                $import_results['messages'][] = "Processing sheet: $sheet_name";
                                
                                $sheet_content = $zip->getFromName($sheet_file);
                                $sheet_text = '';
                                
                                if ($sheet_content) {
                                    // Extract cell references and values with shared string references
                                    preg_match_all('/<c[^>]*r="([^"]+)"[^>]*t="s"[^>]*><v>(\d+)<\/v><\/c>/', $sheet_content, $shared_refs);
                                    if (!empty($shared_refs[2])) {
                                        foreach ($shared_refs[2] as $ref_idx => $str_idx) {
                                            if (isset($shared_strings_map[intval($str_idx)])) {
                                                $sheet_text .= $shared_strings_map[intval($str_idx)] . "\n";
                                            }
                                        }
                                    }
                                    
                                    // Extract direct values
                                    preg_match_all('/<c[^>]*><v>([^<]+)<\/v><\/c>/', $sheet_content, $direct_vals);
                                    if (!empty($direct_vals[1])) {
                                        foreach ($direct_vals[1] as $val) {
                                            if (strlen($val) > 0 && !is_numeric($val)) {
                                                $sheet_text .= html_entity_decode($val, ENT_QUOTES, 'UTF-8') . "\n";
                                            }
                                        }
                                    }
                                    
                                    // Extract inline strings
                                    preg_match_all('/<is><t[^>]*>([^<]+)<\/t><\/is>/', $sheet_content, $inline_strings);
                                    if (!empty($inline_strings[1])) {
                                        foreach ($inline_strings[1] as $str) {
                                            $decoded = html_entity_decode($str, ENT_QUOTES, 'UTF-8');
                                            if (strlen($decoded) > 1) {
                                                $sheet_text .= $decoded . "\n";
                                            }
                                        }
                                    }
                                    
                                    // Store sheet data with sheet name
                                    if (!empty($sheet_text)) {
                                        $sheets_data[$sheet_name] = $sheet_text;
                                        $import_results['messages'][] = "Extracted data from $sheet_name: " . strlen($sheet_text) . " characters";
                                    }
                                }
                            }
                            
                            // Combine all sheets data
                            $data_text = implode("\n---SHEET_SEPARATOR---\n", array_map(function($name, $content) {
                                return "===SHEET: $name===\n$content";
                            }, array_keys($sheets_data), $sheets_data));
                            
                            $import_results['messages'][] = "Processed " . count($sheets_data) . " sheets from Excel file.";
                            
                            $zip->close();
                        }
                    } elseif (function_exists('zip_open')) {
                        // Fallback to zip_open
                        $zip = zip_open($upload_path);
                        if ($zip) {
                            while ($entry = zip_read($zip)) {
                                $entry_name = zip_entry_name($entry);
                                if ($entry_name == 'xl/sharedStrings.xml') {
                                    zip_entry_open($zip, $entry);
                                    $content = zip_entry_read($entry, zip_entry_filesize($entry));
                                    // Extract all text
                                    preg_match_all('/<t[^>]*>([^<]+)<\/t>/', $content, $matches);
                                    if (!empty($matches[1])) {
                                        foreach ($matches[1] as $str) {
                                            $data_text .= html_entity_decode($str, ENT_QUOTES, 'UTF-8') . "\n";
                                        }
                                    }
                                    zip_entry_close($entry);
                                } elseif (preg_match('/^xl\/worksheets\/sheet\d+\.xml$/', $entry_name)) {
                                    zip_entry_open($zip, $entry);
                                    $content = zip_entry_read($entry, zip_entry_filesize($entry));
                                    // Extract cell values and inline strings
                                    preg_match_all('/<v>([^<]+)<\/v>|<is><t[^>]*>([^<]+)<\/t><\/is>/', $content, $matches);
                                    if (!empty($matches[1]) || !empty($matches[2])) {
                                        $all_matches = array_merge(array_filter($matches[1]), array_filter($matches[2]));
                                        foreach ($all_matches as $val) {
                                            if (strlen($val) > 0) {
                                                $data_text .= html_entity_decode($val, ENT_QUOTES, 'UTF-8') . "\n";
                                            }
                                        }
                                    }
                                    zip_entry_close($entry);
                                }
                            }
                            zip_close($zip);
                        }
                    }
                    
                    // If still empty, try reading as text (for XLS old format)
                    if (empty($data_text) || strlen($data_text) < 100) {
                        $import_results['messages'][] = "Trying alternative extraction method for Excel file...";
                        $raw_content = @file_get_contents($upload_path);
                        if ($raw_content) {
                            // Extract readable text from binary
                            $raw_content = preg_replace('/[\x00-\x08\x0B-\x0C\x0E-\x1F\x7F]/', ' ', $raw_content);
                            // Look for patterns
                            preg_match_all('/(Master|Bachelor|Diploma|Advanced Diploma)\s+of[^\x00-\x1F]{5,200}/i', $raw_content, $prog_matches);
                            preg_match_all('/Semester\s+(One|Two|Three|Four)[^\x00-\x1F]{0,200}/i', $raw_content, $sem_matches);
                            preg_match_all('/(RM\d{3}|[A-Z]{2,4}\d{3})[^\x00-\x1F]{5,100}/i', $raw_content, $unit_matches);
                            preg_match_all('/\d{4}\s+\d+\s+[A-Z\s]{2,30}\s+[A-Z\s\-]{2,30}\s+[MF]\s+[\d\sA-Z]{10,}/i', $raw_content, $student_matches);
                            
                            $all_matches = array_merge(
                                $prog_matches[0] ?? [],
                                $sem_matches[0] ?? [],
                                $unit_matches[0] ?? [],
                                $student_matches[0] ?? []
                            );
                            
                            if (!empty($all_matches)) {
                                $data_text = implode("\n", array_unique($all_matches));
                                $import_results['messages'][] = "Extracted " . count($all_matches) . " data patterns from Excel file.";
                            } else {
                                $import_results['errors'][] = "Could not extract data from Excel file. The file format may not be supported. Please try saving as CSV format.";
                            }
                    } else {
                        $import_results['errors'][] = "Could not read Excel file. File may be corrupted or in an unsupported format.";
                        }
                    } else {
                        if (!empty($sheets_data)) {
                            $total_chars = array_sum(array_map('strlen', $sheets_data));
                            $import_results['messages'][] = "Excel file extracted successfully. Processed " . count($sheets_data) . " sheets with " . $total_chars . " total characters of data.";
                        } else {
                            $import_results['messages'][] = "Excel file extracted successfully. Found " . strlen($data_text) . " characters of data.";
                        }
                    }
                } elseif (in_array($file_ext, ['docx', 'pptx'])) {
                    // DOCX and PPTX are ZIP archives containing XML files
                    $data_text = '';
                    if (class_exists('ZipArchive')) {
                        // Use ZipArchive class (more reliable)
                        $zip = new ZipArchive();
                        if ($zip->open($upload_path) === TRUE) {
                            // For DOCX: extract from word/document.xml
                            if ($file_ext == 'docx') {
                                $content = $zip->getFromName('word/document.xml');
                                if ($content) {
                                    // Extract text from XML, preserving structure
                                    $content = preg_replace('/<w:t[^>]*>([^<]+)<\/w:t>/', '$1', $content);
                                    $content = preg_replace('/<[^>]+>/', ' ', $content);
                                    $content = preg_replace('/\s+/', ' ', $content);
                                    $data_text = trim($content);
                                }
                            }
                            
                            // For PPTX: extract from all slides
                            if ($file_ext == 'pptx') {
                                $slide_files = [];
                                for ($i = 0; $i < $zip->numFiles; $i++) {
                                    $entry_name = $zip->getNameIndex($i);
                                    if (preg_match('/^ppt\/slides\/slide\d+\.xml$/', $entry_name)) {
                                        $slide_files[] = $entry_name;
                                    }
                                }
                                // Sort slides by number
                                sort($slide_files);
                                
                                foreach ($slide_files as $slide_file) {
                                    $content = $zip->getFromName($slide_file);
                                    if ($content) {
                                        // Extract text from XML
                                        $content = preg_replace('/<a:t[^>]*>([^<]+)<\/a:t>/', '$1', $content);
                                        $content = preg_replace('/<[^>]+>/', ' ', $content);
                                        $content = preg_replace('/\s+/', ' ', $content);
                                        $data_text .= trim($content) . "\n";
                                    }
                                }
                            }
                            $zip->close();
                        }
                    } elseif (function_exists('zip_open')) {
                        // Fallback to zip_open
                        $zip = zip_open($upload_path);
                        if ($zip) {
                            while ($entry = zip_read($zip)) {
                                $entry_name = zip_entry_name($entry);
                                
                                // For DOCX: extract from word/document.xml
                                if ($file_ext == 'docx' && $entry_name == 'word/document.xml') {
                                    zip_entry_open($zip, $entry);
                                    $content = zip_entry_read($entry, zip_entry_filesize($entry));
                                    // Extract text from XML, preserving structure
                                    $content = preg_replace('/<w:t[^>]*>([^<]+)<\/w:t>/', '$1', $content);
                                    $content = preg_replace('/<[^>]+>/', ' ', $content);
                                    $content = preg_replace('/\s+/', ' ', $content);
                                    $data_text = trim($content);
                                    zip_entry_close($entry);
                                }
                                
                                // For PPTX: extract from ppt/slides/slide*.xml
                                if ($file_ext == 'pptx' && preg_match('/^ppt\/slides\/slide\d+\.xml$/', $entry_name)) {
                                    zip_entry_open($zip, $entry);
                                    $content = zip_entry_read($entry, zip_entry_filesize($entry));
                                    // Extract text from XML
                                    $content = preg_replace('/<a:t[^>]*>([^<]+)<\/a:t>/', '$1', $content);
                                    $content = preg_replace('/<[^>]+>/', ' ', $content);
                                    $content = preg_replace('/\s+/', ' ', $content);
                                    $data_text .= trim($content) . "\n";
                                    zip_entry_close($entry);
                                }
                            }
                            zip_close($zip);
                        }
                    }
                    
                    // If extraction failed, try reading as text
                    if (empty($data_text)) {
                        $data_text = file_get_contents($upload_path);
                        // Try to extract readable text from binary
                        $data_text = preg_replace('/[\x00-\x08\x0B-\x0C\x0E-\x1F\x7F]/', '', $data_text);
                    }
                } elseif (in_array($file_ext, ['doc', 'ppt'])) {
                    // Older DOC and PPT formats (binary) - try to extract readable text
                    $data_text = file_get_contents($upload_path);
                    
                    // Try to extract readable ASCII text from binary file
                    // Remove non-printable characters but keep structure
                    $data_text = preg_replace('/[\x00-\x08\x0B-\x0C\x0E-\x1F\x7F]/', ' ', $data_text);
                    
                    // Try to find structured data patterns
                    // Look for common patterns like "Master of", "Semester", unit codes, student data, etc.
                    $patterns = [];
                    
                    // Find program headers
                    preg_match_all('/(Master of[^\x00-\x1F]{10,200})/i', $data_text, $prog_matches);
                    if (!empty($prog_matches[0])) {
                        $patterns = array_merge($patterns, $prog_matches[0]);
                    }
                    
                    // Find semester headers
                    preg_match_all('/(Semester\s+(One|Two|Three|Four)[^\x00-\x1F]{0,200})/i', $data_text, $sem_matches);
                    if (!empty($sem_matches[0])) {
                        $patterns = array_merge($patterns, $sem_matches[0]);
                    }
                    
                    // Find unit codes with lecturers
                    preg_match_all('/(RM\d{3}[^\x00-\x1F]{5,100})/i', $data_text, $unit_matches);
                    if (!empty($unit_matches[0])) {
                        $patterns = array_merge($patterns, $unit_matches[0]);
                    }
                    
                    // Find student data rows (year, ID, name, gender, results)
                    preg_match_all('/(\d{4}\s+\d+\s+[A-Z\s]{2,30}\s+[A-Z\s\-]{2,30}\s+[MF]\s+[\d\sA-Z]{10,})/i', $data_text, $student_matches);
                    if (!empty($student_matches[0])) {
                        $patterns = array_merge($patterns, $student_matches[0]);
                    }
                    
                    // Find header rows
                    preg_match_all('/(YR|YEAR|ID|FIRST\s+NAME|SURNAME|SEX|GENDER|PERCENT|GRADE)/i', $data_text, $header_matches);
                    if (!empty($header_matches[0])) {
                        $patterns = array_merge($patterns, $header_matches[0]);
                    }
                    
                    if (!empty($patterns)) {
                        $data_text = implode("\n", array_unique($patterns));
                    }
                    
                    // Clean up the text - normalize whitespace
                    $data_text = preg_replace('/\s+/', ' ', $data_text);
                    // Add line breaks before important patterns
                    $data_text = preg_replace('/(Master of|Semester|RM\d{3}|\d{4}\s+\d+\s+[A-Z])/i', "\n$1", $data_text);
                    $data_text = trim($data_text);
                }
                
                // Clean up uploaded file
                @unlink($upload_path);
            } else {
                $upload_error = $_FILES['data_file']['error'];
                $error_messages = [
                    UPLOAD_ERR_INI_SIZE => "File exceeds upload_max_filesize setting",
                    UPLOAD_ERR_FORM_SIZE => "File exceeds MAX_FILE_SIZE setting",
                    UPLOAD_ERR_PARTIAL => "File was only partially uploaded",
                    UPLOAD_ERR_NO_FILE => "No file was uploaded",
                    UPLOAD_ERR_NO_TMP_DIR => "Missing temporary folder",
                    UPLOAD_ERR_CANT_WRITE => "Failed to write file to disk",
                    UPLOAD_ERR_EXTENSION => "File upload stopped by extension"
                ];
                $import_results['errors'][] = "Failed to upload file: " . ($error_messages[$upload_error] ?? "Unknown error (Code: $upload_error)");
            }
            } // Close the else block from line 82 (file validation else)
        } elseif (isset($_FILES['data_file']) && $_FILES['data_file']['error'] != UPLOAD_ERR_OK) {
            $upload_error = $_FILES['data_file']['error'];
            $error_messages = [
                UPLOAD_ERR_INI_SIZE => "File exceeds upload_max_filesize setting. Current limit: " . ini_get('upload_max_filesize'),
                UPLOAD_ERR_FORM_SIZE => "File exceeds MAX_FILE_SIZE setting",
                UPLOAD_ERR_PARTIAL => "File was only partially uploaded",
                UPLOAD_ERR_NO_FILE => "No file was uploaded",
                UPLOAD_ERR_NO_TMP_DIR => "Missing temporary folder",
                UPLOAD_ERR_CANT_WRITE => "Failed to write file to disk",
                UPLOAD_ERR_EXTENSION => "File upload stopped by extension"
            ];
            $import_results['errors'][] = "Upload error: " . ($error_messages[$upload_error] ?? "Unknown error (Code: $upload_error)");
        } elseif (isset($_POST['data_text']) && !empty($_POST['data_text'])) {
            // Fallback to text input
            $data_text = $_POST['data_text'];
            $import_results['messages'][] = "Using pasted data...";
        } else {
            $import_results['errors'][] = "Please upload a file or paste data.";
        }
    
    if (empty($data_text) && empty($import_results['errors'])) {
        $import_results['errors'][] = "No data to import. The file may be empty or in an unsupported format. Please check your file and try again, or save as CSV format.";
    } elseif (!empty($data_text)) {
        $data_length = strlen($data_text);
        $import_results['messages'][] = "Data extracted: {$data_length} characters ready for processing.";
    }
    
    // Show progress message for large files
    $file_size_kb = strlen($data_text) / 1024;
    if ($file_size_kb > 100) {
        $import_results['messages'][] = "Processing large file ({$file_size_kb}KB)... This may take a few moments. Please be patient.";
    }
    
    // Clean up data_text - remove excessive whitespace but keep structure
    if (strlen($data_text) > 1000000) {
        // For very large files, optimize the text
        $data_text = preg_replace('/\n{3,}/', "\n\n", $data_text);
    }
    
    // Parse the data more carefully - handle multiple sheets and years/programs
    // Check if data contains sheet separators
    $sheets = [];
    if (strpos($data_text, '---SHEET_SEPARATOR---') !== false) {
        // Data contains multiple sheets
        $sheet_parts = explode('---SHEET_SEPARATOR---', $data_text);
        foreach ($sheet_parts as $sheet_part) {
            if (preg_match('/===SHEET:\s*(.+?)===\s*(.+)/s', $sheet_part, $sheet_match)) {
                $sheet_name = trim($sheet_match[1]);
                $sheet_content = trim($sheet_match[2]);
                $sheets[$sheet_name] = $sheet_content;
            }
        }
        $import_results['messages'][] = "✓ Detected " . count($sheets) . " sheets in Excel file. Processing each sheet separately...";
    } else {
        // Single sheet or combined data
        $sheets['Main'] = $data_text;
    }
    
    // Process each sheet separately and insert into database
    $sheet_count = 0;
    foreach ($sheets as $sheet_name => $sheet_data) {
        $sheet_count++;
        $import_results['messages'][] = "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━";
        $import_results['messages'][] = "📊 Processing Sheet $sheet_count: \"$sheet_name\"";
        $import_results['messages'][] = "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━";
        
        $lines = array_filter(array_map('trim', explode("\n", $sheet_data)));
        $import_results['messages'][] = "Found " . count($lines) . " lines in this sheet";
        
        // Process this sheet's data
        $current_year = null;
        $current_program = null;
        $units_by_semester = [];
        $all_programs = [];
        $sheet_students = [];
        $unit_columns = [];
        $in_data_section = false;
    
        // First pass: Extract units and year information from this sheet
        foreach ($lines as $line) {
            // Detect program and year - handle various program formats
            if (preg_match('/(Master|Bachelor|Diploma|Advanced Diploma)\s+of\s+([A-Za-z\s&]+?)\s+(\d{4})/i', $line, $matches)) {
                $current_program_type = $matches[1];
                $current_program_name = trim($matches[2]);
                $current_year = $matches[3];
                
                // Map program names to codes
                $program_map = [
                    'Research Methodology' => 'MRM',
                    'Project Management' => 'DPM',
                    'Bachelor of Project Management' => 'BPM',
                    'Public Administration' => 'BPA',
                    'Master of Public Administration' => 'MPAdmin',
                    'Leadership in Development' => 'MLD',
                    'Judicial Administration' => 'DJA',
                    'Customs Studies' => 'DCS',
                    'Pastoral Ministry' => 'DipPasMin',
                    'Ministry' => 'AdvDipMin',
                    'Theology and Ministry' => 'BTheol&Min'
                ];
                
                $program_code = 'MRM'; // Default
                foreach ($program_map as $key => $code) {
                    if (stripos($current_program_name, $key) !== false) {
                        $program_code = $code;
                        break;
                    }
                }
                
                // Get or create program
                $prog_result = $conn->query("SELECT * FROM programs WHERE program_code = '$program_code' LIMIT 1");
                if ($prog_result->num_rows == 0) {
                    // Create program if it doesn't exist
                    $prog_type_map = [
                        'Master' => 'Master',
                        'Bachelor' => 'Bachelor',
                        'Diploma' => 'Diploma',
                        'Advanced Diploma' => 'Advanced Diploma'
                    ];
                    $prog_type = isset($prog_type_map[$current_program_type]) ? $prog_type_map[$current_program_type] : 'Other';
                    $full_name = $current_program_type . ' of ' . $current_program_name;
                    $stmt = $conn->prepare("INSERT INTO programs (program_code, program_name, program_type, is_active) VALUES (?, ?, ?, 1)");
                    $stmt->bind_param("sss", $program_code, $full_name, $prog_type);
                    $stmt->execute();
                    $prog_id = $conn->insert_id;
                    $import_results['messages'][] = "  ✓ Created program: $full_name ($program_code)";
                } else {
                    $prog = $prog_result->fetch_assoc();
                    $prog_id = $prog['id'];
                }
                
                $current_program = $prog_id;
                $all_programs[$current_year] = $current_program;
                $units_by_semester = []; // Reset for new year
                $import_results['messages'][] = "  📅 Detected: $current_program_name $current_year";
                continue;
            }
            
            // Also detect just year if program already detected
            if ($current_program && preg_match('/\b(19|20)\d{2}\b/', $line, $matches) && !$current_year) {
                $potential_year = $matches[0];
                if ($potential_year >= 2000 && $potential_year <= date('Y')) {
                    $current_year = $potential_year;
                    if (!isset($all_programs[$current_year])) {
                        $all_programs[$current_year] = $current_program;
                    }
                }
            }
            
            // Detect semester headers and unit codes
            if (preg_match('/Semester\s+(One|Two|Three|Four)/i', $line, $sem_matches)) {
                $sem_map = ['one' => '1', 'two' => '2', 'three' => '3', 'four' => '4'];
                $sem_num = $sem_map[strtolower($sem_matches[1])];
                
                // Extract unit codes from the same line or next lines
                if (preg_match_all('/(RM\d{3}|[A-Z]{2,4}\d{3})\s+([A-Z\.\s\/]+)/', $line, $unit_matches, PREG_SET_ORDER)) {
                    foreach ($unit_matches as $unit_match) {
                        $unit_code = trim($unit_match[1]);
                        $lecturer_str = trim($unit_match[2]);
                        
                        // Get or create unit - use current program or default to MRM
                        $program_id_for_unit = $current_program ? $current_program : ($mrm_program ? $mrm_program['id'] : null);
                        if (!$program_id_for_unit) {
                            continue; // Skip if no program identified
                        }
                        $unit_result = $conn->query("SELECT * FROM units WHERE unit_code = '$unit_code' AND program_id = $program_id_for_unit LIMIT 1");
                        if ($unit_result->num_rows == 0) {
                            $unit_name = "Unit $unit_code";
                            $stmt = $conn->prepare("INSERT INTO units (program_id, unit_code, unit_name, is_active) VALUES (?, ?, ?, 1)");
                            $stmt->bind_param("iss", $program_id_for_unit, $unit_code, $unit_name);
                            if ($stmt->execute()) {
                                $unit_id = $conn->insert_id;
                                $import_results['units']++;
                            } else {
                                continue;
                            }
                        } else {
                            $unit = $unit_result->fetch_assoc();
                            $unit_id = $unit['id'];
                        }
                        
                        // Parse lecturer name
                        $lecturer_name = preg_replace('/^(DR|PROF|P)\.?\s*/i', '', $lecturer_str);
                        $lecturer_name = trim(explode('/', $lecturer_name)[0]);
                        $name_parts = explode(' ', $lecturer_name);
                        $lecturer_first = !empty($name_parts[0]) ? $name_parts[0] : 'Unknown';
                        $lecturer_last = !empty($name_parts[1]) ? $name_parts[1] : 'Lecturer';
                        
                        // Get or create lecturer
                        $lecturer_result = $conn->query("SELECT * FROM lecturers WHERE first_name LIKE '$lecturer_first%' AND last_name LIKE '$lecturer_last%' LIMIT 1");
                        if ($lecturer_result->num_rows == 0) {
                            $stmt = $conn->prepare("INSERT INTO lecturers (first_name, last_name, is_active) VALUES (?, ?, 1)");
                            $stmt->bind_param("ss", $lecturer_first, $lecturer_last);
                            $stmt->execute();
                            $lecturer_id = $conn->insert_id;
                        } else {
                            $lecturer = $lecturer_result->fetch_assoc();
                            $lecturer_id = $lecturer['id'];
                        }
                        
                        $units_by_semester[$sem_num][] = [
                            'unit_code' => $unit_code,
                            'unit_id' => $unit_id,
                            'lecturer_id' => $lecturer_id,
                            'program_id' => $program_id_for_unit
                        ];
                    }
                }
            }
        }
    
        // Second pass: Extract student data from this sheet
        $current_year = null;
        $unit_columns = [];
        $in_data_section = false;
        
        foreach ($lines as $line_num => $line) {
            // Detect program and year - handle various program formats
            if (preg_match('/(Master|Bachelor|Diploma|Advanced Diploma)\s+of\s+([A-Za-z\s&]+?)\s+(\d{4})/i', $line, $matches)) {
                $current_program_type = $matches[1];
                $current_program_name = trim($matches[2]);
                $current_year = $matches[3];
                
                // Map program names to codes
                $program_map = [
                    'Research Methodology' => 'MRM',
                    'Project Management' => 'DPM',
                    'Bachelor of Project Management' => 'BPM',
                    'Public Administration' => 'BPA',
                    'Master of Public Administration' => 'MPAdmin',
                    'Leadership in Development' => 'MLD',
                    'Judicial Administration' => 'DJA',
                    'Customs Studies' => 'DCS',
                    'Pastoral Ministry' => 'DipPasMin',
                    'Ministry' => 'AdvDipMin',
                    'Theology and Ministry' => 'BTheol&Min'
                ];
                
                $program_code = 'MRM'; // Default
                foreach ($program_map as $key => $code) {
                    if (stripos($current_program_name, $key) !== false) {
                        $program_code = $code;
                        break;
                    }
                }
                
                // Get or create program
                $prog_result = $conn->query("SELECT * FROM programs WHERE program_code = '$program_code' LIMIT 1");
                if ($prog_result->num_rows == 0) {
                    $prog_type_map = [
                        'Master' => 'Master',
                        'Bachelor' => 'Bachelor',
                        'Diploma' => 'Diploma',
                        'Advanced Diploma' => 'Advanced Diploma'
                    ];
                    $prog_type = isset($prog_type_map[$current_program_type]) ? $prog_type_map[$current_program_type] : 'Other';
                    $full_name = $current_program_type . ' of ' . $current_program_name;
                    $stmt = $conn->prepare("INSERT INTO programs (program_code, program_name, program_type, is_active) VALUES (?, ?, ?, 1)");
                    $stmt->bind_param("sss", $program_code, $full_name, $prog_type);
                    $stmt->execute();
                    $prog_id = $conn->insert_id;
                    $import_results['messages'][] = "  ✓ Created program: $full_name ($program_code)";
                } else {
                    $prog = $prog_result->fetch_assoc();
                    $prog_id = $prog['id'];
                }
                
                $current_program = $prog_id;
                $all_programs[$current_year] = $current_program;
                $import_results['messages'][] = "  📅 Detected: $current_program_name $current_year";
                continue;
            }
            
            // Look for header row with unit codes
            if (preg_match('/PERCENT\s+GRADE/i', $line) || preg_match('/YR\s+ID\s+FIRST\s+NAME/i', $line)) {
                $in_data_section = true;
                // Extract unit codes from header
                preg_match_all('/(RM\d{3}|[A-Z]{2,4}\d{3})/', $line, $header_units);
                $unit_columns = $header_units[1];
                if (!empty($unit_columns)) {
                    $import_results['messages'][] = "  📚 Found " . count($unit_columns) . " units in header";
                }
                continue;
            }
            
            // Parse student rows (format: No. YEAR ID FIRST NAME SURNAME GENDER PERCENT GRADE ...)
            if ($in_data_section && preg_match('/^\d+\s+(\d{4})\s+(\d+)\s+([A-Z\s]+?)\s+([A-Z\s\-]+?)\s+([MF])\s+(.+)$/', $line, $matches)) {
                $year = $matches[1];
                $student_id = $matches[2];
                $first_name = trim($matches[3]);
                $last_name = trim($matches[4]);
                $gender = $matches[5] == 'M' ? 'Male' : 'Female';
                $results_str = $matches[6];
                
                // Parse results (pairs of PERCENT GRADE)
                preg_match_all('/(\d+)\s+([A-Z]+)/', $results_str, $result_matches, PREG_SET_ORDER);
                
                // Determine program for this student
                $student_program_id = $current_program ? $current_program : ($mrm_program ? $mrm_program['id'] : null);
                if (!$student_program_id) {
                    // Try to find program from year
                    if (isset($all_programs[$year])) {
                        $student_program_id = $all_programs[$year];
                    } else {
                        $student_program_id = $mrm_program ? $mrm_program['id'] : null;
                    }
                }
                
                if (!$student_program_id) {
                    $import_results['errors'][] = "Sheet \"$sheet_name\": Could not determine program for student $first_name $last_name";
                    continue;
                }
            
                // Create or get application
                $app_result = $conn->query("
                    SELECT * FROM applications 
                    WHERE first_name LIKE '{$first_name}%' 
                    AND last_name LIKE '{$last_name}%'
                    AND program_id = $student_program_id
                    LIMIT 1
                ");
                
                if ($app_result->num_rows == 0) {
                    $app_date = $year . '-01-15';
                    $stmt = $conn->prepare("
                        INSERT INTO applications (
                            program_id, application_date, first_name, last_name, gender,
                            marital_status, student_type, sector, application_status, graduation_status
                        ) VALUES (?, ?, ?, ?, ?, 'Single', 'New', 'Other', 'Accepted', 'Not Graduated')
                    ");
                    $stmt->bind_param("issss", $student_program_id, $app_date, $first_name, $last_name, $gender);
                    if ($stmt->execute()) {
                        $application_id = $conn->insert_id;
                        $import_results['students']++;
                    } else {
                        $import_results['errors'][] = "Sheet \"$sheet_name\": Failed to create application for $first_name $last_name";
                        continue;
                    }
                } else {
                    $app = $app_result->fetch_assoc();
                    $application_id = $app['id'];
                }
                
                // Create or get enrollment
                $enrollment_result = $conn->query("SELECT * FROM enrollments WHERE application_id = $application_id LIMIT 1");
                if ($enrollment_result->num_rows == 0) {
                    // Get program code for student number
                    $prog_code_result = $conn->query("SELECT program_code FROM programs WHERE id = $student_program_id LIMIT 1");
                    $prog_code = 'MRM'; // Default
                    if ($prog_code_result && $prog_code_result->num_rows > 0) {
                        $prog_data = $prog_code_result->fetch_assoc();
                        $prog_code = $prog_data['program_code'];
                    }
                    
                    $student_number = $prog_code . '-' . $year . '-' . str_pad($student_id, 4, '0', STR_PAD_LEFT);
                    $enrollment_date = $year . '-01-15';
                    $stmt = $conn->prepare("
                        INSERT INTO enrollments (application_id, program_id, student_number, enrollment_date, enrollment_status)
                        VALUES (?, ?, ?, ?, 'Active')
                    ");
                    $stmt->bind_param("iiss", $application_id, $student_program_id, $student_number, $enrollment_date);
                    if ($stmt->execute()) {
                        $enrollment_id = $conn->insert_id;
                        $import_results['enrollments']++;
                    } else {
                        $import_results['errors'][] = "Sheet \"$sheet_name\": Failed to create enrollment for $first_name $last_name";
                        continue;
                    }
                } else {
                    $enrollment = $enrollment_result->fetch_assoc();
                    $enrollment_id = $enrollment['id'];
                }
                
                // Import results
                $result_index = 0;
                foreach ($result_matches as $result_match) {
                    if ($result_index < count($unit_columns)) {
                        $unit_code = $unit_columns[$result_index];
                        $percent = intval($result_match[1]);
                        $grade = $result_match[2];
                        
                        // Find unit info - check all semesters and programs
                        $unit_found = false;
                        foreach ($units_by_semester as $sem => $units) {
                            foreach ($units as $unit_info) {
                                if ($unit_info['unit_code'] == $unit_code) {
                                    $unit_id = $unit_info['unit_id'];
                                    $lecturer_id = $unit_info['lecturer_id'];
                                    $unit_program_id = isset($unit_info['program_id']) ? $unit_info['program_id'] : $student_program_id;
                                    
                                    // Determine status
                                    $status = 'Pass';
                                    if (in_array($grade, ['NN', 'INC'])) {
                                        $status = 'Incomplete';
                                    } elseif ($percent < 50) {
                                        $status = 'Fail';
                                    }
                                    
                                    // Check if result exists
                                    $result_check = $conn->query("
                                        SELECT * FROM results 
                                        WHERE enrollment_id = $enrollment_id 
                                        AND unit_id = $unit_id 
                                        AND year = $year
                                        LIMIT 1
                                    ");
                                    
                                    if ($result_check->num_rows == 0) {
                                        $stmt = $conn->prepare("
                                            INSERT INTO results (
                                                enrollment_id, unit_id, lecturer_id, semester, year, 
                                                grade, marks, status
                                            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                                        ");
                                        $stmt->bind_param("iiiisds", 
                                            $enrollment_id, $unit_id, $lecturer_id, 
                                            $sem, $year, $grade, $percent, $status
                                        );
                                        if ($stmt->execute()) {
                                            $import_results['results']++;
                                        }
                                    }
                                    
                                    $unit_found = true;
                                    break 2;
                                }
                            }
                        }
                    }
                    $result_index++;
                }
            }
        }
        
        // Summary for this sheet
        $sheet_students_count = 0;
        $sheet_units_count = 0;
        $sheet_results_count = 0;
        
        // Count what was added in this sheet (approximate - actual counts are cumulative)
        $import_results['messages'][] = "✓ Sheet \"$sheet_name\" processing completed";
        $import_results['messages'][] = "";
    }
    
    $import_results['messages'][] = "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━";
    $import_results['messages'][] = "✅ All sheets processed successfully!";
    
    $import_results['message'] = "Import completed successfully! Processed " . count($sheets) . " sheet(s) and inserted data into database tables.";
    
    // Final summary
    $import_results['messages'][] = "";
    $import_results['messages'][] = "📊 FINAL SUMMARY";
    $import_results['messages'][] = "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━";
    $import_results['messages'][] = "Total Applications: " . $import_results['students'];
    $import_results['messages'][] = "Total Enrollments: " . $import_results['enrollments'];
    $import_results['messages'][] = "Total Units: " . $import_results['units'];
    $import_results['messages'][] = "Total Results: " . $import_results['results'];
    $import_results['messages'][] = "Sheets Processed: " . count($sheets);
}

closeDBConnection($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import Data</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --success-gradient: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            --info-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --warning-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --card-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            --card-shadow-hover: 0 15px 40px rgba(0, 0, 0, 0.15);
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
        }

        .import-container {
            max-width: 1400px;
            margin: 30px auto;
            padding: 20px;
        }

        .page-header {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: var(--card-shadow);
            margin-bottom: 2rem;
            border-left: 5px solid #667eea;
        }

        .page-header h1 {
            color: #2d3748;
            font-weight: 700;
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
        }

        .page-header p {
            color: #718096;
            font-size: 1.1rem;
            margin-bottom: 0;
        }

        .card {
            border: none;
            border-radius: 15px;
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
            overflow: hidden;
            margin-bottom: 2rem;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: var(--card-shadow-hover);
        }

        .card-header {
            background: var(--primary-gradient);
            color: white;
            font-weight: 600;
            padding: 1.25rem 1.5rem;
            border: none;
            font-size: 1.1rem;
        }

        .card-body {
            padding: 2rem;
        }

        .file-upload-area {
            border: 3px dashed #cbd5e0;
            border-radius: 12px;
            padding: 3rem 2rem;
            text-align: center;
            background: #f7fafc;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .file-upload-area:hover {
            border-color: #667eea;
            background: #edf2f7;
        }

        .file-upload-area.dragover {
            border-color: #667eea;
            background: #e6f3ff;
            transform: scale(1.02);
        }

        .file-upload-icon {
            font-size: 4rem;
            color: #667eea;
            margin-bottom: 1rem;
        }

        .file-upload-text {
            font-size: 1.2rem;
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 0.5rem;
        }

        .file-upload-hint {
            color: #718096;
            font-size: 0.95rem;
        }

        input[type="file"] {
            padding: 0.75rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            background: white;
            transition: all 0.3s ease;
        }

        input[type="file"]:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-label {
            font-weight: 600;
            color: #2d3748;
            font-size: 1rem;
            margin-bottom: 0.75rem;
        }

        textarea.form-control {
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            padding: 1rem;
            font-family: 'Courier New', monospace;
            transition: all 0.3s ease;
        }

        textarea.form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .btn {
            border-radius: 8px;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
        }

        .btn-primary {
            background: var(--primary-gradient);
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.5);
        }

        .btn-success {
            background: var(--success-gradient);
            box-shadow: 0 4px 15px rgba(17, 153, 142, 0.4);
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(17, 153, 142, 0.5);
        }

        .alert {
            border-radius: 12px;
            border: none;
            padding: 1.5rem;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .alert-success {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            color: #155724;
            border-left: 4px solid #28a745;
        }

        .alert-info {
            background: linear-gradient(135deg, #d1ecf1 0%, #bee5eb 100%);
            color: #0c5460;
            border-left: 4px solid #17a2b8;
        }

        .alert-danger {
            background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
            color: #721c24;
            border-left: 4px solid #dc3545;
        }

        .alert-warning {
            background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
            color: #856404;
            border-left: 4px solid #ffc107;
        }

        .summary-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin: 1.5rem 0;
        }

        .stat-item {
            background: white;
            padding: 1.25rem;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
        }

        .stat-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.12);
        }

        .stat-item .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: #667eea;
            margin-bottom: 0.5rem;
        }

        .stat-item .stat-label {
            font-size: 0.9rem;
            color: #718096;
            font-weight: 500;
        }

        .processing-details {
            background: #1a202c;
            color: #e2e8f0;
            padding: 1.5rem;
            border-radius: 10px;
            max-height: 500px;
            overflow-y: auto;
            font-family: 'Courier New', monospace;
            font-size: 13px;
            line-height: 1.6;
            box-shadow: inset 0 2px 10px rgba(0, 0, 0, 0.3);
        }

        .processing-details::-webkit-scrollbar {
            width: 8px;
        }

        .processing-details::-webkit-scrollbar-track {
            background: #2d3748;
            border-radius: 4px;
        }

        .processing-details::-webkit-scrollbar-thumb {
            background: #667eea;
            border-radius: 4px;
        }

        .processing-details::-webkit-scrollbar-thumb:hover {
            background: #764ba2;
        }

        .divider {
            height: 2px;
            background: linear-gradient(90deg, transparent, #667eea, transparent);
            margin: 1.5rem 0;
        }

        .badge {
            padding: 0.5rem 0.75rem;
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.85rem;
        }

        .info-section {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 1rem;
            border-left: 4px solid #667eea;
        }

        .info-section h6 {
            color: #2d3748;
            font-weight: 700;
            margin-bottom: 1rem;
        }

        .info-section ul {
            margin-bottom: 0;
        }

        .info-section li {
            margin-bottom: 0.5rem;
            color: #4a5568;
        }

        .or-divider {
            display: flex;
            align-items: center;
            text-align: center;
            margin: 2rem 0;
        }

        .or-divider::before,
        .or-divider::after {
            content: '';
            flex: 1;
            border-bottom: 2px solid #e2e8f0;
        }

        .or-divider span {
            padding: 0 1rem;
            color: #718096;
            font-weight: 600;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in {
            animation: fadeIn 0.5s ease-out;
        }

        @media (max-width: 768px) {
            .page-header h1 {
                font-size: 2rem;
            }

            .summary-stats {
                grid-template-columns: 1fr;
            }

            .file-upload-area {
                padding: 2rem 1rem;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="import-container">
        <div class="page-header fade-in">
            <h1><i class="fas fa-file-import me-2"></i>Import Data</h1>
            <p class="text-muted">Upload your Excel/CSV/Word/PowerPoint file or paste data. The system will automatically parse and import students, units, lecturers, and results into the database.</p>
        </div>
        
        <?php if (!empty($import_results['message'])): ?>
        <div class="alert alert-success fade-in">
            <h5 class="mb-3"><i class="fas fa-check-circle me-2"></i>Import Summary</h5>
            <div class="summary-stats">
                <div class="stat-item">
                    <div class="stat-value"><?php echo number_format($import_results['students']); ?></div>
                    <div class="stat-label">Applications</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value"><?php echo number_format($import_results['enrollments']); ?></div>
                    <div class="stat-label">Enrollments</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value"><?php echo number_format($import_results['units']); ?></div>
                    <div class="stat-label">Units</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value"><?php echo number_format($import_results['results']); ?></div>
                    <div class="stat-label">Results</div>
                </div>
            </div>
            <?php if (!empty($import_results['messages'])): ?>
            <div class="alert alert-info mt-3">
                <strong><i class="fas fa-info-circle me-1"></i>Processing Details:</strong>
                <div class="processing-details mt-3">
                    <?php foreach ($import_results['messages'] as $msg): ?>
                    <div style="margin-bottom: 8px; white-space: pre-wrap;"><?php echo htmlspecialchars($msg); ?></div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            <?php if (!empty($import_results['errors'])): ?>
            <div class="alert alert-danger mt-3">
                <strong><i class="fas fa-exclamation-triangle me-1"></i>Errors:</strong>
                <ul class="mb-0">
                    <?php foreach ($import_results['errors'] as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
                <div class="mt-2">
                    <strong>Suggestions:</strong>
                    <ul>
                        <li>Try saving your Excel file as CSV format and upload that instead (CSV works much better for large files)</li>
                        <li>Check <a href="phpinfo_check.php" target="_blank">PHP configuration</a> to ensure limits are sufficient (should be at least 1GB)</li>
                        <li>Very large files (over 100MB) may take several minutes to process - please be patient</li>
                    </ul>
                </div>
            </div>
            <?php endif; ?>
            <div class="mt-3">
                <a href="verify_import.php" class="btn btn-success">
                    <i class="fas fa-check-circle me-1"></i>Verify Imported Data
                </a>
            </div>
        </div>
        <?php endif; ?>
        
        <form method="POST" action="import_mrm_data.php" enctype="multipart/form-data" id="importForm">
            <div class="card fade-in">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-file-upload me-2"></i>Upload File or Paste Data</h5>
                </div>
                <div class="card-body">
                    <!-- File Upload Section -->
                    <div class="file-upload-area" onclick="document.querySelector('input[name=data_file]').click()">
                        <div class="file-upload-icon">
                            <i class="fas fa-cloud-upload-alt"></i>
                        </div>
                        <div class="file-upload-text">Click to Upload or Drag & Drop</div>
                        <div class="file-upload-hint">
                            Supported: CSV, TXT, XLSX, XLS, DOC, DOCX, PPT, PPTX (Max: 1GB)
                        </div>
                    </div>
                    <input type="file" name="data_file" class="form-control mt-3" accept=".csv,.txt,.xlsx,.xls,.doc,.docx,.ppt,.pptx" style="display: none;" onchange="updateFileName(this)">
                    <div id="fileName" class="mt-2 text-muted" style="display: none;">
                        <i class="fas fa-file me-1"></i><span id="fileNameText"></span>
                    </div>
                    <small class="text-muted d-block mt-2">
                        <i class="fas fa-info-circle me-1"></i>
                        <strong>Very large files are supported (up to 1GB)</strong> - you can import comprehensive Excel files with multiple sheets (up to 9+ sheets). 
                        The system will automatically process each sheet and insert data into the appropriate database tables. For best results with very large files, consider saving as CSV format first.
                    </small>
                    
                    <div class="or-divider">
                        <span>OR</span>
                    </div>
                    
                    <!-- Text Input Section (Fallback) -->
                    <div class="mb-3">
                        <label class="form-label">
                            <i class="fas fa-paste me-1"></i><strong>Paste Data (Alternative)</strong>
                        </label>
                        <textarea name="data_text" class="form-control" rows="15" placeholder="Alternatively, you can paste your Excel data here..."><?php echo isset($_POST['data_text']) ? htmlspecialchars($_POST['data_text']) : ''; ?></textarea>
                        <small class="text-muted d-block mt-2">
                            <i class="fas fa-info-circle me-1"></i>
                            If you prefer, you can copy and paste your Excel data here instead of uploading a file.
                        </small>
                    </div>
                    
                    <div class="d-flex gap-2 flex-wrap">
                        <button type="submit" name="import_data" class="btn btn-primary">
                            <i class="fas fa-upload me-1"></i>Import Data
                        </button>
                        <a href="verify_import.php" class="btn btn-success">
                            <i class="fas fa-check-circle me-1"></i>Verify Import
                        </a>
                        <a href="index.php" class="btn btn-secondary">
                            <i class="fas fa-home me-1"></i>Dashboard
                        </a>
                        <a href="results.php" class="btn btn-info text-white">
                            <i class="fas fa-clipboard-list me-1"></i>View Results
                        </a>
                    </div>
                </div>
            </div>
        </form>
        
        <div class="card mt-4 fade-in">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-question-circle me-2"></i>Data Format Guide</h5>
            </div>
            <div class="card-body">
                <div class="info-section">
                    <h6><i class="fas fa-file me-2"></i>File Format Requirements</h6>
                    <ul>
                        <li><strong>Supported Formats:</strong> 
                            <span class="badge bg-primary">CSV</span>
                            <span class="badge bg-primary">TXT</span>
                            <span class="badge bg-success">XLSX</span>
                            <span class="badge bg-success">XLS</span>
                            <span class="badge bg-info">DOC</span>
                            <span class="badge bg-info">DOCX</span>
                            <span class="badge bg-warning text-dark">PPT</span>
                            <span class="badge bg-warning text-dark">PPTX</span>
                        </li>
                        <li><strong>File Size:</strong> Maximum 1GB (1024MB) - very large comprehensive files are supported</li>
                        <li><strong>Content:</strong> Your data with headers, semester info, unit codes, and student rows</li>
                        <li><strong>Best Format:</strong> CSV or Excel files work best, but Word and PowerPoint are also supported</li>
                    </ul>
                </div>
                
                <div class="info-section">
                    <h6><i class="fas fa-magic me-2"></i>What the System Will Do</h6>
                    <ul>
                        <li>✓ Detect program year (2018, 2020, etc.)</li>
                        <li>✓ Extract unit codes (RM610, RM611, etc.) and create units</li>
                        <li>✓ Extract lecturer names and create lecturer records</li>
                        <li>✓ Parse student information (ID, name, gender)</li>
                        <li>✓ Create applications and enrollments</li>
                        <li>✓ Import all results with percentages, grades, and status</li>
                        <li>✓ Link results to units and lecturers</li>
                    </ul>
                </div>
                
                <div class="alert alert-info">
                    <h6><i class="fas fa-lightbulb me-2"></i>Tips</h6>
                    <ul class="mb-0">
                        <li><strong>Flexible Format:</strong> The system accepts data in various formats - it doesn't need to match the example exactly</li>
                        <li><strong>Excel/CSV:</strong> Save your Excel file as CSV for best compatibility</li>
                        <li><strong>Word Documents:</strong> Data can be in tables, paragraphs, or any structured format</li>
                        <li><strong>PowerPoint:</strong> Data can be in slides in any format</li>
                        <li><strong>All Formats:</strong> As long as your data contains program info, semesters, units, and student data, it will work</li>
                        <li><strong>Automatic Detection:</strong> The system automatically detects and parses program names, years, unit codes, lecturers, and student information from any format</li>
                    </ul>
                </div>
                
                <div class="alert alert-success">
                    <h6><i class="fas fa-check-circle me-2"></i>What the System Detects</h6>
                    <p class="mb-0">
                        The import system is intelligent and can extract data from various formats, including <strong>Excel files with multiple sheets (9+ sheets)</strong>. 
                        It automatically processes each sheet and finds:
                        <strong>All Programs</strong> (Master of..., Bachelor of..., Diploma of..., etc.), 
                        <strong>All Years</strong> (2018, 2020, 2022, etc.), 
                        <strong>Semesters</strong> (One, Two, Three, Four), 
                        <strong>Unit codes</strong> (RM610, RM611, etc.), 
                        <strong>Lecturer names</strong>, 
                        <strong>All Student information</strong> (ID, name, gender), and 
                        <strong>All Results</strong> (grades, percentages). 
                        Each sheet is processed separately and data is inserted into the appropriate database tables!
                    </p>
                </div>
                
                <div class="alert alert-info">
                    <h6><i class="fas fa-database me-2"></i>Multiple Sheets Support</h6>
                    <p class="mb-0">
                        <strong>Your Excel file can have multiple sheets (9 sheets or more):</strong> The system will automatically:
                        <ul class="mb-0 mt-2">
                            <li>✓ Detect and process each sheet separately</li>
                            <li>✓ Extract data from all sheets</li>
                            <li>✓ Identify the type of data in each sheet</li>
                            <li>✓ Insert data into the correct database tables (applications, enrollments, units, results, etc.)</li>
                            <li>✓ Organize everything by programs and years</li>
                        </ul>
                        Just upload your Excel file with all sheets - the system handles everything automatically!
                    </p>
                </div>
                
                <div class="alert alert-warning">
                    <h6><i class="fas fa-exclamation-triangle me-2"></i>Having Issues with Large Excel Files?</h6>
                    <p><strong>If your Excel file is very large and causing problems, try this:</strong></p>
                    <ol>
                        <li><strong>Test Your File First:</strong> Use <a href="test_excel_upload.php" target="_blank" class="alert-link">test_excel_upload.php</a> to see if your file can be uploaded and processed</li>
                        <li><strong>Save as CSV (RECOMMENDED):</strong> In Excel, go to File → Save As → Choose "CSV (Comma delimited)" format. CSV files work much better!</li>
                        <li><strong>Upload the CSV file:</strong> CSV files are much easier to process and work better with large datasets</li>
                        <li><strong>Check PHP Configuration:</strong> Visit <a href="phpinfo_check.php" target="_blank" class="alert-link">phpinfo_check.php</a> to verify your server settings</li>
                    </ol>
                    <p class="mb-0"><strong>CSV format is HIGHLY RECOMMENDED for files larger than 5MB. It's faster, more reliable, and uses less memory.</strong></p>
                </div>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function updateFileName(input) {
            if (input.files && input.files[0]) {
                const fileName = input.files[0].name;
                const fileSize = (input.files[0].size / (1024 * 1024)).toFixed(2);
                document.getElementById('fileNameText').textContent = fileName + ' (' + fileSize + ' MB)';
                document.getElementById('fileName').style.display = 'block';
            }
        }

        // Drag and drop functionality
        const fileUploadArea = document.querySelector('.file-upload-area');
        const fileInput = document.querySelector('input[name=data_file]');

        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            fileUploadArea.addEventListener(eventName, preventDefaults, false);
        });

        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }

        ['dragenter', 'dragover'].forEach(eventName => {
            fileUploadArea.addEventListener(eventName, highlight, false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            fileUploadArea.addEventListener(eventName, unhighlight, false);
        });

        function highlight(e) {
            fileUploadArea.classList.add('dragover');
        }

        function unhighlight(e) {
            fileUploadArea.classList.remove('dragover');
        }

        fileUploadArea.addEventListener('drop', handleDrop, false);

        function handleDrop(e) {
            const dt = e.dataTransfer;
            const files = dt.files;
            fileInput.files = files;
            updateFileName(fileInput);
        }
    </script>
</body>
</html>

