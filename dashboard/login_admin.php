<?php
session_start();
require_once '../config/database.php';

// Constantes para códigos de error
define('ERROR_CREDENCIALES_INVALIDAS', 1);
define('ERROR_USUARIO_NO_ENCONTRADO', 2);
define('ERROR_TABLA_NO_EXISTE', 3);
define('ERROR_CONEXION_BD', 4);
define('ERROR_CAMPOS_VACIOS', 5);
define('ERROR_ROL_NO_VALIDO', 6);

// Función para obtener mensaje de error
function obtenerMensajeError($codigo_error, $mensaje_adicional = '') {
    switch ($codigo_error) {
        case ERROR_CREDENCIALES_INVALIDAS:
            return 'Email o contraseña incorrectos. Por favor verifica tus credenciales.';
        case ERROR_USUARIO_NO_ENCONTRADO:
            return 'Usuario no encontrado en la tabla correspondiente. Por favor contacta al administrador.';
        case ERROR_TABLA_NO_EXISTE:
            return 'Error en la configuración de la base de datos. Tabla no encontrada. ' . $mensaje_adicional;
        case ERROR_CONEXION_BD:
            return 'Error de conexión con la base de datos. Por favor verifica que el servidor MySQL esté en ejecución y que las credenciales sean correctas. Detalles: ' . $mensaje_adicional;
        case ERROR_CAMPOS_VACIOS:
            return 'Por favor ingresa tu email y contraseña.';
        case ERROR_ROL_NO_VALIDO:
            return 'Rol de usuario no válido. Por favor contacta al administrador.';
        default:
            return 'Error desconocido. Por favor intenta más tarde.';
    }
}

// Función para verificar la conexión a la base de datos
function verificarConexionBD($conn) {
    try {
        // Verificar si la conexión está activa
        if (!$conn) {
            error_log("La conexión a la base de datos no está inicializada");
            return false;
        }

        // Intentar una consulta simple
        $conn->query("SELECT 1");
        return true;
    } catch (PDOException $e) {
        error_log("Error de conexión a la base de datos: " . $e->getMessage());
        return false;
    }
}

// Función para verificar si un usuario existe en su tabla correspondiente
function verificarUsuarioEnTabla($conn, $user_id, $role) {
    try {
        // Primero verificar la conexión
        if (!verificarConexionBD($conn)) {
            return ERROR_CONEXION_BD;
        }

        switch ($role) {
            case 1: // Admin
                // Verificar si el usuario existe en la tabla admin
                $stmt = $conn->prepare("SELECT id FROM admin WHERE email = (SELECT email FROM users WHERE id = ?)");
                break;
            default:
                return ERROR_ROL_NO_VALIDO;
        }
        
        $stmt->execute([$user_id]);
        return $stmt->rowCount() > 0 ? true : ERROR_USUARIO_NO_ENCONTRADO;
    } catch (PDOException $e) {
        error_log("Error al verificar usuario en tabla: " . $e->getMessage());
        return ERROR_TABLA_NO_EXISTE;
    }
}

// Función para redirigir según el rol
function redirigirPorRol($role) {
    switch ($role) {
        case 1:
            header('Location: index.php');
            break;
        case 3:
            header('Location: profile_vet.php');
            break;
        case 4:
            header('Location: profile_prov.php');
            break;
        case 5:
            header('Location: profile_vet_afi.php');
            break;
        default:
            header('Location: login_admin.php');
            break;
    }
    exit;
}

// Verificar si ya está logueado
if (isset($_SESSION['user_id']) && isset($_SESSION['user_role']) && $_SESSION['user_role'] == 1) {
    header('Location: index.php');
    exit;
}

