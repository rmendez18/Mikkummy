<?php
require_once '../check_session.php';
require_once '../config/database.php';

// Configuración de Instagram
$instagram_client_id = 'TU_CLIENT_ID'; // Reemplazar con tu Client ID de Instagram
$instagram_client_secret = 'TU_CLIENT_SECRET'; // Reemplazar con tu Client Secret de Instagram

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    header('Location: ../login.php');
    exit;
}

try {
    // Verificar el estado para prevenir CSRF
    if (!isset($_GET['state']) || !isset($_SESSION['instagram_auth_state']) || 
        $_GET['state'] !== $_SESSION['instagram_auth_state']) {
        throw new Exception('Error de validación de estado');
    }

    // Verificar si hay un código de autorización
    if (!isset($_GET['code'])) {
        throw new Exception('No se recibió el código de autorización');
    }

    // Intercambiar el código por un token de acceso
    $token_url = 'https://api.instagram.com/oauth/access_token';
    $data = [
        'client_id' => $instagram_client_id,
        'client_secret' => $instagram_client_secret,
        'grant_type' => 'authorization_code',
        'redirect_uri' => 'https://' . $_SERVER['HTTP_HOST'] . '/dashboard/instagram_callback.php',
        'code' => $_GET['code']
    ];

    $ch = curl_init($token_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    $response = curl_exec($ch);
    curl_close($ch);

    if (!$response) {
        throw new Exception('Error al obtener el token de acceso');
    }

    $token_data = json_decode($response, true);
    if (!isset($token_data['access_token'])) {
        throw new Exception('No se pudo obtener el token de acceso');
    }

    // Calcular la fecha de expiración (60 días desde ahora)
    $expires_at = date('Y-m-d H:i:s', strtotime('+60 days'));

    // Guardar la conexión en la base de datos
    $stmt = $conn->prepare("
        INSERT INTO social_media_connections 
        (user_id, platform, access_token, expires_at) 
        VALUES (?, 'instagram', ?, ?)
        ON DUPLICATE KEY UPDATE 
        access_token = VALUES(access_token),
        expires_at = VALUES(expires_at)
    ");

    $stmt->execute([$_SESSION['user_id'], $token_data['access_token'], $expires_at]);

    // Limpiar el estado de la sesión
    unset($_SESSION['instagram_auth_state']);

    // Redirigir de vuelta a la página de marketing
    header('Location: marketing.php?success=instagram_connected');
    exit;

} catch (Exception $e) {
    error_log("Error en Instagram callback: " . $e->getMessage());
    header('Location: marketing.php?error=instagram_connection_failed');
    exit;
} 