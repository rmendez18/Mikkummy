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

try {
    $stmt = $conn->prepare("
        SELECT id, fullname, email, phone, city, country, status
        FROM users 
        WHERE id = ? AND role = 3
    ");
    $stmt->execute([$id]);
    $vet = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($vet) {
        echo json_encode(['success' => true, 'vet' => $vet]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Veterinario no encontrado']);
    }
} catch (PDOException $e) {
    error_log("Error al obtener veterinario: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error al obtener los datos del veterinario']);
} 