$error_message = '';
$error_code = null;
$error_details = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error_code = ERROR_CAMPOS_VACIOS;
    } else {
        try {
            // Verificar la conexión antes de proceder
            if (!verificarConexionBD($conn)) {
                $error_code = ERROR_CONEXION_BD;
                $error_details = "No se pudo establecer la conexión con la base de datos. Verifica que el servidor MySQL esté en ejecución.";
            } else {
                // Buscar el usuario en la tabla users con rol 1 (admin)
                $stmt = $conn->prepare("SELECT id, fullname, email, password, rol FROM users WHERE email = ? AND rol = 1");
                $stmt->execute([$email]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($user && password_verify($password, $user['password'])) {
                    $user_id = $user['id'];

                    // Verificar si el usuario existe en la tabla admin
                    $verificacion = verificarUsuarioEnTabla($conn, $user_id, 1);
                    
                    if ($verificacion === true) {
                        // Iniciar sesión
                        $_SESSION['user_id'] = $user_id;
                        $_SESSION['user_role'] = 1;
                        $_SESSION['user_name'] = $user['fullname'];
                        $_SESSION['user_email'] = $user['email'];

                        // Redirigir al dashboard del admin
                        header('Location: index.php');
                        exit;
                    } else {
                        $error_code = $verificacion;
                    }
                } else {
                    $error_code = ERROR_CREDENCIALES_INVALIDAS;
                }
            }
        } catch (PDOException $e) {
            error_log("Error en login: " . $e->getMessage());
            $error_code = ERROR_CONEXION_BD;
            $error_details = $e->getMessage();
        }
    }
    
    if ($error_code !== null) {
        $error_message = obtenerMensajeError($error_code, $error_details);
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <title>Login - Waggy</title>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="format-detection" content="telephone=no">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="author" content="">
    <meta name="keywords" content="">
    <meta name="description" content="">
    <link rel="icon" type="image/jpeg" href="../images/logo.jpeg">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="../css/vendor.css">
    <link rel="stylesheet" type="text/css" href="../style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Chilanka&family=Montserrat:wght@300;400;500&display=swap" rel="stylesheet">
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
    <style>
        :root {
            --primary-color: #FF6B6B;
            --secondary-color: #4ECDC4;
            --dark-color: #2C3E50;
            --light-color: #F7F7F7;
        }
        
        body {
            font-family: 'Montserrat', sans-serif;
            background-color: var(--light-color);
            min-height: 100vh;
            margin: 0;
            padding: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .login-container {
            background-color: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            padding: 2.5rem;
            width: 100%;
            max-width: 420px;
            margin: 0 auto;
        }
        
        .login-logo {
            text-align: center;
            margin-bottom: 2.5rem;
        }
        
        .login-logo img {
            max-width: 180px;
            height: auto;
            margin-bottom: 1rem;
        }
        
        .login-title {
            text-align: center;
            color: var(--dark-color);
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 2rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-label {
            font-weight: 500;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
        }
        
        .form-control {
            border-radius: 10px;
            padding: 0.875rem 1rem;
            border: 2px solid #e0e0e0;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(255, 107, 107, 0.15);
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            border-radius: 10px;
            padding: 0.875rem 1.5rem;
            font-weight: 600;
            font-size: 1rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            background-color: #ff5252;
            border-color: #ff5252;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 107, 107, 0.3);
        }
        
        .alert {
            border-radius: 10px;
            margin-bottom: 1.5rem;
            padding: 1rem 1.25rem;
            border: none;
        }
        
        .alert-danger {
            background-color: #fff5f5;
            color: #dc3545;
            border-left: 4px solid #dc3545;
        }
        
        @media (max-width: 576px) {
            .login-container {
                padding: 2rem 1.5rem;
                margin: 0 15px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-logo">
            <img src="../images/logo.jpeg" alt="Waggy Logo">
            <h1 class="login-title">Iniciar Sesión</h1>
        </div>
        
        <?php if (isset($error_message) && !empty($error_message)): ?>
        <div class="alert alert-danger" role="alert">
            <div class="d-flex align-items-center">
                <iconify-icon icon="mdi:alert-circle" class="me-2"></iconify-icon>
                <div><?php echo htmlspecialchars($error_message); ?></div>
            </div>
        </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="email" class="form-label">Email</label>
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-end-0">
                        <iconify-icon icon="mdi:email"></iconify-icon>
                    </span>
                    <input type="email" class="form-control border-start-0" id="email" name="email" required 
                           placeholder="Ingresa tu email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label for="password" class="form-label">Contraseña</label>
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-end-0">
                        <iconify-icon icon="mdi:lock"></iconify-icon>
                    </span>
                    <input type="password" class="form-control border-start-0" id="password" name="password" required 
                           placeholder="Ingresa tu contraseña">
                </div>
            </div>
            
            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary">
                    <iconify-icon icon="mdi:login" class="me-2"></iconify-icon>
                    Iniciar Sesión
                </button>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 
