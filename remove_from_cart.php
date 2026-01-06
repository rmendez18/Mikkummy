<?php
session_start();
require_once 'config/database.php';
header('Content-Type: application/json');

try {
    // Verificar si el usuario está autenticado
    if (!isset($_SESSION['user_id'])) {
        throw new Exception('Debes iniciar sesión para eliminar productos del carrito');
    }

    // Verificar si se recibió el ID del carrito
    if (!isset($_POST['cart_id']) || !is_numeric($_POST['cart_id'])) {
        throw new Exception('ID de carrito inválido');
    }

    $cart_id = intval($_POST['cart_id']);
    $user_id = $_SESSION['user_id'];

    // Verificar si el item existe en el carrito del usuario
    $stmt = $conn->prepare("SELECT id FROM cart WHERE id = :cart_id AND user_id = :user_id");
    $stmt->bindParam(':cart_id', $cart_id);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();

    if ($stmt->rowCount() === 0) {
        throw new Exception('El item no está en tu carrito');
    }

    // Eliminar el item del carrito
    $stmt = $conn->prepare("DELETE FROM cart WHERE id = :cart_id AND user_id = :user_id");
    $stmt->bindParam(':cart_id', $cart_id);
    $stmt->bindParam(':user_id', $user_id);

    if ($stmt->execute()) {
        // Obtener el total de items en el carrito
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM cart WHERE user_id = :user_id");
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        $total_items = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

        echo json_encode([
            'success' => true,
            'message' => 'Producto eliminado del carrito',
            'total_items' => $total_items
        ]);
    } else {
        throw new Exception('Error al eliminar el producto del carrito');
    }

} catch (PDOException $e) {
    error_log("Error de base de datos en remove_from_cart.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error de base de datos: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    error_log("Error en remove_from_cart.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} 