<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

// Obtener los datos de la solicitud
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'ID no proporcionado']);
    exit;
}

try {
    // Obtener la información de la campaña antes de eliminarla
    $stmt = $conn->prepare("SELECT media_url FROM social_media_campaigns WHERE id = ?");
    $stmt->execute([$data['id']]);
    $mediaUrl = $stmt->fetchColumn();

    // Eliminar la campaña
    $stmt = $conn->prepare("DELETE FROM social_media_campaigns WHERE id = ?");
    $stmt->execute([$data['id']]);

    // Si la campaña tenía una imagen, eliminarla del servidor
    if ($mediaUrl && file_exists('../' . $mediaUrl)) {
        unlink('../' . $mediaUrl);
    }

    header('Content-Type: application/json');
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    error_log("Error en delete_social_campaign.php: " . $e->getMessage());
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} 