<?php
require_once '../config/database.php';
require_once '../config/grading.php';
header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$conn = getDBConnection();

switch ($method) {
    case 'GET':
        $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        
        if ($id > 0) {
            $stmt = $conn->prepare("SELECT * FROM results WHERE id = ? AND deleted_at IS NULL");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            $result_data = $result->fetch_assoc();
            
            echo json_encode($result_data ? $result_data : ['error' => 'Result not found']);
        } else {
            $enrollment_id = isset($_GET['enrollment_id']) ? intval($_GET['enrollment_id']) : 0;
            $unit_id = isset($_GET['unit_id']) ? intval($_GET['unit_id']) : 0;
            
            $query = "SELECT * FROM results WHERE deleted_at IS NULL";
            $params = [];
            $types = '';
            
            if ($enrollment_id > 0) {
                $query .= " AND enrollment_id = ?";
                $params[] = $enrollment_id;
                $types .= 'i';
            }
            
            if ($unit_id > 0) {
                $query .= " AND unit_id = ?";
                $params[] = $unit_id;
                $types .= 'i';
            }
            
            $query .= " ORDER BY year DESC, semester DESC";
            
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
            
            echo json_encode($results);
        }
        break;
        
    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        
        $lecturer_id = !empty($data['lecturer_id']) ? intval($data['lecturer_id']) : null;
        $marks = !empty($data['marks']) ? floatval($data['marks']) : null;
        
        // Auto-calculate grade and status from marks if marks are provided
        if ($marks !== null && $marks !== '') {
            $calculated_grade = calculateGrade($marks);
            $calculated_status = calculateStatus($marks);
            
            // Use calculated values if grade/status not explicitly provided
            if (empty($data['grade']) || $data['grade'] === '') {
                $data['grade'] = $calculated_grade;
            }
            if (empty($data['status']) || $data['status'] === 'Incomplete') {
                $data['status'] = $calculated_status;
            }
        }
        
        $stmt = $conn->prepare("
            INSERT INTO results (enrollment_id, unit_id, lecturer_id, semester, year, grade, marks, status, comments)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->bind_param("iiisissss",
            $data['enrollment_id'],
            $data['unit_id'],
            $lecturer_id,
            $data['semester'],
            $data['year'],
            $data['grade'],
            $marks,
            $data['status'],
            $data['comments']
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
        
        $lecturer_id = !empty($data['lecturer_id']) ? intval($data['lecturer_id']) : null;
        $marks = !empty($data['marks']) ? floatval($data['marks']) : null;
        
        // Auto-calculate grade and status from marks if marks are provided
        if ($marks !== null && $marks !== '') {
            $calculated_grade = calculateGrade($marks);
            $calculated_status = calculateStatus($marks);
            
            // Use calculated values if grade/status not explicitly provided or if marks changed
            if (empty($data['grade']) || $data['grade'] === '') {
                $data['grade'] = $calculated_grade;
            }
            if (empty($data['status']) || $data['status'] === 'Incomplete') {
                $data['status'] = $calculated_status;
            }
        }
        
        $stmt = $conn->prepare("
            UPDATE results SET
                enrollment_id = ?, unit_id = ?, lecturer_id = ?, semester = ?, year = ?,
                grade = ?, marks = ?, status = ?, comments = ?
            WHERE id = ?
        ");
        
        $stmt->bind_param("iiisissssi",
            $data['enrollment_id'],
            $data['unit_id'],
            $lecturer_id,
            $data['semester'],
            $data['year'],
            $data['grade'],
            $marks,
            $data['status'],
            $data['comments'],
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
            $stmt = $conn->prepare("DELETE FROM results WHERE id = ? AND deleted_at IS NOT NULL");
            $stmt->bind_param("i", $id);
        } else {
            // Soft delete (archive)
            $stmt = $conn->prepare("UPDATE results SET deleted_at = NOW() WHERE id = ? AND deleted_at IS NULL");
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

