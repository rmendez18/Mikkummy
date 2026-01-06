<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está logueado
if (!isset($_SESSION['user_id'])) {
    header('HTTP/1.1 403 Forbidden');
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

try {
    // Validar datos recibidos
    $address = $_POST['address'] ?? '';
    $city = $_POST['city'] ?? '';
    $country = $_POST['country'] ?? '';
    
    if (empty($address) || empty($city) || empty($country)) {
        throw new Exception('Todos los campos son requeridos');
    }
    
    // Actualizar la ubicación del usuario
    $stmt = $conn->prepare("
        UPDATE users 
        SET address = ?, city = ?, country = ? 
        WHERE id = ?
    ");
    
    $stmt->execute([$address, $city, $country, $_SESSION['user_id']]);
    
    // Actualizar la sesión si es necesario
    $_SESSION['user_address'] = $address;
    $_SESSION['user_city'] = $city;
    $_SESSION['user_country'] = $country;
    
    echo json_encode([
        'success' => true,
        'message' => 'Ubicación actualizada correctamente'
    ]);
    
} catch (Exception $e) {
    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} 