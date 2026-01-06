<?php
require_once '../check_session.php';
require_once '../config/database.php';

// Configuración de TikTok
$tiktok_client_key = 'TU_CLIENT_KEY'; // Reemplazar con tu Client Key de TikTok
$tiktok_client_secret = 'TU_CLIENT_SECRET'; // Reemplazar con tu Client Secret de TikTok
$redirect_uri = 'https://' . $_SERVER['HTTP_HOST'] . '/dashboard/tiktok_callback.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    header('Location: ../login.php');
    exit;
}

// Generar un estado aleatorio para prevenir CSRF
$state = bin2hex(random_bytes(16));
$_SESSION['tiktok_auth_state'] = $state;

// Construir la URL de autorización de TikTok
$auth_url = 'https://www.tiktok.com/auth/authorize/?' . http_build_query([
    'client_key' => $tiktok_client_key,
    'scope' => 'user.info.basic,video.publish',
    'response_type' => 'code',
    'redirect_uri' => $redirect_uri,
    'state' => $state
]);

// Redirigir al usuario a la página de autorización de TikTok
header('Location: ' . $auth_url);
exit; 