<?php
session_start();
require_once 'config/database.php';

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

// Verificar si se proporcionó el ID de la orden
if (!isset($_GET['id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'ID de orden no proporcionado']);
    exit;
}

$order_id = $_GET['id'];

try {
    // Obtener información de la orden
    $stmt = $conn->prepare("
        SELECT o.* 
        FROM orders o 
        WHERE o.id = ? AND o.user_id = ?
    ");
    $stmt->execute([$order_id, $_SESSION['user_id']]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        http_response_code(404);
        echo json_encode(['error' => 'Orden no encontrada']);
        exit;
    }
    
    // Obtener los items de la orden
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
    error_log("Error al obtener detalles de la orden: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Error al obtener los detalles de la orden']);
}
?> 