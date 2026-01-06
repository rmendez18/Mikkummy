<?php
require_once 'whatsapp_api.php';

header('Content-Type: application/json');

// Verificar autenticación
function checkAuth() {
    $headers = getallheaders();
    $token = isset($headers['Authorization']) ? str_replace('Bearer ', '', $headers['Authorization']) : null;
    
    if (!$token || $token !== WHATSAPP_API_TOKEN) {
        http_response_code(401);
        echo json_encode(['error' => 'No autorizado']);
        exit;
    }
}

// Manejar las peticiones
$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = str_replace('/dashboard/api/whatsapp', '', $path);

// Verificar autenticación para todas las rutas
checkAuth();

// Inicializar la API
$whatsapp = new WhatsAppAPI($conn);

switch ($path) {
    case '/send-message':
        if ($method !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Método no permitido']);
            exit;
        }

        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($data['phone']) || !isset($data['message'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Faltan parámetros requeridos']);
            exit;
        }

        $response = $whatsapp->sendMessage($data['phone'], $data['message']);
        echo json_encode($response);
        break;

    case '/receive-messages':
        if ($method !== 'GET') {
            http_response_code(405);
            echo json_encode(['error' => 'Método no permitido']);
            exit;
        }

        $response = $whatsapp->getReceivedMessages();
        echo json_encode($response);
        break;

    default:
        http_response_code(404);
        echo json_encode(['error' => 'Ruta no encontrada']);
        break;
} 