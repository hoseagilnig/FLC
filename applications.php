<?php
require_once 'config/database.php';

$conn = getDBConnection();

// Check if deleted_at column exists
$column_check = $conn->query("SHOW COLUMNS FROM applications LIKE 'deleted_at'");
$has_archive = $column_check && $column_check->num_rows > 0;

// Get programs for dropdown
$programs_result = $conn->query("SELECT * FROM programs WHERE is_active = 1 ORDER BY program_name");
$programs = [];
while ($row = $programs_result->fetch_assoc()) {
    $programs[] = $row;
}

// Get applications with filters
$program_filter = isset($_GET['program_id']) ? intval($_GET['program_id']) : 0;
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

$query = "
    SELECT a.*, p.program_name, p.program_code
    FROM applications a
    JOIN programs p ON a.program_id = p.id
    WHERE 1=1
";

// Only filter deleted records if archive column exists
if ($has_archive) {
    $query .= " AND a.deleted_at IS NULL";
}

$params = [];
$types = '';

if ($program_filter > 0) {
    $query .= " AND a.program_id = ?";
    $params[] = $program_filter;
    $types .= 'i';
}

if ($status_filter) {
    $query .= " AND a.application_status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if ($search) {
    $query .= " AND (a.first_name LIKE ? OR a.last_name LIKE ? OR a.email LIKE ? OR a.phone LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $types .= 'ssss';
}

$query .= " ORDER BY a.created_at DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$applications = [];
while ($row = $result->fetch_assoc()) {
    $applications[] = $row;
}

closeDBConnection($conn);
?>

<?php include 'includes/header.php'; ?>

<div class="page-header fade-in">
    <h1><i class="fas fa-file-alt me-2"></i>Applications Management</h1>
    <p class="text-muted">Manage student applications</p>
</div>

<!-- Filters -->
<div class="filters-section">
    <form method="GET" action="applications.php" class="row g-3">
        <div class="col-md-3">
            <label class="form-label">Search</label>
            <input type="text" name="search" class="form-control" placeholder="Name, Email, Phone..." value="<?php echo htmlspecialchars($search); ?>">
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
        <div class="col-md-3">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
                <option value="">All Statuses</option>
                <option value="Pending" <?php echo $status_filter == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                <option value="Accepted" <?php echo $status_filter == 'Accepted' ? 'selected' : ''; ?>>Accepted</option>
                <option value="Rejected" <?php echo $status_filter == 'Rejected' ? 'selected' : ''; ?>>Rejected</option>
                <option value="Withdrawn" <?php echo $status_filter == 'Withdrawn' ? 'selected' : ''; ?>>Withdrawn</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">&nbsp;</label>
            <div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-search me-1"></i>Filter</button>
                <a href="applications.php" class="btn btn-secondary"><i class="fas fa-redo me-1"></i>Reset</a>
                <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#applicationModal" onclick="openApplicationModal()">
                    <i class="fas fa-plus me-1"></i>New Application
                </button>
            </div>
        </div>
    </form>
</div>

<!-- Applications Table -->
<div class="card fade-in">
    <div class="card-header">
        <h5 class="mb-0">Applications (<?php echo count($applications); ?>)</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Name</th>
                        <th>Program</th>
                        <th>Gender</th>
                        <th>Province</th>
                        <th>Contact</th>
                        <th>Status</th>
                        <th>Graduation</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($applications)): ?>
                    <tr>
                        <td colspan="9" class="text-center text-muted">No applications found</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($applications as $app): ?>
                    <tr>
                        <td><?php echo date('M d, Y', strtotime($app['application_date'])); ?></td>
                        <td><?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($app['program_code']); ?></td>
                        <td><?php echo htmlspecialchars($app['gender']); ?></td>
                        <td><?php echo htmlspecialchars($app['province']); ?></td>
                        <td>
                            <?php if ($app['email']): ?>
                                <div><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($app['email']); ?></div>
                            <?php endif; ?>
                            <?php if ($app['phone']): ?>
                                <div><i class="fas fa-phone"></i> <?php echo htmlspecialchars($app['phone']); ?></div>
                            <?php endif; ?>
                        </td>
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
                        <td>
                            <button class="btn btn-sm btn-primary" onclick="viewApplication(<?php echo $app['id']; ?>)">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="btn btn-sm btn-warning" onclick="editApplication(<?php echo $app['id']; ?>)">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-sm btn-danger btn-delete" onclick="deleteApplication(<?php echo $app['id']; ?>)">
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

