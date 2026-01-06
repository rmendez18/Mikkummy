<?php
require_once '../config/database.php';

function cleanOldChats() {
    global $conn;
    try {
        // Eliminar mensajes más antiguos de 1 hora
        $stmt = $conn->prepare("
            DELETE FROM messages_chat 
            WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 HOUR)
        ");
        
        $stmt->execute();
        
        return [
            'success' => true,
            'message' => 'Chats antiguos limpiados correctamente'
        ];
    } catch (PDOException $e) {
        error_log("Error al limpiar chats: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'Error al limpiar los chats'
        ];
    }
}

// Si se llama directamente, ejecutar la limpieza
if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
    header('Content-Type: application/json');
    echo json_encode(cleanOldChats());
} 