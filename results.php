<?php
require_once 'config/database.php';

$conn = getDBConnection();

// Get programs
$programs_result = $conn->query("SELECT * FROM programs WHERE is_active = 1 ORDER BY program_name");
$programs = [];
while ($row = $programs_result->fetch_assoc()) {
    $programs[] = $row;
}

// Get enrollments for dropdown
$enrollments_result = $conn->query("
    SELECT e.*, a.first_name, a.last_name, p.program_name, p.program_code
    FROM enrollments e
    JOIN applications a ON e.application_id = a.id
    JOIN programs p ON e.program_id = p.id
    ORDER BY e.enrollment_date DESC
");
$all_enrollments = [];
while ($row = $enrollments_result->fetch_assoc()) {
    $all_enrollments[] = $row;
}

// Get units
$units_result = $conn->query("SELECT * FROM units WHERE is_active = 1 ORDER BY unit_name");
$units = [];
while ($row = $units_result->fetch_assoc()) {
    $units[] = $row;
}

// Get lecturers
$lecturers_result = $conn->query("SELECT * FROM lecturers WHERE is_active = 1 ORDER BY last_name, first_name");
$lecturers = [];
while ($row = $lecturers_result->fetch_assoc()) {
    $lecturers[] = $row;
}

// Get results with filters
$program_filter = isset($_GET['program_id']) ? intval($_GET['program_id']) : 0;
$enrollment_filter = isset($_GET['enrollment_id']) ? intval($_GET['enrollment_id']) : 0;
$unit_filter = isset($_GET['unit_id']) ? intval($_GET['unit_id']) : 0;

$query = "
    SELECT r.*, 
           e.student_number, a.first_name, a.last_name,
           p.program_name, p.program_code,
           u.unit_code, u.unit_name,
           l.first_name as lecturer_first, l.last_name as lecturer_last
    FROM results r
    JOIN enrollments e ON r.enrollment_id = e.id
    JOIN applications a ON e.application_id = a.id
    JOIN programs p ON e.program_id = p.id
    JOIN units u ON r.unit_id = u.id
    LEFT JOIN lecturers l ON r.lecturer_id = l.id
    WHERE 1=1
";

$params = [];
$types = '';

if ($program_filter > 0) {
    $query .= " AND p.id = ?";
    $params[] = $program_filter;
    $types .= 'i';
}

if ($enrollment_filter > 0) {
    $query .= " AND r.enrollment_id = ?";
    $params[] = $enrollment_filter;
    $types .= 'i';
}

if ($unit_filter > 0) {
    $query .= " AND r.unit_id = ?";
    $params[] = $unit_filter;
    $types .= 'i';
}

$query .= " ORDER BY r.year DESC, r.semester DESC, a.last_name, a.first_name";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$results = [];
while ($row = $result->fetch_assoc()) {
    $results[] = $row;
}

closeDBConnection($conn);
?>

<?php include 'includes/header.php'; ?>

<div class="page-header fade-in">
    <h1><i class="fas fa-clipboard-list me-2"></i>Results Registry</h1>
    <p class="text-muted">Manage student results by program</p>
</div>

<!-- Filters -->
<div class="filters-section">
    <form method="GET" action="results.php" class="row g-3">
        <div class="col-md-4">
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
        <div class="col-md-4">
            <label class="form-label">Student</label>
            <select name="enrollment_id" class="form-select">
                <option value="">All Students</option>
                <?php foreach ($all_enrollments as $enrollment): ?>
                <option value="<?php echo $enrollment['id']; ?>" <?php echo $enrollment_filter == $enrollment['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($enrollment['student_number'] . ' - ' . $enrollment['first_name'] . ' ' . $enrollment['last_name']); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label">&nbsp;</label>
            <div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-search me-1"></i>Filter</button>
                <a href="results.php" class="btn btn-secondary"><i class="fas fa-redo me-1"></i>Reset</a>
                <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#resultModal" onclick="openResultModal()">
                    <i class="fas fa-plus me-1"></i>Add Result
                </button>
            </div>
        </div>
    </form>
</div>

<!-- Results Table -->
<div class="card fade-in">
    <div class="card-header">
        <h5 class="mb-0">Results Registry (<?php echo count($results); ?>)</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Student Number</th>
                        <th>Student Name</th>
                        <th>Program</th>
                        <th>Unit Code</th>
                        <th>Unit Name</th>
                        <th>Lecturer</th>
                        <th>Semester</th>
                        <th>Year</th>
                        <th>Grade</th>
                        <th>Marks</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($results)): ?>
                    <tr>
                        <td colspan="12" class="text-center text-muted">No results found</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($results as $result): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($result['student_number']); ?></td>
                        <td><?php echo htmlspecialchars($result['first_name'] . ' ' . $result['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($result['program_code']); ?></td>
                        <td><?php echo htmlspecialchars($result['unit_code']); ?></td>
                        <td><?php echo htmlspecialchars($result['unit_name']); ?></td>
                        <td><?php echo $result['lecturer_first'] ? htmlspecialchars($result['lecturer_first'] . ' ' . $result['lecturer_last']) : '-'; ?></td>
                        <td><?php echo htmlspecialchars($result['semester']); ?></td>
                        <td><?php echo htmlspecialchars($result['year']); ?></td>
                        <td>
                            <?php if ($result['grade']): ?>
                                <span class="badge bg-<?php
                                    $grade = $result['grade'];
                                    if ($grade == 'HD' || $grade == 'DI') {
                                        echo 'success';
                                    } elseif ($grade == 'CR') {
                                        echo 'primary';
                                    } elseif ($grade == 'UP' || $grade == 'PA') {
                                        echo 'warning';
                                    } elseif ($grade == 'INC.') {
                                        echo 'danger';
                                    } else {
                                        echo 'secondary';
                                    }
                                ?>">
                                    <?php echo htmlspecialchars($result['grade']); ?>
                                </span>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td><?php echo $result['marks'] ? number_format($result['marks'], 2) : '-'; ?></td>
                        <td>
                            <span class="badge bg-<?php 
                                echo $result['status'] == 'Pass' ? 'success' : 
                                    ($result['status'] == 'Fail' ? 'danger' : 
                                    ($result['status'] == 'Incomplete' ? 'warning' : 'secondary')); 
                            ?>"><?php echo $result['status']; ?></span>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-warning" onclick="editResult(<?php echo $result['id']; ?>)">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-sm btn-danger btn-delete" onclick="deleteResult(<?php echo $result['id']; ?>)">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Result Modal -->
<div class="modal fade" id="resultModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Result Entry Form</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="resultForm" class="needs-validation" novalidate>
                <div class="modal-body">
                    <input type="hidden" id="result_id" name="id">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label required-field">Enrollment</label>
                            <select class="form-select" id="enrollment_id" name="enrollment_id" required>
                                <option value="">Select Student</option>
                                <?php foreach ($all_enrollments as $enrollment): ?>
                                <option value="<?php echo $enrollment['id']; ?>">
                                    <?php echo htmlspecialchars($enrollment['student_number'] . ' - ' . $enrollment['first_name'] . ' ' . $enrollment['last_name'] . ' (' . $enrollment['program_code'] . ')'); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label required-field">Unit</label>
                            <select class="form-select" id="unit_id" name="unit_id" required>
                                <option value="">Select Unit</option>
                                <?php foreach ($units as $unit): ?>
                                <option value="<?php echo $unit['id']; ?>">
                                    <?php echo htmlspecialchars($unit['unit_code'] . ' - ' . $unit['unit_name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Lecturer</label>
                            <select class="form-select" id="lecturer_id" name="lecturer_id">
                                <option value="">Select Lecturer</option>
                                <?php foreach ($lecturers as $lecturer): ?>
                                <option value="<?php echo $lecturer['id']; ?>">
                                    <?php echo htmlspecialchars($lecturer['first_name'] . ' ' . $lecturer['last_name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Semester</label>
                            <select class="form-select" id="semester" name="semester">
                                <option value="">Select Semester</option>
                                <option value="Semester 1">Semester 1</option>
                                <option value="Semester 2">Semester 2</option>
                                <option value="Semester 3">Semester 3</option>
                                <option value="Semester 4">Semester 4</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Year</label>
                            <input type="number" class="form-control" id="year" name="year" min="2000" max="2099" value="<?php echo date('Y'); ?>">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Marks <small class="text-muted">(0-100)</small></label>
                            <input type="number" class="form-control" id="marks" name="marks" step="0.01" min="0" max="100" placeholder="Enter marks">
                            <small class="form-text text-muted">Grade will be calculated automatically</small>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Grade <small class="text-muted">(Auto-calculated)</small></label>
                            <input type="text" class="form-control" id="grade" name="grade" placeholder="HD, DI, CR, UP, PA, INC." readonly style="background-color: #f8f9fa;">
                            <small class="form-text text-muted">
                                <strong>Grading Scale:</strong><br>
                                85-100: HD | 75-84: DI | 65-74: CR<br>
                                60-64: UP | 50-59: PA | 0-49: INC.
                            </small>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label required-field">Status <small class="text-muted">(Auto-calculated, can override)</small></label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="Incomplete">Incomplete</option>
                                <option value="Pass">Pass</option>
                                <option value="Fail">Fail</option>
                                <option value="Withdrawn">Withdrawn</option>
                            </select>
                            <small class="form-text text-muted">Auto-set: Pass (≥50) or Fail (&lt;50). Can be manually changed if needed.</small>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Comments</label>
                        <textarea class="form-control" id="comments" name="comments" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Result</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openResultModal() {
    document.getElementById('resultForm').reset();
    document.getElementById('result_id').value = '';
    document.getElementById('resultForm').classList.remove('was-validated');
    statusManuallyChanged = false;
    
    // Clear visual feedback
    document.getElementById('grade').classList.remove('border-success', 'border-danger', 'border-warning', 'border-primary');
    document.getElementById('status').classList.remove('border-success', 'border-danger', 'border-warning');
}

function editResult(id) {
    fetch(`api/results.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            Object.keys(data).forEach(key => {
                const field = document.getElementById(key);
                if (field) {
                    field.value = data[key] || '';
                }
            });
            document.getElementById('result_id').value = id;
            
            // Recalculate grade/status if marks exist
            const marks = document.getElementById('marks').value;
            if (marks) {
                const calculated = calculateGradeFromMarks(marks);
                if (calculated.grade) {
                    document.getElementById('grade').value = calculated.grade;
                    document.getElementById('status').value = calculated.status;
                }
            }
            
            const modal = new bootstrap.Modal(document.getElementById('resultModal'));
            modal.show();
        });
}

function deleteResult(id) {
    if (confirm('Are you sure you want to delete this result?')) {
        fetch(`api/results.php?id=${id}`, { method: 'DELETE' })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Error deleting result');
                }
            });
    }
}

// Auto-calculate grade and status from marks
function calculateGradeFromMarks(marks) {
    if (!marks || marks === '' || isNaN(marks)) {
        return { grade: '', status: 'Incomplete' };
    }
    
    const m = parseFloat(marks);
    
    let grade = '';
    let status = 'Incomplete';
    
    if (m >= 85 && m <= 100) {
        grade = 'HD';
        status = 'Pass';
    } else if (m >= 75 && m <= 84) {
        grade = 'DI';
        status = 'Pass';
    } else if (m >= 65 && m <= 74) {
        grade = 'CR';
        status = 'Pass';
    } else if (m >= 60 && m <= 64) {
        grade = 'UP';
        status = 'Pass';
    } else if (m >= 50 && m <= 59) {
        grade = 'PA';
        status = 'Pass';
    } else if (m >= 0 && m < 50) {
        grade = 'INC.';
        status = 'Fail';
    }
    
    return { grade: grade, status: status };
}

// Track if status was manually changed
let statusManuallyChanged = false;

// Update grade and status when marks are entered
document.getElementById('marks').addEventListener('input', function() {
    const marks = this.value;
    const calculated = calculateGradeFromMarks(marks);
    
    if (calculated.grade) {
        document.getElementById('grade').value = calculated.grade;
        
        // Only auto-update status if it wasn't manually changed to "Withdrawn"
        const currentStatus = document.getElementById('status').value;
        if (!statusManuallyChanged || currentStatus === 'Incomplete' || currentStatus === calculated.status) {
            document.getElementById('status').value = calculated.status;
            statusManuallyChanged = false;
        }
        
        // Visual feedback
        const gradeField = document.getElementById('grade');
        const statusField = document.getElementById('status');
        
        // Remove previous color classes
        gradeField.classList.remove('border-success', 'border-danger', 'border-warning', 'border-primary');
        statusField.classList.remove('border-success', 'border-danger', 'border-warning');
        
        // Add appropriate color based on grade
        if (calculated.grade === 'HD' || calculated.grade === 'DI') {
            gradeField.classList.add('border-success');
        } else if (calculated.grade === 'CR') {
            gradeField.classList.add('border-primary');
        } else if (calculated.grade === 'INC.') {
            gradeField.classList.add('border-danger');
        } else {
            gradeField.classList.add('border-warning');
        }
        
        if (calculated.status === 'Pass') {
            statusField.classList.add('border-success');
        } else if (calculated.status === 'Fail') {
            statusField.classList.add('border-danger');
        }
    } else {
        document.getElementById('grade').value = '';
        if (!statusManuallyChanged) {
            document.getElementById('status').value = 'Incomplete';
        }
    }
});

// Track manual status changes
document.getElementById('status').addEventListener('change', function() {
    if (this.value === 'Withdrawn') {
        statusManuallyChanged = true;
    }
});

document.getElementById('resultForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const data = {};
    formData.forEach((value, key) => {
        data[key] = value;
    });
    
    // Ensure grade and status are calculated if marks are provided
    if (data.marks && data.marks !== '') {
        const calculated = calculateGradeFromMarks(data.marks);
        if (calculated.grade) {
            data.grade = calculated.grade;
        }
        if (calculated.status && (!data.status || data.status === 'Incomplete')) {
            data.status = calculated.status;
        }
    }
    
    const method = data.id ? 'PUT' : 'POST';
    
    fetch('api/results.php', {
        method: method,
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            bootstrap.Modal.getInstance(document.getElementById('resultModal')).hide();
            location.reload();
        } else {
            alert('Error saving result: ' + (result.error || 'Unknown error'));
        }
    });
});
</script>

<?php include 'includes/footer.php'; ?>

