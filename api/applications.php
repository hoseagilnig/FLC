<?php
require_once '../config/database.php';
header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$conn = getDBConnection();

switch ($method) {
    case 'GET':
        $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        
        if ($id > 0) {
            // Get single application
            $stmt = $conn->prepare("
                SELECT a.*, p.program_name, p.program_code
                FROM applications a
                JOIN programs p ON a.program_id = p.id
                WHERE a.id = ? AND a.deleted_at IS NULL
            ");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            $application = $result->fetch_assoc();
            
            echo json_encode($application ? $application : ['error' => 'Application not found']);
        } else {
            // Get all applications with filters
            $program_id = isset($_GET['program_id']) ? intval($_GET['program_id']) : 0;
            $status = isset($_GET['status']) ? $_GET['status'] : '';
            $search = isset($_GET['search']) ? $_GET['search'] : '';
            
            $query = "
                SELECT a.*, p.program_name, p.program_code
                FROM applications a
                JOIN programs p ON a.program_id = p.id
                WHERE a.deleted_at IS NULL
            ";
            $params = [];
            $types = '';
            
            if ($program_id > 0) {
                $query .= " AND a.program_id = ?";
                $params[] = $program_id;
                $types .= 'i';
            }
            
            if ($status) {
                $query .= " AND a.application_status = ?";
                $params[] = $status;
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
            
            echo json_encode($applications);
        }
        break;
        
    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        
        $stmt = $conn->prepare("
            INSERT INTO applications (
                program_id, application_date, first_name, last_name, gender, date_of_birth, age,
                marital_status, email, phone, address, province, region,
                next_of_kin_name, next_of_kin_relationship, next_of_kin_contact,
                student_type, employer, sector, job_title, application_status,
                application_comments, graduation_status, graduation_comments
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->bind_param("isssssisssssssssssssssss",
            $data['program_id'],
            $data['application_date'],
            $data['first_name'],
            $data['last_name'],
            $data['gender'],
            $data['date_of_birth'],
            $data['age'],
            $data['marital_status'],
            $data['email'],
            $data['phone'],
            $data['address'],
            $data['province'],
            $data['region'],
            $data['next_of_kin_name'],
            $data['next_of_kin_relationship'],
            $data['next_of_kin_contact'],
            $data['student_type'],
            $data['employer'],
            $data['sector'],
            $data['job_title'],
            $data['application_status'],
            $data['application_comments'],
            $data['graduation_status'],
            $data['graduation_comments']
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
            UPDATE applications SET
                program_id = ?, application_date = ?, first_name = ?, last_name = ?, gender = ?,
                date_of_birth = ?, age = ?, marital_status = ?, email = ?, phone = ?,
                address = ?, province = ?, region = ?, next_of_kin_name = ?,
                next_of_kin_relationship = ?, next_of_kin_contact = ?, student_type = ?,
                employer = ?, sector = ?, job_title = ?, application_status = ?,
                application_comments = ?, graduation_status = ?, graduation_comments = ?
            WHERE id = ?
        ");
        
        $stmt->bind_param("isssssisssssssssssssssssi",
            $data['program_id'],
            $data['application_date'],
            $data['first_name'],
            $data['last_name'],
            $data['gender'],
            $data['date_of_birth'],
            $data['age'],
            $data['marital_status'],
            $data['email'],
            $data['phone'],
            $data['address'],
            $data['province'],
            $data['region'],
            $data['next_of_kin_name'],
            $data['next_of_kin_relationship'],
            $data['next_of_kin_contact'],
            $data['student_type'],
            $data['employer'],
            $data['sector'],
            $data['job_title'],
            $data['application_status'],
            $data['application_comments'],
            $data['graduation_status'],
            $data['graduation_comments'],
            $id
        );
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => $stmt->error]);
        }
        break;
        
    case 'DELETE':
        try {
            $id = intval($_GET['id']);
            $permanent = isset($_GET['permanent']) && $_GET['permanent'] == '1';
            
            if ($id <= 0) {
                echo json_encode(['success' => false, 'error' => 'Invalid application ID']);
                break;
            }
            
            // Check if deleted_at column exists
            $column_check = $conn->query("SHOW COLUMNS FROM applications LIKE 'deleted_at'");
            $has_archive = $column_check && $column_check->num_rows > 0;
            
            if (!$has_archive && !$permanent) {
                // If archive column doesn't exist, fall back to permanent delete
                $stmt = $conn->prepare("DELETE FROM applications WHERE id = ?");
                $stmt->bind_param("i", $id);
            } elseif ($permanent) {
                // Permanent delete (only for archived records)
                $stmt = $conn->prepare("DELETE FROM applications WHERE id = ? AND deleted_at IS NOT NULL");
                $stmt->bind_param("i", $id);
            } else {
                // Soft delete (archive)
                $stmt = $conn->prepare("UPDATE applications SET deleted_at = NOW() WHERE id = ? AND deleted_at IS NULL");
                $stmt->bind_param("i", $id);
            }
            
            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    echo json_encode(['success' => true, 'message' => 'Application deleted successfully']);
                } else {
                    echo json_encode(['success' => false, 'error' => 'No application found with that ID or it may already be deleted']);
                }
            } else {
                echo json_encode(['success' => false, 'error' => 'Database error: ' . $stmt->error]);
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Exception: ' . $e->getMessage()]);
        }
        break;
}

closeDBConnection($conn);
?>

