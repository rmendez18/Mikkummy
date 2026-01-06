<?php
session_start();
require_once 'config/database.php';

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Debes iniciar sesión para agregar productos a tu lista de deseos']);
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
    // Verificar si el producto existe
    $stmt = $conn->prepare("SELECT id FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Producto no encontrado']);
        exit;
    }

    // Verificar si el producto ya está en la lista de deseos
    $stmt = $conn->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$_SESSION['user_id'], $product_id]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'El producto ya está en tu lista de deseos']);
        exit;
    }

    // Agregar el producto a la lista de deseos
    $stmt = $conn->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)");
    $result = $stmt->execute([$_SESSION['user_id'], $product_id]);

    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Producto agregado a la lista de deseos']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al agregar el producto']);
    }
} catch (PDOException $e) {
    error_log("Error al agregar a wishlist: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error al agregar el producto']);
} 