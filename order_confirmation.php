<?php
session_start();
require_once 'config/database.php';

// Verificar si hay una orden en la sesión
if (!isset($_SESSION['last_order_id'])) {
    header('Location: index.php');
    exit;
}

// Obtener detalles de la orden
try {
    $stmt = $conn->prepare("
        SELECT o.*, u.name as user_name, u.email 
        FROM orders o 
        JOIN users u ON o.user_id = u.id 
        WHERE o.id = ?
    ");
    $stmt->execute([$_SESSION['last_order_id']]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    // Obtener items de la orden
    $stmt = $conn->prepare("SELECT * FROM order_items WHERE order_id = ?");
    $stmt->execute([$_SESSION['last_order_id']]);
    $order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    error_log("Error al obtener detalles de la orden: " . $e->getMessage());
    header('Location: error.php?message=Error al cargar los detalles de la orden');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmación de Orden - Waggy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
    <link href="css/mobile-fix.css" rel="stylesheet">
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container my-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-body">
                        <div class="text-center mb-4">
                            <iconify-icon icon="mdi:check-circle" style="font-size: 64px; color: #28a745;"></iconify-icon>
                            <h2 class="mt-3">¡Gracias por tu compra!</h2>
                            <p class="text-muted">Tu orden ha sido procesada exitosamente</p>
                        </div>

                        <div class="order-details">
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <h5>Número de Orden</h5>
                                    <p><?php echo htmlspecialchars($order['order_number']); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <h5>Fecha de Compra</h5>
                                    <p><?php echo date('d/m/Y', strtotime($order['created_at'])); ?></p>
                                </div>
                            </div>

                            <div class="shipping-info mb-4">
                                <h5>Información de Envío</h5>
                                <p>
                                    Dirección: <?php echo htmlspecialchars($order['shipping_address']); ?><br>
                                    Ciudad: <?php echo htmlspecialchars($order['shipping_city']); ?><br>
                                    Código Postal: <?php echo htmlspecialchars($order['shipping_postal_code']); ?>
                                </p>
                                <p>
                                    <strong>Estado del Envío:</strong> <?php echo ucfirst($order['shipping_status']); ?><br>
                                    <strong>Entrega Estimada:</strong> <?php echo date('d/m/Y', strtotime($order['estimated_delivery'])); ?>
                                </p>
                            </div>

                            <div class="order-items mb-4">
                                <h5>Productos</h5>
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Producto</th>
                                                <th>Cantidad</th>
                                                <th>Precio</th>
                                                <th>Total</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($order_items as $item): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                                                <td><?php echo $item['quantity']; ?></td>
                                                <td>$<?php echo number_format($item['price'], 2); ?></td>
                                                <td>$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                        <tfoot>
                                            <tr>
                                                <td colspan="3" class="text-end"><strong>Total:</strong></td>
                                                <td><strong>$<?php echo number_format($order['total_amount'], 2); ?></strong></td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>

                            <div class="text-center">
                                <a href="index.php" class="btn btn-primary">Continuar Comprando</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 