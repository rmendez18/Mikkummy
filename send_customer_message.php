<?php
require_once 'config/database.php';
require_once 'check_session.php';

header('Content-Type: application/json');

try {
    // Obtener datos del POST
    $data = json_decode(file_get_contents('php://input'), true);
    
    // Validar que los datos no estén vacíos
    if (empty($data)) {
        throw new Exception('No se recibieron datos');
    }
    
    // Validar el mensaje
    if (!isset($data['message']) || trim($data['message']) === '') {
        throw new Exception('El mensaje es requerido');
    }
    
    $message = trim($data['message']);
    $user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : null;
    
    // Validar que el mensaje no exceda la longitud máxima
    if (strlen($message) > 1000) {
        throw new Exception('El mensaje no puede exceder los 1000 caracteres');
    }
    
    // Verificar si la columna is_from_user existe
    $stmt = $conn->query("SHOW COLUMNS FROM messages_chat LIKE 'is_from_user'");
    $column_exists = $stmt->rowCount() > 0;
    
    // Preparar la consulta según si la columna existe o no
    if ($column_exists) {
        $stmt = $conn->prepare("
            INSERT INTO messages_chat (user_id, message, is_from_user, status, created_at) 
            VALUES (?, ?, TRUE, 'pending', NOW())
        ");
        $stmt->execute([$user_id, $message]);
    } else {
        $stmt = $conn->prepare("
            INSERT INTO messages_chat (user_id, message, status, created_at) 
            VALUES (?, ?, 'pending', NOW())
        ");
        $stmt->execute([$user_id, $message]);
    }
    
    $message_id = $conn->lastInsertId();
    
    // Obtener el mensaje recién insertado
    $stmt = $conn->prepare("
        SELECT m.*, u.fullname as user_name 
        FROM messages_chat m 
        LEFT JOIN users u ON m.user_id = u.id 
        WHERE m.id = ?
    ");
    $stmt->execute([$message_id]);
    $message_data = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'message' => 'Mensaje enviado correctamente',
        'data' => $message_data
    ]);
    
} catch (Exception $e) {
    error_log("Error en send_customer_message.php: " . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} 