<?php
require_once 'config/database.php';
require_once 'check_session.php';

header('Content-Type: application/json');

try {
    $user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : null;
    $last_message_id = isset($_GET['last_message_id']) ? intval($_GET['last_message_id']) : 0;
    
    // Obtener mensajes nuevos
    $stmt = $conn->prepare("
        SELECT m.*, u.fullname as user_name 
        FROM messages_chat m 
        LEFT JOIN users u ON m.user_id = u.id 
        WHERE m.id > ? 
        AND (
            m.user_id = ? 
            OR (m.is_from_user = FALSE AND m.user_id IN (
                SELECT user_id FROM messages_chat WHERE user_id = ?
            ))
        )
        ORDER BY m.created_at ASC
    ");
    
    $stmt->execute([$last_message_id, $user_id, $user_id]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Formatear las fechas
    foreach ($messages as &$message) {
        $message['created_at'] = date('Y-m-d H:i:s', strtotime($message['created_at']));
        $message['updated_at'] = date('Y-m-d H:i:s', strtotime($message['updated_at']));
    }
    
    echo json_encode([
        'success' => true,
        'messages' => $messages
    ]);
    
} catch (Exception $e) {
    error_log("Error en get_messages.php: " . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} 