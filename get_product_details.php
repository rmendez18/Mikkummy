<?php
require_once 'config/database.php';
require_once 'check_session.php';

// Establecer el tipo de contenido como JSON
header('Content-Type: application/json');

// Verificar si se proporcionó un ID de producto
if (!isset($_GET['id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'ID de producto no proporcionado'
    ]);
    exit;
}

$productId = intval($_GET['id']);

try {
    // Obtener los detalles del producto
    $stmt = $conn->prepare("
        SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.id = ? AND p.active = 1
    ");
    
    $stmt->execute([$productId]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        echo json_encode([
            'success' => false,
            'message' => 'Producto no encontrado'
        ]);
        exit;
    }

    // Calcular el precio final si hay descuento
    if ($product['discount'] > 0) {
        $product['final_price'] = $product['price'] * (1 - $product['discount']/100);
    } else {
        $product['final_price'] = $product['price'];
    }

    // Devolver los detalles del producto
    echo json_encode([
        'success' => true,
        'id' => $product['id'],
        'name' => $product['name'],
        'description' => $product['description'],
        'price' => $product['price'],
        'discount' => $product['discount'],
        'final_price' => $product['final_price'],
        'stock' => $product['stock'],
        'image_url' => $product['image_url'],
        'category_name' => $product['category_name'],
        'rating' => $product['rating'],
        'is_new' => $product['is_new']
    ]);

} catch (PDOException $e) {
    error_log("Error al obtener detalles del producto: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error al obtener los detalles del producto'
    ]);
} 