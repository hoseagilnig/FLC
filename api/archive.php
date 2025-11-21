<?php
require_once '../config/database.php';
header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$conn = getDBConnection();

$table = isset($_GET['table']) ? $_GET['table'] : '';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$action = isset($_GET['action']) ? $_GET['action'] : '';

// Allowed tables for archive operations
$allowed_tables = ['applications', 'enrollments', 'units', 'lecturers', 'results'];

if (!in_array($table, $allowed_tables)) {
    echo json_encode(['success' => false, 'error' => 'Invalid table']);
    exit;
}

// Check if deleted_at column exists
function columnExists($conn, $table, $column) {
    $result = $conn->query("SHOW COLUMNS FROM $table LIKE '$column'");
    return $result && $result->num_rows > 0;
}

if (!columnExists($conn, $table, 'deleted_at')) {
    echo json_encode(['success' => false, 'error' => 'Archive system not initialized. Please run database migration: database/add_archive_columns.sql']);
    exit;
}

switch ($method) {
    case 'GET':
        // Get archived records
        if ($table == 'applications') {
            $query = "
                SELECT a.*, p.program_name, p.program_code
                FROM applications a
                JOIN programs p ON a.program_id = p.id
                WHERE a.deleted_at IS NOT NULL
                ORDER BY a.deleted_at DESC
            ";
        } elseif ($table == 'enrollments') {
            $query = "
                SELECT e.*, a.first_name, a.last_name, p.program_name, p.program_code
                FROM enrollments e
                JOIN applications a ON e.application_id = a.id
                JOIN programs p ON e.program_id = p.id
                WHERE e.deleted_at IS NOT NULL
                ORDER BY e.deleted_at DESC
            ";
        } else {
            $query = "SELECT * FROM $table WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC";
        }
        
        $result = $conn->query($query);
        $records = [];
        while ($row = $result->fetch_assoc()) {
            $records[] = $row;
        }
        
        echo json_encode($records);
        break;
        
    case 'POST':
        // Restore archived record
        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE $table SET deleted_at = NULL WHERE id = ? AND deleted_at IS NOT NULL");
            $stmt->bind_param("i", $id);
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Record restored successfully']);
            } else {
                echo json_encode(['success' => false, 'error' => $stmt->error]);
            }
        } else {
            echo json_encode(['success' => false, 'error' => 'Invalid ID']);
        }
        break;
        
    case 'DELETE':
        // Permanent delete (only for archived records)
        if ($id > 0) {
            $stmt = $conn->prepare("DELETE FROM $table WHERE id = ? AND deleted_at IS NOT NULL");
            $stmt->bind_param("i", $id);
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Record permanently deleted']);
            } else {
                echo json_encode(['success' => false, 'error' => $stmt->error]);
            }
        } else {
            echo json_encode(['success' => false, 'error' => 'Invalid ID']);
        }
        break;
}

closeDBConnection($conn);
?>

