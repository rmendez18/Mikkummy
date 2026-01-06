<?php
require_once '../check_session.php';
require_once '../config/database.php';

header('Content-Type: application/json');

try {
    if (!isset($_GET['id'])) {
        throw new Exception('ID de mensaje no proporcionado');
    }

    $message_id = intval($_GET['id']);
    
    $stmt = $conn->prepare("
        SELECT m.*, u.fullname as user_name, u.email as user_email
        FROM messages_chat m
        LEFT JOIN users u ON m.user_id = u.id
        WHERE m.id = ?
    ");
    
    $stmt->execute([$message_id]);
    $message = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$message) {
        throw new Exception('Mensaje no encontrado');
    }
    
    // Actualizar el estado a 'read' si está pendiente
    if ($message['status'] === 'pending') {
        $updateStmt = $conn->prepare("
            UPDATE messages_chat 
            SET status = 'read' 
            WHERE id = ?
        ");
        $updateStmt->execute([$message_id]);
    }
    
    echo json_encode([
        'success' => true,
        'message' => $message
    ]);
    
} catch (Exception $e) {
    error_log("Error en get_message.php: " . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} 