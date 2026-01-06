<?php
session_start();
require_once 'includes/db_connection.php';
require_once 'includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmación de Pago - Waggy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <link href="css/mobile-fix.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container my-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-body text-center">
                        <div class="mb-4">
                            <iconify-icon icon="mdi:check-circle" style="font-size: 64px; color: #28a745;"></iconify-icon>
                        </div>
                        <h2 class="card-title mb-4">¡Pago Exitoso!</h2>
                        <p class="card-text mb-4">
                            Tu pago ha sido procesado correctamente. Recibirás un correo electrónico con los detalles de tu compra.
                        </p>
                        <div class="d-grid gap-2">
                            <a href="shop.php" class="btn btn-primary">Continuar Comprando</a>
                            <a href="profile_user.php" class="btn btn-outline-primary">Ver Mis Pedidos</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>
</html> 