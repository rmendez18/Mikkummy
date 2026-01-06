<?php
session_start();
require_once '../config/database.php';
header('Content-Type: application/json');

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Debes iniciar sesión para eliminar items del carrito'
    ]);
    exit;
}

// Verificar si se recibieron los datos necesarios
if (!isset($_POST['cart_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Faltan datos requeridos'
    ]);
    exit;
}

try {
    $cart_id = intval($_POST['cart_id']);
    $user_id = $_SESSION['user_id'];

    // Verificar que el item pertenece al usuario
    $stmt = $conn->prepare("SELECT id FROM cart WHERE id = ? AND user_id = ?");
    $stmt->execute([$cart_id, $user_id]);
    
    if (!$stmt->fetch()) {
        throw new Exception('Item no encontrado en el carrito');
    }

    // Eliminar el item
    $stmt = $conn->prepare("DELETE FROM cart WHERE id = ?");
    $stmt->execute([$cart_id]);

    echo json_encode([
        'success' => true,
        'message' => 'Item eliminado del carrito exitosamente'
    ]);

} catch (Exception $e) {
    error_log("Error en remove_from_cart.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error al eliminar el item del carrito: ' . $e->getMessage()
    ]);
}
?>
