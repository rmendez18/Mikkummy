<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

// Obtener los datos del POST
$data = json_decode(file_get_contents('php://input'), true);
$admin_id = $data['admin_id'] ?? null;
$new_status = $data['status'] ?? null;

if (!$admin_id || !$new_status) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
    exit;
}

try {
    // Actualizar el estatus en la tabla admin
    $stmt = $conn->prepare("UPDATE admin SET status = ? WHERE id = ?");
    $stmt->execute([$new_status, $admin_id]);

    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Estatus actualizado correctamente']);
} catch (PDOException $e) {
    error_log("Error al actualizar estatus: " . $e->getMessage());
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Error al actualizar el estatus']);
} 