<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

// Obtener datos del request
$data = json_decode(file_get_contents('php://input'), true);
$id = isset($data['id']) ? $data['id'] : null;

if (!$id) {
    echo json_encode(['success' => false, 'message' => 'ID no proporcionado']);
    exit;
}

// No permitir eliminar el propio usuario
if ($id == $_SESSION['user_id']) {
    echo json_encode(['success' => false, 'message' => 'No puedes eliminar tu propia cuenta']);
    exit;
}

try {
    // Verificar si el veterinario existe
    $stmt = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 3");
    $stmt->execute([$id]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Veterinario no encontrado']);
        exit;
    }

    // Eliminar el veterinario
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 3");
    $stmt->execute([$id]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Veterinario eliminado exitosamente']);
    } else {
        echo json_encode(['success' => false, 'message' => 'No se pudo eliminar el veterinario']);
    }
} catch (PDOException $e) {
    error_log("Error al eliminar veterinario: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error al eliminar el veterinario']);
} 