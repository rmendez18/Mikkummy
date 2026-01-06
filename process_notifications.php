<?php
session_start();
require_once 'config/database.php';

// Verificar si el usuario está logueado
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

// Obtener el método de la solicitud
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    switch ($data['action']) {
        case 'mark_read':
            try {
                $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
                $stmt->execute([$data['notification_id'], $_SESSION['user_id']]);
                echo json_encode(['success' => true]);
            } catch (PDOException $e) {
                error_log("Error al marcar notificación como leída: " . $e->getMessage());
                echo json_encode(['success' => false, 'message' => 'Error al marcar la notificación como leída']);
            }
            break;
            
        case 'mark_all_read':
            try {
                $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0");
                $stmt->execute([$_SESSION['user_id']]);
                echo json_encode(['success' => true]);
            } catch (PDOException $e) {
                error_log("Error al marcar todas las notificaciones como leídas: " . $e->getMessage());
                echo json_encode(['success' => false, 'message' => 'Error al marcar las notificaciones como leídas']);
            }
            break;
            
        case 'delete':
            try {
                $stmt = $conn->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
                $stmt->execute([$data['notification_id'], $_SESSION['user_id']]);
                echo json_encode(['success' => true]);
            } catch (PDOException $e) {
                error_log("Error al eliminar notificación: " . $e->getMessage());
                echo json_encode(['success' => false, 'message' => 'Error al eliminar la notificación']);
            }
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Acción no válida']);
            break;
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
} 