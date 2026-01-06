<?php
session_start();
require_once 'config/database.php';

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$order_id = $_GET['order_id'] ?? '';
$error_message = $_GET['error'] ?? 'El pago fue cancelado o falló';

// Actualizar el estado de la orden si existe
if (!empty($order_id)) {
    try {
        $stmt = $conn->prepare("UPDATE orders SET status = 'failed' WHERE order_number = ?");
        $stmt->execute([$order_id]);
    } catch (Exception $e) {
        error_log("Error al actualizar orden: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pago Fallido - Mikummy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
    <link href="css/mobile-fix.css" rel="stylesheet">
</head>
<body>
    <!-- Header -->
    <?php include 'includes/header.php'; ?>

    <main class="container my-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="card text-center">
                    <div class="card-body py-5">
                        <div class="mb-4">
                            <i class="fas fa-times-circle text-danger" style="font-size: 4rem;"></i>
                        </div>
                        <h2 class="card-title text-danger mb-3">Pago Fallido</h2>
                        <p class="card-text fs-5 mb-4"><?php echo htmlspecialchars($error_message); ?></p>
                        
                        <?php if ($order_id): ?>
                        <p class="card-text text-muted mb-4">Orden: <?php echo htmlspecialchars($order_id); ?></p>
                        <?php endif; ?>
                        
                        <div class="alert alert-warning" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            No se ha realizado ningún cargo a tu cuenta. Puedes intentar el pago nuevamente.
                        </div>
                        
                        <div class="d-grid gap-2 d-md-block">
                            <a href="shop.php" class="btn btn-primary me-md-2">
                                <i class="fas fa-shopping-bag me-2"></i>Volver a la Tienda
                            </a>
                            <a href="index.php" class="btn btn-outline-primary">
                                <i class="fas fa-home me-2"></i>Ir al Inicio
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 