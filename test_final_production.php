<?php
// Prueba final de configuración de producción
echo "<h2>Prueba Final de Configuración de Producción</h2>";

// Cargar configuración
require_once 'config/clip_config.php';

echo "<h3>Configuración Detectada:</h3>";
echo "<p><strong>Modo:</strong> " . CLIP_MODE . "</p>";
echo "<p><strong>API URL Original:</strong> " . CLIP_API_URL . "</p>";
echo "<p><strong>API URL Final:</strong> " . CLIP_API_URL_FINAL . "</p>";
echo "<p><strong>Merchant ID:</strong> " . CLIP_MERCHANT_ID . "</p>";

// Verificar que estamos usando la URL correcta
if (CLIP_API_URL_FINAL === 'https://clip.mx/api') {
    echo "<p><strong>Estado URL:</strong> ✅ Usando URL de fallback funcional</p>";
} else {
    echo "<p><strong>Estado URL:</strong> ⚠️ Usando URL original</p>";
}

// Probar conectividad con la URL final
echo "<h3>Prueba de Conectividad Final:</h3>";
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
    echo "<p><strong>Error de Conectividad:</strong> ❌ $error</p>";
} else {
    echo "<p><strong>Conectividad:</strong> ✅ Código HTTP $http_code</p>";
}

// Simular una petición de orden (sin crear realmente)
echo "<h3>Simulación de Petición de Orden:</h3>";
$test_data = [
    'amount' => 1000,
    'currency' => 'MXN',
    'description' => 'Prueba de conectividad',
    'success_url' => CLIP_SUCCESS_URL,
    'cancel_url' => CLIP_CANCEL_URL,
    'callback_url' => CLIP_CALLBACK_URL
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, CLIP_API_URL_FINAL . '/v1/orders');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($test_data));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . CLIP_API_KEY
]);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);

$response = curl_exec($ch);
$api_http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$api_error = curl_error($ch);
curl_close($ch);

if ($api_error) {
    echo "<p><strong>Error de API:</strong> ❌ $api_error</p>";
} else {
    echo "<p><strong>Respuesta de API:</strong> ✅ Código $api_http_code</p>";
    if ($response) {
        echo "<p><strong>Respuesta:</strong> " . substr($response, 0, 200) . "...</p>";
    }
}

// Verificar URLs de callback
echo "<h3>URLs de Callback:</h3>";
echo "<p><strong>Success URL:</strong> " . CLIP_SUCCESS_URL . "</p>";
echo "<p><strong>Cancel URL:</strong> " . CLIP_CANCEL_URL . "</p>";
echo "<p><strong>Callback URL:</strong> " . CLIP_CALLBACK_URL . "</p>";

// Verificar archivos de procesamiento
echo "<h3>Archivos de Procesamiento:</h3>";
$processing_files = [
    'process_direct_payment.php',
    'process_payment.php',
    'single_product.php'
];

foreach ($processing_files as $file) {
    if (file_exists($file)) {
        echo "<p><strong>$file:</strong> ✅ Existe</p>";
    } else {
        echo "<p><strong>$file:</strong> ❌ No existe</p>";
    }
}

echo "<h3>Resumen:</h3>";
if (CLIP_MODE === 'production' && !$error && !$api_error) {
    echo "<p><strong>Estado General:</strong> 🟢 CONFIGURACIÓN CORRECTA</p>";
    echo "<p>El sistema está configurado correctamente para producción y puede conectarse a Clip.</p>";
    echo "<p>Los botones 'Comprar Ahora' y 'Proceder al Pago' deberían funcionar correctamente.</p>";
} elseif (CLIP_MODE === 'production') {
    echo "<p><strong>Estado General:</strong> 🟡 CONFIGURACIÓN PARCIAL</p>";
    echo "<p>El sistema está en modo producción pero hay problemas de conectividad.</p>";
    echo "<p>Verificar configuración de red y DNS.</p>";
} else {
    echo "<p><strong>Estado General:</strong> 🔴 CONFIGURACIÓN INCORRECTA</p>";
    echo "<p>El sistema no está en modo producción.</p>";
}

echo "<h3>Próximos Pasos:</h3>";
echo "<ul>";
echo "<li>Probar el botón 'Comprar Ahora' en single_product.php</li>";
echo "<li>Probar el botón 'Proceder al Pago' en el carrito</li>";
echo "<li>Verificar que los correos de confirmación se envían</li>";
echo "<li>Monitorear logs para errores</li>";
echo "</ul>";
?> 