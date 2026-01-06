<?php
session_start();
require_once 'config.php';

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit('No autorizado');
}

// Verificar si se proporcionó el ID de usuario
if (!isset($_GET['user_id'])) {
    http_response_code(400);
    exit('ID de usuario no proporcionado');
}

$user_id = $_GET['user_id'];

try {
    // Obtener el historial de compras del usuario
    $query = "SELECT ph.*, p.name as product_name 
              FROM purchase_history ph 
              JOIN products p ON ph.product_id = p.id 
              WHERE ph.user_id = ? 
              ORDER BY ph.purchase_date DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->execute([$user_id]);
    $purchases = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Enviar respuesta JSON
    header('Content-Type: application/json');
    echo json_encode($purchases);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error al obtener el historial de compras']);
} 