<?php
require_once '../check_session.php';
require_once '../config/database.php';

// Configuración de Facebook
$fb_app_id = 'TU_APP_ID'; // Reemplazar con tu App ID de Facebook
$fb_app_secret = 'TU_APP_SECRET'; // Reemplazar con tu App Secret de Facebook
$redirect_uri = 'https://' . $_SERVER['HTTP_HOST'] . '/dashboard/facebook_callback.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    header('Location: ../login.php');
    exit;
}

// Iniciar el proceso de autenticación
$fb = new Facebook\Facebook([
    'app_id' => $fb_app_id,
    'app_secret' => $fb_app_secret,
    'default_graph_version' => 'v18.0',
]);

$helper = $fb->getRedirectLoginHelper();
$permissions = ['publish_actions', 'pages_manage_posts', 'pages_read_engagement'];
$loginUrl = $helper->getLoginUrl($redirect_uri, $permissions);

// Redirigir al usuario a la página de login de Facebook
header('Location: ' . $loginUrl);
exit; 