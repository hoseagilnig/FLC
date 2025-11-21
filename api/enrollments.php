<?php
require_once '../config/database.php';
header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$conn = getDBConnection();

switch ($method) {
    case 'GET':
        $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        
        if ($id > 0) {
            $stmt = $conn->prepare("
                SELECT e.*, a.first_name, a.last_name, p.program_name, p.program_code
                FROM enrollments e
                JOIN applications a ON e.application_id = a.id
                JOIN programs p ON e.program_id = p.id
                WHERE e.id = ? AND e.deleted_at IS NULL
            ");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            $enrollment = $result->fetch_assoc();
            
            echo json_encode($enrollment ? $enrollment : ['error' => 'Enrollment not found']);
        } else {
            $program_id = isset($_GET['program_id']) ? intval($_GET['program_id']) : 0;
            $status = isset($_GET['status']) ? $_GET['status'] : '';
            
            $query = "
                SELECT e.*, a.first_name, a.last_name, p.program_name, p.program_code
                FROM enrollments e
                JOIN applications a ON e.application_id = a.id
                JOIN programs p ON e.program_id = p.id
                WHERE e.deleted_at IS NULL AND a.deleted_at IS NULL
            ";
            $params = [];
            $types = '';
            
            if ($program_id > 0) {
                $query .= " AND e.program_id = ?";
                $params[] = $program_id;
                $types .= 'i';
            }
            
            if ($status) {
                $query .= " AND e.enrollment_status = ?";
                $params[] = $status;
                $types .= 's';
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
            
            echo json_encode($enrollments);
        }
        break;
        
    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        
        // Auto-generate student number if not provided
        if (empty($data['student_number'])) {
            $program_result = $conn->query("SELECT program_code FROM programs WHERE id = " . intval($data['program_id']));
            $program = $program_result->fetch_assoc();
            $year = date('Y');
            $random = str_pad(rand(0, 9999), 4, '0', STR_PAD_LEFT);
            $data['student_number'] = $program['program_code'] . '-' . $year . '-' . $random;
        }
        
        $stmt = $conn->prepare("
            INSERT INTO enrollments (application_id, program_id, student_number, enrollment_date, enrollment_status, graduation_date)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->bind_param("iissss",
            $data['application_id'],
            $data['program_id'],
            $data['student_number'],
            $data['enrollment_date'],
            $data['enrollment_status'],
            $data['graduation_date']
        );
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'id' => $conn->insert_id]);
        } else {
            echo json_encode(['success' => false, 'error' => $stmt->error]);
        }
        break;
        
    case 'PUT':
        $data = json_decode(file_get_contents('php://input'), true);
        $id = intval($data['id']);
        
        $stmt = $conn->prepare("
            UPDATE enrollments SET
                application_id = ?, program_id = ?, student_number = ?, enrollment_date = ?,
                enrollment_status = ?, graduation_date = ?
            WHERE id = ?
        ");
        
        $stmt->bind_param("iissssi",
            $data['application_id'],
            $data['program_id'],
            $data['student_number'],
            $data['enrollment_date'],
            $data['enrollment_status'],
            $data['graduation_date'],
            $id
        );
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => $stmt->error]);
        }
        break;
        
    case 'DELETE':
        $id = intval($_GET['id']);
        $permanent = isset($_GET['permanent']) && $_GET['permanent'] == '1';
        
        if ($permanent) {
            // Permanent delete (only for archived records)
            $stmt = $conn->prepare("DELETE FROM enrollments WHERE id = ? AND deleted_at IS NOT NULL");
            $stmt->bind_param("i", $id);
        } else {
            // Soft delete (archive)
            $stmt = $conn->prepare("UPDATE enrollments SET deleted_at = NOW() WHERE id = ? AND deleted_at IS NULL");
            $stmt->bind_param("i", $id);
        }
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => $stmt->error]);
        }
        break;
}

closeDBConnection($conn);
?>

