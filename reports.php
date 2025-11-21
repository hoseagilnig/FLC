<?php
require_once 'config/database.php';

$conn = getDBConnection();

// Get all programs
$programs_result = $conn->query("SELECT * FROM programs WHERE is_active = 1 ORDER BY program_name");
$programs = [];
while ($row = $programs_result->fetch_assoc()) {
    $programs[] = $row;
}

// Overall Statistics
$overall_stats = [];

// Total Applications by Program
$result = $conn->query("
    SELECT p.program_name, p.program_code, COUNT(a.id) as total_applications
    FROM programs p
    LEFT JOIN applications a ON p.id = a.program_id AND a.deleted_at IS NULL
    GROUP BY p.id, p.program_name, p.program_code
    ORDER BY total_applications DESC
");
$applications_by_program = [];
while ($row = $result->fetch_assoc()) {
    $applications_by_program[] = $row;
}

// Applications by Status
$result = $conn->query("
    SELECT application_status, COUNT(*) as count
    FROM applications
    WHERE deleted_at IS NULL
    GROUP BY application_status
");
$applications_by_status = [];
while ($row = $result->fetch_assoc()) {
    $applications_by_status[$row['application_status']] = $row['count'];
}

// Total Enrollments by Program
$result = $conn->query("
    SELECT p.program_name, p.program_code, COUNT(e.id) as total_enrollments
    FROM programs p
    LEFT JOIN enrollments e ON p.id = e.program_id AND e.deleted_at IS NULL
    GROUP BY p.id, p.program_name, p.program_code
    ORDER BY total_enrollments DESC
");
$enrollments_by_program = [];
while ($row = $result->fetch_assoc()) {
    $enrollments_by_program[] = $row;
}

// Graduation Statistics
$result = $conn->query("
    SELECT 
        p.program_name,
        p.program_code,
        COUNT(e.id) as total_enrolled,
        SUM(CASE WHEN e.graduation_date IS NOT NULL THEN 1 ELSE 0 END) as graduated,
        SUM(CASE WHEN e.graduation_date IS NULL THEN 1 ELSE 0 END) as not_graduated
    FROM programs p
    LEFT JOIN enrollments e ON p.id = e.program_id AND e.deleted_at IS NULL
    GROUP BY p.id, p.program_name, p.program_code
    ORDER BY total_enrolled DESC
");
$graduation_stats = [];
while ($row = $result->fetch_assoc()) {
    $graduation_stats[] = $row;
}

// Graduation by Year (Overall)
$result = $conn->query("
    SELECT 
        YEAR(graduation_date) as graduation_year,
        COUNT(*) as count
    FROM enrollments
    WHERE graduation_date IS NOT NULL AND deleted_at IS NULL
    GROUP BY YEAR(graduation_date)
    ORDER BY graduation_year DESC
");
$graduation_by_year = [];
while ($row = $result->fetch_assoc()) {
    $graduation_by_year[] = $row;
}

// Graduation by Year and Program
$result = $conn->query("
    SELECT 
        p.program_code,
        p.program_name,
        YEAR(e.graduation_date) as graduation_year,
        COUNT(*) as count
    FROM enrollments e
    JOIN programs p ON e.program_id = p.id
    WHERE e.graduation_date IS NOT NULL AND e.deleted_at IS NULL
    GROUP BY p.id, p.program_code, p.program_name, YEAR(e.graduation_date)
    ORDER BY graduation_year DESC, p.program_name
");
$graduation_by_year_program = [];
while ($row = $result->fetch_assoc()) {
    $graduation_by_year_program[] = $row;
}

// Overall Graduation Count
$result = $conn->query("
    SELECT 
        SUM(CASE WHEN graduation_date IS NOT NULL THEN 1 ELSE 0 END) as graduated,
        SUM(CASE WHEN graduation_date IS NULL THEN 1 ELSE 0 END) as not_graduated
    FROM enrollments
    WHERE deleted_at IS NULL
");
$overall_graduation = $result->fetch_assoc();

// Applications by Gender
$result = $conn->query("
    SELECT gender, COUNT(*) as count
    FROM applications
    WHERE deleted_at IS NULL
    GROUP BY gender
");
$applications_by_gender = [];
while ($row = $result->fetch_assoc()) {
    $applications_by_gender[] = $row;
}

// Applications by Sector
$result = $conn->query("
    SELECT sector, COUNT(*) as count
    FROM applications
    WHERE deleted_at IS NULL
    GROUP BY sector
");
$applications_by_sector = [];
while ($row = $result->fetch_assoc()) {
    $applications_by_sector[] = $row;
}

// Applications by Province
$result = $conn->query("
    SELECT province, COUNT(*) as count
    FROM applications
    WHERE province IS NOT NULL AND province != '' AND deleted_at IS NULL
    GROUP BY province
    ORDER BY count DESC
    LIMIT 10
");
$applications_by_province = [];
while ($row = $result->fetch_assoc()) {
    $applications_by_province[] = $row;
}

// Student Type Statistics
$result = $conn->query("
    SELECT student_type, COUNT(*) as count
    FROM applications
    WHERE deleted_at IS NULL
    GROUP BY student_type
");
$applications_by_type = [];
while ($row = $result->fetch_assoc()) {
    $applications_by_type[] = $row;
}

closeDBConnection($conn);
?>

<?php include 'includes/header.php'; ?>

<div class="page-header fade-in">
    <h1><i class="fas fa-chart-bar me-2"></i>Reports & Statistics</h1>
    <p class="text-muted">Comprehensive reports and analytics</p>
</div>

<!-- Overall Statistics -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-label">Total Applications</div>
            <div class="stat-value"><?php echo number_format(array_sum($applications_by_status)); ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card success">
            <div class="stat-label">Total Enrollments</div>
            <div class="stat-value"><?php echo number_format($overall_graduation['graduated'] + $overall_graduation['not_graduated']); ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card info">
            <div class="stat-label">Graduated Students</div>
            <div class="stat-value"><?php echo number_format($overall_graduation['graduated']); ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card warning">
            <div class="stat-label">Not Graduated</div>
            <div class="stat-value"><?php echo number_format($overall_graduation['not_graduated']); ?></div>
        </div>
    </div>
</div>

<!-- Applications by Program -->
<div class="row mb-4">
    <div class="col-md-6">
        <div class="card fade-in">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-list me-2"></i>Applications by Program</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Program</th>
                                <th>Applications</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($applications_by_program as $stat): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($stat['program_code'] . ' - ' . $stat['program_name']); ?></td>
                                <td><strong><?php echo number_format($stat['total_applications']); ?></strong></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card fade-in">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Applications by Status</h5>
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
                        $total = array_sum($applications_by_status);
                        foreach ($applications_by_status as $status => $count): 
                            $percentage = $total > 0 ? ($count / $total * 100) : 0;
                        ?>
                        <tr>
                            <td>
                                <span class="badge bg-<?php 
                                    echo $status == 'Accepted' ? 'success' : 
                                        ($status == 'Rejected' ? 'danger' : 
                                        ($status == 'Pending' ? 'warning' : 'secondary')); 
                                ?>"><?php echo $status; ?></span>
                            </td>
                            <td><strong><?php echo number_format($count); ?></strong></td>
                            <td><?php echo number_format($percentage, 1); ?>%</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Enrollments and Graduation Statistics -->
<div class="row mb-4">
    <div class="col-md-6">
        <div class="card fade-in">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-user-graduate me-2"></i>Enrollments by Program</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Program</th>
                                <th>Enrollments</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($enrollments_by_program as $stat): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($stat['program_code'] . ' - ' . $stat['program_name']); ?></td>
                                <td><strong><?php echo number_format($stat['total_enrollments']); ?></strong></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card fade-in">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-graduation-cap me-2"></i>Graduation Statistics by Program</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Program</th>
                                <th>Total</th>
                                <th>Graduated</th>
                                <th>Not Graduated</th>
                                <th>% Graduated</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($graduation_stats as $stat): 
                                $graduation_rate = $stat['total_enrolled'] > 0 ? 
                                    ($stat['graduated'] / $stat['total_enrolled'] * 100) : 0;
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($stat['program_code']); ?></td>
                                <td><strong><?php echo number_format($stat['total_enrolled']); ?></strong></td>
                                <td><span class="badge bg-success"><?php echo number_format($stat['graduated']); ?></span></td>
                                <td><span class="badge bg-secondary"><?php echo number_format($stat['not_graduated']); ?></span></td>
                                <td><strong><?php echo number_format($graduation_rate, 1); ?>%</strong></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Additional Statistics -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="card fade-in">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-venus-mars me-2"></i>Applications by Gender</h5>
            </div>
            <div class="card-body">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Gender</th>
                            <th>Count</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($applications_by_gender as $stat): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($stat['gender']); ?></td>
                            <td><strong><?php echo number_format($stat['count']); ?></strong></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card fade-in">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-building me-2"></i>Applications by Sector</h5>
            </div>
            <div class="card-body">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Sector</th>
                            <th>Count</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($applications_by_sector as $stat): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($stat['sector']); ?></td>
                            <td><strong><?php echo number_format($stat['count']); ?></strong></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card fade-in">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-user-tag me-2"></i>Applications by Student Type</h5>
            </div>
            <div class="card-body">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Count</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($applications_by_type as $stat): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($stat['student_type']); ?></td>
                            <td><strong><?php echo number_format($stat['count']); ?></strong></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Applications by Province -->
<?php if (!empty($applications_by_province)): ?>
<div class="row mb-4">
    <div class="col-12">
        <div class="card fade-in">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-map-marker-alt me-2"></i>Top 10 Provinces by Applications</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Province</th>
                                <th>Applications</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($applications_by_province as $stat): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($stat['province']); ?></td>
                                <td><strong><?php echo number_format($stat['count']); ?></strong></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Graduation by Year -->
<?php if (!empty($graduation_by_year)): ?>
<div class="row mb-4">
    <div class="col-md-6">
        <div class="card fade-in">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-calendar-alt me-2"></i>Graduation Statistics by Year</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Graduation Year</th>
                                <th>Number of Graduates</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($graduation_by_year as $stat): ?>
                            <tr>
                                <td><strong><?php echo $stat['graduation_year']; ?></strong></td>
                                <td><span class="badge bg-success" style="font-size: 1rem; padding: 0.5rem 1rem;"><?php echo number_format($stat['count']); ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card fade-in">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-list-alt me-2"></i>Graduation by Year and Program</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Year</th>
                                <th>Program</th>
                                <th>Graduates</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($graduation_by_year_program as $stat): ?>
                            <tr>
                                <td><strong><?php echo $stat['graduation_year']; ?></strong></td>
                                <td><?php echo htmlspecialchars($stat['program_code'] . ' - ' . $stat['program_name']); ?></td>
                                <td><span class="badge bg-info"><?php echo number_format($stat['count']); ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Export Options -->
<div class="card fade-in no-print">
    <div class="card-header">
        <h5 class="mb-0"><i class="fas fa-download me-2"></i>Export Reports</h5>
    </div>
    <div class="card-body">
        <p class="text-muted">Export comprehensive reports for further analysis.</p>
        <button class="btn btn-primary" onclick="window.print()">
            <i class="fas fa-print me-1"></i>Print Report
        </button>
        <button class="btn btn-success" onclick="exportToCSV()">
            <i class="fas fa-file-csv me-1"></i>Export to CSV
        </button>
    </div>
</div>

<style>
@media print {
    .no-print {
        display: none !important;
    }
    
    /* Reduce overall font sizes */
    body {
        font-size: 11px !important;
        line-height: 1.3 !important;
    }
    
    h1 {
        font-size: 18px !important;
        margin-bottom: 8px !important;
    }
    
    h5 {
        font-size: 13px !important;
        margin-bottom: 5px !important;
    }
    
    /* Reduce padding and margins */
    .container-fluid {
        padding: 10px !important;
    }
    
    .page-header {
        margin-bottom: 15px !important;
        padding-bottom: 8px !important;
    }
    
    .card {
        margin-bottom: 10px !important;
        page-break-inside: avoid;
    }
    
    .card-header {
        padding: 8px 12px !important;
        margin-bottom: 0 !important;
    }
    
    .card-body {
        padding: 10px 12px !important;
    }
    
    /* Make stat cards more compact */
    .stat-card {
        padding: 8px !important;
        margin-bottom: 8px !important;
    }
    
    .stat-label {
        font-size: 10px !important;
        margin-bottom: 3px !important;
    }
    
    .stat-value {
        font-size: 20px !important;
    }
    
    /* Compact tables */
    .table {
        font-size: 10px !important;
        margin-bottom: 0 !important;
    }
    
    .table th,
    .table td {
        padding: 4px 6px !important;
        font-size: 10px !important;
    }
    
    .table thead th {
        font-size: 10px !important;
        font-weight: 600 !important;
    }
    
    /* Reduce badge sizes */
    .badge {
        font-size: 9px !important;
        padding: 2px 6px !important;
    }
    
    /* Remove unnecessary spacing */
    .row {
        margin-bottom: 10px !important;
    }
    
    .mb-4 {
        margin-bottom: 10px !important;
    }
    
    /* Hide navigation and footer */
    .navbar,
    footer,
    .navbar-brand {
        display: none !important;
    }
    
    /* Page break control */
    .card {
        page-break-inside: avoid;
    }
    
    /* Reduce margins on page */
    @page {
        margin: 1cm !important;
    }
    
    /* Make text muted less visible in print */
    .text-muted {
        color: #666 !important;
        font-size: 9px !important;
    }
}
</style>

<script>
function exportToCSV() {
    // This would typically call a server-side script to generate CSV
    alert('CSV export functionality can be implemented to export all data to CSV format.');
}
</script>

<?php include 'includes/footer.php'; ?>

