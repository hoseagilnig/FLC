<?php
require_once 'config/database.php';

$conn = getDBConnection();

// Get lecturers
$result = $conn->query("SELECT * FROM lecturers ORDER BY last_name, first_name");
$lecturers = [];
while ($row = $result->fetch_assoc()) {
    $lecturers[] = $row;
}

closeDBConnection($conn);
?>

<?php include 'includes/header.php'; ?>

<div class="page-header fade-in">
    <h1><i class="fas fa-chalkboard-teacher me-2"></i>Lecturers Management</h1>
    <p class="text-muted">Manage unit lecturers</p>
</div>

<div class="filters-section">
    <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#lecturerModal" onclick="openLecturerModal()">
        <i class="fas fa-plus me-1"></i>Add Lecturer
    </button>
</div>

<!-- Lecturers Table -->
<div class="card fade-in">
    <div class="card-header">
        <h5 class="mb-0">Lecturers (<?php echo count($lecturers); ?>)</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Department</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($lecturers)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted">No lecturers found</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($lecturers as $lecturer): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($lecturer['first_name'] . ' ' . $lecturer['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($lecturer['email']); ?></td>
                        <td><?php echo htmlspecialchars($lecturer['phone']); ?></td>
                        <td><?php echo htmlspecialchars($lecturer['department']); ?></td>
                        <td>
                            <span class="badge bg-<?php echo $lecturer['is_active'] ? 'success' : 'secondary'; ?>">
                                <?php echo $lecturer['is_active'] ? 'Active' : 'Inactive'; ?>
                            </span>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-warning" onclick="editLecturer(<?php echo $lecturer['id']; ?>)">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-sm btn-danger btn-delete" onclick="deleteLecturer(<?php echo $lecturer['id']; ?>)">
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

<!-- Lecturer Modal -->
<div class="modal fade" id="lecturerModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Lecturer Form</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="lecturerForm" class="needs-validation" novalidate>
                <div class="modal-body">
                    <input type="hidden" id="lecturer_id" name="id">
                    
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
                        <label class="form-label">Department</label>
                        <input type="text" class="form-control" id="department" name="department">
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" checked>
                            <label class="form-check-label" for="is_active">Active</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Lecturer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openLecturerModal() {
    document.getElementById('lecturerForm').reset();
    document.getElementById('lecturer_id').value = '';
    document.getElementById('is_active').checked = true;
    document.getElementById('lecturerForm').classList.remove('was-validated');
}

function editLecturer(id) {
    fetch(`api/lecturers.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            document.getElementById('lecturer_id').value = data.id;
            document.getElementById('first_name').value = data.first_name;
            document.getElementById('last_name').value = data.last_name;
            document.getElementById('email').value = data.email || '';
            document.getElementById('phone').value = data.phone || '';
            document.getElementById('department').value = data.department || '';
            document.getElementById('is_active').checked = data.is_active == 1;
            
            const modal = new bootstrap.Modal(document.getElementById('lecturerModal'));
            modal.show();
        });
}

function deleteLecturer(id) {
    if (confirm('Are you sure you want to delete this lecturer?')) {
        fetch(`api/lecturers.php?id=${id}`, { method: 'DELETE' })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Error deleting lecturer');
                }
            });
    }
}

document.getElementById('lecturerForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const data = {};
    formData.forEach((value, key) => {
        data[key] = value;
    });
    data['is_active'] = document.getElementById('is_active').checked ? 1 : 0;
    
    const method = data.id ? 'PUT' : 'POST';
    
    fetch('api/lecturers.php', {
        method: method,
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            bootstrap.Modal.getInstance(document.getElementById('lecturerModal')).hide();
            location.reload();
        } else {
            alert('Error saving lecturer: ' + (result.error || 'Unknown error'));
        }
    });
});
</script>

<?php include 'includes/footer.php'; ?>

