<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit();
}

// Obtener los datos JSON del cuerpo de la solicitud
$data = json_decode(file_get_contents('php://input'), true);

// Verificar si es una solicitud de eliminación
if (isset($data['action']) && $data['action'] === 'delete') {
    try {
        $stmt = $conn->prepare("DELETE FROM memberships WHERE id = ?");
        $stmt->execute([$data['id']]);
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error al eliminar la membresía']);
    }
    exit();
}

// Validar datos requeridos
if (!isset($data['name']) || !isset($data['description']) || !isset($data['price']) || !isset($data['duration_days'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Faltan datos requeridos']);
    exit();
}

try {
    // Si hay un ID, es una actualización
    if (isset($data['id'])) {
        $stmt = $conn->prepare("UPDATE memberships SET name = ?, description = ?, price = ?, duration_days = ? WHERE id = ?");
        $stmt->execute([
            $data['name'],
            $data['description'],
            $data['price'],
            $data['duration_days'],
            $data['id']
        ]);
    } else {
        // Si no hay ID, es una inserción
        $stmt = $conn->prepare("INSERT INTO memberships (name, description, price, duration_days) VALUES (?, ?, ?, ?)");
        $stmt->execute([
            $data['name'],
            $data['description'],
            $data['price'],
            $data['duration_days']
        ]);
    }
    
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error al guardar la membresía']);
} 