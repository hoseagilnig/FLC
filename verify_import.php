<?php
require_once 'config/database.php';

$conn = getDBConnection();

// Get MRM program
$program_result = $conn->query("SELECT * FROM programs WHERE program_code = 'MRM' LIMIT 1");
$mrm_program = $program_result->fetch_assoc();

$verification = [
    'program' => $mrm_program,
    'applications' => [],
    'enrollments' => [],
    'units' => [],
    'lecturers' => [],
    'results' => [],
    'statistics' => []
];

if ($mrm_program) {
    // Get applications
    $apps_result = $conn->query("
        SELECT COUNT(*) as total, 
               MIN(application_date) as first_app, 
               MAX(application_date) as last_app
        FROM applications 
        WHERE program_id = {$mrm_program['id']}
    ");
    $verification['applications'] = $apps_result->fetch_assoc();
    
    // Get enrollments
    $enroll_result = $conn->query("
        SELECT COUNT(*) as total,
               MIN(enrollment_date) as first_enroll,
               MAX(enrollment_date) as last_enroll
        FROM enrollments 
        WHERE program_id = {$mrm_program['id']}
    ");
    $verification['enrollments'] = $enroll_result->fetch_assoc();
    
    // Get units
    $units_result = $conn->query("
        SELECT COUNT(*) as total, 
               GROUP_CONCAT(unit_code ORDER BY unit_code SEPARATOR ', ') as unit_codes
        FROM units 
        WHERE program_id = {$mrm_program['id']}
    ");
    $verification['units'] = $units_result->fetch_assoc();
    
    // Get lecturers
    $lecturers_result = $conn->query("
        SELECT COUNT(*) as total,
               GROUP_CONCAT(CONCAT(first_name, ' ', last_name) ORDER BY last_name SEPARATOR ', ') as lecturer_names
        FROM lecturers
    ");
    $verification['lecturers'] = $lecturers_result->fetch_assoc();
    
    // Get results
    $results_result = $conn->query("
        SELECT COUNT(*) as total,
               COUNT(DISTINCT enrollment_id) as students_with_results,
               COUNT(DISTINCT unit_id) as units_with_results,
               MIN(year) as earliest_year,
               MAX(year) as latest_year
        FROM results r
        JOIN enrollments e ON r.enrollment_id = e.id
        WHERE e.program_id = {$mrm_program['id']}
    ");
    $verification['results'] = $results_result->fetch_assoc();
    
    // Get recent students
    $recent_students = $conn->query("
        SELECT e.student_number, a.first_name, a.last_name, a.gender, e.enrollment_date,
               COUNT(r.id) as result_count
        FROM enrollments e
        JOIN applications a ON e.application_id = a.id
        LEFT JOIN results r ON e.id = r.enrollment_id
        WHERE e.program_id = {$mrm_program['id']}
        GROUP BY e.id
        ORDER BY e.enrollment_date DESC
        LIMIT 10
    ");
    $verification['recent_students'] = [];
    while ($row = $recent_students->fetch_assoc()) {
        $verification['recent_students'][] = $row;
    }
    
    // Get results by year
    $results_by_year = $conn->query("
        SELECT r.year, COUNT(*) as result_count, COUNT(DISTINCT r.enrollment_id) as student_count
        FROM results r
        JOIN enrollments e ON r.enrollment_id = e.id
        WHERE e.program_id = {$mrm_program['id']}
        GROUP BY r.year
        ORDER BY r.year DESC
    ");
    $verification['results_by_year'] = [];
    while ($row = $results_by_year->fetch_assoc()) {
        $verification['results_by_year'][] = $row;
    }
    
    // Get results by status
    $results_by_status = $conn->query("
        SELECT r.status, COUNT(*) as count
        FROM results r
        JOIN enrollments e ON r.enrollment_id = e.id
        WHERE e.program_id = {$mrm_program['id']}
        GROUP BY r.status
    ");
    $verification['results_by_status'] = [];
    while ($row = $results_by_status->fetch_assoc()) {
        $verification['results_by_status'][] = $row;
    }
}

closeDBConnection($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Import - MRM Data</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container-fluid">
        <div class="page-header">
            <h1><i class="fas fa-check-circle me-2"></i>Verify Imported Data</h1>
            <p class="text-muted">Check that all your MRM data was imported correctly</p>
        </div>
        
        <?php if (!$mrm_program): ?>
        <div class="alert alert-danger">
            <h5><i class="fas fa-exclamation-triangle me-2"></i>MRM Program Not Found</h5>
            <p>The MRM program is not found in the database. Please ensure the database schema has been imported.</p>
            <a href="database/schema.sql" class="btn btn-primary">View Schema</a>
        </div>
        <?php else: ?>
        
        <!-- Summary Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-label">Applications</div>
                    <div class="stat-value"><?php echo number_format($verification['applications']['total']); ?></div>
                    <?php if ($verification['applications']['first_app']): ?>
                    <small>From <?php echo date('Y', strtotime($verification['applications']['first_app'])); ?> to <?php echo date('Y', strtotime($verification['applications']['last_app'])); ?></small>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card success">
                    <div class="stat-label">Enrollments</div>
                    <div class="stat-value"><?php echo number_format($verification['enrollments']['total']); ?></div>
                    <?php if ($verification['enrollments']['first_enroll']): ?>
                    <small>From <?php echo date('Y', strtotime($verification['enrollments']['first_enroll'])); ?> to <?php echo date('Y', strtotime($verification['enrollments']['last_enroll'])); ?></small>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card info">
                    <div class="stat-label">Units</div>
                    <div class="stat-value"><?php echo number_format($verification['units']['total']); ?></div>
                    <?php if ($verification['units']['unit_codes']): ?>
                    <small><?php echo substr($verification['units']['unit_codes'], 0, 50); ?><?php echo strlen($verification['units']['unit_codes']) > 50 ? '...' : ''; ?></small>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card warning">
                    <div class="stat-label">Results</div>
                    <div class="stat-value"><?php echo number_format($verification['results']['total']); ?></div>
                    <?php if ($verification['results']['students_with_results']): ?>
                    <small><?php echo $verification['results']['students_with_results']; ?> students</small>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Detailed Information -->
        <div class="row">
            <!-- Applications & Enrollments -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-users me-2"></i>Students Imported</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm">
                            <tr>
                                <th>Total Applications:</th>
                                <td><strong><?php echo number_format($verification['applications']['total']); ?></strong></td>
                            </tr>
                            <tr>
                                <th>Total Enrollments:</th>
                                <td><strong><?php echo number_format($verification['enrollments']['total']); ?></strong></td>
                            </tr>
                            <tr>
                                <th>Lecturers:</th>
                                <td><strong><?php echo number_format($verification['lecturers']['total']); ?></strong></td>
                            </tr>
                        </table>
                        
                        <?php if (!empty($verification['recent_students'])): ?>
                        <h6 class="mt-3">Recent Students:</h6>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover">
                                <thead>
                                    <tr>
                                        <th>Student #</th>
                                        <th>Name</th>
                                        <th>Gender</th>
                                        <th>Results</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($verification['recent_students'] as $student): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($student['student_number']); ?></td>
                                        <td><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($student['gender']); ?></td>
                                        <td><span class="badge bg-info"><?php echo $student['result_count']; ?></span></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Units & Results -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-book me-2"></i>Units & Results</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm">
                            <tr>
                                <th>Total Units:</th>
                                <td><strong><?php echo number_format($verification['units']['total']); ?></strong></td>
                            </tr>
                            <tr>
                                <th>Total Results:</th>
                                <td><strong><?php echo number_format($verification['results']['total']); ?></strong></td>
                            </tr>
                            <tr>
                                <th>Students with Results:</th>
                                <td><strong><?php echo number_format($verification['results']['students_with_results']); ?></strong></td>
                            </tr>
                            <?php if ($verification['results']['earliest_year']): ?>
                            <tr>
                                <th>Year Range:</th>
                                <td><strong><?php echo $verification['results']['earliest_year']; ?> - <?php echo $verification['results']['latest_year']; ?></strong></td>
                            </tr>
                            <?php endif; ?>
                        </table>
                        
                        <?php if (!empty($verification['results_by_year'])): ?>
                        <h6 class="mt-3">Results by Year:</h6>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover">
                                <thead>
                                    <tr>
                                        <th>Year</th>
                                        <th>Results</th>
                                        <th>Students</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($verification['results_by_year'] as $year_data): ?>
                                    <tr>
                                        <td><strong><?php echo $year_data['year']; ?></strong></td>
                                        <td><?php echo number_format($year_data['result_count']); ?></td>
                                        <td><?php echo number_format($year_data['student_count']); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Results by Status -->
        <?php if (!empty($verification['results_by_status'])): ?>
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Results by Status</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Status</th>
                                    <th>Count</th>
                                    <th>Percentage</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $total_results = array_sum(array_column($verification['results_by_status'], 'count'));
                                foreach ($verification['results_by_status'] as $status_data): 
                                    $percentage = $total_results > 0 ? ($status_data['count'] / $total_results * 100) : 0;
                                ?>
                                <tr>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo $status_data['status'] == 'Pass' ? 'success' : 
                                                ($status_data['status'] == 'Fail' ? 'danger' : 'warning'); 
                                        ?>"><?php echo $status_data['status']; ?></span>
                                    </td>
                                    <td><strong><?php echo number_format($status_data['count']); ?></strong></td>
                                    <td><?php echo number_format($percentage, 1); ?>%</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-list me-2"></i>All Unit Codes</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($verification['units']['unit_codes']): ?>
                        <p class="mb-2"><?php echo htmlspecialchars($verification['units']['unit_codes']); ?></p>
                        <?php else: ?>
                        <p class="text-muted">No units found</p>
                        <?php endif; ?>
                        
                        <h6 class="mt-3">All Lecturers:</h6>
                        <?php if ($verification['lecturers']['lecturer_names']): ?>
                        <p class="mb-0"><?php echo htmlspecialchars($verification['lecturers']['lecturer_names']); ?></p>
                        <?php else: ?>
                        <p class="text-muted">No lecturers found</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Quick Links -->
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-link me-2"></i>View Your Data</h5>
            </div>
            <div class="card-body">
                <p>Your imported data is now available in the following sections:</p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="results.php?program_id=<?php echo $mrm_program['id']; ?>" class="btn btn-primary">
                        <i class="fas fa-clipboard-list me-1"></i>View Results Registry
                    </a>
                    <a href="enrollments.php?program_id=<?php echo $mrm_program['id']; ?>" class="btn btn-success">
                        <i class="fas fa-user-graduate me-1"></i>View Enrollments
                    </a>
                    <a href="applications.php?program_id=<?php echo $mrm_program['id']; ?>" class="btn btn-info">
                        <i class="fas fa-file-alt me-1"></i>View Applications
                    </a>
                    <a href="reports.php" class="btn btn-warning">
                        <i class="fas fa-chart-bar me-1"></i>View Reports
                    </a>
                    <a href="import_mrm_data.php" class="btn btn-secondary">
                        <i class="fas fa-file-import me-1"></i>Import More Data
                    </a>
                </div>
            </div>
        </div>
        
        <?php endif; ?>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>

