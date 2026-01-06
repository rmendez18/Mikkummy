<?php
session_start();
require_once 'config/database.php';
require_once 'check_session.php';

header('Content-Type: application/json');

try {
    // Verificar si el usuario está autenticado
    if (!isset($_SESSION['user_id'])) {
        throw new Exception('Usuario no autenticado');
    }

    // Obtener las mascotas del usuario
    $stmt = $conn->prepare("
        SELECT * FROM pets 
        WHERE user_id = ? 
        ORDER BY created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $pets = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'pets' => $pets
    ]);

} catch (Exception $e) {
    error_log("Error en get_pets.php: " . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} 