<?php
session_start();
require_once 'config/database.php';
require_once 'check_session.php';

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Usuario no autenticado']);
    exit;
}

// Verificar si es una petición POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

// Verificar si se envió la confirmación
if (!isset($_POST['confirm_delete']) || $_POST['confirm_delete'] !== 'true') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Confirmación requerida']);
    exit;
}

// Función para verificar si una tabla existe
function tableExists($conn, $tableName) {
    try {
        $stmt = $conn->prepare("SHOW TABLES LIKE ?");
        $stmt->execute([$tableName]);
        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        return false;
    }
}

try {
    // Iniciar transacción
    $conn->beginTransaction();
    
    $user_id = $_SESSION['user_id'];
    $errors = [];
    $success_count = 0;
    
    // Verificar que el usuario existe antes de intentar eliminarlo
    $stmt = $conn->prepare("SELECT id FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    if ($stmt->rowCount() === 0) {
        throw new Exception('Usuario no encontrado en la base de datos');
    }
    
    // 1. Eliminar registros relacionados en orden específico para evitar errores de clave foránea
    
    $delete_operations = [
        'cart' => "DELETE FROM cart WHERE user_id = ?",
        'wishlist' => "DELETE FROM wishlist WHERE user_id = ?",
        'order_items' => "DELETE FROM order_items WHERE order_id IN (SELECT id FROM orders WHERE user_id = ?)",
        'orders' => "DELETE FROM orders WHERE user_id = ?",
        'purchase_history' => "DELETE FROM purchase_history WHERE user_id = ?",
        'user_memberships' => "DELETE FROM user_memberships WHERE user_id = ?",
        'user_locations' => "DELETE FROM user_locations WHERE user_id = ?",
        'pets' => "DELETE FROM pets WHERE user_id = ?",
        'messages' => "DELETE FROM messages WHERE user_id = ?",
        'messages_chat' => "DELETE FROM messages_chat WHERE user_id = ?",
        'notifications' => "DELETE FROM notifications WHERE user_id = ?",
        'video_calls' => "DELETE FROM video_calls WHERE user_id = ?",
        'ice_candidates' => "DELETE FROM ice_candidates WHERE user_id = ?",
        'transaction_items' => "DELETE FROM transaction_items WHERE transaction_id IN (SELECT id FROM transactions WHERE user_id = ?)",
        'transactions' => "DELETE FROM transactions WHERE user_id = ?",
        'product_ratings' => "DELETE FROM product_ratings WHERE user_id = ?"
    ];
    
    // Ejecutar cada operación de eliminación
    foreach ($delete_operations as $table => $query) {
        if (tableExists($conn, $table)) {
            try {
                $stmt = $conn->prepare($query);
                $stmt->execute([$user_id]);
                $affected = $stmt->rowCount();
                error_log("Eliminación exitosa en tabla $table: $affected registros eliminados");
                $success_count++;
            } catch (PDOException $e) {
                $error_msg = "Error al eliminar registros de $table: " . $e->getMessage();
                error_log($error_msg);
                $errors[] = $error_msg;
                // Continuar con las siguientes operaciones en lugar de fallar completamente
            }
        } else {
            error_log("Tabla $table no existe, saltando eliminación");
        }
    }
    
    // Finalmente, eliminar el usuario
    try {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        
        if ($stmt->rowCount() === 0) {
            throw new Exception('No se pudo eliminar el usuario');
        }
        
        error_log("Usuario eliminado exitosamente: ID $user_id");
        $success_count++;
        
    } catch (PDOException $e) {
        $error_msg = "Error al eliminar usuario: " . $e->getMessage();
        error_log($error_msg);
        $errors[] = $error_msg;
        throw new Exception($error_msg);
    }
    
    // Si hay errores pero al menos se eliminó el usuario, continuar
    if (!empty($errors)) {
        error_log("Eliminación de cuenta completada con errores: " . implode(", ", $errors));
        // No hacer rollback si al menos se eliminó el usuario
    }
    
    // Confirmar transacción
    $conn->commit();
    
    // Destruir la sesión
    session_destroy();
    
    // Respuesta exitosa
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true, 
        'message' => 'Cuenta eliminada exitosamente. Serás redirigido al inicio.',
        'redirect' => 'index.php',
        'details' => [
            'operations_completed' => $success_count,
            'errors' => $errors
        ]
    ]);
    
} catch (Exception $e) {
    // Revertir transacción en caso de error
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    
    error_log("Error al eliminar cuenta de usuario: " . $e->getMessage());
    error_log("Usuario ID: " . ($user_id ?? 'N/A'));
    error_log("Stack trace: " . $e->getTraceAsString());
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false, 
        'message' => 'Error al eliminar la cuenta. Por favor, inténtalo de nuevo.',
        'error_details' => $e->getMessage()
    ]);
}
?>