<!-- Application Modal -->
<div class="modal fade" id="applicationModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Application Form</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="applicationForm" class="needs-validation" novalidate>
                <div class="modal-body">
                    <input type="hidden" id="application_id" name="id">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label required-field">Program</label>
                            <select class="form-select" id="program_id" name="program_id" required>
                                <option value="">Select Program</option>
                                <?php foreach ($programs as $program): ?>
                                <option value="<?php echo $program['id']; ?>"><?php echo htmlspecialchars($program['program_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label required-field">Application Date</label>
                            <input type="date" class="form-control" id="application_date" name="application_date" required>
                        </div>
                    </div>
                    
                    <h6 class="mt-3 mb-2">Personal Information</h6>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label required-field">First Name</label>
                            <input type="text" class="form-control" id="first_name" name="first_name" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label required-field">Last Name</label>
                            <input type="text" class="form-control" id="last_name" name="last_name" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label required-field">Gender</label>
                            <select class="form-select" id="gender" name="gender" required>
                                <option value="">Select</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Date of Birth</label>
                            <input type="date" class="form-control" id="date_of_birth" name="date_of_birth">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Age</label>
                            <input type="number" class="form-control" id="age" name="age" min="0">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label required-field">Marital Status</label>
                            <select class="form-select" id="marital_status" name="marital_status" required>
                                <option value="">Select</option>
                                <option value="Single">Single</option>
                                <option value="Married">Married</option>
                                <option value="Divorced">Divorced</option>
                                <option value="Widowed">Widowed</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label required-field">Student Type</label>
                            <select class="form-select" id="student_type" name="student_type" required>
                                <option value="New">New Student</option>
                                <option value="Re-admitting">Re-admitting Student</option>
                            </select>
                        </div>
                    </div>
                    
                    <h6 class="mt-3 mb-2">Contact Information</h6>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone</label>
                            <input type="text" class="form-control" id="phone" name="phone">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Address</label>
                        <textarea class="form-control" id="address" name="address" rows="2"></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Province</label>
                            <input type="text" class="form-control" id="province" name="province">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Region</label>
                            <input type="text" class="form-control" id="region" name="region">
                        </div>
                    </div>
                    
                    <h6 class="mt-3 mb-2">Next of Kin</h6>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Name</label>
                            <input type="text" class="form-control" id="next_of_kin_name" name="next_of_kin_name">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Relationship</label>
                            <input type="text" class="form-control" id="next_of_kin_relationship" name="next_of_kin_relationship">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Contact</label>
                            <input type="text" class="form-control" id="next_of_kin_contact" name="next_of_kin_contact">
                        </div>
                    </div>
                    
                    <h6 class="mt-3 mb-2">Employment Information</h6>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label required-field">Sector</label>
                            <select class="form-select" id="sector" name="sector" required>
                                <option value="">Select</option>
                                <option value="Private">Private</option>
                                <option value="Public">Public</option>
                                <option value="NGO">NGO</option>
                                <option value="Self-employed">Self-employed</option>
                                <option value="Unemployed">Unemployed</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Employer</label>
                            <input type="text" class="form-control" id="employer" name="employer">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Job Title</label>
                        <input type="text" class="form-control" id="job_title" name="job_title">
                    </div>
                    
                    <h6 class="mt-3 mb-2">Application Status</h6>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label required-field">Status</label>
                            <select class="form-select" id="application_status" name="application_status" required>
                                <option value="Pending">Pending</option>
                                <option value="Accepted">Accepted</option>
                                <option value="Rejected">Rejected</option>
                                <option value="Withdrawn">Withdrawn</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label required-field">Graduation Status</label>
                            <select class="form-select" id="graduation_status" name="graduation_status" required>
                                <option value="Not Graduated">Not Graduated</option>
                                <option value="Graduated">Graduated</option>
                                <option value="In Progress">In Progress</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Application Comments</label>
                        <textarea class="form-control" id="application_comments" name="application_comments" rows="2"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Graduation Comments</label>
                        <textarea class="form-control" id="graduation_comments" name="graduation_comments" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Application</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openApplicationModal() {
    document.getElementById('applicationForm').reset();
    document.getElementById('application_id').value = '';
    document.getElementById('applicationForm').classList.remove('was-validated');
}

function viewApplication(id) {
    fetch(`api/applications.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            // Populate form with data
            Object.keys(data).forEach(key => {
                const field = document.getElementById(key);
                if (field) {
                    field.value = data[key] || '';
                }
            });
            document.getElementById('application_id').value = id;
            
            // Show modal in read-only mode or open edit
            editApplication(id);
        });
}

function editApplication(id) {
    fetch(`api/applications.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            Object.keys(data).forEach(key => {
                const field = document.getElementById(key);
                if (field) {
                    field.value = data[key] || '';
                }
            });
            document.getElementById('application_id').value = id;
            
            const modal = new bootstrap.Modal(document.getElementById('applicationModal'));
            modal.show();
        });
}

function deleteApplication(id) {
    if (confirm('Are you sure you want to delete this application? It will be archived and can be restored later.')) {
        fetch(`api/applications.php?id=${id}`, { method: 'DELETE' })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Application deleted successfully. It has been archived and can be restored from the Archive page.');
                    location.reload();
                } else {
                    alert('Error deleting application: ' + (data.error || 'Unknown error'));
                    console.error('Delete error:', data);
                }
            })
            .catch(error => {
                console.error('Delete error:', error);
                alert('Error deleting application. Please check the console for details.');
            });
    }
}

document.getElementById('applicationForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const data = {};
    formData.forEach((value, key) => {
        data[key] = value;
    });
    
    const method = data.id ? 'PUT' : 'POST';
    const url = 'api/applications.php';
    
    fetch(url, {
        method: method,
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            bootstrap.Modal.getInstance(document.getElementById('applicationModal')).hide();
            location.reload();
        } else {
            alert('Error saving application: ' + (result.error || 'Unknown error'));
        }
    });
});
</script>

<?php include 'includes/footer.php'; ?>

