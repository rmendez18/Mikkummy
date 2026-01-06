<?php
session_start();
require_once '../../config/database.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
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
        case 'edit':
            handleEditVeterinarian($conn);
            break;
        case 'delete':
            handleDeleteVeterinarian($conn);
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Acción no válida']);
            break;
    }
} catch (Exception $e) {
    error_log("Error en veterinarian_actions.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error interno del servidor']);
}

function handleEditVeterinarian($conn) {
    if (!isset($_POST['vet_id']) || !isset($_POST['name']) || !isset($_POST['specialty']) || !isset($_POST['status'])) {
        echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
        return;
    }

    $vet_id = intval($_POST['vet_id']);
    $name = trim($_POST['name']);
    $specialty = trim($_POST['specialty']);
    $status = $_POST['status'];
    $avatar = trim($_POST['avatar'] ?? '');

    // Validaciones
    if (empty($name) || empty($specialty)) {
        echo json_encode(['success' => false, 'message' => 'Nombre y especialidad son requeridos']);
        return;
    }

    if (!in_array($status, ['available', 'busy', 'offline', 'active', 'inactive', 'suspended'])) {
        echo json_encode(['success' => false, 'message' => 'Estado no válido']);
        return;
    }

    // Verificar que el veterinario existe
    $stmt = $conn->prepare("SELECT id FROM veterinarians WHERE id = ?");
    $stmt->execute([$vet_id]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Veterinario no encontrado']);
        return;
    }

    // Actualizar veterinario
    $stmt = $conn->prepare("
        UPDATE veterinarians 
        SET name = ?, specialty = ?, status = ?, avatar = ?, updated_at = CURRENT_TIMESTAMP 
        WHERE id = ?
    ");
    
    if ($stmt->execute([$name, $specialty, $status, $avatar, $vet_id])) {
        echo json_encode([
            'success' => true, 
            'message' => 'Veterinario actualizado exitosamente'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al actualizar el veterinario']);
    }
}

function handleDeleteVeterinarian($conn) {
    if (!isset($_POST['vet_id'])) {
        echo json_encode(['success' => false, 'message' => 'ID de veterinario requerido']);
        return;
    }

    $vet_id = intval($_POST['vet_id']);

    // Verificar que el veterinario existe
    $stmt = $conn->prepare("SELECT id, name FROM veterinarians WHERE id = ?");
    $stmt->execute([$vet_id]);
    $vet = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$vet) {
        echo json_encode(['success' => false, 'message' => 'Veterinario no encontrado']);
        return;
    }

    // Verificar si tiene registros médicos asociados
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM medical_records WHERE veterinarian_id = ?");
    $stmt->execute([$vet_id]);
    $medical_records = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    if ($medical_records > 0) {
        echo json_encode([
            'success' => false, 
            'message' => "No se puede eliminar el veterinario porque tiene {$medical_records} registro(s) médico(s) asociado(s)"
        ]);
        return;
    }

    // Eliminar veterinario
    $stmt = $conn->prepare("DELETE FROM veterinarians WHERE id = ?");
    
    if ($stmt->execute([$vet_id])) {
        echo json_encode([
            'success' => true, 
            'message' => "Veterinario '{$vet['name']}' eliminado exitosamente"
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al eliminar el veterinario']);
    }
}
?>
