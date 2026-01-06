<?php
session_start();
require_once '../config/database.php';

// Definir constantes para códigos de error
define('ERROR_CREDENCIALES_INVALIDAS', 1);
define('ERROR_USUARIO_NO_ENCONTRADO', 2);
define('ERROR_TABLA_NO_EXISTE', 3);
define('ERROR_CONEXION_BD', 4);
define('ERROR_CAMPOS_VACIOS', 5);
define('ERROR_ROL_NO_VALIDO', 6);

// Función para obtener mensajes de error
function obtenerMensajeError($codigo) {
    switch ($codigo) {
        case ERROR_CREDENCIALES_INVALIDAS:
            return "Credenciales inválidas. Por favor, verifica tu email y contraseña.";
        case ERROR_USUARIO_NO_ENCONTRADO:
            return "Usuario no encontrado.";
        case ERROR_TABLA_NO_EXISTE:
            return "Error en la base de datos: tabla no encontrada.";
        case ERROR_CONEXION_BD:
            return "Error de conexión a la base de datos.";
        case ERROR_CAMPOS_VACIOS:
            return "Por favor, completa todos los campos.";
        case ERROR_ROL_NO_VALIDO:
            return "No tienes permisos para acceder a esta sección.";
        default:
            return "Error desconocido.";
    }
}

// Función para verificar la conexión a la base de datos
function verificarConexionBD() {
    global $conn;
    try {
        $conn->query("SELECT 1");
        return true;
    } catch (PDOException $e) {
        error_log("Error de conexión a la base de datos: " . $e->getMessage());
        return false;
    }
}

// Función para verificar si el usuario existe en la tabla correspondiente
function verificarUsuarioEnTabla($user_id, $rol) {
    global $conn;
    try {
        switch ($rol) {
            case 5: // Veterinario Afiliado
                $stmt = $conn->prepare("SELECT id FROM veterinario_afiliado WHERE user_id = ?");
                break;
            default:
                return false;
        }
        $stmt->execute([$user_id]);
        return $stmt->fetch() !== false;
    } catch (PDOException $e) {
        error_log("Error al verificar usuario en tabla: " . $e->getMessage());
        return false;
    }
}

// Verificar si el usuario ya está logueado
if (isset($_SESSION['user_id']) && isset($_SESSION['user_role']) && $_SESSION['user_role'] == 5) {
    header('Location: profile_vet_afi.php');
    exit;
}

$error = null;

// Procesar el formulario de login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST['email']) || empty($_POST['password'])) {
        $error = obtenerMensajeError(ERROR_CAMPOS_VACIOS);
    } else {
        try {
            // Verificar conexión
            if (!verificarConexionBD()) {
                throw new PDOException("No se pudo establecer conexión con la base de datos");
            }

            // Buscar usuario en la tabla users
            $stmt = $conn->prepare("SELECT id, fullname, password, rol FROM users WHERE email = ? AND rol = 5");
            $stmt->execute([$_POST['email']]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($_POST['password'], $user['password'])) {
                // Verificar que exista en la tabla veterinario_afiliado
                if (verificarUsuarioEnTabla($user['id'], 5)) {
                    // Iniciar sesión
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['fullname'];
                    $_SESSION['user_role'] = 5;
                    $_SESSION['user_email'] = $_POST['email'];
                    
                    // Registrar el inicio de sesión
                    $stmt = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                    $stmt->execute([$user['id']]);
                    
                    // Redirigir al perfil
                    header('Location: profile_vet_afi.php');
                    exit;
                } else {
                    $error = obtenerMensajeError(ERROR_ROL_NO_VALIDO);
                }
            } else {
                $error = obtenerMensajeError(ERROR_CREDENCIALES_INVALIDAS);
            }
        } catch (PDOException $e) {
            error_log("Error en login: " . $e->getMessage());
            $error = "Error de conexión: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <title>Login Veterinario Afiliado - Waggy</title>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .login-container {
            max-width: 400px;
            width: 100%;
            padding: 2rem;
        }
        
        .login-card {
            background-color: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            padding: 2rem;
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .login-logo {
            width: 100px;
            height: 100px;
            margin-bottom: 1rem;
        }
        
        .login-title {
            color: var(--dark-color);
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        .login-subtitle {
            color: #666;
            font-size: 1rem;
        }
        
        .form-control {
            border-radius: 10px;
            padding: 0.875rem 1rem;
            border: 1px solid #ddd;
            margin-bottom: 1rem;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(255, 107, 107, 0.25);
        }
        
        .btn-login {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            border-radius: 10px;
            padding: 0.875rem 1.5rem;
            font-weight: 600;
            font-size: 1rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
            width: 100%;
        }
        
        .btn-login:hover {
            background-color: #ff5252;
            border-color: #ff5252;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 107, 107, 0.3);
        }
        
        .alert {
            border-radius: 10px;
            margin-bottom: 1rem;
        }
        
        .back-link {
            text-align: center;
            margin-top: 1rem;
        }
        
        .back-link a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
        }
        
        .back-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <img src="../images/logo.jpeg" alt="Waggy Logo" class="login-logo">
                <h1 class="login-title">Veterinario Afiliado</h1>
                <p class="login-subtitle">Inicia sesión para acceder a tu cuenta</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="mb-3">
                    <input type="email" class="form-control" name="email" placeholder="Email" required>
                </div>
                
                <div class="mb-3">
                    <input type="password" class="form-control" name="password" placeholder="Contraseña" required>
                </div>
                
                <button type="submit" class="btn btn-primary btn-login">
                    Iniciar Sesión
                </button>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 