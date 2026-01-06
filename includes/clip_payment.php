<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/clip_config.php';
require_once 'check_session.php';

// Configuración de errores según entorno
ini_set('display_errors', CLIP_MODE === 'test' ? 1 : 0);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../error.log');

class ClipPayment {
    private $apiUrl;
    private $merchantId;
    private $apiKey;
    private $secretKey;
    private $accessToken;

    public function __construct() {
        // Verificar que las constantes estén definidas
        if (!defined('CLIP_API_URL') || !defined('CLIP_MERCHANT_ID') || 
            !defined('CLIP_API_KEY') || !defined('CLIP_SECRET_KEY')) {
            throw new Exception("Configuración de Clip incompleta");
        }

        $this->apiUrl = defined('CLIP_API_URL_FINAL') ? CLIP_API_URL_FINAL : CLIP_API_URL;
        $this->merchantId = CLIP_MERCHANT_ID;
        $this->apiKey = CLIP_API_KEY;
        $this->secretKey = CLIP_SECRET_KEY;

        // Obtener el token de acceso
        $this->setAccessToken();
    }

    private function setAccessToken() {
        try {
            error_log("Iniciando obtención de token de acceso");
            
            $ch = curl_init($this->apiUrl . '/oauth/token');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, CLIP_MODE === 'production');
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, CLIP_MODE === 'production' ? 2 : 0);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/x-www-form-urlencoded',
                'Accept: application/json'
            ]);

            $postData = http_build_query([
                'grant_type' => 'client_credentials',
                'client_id' => $this->apiKey,
                'client_secret' => $this->secretKey
            ]);

            curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
            error_log("Datos de autenticación enviados: " . $postData);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            
            if (curl_errno($ch)) {
                throw new Exception("Error en la petición cURL: " . curl_error($ch));
            }
            
            curl_close($ch);

            error_log("Respuesta de autenticación (código $httpCode): " . $response);

            if ($httpCode !== 200) {
                throw new Exception("Error al obtener token de acceso. Código: " . $httpCode);
            }

            $data = json_decode($response, true);
            if (!isset($data['access_token'])) {
                throw new Exception("Token de acceso no encontrado en la respuesta");
            }

            $this->accessToken = $data['access_token'];
            error_log("Token de acceso obtenido correctamente");

        } catch (Exception $e) {
            error_log("Error al obtener token de acceso: " . $e->getMessage());
            throw $e;
        }
    }

    public function createPayment($data) {
        try {
            if (!isset($data['amount']) || !isset($data['currency'])) {
                throw new Exception("Datos de pago incompletos");
            }

            error_log("Iniciando creación de pago con Clip");
            error_log("Datos de pago: " . json_encode($data));

            $ch = curl_init($this->apiUrl . '/payments');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, CLIP_MODE === 'production');
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, CLIP_MODE === 'production' ? 2 : 0);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Accept: application/json',
                'Authorization: Bearer ' . $this->accessToken,
                'X-Merchant-Id: ' . $this->merchantId
            ]);

            // Asegurar que el monto esté en centavos
            if (isset($data['amount'])) {
                $data['amount'] = intval($data['amount'] * 100);
            }

            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            
            if (curl_errno($ch)) {
                throw new Exception("Error en la petición cURL: " . curl_error($ch));
            }
            
            curl_close($ch);

            error_log("Respuesta de Clip (código $httpCode): " . $response);

            if ($httpCode !== 200 && $httpCode !== 201) {
                throw new Exception("Error al crear el pago. Código: " . $httpCode);
            }

            $result = json_decode($response, true);
            
            // Buscar la URL de pago en diferentes campos posibles
            $payment_url = null;
            if (isset($result['payment_url'])) {
                $payment_url = $result['payment_url'];
            } elseif (isset($result['checkout_url'])) {
                $payment_url = $result['checkout_url'];
            } elseif (isset($result['url'])) {
                $payment_url = $result['url'];
            } elseif (isset($result['redirect_url'])) {
                $payment_url = $result['redirect_url'];
            }

            if (!$payment_url) {
                error_log("Respuesta de Clip sin URL conocida: " . print_r($result, true));
                throw new Exception("URL de pago no encontrada en la respuesta");
            }

            return [
                'success' => true,
                'data' => [
                    'payment_id' => $result['id'],
                    'payment_url' => $payment_url
                ]
            ];

        } catch (Exception $e) {
            error_log("Error al crear pago con Clip: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    public function verifyPayment($paymentId) {
        try {
            if (empty($paymentId)) {
                throw new Exception("ID de pago no proporcionado");
            }

            $ch = curl_init($this->apiUrl . '/payments/' . $paymentId);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, CLIP_MODE === 'production');
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, CLIP_MODE === 'production' ? 2 : 0);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Accept: application/json',
                'Authorization: Bearer ' . $this->accessToken,
                'X-Merchant-Id: ' . $this->merchantId
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            
            if (curl_errno($ch)) {
                throw new Exception("Error en la petición cURL: " . curl_error($ch));
            }
            
            curl_close($ch);

            if ($httpCode !== 200) {
                throw new Exception("Error al verificar el pago. Código: " . $httpCode);
            }

            $result = json_decode($response, true);
            return [
                'success' => true,
                'data' => $result
            ];

        } catch (Exception $e) {
            error_log("Error al verificar pago con Clip: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
} 
