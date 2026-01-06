<?php
require_once 'config/database.php';

// Configurar logging
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/webhook.log');

// Obtener el payload del webhook
$payload = file_get_contents('php://input');
$headers = getallheaders();

error_log("Webhook recibido: " . $payload);
error_log("Headers: " . print_r($headers, true));

try {
    // Verificar que sea una petición POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['error' => 'Método no permitido']);
        exit;
    }

    // Obtener los datos del webhook
    $webhook_data = json_decode($payload, true);
    
    if (!$webhook_data) {
        error_log("Error: No se pudo decodificar el webhook");
        http_response_code(400);
        exit;
    }

    // Verificar que sea un webhook de Clip
    if (!isset($webhook_data['type']) || !isset($webhook_data['data'])) {
        error_log("Error: Webhook inválido - falta type o data");
        http_response_code(400);
        exit;
    }

    $event_type = $webhook_data['type'];
    $charge_data = $webhook_data['data'];

    error_log("Evento recibido: " . $event_type);
    error_log("Datos del cargo: " . print_r($charge_data, true));

    // Procesar según el tipo de evento
    switch ($event_type) {
        case 'charge.succeeded':
            // Pago exitoso
            $charge_id = $charge_data['id'];
            $order_id = $charge_data['order_id'] ?? '';
            
            if ($order_id) {
                // Actualizar el estado de la orden
                $stmt = $conn->prepare("UPDATE orders SET status = 'paid' WHERE payment_id = ?");
                $stmt->execute([$charge_id]);
                
                // Limpiar el carrito del usuario
                $stmt = $conn->prepare("SELECT user_id FROM orders WHERE payment_id = ?");
                $stmt->execute([$charge_id]);
                $order = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($order) {
                    $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
                    $stmt->execute([$order['user_id']]);
                }
                
                error_log("Orden $order_id marcada como pagada");
            }
            break;

        case 'charge.failed':
            // Pago fallido
            $charge_id = $charge_data['id'];
            
            $stmt = $conn->prepare("UPDATE orders SET status = 'failed' WHERE payment_id = ?");
            $stmt->execute([$charge_id]);
            
            error_log("Cargo $charge_id marcado como fallido");
            break;

        case 'charge.cancelled':
            // Pago cancelado
            $charge_id = $charge_data['id'];
            
            $stmt = $conn->prepare("UPDATE orders SET status = 'cancelled' WHERE payment_id = ?");
            $stmt->execute([$charge_id]);
            
            error_log("Cargo $charge_id marcado como cancelado");
            break;

        default:
            error_log("Evento no manejado: " . $event_type);
            break;
    }

    // Responder con éxito
    http_response_code(200);
    echo json_encode(['status' => 'success']);

} catch (Exception $e) {
    error_log("Error en webhook: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    
    http_response_code(500);
    echo json_encode([
        'error' => 'Error interno del servidor',
        'message' => $e->getMessage()
    ]);
}
?> 