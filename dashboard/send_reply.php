<?php
require_once '../check_session.php';
require_once '../config/database.php';

header('Content-Type: application/json');

try {
    // Verificar que el usuario sea administrador
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 1) {
        throw new Exception('No tienes permisos para enviar respuestas');
    }

    // Obtener datos del POST
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['message_id']) || !isset($data['reply'])) {
        throw new Exception('Datos incompletos');
    }
    
    $message_id = intval($data['message_id']);
    $reply = trim($data['reply']);
    
    if (empty($reply)) {
        throw new Exception('La respuesta no puede estar vacía');
    }
    
    // Obtener el mensaje original
    $stmt = $conn->prepare("SELECT user_id FROM messages_chat WHERE id = ?");
    $stmt->execute([$message_id]);
    $original_message = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$original_message) {
        throw new Exception('Mensaje original no encontrado');
    }
    
    // Verificar si la columna is_from_admin existe
    $stmt = $conn->query("SHOW COLUMNS FROM messages_chat LIKE 'is_from_admin'");
    $column_exists = $stmt->rowCount() > 0;
    
    // Insertar la respuesta
    if ($column_exists) {
        $stmt = $conn->prepare("
            INSERT INTO messages_chat (user_id, message, is_from_admin, status, created_at) 
            VALUES (?, ?, TRUE, 'replied', NOW())
        ");
    } else {
        $stmt = $conn->prepare("
            INSERT INTO messages_chat (user_id, message, status, created_at) 
            VALUES (?, ?, 'replied', NOW())
        ");
    }
    
    if (!$stmt->execute([$_SESSION['user_id'], $reply])) {
        throw new Exception('Error al guardar la respuesta');
    }
    
    $reply_id = $conn->lastInsertId();
    
    // Obtener la respuesta recién insertada
    $stmt = $conn->prepare("
        SELECT m.*, u.fullname as user_name 
        FROM messages_chat m 
        LEFT JOIN users u ON m.user_id = u.id 
        WHERE m.id = ?
    ");
    $stmt->execute([$reply_id]);
    $reply_data = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Actualizar el estado del mensaje original
    $updateStmt = $conn->prepare("
        UPDATE messages_chat 
        SET status = 'replied' 
        WHERE id = ?
    ");
    $updateStmt->execute([$message_id]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Respuesta enviada correctamente',
        'data' => $reply_data
    ]);
    
} catch (Exception $e) {
    error_log("Error en send_reply.php: " . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} 