<?php
// Iniciar sesión si no está activa
if (session_status() === PHP_SESSION_NONE) {
    $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);
    ini_set('session.gc_maxlifetime', 28800);
    session_set_cookie_params([
        'lifetime' => 28800,
        'path' => '/',
        'domain' => null, // Let PHP handle the domain automatically
        'secure' => $is_https ? true : false,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

$__is_localhost = in_array($_SERVER['HTTP_HOST'] ?? '', ['localhost', '127.0.0.1']);
ini_set('display_errors', $__is_localhost ? 1 : 0);
ini_set('display_startup_errors', $__is_localhost ? 1 : 0);
error_reporting(E_ALL);

if (!headers_sent()) {
    $scheme_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);
    header("X-Content-Type-Options: nosniff");
    header("X-Frame-Options: SAMEORIGIN");
    header("Referrer-Policy: strict-origin-when-cross-origin");
    header("Permissions-Policy: geolocation=(self), microphone=(self), camera=(self), payment=(self)");
    header("Cross-Origin-Opener-Policy: same-origin");
    header("Cross-Origin-Resource-Policy: same-origin");
    $csp = "default-src 'self'; script-src 'self' 'unsafe-inline' https://code.jquery.com https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://unpkg.com https://code.iconify.design https://sdk.mercadopago.com https://webrtc.github.io; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net https://unpkg.com https://cdnjs.cloudflare.com; img-src 'self' data: blob: https:; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com data:; connect-src 'self' https:; frame-ancestors 'none'; base-uri 'self'; form-action 'self' https:";
    header("Content-Security-Policy: $csp");
    if ($scheme_https && !($__is_localhost)) {
        header("Strict-Transport-Security: max-age=31536000; includeSubDomains; preload");
    }
}

// Verificar si el usuario está logueado
// if (!isset($_SESSION['user_id'])) {
//     // Si no está logueado, redirigir al login
//     header('Location: login.php');
//     exit;
// }

// Función para verificar si el usuario está autenticado
function isAuthenticated() {
    return isset($_SESSION['user_id']);
}

// Función para redirigir si no está autenticado
function requireAuth() {
    if (!isAuthenticated()) {
        header('Location: login.php');
        exit;
    }
}

// Función para obtener el ID del usuario actual
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

// Función para obtener datos del usuario actual
function getCurrentUser() {
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    
    global $conn;
    try {
        $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error al obtener datos del usuario: " . $e->getMessage());
        return null;
    }
}

// Función para verificar el rol del usuario
function checkUserRole($requiredRole) {
    if (!isset($_SESSION['user_rol'])) {
        return false;
    }
    return $_SESSION['user_rol'] == $requiredRole;
}

// Función para obtener el menú de usuario según el rol
function getUserMenu() {
    if (!isset($_SESSION['user_id'])) {
        return '
        <ul class="d-flex justify-content-end list-unstyled m-0">
            <li>
                <a href="login.php" class="mx-3">
                    <iconify-icon icon="healthicons:person" class="fs-4"></iconify-icon>
                </a>
            </li>
        </ul>';
    }

    $user = getCurrentUser();
    if (!$user) {
        return '';
    }

    $menu = '
    <ul class="d-flex justify-content-end list-unstyled m-0">
        <li class="dropdown">
            <a href="#" class="mx-3 dropdown-toggle" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                <iconify-icon icon="healthicons:person" class="fs-4"></iconify-icon>
                <span class="ms-1">' . htmlspecialchars($_SESSION['user_name']) . '</span>
            </a>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">';

    // Agregar opciones según el rol
    switch ($user['rol']) {
        case 1: // Admin
            $menu .= '
                <li><a class="dropdown-item" href="dashboard/index.php">Dashboard</a></li>
                <li><hr class="dropdown-divider"></li>';
            break;
        case 2: // Usuario normal
            $menu .= '
                <li><a class="dropdown-item" href="profile_user.php">Mi Perfil</a></li>
                <li><a class="dropdown-item" href="orders.php">Mis Pedidos</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-danger" href="#" onclick="showDeleteAccountInfo(); return false;">
                    <iconify-icon icon="mdi:delete" class="me-2"></iconify-icon>
                    Eliminar Cuenta
                </a></li>
                <li><hr class="dropdown-divider"></li>';
            break;
        case 3: // Veterinario
            $menu .= '
                <li><a class="dropdown-item" href="dashboard/profile_vet.php">Mi Perfil</a></li>
                <li><hr class="dropdown-divider"></li>';
            break;
        case 4: // Proveedor
            $menu .= '
                <li><a class="dropdown-item" href="dashboard/profile_prov.php">Mi Perfil</a></li>
                <li><hr class="dropdown-divider"></li>';
            break;
        case 5: // Veterinario Afiliado
            $menu .= '
                <li><a class="dropdown-item" href="dashboard/profile_vet_afi.php">Mi Perfil</a></li>
                <li><hr class="dropdown-divider"></li>';
            break;
    }

    $menu .= '
                <li><a class="dropdown-item" href="logout.php">Cerrar Sesión</a></li>
            </ul>
        </li>
        <li>
            <a href="wishlist.php" class="mx-3">
                <iconify-icon icon="mdi:heart" class="fs-4"></iconify-icon>
            </a>
        </li>
    </ul>';

    return $menu;
}

// Función para cerrar sesión
function logout() {
    // Destruir todas las variables de sesión
    $_SESSION = array();
    
    // Destruir la cookie de sesión
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    // Destruir la sesión
    session_destroy();
    
    // Redirigir al index
    header('Location: index.php');
    exit;
}
?> 
