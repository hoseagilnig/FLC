<?php
require_once '../config/database.php';
header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$conn = getDBConnection();

switch ($method) {
    case 'GET':
        $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        
        if ($id > 0) {
            $stmt = $conn->prepare("SELECT * FROM lecturers WHERE id = ? AND deleted_at IS NULL");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            $lecturer = $result->fetch_assoc();
            
            echo json_encode($lecturer ? $lecturer : ['error' => 'Lecturer not found']);
        } else {
            $result = $conn->query("SELECT * FROM lecturers WHERE deleted_at IS NULL ORDER BY last_name, first_name");
            $lecturers = [];
            while ($row = $result->fetch_assoc()) {
                $lecturers[] = $row;
            }
            echo json_encode($lecturers);
        }
        break;
        
    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        
        $stmt = $conn->prepare("
            INSERT INTO lecturers (first_name, last_name, email, phone, department, is_active)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->bind_param("sssssi",
            $data['first_name'],
            $data['last_name'],
            $data['email'],
            $data['phone'],
            $data['department'],
            $data['is_active']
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
            UPDATE lecturers SET
                first_name = ?, last_name = ?, email = ?, phone = ?, department = ?, is_active = ?
            WHERE id = ?
        ");
        
        $stmt->bind_param("sssssii",
            $data['first_name'],
            $data['last_name'],
            $data['email'],
            $data['phone'],
            $data['department'],
            $data['is_active'],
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
            $stmt = $conn->prepare("DELETE FROM lecturers WHERE id = ? AND deleted_at IS NOT NULL");
            $stmt->bind_param("i", $id);
        } else {
            // Soft delete (archive)
            $stmt = $conn->prepare("UPDATE lecturers SET deleted_at = NOW() WHERE id = ? AND deleted_at IS NULL");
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

