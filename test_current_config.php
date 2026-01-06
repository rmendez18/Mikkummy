<?php
// Prueba de configuración actual
echo "<h2>Configuración Actual del Sistema</h2>";

// Información del servidor
echo "<h3>Información del Servidor:</h3>";
echo "<p><strong>Host:</strong> " . ($_SERVER['HTTP_HOST'] ?? 'No detectado') . "</p>";
echo "<p><strong>Server Name:</strong> " . ($_SERVER['SERVER_NAME'] ?? 'No detectado') . "</p>";
echo "<p><strong>Document Root:</strong> " . ($_SERVER['DOCUMENT_ROOT'] ?? 'No detectado') . "</p>";
echo "<p><strong>Script Name:</strong> " . ($_SERVER['SCRIPT_NAME'] ?? 'No detectado') . "</p>";

// Verificar archivos de configuración
echo "<h3>Archivos de Configuración:</h3>";
$config_files = [
    'config/clip_config.php',
    'config/force_production.php',
    'config/production_config.php'
];

foreach ($config_files as $file) {
    if (file_exists($file)) {
        echo "<p><strong>$file:</strong> ✅ Existe</p>";
    } else {
        echo "<p><strong>$file:</strong> ❌ No existe</p>";
    }
}

// Cargar configuración
echo "<h3>Configuración de Clip:</h3>";
if (file_exists('config/clip_config.php')) {
    require_once 'config/clip_config.php';
    
    echo "<p><strong>Modo:</strong> " . (defined('CLIP_MODE') ? CLIP_MODE : 'No definido') . "</p>";
    echo "<p><strong>API URL:</strong> " . (defined('CLIP_API_URL') ? CLIP_API_URL : 'No definido') . "</p>";
    echo "<p><strong>Merchant ID:</strong> " . (defined('CLIP_MERCHANT_ID') ? CLIP_MERCHANT_ID : 'No definido') . "</p>";
    
    // Verificar si está en modo producción
    if (defined('CLIP_MODE') && CLIP_MODE === 'production') {
        echo "<p><strong>Estado:</strong> 🟢 Modo Producción</p>";
    } else {
        echo "<p><strong>Estado:</strong> 🟡 Modo Desarrollo</p>";
    }
} else {
    echo "<p><strong>Error:</strong> No se pudo cargar la configuración</p>";
}

// Probar conectividad
echo "<h3>Prueba de Conectividad:</h3>";
if (defined('CLIP_API_URL')) {
    $host = parse_url(CLIP_API_URL, PHP_URL_HOST);
    
    // Probar DNS
    $ip = gethostbyname($host);
    if ($ip !== $host) {
        echo "<p><strong>DNS:</strong> ✅ $host → $ip</p>";
    } else {
        echo "<p><strong>DNS:</strong> ❌ No se pudo resolver $host</p>";
    }
    
    // Probar HTTP
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, CLIP_API_URL);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_NOBODY, true);
    
    $result = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($error) {
        echo "<p><strong>HTTP:</strong> ❌ $error</p>";
    } else {
        echo "<p><strong>HTTP:</strong> ✅ Código $http_code</p>";
    }
}

// Mostrar logs recientes
echo "<h3>Logs Recientes:</h3>";
$log_file = 'logs/app.log';
if (file_exists($log_file)) {
    $logs = file_get_contents($log_file);
    $recent_logs = array_slice(explode("\n", $logs), -10);
    echo "<pre>" . htmlspecialchars(implode("\n", $recent_logs)) . "</pre>";
} else {
    echo "<p>No se encontró archivo de log</p>";
}

echo "<h3>Recomendaciones:</h3>";
if (defined('CLIP_MODE') && CLIP_MODE === 'production') {
    echo "<p>✅ El sistema está configurado para producción</p>";
    echo "<p>Si hay problemas de conectividad, verificar:</p>";
    echo "<ul>";
    echo "<li>Configuración de firewall</li>";
    echo "<li>Configuración de DNS</li>";
    echo "<li>Configuración de proxy (si aplica)</li>";
    echo "</ul>";
} else {
    echo "<p>🟡 El sistema está en modo desarrollo</p>";
    echo "<p>Para activar modo producción:</p>";
    echo "<ul>";
    echo "<li>Crear archivo config/force_production.php</li>";
    echo "<li>O ejecutar: ./install_production.sh</li>";
    echo "</ul>";
}
?> 