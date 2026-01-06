<?php
require_once 'config/database.php';
require_once 'config/clip_config.php';
require_once 'includes/clip_payment.php';

// Habilitar logging
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log');
error_reporting(E_ALL);

try {
    // Obtener los datos del callback
    $input = file_get_contents('php://input');
    error_log("Callback recibido de Clip: " . $input);

    if (empty($input)) {
        throw new Exception('No se recibieron datos del callback');
    }

    $data = json_decode($input, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Error al decodificar JSON: ' . json_last_error_msg());
    }

    // Verificar que tenemos los datos necesarios
    if (!isset($data['payment_id']) || !isset($data['status'])) {
        throw new Exception('Datos incompletos en el callback');
    }

    // Obtener el pago de la base de datos
    $stmt = $conn->prepare("SELECT p.*, o.order_number FROM payments p 
                           JOIN orders o ON p.order_id = o.id 
                           WHERE p.payment_id = ?");
    $stmt->execute([$data['payment_id']]);
    $payment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$payment) {
        throw new Exception('Pago no encontrado en la base de datos');
    }

    // Actualizar el estado del pago
    $stmt = $conn->prepare("UPDATE payments SET status = ?, updated_at = NOW() WHERE payment_id = ?");
    $stmt->execute([$data['status'], $data['payment_id']]);

    // Actualizar el estado de la orden
    $orderStatus = ($data['status'] === 'completed') ? 'paid' : 'failed';
    $stmt = $conn->prepare("UPDATE orders SET status = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$orderStatus, $payment['order_id']]);

    // Si el pago fue exitoso, limpiar el carrito
    if ($data['status'] === 'completed') {
        if (isset($_SESSION['cart'])) {
            unset($_SESSION['cart']);
        }
    }

    // Responder a Clip
    header('Content-Type: application/json');
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    error_log("Error en callback de Clip: " . $e->getMessage());
    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} 