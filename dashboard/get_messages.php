<?php
require_once '../check_session.php';
require_once '../config/database.php';

header('Content-Type: application/json');

try {
    $user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : null;
    $last_message_id = isset($_GET['last_message_id']) ? intval($_GET['last_message_id']) : 0;
    
    // Si no hay user_id, devolver un array vacío
    if (!$user_id) {
        echo json_encode([
            'success' => true,
            'messages' => []
        ]);
        exit;
    }

    // Obtener mensajes
    $stmt = $conn->prepare("
        SELECT m.*, u.fullname as user_name, u.profile_image
        FROM messages_chat m
        LEFT JOIN users u ON m.user_id = u.id
        WHERE m.user_id = ? AND m.id > ?
        ORDER BY m.created_at ASC
    ");
    
    $stmt->execute([$user_id, $last_message_id]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Formatear las fechas y asegurar que is_from_user sea booleano
    foreach ($messages as &$message) {
        $message['created_at'] = date('Y-m-d H:i:s', strtotime($message['created_at']));
        $message['is_from_user'] = (bool)$message['is_from_user'];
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