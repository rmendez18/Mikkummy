<?php
session_start();
require_once '../../config/database.php';

if (!isset($_SESSION['veterinarios_id']) || $_SESSION['veterinarios_role'] != 3) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
    exit;
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

$action = $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'get_record_details':
            handleGetRecordDetails($conn);
            break;
        case 'edit_record':
            handleEditRecord($conn);
            break;
        case 'delete_record':
            handleDeleteRecord($conn);
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Acción no válida']);
            break;
    }
} catch (Exception $e) {
    error_log("Error en medical_record_actions.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error interno del servidor']);
}

function handleGetRecordDetails($conn) {
    if (!isset($_POST['record_id'])) {
        echo json_encode(['success' => false, 'message' => 'ID de registro requerido']);
        return;
    }

    $record_id = intval($_POST['record_id']);

    try {
        $stmt = $conn->prepare("
            SELECT mr.*, p.name as pet_name, p.type as pet_type, p.breed as pet_breed, p.age as pet_age, p.photo,
                   v.name as veterinarian_name, v.specialty as veterinarian_specialty,
                   u.fullname as owner_name, u.email as owner_email, u.phone as owner_phone
            FROM medical_records mr
            LEFT JOIN pets p ON mr.pet_id = p.id
            LEFT JOIN veterinarians v ON mr.veterinarian_id = v.id
            LEFT JOIN users u ON p.user_id = u.id
            WHERE mr.id = ?
        ");
        $stmt->execute([$record_id]);
        $record = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$record) {
            echo json_encode(['success' => false, 'message' => 'Registro médico no encontrado']);
            return;
        }

        echo json_encode(['success' => true, 'record' => $record]);

    } catch (PDOException $e) {
        error_log("Error al obtener detalles del registro médico: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error al obtener detalles del registro médico']);
    }
}

function handleEditRecord($conn) {
    // Validar campos requeridos
    $required_fields = ['record_id', 'symptoms', 'diagnosis', 'treatment'];
    foreach ($required_fields as $field) {
        if (!isset($_POST[$field]) || empty($_POST[$field])) {
            echo json_encode(['success' => false, 'message' => "Campo requerido: $field"]);
            return;
        }
    }

    $record_id = intval($_POST['record_id']);
    $symptoms = $_POST['symptoms'];
    $diagnosis = $_POST['diagnosis'];
    $treatment = $_POST['treatment'];
    $prescription = $_POST['prescription'] ?? '';
    $notes = $_POST['notes'] ?? '';
    $next_appointment = $_POST['next_appointment'] ?? null;

    try {
        // Verificar que el registro existe
        $stmt = $conn->prepare("SELECT id FROM medical_records WHERE id = ?");
        $stmt->execute([$record_id]);
        if (!$stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Registro médico no encontrado']);
            return;
        }

        // Actualizar el registro
        $stmt = $conn->prepare("
            UPDATE medical_records SET 
                symptoms = ?, diagnosis = ?, treatment = ?, prescription = ?, 
                notes = ?, next_appointment = ?, updated_at = NOW()
            WHERE id = ?
        ");

        if ($stmt->execute([
            $symptoms, $diagnosis, $treatment, $prescription, 
            $notes, $next_appointment, $record_id
        ])) {
            echo json_encode([
                'success' => true, 
                'message' => 'Registro médico actualizado exitosamente'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al actualizar el registro médico']);
        }

    } catch (PDOException $e) {
        error_log("Error al actualizar registro médico: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error al actualizar el registro médico']);
    }
}

function handleDeleteRecord($conn) {
    if (!isset($_POST['record_id'])) {
        echo json_encode(['success' => false, 'message' => 'ID de registro requerido']);
        return;
    }

    $record_id = intval($_POST['record_id']);

    try {
        // Verificar que el registro existe
        $stmt = $conn->prepare("SELECT id FROM medical_records WHERE id = ?");
        $stmt->execute([$record_id]);
        if (!$stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Registro médico no encontrado']);
            return;
        }

        // Eliminar el registro
        $stmt = $conn->prepare("DELETE FROM medical_records WHERE id = ?");
        if ($stmt->execute([$record_id])) {
            echo json_encode([
                'success' => true, 
                'message' => 'Registro médico eliminado exitosamente'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al eliminar el registro médico']);
        }

    } catch (PDOException $e) {
        error_log("Error al eliminar registro médico: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error al eliminar el registro médico']);
    }
}
?>
