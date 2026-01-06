<?php
require_once 'config/database.php';
require_once 'check_session.php';

header('Content-Type: application/json');

// Verificar si el usuario está logueado
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Debes iniciar sesión para calificar productos'
    ]);
    exit;
}

// Obtener y validar los datos
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['product_id']) || !isset($data['rating'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Datos incompletos'
    ]);
    exit;
}

$product_id = intval($data['product_id']);
$rating = floatval($data['rating']);
$user_id = $_SESSION['user_id'];

// Validar el rango de la calificación
if ($rating < 1 || $rating > 5) {
    echo json_encode([
        'success' => false,
        'message' => 'La calificación debe estar entre 1 y 5'
    ]);
    exit;
}

try {
    // Verificar si el usuario ya calificó este producto
    $stmt = $conn->prepare("SELECT id FROM product_ratings WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$user_id, $product_id]);
    $existing_rating = $stmt->fetch();

    if ($existing_rating) {
        // Actualizar calificación existente
        $stmt = $conn->prepare("UPDATE product_ratings SET rating = ?, updated_at = NOW() WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$rating, $user_id, $product_id]);
    } else {
        // Insertar nueva calificación
        $stmt = $conn->prepare("INSERT INTO product_ratings (user_id, product_id, rating) VALUES (?, ?, ?)");
        $stmt->execute([$user_id, $product_id, $rating]);
    }

    // Actualizar el promedio de calificaciones del producto
    $stmt = $conn->prepare("
        UPDATE products 
        SET rating = (
            SELECT AVG(rating) 
            FROM product_ratings 
            WHERE product_id = ?
        ) 
        WHERE id = ?
    ");
    $stmt->execute([$product_id, $product_id]);

    echo json_encode([
        'success' => true,
        'message' => 'Calificación registrada exitosamente'
    ]);

} catch(PDOException $e) {
    error_log("Error al calificar producto: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error al registrar la calificación'
    ]);
} 