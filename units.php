<?php
require_once 'config/database.php';

$conn = getDBConnection();

// Get programs
$programs_result = $conn->query("SELECT * FROM programs WHERE is_active = 1 ORDER BY program_name");
$programs = [];
while ($row = $programs_result->fetch_assoc()) {
    $programs[] = $row;
}

// Get units with filters
$program_filter = isset($_GET['program_id']) ? intval($_GET['program_id']) : 0;

$query = "
    SELECT u.*, p.program_name, p.program_code
    FROM units u
    JOIN programs p ON u.program_id = p.id
    WHERE 1=1
";

if ($program_filter > 0) {
    $query .= " AND u.program_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $program_filter);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $query .= " ORDER BY p.program_name, u.unit_name";
    $result = $conn->query($query);
}

$units = [];
while ($row = $result->fetch_assoc()) {
    $units[] = $row;
}

closeDBConnection($conn);
?>

<?php include 'includes/header.php'; ?>

<div class="page-header fade-in">
    <h1><i class="fas fa-book me-2"></i>Units Management</h1>
    <p class="text-muted">Manage units by program</p>
</div>

<!-- Filters -->
<div class="filters-section">
    <form method="GET" action="units.php" class="row g-3">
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
        <div class="col-md-8">
            <label class="form-label">&nbsp;</label>
            <div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-search me-1"></i>Filter</button>
                <a href="units.php" class="btn btn-secondary"><i class="fas fa-redo me-1"></i>Reset</a>
                <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#unitModal" onclick="openUnitModal()">
                    <i class="fas fa-plus me-1"></i>Add Unit
                </button>
            </div>
        </div>
    </form>
</div>

<!-- Units Table -->
<div class="card fade-in">
    <div class="card-header">
        <h5 class="mb-0">Units (<?php echo count($units); ?>)</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Program</th>
                        <th>Unit Code</th>
                        <th>Unit Name</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($units)): ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted">No units found</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($units as $unit): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($unit['program_code']); ?></td>
                        <td><?php echo htmlspecialchars($unit['unit_code']); ?></td>
                        <td><?php echo htmlspecialchars($unit['unit_name']); ?></td>
                        <td>
                            <span class="badge bg-<?php echo $unit['is_active'] ? 'success' : 'secondary'; ?>">
                                <?php echo $unit['is_active'] ? 'Active' : 'Inactive'; ?>
                            </span>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-warning" onclick="editUnit(<?php echo $unit['id']; ?>)">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-sm btn-danger btn-delete" onclick="deleteUnit(<?php echo $unit['id']; ?>)">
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

<!-- Unit Modal -->
<div class="modal fade" id="unitModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Unit Form</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="unitForm" class="needs-validation" novalidate>
                <div class="modal-body">
                    <input type="hidden" id="unit_id" name="id">
                    
                    <div class="mb-3">
                        <label class="form-label required-field">Program</label>
                        <select class="form-select" id="program_id" name="program_id" required>
                            <option value="">Select Program</option>
                            <?php foreach ($programs as $program): ?>
                            <option value="<?php echo $program['id']; ?>"><?php echo htmlspecialchars($program['program_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label required-field">Unit Code</label>
                        <input type="text" class="form-control" id="unit_code" name="unit_code" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label required-field">Unit Name</label>
                        <input type="text" class="form-control" id="unit_name" name="unit_name" required>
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
                    <button type="submit" class="btn btn-primary">Save Unit</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openUnitModal() {
    document.getElementById('unitForm').reset();
    document.getElementById('unit_id').value = '';
    document.getElementById('is_active').checked = true;
    document.getElementById('unitForm').classList.remove('was-validated');
}

function editUnit(id) {
    fetch(`api/units.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            document.getElementById('unit_id').value = data.id;
            document.getElementById('program_id').value = data.program_id;
            document.getElementById('unit_code').value = data.unit_code;
            document.getElementById('unit_name').value = data.unit_name;
            document.getElementById('is_active').checked = data.is_active == 1;
            
            const modal = new bootstrap.Modal(document.getElementById('unitModal'));
            modal.show();
        });
}

function deleteUnit(id) {
    if (confirm('Are you sure you want to delete this unit?')) {
        fetch(`api/units.php?id=${id}`, { method: 'DELETE' })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Error deleting unit');
                }
            });
    }
}

document.getElementById('unitForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const data = {};
    formData.forEach((value, key) => {
        data[key] = value;
    });
    data['is_active'] = document.getElementById('is_active').checked ? 1 : 0;
    
    const method = data.id ? 'PUT' : 'POST';
    
    fetch('api/units.php', {
        method: method,
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            bootstrap.Modal.getInstance(document.getElementById('unitModal')).hide();
            location.reload();
        } else {
            alert('Error saving unit: ' + (result.error || 'Unknown error'));
        }
    });
});
</script>

<?php include 'includes/footer.php'; ?>

