<?php
require_once 'config/database.php';

$conn = getDBConnection();
$table = isset($_GET['table']) ? $_GET['table'] : 'applications';
$allowed_tables = ['applications', 'enrollments', 'units', 'lecturers', 'results'];

if (!in_array($table, $allowed_tables)) {
    $table = 'applications';
}

// Check if deleted_at column exists in tables
function columnExists($conn, $table, $column) {
    $result = $conn->query("SHOW COLUMNS FROM $table LIKE '$column'");
    return $result && $result->num_rows > 0;
}

// Get archived records count for each table
$archive_counts = [];
$migration_needed = false;
foreach ($allowed_tables as $tbl) {
    if (columnExists($conn, $tbl, 'deleted_at')) {
        $result = $conn->query("SELECT COUNT(*) as count FROM $tbl WHERE deleted_at IS NOT NULL");
        $archive_counts[$tbl] = $result->fetch_assoc()['count'];
    } else {
        $archive_counts[$tbl] = 0;
        $migration_needed = true;
    }
}

closeDBConnection($conn);
?>

<?php include 'includes/header.php'; ?>

<div class="page-header fade-in">
    <h1><i class="fas fa-archive me-2"></i>Archive Management</h1>
    <p class="text-muted">View, restore, or permanently delete archived records</p>
</div>

<?php if ($migration_needed): ?>
<div class="alert alert-warning fade-in">
    <h5><i class="fas fa-exclamation-triangle me-2"></i>Database Migration Required</h5>
    <p>The archive system requires database columns that haven't been added yet. Please run the migration script:</p>
    <ol>
        <li>Open phpMyAdmin or MySQL command line</li>
        <li>Import or run the file: <code>database/add_archive_columns.sql</code></li>
        <li>Refresh this page</li>
    </ol>
    <p class="mb-0">
        <strong>Command line:</strong><br>
        <code>mysql -u root -p flc_governance_leadership < database/add_archive_columns.sql</code>
    </p>
</div>
<?php endif; ?>

<!-- Table Selection Tabs -->
<ul class="nav nav-tabs mb-4" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link <?php echo $table == 'applications' ? 'active' : ''; ?>" 
                onclick="loadArchive('applications')">
            <i class="fas fa-file-alt me-1"></i>Applications 
            <span class="badge bg-secondary"><?php echo $archive_counts['applications']; ?></span>
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link <?php echo $table == 'enrollments' ? 'active' : ''; ?>" 
                onclick="loadArchive('enrollments')">
            <i class="fas fa-user-graduate me-1"></i>Enrollments 
            <span class="badge bg-secondary"><?php echo $archive_counts['enrollments']; ?></span>
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link <?php echo $table == 'units' ? 'active' : ''; ?>" 
                onclick="loadArchive('units')">
            <i class="fas fa-book me-1"></i>Units 
            <span class="badge bg-secondary"><?php echo $archive_counts['units']; ?></span>
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link <?php echo $table == 'lecturers' ? 'active' : ''; ?>" 
                onclick="loadArchive('lecturers')">
            <i class="fas fa-chalkboard-teacher me-1"></i>Lecturers 
            <span class="badge bg-secondary"><?php echo $archive_counts['lecturers']; ?></span>
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link <?php echo $table == 'results' ? 'active' : ''; ?>" 
                onclick="loadArchive('results')">
            <i class="fas fa-clipboard-list me-1"></i>Results 
            <span class="badge bg-secondary"><?php echo $archive_counts['results']; ?></span>
        </button>
    </li>
</ul>

<!-- Archive Table -->
<div class="card fade-in">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="fas fa-archive me-2"></i>Archived <?php echo ucfirst($table); ?>
            <span class="badge bg-warning" id="archive-count">0</span>
        </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="archive-table">
                <thead id="archive-thead">
                    <tr>
                        <th>Loading...</th>
                    </tr>
                </thead>
                <tbody id="archive-tbody">
                    <tr>
                        <td colspan="100%" class="text-center">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
let currentTable = '<?php echo $table; ?>';

function loadArchive(table) {
    currentTable = table;
    window.location.href = 'archive.php?table=' + table;
}

// Load archived records on page load
document.addEventListener('DOMContentLoaded', function() {
    <?php if (!$migration_needed): ?>
    loadArchivedRecords();
    <?php else: ?>
    document.getElementById('archive-tbody').innerHTML = 
        '<tr><td colspan="100%" class="text-center text-muted">Please run the database migration first</td></tr>';
    document.getElementById('archive-thead').innerHTML = '<tr><th>Migration Required</th></tr>';
    <?php endif; ?>
});

