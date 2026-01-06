<?php
require_once '../check_session.php';
require_once '../config/database.php';

// Configuración de Facebook
$fb_app_id = 'TU_APP_ID'; // Reemplazar con tu App ID de Facebook
$fb_app_secret = 'TU_APP_SECRET'; // Reemplazar con tu App Secret de Facebook

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    header('Location: ../login.php');
    exit;
}

try {
    $fb = new Facebook\Facebook([
        'app_id' => $fb_app_id,
        'app_secret' => $fb_app_secret,
        'default_graph_version' => 'v18.0',
    ]);

    $helper = $fb->getRedirectLoginHelper();
    $accessToken = $helper->getAccessToken();

    if (!$accessToken) {
        throw new Exception('No se pudo obtener el token de acceso');
    }

    // Obtener información del token
    $oAuth2Client = $fb->getOAuth2Client();
    $tokenMetadata = $oAuth2Client->debugToken($accessToken);
    $tokenMetadata->validateAppId($fb_app_id);
    $tokenMetadata->validateExpiration();

    // Guardar la conexión en la base de datos
    $stmt = $conn->prepare("
        INSERT INTO social_media_connections 
        (user_id, platform, access_token, expires_at) 
        VALUES (?, 'facebook', ?, ?)
        ON DUPLICATE KEY UPDATE 
        access_token = VALUES(access_token),
        expires_at = VALUES(expires_at)
    ");

    $expiresAt = date('Y-m-d H:i:s', $tokenMetadata->getExpiresAt()->getTimestamp());
    $stmt->execute([$_SESSION['user_id'], $accessToken->getValue(), $expiresAt]);

    // Redirigir de vuelta a la página de marketing
    header('Location: marketing.php?success=facebook_connected');
    exit;

} catch (Exception $e) {
    error_log("Error en Facebook callback: " . $e->getMessage());
    header('Location: marketing.php?error=facebook_connection_failed');
    exit;
} 