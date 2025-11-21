<?php
require_once 'config/database.php';

$conn = getDBConnection();

// Check if deleted_at columns exist
$app_column_check = $conn->query("SHOW COLUMNS FROM applications LIKE 'deleted_at'");
$has_app_archive = $app_column_check && $app_column_check->num_rows > 0;

$enroll_column_check = $conn->query("SHOW COLUMNS FROM enrollments LIKE 'deleted_at'");
$has_enroll_archive = $enroll_column_check && $enroll_column_check->num_rows > 0;

// Get statistics
$stats = [];

// Total Applications
$app_where = $has_app_archive ? "WHERE deleted_at IS NULL" : "";
$result = $conn->query("SELECT COUNT(*) as total FROM applications $app_where");
$stats['total_applications'] = $result->fetch_assoc()['total'];

// Applications by Status
$app_where = $has_app_archive ? "WHERE deleted_at IS NULL" : "";
$result = $conn->query("SELECT application_status, COUNT(*) as count FROM applications $app_where GROUP BY application_status");
$stats['by_status'] = [];
while ($row = $result->fetch_assoc()) {
    $stats['by_status'][$row['application_status']] = $row['count'];
}

// Total Enrollments
$enroll_where = $has_enroll_archive ? "WHERE deleted_at IS NULL" : "";
$result = $conn->query("SELECT COUNT(*) as total FROM enrollments $enroll_where");
$stats['total_enrollments'] = $result->fetch_assoc()['total'];

// Graduated vs Not Graduated
$enroll_where = $has_enroll_archive ? "WHERE deleted_at IS NULL" : "";
$result = $conn->query("
    SELECT 
        CASE 
            WHEN graduation_date IS NOT NULL THEN 'Graduated'
            ELSE 'Not Graduated'
        END as status,
        COUNT(*) as count
    FROM enrollments
    $enroll_where
    GROUP BY status
");
$stats['graduation'] = ['Graduated' => 0, 'Not Graduated' => 0];
while ($row = $result->fetch_assoc()) {
    $stats['graduation'][$row['status']] = $row['count'];
}

// Graduation by Year
$enroll_where = $has_enroll_archive ? "AND deleted_at IS NULL" : "";
$result = $conn->query("
    SELECT 
        YEAR(graduation_date) as graduation_year,
        COUNT(*) as count
    FROM enrollments
    WHERE graduation_date IS NOT NULL $enroll_where
    GROUP BY YEAR(graduation_date)
    ORDER BY graduation_year DESC
");
$stats['graduation_by_year'] = [];
while ($row = $result->fetch_assoc()) {
    $stats['graduation_by_year'][$row['graduation_year']] = $row['count'];
}

// Applications by Program
$app_join_condition = $has_app_archive ? "LEFT JOIN applications a ON p.id = a.program_id AND a.deleted_at IS NULL" : "LEFT JOIN applications a ON p.id = a.program_id";
$result = $conn->query("
    SELECT p.program_name, COUNT(a.id) as count
    FROM programs p
    $app_join_condition
    GROUP BY p.id, p.program_name
    ORDER BY count DESC
");
$stats['by_program'] = [];
while ($row = $result->fetch_assoc()) {
    $stats['by_program'][] = $row;
}

// Recent Applications
$app_where = $has_app_archive ? "WHERE a.deleted_at IS NULL" : "";
$result = $conn->query("
    SELECT a.*, p.program_name, p.program_code
    FROM applications a
    JOIN programs p ON a.program_id = p.id
    $app_where
    ORDER BY a.created_at DESC
    LIMIT 10
");
$recent_applications = [];
while ($row = $result->fetch_assoc()) {
    $recent_applications[] = $row;
}

closeDBConnection($conn);
?>

<?php include 'includes/header.php'; ?>

<div class="page-header fade-in">
    <h1><i class="fas fa-tachometer-alt me-2"></i>Dashboard</h1>
    <p class="text-muted">Overview of Applications and Enrollments</p>
</div>

<!-- Statistics Cards -->
<div class="row fade-in">
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-label">Total Applications</div>
            <div class="stat-value"><?php echo number_format($stats['total_applications']); ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card success">
            <div class="stat-label">Total Enrollments</div>
            <div class="stat-value"><?php echo number_format($stats['total_enrollments']); ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card info">
            <div class="stat-label">Graduated Students</div>
            <div class="stat-value"><?php echo number_format($stats['graduation']['Graduated']); ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card warning">
            <div class="stat-label">Not Graduated</div>
            <div class="stat-value"><?php echo number_format($stats['graduation']['Not Graduated']); ?></div>
        </div>
    </div>
</div>

<!-- Applications by Status -->
<div class="row fade-in">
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
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($stats['by_status'] as $status => $count): ?>
                        <tr>
                            <td>
                                <span class="badge bg-<?php 
                                    echo $status == 'Accepted' ? 'success' : 
                                        ($status == 'Rejected' ? 'danger' : 
                                        ($status == 'Pending' ? 'warning' : 'secondary')); 
                                ?>"><?php echo $status; ?></span>
                            </td>
                            <td><?php echo number_format($count); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card fade-in">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-list me-2"></i>Applications by Program</h5>
            </div>
            <div class="card-body">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Program</th>
                            <th>Applications</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($stats['by_program'] as $program): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($program['program_name']); ?></td>
                            <td><?php echo number_format($program['count']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Graduation by Year -->
<?php if (!empty($stats['graduation_by_year'])): ?>
<div class="row fade-in">
    <div class="col-12">
        <div class="card fade-in">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-graduation-cap me-2"></i>Graduation Statistics by Year</h5>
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
                            <?php foreach ($stats['graduation_by_year'] as $year => $count): ?>
                            <tr>
                                <td><strong><?php echo $year; ?></strong></td>
                                <td><span class="badge bg-success" style="font-size: 1rem; padding: 0.5rem 1rem;"><?php echo number_format($count); ?></span></td>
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

<!-- Recent Applications -->
<div class="row fade-in">
    <div class="col-12">
        <div class="card fade-in">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-clock me-2"></i>Recent Applications</h5>
                <a href="applications.php" class="btn btn-light btn-sm" style="background: white; color: #667eea; border: 2px solid #667eea;">View All</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Name</th>
                                <th>Program</th>
                                <th>Status</th>
                                <th>Graduation Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recent_applications)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted">No applications found</td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($recent_applications as $app): ?>
                            <tr>
                                <td><?php echo date('M d, Y', strtotime($app['application_date'])); ?></td>
                                <td><?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($app['program_code']); ?></td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $app['application_status'] == 'Accepted' ? 'success' : 
                                            ($app['application_status'] == 'Rejected' ? 'danger' : 
                                            ($app['application_status'] == 'Pending' ? 'warning' : 'secondary')); 
                                    ?>"><?php echo $app['application_status']; ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $app['graduation_status'] == 'Graduated' ? 'success' : 
                                            ($app['graduation_status'] == 'In Progress' ? 'info' : 'secondary'); 
                                    ?>"><?php echo $app['graduation_status']; ?></span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

