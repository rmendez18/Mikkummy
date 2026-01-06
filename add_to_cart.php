<?php
session_start();
require_once 'config/database.php';
header('Content-Type: application/json');

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Debes iniciar sesión para agregar productos al carrito'
    ]);
    exit;
}

// Verificar si se recibieron los datos necesarios
if (!isset($_POST['product_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Faltan datos requeridos'
    ]);
    exit;
}

try {
    $product_id = intval($_POST['product_id']);
    $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
    $user_id = $_SESSION['user_id'];

    // Verificar si el producto existe
    $stmt = $conn->prepare("SELECT id FROM products WHERE id = ? AND status = 'active'");
    $stmt->execute([$product_id]);
    if (!$stmt->fetch()) {
        throw new Exception('El producto no existe o no está disponible');
    }

    // Verificar si el producto ya está en el carrito
    $stmt = $conn->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$user_id, $product_id]);
    $existing_item = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing_item) {
        // Actualizar la cantidad si el producto ya está en el carrito
        $new_quantity = $existing_item['quantity'] + $quantity;
        $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
        $stmt->execute([$new_quantity, $existing_item['id']]);
    } else {
        // Insertar nuevo item en el carrito
        $stmt = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
        $stmt->execute([$user_id, $product_id, $quantity]);
    }

    // Obtener el total de items en el carrito
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM cart WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $total_items = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    echo json_encode([
        'success' => true,
        'message' => 'Producto agregado al carrito',
        'total_items' => $total_items
    ]);

} catch (Exception $e) {
    error_log("Error en add_to_cart.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error al agregar el producto: ' . $e->getMessage()
    ]);
} 