<?php
// Prueba de URLs de fallback de Clip
echo "<h2>Prueba de URLs de Fallback de Clip</h2>";

$urls_to_test = [
    'https://api.clip.mx',
    'https://clip-api.mx',
    'https://api.clip.com.mx',
    'https://clip.mx/api',
    'https://www.clip.mx/api'
];

echo "<h3>Probando conectividad con diferentes URLs:</h3>";

foreach ($urls_to_test as $url) {
    echo "<h4>Probando: $url</h4>";
    
    // Probar DNS
    $host = parse_url($url, PHP_URL_HOST);
    $ip = gethostbyname($host);
    
    if ($ip !== $host) {
        echo "<p><strong>DNS:</strong> ✅ $host → $ip</p>";
    } else {
        echo "<p><strong>DNS:</strong> ❌ No se pudo resolver $host</p>";
        continue;
    }
    
    // Probar HTTP
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_NOBODY, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    
    $result = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    $total_time = curl_getinfo($ch, CURLINFO_TOTAL_TIME);
    curl_close($ch);
    
    if ($error) {
        echo "<p><strong>HTTP:</strong> ❌ $error</p>";
    } else {
        echo "<p><strong>HTTP:</strong> ✅ Código $http_code (Tiempo: " . round($total_time, 2) . "s)</p>";
        
        // Si funciona, probar con un endpoint específico
        $test_url = $url . '/v1/merchants/test';
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $test_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer test_key'
        ]);
        
        $api_result = curl_exec($ch);
        $api_http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $api_error = curl_error($ch);
        curl_close($ch);
        
        if ($api_error) {
            echo "<p><strong>API Test:</strong> ❌ $api_error</p>";
        } else {
            echo "<p><strong>API Test:</strong> ✅ Código $api_http_code</p>";
        }
    }
    
    echo "<hr>";
}

// Probar configuración actual
echo "<h3>Configuración Actual:</h3>";
if (file_exists('config/clip_config.php')) {
    require_once 'config/clip_config.php';
    
    echo "<p><strong>Modo:</strong> " . (defined('CLIP_MODE') ? CLIP_MODE : 'No definido') . "</p>";
    echo "<p><strong>API URL Original:</strong> " . (defined('CLIP_API_URL') ? CLIP_API_URL : 'No definido') . "</p>";
    echo "<p><strong>API URL Final:</strong> " . (defined('CLIP_API_URL_FINAL') ? CLIP_API_URL_FINAL : 'No definido') . "</p>";
    
    // Probar la URL final
    if (defined('CLIP_API_URL_FINAL')) {
        echo "<h4>Probando URL Final: " . CLIP_API_URL_FINAL . "</h4>";
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, CLIP_API_URL_FINAL);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_NOBODY, true);
        
        $result = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            echo "<p><strong>Error:</strong> $error</p>";
        } else {
            echo "<p><strong>Conectividad:</strong> ✅ Código $http_code</p>";
        }
    }
}

echo "<h3>Recomendaciones:</h3>";
echo "<ul>";
echo "<li>Si ninguna URL funciona, puede ser un problema de red o firewall</li>";
echo "<li>Verificar configuración de DNS del servidor</li>";
echo "<li>Verificar configuración de proxy si aplica</li>";
echo "<li>Contactar al proveedor de hosting para verificar conectividad</li>";
echo "</ul>";
?> 