<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

// Verificar si se proporcionó una acción
if (!isset($_POST['action'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Acción no especificada']);
    exit;
}

try {
    switch ($_POST['action']) {
        case 'create':
            // Verificar datos requeridos
            if (!isset($_POST['post_id']) || !isset($_POST['content'])) {
                throw new Exception('Datos incompletos');
            }

            // Insertar nuevo comentario
            $stmt = $conn->prepare("
                INSERT INTO blog_comments (post_id, user_id, content, status)
                VALUES (?, ?, ?, 'approved')
            ");
            $stmt->execute([
                $_POST['post_id'],
                $_SESSION['user_id'],
                $_POST['content']
            ]);

            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => 'Comentario creado exitosamente'
            ]);
            break;

        case 'update':
            // Verificar datos requeridos
            if (!isset($_POST['comment_id']) || !isset($_POST['content'])) {
                throw new Exception('Datos incompletos');
            }

            // Actualizar comentario
            $stmt = $conn->prepare("
                UPDATE blog_comments 
                SET content = ?, updated_at = NOW()
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute([
                $_POST['content'],
                $_POST['comment_id'],
                $_SESSION['user_id']
            ]);

            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => 'Comentario actualizado exitosamente'
            ]);
            break;

        case 'delete':
            // Verificar ID del comentario
            if (!isset($_POST['comment_id'])) {
                throw new Exception('ID de comentario no proporcionado');
            }

            // Eliminar comentario
            $stmt = $conn->prepare("
                DELETE FROM blog_comments 
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute([
                $_POST['comment_id'],
                $_SESSION['user_id']
            ]);

            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => 'Comentario eliminado exitosamente'
            ]);
            break;

        case 'toggle_status':
            // Verificar ID del comentario
            if (!isset($_POST['comment_id'])) {
                throw new Exception('ID de comentario no proporcionado');
            }

            // Cambiar estado del comentario
            $stmt = $conn->prepare("
                UPDATE blog_comments 
                SET status = CASE WHEN status = 'approved' THEN 'pending' ELSE 'approved' END,
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$_POST['comment_id']]);

            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => 'Estado del comentario actualizado exitosamente'
            ]);
            break;

        default:
            throw new Exception('Acción no válida');
    }
} catch (Exception $e) {
    error_log("Error en process_comments.php: " . $e->getMessage());
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} 