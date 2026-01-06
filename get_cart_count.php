<?php
session_start();
require_once 'config/database.php';
header('Content-Type: application/json');

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => true,
        'count' => 0
    ]);
    exit;
}

try {
    $user_id = $_SESSION['user_id'];
    
    // Obtener el total de items en el carrito
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM cart WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'count' => $result['count'] ?? 0
    ]);

} catch (Exception $e) {
    error_log("Error en get_cart_count.php: " . $e->getMessage());
    echo json_encode([
        'success' => true,
        'count' => 0
    ]);
} 