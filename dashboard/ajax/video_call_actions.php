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
        case 'get_call_details':
            handleGetCallDetails($conn);
            break;
        case 'accept_call':
            handleAcceptCall($conn);
            break;
        case 'end_call':
            handleEndCall($conn);
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Acción no válida']);
            break;
    }
} catch (Exception $e) {
    error_log("Error en video_call_actions.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error interno del servidor']);
}

function handleGetCallDetails($conn) {
    if (!isset($_POST['call_id'])) {
        echo json_encode(['success' => false, 'message' => 'ID de llamada requerido']);
        return;
    }

    $call_id = intval($_POST['call_id']);

    try {
        $stmt = $conn->prepare("
            SELECT vc.*, 
                   u.fullname as user_name, u.email as user_email, u.phone as user_phone,
                   p.name as pet_name, p.type as pet_type, p.breed as pet_breed,
                   m.name as membership_name, m.duration_days,
                   um.start_date, um.end_date, um.status as membership_status
            FROM video_calls vc
            JOIN users u ON vc.user_id = u.id
            LEFT JOIN pets p ON u.id = p.user_id
            LEFT JOIN user_memberships um ON u.id = um.user_id
            LEFT JOIN memberships m ON um.membership_id = m.id
            WHERE vc.id = ? AND vc.vet_id = ?
        ");
        $stmt->execute([$call_id, $_SESSION['veterinarios_id']]);
        $call = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$call) {
            echo json_encode(['success' => false, 'message' => 'Llamada no encontrada']);
            return;
        }

        echo json_encode(['success' => true, 'call' => $call]);

    } catch (PDOException $e) {
        error_log("Error al obtener detalles de la llamada: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error al obtener detalles de la llamada']);
    }
}

function handleAcceptCall($conn) {
    if (!isset($_POST['call_id'])) {
        echo json_encode(['success' => false, 'message' => 'ID de llamada requerido']);
        return;
    }

    $call_id = intval($_POST['call_id']);

    try {
        // Verificar que la llamada existe y está pendiente
        $stmt = $conn->prepare("SELECT id, status FROM video_calls WHERE id = ? AND vet_id = ?");
        $stmt->execute([$call_id, $_SESSION['veterinarios_id']]);
        $call = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$call) {
            echo json_encode(['success' => false, 'message' => 'Llamada no encontrada']);
            return;
        }

        if ($call['status'] !== 'pending') {
            echo json_encode(['success' => false, 'message' => 'La llamada no está pendiente']);
            return;
        }

        // Actualizar el estado de la llamada
        $stmt = $conn->prepare("UPDATE video_calls SET status = 'active', updated_at = NOW() WHERE id = ?");
        if ($stmt->execute([$call_id])) {
            echo json_encode([
                'success' => true, 
                'message' => 'Llamada aceptada exitosamente'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al aceptar la llamada']);
        }

    } catch (PDOException $e) {
        error_log("Error al aceptar llamada: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error al aceptar la llamada']);
    }
}

function handleEndCall($conn) {
    if (!isset($_POST['call_id'])) {
        echo json_encode(['success' => false, 'message' => 'ID de llamada requerido']);
        return;
    }

    $call_id = intval($_POST['call_id']);

    try {
        // Verificar que la llamada existe y está activa
        $stmt = $conn->prepare("SELECT id, status FROM video_calls WHERE id = ? AND vet_id = ?");
        $stmt->execute([$call_id, $_SESSION['veterinarios_id']]);
        $call = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$call) {
            echo json_encode(['success' => false, 'message' => 'Llamada no encontrada']);
            return;
        }

        if ($call['status'] !== 'active') {
            echo json_encode(['success' => false, 'message' => 'La llamada no está activa']);
            return;
        }

        // Actualizar el estado de la llamada
        $stmt = $conn->prepare("UPDATE video_calls SET status = 'ended', updated_at = NOW() WHERE id = ?");
        if ($stmt->execute([$call_id])) {
            echo json_encode([
                'success' => true, 
                'message' => 'Llamada finalizada exitosamente'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al finalizar la llamada']);
        }

    } catch (PDOException $e) {
        error_log("Error al finalizar llamada: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error al finalizar la llamada']);
    }
}
?>
