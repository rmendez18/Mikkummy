<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

// Verificar si se proporcionó un ID
if (!isset($_GET['id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'ID no proporcionado']);
    exit;
}

try {
    // Obtener los detalles de la campaña
    $stmt = $conn->prepare("SELECT * FROM social_media_campaigns WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $campaign = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$campaign) {
        throw new Exception('Campaña no encontrada');
    }

    // Si es una campaña de texto, obtener el contenido del texto
    if ($campaign['media_type'] === 'text') {
        $stmt = $conn->prepare("SELECT text_content FROM social_media_campaigns WHERE id = ?");
        $stmt->execute([$_GET['id']]);
        $textContent = $stmt->fetchColumn();
        $campaign['text_content'] = $textContent;
    }

    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'campaign' => $campaign
    ]);

} catch (Exception $e) {
    error_log("Error en get_social_campaign.php: " . $e->getMessage());
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} 