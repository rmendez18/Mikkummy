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

    // Obtener datos del POST
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['pet_id'])) {
        throw new Exception('ID de mascota no proporcionado');
    }

    // Verificar que la mascota pertenece al usuario
    $stmt = $conn->prepare("
        SELECT id FROM pets 
        WHERE id = ? AND user_id = ?
    ");
    $stmt->execute([$data['pet_id'], $_SESSION['user_id']]);
    
    if ($stmt->rowCount() === 0) {
        throw new Exception('Mascota no encontrada o no tienes permiso para eliminarla');
    }

    // Eliminar la mascota
    $stmt = $conn->prepare("DELETE FROM pets WHERE id = ?");
    $stmt->execute([$data['pet_id']]);

    echo json_encode([
        'success' => true,
        'message' => 'Mascota eliminada correctamente'
    ]);

} catch (Exception $e) {
    error_log("Error en delete_pet.php: " . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} 