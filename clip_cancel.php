<?php
require_once 'config/database.php';
require_once 'config/clip_config.php';

// Habilitar logging
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log');
error_reporting(E_ALL);

try {
    // Obtener el ID del pago de la URL
    $paymentId = $_GET['payment_id'] ?? null;
    if (!$paymentId) {
        throw new Exception('ID de pago no proporcionado');
    }

    error_log("Cancelación de pago recibida para payment_id: " . $paymentId);

    // Obtener el pago de la base de datos
    $stmt = $conn->prepare("SELECT p.*, o.order_number FROM payments p 
                           JOIN orders o ON p.order_id = o.id 
                           WHERE p.payment_id = ?");
    $stmt->execute([$paymentId]);
    $payment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$payment) {
        throw new Exception('Pago no encontrado en la base de datos');
    }

    // Actualizar el estado del pago
    $stmt = $conn->prepare("UPDATE payments SET status = 'cancelled', updated_at = NOW() WHERE payment_id = ?");
    $stmt->execute([$paymentId]);

    // Actualizar el estado de la orden
    $stmt = $conn->prepare("UPDATE orders SET status = 'cancelled', updated_at = NOW() WHERE id = ?");
    $stmt->execute([$payment['order_id']]);

    // Redirigir al usuario a la página de la tienda con un mensaje
    header('Location: shop.php?message=payment_cancelled');
    exit;

} catch (Exception $e) {
    error_log("Error en cancelación de pago: " . $e->getMessage());
    header('Location: shop.php?error=payment_cancel_error');
    exit;
} 