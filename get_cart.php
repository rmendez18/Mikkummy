<?php
session_start();
require_once 'config/database.php';
header('Content-Type: application/json');

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Debes iniciar sesión para ver el carrito'
    ]);
    exit;
}

try {
    $user_id = $_SESSION['user_id'];

    // Obtener los items del carrito con la información del producto
    $stmt = $conn->prepare("
        SELECT 
            c.id as cart_id,
            c.quantity,
            p.id as product_id,
            p.name,
            p.price,
            p.discount,
            p.image_url,
            (p.price * (1 - COALESCE(p.discount, 0)/100)) as final_price
        FROM cart c
        JOIN products p ON c.product_id = p.id
        WHERE c.user_id = ?
        ORDER BY c.id DESC
    ");
    
    $stmt->execute([$user_id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calcular el total
    $total = 0;
    foreach ($items as &$item) {
        $item['subtotal'] = $item['final_price'] * $item['quantity'];
        $total += $item['subtotal'];
    }

    echo json_encode([
        'success' => true,
        'items' => $items,
        'total' => $total
    ]);

} catch (Exception $e) {
    error_log("Error en get_cart.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error al obtener el carrito: ' . $e->getMessage()
    ]);
} 