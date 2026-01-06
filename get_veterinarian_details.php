<?php
session_start();
require_once 'config/database.php';

header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    if (!isset($_GET['id'])) {
        throw new Exception('ID de veterinario no proporcionado');
    }

    $vetId = filter_var($_GET['id'], FILTER_VALIDATE_INT);
    if ($vetId === false) {
        throw new Exception('ID de veterinario inválido');
    }

    // Obtener detalles del veterinario
    $stmt = $conn->prepare("
        SELECT 
            id,
            name as fullname,
            specialty,
            status,
            CASE 
                WHEN status = 'available' THEN 'Disponible'
                WHEN status = 'busy' THEN 'Ocupado'
                ELSE 'No disponible'
            END as status_text
        FROM veterinarians
        WHERE id = ? AND status = 'available'
    ");
    
    $stmt->execute([$vetId]);
    $veterinarian = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$veterinarian) {
        throw new Exception('Veterinario no encontrado');
    }

    // Formatear la respuesta
    $formattedVeterinarian = [
        'id' => $veterinarian['id'],
        'fullname' => $veterinarian['fullname'],
        'specialty' => $veterinarian['specialty'] ?? 'Especialidad no especificada',
        'status' => $veterinarian['status'],
        'status_text' => $veterinarian['status_text']
    ];

    echo json_encode([
        'success' => true,
        'veterinarian' => $formattedVeterinarian
    ]);

} catch (Exception $e) {
    error_log("Error al obtener detalles del veterinario: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?> 