<?php
require_once '../config/database.php';
require_once 'check_session_dashboard.php';

header('Content-Type: application/json');

// Verificar que sea una petición POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Método no permitido'
    ]);
    exit;
}

// Obtener y decodificar los datos JSON
$data = json_decode(file_get_contents('php://input'), true);

// Validar datos requeridos
if (!isset($data['message']) || !isset($data['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Faltan datos requeridos'
    ]);
    exit;
}

try {
    // Preparar la consulta SQL
    $stmt = $conn->prepare("
        INSERT INTO messages_chat (
            user_id,
            message,
            is_from_user,
            is_from_admin,
            created_at
        ) VALUES (
            :user_id,
            :message,
            :is_from_user,
            :is_from_admin,
            NOW()
        )
    ");

    // Ejecutar la consulta con los parámetros
    $stmt->execute([
        ':user_id' => $data['user_id'],
        ':message' => $data['message'],
        ':is_from_user' => $data['is_from_user'] ?? 0,
        ':is_from_admin' => $data['is_from_admin'] ?? 1
    ]);

    // Obtener el ID del mensaje insertado
    $messageId = $conn->lastInsertId();

    // Devolver respuesta exitosa
    echo json_encode([
        'success' => true,
        'message' => 'Mensaje enviado correctamente',
        'data' => [
            'id' => $messageId,
            'message' => $data['message'],
            'created_at' => date('Y-m-d H:i:s')
        ]
    ]);

} catch (PDOException $e) {
    // Registrar el error en el log
    error_log("Error al enviar mensaje: " . $e->getMessage());
    
    // Devolver respuesta de error
    echo json_encode([
        'success' => false,
        'message' => 'Error al enviar el mensaje'
    ]);
} 