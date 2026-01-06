<?php
require_once '../config/database.php';

// Verificar que sea una llamada desde el servidor
if (php_sapi_name() !== 'cli') {
    die('Este script solo puede ser ejecutado desde la línea de comandos');
}

try {
    // Eliminar mensajes más antiguos de 1 hora
    $stmt = $conn->prepare("
        DELETE FROM messages_chat 
        WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 HOUR)
    ");
    
    $stmt->execute();
    
    echo "Chats antiguos limpiados correctamente\n";
} catch (PDOException $e) {
    echo "Error al limpiar chats: " . $e->getMessage() . "\n";
    exit(1);
} 