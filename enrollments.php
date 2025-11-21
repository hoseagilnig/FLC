<?php
require_once 'config/database.php';

$conn = getDBConnection();

// Get programs
$programs_result = $conn->query("SELECT * FROM programs WHERE is_active = 1 ORDER BY program_name");
$programs = [];
while ($row = $programs_result->fetch_assoc()) {
    $programs[] = $row;
}

// Get enrollments with filters
$program_filter = isset($_GET['program_id']) ? intval($_GET['program_id']) : 0;
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$graduation_year_filter = isset($_GET['graduation_year']) ? intval($_GET['graduation_year']) : 0;
$search = isset($_GET['search']) ? $_GET['search'] : '';

$query = "
    SELECT e.*, a.first_name, a.last_name, a.email, a.phone, 
           p.program_name, p.program_code,
           CASE 
               WHEN e.graduation_date IS NOT NULL THEN 'Graduated'
               ELSE 'Not Graduated'
           END as graduation_status,
           YEAR(e.graduation_date) as graduation_year
    FROM enrollments e
    JOIN applications a ON e.application_id = a.id
    JOIN programs p ON e.program_id = p.id
    WHERE 1=1
";

$params = [];
$types = '';

if ($program_filter > 0) {
    $query .= " AND e.program_id = ?";
    $params[] = $program_filter;
    $types .= 'i';
}

if ($status_filter) {
    $query .= " AND e.enrollment_status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if ($graduation_year_filter > 0) {
    $query .= " AND YEAR(e.graduation_date) = ?";
    $params[] = $graduation_year_filter;
    $types .= 'i';
}

if ($search) {
    $query .= " AND (a.first_name LIKE ? OR a.last_name LIKE ? OR e.student_number LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $types .= 'sss';
}

$query .= " ORDER BY e.enrollment_date DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$enrollments = [];
while ($row = $result->fetch_assoc()) {
    $enrollments[] = $row;
}

