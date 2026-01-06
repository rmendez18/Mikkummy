<?php
// Desactivar la salida de errores
error_reporting(0);
ini_set('display_errors', 0);

require_once 'config/database.php';

// Asegurarse de que no haya salida antes del JSON
ob_start();

try {
    // Obtener todas las ubicaciones activas
    $stmt = $conn->prepare("
        SELECT id, name, address, phone, latitude, longitude, hours 
        FROM veterinary_locations 
        WHERE status = 1 
        ORDER BY name ASC
    ");
    $stmt->execute();
    $locations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Limpiar cualquier salida anterior
    ob_clean();
    
    // Establecer el tipo de contenido
    header('Content-Type: application/json; charset=utf-8');
    
    // Enviar la respuesta JSON
    echo json_encode([
        'success' => true,
        'locations' => $locations
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    // Limpiar cualquier salida anterior
    ob_clean();
    
    // Establecer el tipo de contenido y código de estado
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(500);
    
    // Enviar la respuesta de error
    echo json_encode([
        'success' => false,
        'message' => 'Error al obtener las ubicaciones de veterinarios'
    ], JSON_UNESCAPED_UNICODE);
}

// Enviar la salida
ob_end_flush(); 