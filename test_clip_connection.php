<?php
session_start();
require_once 'config/database.php';
require_once 'config/clip_config.php';

echo "<h2>Prueba de Conectividad con Clip</h2>";
echo "<p><strong>Fecha y Hora:</strong> " . date('Y-m-d H:i:s') . "</p>";

try {
    echo "<h3>1. Configuración de Clip:</h3>";
    echo "<ul>";
    echo "<li><strong>Modo:</strong> " . CLIP_MODE . "</li>";
    echo "<li><strong>API URL:</strong> " . CLIP_API_URL . "</li>";
    echo "<li><strong>Merchant ID:</strong> " . CLIP_MERCHANT_ID . "</li>";
    echo "<li><strong>API Key:</strong> " . substr(CLIP_API_KEY, 0, 10) . "...</li>";
    echo "<li><strong>Secret Key:</strong> " . substr(CLIP_SECRET_KEY, 0, 10) . "...</li>";
    echo "</ul>";
    
    echo "<h3>2. URLs de Callback:</h3>";
    echo "<ul>";
    echo "<li><strong>Success URL:</strong> " . CLIP_SUCCESS_URL . "</li>";
    echo "<li><strong>Failure URL:</strong> " . CLIP_FAILURE_URL . "</li>";
    echo "<li><strong>Callback URL:</strong> " . CLIP_CALLBACK_URL . "</li>";
    echo "<li><strong>Cancel URL:</strong> " . CLIP_CANCEL_URL . "</li>";
    echo "</ul>";
    
    echo "<h3>3. Prueba de conectividad básica:</h3>";
    
    // Probar conectividad básica
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => CLIP_API_URL,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_USERAGENT => 'Mikummy-Test/1.0'
    ]);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    $curl_errno = curl_errno($ch);
    curl_close($ch);
    
    if ($curl_errno !== 0) {
        echo "<p style='color: red;'>❌ Error de conectividad: $curl_error</p>";
    } else {
        echo "<p style='color: green;'>✅ Conectividad básica exitosa (HTTP Code: $http_code)</p>";
    }
    
    echo "<h3>4. Prueba de autenticación:</h3>";
    
    // Probar autenticación con Clip
    $test_data = [
        'amount' => 100, // 1 peso en centavos
        'currency' => 'MXN',
        'description' => 'Prueba de conectividad - Mikummy',
        'order_id' => 'TEST_' . uniqid(),
        'redirect_url' => CLIP_SUCCESS_URL,
        'cancel_url' => CLIP_FAILURE_URL,
        'customer_email' => 'test@example.com',
        'payment_method_types' => ['card'],
        'capture_method' => 'automatic'
    ];
    
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => CLIP_API_URL . '/charges',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($test_data),
        CURLOPT_HTTPHEADER => [
            'Authorization: Basic ' . base64_encode(CLIP_API_KEY . ':' . CLIP_SECRET_KEY),
            'Content-Type: application/json',
            'Accept: application/json',
            'User-Agent: Mikummy-Test/1.0'
        ],
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2
    ]);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    $curl_errno = curl_errno($ch);
    curl_close($ch);
    
    if ($curl_errno !== 0) {
        echo "<p style='color: red;'>❌ Error de cURL: $curl_error</p>";
    } else {
        echo "<p style='color: green;'>✅ Petición enviada exitosamente (HTTP Code: $http_code)</p>";
        
        $clip_response = json_decode($response, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            echo "<p><strong>Respuesta de Clip:</strong></p>";
            echo "<pre style='background: #f5f5f5; padding: 10px; border-radius: 5px; max-height: 200px; overflow-y: auto;'>";
            echo htmlspecialchars(json_encode($clip_response, JSON_PRETTY_PRINT));
            echo "</pre>";
            
            if (isset($clip_response['id'])) {
                echo "<p style='color: green;'>✅ Autenticación exitosa - ID de cargo: " . $clip_response['id'] . "</p>";
            } else {
                echo "<p style='color: orange;'>⚠️ Respuesta recibida pero sin ID de cargo</p>";
            }
        } else {
            echo "<p style='color: red;'>❌ Error al decodificar respuesta JSON</p>";
            echo "<p><strong>Respuesta cruda:</strong></p>";
            echo "<pre style='background: #f5f5f5; padding: 10px; border-radius: 5px;'>";
            echo htmlspecialchars($response);
            echo "</pre>";
        }
    }
    
    echo "<h3>5. Información del sistema:</h3>";
    echo "<ul>";
    echo "<li><strong>PHP Version:</strong> " . phpversion() . "</li>";
    echo "<li><strong>cURL Version:</strong> " . curl_version()['version'] . "</li>";
    echo "<li><strong>SSL Version:</strong> " . curl_version()['ssl_version'] . "</li>";
    echo "<li><strong>Host:</strong> " . $_SERVER['HTTP_HOST'] . "</li>";
    echo "<li><strong>User Agent:</strong> " . $_SERVER['HTTP_USER_AGENT'] . "</li>";
    echo "</ul>";
    
    echo "<h3>6. Logs del sistema:</h3>";
    $log_file = __DIR__ . '/error.log';
    if (file_exists($log_file)) {
        $logs = file_get_contents($log_file);
        if (!empty($logs)) {
            // Mostrar solo las últimas 15 líneas
            $log_lines = explode("\n", $logs);
            $recent_logs = array_slice($log_lines, -15);
            echo "<pre style='background: #f5f5f5; padding: 10px; border-radius: 5px; max-height: 150px; overflow-y: auto; font-size: 12px;'>";
            echo htmlspecialchars(implode("\n", $recent_logs));
            echo "</pre>";
        } else {
            echo "<p>No hay logs recientes.</p>";
        }
    } else {
        echo "<p>Archivo de log no encontrado.</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><strong>Stack trace:</strong></p>";
    echo "<pre style='background: #f5f5f5; padding: 10px; border-radius: 5px;'>";
    echo htmlspecialchars($e->getTraceAsString());
    echo "</pre>";
}

echo "<hr>";
echo "<h3>📋 Resumen de la prueba:</h3>";
echo "<div style='background: #e7f3ff; padding: 15px; border-radius: 8px; border-left: 4px solid #2196F3;'>";
echo "<p><strong>Si todas las pruebas son exitosas:</strong></p>";
echo "<ul>";
echo "<li>✅ La configuración de Clip es correcta</li>";
echo "<li>✅ La conectividad con la API funciona</li>";
echo "<li>✅ Las credenciales son válidas</li>";
echo "<li>✅ El sistema de pagos debería funcionar correctamente</li>";
echo "</ul>";
echo "<p><strong>Si hay errores:</strong></p>";
echo "<ul>";
echo "<li>❌ Verificar las credenciales de Clip</li>";
echo "<li>❌ Comprobar la conectividad de red</li>";
echo "<li>❌ Revisar la configuración SSL</li>";
echo "<li>❌ Contactar soporte de Clip si es necesario</li>";
echo "</ul>";
echo "</div>";
?> 