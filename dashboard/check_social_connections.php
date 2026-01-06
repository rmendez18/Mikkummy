<?php
require_once '../check_session.php';
require_once '../config/database.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

try {
    // Obtener las conexiones guardadas de la base de datos
    $stmt = $conn->prepare("
        SELECT platform, access_token, expires_at 
        FROM social_media_connections 
        WHERE user_id = ? AND expires_at > NOW()
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $connections = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Preparar respuesta
    $response = [
        'success' => true,
        'connections' => [
            'facebook' => false,
            'instagram' => false,
            'tiktok' => false
        ]
    ];

    // Actualizar estado de conexiones
    foreach ($connections as $connection) {
        $response['connections'][$connection['platform']] = true;
    }

    echo json_encode($response);

} catch (Exception $e) {
    error_log("Error al verificar conexiones: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error al verificar conexiones'
    ]);
} 