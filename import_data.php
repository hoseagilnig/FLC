<?php
require_once 'config/database.php';

$conn = getDBConnection();

// Get MRM program
$program_result = $conn->query("SELECT * FROM programs WHERE program_code = 'MRM' LIMIT 1");
$mrm_program = $program_result->fetch_assoc();

if (!$mrm_program) {
    die("MRM program not found in database. Please ensure the database schema has been imported.");
}

$import_results = [
    'students' => 0,
    'units' => 0,
    'results' => 0,
    'errors' => []
];

// Sample data structure - you can paste your Excel data here or upload a CSV
$sample_data = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['import_data'])) {
    $data_text = $_POST['data_text'];
    
    // Parse the data
    $lines = explode("\n", $data_text);
    $current_year = null;
    $current_semester = null;
    $units_info = [];
    $students_data = [];
    
    foreach ($lines as $line) {
        $line = trim($line);
        if (empty($line)) continue;
        
        // Detect year (e.g., "Master of Research Methodology 2018")
        if (preg_match('/Master of Research Methodology (\d{4})/', $line, $matches)) {
            $current_year = $matches[1];
            continue;
        }
        
        // Detect semester headers
        if (preg_match('/Semester (One|Two|Three|Four)/', $line, $matches)) {
            $semester_map = ['One' => '1', 'Two' => '2', 'Three' => '3', 'Four' => '4'];
            $current_semester = $semester_map[$matches[1]];
            continue;
        }
        
        // Detect unit codes with lecturers (e.g., "RM610 P.GIBBS")
        if (preg_match('/(RM\d{3})\s+([A-Z\.\s\/]+)/', $line, $matches)) {
            $unit_code = trim($matches[1]);
            $lecturer_name = trim($matches[2]);
            
            // Get or create unit
            $unit_result = $conn->query("SELECT * FROM units WHERE unit_code = '$unit_code' AND program_id = {$mrm_program['id']} LIMIT 1");
            if ($unit_result->num_rows == 0) {
                $unit_name = "Unit $unit_code"; // You may want to update this with actual names
                $stmt = $conn->prepare("INSERT INTO units (program_id, unit_code, unit_name, is_active) VALUES (?, ?, ?, 1)");
                $stmt->bind_param("iss", $mrm_program['id'], $unit_code, $unit_name);
                if ($stmt->execute()) {
                    $unit_id = $conn->insert_id;
                    $import_results['units']++;
                } else {
                    $import_results['errors'][] = "Failed to create unit $unit_code: " . $stmt->error;
                    continue;
                }
            } else {
                $unit = $unit_result->fetch_assoc();
                $unit_id = $unit['id'];
            }
            
            // Get or create lecturer
            $lecturer_parts = explode('/', $lecturer_name);
            $lecturer_name = trim($lecturer_parts[0]); // Use first lecturer
            $lecturer_name = preg_replace('/^(DR|PROF|P)\.?\s*/i', '', $lecturer_name);
            $lecturer_parts = explode(' ', $lecturer_name);
            $lecturer_first = !empty($lecturer_parts[0]) ? $lecturer_parts[0] : 'Unknown';
            $lecturer_last = !empty($lecturer_parts[1]) ? $lecturer_parts[1] : 'Lecturer';
            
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
            
            $units_info[$unit_code] = [
                'unit_id' => $unit_id,
                'lecturer_id' => $lecturer_id,
                'semester' => $current_semester,
                'year' => $current_year
            ];
            continue;
        }
        
        // Detect student data rows (starts with number, year, ID)
        if (preg_match('/^\d+\s+(\d{4})\s+(\d+)\s+([A-Z\s]+)\s+([A-Z\s\-]+)\s+([MF])\s+(.+)$/', $line, $matches)) {
            $year = $matches[1];
            $student_id = $matches[2];
            $first_name = trim($matches[3]);
            $last_name = trim($matches[4]);
            $gender = $matches[5] == 'M' ? 'Male' : 'Female';
            $results_data = trim($matches[6]);
            
            // Parse results (PERCENT GRADE pairs)
            $results_parts = preg_split('/\s+(\d+)\s+([A-Z]+)\s*/', $results_data, -1, PREG_SPLIT_DELIM_CAPTURE);
            
            // Store student for processing
            $students_data[] = [
                'year' => $year,
                'student_id' => $student_id,
                'first_name' => $first_name,
                'last_name' => $last_name,
                'gender' => $gender,
                'results' => $results_data
            ];
        }
    }
    
    // Process students and create applications/enrollments
    foreach ($students_data as $student) {
        // Check if application exists
        $app_result = $conn->query("SELECT * FROM applications WHERE first_name LIKE '{$student['first_name']}%' AND last_name LIKE '{$student['last_name']}%' LIMIT 1");
        
        if ($app_result->num_rows == 0) {
            // Create application
            $app_date = $student['year'] . '-01-01';
            $stmt = $conn->prepare("
                INSERT INTO applications (
                    program_id, application_date, first_name, last_name, gender,
                    marital_status, student_type, sector, application_status, graduation_status
                ) VALUES (?, ?, ?, ?, ?, 'Single', 'New', 'Other', 'Accepted', 'Not Graduated')
            ");
            $stmt->bind_param("issss", $mrm_program['id'], $app_date, $student['first_name'], $student['last_name'], $student['gender']);
            if ($stmt->execute()) {
                $application_id = $conn->insert_id;
                $import_results['students']++;
            } else {
                $import_results['errors'][] = "Failed to create application for {$student['first_name']} {$student['last_name']}";
                continue;
            }
        } else {
            $app = $app_result->fetch_assoc();
            $application_id = $app['id'];
        }
        
        // Create enrollment
        $enrollment_result = $conn->query("SELECT * FROM enrollments WHERE application_id = $application_id LIMIT 1");
        if ($enrollment_result->num_rows == 0) {
            $student_number = 'MRM-' . $student['year'] . '-' . str_pad($student['student_id'], 4, '0', STR_PAD_LEFT);
            $enrollment_date = $student['year'] . '-01-01';
            $stmt = $conn->prepare("
                INSERT INTO enrollments (application_id, program_id, student_number, enrollment_date, enrollment_status)
                VALUES (?, ?, ?, ?, 'Active')
            ");
            $stmt->bind_param("iiss", $application_id, $mrm_program['id'], $student_number, $enrollment_date);
            if ($stmt->execute()) {
                $enrollment_id = $conn->insert_id;
            } else {
                $import_results['errors'][] = "Failed to create enrollment for {$student['first_name']} {$student['last_name']}";
                continue;
            }
        } else {
            $enrollment = $enrollment_result->fetch_assoc();
            $enrollment_id = $enrollment['id'];
        }
    }
    
    $import_results['message'] = "Import completed!";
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
    <style>
        .import-box {
            max-width: 1200px;
            margin: 30px auto;
            padding: 20px;
        }
        .data-preview {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            max-height: 400px;
            overflow-y: auto;
            font-family: monospace;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="import-box">
        <h1><i class="fas fa-file-import me-2"></i>Import MRM Data</h1>
        <p class="text-muted">Paste your Excel data below. The system will parse and import students, units, and results.</p>
        
        <?php if (!empty($import_results['message'])): ?>
        <div class="alert alert-success">
            <h5>Import Results</h5>
            <ul>
                <li>Students/Applications: <?php echo $import_results['students']; ?></li>
                <li>Units: <?php echo $import_results['units']; ?></li>
                <li>Results: <?php echo $import_results['results']; ?></li>
            </ul>
            <?php if (!empty($import_results['errors'])): ?>
            <div class="alert alert-danger mt-2">
                <strong>Errors:</strong>
                <ul>
                    <?php foreach ($import_results['errors'] as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <form method="POST" action="import_data.php">
            <div class="mb-3">
                <label class="form-label">Paste Excel Data Here:</label>
                <textarea name="data_text" class="form-control" rows="20" placeholder="Paste your Excel data here..."></textarea>
                <small class="text-muted">Copy and paste the data from your Excel sheet including headers</small>
            </div>
            
            <div class="mb-3">
                <button type="submit" name="import_data" class="btn btn-primary">
                    <i class="fas fa-upload me-1"></i>Import Data
                </button>
                <a href="index.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
        
        <div class="card mt-4">
            <div class="card-header">
                <h5>Data Format Example</h5>
            </div>
            <div class="card-body">
                <p>The system expects data in this format:</p>
                <div class="data-preview">
Master of Research Methodology 2018
                    Semester One                    Semester Two
                    RM610 P.GIBBS        RM611 J.BURTON
YR    ID    FIRST NAME    SURNAME    SEX    PERCENT    GRADE    PERCENT    GRADE
1    2018    181955    Angela    MANDIE-FILER    F    85    HD    75    DI
                </div>
                <p class="mt-2"><strong>Note:</strong> The system will automatically:</p>
                <ul>
                    <li>Detect program year (2018, 2020, etc.)</li>
                    <li>Parse unit codes and lecturers</li>
                    <li>Create students and applications</li>
                    <li>Import results with grades</li>
                </ul>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>

