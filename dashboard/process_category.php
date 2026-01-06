<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit(json_encode(['success' => false, 'message' => 'No autorizado']));
}

// Verificar si se proporcionó la acción
if (!isset($_POST['action'])) {
    http_response_code(400);
    exit(json_encode(['success' => false, 'message' => 'Acción no especificada']));
}

try {
    switch ($_POST['action']) {
        case 'add':
            // Validar datos
            if (!isset($_POST['name']) || empty($_POST['name'])) {
                throw new Exception('El nombre de la categoría es requerido');
            }
            
            // Insertar nueva categoría
            $stmt = $conn->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
            $stmt->execute([
                $_POST['name'],
                $_POST['description'] ?? null
            ]);
            
            echo json_encode(['success' => true, 'message' => 'Categoría agregada correctamente']);
            break;
            
        case 'edit':
            // Validar datos
            if (!isset($_POST['id']) || !isset($_POST['name']) || empty($_POST['name'])) {
                throw new Exception('Datos incompletos');
            }
            
            // Actualizar categoría
            $stmt = $conn->prepare("UPDATE categories SET name = ?, description = ? WHERE id = ?");
            $stmt->execute([
                $_POST['name'],
                $_POST['description'] ?? null,
                $_POST['id']
            ]);
            
            echo json_encode(['success' => true, 'message' => 'Categoría actualizada correctamente']);
            break;
            
        case 'delete':
            // Validar datos
            if (!isset($_POST['id'])) {
                throw new Exception('ID de categoría no proporcionado');
            }
            
            // Verificar si hay productos en esta categoría
            $stmt = $conn->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
            $stmt->execute([$_POST['id']]);
            $count = $stmt->fetchColumn();
            
            if ($count > 0) {
                throw new Exception('No se puede eliminar la categoría porque tiene productos asociados');
            }
            
            // Eliminar categoría
            $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            
            echo json_encode(['success' => true, 'message' => 'Categoría eliminada correctamente']);
            break;
            
        default:
            throw new Exception('Acción no válida');
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} 