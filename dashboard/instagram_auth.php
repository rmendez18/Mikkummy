<?php
require_once '../check_session.php';
require_once '../config/database.php';

// Configuración de Instagram
$instagram_client_id = 'TU_CLIENT_ID'; // Reemplazar con tu Client ID de Instagram
$instagram_client_secret = 'TU_CLIENT_SECRET'; // Reemplazar con tu Client Secret de Instagram
$redirect_uri = 'https://' . $_SERVER['HTTP_HOST'] . '/dashboard/instagram_callback.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    header('Location: ../login.php');
    exit;
}

// Construir la URL de autorización de Instagram
$auth_url = 'https://api.instagram.com/oauth/authorize?' . http_build_query([
    'client_id' => $instagram_client_id,
    'redirect_uri' => $redirect_uri,
    'scope' => 'user_profile,user_media',
    'response_type' => 'code',
    'state' => bin2hex(random_bytes(16)) // Para prevenir CSRF
]);

// Guardar el estado en la sesión para validación posterior
$_SESSION['instagram_auth_state'] = $state;

// Redirigir al usuario a la página de autorización de Instagram
header('Location: ' . $auth_url);
exit; 