<?php
session_start();
require_once 'config/database.php';

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Usuario no autenticado']);
    exit;
}

// Verificar si se proporcionó el ID de la mascota
if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'ID de mascota no proporcionado']);
    exit;
}

$pet_id = $_GET['id'];

try {
    // Verificar que la mascota pertenece al usuario
    $stmt = $conn->prepare("SELECT * FROM pets WHERE id = ? AND user_id = ?");
    $stmt->execute([$pet_id, $_SESSION['user_id']]);
    $pet = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$pet) {
        echo json_encode(['success' => false, 'message' => 'Mascota no encontrada o no pertenece al usuario']);
        exit;
    }

    // Procesar la URL de la imagen
    if (!empty($pet['photo'])) {
        $pet['image_url'] = 'uploads/pet_images/' . $pet['photo'];
    } else {
        $pet['image_url'] = 'images/default-pet.jpg';
    }

    echo json_encode([
        'success' => true,
        'pet' => $pet
    ]);

} catch (PDOException $e) {
    error_log("Error en get_pet_details.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error al obtener los detalles de la mascota']);
}
?> 