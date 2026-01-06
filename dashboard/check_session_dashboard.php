<?php
// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Configurar la duración de la sesión (8 horas)
ini_set('session.gc_maxlifetime', 28800);
session_set_cookie_params(28800);

// Función para verificar si el usuario está autenticado
function isAuthenticated() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_rol']);
}

// Función para verificar el rol del usuario
function checkUserRole($requiredRole) {
    if (!isset($_SESSION['user_rol'])) {
        return false;
    }
    return $_SESSION['user_rol'] == $requiredRole;
}

// Función para redirigir si no está autenticado
function requireAuth() {
    if (!isAuthenticated()) {
        header('Location: login_admin.php');
        exit;
    }
}

// Función para verificar el rol y redirigir
function requireRole($role) {
    if (!isAuthenticated() || !checkUserRole($role)) {
        header('Location: login_admin.php');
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

// Función para obtener el menú de usuario según el rol
function getDashboardMenu() {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_rol'])) {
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
    switch ($_SESSION['user_rol']) {
        case 1: // Admin
            $menu .= '
                <li><a class="dropdown-item" href="index.php">Dashboard</a></li>
                <li><hr class="dropdown-divider"></li>';
            break;
        case 3: // Veterinario
            $menu .= '
                <li><a class="dropdown-item" href="profile_vet.php">Mi Perfil</a></li>
                <li><hr class="dropdown-divider"></li>';
            break;
        case 4: // Proveedor
            $menu .= '
                <li><a class="dropdown-item" href="profile_prov.php">Mi Perfil</a></li>
                <li><hr class="dropdown-divider"></li>';
            break;
        case 5: // Veterinario Afiliado
            $menu .= '
                <li><a class="dropdown-item" href="profile_vet_afi.php">Mi Perfil</a></li>
                <li><hr class="dropdown-divider"></li>';
            break;
    }

    $menu .= '
                <li><a class="dropdown-item" href="logout.php">Cerrar Sesión</a></li>
            </ul>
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
    
    // Redirigir al login del dashboard
    header('Location: login_admin.php');
    exit;
}
?> 