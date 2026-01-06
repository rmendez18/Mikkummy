<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

// Verificar si el usuario está autenticado y es admin
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

try {
    $stmt = $conn->prepare("
        SELECT d.*, u.name as user_name 
        FROM discounts d 
        JOIN users u ON d.user_id = u.id 
        ORDER BY d.created_at DESC
    ");
    $stmt->execute();
    $discounts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'discounts' => $discounts
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error al obtener descuentos: ' . $e->getMessage()
    ]);
} 
