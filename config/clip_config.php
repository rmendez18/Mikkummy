<?php
// Configuración de Clip
// Detectar automáticamente el entorno basado en el host
$host = $_SERVER['HTTP_HOST'] ?? '';
$is_production = false;

$app_env = getenv('APP_ENV');
if ($app_env) {
    $is_production = ($app_env === 'production');
}

// Verificar si existe configuración de producción forzada
if (file_exists(__DIR__ . '/force_production.php')) {
    require_once __DIR__ . '/force_production.php';
    if (defined('FORCE_PRODUCTION_MODE') && FORCE_PRODUCTION_MODE && isset($_SERVER['HTTP_HOST']) && defined('PRODUCTION_HOST') && $_SERVER['HTTP_HOST'] === PRODUCTION_HOST) {
        $is_production = true;
        error_log("Modo producción forzado por force_production.php");
    } else {
        error_log("force_production.php presente pero host no coincide, modo desarrollo");
    }
} elseif (file_exists(__DIR__ . '/production_config.php')) {
    require_once __DIR__ . '/production_config.php';
    if (defined('FORCE_PRODUCTION_MODE') && FORCE_PRODUCTION_MODE && isset($_SERVER['HTTP_HOST']) && defined('CLIP_SUCCESS_URL_PROD')) {
        $is_production = true;
        error_log("Modo producción forzado por configuración");
    } else {
        error_log("production_config.php presente pero entorno no coincide, modo desarrollo");
    }
} else {
    // Lógica mejorada de detección de entorno
    if (strpos($host, 'mikummy.com') !== false || 
        strpos($host, 'www.mikummy.com') !== false ||
        strpos($host, 'mikummy.mx') !== false ||
        strpos($host, 'www.mikummy.mx') !== false) {
        $is_production = true;
    }
}

// Opción para forzar modo de desarrollo (útil para pruebas)
$force_development = false;
$force_dev_env = getenv('FORCE_DEVELOPMENT');
if ($force_dev_env && ($force_dev_env === '1' || strtolower($force_dev_env) === 'true')) {
    $force_development = true;
}

if ($force_development) {
    $is_production = false;
    error_log("Modo desarrollo forzado para pruebas con tarjetas de Clip");
}

// Configurar modo según el entorno detectado
define('CLIP_MODE', $is_production ? 'production' : 'test');

// URLs de la API según el modo con fallback para problemas de DNS
if (CLIP_MODE === 'production' && defined('PRODUCTION_API_URL')) {
    define('CLIP_API_URL', PRODUCTION_API_URL);
} elseif (CLIP_MODE === 'production' && defined('CLIP_API_URL_PROD')) {
    define('CLIP_API_URL', CLIP_API_URL_PROD);
} elseif (CLIP_MODE === 'test') {
    define('CLIP_API_URL', 'https://sandbox-api.clip.mx'); // URL de sandbox para pruebas
} else {
    define('CLIP_API_URL', 'https://api.clip.mx'); // URL por defecto
}

// Función para verificar conectividad y usar fallback si es necesario
function getClipApiUrl() {
    $primary_url = CLIP_API_URL;
    $fallback_urls = [
        'https://sandbox-api.clip.mx', // Prioridad para modo test
        'https://api.sandbox.clip.mx',
        'https://clip.mx/api',
        'https://www.clip.mx/api',
        'https://api.clip.mx',
        'https://clip-api.mx',
        'https://api.clip.com.mx'
    ];
    
    // Probar la URL principal
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $primary_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    curl_setopt($ch, CURLOPT_NOBODY, true);
    
    $result = curl_exec($ch);
    $error = curl_error($ch);
    curl_close($ch);
    
    if (!$error) {
        error_log("URL principal de Clip funciona: " . $primary_url);
        return $primary_url;
    }
    
    // Probar URLs de fallback
    foreach ($fallback_urls as $fallback_url) {
        if ($fallback_url === $primary_url) continue;
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $fallback_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_setopt($ch, CURLOPT_NOBODY, true);
        
        $result = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);
        
        if (!$error) {
            error_log("Usando URL de fallback de Clip: " . $fallback_url);
            return $fallback_url;
        }
    }
    
    // Si ninguna funciona, usar la que sabemos que funciona
    error_log("Advertencia: No se pudo conectar a ninguna URL de Clip, usando fallback conocido");
    return 'https://sandbox-api.clip.mx';
}

