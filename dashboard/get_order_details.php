<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit('No autorizado');
}

// Verificar si se proporcionó el ID del pedido
if (!isset($_GET['id'])) {
    http_response_code(400);
    exit('ID de pedido no proporcionado');
}

$order_id = $_GET['id'];

try {
    // Obtener información del pedido y el usuario
    $stmt = $conn->prepare("
        SELECT o.*, u.name as user_name, u.email as user_email 
        FROM orders o 
        JOIN users u ON o.user_id = u.id 
        WHERE o.id = ?
    ");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        http_response_code(404);
        echo json_encode(['error' => 'Pedido no encontrado']);
        exit;
    }
    
    // Obtener los items del pedido
    $stmt = $conn->prepare("
        SELECT oi.*, p.name as product_name 
        FROM order_items oi 
        JOIN products p ON oi.product_id = p.id 
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$order_id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Enviar respuesta JSON
    header('Content-Type: application/json');
    echo json_encode([
        'order' => $order,
        'items' => $items
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error al obtener los detalles del pedido']);
} 