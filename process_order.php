<?php
session_start();
require_once 'config/database.php';

// Verificar si el usuario está logueado
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Usuario no autenticado']);
    exit;
}

// Verificar si hay productos en el carrito
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    echo json_encode(['success' => false, 'message' => 'El carrito está vacío']);
    exit;
}

// Obtener los datos del POST
$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Datos inválidos']);
    exit;
}

try {
    // Iniciar transacción
    $conn->beginTransaction();

    // Calcular el total
    $total = 0;
    foreach ($_SESSION['cart'] as $item) {
        $total += $item['price'] * $item['quantity'];
    }

    // Insertar la orden
    $stmt = $conn->prepare("
        INSERT INTO orders (
            user_id, total_amount, shipping_address, status
        ) VALUES (?, ?, ?, 'pending')
    ");

    $stmt->execute([
        $_SESSION['user_id'],
        $total,
        $data['address']
    ]);

    $order_id = $conn->lastInsertId();

    // Insertar los items de la orden
    $stmt = $conn->prepare("
        INSERT INTO order_items (
            order_id, product_id, quantity, price
        ) VALUES (?, ?, ?, ?)
    ");

    foreach ($_SESSION['cart'] as $item) {
        $stmt->execute([
            $order_id,
            $item['id'],
            $item['quantity'],
            $item['price']
        ]);
    }

    // Confirmar transacción
    $conn->commit();

    // Guardar el ID de la orden en la sesión
    $_SESSION['last_order_id'] = $order_id;

    // Limpiar el carrito después de una compra exitosa
    $_SESSION['cart'] = [];

    echo json_encode([
        'success' => true,
        'message' => 'Orden procesada exitosamente',
        'order_id' => $order_id,
        'cart_cleared' => true
    ]);

} catch (Exception $e) {
    // Revertir transacción en caso de error
    $conn->rollBack();
    
    error_log("Error al procesar la orden: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error al procesar la orden: ' . $e->getMessage()
    ]);
}
?> 