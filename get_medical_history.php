<?php
session_start();
require_once 'config/database.php';

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Usuario no autenticado']);
    exit;
}

// Verificar si se proporcionó el ID de la mascota
if (!isset($_GET['pet_id'])) {
    echo json_encode(['success' => false, 'message' => 'ID de mascota no proporcionado']);
    exit;
}

$pet_id = $_GET['pet_id'];

try {
    // Verificar que la mascota pertenece al usuario
    $stmt = $conn->prepare("SELECT id FROM pets WHERE id = ? AND user_id = ?");
    $stmt->execute([$pet_id, $_SESSION['user_id']]);
    $pet = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$pet) {
        echo json_encode(['success' => false, 'message' => 'Mascota no encontrada o no pertenece al usuario']);
        exit;
    }

    // Verificar si la tabla medical_history existe
    $stmt = $conn->query("SHOW TABLES LIKE 'medical_history'");
    if ($stmt->rowCount() == 0) {
        // La tabla no existe, devolver un array vacío
        echo json_encode([
            'success' => true,
            'records' => [],
            'message' => 'La tabla de historial médico no existe. Se creará automáticamente cuando se agregue el primer registro.'
        ]);
        exit;
    }

    // Obtener el historial médico de la mascota
    $stmt = $conn->prepare("
        SELECT 
            mh.date,
            mh.veterinarian,
            mh.diagnosis,
            mh.treatment,
            mh.status
        FROM medical_history mh
        WHERE mh.pet_id = ?
        ORDER BY mh.date DESC
    ");
    $stmt->execute([$pet_id]);
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'records' => $records
    ]);

} catch (PDOException $e) {
    error_log("Error en get_medical_history.php: " . $e->getMessage());
    
    // Verificar si el error es porque la tabla no existe
    if (strpos($e->getMessage(), "Table 'medical_history' doesn't exist") !== false) {
        echo json_encode([
            'success' => true,
            'records' => [],
            'message' => 'La tabla de historial médico no existe. Se creará automáticamente cuando se agregue el primer registro.'
        ]);
    } else {
        echo json_encode([
            'success' => false, 
            'message' => 'Error al obtener el historial médico: ' . $e->getMessage()
        ]);
    }
}
?> 