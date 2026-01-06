<?php
require_once 'includes/clip_payment.php';
require_once 'config/database.php';
require_once 'check_session.php';

try {
    // Verificar que la solicitud sea POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Método no permitido');
    }

    // Obtener los datos del callback
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['payment_id']) || !isset($data['status'])) {
        throw new Exception('Datos de pago incompletos');
    }

    // Inicializar Clip Payment
    $clip = new ClipPayment();

    // Verificar el estado del pago
    $payment = $clip->verifyPayment($data['payment_id']);

    // Actualizar el estado del pago en la base de datos
    $stmt = $conn->prepare("
        UPDATE payments 
        SET status = ?, 
            updated_at = NOW(),
            payment_data = ?
        WHERE payment_id = ?
    ");
    
    $stmt->execute([
        $payment['status'],
        json_encode($payment),
        $data['payment_id']
    ]);

    // Si el pago fue exitoso, actualizar el estado de la orden
    if ($payment['status'] === 'completed') {
        $stmt = $conn->prepare("
            UPDATE orders 
            SET status = 'completed',
                updated_at = NOW()
            WHERE id = (
                SELECT order_id 
                FROM payments 
                WHERE payment_id = ?
            )
        ");
        
        $stmt->execute([$data['payment_id']]);

        // Limpiar el carrito
        unset($_SESSION['cart']);
    }

    // Responder a Clip
    http_response_code(200);
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    error_log("Error en payment_callback.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} 