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
            return 'Usuario o contraseña incorrectos. Por favor verifica tus credenciales.';
        case ERROR_USUARIO_NO_ENCONTRADO:
            return 'Usuario no encontrado en la tabla correspondiente. Por favor contacta al administrador.';
        case ERROR_TABLA_NO_EXISTE:
            return 'Error en la configuración de la base de datos. Tabla no encontrada. ' . $mensaje_adicional;
        case ERROR_CONEXION_BD:
            return 'Error de conexión con la base de datos. Por favor verifica que el servidor MySQL esté en ejecución y que las credenciales sean correctas.';
        case ERROR_CAMPOS_VACIOS:
            return 'Por favor ingresa tu usuario y contraseña.';
        case ERROR_ROL_NO_VALIDO:
            return 'Rol de usuario no válido. Por favor contacta al administrador.';
        default:
            return 'Error desconocido. Por favor intenta más tarde.';
    }
}

// Función para verificar la conexión a la base de datos
function verificarConexionBD($conn) {
    try {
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
            case 3: // Veterinario
                // Verificar si el usuario existe en la tabla veterinarians
                $stmt = $conn->prepare("SELECT id FROM veterinarians WHERE id = ?");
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

// Verificar si ya está logueado como veterinario
if (isset($_SESSION['veterinarios_id']) && isset($_SESSION['veterinarios_role']) && $_SESSION['veterinarios_role'] == 3) {
    header('Location: profile_vet.php');
    exit;
}

$error_message = '';
$error_code = null;

// Función para iniciar sesión de veterinario
function iniciarSesionVeterinario($conn, $username, $password) {
    try {
        // Verificar si el veterinario existe en la tabla veterinarians
        $stmt = $conn->prepare("
            SELECT id, name, specialty, password, status 
            FROM veterinarians 
            WHERE name = ?
        ");
        $stmt->execute([$username]);
        $veterinario = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$veterinario) {
            return [
                'success' => false,
                'message' => 'No existe una cuenta de veterinario con este usuario.'
            ];
        }
        
        // Verificar la contraseña (comparación directa ya que no está hasheada)
        if ($password !== $veterinario['password']) {
            return [
                'success' => false,
                'message' => 'La contraseña es incorrecta.'
            ];
        }
        
        // Actualizar último inicio de sesión (si existe el campo)
        try {
            $stmt = $conn->prepare("UPDATE veterinarians SET updated_at = NOW() WHERE id = ?");
            $stmt->execute([$veterinario['id']]);
        } catch (PDOException $e) {
            // Si no existe el campo last_login, no es crítico
            error_log("No se pudo actualizar last_login: " . $e->getMessage());
        }
        
        return [
            'success' => true,
            'veterinarios' => [
                'id' => $veterinario['id'],
                'name' => $veterinario['name'],
                'specialty' => $veterinario['specialty'],
                'status' => $veterinario['status']
            ]
        ];
        
    } catch (PDOException $e) {
        error_log("Error en login de veterinario: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'Error al iniciar sesión. Por favor intenta nuevamente.'
        ];
    }
}

// Procesar el formulario de login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error_message = "Por favor ingresa tu usuario y contraseña.";
    } else {
        $resultado = iniciarSesionVeterinario($conn, $username, $password);
        
        if ($resultado['success']) {
            // Iniciar sesión
            $_SESSION['veterinarios_id'] = $resultado['veterinarios']['id'];
            $_SESSION['veterinarios_role'] = 3;
            $_SESSION['veterinarios_name'] = $resultado['veterinarios']['name'];
            $_SESSION['veterinarios_specialty'] = $resultado['veterinarios']['specialty'];
            $_SESSION['veterinarios_status'] = $resultado['veterinarios']['status'];
            
            // Redirigir al perfil
            header('Location: profile_vet.php');
            exit;
        } else {
            $error_message = $resultado['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <title>Login Veterinario - Mikummy</title>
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

        /* Estilos para mensajes de error */
        .error-message {
            color: #dc3545;
            font-size: 0.875rem;
            margin-top: 0.25rem;
        }

        /* Estilos para el botón de mostrar/ocultar contraseña */
        .password-toggle {
            cursor: pointer;
            padding: 0.5rem;
            background: transparent;
            border: none;
            color: var(--dark-color);
        }

        .password-toggle:hover {
            color: var(--primary-color);
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-logo">
            <img src="../images/logo.jpeg" alt="Waggy Logo">
            <h1 class="login-title">Iniciar Sesión - Veterinario</h1>
        </div>
        
        <?php if (isset($error_message) && !empty($error_message)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <div class="d-flex align-items-center">
                <iconify-icon icon="mdi:alert-circle" class="me-2"></iconify-icon>
                <div><?php echo htmlspecialchars($error_message); ?></div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>

        <form method="POST" action="" id="loginForm" novalidate>
            <div class="form-group">
                <label for="username" class="form-label">Usuario</label>
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-end-0">
                        <iconify-icon icon="mdi:account"></iconify-icon>
                    </span>
                    <input type="text" class="form-control border-start-0" id="username" name="username" required 
                           placeholder="Ingresa tu usuario" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                </div>
                <div class="error-message" id="usernameError"></div>
            </div>
            
            <div class="form-group">
                <label for="password" class="form-label">Contraseña</label>
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-end-0">
                        <iconify-icon icon="mdi:lock"></iconify-icon>
                    </span>
                    <input type="password" class="form-control border-start-0" id="password" name="password" required 
                           placeholder="Ingresa tu contraseña" minlength="6">
                    <button type="button" class="password-toggle" onclick="togglePassword()">
                        <iconify-icon icon="mdi:eye"></iconify-icon>
                    </button>
                </div>
                <div class="error-message" id="passwordError"></div>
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
    <script>
        // Función para mostrar/ocultar contraseña
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const icon = document.querySelector('.password-toggle iconify-icon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.setAttribute('icon', 'mdi:eye-off');
            } else {
                passwordInput.type = 'password';
                icon.setAttribute('icon', 'mdi:eye');
            }
        }

        // Validación del formulario
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            let isValid = true;
            const username = document.getElementById('username');
            const password = document.getElementById('password');
            const usernameError = document.getElementById('usernameError');
            const passwordError = document.getElementById('passwordError');

            // Limpiar mensajes de error anteriores
            usernameError.textContent = '';
            passwordError.textContent = '';

            // Validar usuario
            if (!username.value) {
                usernameError.textContent = 'El usuario es requerido';
                isValid = false;
            } else if (username.value.length < 3) {
                usernameError.textContent = 'El usuario debe tener al menos 3 caracteres';
                isValid = false;
            }

            // Validar contraseña
            if (!password.value) {
                passwordError.textContent = 'La contraseña es requerida';
                isValid = false;
            } else if (password.value.length < 6) {
                passwordError.textContent = 'La contraseña debe tener al menos 6 caracteres';
                isValid = false;
            }

            if (!isValid) {
                e.preventDefault();
            }
        });
    </script>
</body>
</html> 