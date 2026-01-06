<?php
require_once 'includes/db_connection.php';

// Activar el registro de errores
ini_set('display_errors', 1);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log');

try {
    // Verificar que se proporcionó un token
    if (!isset($_GET['token'])) {
        throw new Exception('Token no proporcionado');
    }

    $token = $_GET['token'];
    error_log("Verificando token: " . $token);

    // Buscar el usuario con el token proporcionado
    $stmt = $conn->prepare("
        SELECT id, email, fullname, rol, email_verified, token_expiry 
        FROM users 
        WHERE verification_token = ?
    ");
    
    if (!$stmt) {
        error_log("Error al preparar la consulta de verificación: " . print_r($conn->errorInfo(), true));
        throw new Exception('Error al verificar el token');
    }

    $stmt->execute([$token]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        error_log("Token no encontrado");
        throw new Exception('Token inválido');
    }

    // Si ya está verificado, redirigir al login con éxito
    if ($user['email_verified'] == 1) {
        header('Location: login.php?verified=1');
        exit;
    }

    // Verificar si el token ha expirado
    if (strtotime($user['token_expiry']) < time()) {
        error_log("Token expirado para el usuario: " . $user['email']);
        throw new Exception('El enlace de verificación ha expirado');
    }

    // Actualizar el estado de verificación del usuario
    $updateStmt = $conn->prepare("
        UPDATE users 
        SET email_verified = 1, 
            verification_token = NULL, 
            token_expiry = NULL,
            rol = 2
        WHERE id = ?
    ");

    if (!$updateStmt) {
        error_log("Error al preparar la actualización: " . print_r($conn->errorInfo(), true));
        throw new Exception('Error al actualizar el estado de verificación');
    }

    $result = $updateStmt->execute([$user['id']]);

    if (!$result) {
        error_log("Error al ejecutar la actualización: " . print_r($updateStmt->errorInfo(), true));
        throw new Exception('Error al actualizar el estado de verificación');
    }

    // Redirigir al usuario a la página de inicio de sesión con un mensaje de éxito
    header('Location: login.php?verified=1');
    exit;

} catch (Exception $e) {
    error_log("Error en verify.php: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    header('Location: login.php?error=' . urlencode($e->getMessage()));
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <title>Verificación de Cuenta - Mikummy</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="style.css">
    <link rel="icon" type="image/jpeg" href="images/logo.jpeg">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-5 text-center">
                        <img src="images/logo.jpeg" alt="Mikummy Logo" class="mb-4" style="max-width: 200px;">
                        <h2 class="mb-4"><?php echo $response['success'] ? '¡Verificación Exitosa!' : 'Error de Verificación'; ?></h2>
                        <p class="mb-4"><?php echo $response['message']; ?></p>
                        <?php if ($response['success']): ?>
                            <a href="login.php" class="btn btn-primary btn-lg">Ir a Iniciar Sesión</a>
                        <?php else: ?>
                            <a href="register.php" class="btn btn-primary btn-lg">Volver al Registro</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html> 