<?php
require_once '../config/database.php';
require_once 'whatsapp_config.php';

class WhatsAppAPI {
    private $conn;
    private $apiToken;
    private $phoneNumberId;
    private $apiUrl;

    public function __construct($conn) {
        $this->conn = $conn;
        $this->apiToken = WHATSAPP_API_TOKEN;
        $this->phoneNumberId = WHATSAPP_PHONE_NUMBER_ID;
        $this->apiUrl = WHATSAPP_API_URL;
    }

    /**
     * Envía un mensaje de WhatsApp
     */
    public function sendMessage($phoneNumber, $message) {
        try {
            // Limpiar el número de teléfono
            $phoneNumber = $this->cleanPhoneNumber($phoneNumber);
            
            // Preparar el payload
            $payload = [
                'messaging_product' => 'whatsapp',
                'to' => $phoneNumber,
                'type' => 'text',
                'text' => ['body' => $message]
            ];

            // Realizar la petición a la API
            $response = $this->makeRequest('POST', '/messages', $payload);
            
            // Registrar el log
            $this->logMessage('sent', $phoneNumber, $message, $response);
            
            return [
                'success' => true,
                'message' => 'Mensaje enviado correctamente',
                'data' => $response
            ];
        } catch (Exception $e) {
            $this->logMessage('error', $phoneNumber, $message, $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error al enviar el mensaje: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Obtiene los mensajes recibidos
     */
    public function getReceivedMessages() {
        try {
            $response = $this->makeRequest('GET', '/messages');
            
            // Registrar el log
            $this->logMessage('received', null, 'Consulta de mensajes', $response);
            
            return [
                'success' => true,
                'data' => $response
            ];
        } catch (Exception $e) {
            $this->logMessage('error', null, 'Consulta de mensajes', $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error al obtener los mensajes: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Realiza una petición a la API de WhatsApp
     */
    private function makeRequest($method, $endpoint, $payload = null) {
        $url = $this->apiUrl . '/' . $this->phoneNumberId . $endpoint;
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $this->apiToken,
            'Content-Type: application/json'
        ]);

        if ($method === 'POST' && $payload) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode >= 400) {
            throw new Exception('Error en la petición: ' . $response);
        }

        return json_decode($response, true);
    }

    /**
     * Limpia el número de teléfono
     */
    private function cleanPhoneNumber($phoneNumber) {
        // Eliminar caracteres no numéricos
        $phoneNumber = preg_replace('/[^0-9]/', '', $phoneNumber);
        
        // Asegurar que el número comience con el código de país
        if (substr($phoneNumber, 0, 2) !== '52') {
            $phoneNumber = '52' . $phoneNumber;
        }
        
        return $phoneNumber;
    }

    /**
     * Registra los mensajes en la base de datos
     */
    private function logMessage($type, $phoneNumber, $message, $response) {
        try {
            $stmt = $this->conn->prepare("
                INSERT INTO " . WHATSAPP_LOGS_TABLE . " 
                (type, phone_number, message, response, created_at) 
                VALUES (?, ?, ?, ?, NOW())
            ");
            
            $stmt->execute([
                $type,
                $phoneNumber,
                $message,
                json_encode($response)
            ]);
        } catch (PDOException $e) {
            error_log("Error al registrar log de WhatsApp: " . $e->getMessage());
        }
    }
} 