<?php
session_start();
require_once 'config/database.php';

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Debes iniciar sesión para acceder a tu lista de deseos']);
    exit;
}

// Obtener los datos del POST
$data = json_decode(file_get_contents('php://input'), true);
$product_id = $data['product_id'] ?? null;

if (!$product_id) {
    echo json_encode(['success' => false, 'message' => 'ID de producto no proporcionado']);
    exit;
}

try {
    // Buscar el wishlist_id para el producto y usuario específicos
    $stmt = $conn->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$_SESSION['user_id'], $product_id]);
    $wishlist_item = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($wishlist_item) {
        echo json_encode([
            'success' => true, 
            'wishlist_id' => $wishlist_item['id'],
            'message' => 'Item encontrado en la lista de deseos'
        ]);
    } else {
        echo json_encode([
            'success' => false, 
            'message' => 'El producto no está en tu lista de deseos'
        ]);
    }
} catch (PDOException $e) {
    error_log("Error al obtener wishlist_id: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error al buscar el item en la lista de deseos']);
}
?> 