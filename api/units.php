<?php
require_once '../config/database.php';
header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$conn = getDBConnection();

switch ($method) {
    case 'GET':
        $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        
        if ($id > 0) {
            $stmt = $conn->prepare("SELECT * FROM units WHERE id = ? AND deleted_at IS NULL");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            $unit = $result->fetch_assoc();
            
            echo json_encode($unit ? $unit : ['error' => 'Unit not found']);
        } else {
            $program_id = isset($_GET['program_id']) ? intval($_GET['program_id']) : 0;
            
            $query = "SELECT * FROM units WHERE deleted_at IS NULL";
            if ($program_id > 0) {
                $query .= " AND program_id = ?";
                $stmt = $conn->prepare($query);
                $stmt->bind_param("i", $program_id);
                $stmt->execute();
                $result = $stmt->get_result();
            } else {
                $query .= " ORDER BY unit_name";
                $result = $conn->query($query);
            }
            
            $units = [];
            while ($row = $result->fetch_assoc()) {
                $units[] = $row;
            }
            
            echo json_encode($units);
        }
        break;
        
    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        
        $stmt = $conn->prepare("
            INSERT INTO units (program_id, unit_code, unit_name, is_active)
            VALUES (?, ?, ?, ?)
        ");
        
        $stmt->bind_param("issi",
            $data['program_id'],
            $data['unit_code'],
            $data['unit_name'],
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
            UPDATE units SET
                program_id = ?, unit_code = ?, unit_name = ?, is_active = ?
            WHERE id = ?
        ");
        
        $stmt->bind_param("issii",
            $data['program_id'],
            $data['unit_code'],
            $data['unit_name'],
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
            $stmt = $conn->prepare("DELETE FROM units WHERE id = ? AND deleted_at IS NOT NULL");
            $stmt->bind_param("i", $id);
        } else {
            // Soft delete (archive)
            $stmt = $conn->prepare("UPDATE units SET deleted_at = NOW() WHERE id = ? AND deleted_at IS NULL");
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

