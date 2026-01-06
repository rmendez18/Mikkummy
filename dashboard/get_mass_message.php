<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

// Verificar si se proporcionó un ID
if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'ID no proporcionado']);
    exit;
}

try {
    $stmt = $conn->prepare("SELECT * FROM mass_messages WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $message = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$message) {
        echo json_encode(['success' => false, 'message' => 'Mensaje no encontrado']);
        exit;
    }

    echo json_encode(['success' => true, 'message' => $message]);
} catch (PDOException $e) {
    error_log("Error al obtener mensaje masivo: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error al obtener el mensaje']);
} 