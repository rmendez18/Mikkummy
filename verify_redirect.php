<?php
// Acceso público: no requiere sesión
// Este endpoint intenta abrir la app móvil (deep link) y si falla, hace fallback a verificación web

require_once 'includes/db_connection.php';

// Parámetros
$token = isset($_GET['token']) ? trim($_GET['token']) : '';

// Intentar verificar el usuario inmediatamente para asegurar que la cuenta esté activa
// antes de que abra la app o el fallback
if ($token && isset($conn)) {
    try {
        $stmt = $conn->prepare("SELECT id, email_verified, token_expiry FROM users WHERE verification_token = ?");
        $stmt->execute([$token]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && $user['email_verified'] == 0) {
            if (strtotime($user['token_expiry']) >= time()) {
                // Actualizar estado a verificado
                $update = $conn->prepare("UPDATE users SET email_verified = 1, rol = 2 WHERE id = ?");
                $update->execute([$user['id']]);
            }
        }
    } catch (Exception $e) {
        // Silenciar errores aquí para no romper el redirect; el fallback verify.php manejará el error visiblemente si es necesario
        error_log("Error en verify_redirect.php: " . $e->getMessage());
    }
}

// Sanitizar para salida HTML
function h($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

// URL de verificación web como fallback
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $_SERVER['SERVER_PORT'] == 443;
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$baseUrl = ($isHttps ? 'https://' : 'http://') . $host . rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/');

// Si estamos en la raíz, dirname puede devolver "."; normalizar
if ($baseUrl === ($isHttps ? 'https://' : 'http://') . $host . '.') {
    $baseUrl = ($isHttps ? 'https://' : 'http://') . $host;
}

$webVerifyUrl = $baseUrl . '/verify.php' . ($token ? ('?token=' . urlencode($token)) : '');

// Deep links
// iOS: Custom Scheme
$iosScheme = 'mikummy://verify' . ($token ? ('?token=' . rawurlencode($token)) : '');
// Android: Intent Scheme
// package=com.mikummy.app debe coincidir con el ID de la app en Android
$androidIntent = 'intent://verify' . ($token ? ('?token=' . rawurlencode($token)) : '') . '#Intent;scheme=mikummy;package=com.mikummy.app;S.browser_fallback_url=' . rawurlencode($webVerifyUrl) . ';end';

// App Store / Play Store (colocar IDs reales si están disponibles)
$iosStoreUrl = 'https://apps.apple.com/app/id6739665809'; // ID de ejemplo o real si se conoce
$androidStoreUrl = 'https://play.google.com/store/apps/details?id=com.mikummy.app';

?><!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verificando tu cuenta...</title>
    <style>
        body { font-family: 'Montserrat', sans-serif; margin: 0; padding: 0; background: #f7f7fb; color: #333; display: flex; align-items: center; justify-content: center; height: 100vh; text-align: center; }
        .wrap { max-width: 400px; background: #fff; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.06); padding: 40px 24px; }
        .logo { max-width: 100px; margin-bottom: 20px; }
        h1 { font-size: 1.2rem; margin: 0 0 10px; color: #2c3e50; }
        p { margin: 10px 0; color: #666; font-size: 0.9rem; }
        .spinner { border: 4px solid #f3f3f3; border-top: 4px solid #DEAD6F; border-radius: 50%; width: 40px; height: 40px; animation: spin 1s linear infinite; margin: 20px auto; }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
        .btn { display: inline-block; padding: 12px 24px; background-color: #DEAD6F; color: white; text-decoration: none; border-radius: 25px; font-weight: bold; margin-top: 15px; }
    </style>
    <script>
        (function(){
            const webVerifyUrl = <?php echo json_encode($webVerifyUrl); ?>;
            const iosScheme = <?php echo json_encode($iosScheme); ?>;
            const androidIntent = <?php echo json_encode($androidIntent); ?>;
            const isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
            const isAndroid = /Android/.test(navigator.userAgent);

            function redirect() {
                if (isAndroid) {
                    // Android: Intent Scheme maneja el fallback automáticamente via S.browser_fallback_url
                    window.location.replace(androidIntent);
                } else if (isIOS) {
                    // iOS: Intentar abrir esquema, fallback manual
                    window.location.href = iosScheme;
                    setTimeout(function() {
                        // Si no se movió de página en 2s, ir a la web
                        // Verificamos si la página sigue visible (si la app abrió, la página pasa a background)
                         if (!document.hidden) {
                             window.location.replace(webVerifyUrl);
                         }
                    }, 2000);
                } else {
                    // Desktop: Ir directo a la web
                    window.location.replace(webVerifyUrl);
                }
            }

            // Ejecutar redirección inmediatamente
            window.onload = redirect;
        })();
    </script>
</head>
<body>
    <div class="wrap">
        <img src="images/logo.jpeg" alt="Mikummy" class="logo">
        <div class="spinner"></div>
        <h1>Verificando...</h1>
        <p>Estamos confirmando tu cuenta. Si no eres redirigido automáticamente, haz clic abajo.</p>
        <a href="<?php echo h($webVerifyUrl); ?>" class="btn">Continuar en la Web</a>
    </div>
</body>
</html>
