<?php
require_once '../check_session.php';
require_once '../config/database.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

// Obtener el token del cuerpo de la petición
$data = json_decode(file_get_contents('php://input'), true);
if (!isset($data['access_token'])) {
    echo json_encode(['success' => false, 'message' => 'Token no proporcionado']);
    exit;
}

try {
    // Calcular la fecha de expiración (60 días desde ahora)
    $expires_at = date('Y-m-d H:i:s', strtotime('+60 days'));

    // Guardar la conexión en la base de datos
    $stmt = $conn->prepare("
        INSERT INTO social_media_connections 
        (user_id, platform, access_token, expires_at) 
        VALUES (?, 'facebook', ?, ?)
        ON DUPLICATE KEY UPDATE 
        access_token = VALUES(access_token),
        expires_at = VALUES(expires_at)
    ");

    $stmt->execute([$_SESSION['user_id'], $data['access_token'], $expires_at]);

    echo json_encode([
        'success' => true,
        'message' => 'Token de Facebook guardado exitosamente'
    ]);

} catch (Exception $e) {
    error_log("Error al guardar token de Facebook: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error al guardar el token'
    ]);
} 