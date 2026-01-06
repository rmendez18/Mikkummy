<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit('No autorizado');
}

// Verificar si se proporcionó el ID del producto
if (!isset($_GET['id'])) {
    http_response_code(400);
    exit('ID de producto no proporcionado');
}

$product_id = $_GET['id'];

try {
    // Obtener los datos del producto
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($product) {
        // Enviar respuesta JSON
        header('Content-Type: application/json');
        echo json_encode($product);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Producto no encontrado']);
    }
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error al obtener el producto']);
} 