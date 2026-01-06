<?php
// Prueba de conectividad con Clip en modo producción
require_once 'config/clip_config.php';

echo "<h2>Prueba de Conectividad con Clip - Modo Producción</h2>";

// Mostrar configuración actual
echo "<h3>Configuración Actual:</h3>";
echo "<p><strong>Modo:</strong> " . CLIP_MODE . "</p>";
echo "<p><strong>API URL:</strong> " . CLIP_API_URL . "</p>";
echo "<p><strong>Merchant ID:</strong> " . CLIP_MERCHANT_ID . "</p>";
echo "<p><strong>Host detectado:</strong> " . ($_SERVER['HTTP_HOST'] ?? 'No detectado') . "</p>";

// Verificar si existe configuración de producción
if (file_exists('config/production_config.php')) {
    echo "<p><strong>Archivo de producción:</strong> ✅ Existe</p>";
} else {
    echo "<p><strong>Archivo de producción:</strong> ❌ No existe</p>";
}

// Probar conectividad con cURL
echo "<h3>Prueba de Conectividad:</h3>";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, CLIP_API_URL . '/v1/merchants/' . CLIP_MERCHANT_ID);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . CLIP_API_KEY
]);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

if ($error) {
    echo "<p><strong>Error de cURL:</strong> " . $error . "</p>";
} else {
    echo "<p><strong>Código HTTP:</strong> " . $http_code . "</p>";
    echo "<p><strong>Respuesta:</strong> " . substr($response, 0, 500) . "...</p>";
}

// Probar resolución DNS
echo "<h3>Prueba de Resolución DNS:</h3>";
$host = parse_url(CLIP_API_URL, PHP_URL_HOST);
$ip = gethostbyname($host);

if ($ip !== $host) {
    echo "<p><strong>DNS resuelto:</strong> ✅ " . $host . " → " . $ip . "</p>";
} else {
    echo "<p><strong>DNS resuelto:</strong> ❌ No se pudo resolver " . $host . "</p>";
}

// Probar ping (si está disponible)
echo "<h3>Prueba de Ping:</h3>";
$ping_result = shell_exec("ping -c 1 " . escapeshellarg($host) . " 2>&1");
if ($ping_result) {
    echo "<pre>" . htmlspecialchars($ping_result) . "</pre>";
} else {
    echo "<p>No se pudo ejecutar ping</p>";
}

// Mostrar logs de error
echo "<h3>Logs de Error:</h3>";
$log_file = 'logs/app.log';
if (file_exists($log_file)) {
    $logs = file_get_contents($log_file);
    $recent_logs = array_slice(explode("\n", $logs), -20);
    echo "<pre>" . htmlspecialchars(implode("\n", $recent_logs)) . "</pre>";
} else {
    echo "<p>No se encontró archivo de log</p>";
}

echo "<h3>Información del Sistema:</h3>";
echo "<p><strong>PHP Version:</strong> " . phpversion() . "</p>";
echo "<p><strong>cURL Version:</strong> " . curl_version()['version'] . "</p>";
echo "<p><strong>OpenSSL Version:</strong> " . OPENSSL_VERSION_TEXT . "</p>";
?> 