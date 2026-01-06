<?php
session_start();
require_once 'config/database.php';

header('Content-Type: application/json');

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Usuario no autenticado']);
    exit;
}

try {
    $userId = $_SESSION['user_id'];
    
    // Obtener y sanitizar los datos del formulario
    $age = isset($_POST['age']) ? trim($_POST['age']) : null;
    $city = isset($_POST['city']) ? trim($_POST['city']) : null;
    $country = isset($_POST['country']) ? trim($_POST['country']) : null;

    // Validaciones
    if ($age !== null && ($age < 0 || $age > 120)) {
        throw new Exception('La edad debe estar entre 0 y 120 años');
    }

    // Preparar la consulta
    $sql = "UPDATE users SET age = ?, city = ?, country = ? WHERE id = ?";
    $params = [$age, $city, $country, $userId];

    // Ejecutar la actualización
    $stmt = $conn->prepare($sql);
    if (!$stmt->execute($params)) {
        throw new Exception('Error al actualizar la información en la base de datos');
    }

    // Actualizar los datos en la sesión
    $_SESSION['age'] = $age;
    $_SESSION['city'] = $city;
    $_SESSION['country'] = $country;

    echo json_encode([
        'success' => true,
        'message' => 'Información adicional actualizada correctamente',
        'data' => [
            'age' => $age,
            'city' => $city,
            'country' => $country
        ]
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} 