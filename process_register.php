<?php
// Desactivar la visualización de errores en la salida para evitar corromper el JSON
ini_set('display_errors', 0);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log');

// Asegurar que siempre se devuelva JSON
header('Content-Type: application/json; charset=utf-8');

// Función para enviar respuesta JSON
function sendJsonResponse($success, $message, $redirect = null) {
    $response = [
        'success' => $success,
        'message' => $message
    ];
    if ($redirect) {
        $response['redirect'] = $redirect;
    }
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    // Verificar que la solicitud es POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Método no permitido');
    }

    // Incluir archivos necesarios
    require_once 'includes/db_connection.php';
    require_once 'includes/mailer.php';

    // Verificar conexión a la base de datos
    if (!isset($conn) || !($conn instanceof PDO)) {
        throw new Exception("No hay conexión a la base de datos");
    }

    // Log de los datos recibidos
    error_log("Datos POST recibidos: " . print_r($_POST, true));

    // Obtener y validar los datos del formulario
    $fullname = isset($_POST['fullname']) ? trim($_POST['fullname']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

    // Log de los datos procesados
    error_log("Datos procesados - fullname: $fullname, email: $email");

    // Validar que todos los campos estén presentes
    if (empty($fullname) || empty($email) || empty($password) || empty($confirm_password)) {
        throw new Exception('Todos los campos son obligatorios');
    }

    // Validar el formato del email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('El formato del email no es válido');
    }

    // Validar que las contraseñas coincidan
    if ($password !== $confirm_password) {
        throw new Exception('Las contraseñas no coinciden');
    }

    // Validar la longitud de la contraseña
    if (strlen($password) < 8) {
        throw new Exception('La contraseña debe tener al menos 8 caracteres');
    }

    // Verificar si el email ya está registrado
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    if (!$stmt) {
        error_log("Error al preparar la consulta de verificación de email: " . print_r($conn->errorInfo(), true));
        throw new Exception('Error al verificar el email');
    }
    
    $stmt->execute([$email]);
    if ($stmt->rowCount() > 0) {
        throw new Exception('Este email ya está registrado');
    }

    // Generar token de verificación
    $verification_token = bin2hex(random_bytes(32));
    $token_expiry = date('Y-m-d H:i:s', strtotime('+24 hours'));

    // Hash de la contraseña
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    // Insertar el nuevo usuario
    $stmt = $conn->prepare("
        INSERT INTO users (fullname, email, password, rol, email_verified, verification_token, token_expiry) 
        VALUES (?, ?, ?, 2, 0, ?, ?)
    ");

    if (!$stmt) {
        error_log("Error al preparar la consulta de inserción: " . print_r($conn->errorInfo(), true));
        throw new Exception('Error al preparar la consulta de registro');
    }

    $result = $stmt->execute([$fullname, $email, $password_hash, $verification_token, $token_expiry]);
    
    if (!$result) {
        error_log("Error al ejecutar la inserción: " . print_r($stmt->errorInfo(), true));
        throw new Exception('Error al registrar el usuario');
    }

    if ($stmt->rowCount() > 0) {
        // Enviar email de verificación
        // Usar un redireccionador inteligente que intente abrir la app móvil y haga fallback a la web
        $origin = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/');
        if ($base === '.') { $base = ''; }
        $verify_redirect_url = $origin . $host . $base . '/verify_redirect.php?token=' . $verification_token;
        $verification_link = $verify_redirect_url;
        
        // Log para depuración
        error_log("Intentando enviar correo de verificación a: " . $email);
        error_log("Link de verificación: " . $verification_link);
        
        $email_sent = sendVerificationEmail($email, $fullname, $verification_link);
        
        if ($email_sent) {
            error_log("Correo de verificación enviado exitosamente");
            echo json_encode([
                'success' => true,
                'message' => 'Registro exitoso. Por favor, verifica tu email para activar tu cuenta.'
            ], JSON_UNESCAPED_UNICODE);
        } else {
            error_log("Error al enviar el correo de verificación");
            // Aún así, el registro fue exitoso
            echo json_encode([
                'success' => true,
                'message' => 'Registro exitoso. Por favor, contacta al soporte para verificar tu cuenta.',
                'warning' => 'No se pudo enviar el correo de verificación'
            ], JSON_UNESCAPED_UNICODE);
        }
    } else {
        error_log("No se insertó ningún registro: " . print_r($stmt->errorInfo(), true));
        throw new Exception('Error al registrar el usuario');
    }

} catch (PDOException $e) {
    error_log("Error PDO en process_register.php: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    echo json_encode([
        'success' => false,
        'message' => 'Error en el registro. Por favor, intente más tarde.'
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    error_log("Error en process_register.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?> 