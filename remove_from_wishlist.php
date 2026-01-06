<?php
session_start();
require_once 'config/database.php';

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Debes iniciar sesión para modificar tu lista de deseos']);
    exit;
}

// Obtener los datos del POST
$data = json_decode(file_get_contents('php://input'), true);
$wishlist_id = $data['wishlist_id'] ?? null;

if (!$wishlist_id) {
    echo json_encode(['success' => false, 'message' => 'ID de lista de deseos no proporcionado']);
    exit;
}

try {
    // Verificar que el item pertenece al usuario
    $stmt = $conn->prepare("SELECT id FROM wishlist WHERE id = ? AND user_id = ?");
    $stmt->execute([$wishlist_id, $_SESSION['user_id']]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'No tienes permiso para eliminar este item']);
        exit;
    }

    // Eliminar el item de la lista de deseos
    $stmt = $conn->prepare("DELETE FROM wishlist WHERE id = ?");
    $result = $stmt->execute([$wishlist_id]);

    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Producto eliminado de la lista de deseos']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al eliminar el producto']);
    }
} catch (PDOException $e) {
    error_log("Error al eliminar de wishlist: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error al eliminar el producto']);
} 