// Obtener la URL final de la API
$final_api_url = getClipApiUrl();
define('CLIP_API_URL_FINAL', $final_api_url);

// Credenciales de prueba
define('CLIP_MERCHANT_ID_TEST', 'test_6009b1a0-1a89-4c93-8401-a8717ce81844');
define('CLIP_API_KEY_TEST', '4e179862-abdd-482d-9297-c8c34727d163');
define('CLIP_SECRET_KEY_TEST', 'test_secret_key');

// Credenciales de producción
define('CLIP_MERCHANT_ID_PROD', 'mikummyprod');
define('CLIP_API_KEY_PROD', 'b41f4acd-e8a9-4433-9256-4c6cd514c962');
define('CLIP_SECRET_KEY_PROD', 'dabc2c92-4088-41ac-af8f-7e4f1a8e2051');

// Seleccionar credenciales según el modo
$envMerchant = getenv('CLIP_MERCHANT_ID');
$envApiKey = getenv('CLIP_API_KEY');
$envSecret = getenv('CLIP_SECRET_KEY');
if ($envMerchant && $envApiKey && $envSecret) {
    define('CLIP_MERCHANT_ID', $envMerchant);
    define('CLIP_API_KEY', $envApiKey);
    define('CLIP_SECRET_KEY', $envSecret);
} else {
    if (CLIP_MODE === 'production') {
        // Usar credenciales de producción del archivo si no hay variables de entorno
        define('CLIP_MERCHANT_ID', CLIP_MERCHANT_ID_PROD);
        define('CLIP_API_KEY', CLIP_API_KEY_PROD);
        define('CLIP_SECRET_KEY', CLIP_SECRET_KEY_PROD);
        error_log('Usando credenciales de producción locales');
    } else {
        define('CLIP_MERCHANT_ID', CLIP_MERCHANT_ID_TEST);
        define('CLIP_API_KEY', CLIP_API_KEY_TEST);
        define('CLIP_SECRET_KEY', CLIP_SECRET_KEY_TEST);
        error_log('Usando credenciales de test locales');
    }
}

// URLs de callback según el entorno
if ($is_production) {
    if (defined('CLIP_SUCCESS_URL_PROD')) {
        define('CLIP_SUCCESS_URL', CLIP_SUCCESS_URL_PROD);
        define('CLIP_FAILURE_URL', CLIP_FAILURE_URL_PROD);
        define('CLIP_CALLBACK_URL', CLIP_CALLBACK_URL_PROD);
        define('CLIP_CANCEL_URL', CLIP_CANCEL_URL_PROD);
    } else {
        define('CLIP_SUCCESS_URL', 'https://mikummy.com/payment_success.php');
        define('CLIP_FAILURE_URL', 'https://mikummy.com/payment_failure.php');
        define('CLIP_CALLBACK_URL', 'https://mikummy.com/callback.php');
        define('CLIP_CANCEL_URL', 'https://mikummy.com/cancel.php');
    }
} else {
    define('CLIP_CALLBACK_URL', 'http://localhost/Mikkummy/callback.php');
    define('CLIP_CANCEL_URL', 'http://localhost/Mikkummy/payment_failure.php');
    define('CLIP_SUCCESS_URL', 'http://localhost/Mikkummy/payment_success.php');
    define('CLIP_FAILURE_URL', 'http://localhost/Mikkummy/payment_failure.php');
}

// Configuración de logging
error_log("Configuración de Clip cargada - Modo: " . CLIP_MODE);
error_log("Entorno detectado: " . ($is_production ? 'PRODUCCIÓN' : 'DESARROLLO'));
error_log("Host: " . $host);
error_log("API URL Original: " . CLIP_API_URL);
error_log("API URL Final: " . CLIP_API_URL_FINAL);
error_log("Force Development: " . ($force_development ? 'SÍ' : 'NO'));
