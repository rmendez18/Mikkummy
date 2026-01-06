<?php
session_start();
require_once '../../config/database.php';

// Verificar si el usuario está logueado y es veterinario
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
        case 'create':
            handleCreateAppointment($conn);
            break;
        case 'get_details':
            handleGetAppointmentDetails($conn);
            break;
        case 'update':
            handleUpdateAppointment($conn);
            break;
        case 'cancel':
            handleCancelAppointment($conn);
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Acción no válida']);
            break;
    }
} catch (Exception $e) {
    error_log("Error en appointment_actions.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error interno del servidor']);
}

function handleCreateAppointment($conn) {
    if (!isset($_POST['veterinarian_id']) || !isset($_POST['pet_id']) || !isset($_POST['appointment_date']) || 
        !isset($_POST['appointment_type']) || !isset($_POST['reason'])) {
        echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
        return;
    }

    $veterinarian_id = intval($_POST['veterinarian_id']);
    $pet_id = intval($_POST['pet_id']);
    $appointment_date = $_POST['appointment_date'];
    $appointment_type = $_POST['appointment_type'];
    $reason = trim($_POST['reason']);
    $notes = trim($_POST['notes'] ?? '');
    $duration_minutes = intval($_POST['duration_minutes'] ?? 30);

    // Validaciones
    if (empty($reason)) {
        echo json_encode(['success' => false, 'message' => 'El motivo es requerido']);
        return;
    }

    if (!in_array($appointment_type, ['consultation', 'vaccination', 'surgery', 'emergency', 'follow_up'])) {
        echo json_encode(['success' => false, 'message' => 'Tipo de cita no válido']);
        return;
    }

    if ($duration_minutes < 15 || $duration_minutes > 180) {
        echo json_encode(['success' => false, 'message' => 'La duración debe estar entre 15 y 180 minutos']);
        return;
    }

    // Verificar que el veterinario existe
    $stmt = $conn->prepare("SELECT id FROM veterinarians WHERE id = ?");
    $stmt->execute([$veterinarian_id]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Veterinario no encontrado']);
        return;
    }

    // Verificar que la mascota existe
    $stmt = $conn->prepare("SELECT id FROM pets WHERE id = ?");
    $stmt->execute([$pet_id]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Mascota no encontrada']);
        return;
    }

    // Verificar que no hay conflicto de horario
    $stmt = $conn->prepare("
        SELECT id FROM appointments 
        WHERE veterinarian_id = ? AND appointment_date = ? AND status != 'cancelled'
    ");
    $stmt->execute([$veterinarian_id, $appointment_date]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Ya existe una cita en este horario']);
        return;
    }

    // Crear la cita
    $stmt = $conn->prepare("
        INSERT INTO appointments (veterinarian_id, pet_id, appointment_date, appointment_type, reason, notes, duration_minutes, status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, 'scheduled')
    ");
    
    if ($stmt->execute([$veterinarian_id, $pet_id, $appointment_date, $appointment_type, $reason, $notes, $duration_minutes])) {
        echo json_encode([
            'success' => true, 
            'message' => 'Cita creada exitosamente'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al crear la cita']);
    }
}

function handleUpdateAppointment($conn) {
    if (!isset($_POST['appointment_id'])) {
        echo json_encode(['success' => false, 'message' => 'ID de cita requerido']);
        return;
    }

    $appointment_id = intval($_POST['appointment_id']);
    $appointment_date = $_POST['appointment_date'] ?? '';
    $appointment_type = $_POST['appointment_type'] ?? '';
    $reason = trim($_POST['reason'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $duration_minutes = intval($_POST['duration_minutes'] ?? 30);
    $status = $_POST['status'] ?? '';

    // Verificar que la cita existe y pertenece al veterinario
    $stmt = $conn->prepare("SELECT id FROM appointments WHERE id = ? AND veterinarian_id = ?");
    $stmt->execute([$appointment_id, $_SESSION['veterinarios_id']]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Cita no encontrada']);
        return;
    }

    // Construir query de actualización
    $updates = [];
    $params = [];

    if (!empty($appointment_date)) {
        $updates[] = "appointment_date = ?";
        $params[] = $appointment_date;
    }

    if (!empty($appointment_type)) {
        $updates[] = "appointment_type = ?";
        $params[] = $appointment_type;
    }

    if (!empty($reason)) {
        $updates[] = "reason = ?";
        $params[] = $reason;
    }

    if (isset($_POST['notes'])) {
        $updates[] = "notes = ?";
        $params[] = $notes;
    }

    if ($duration_minutes > 0) {
        $updates[] = "duration_minutes = ?";
        $params[] = $duration_minutes;
    }

    if (!empty($status)) {
        $updates[] = "status = ?";
        $params[] = $status;
    }

    if (empty($updates)) {
        echo json_encode(['success' => false, 'message' => 'No hay datos para actualizar']);
        return;
    }

    $params[] = $appointment_id;
    $sql = "UPDATE appointments SET " . implode(", ", $updates) . " WHERE id = ?";
    $stmt = $conn->prepare($sql);
    
    if ($stmt->execute($params)) {
        echo json_encode([
            'success' => true, 
            'message' => 'Cita actualizada exitosamente'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al actualizar la cita']);
    }
}

function handleCancelAppointment($conn) {
    if (!isset($_POST['appointment_id'])) {
        echo json_encode(['success' => false, 'message' => 'ID de cita requerido']);
        return;
    }

    $appointment_id = intval($_POST['appointment_id']);

    // Verificar que la cita existe y pertenece al veterinario
    $stmt = $conn->prepare("SELECT id, status FROM appointments WHERE id = ? AND veterinarian_id = ?");
    $stmt->execute([$appointment_id, $_SESSION['veterinarios_id']]);
    $appointment = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$appointment) {
        echo json_encode(['success' => false, 'message' => 'Cita no encontrada']);
        return;
    }

    if ($appointment['status'] === 'cancelled') {
        echo json_encode(['success' => false, 'message' => 'La cita ya está cancelada']);
        return;
    }

    if ($appointment['status'] === 'completed') {
        echo json_encode(['success' => false, 'message' => 'No se puede cancelar una cita completada']);
        return;
    }

    // Cancelar la cita
    $stmt = $conn->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ?");
    
    if ($stmt->execute([$appointment_id])) {
        echo json_encode([
            'success' => true, 
            'message' => 'Cita cancelada exitosamente'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al cancelar la cita']);
    }
}

function handleGetAppointmentDetails($conn) {
    if (!isset($_POST['appointment_id'])) {
        echo json_encode(['success' => false, 'message' => 'ID de cita requerido']);
        return;
    }

    $appointment_id = intval($_POST['appointment_id']);

    // Verificar que la cita existe y pertenece al veterinario
    $stmt = $conn->prepare("
        SELECT c.*, p.name as pet_name, p.type as pet_type, p.breed as pet_breed,
               u.fullname as owner_name, u.phone as owner_phone
        FROM appointments c
        LEFT JOIN pets p ON c.pet_id = p.id
        LEFT JOIN users u ON p.user_id = u.id
        WHERE c.id = ? AND c.veterinarian_id = ?
    ");
    $stmt->execute([$appointment_id, $_SESSION['veterinarios_id']]);
    $appointment = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$appointment) {
        echo json_encode(['success' => false, 'message' => 'Cita no encontrada']);
        return;
    }

    echo json_encode([
        'success' => true,
        'appointment' => $appointment
    ]);
}
?>
