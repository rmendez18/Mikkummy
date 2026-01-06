<?php
require_once 'config/database.php';

try {
    // Obtener todas las categorías activas
    $stmt = $conn->query("SELECT * FROM categories ORDER BY name");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Enviar respuesta JSON
    header('Content-Type: application/json');
    echo json_encode($categories);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error al obtener las categorías']);
} 