// Get applications that can be enrolled (Accepted but not yet enrolled)
$accepted_apps_result = $conn->query("
    SELECT a.*, p.program_name, p.program_code
    FROM applications a
    JOIN programs p ON a.program_id = p.id
    WHERE a.application_status = 'Accepted'
    AND a.id NOT IN (SELECT application_id FROM enrollments)
    ORDER BY a.application_date DESC
");
$accepted_applications = [];
while ($row = $accepted_apps_result->fetch_assoc()) {
    $accepted_applications[] = $row;
}

closeDBConnection($conn);
?>

<?php include 'includes/header.php'; ?>

<div class="page-header fade-in">
    <h1><i class="fas fa-user-graduate me-2"></i>Enrollments Management</h1>
    <p class="text-muted">Manage student enrollments</p>
</div>

<!-- Filters -->
<div class="filters-section">
    <form method="GET" action="enrollments.php" class="row g-3">
        <div class="col-md-3">
            <label class="form-label">Search</label>
            <input type="text" name="search" class="form-control" placeholder="Name, Student Number..." value="<?php echo htmlspecialchars($search); ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label">Program</label>
            <select name="program_id" class="form-select">
                <option value="">All Programs</option>
                <?php foreach ($programs as $program): ?>
                <option value="<?php echo $program['id']; ?>" <?php echo $program_filter == $program['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($program['program_name']); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
                <option value="">All Statuses</option>
                <option value="Active" <?php echo $status_filter == 'Active' ? 'selected' : ''; ?>>Active</option>
                <option value="Completed" <?php echo $status_filter == 'Completed' ? 'selected' : ''; ?>>Completed</option>
                <option value="Withdrawn" <?php echo $status_filter == 'Withdrawn' ? 'selected' : ''; ?>>Withdrawn</option>
                <option value="Suspended" <?php echo $status_filter == 'Suspended' ? 'selected' : ''; ?>>Suspended</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Graduation Year</label>
            <select name="graduation_year" class="form-select">
                <option value="">All Years</option>
                <?php
                // Get distinct graduation years
                $years_result = $conn->query("
                    SELECT DISTINCT YEAR(graduation_date) as year 
                    FROM enrollments 
                    WHERE graduation_date IS NOT NULL 
                    ORDER BY year DESC
                ");
                while ($year_row = $years_result->fetch_assoc()):
                ?>
                <option value="<?php echo $year_row['year']; ?>" <?php echo $graduation_year_filter == $year_row['year'] ? 'selected' : ''; ?>>
                    <?php echo $year_row['year']; ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">&nbsp;</label>
            <div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-search me-1"></i>Filter</button>
                <a href="enrollments.php" class="btn btn-secondary"><i class="fas fa-redo me-1"></i>Reset</a>
                <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#enrollmentModal" onclick="openEnrollmentModal()">
                    <i class="fas fa-plus me-1"></i>New Enrollment
                </button>
            </div>
        </div>
    </form>
</div>

<!-- Enrollments Table -->
<div class="card fade-in">
    <div class="card-header">
        <h5 class="mb-0">Enrollments (<?php echo count($enrollments); ?>)</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Student Number</th>
                        <th>Name</th>
                        <th>Program</th>
                        <th>Enrollment Date</th>
                        <th>Status</th>
                        <th>Graduation Year</th>
                        <th>Graduation Date</th>
                        <th>Graduation Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($enrollments)): ?>
                    <tr>
                        <td colspan="9" class="text-center text-muted">No enrollments found</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($enrollments as $enrollment): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($enrollment['student_number']); ?></td>
                        <td><?php echo htmlspecialchars($enrollment['first_name'] . ' ' . $enrollment['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($enrollment['program_code']); ?></td>
                        <td><?php echo date('M d, Y', strtotime($enrollment['enrollment_date'])); ?></td>
                        <td>
                            <span class="badge bg-<?php 
                                echo $enrollment['enrollment_status'] == 'Active' ? 'success' : 
                                    ($enrollment['enrollment_status'] == 'Completed' ? 'info' : 
                                    ($enrollment['enrollment_status'] == 'Withdrawn' ? 'danger' : 'warning')); 
                            ?>"><?php echo $enrollment['enrollment_status']; ?></span>
                        </td>
                        <td>
                            <?php if ($enrollment['graduation_year']): ?>
                                <strong><?php echo $enrollment['graduation_year']; ?></strong>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $enrollment['graduation_date'] ? date('M d, Y', strtotime($enrollment['graduation_date'])) : '-'; ?></td>
                        <td>
                            <span class="badge bg-<?php echo $enrollment['graduation_status'] == 'Graduated' ? 'success' : 'secondary'; ?>">
                                <?php echo $enrollment['graduation_status']; ?>
                            </span>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-primary" onclick="viewEnrollment(<?php echo $enrollment['id']; ?>)">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="btn btn-sm btn-warning" onclick="editEnrollment(<?php echo $enrollment['id']; ?>)">
                                <i class="fas fa-edit"></i>
                            </button>
                            <a href="results.php?enrollment_id=<?php echo $enrollment['id']; ?>" class="btn btn-sm btn-info">
                                <i class="fas fa-clipboard-list"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Enrollment Modal -->
<div class="modal fade" id="enrollmentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Enrollment Form</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="enrollmentForm" class="needs-validation" novalidate>
                <div class="modal-body">
                    <input type="hidden" id="enrollment_id" name="id">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label required-field">Application</label>
                            <select class="form-select" id="application_id" name="application_id" required>
                                <option value="">Select Application</option>
                                <?php foreach ($accepted_applications as $app): ?>
                                <option value="<?php echo $app['id']; ?>" data-program="<?php echo $app['program_id']; ?>">
                                    <?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name'] . ' - ' . $app['program_code']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label required-field">Program</label>
                            <select class="form-select" id="program_id" name="program_id" required>
                                <option value="">Select Program</option>
                                <?php foreach ($programs as $program): ?>
                                <option value="<?php echo $program['id']; ?>"><?php echo htmlspecialchars($program['program_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label required-field">Student Number</label>
                            <input type="text" class="form-control" id="student_number" name="student_number" required>
                            <small class="text-muted">Leave blank to auto-generate</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label required-field">Enrollment Date</label>
                            <input type="date" class="form-control" id="enrollment_date" name="enrollment_date" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label required-field">Enrollment Status</label>
                            <select class="form-select" id="enrollment_status" name="enrollment_status" required>
                                <option value="Active">Active</option>
                                <option value="Completed">Completed</option>
                                <option value="Withdrawn">Withdrawn</option>
                                <option value="Suspended">Suspended</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Graduation Date</label>
                            <input type="date" class="form-control" id="graduation_date" name="graduation_date">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Enrollment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openEnrollmentModal() {
    document.getElementById('enrollmentForm').reset();
    document.getElementById('enrollment_id').value = '';
    document.getElementById('enrollmentForm').classList.remove('was-validated');
}

document.getElementById('application_id').addEventListener('change', function() {
    const selectedOption = this.options[this.selectedIndex];
    if (selectedOption.value) {
        const programId = selectedOption.getAttribute('data-program');
        document.getElementById('program_id').value = programId;
        
        // Auto-generate student number
        const programCode = selectedOption.text.split(' - ')[1];
        if (programCode && !document.getElementById('enrollment_id').value) {
            const studentNumber = window.FLC.generateStudentNumber(programCode);
            document.getElementById('student_number').value = studentNumber;
        }
    }
});

function editEnrollment(id) {
    fetch(`api/enrollments.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            Object.keys(data).forEach(key => {
                const field = document.getElementById(key);
                if (field) {
                    field.value = data[key] || '';
                }
            });
            document.getElementById('enrollment_id').value = id;
            
            const modal = new bootstrap.Modal(document.getElementById('enrollmentModal'));
            modal.show();
        });
}

function viewEnrollment(id) {
    editEnrollment(id);
}

document.getElementById('enrollmentForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const data = {};
    formData.forEach((value, key) => {
        data[key] = value;
    });
    
    const method = data.id ? 'PUT' : 'POST';
    
    fetch('api/enrollments.php', {
        method: method,
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            bootstrap.Modal.getInstance(document.getElementById('enrollmentModal')).hide();
            location.reload();
        } else {
            alert('Error saving enrollment: ' + (result.error || 'Unknown error'));
        }
    });
});
</script>

<?php include 'includes/footer.php'; ?>