function loadArchivedRecords() {
    fetch(`api/archive.php?table=${currentTable}`)
        .then(response => response.json())
        .then(data => {
            if (data.success === false && data.error) {
                // Migration needed or other error
                document.getElementById('archive-tbody').innerHTML = 
                    '<tr><td colspan="100%" class="text-center text-warning">' + 
                    escapeHtml(data.error) + '</td></tr>';
                document.getElementById('archive-thead').innerHTML = '<tr><th>Error</th></tr>';
            } else if (Array.isArray(data)) {
                displayArchivedRecords(data);
            } else {
                document.getElementById('archive-tbody').innerHTML = 
                    '<tr><td colspan="100%" class="text-center text-danger">Unexpected response format</td></tr>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('archive-tbody').innerHTML = 
                '<tr><td colspan="100%" class="text-center text-danger">Error loading archived records</td></tr>';
        });
}

function displayArchivedRecords(records) {
    const tbody = document.getElementById('archive-tbody');
    const thead = document.getElementById('archive-thead');
    const countBadge = document.getElementById('archive-count');
    
    countBadge.textContent = records.length;
    
    if (records.length === 0) {
        tbody.innerHTML = '<tr><td colspan="100%" class="text-center text-muted">No archived records found</td></tr>';
        thead.innerHTML = '<tr><th>No Data</th></tr>';
        return;
    }
    
    // Generate table headers based on table type
    let headers = '';
    if (currentTable === 'applications') {
        headers = '<tr><th>ID</th><th>Name</th><th>Program</th><th>Status</th><th>Email</th><th>Archived Date</th><th>Actions</th></tr>';
    } else if (currentTable === 'enrollments') {
        headers = '<tr><th>ID</th><th>Student Name</th><th>Student Number</th><th>Program</th><th>Status</th><th>Archived Date</th><th>Actions</th></tr>';
    } else if (currentTable === 'units') {
        headers = '<tr><th>ID</th><th>Unit Code</th><th>Unit Name</th><th>Program</th><th>Archived Date</th><th>Actions</th></tr>';
    } else if (currentTable === 'lecturers') {
        headers = '<tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Department</th><th>Archived Date</th><th>Actions</th></tr>';
    } else if (currentTable === 'results') {
        headers = '<tr><th>ID</th><th>Enrollment ID</th><th>Unit ID</th><th>Grade</th><th>Marks</th><th>Status</th><th>Archived Date</th><th>Actions</th></tr>';
    }
    thead.innerHTML = headers;
    
    // Generate table rows
    let rows = '';
    records.forEach(record => {
        let row = '<tr>';
        
        if (currentTable === 'applications') {
            row += `<td>${record.id}</td>`;
            row += `<td>${escapeHtml(record.first_name)} ${escapeHtml(record.last_name)}</td>`;
            row += `<td>${escapeHtml(record.program_code || '')} - ${escapeHtml(record.program_name || '')}</td>`;
            row += `<td><span class="badge bg-secondary">${escapeHtml(record.application_status || '')}</span></td>`;
            row += `<td>${escapeHtml(record.email || '')}</td>`;
            row += `<td>${formatDate(record.deleted_at)}</td>`;
        } else if (currentTable === 'enrollments') {
            row += `<td>${record.id}</td>`;
            row += `<td>${escapeHtml(record.first_name || '')} ${escapeHtml(record.last_name || '')}</td>`;
            row += `<td>${escapeHtml(record.student_number || '')}</td>`;
            row += `<td>${escapeHtml(record.program_code || '')} - ${escapeHtml(record.program_name || '')}</td>`;
            row += `<td><span class="badge bg-secondary">${escapeHtml(record.enrollment_status || '')}</span></td>`;
            row += `<td>${formatDate(record.deleted_at)}</td>`;
        } else if (currentTable === 'units') {
            row += `<td>${record.id}</td>`;
            row += `<td>${escapeHtml(record.unit_code || '')}</td>`;
            row += `<td>${escapeHtml(record.unit_name || '')}</td>`;
            row += `<td>${escapeHtml(record.program_id || '')}</td>`;
            row += `<td>${formatDate(record.deleted_at)}</td>`;
        } else if (currentTable === 'lecturers') {
            row += `<td>${record.id}</td>`;
            row += `<td>${escapeHtml(record.first_name || '')} ${escapeHtml(record.last_name || '')}</td>`;
            row += `<td>${escapeHtml(record.email || '')}</td>`;
            row += `<td>${escapeHtml(record.phone || '')}</td>`;
            row += `<td>${escapeHtml(record.department || '')}</td>`;
            row += `<td>${formatDate(record.deleted_at)}</td>`;
        } else if (currentTable === 'results') {
            row += `<td>${record.id}</td>`;
            row += `<td>${record.enrollment_id || ''}</td>`;
            row += `<td>${record.unit_id || ''}</td>`;
            row += `<td>${escapeHtml(record.grade || '')}</td>`;
            row += `<td>${record.marks || ''}</td>`;
            row += `<td><span class="badge bg-secondary">${escapeHtml(record.status || '')}</span></td>`;
            row += `<td>${formatDate(record.deleted_at)}</td>`;
        }
        
        row += `<td>
            <button class="btn btn-sm btn-success" onclick="restoreRecord(${record.id})" title="Restore">
                <i class="fas fa-undo"></i>
            </button>
            <button class="btn btn-sm btn-danger" onclick="permanentDelete(${record.id})" title="Permanent Delete">
                <i class="fas fa-trash-alt"></i>
            </button>
        </td>`;
        row += '</tr>';
        rows += row;
    });
    
    tbody.innerHTML = rows;
}

function restoreRecord(id) {
    if (!confirm('Are you sure you want to restore this record?')) {
        return;
    }
    
    fetch(`api/archive.php?table=${currentTable}&id=${id}`, {
        method: 'POST'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Record restored successfully');
            loadArchivedRecords();
            // Update badge counts
            location.reload();
        } else {
            alert('Error: ' + (data.error || 'Failed to restore record'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error restoring record');
    });
}

function permanentDelete(id) {
    if (!confirm('WARNING: This will permanently delete this record. This action cannot be undone!\n\nAre you absolutely sure?')) {
        return;
    }
    
    if (!confirm('Final confirmation: This will PERMANENTLY DELETE the record. Continue?')) {
        return;
    }
    
    fetch(`api/archive.php?table=${currentTable}&id=${id}`, {
        method: 'DELETE'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Record permanently deleted');
            loadArchivedRecords();
            // Update badge counts
            location.reload();
        } else {
            alert('Error: ' + (data.error || 'Failed to delete record'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error deleting record');
    });
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatDate(dateString) {
    if (!dateString) return '';
    const date = new Date(dateString);
    return date.toLocaleString();
}
</script>

<?php include 'includes/footer.php'; ?>

