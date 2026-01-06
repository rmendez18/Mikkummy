<?php
session_start();
require_once 'config/database.php';

// Verificar si el usuario está autenticado y es un usuario normal (rol 2)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 2) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

// Verificar si se proporcionó el ID de la membresía
$data = json_decode(file_get_contents('php://input'), true);
if (!isset($data['membership_id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'ID de membresía no proporcionado']);
    exit;
}

$user_id = $_SESSION['user_id'];
$membership_id = $data['membership_id'];

try {
    // Verificar si el usuario ya tiene una membresía activa
    $stmt = $conn->prepare("
        SELECT * FROM user_memberships 
        WHERE user_id = ? AND status = 'active'
    ");
    $stmt->execute([$user_id]);
    $active_membership = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($active_membership) {
        throw new Exception('Ya tienes una membresía activa');
    }

    // Obtener los detalles de la membresía
    $stmt = $conn->prepare("SELECT * FROM memberships WHERE id = ?");
    $stmt->execute([$membership_id]);
    $membership = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$membership) {
        throw new Exception('Membresía no encontrada');
    }

    // Calcular fechas de inicio y fin
    $start_date = date('Y-m-d H:i:s');
    $end_date = date('Y-m-d H:i:s', strtotime("+{$membership['duration']} months"));

    // Insertar la nueva membresía del usuario
    $stmt = $conn->prepare("
        INSERT INTO user_memberships (user_id, membership_id, start_date, end_date, status)
        VALUES (?, ?, ?, ?, 'active')
    ");
    $stmt->execute([$user_id, $membership_id, $start_date, $end_date]);

    echo json_encode([
        'success' => true,
        'message' => 'Membresía adquirida correctamente'
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => $e->getMessage()
    ]);
} 