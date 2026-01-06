<?php
require_once 'config/database.php';
require_once 'config/clip_config.php';

// Activar el registro de errores
ini_set('display_errors', 1);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log');

header('Content-Type: application/json');

try {
    // Datos de prueba con una tarjeta de Clip que debería funcionar
    $test_data = [
        'amount' => 10000, // 100.00 MXN en centavos
        'currency' => 'MXN',
        'description' => 'Prueba de pago con Clip - Mikummy',
        'success_url' => CLIP_SUCCESS_URL,
        'cancel_url' => CLIP_FAILURE_URL,
        'callback_url' => CLIP_CALLBACK_URL,
        'customer' => [
            'name' => 'Juan Pérez',
            'email' => 'test@example.com',
            'phone' => '5512345678'
        ],
        'shipping_address' => [
            'line1' => 'Calle de Prueba 123',
            'city' => 'Ciudad de México',
            'state' => 'CDMX',
            'postal_code' => '01000',
            'country' => 'MX'
        ],
        'payment_method' => [
            'type' => 'card',
            'card' => [
                'number' => '4766944332216006', // Tarjeta de prueba que debería funcionar
                'exp_month' => 12,
                'exp_year' => 2025,
                'cvc' => '123'
            ]
        ],
        'metadata' => [
            'order_id' => 'TEST_' . uniqid(),
            'test_mode' => 'true'
        ]
    ];

    error_log("=== PRUEBA DE CLIP ===");
    error_log("Modo: " . CLIP_MODE);
    error_log("API URL: " . CLIP_API_URL_FINAL);
    error_log("API Key: " . substr(CLIP_API_KEY, 0, 10) . '...');
    error_log("Datos de prueba: " . print_r($test_data, true));

    // Inicializar cURL
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => CLIP_API_URL_FINAL . '/v1/charges',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($test_data),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . CLIP_API_KEY,
            'Accept: application/json'
        ],
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 3,
        CURLOPT_VERBOSE => true
    ]);

    // Ejecutar la petición
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    $curl_errno = curl_errno($ch);
    
    error_log("=== RESULTADO DE LA PRUEBA ===");
    error_log("cURL Error Number: " . $curl_errno);
    error_log("cURL Error: " . $curl_error);
    error_log("HTTP Code: " . $http_code);
    error_log("Response: " . $response);
    
    curl_close($ch);

    // Procesar la respuesta
    if ($curl_errno !== 0) {
        throw new Exception("Error de cURL #$curl_errno: $curl_error");
    }

    if ($response === false) {
        throw new Exception('No se recibió respuesta del servicio de pago');
    }

    $clip_response = json_decode($response, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Error al decodificar JSON: ' . json_last_error_msg());
    }

    if ($http_code !== 200 && $http_code !== 201) {
        $error_message = 'Error del servicio de pago';
        if (isset($clip_response['error']['message'])) {
            $error_message = $clip_response['error']['message'];
        } elseif (isset($clip_response['message'])) {
            $error_message = $clip_response['message'];
        }
        throw new Exception($error_message);
    }

    // Respuesta exitosa
    echo json_encode([
        'success' => true,
        'message' => 'Prueba exitosa con Clip',
        'data' => $clip_response,
        'test_info' => [
            'mode' => CLIP_MODE,
            'api_url' => CLIP_API_URL_FINAL,
            'http_code' => $http_code
        ]
    ]);

} catch (Exception $e) {
    error_log("Error en prueba de Clip: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'test_info' => [
            'mode' => CLIP_MODE,
            'api_url' => CLIP_API_URL_FINAL,
            'error' => $e->getMessage()
        ]
    ]);
}
?> 