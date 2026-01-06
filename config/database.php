<?php
// Detectar si estamos en producción
$is_production = (strpos($_SERVER['HTTP_HOST'], 'mikummy.com') !== false || 
                  strpos($_SERVER['HTTP_HOST'], 'www.mikummy.com') !== false ||
                  strpos($_SERVER['HTTP_HOST'], '.com') !== false ||
                  strpos($_SERVER['HTTP_HOST'], '.net') !== false ||
                  strpos($_SERVER['HTTP_HOST'], '.org') !== false);

// Configuración de la base de datos según el entorno
if ($is_production) {
    define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
    define('DB_NAME', getenv('DB_NAME') ?: 'u820745554_waggy_db');
    define('DB_USER', getenv('DB_USER') ?: 'u820745554_waggy_db');
    define('DB_PASS', getenv('DB_PASS') ?: 'Pumbas90.');
    $use_socket = false;
} else {
    define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
    define('DB_NAME', getenv('DB_NAME') ?: 'mikummy');
    define('DB_USER', getenv('DB_USER') ?: 'root');
    define('DB_PASS', getenv('DB_PASS') ?: '');
    $use_socket = true;
}

// Configuración de errores
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/database_errors.log');

try {
    // Crear la conexión PDO
    if ($use_socket) {
        // Usar socket para XAMPP en macOS (desarrollo)
        $conn = new PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";unix_socket=/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock",
            DB_USER,
            DB_PASS,
            array(
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8",
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            )
        );
    } else {
        // Usar conexión TCP normal (producción)
        $conn = new PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
            DB_USER,
            DB_PASS,
            array(
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4",
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_PERSISTENT => true
            )
        );
    }
    
    // Registrar conexión exitosa
    error_log("Conexión a base de datos establecida exitosamente. Entorno: " . ($is_production ? 'PRODUCCIÓN' : 'DESARROLLO'));
    
} catch(PDOException $e) {
    // Registrar el error con información detallada
    error_log("Error de conexión a la base de datos: " . $e->getMessage());
    error_log("Entorno: " . ($is_production ? 'PRODUCCIÓN' : 'DESARROLLO'));
    error_log("Host: " . DB_HOST . ", DB: " . DB_NAME . ", User: " . DB_USER);
    error_log("Stack trace: " . $e->getTraceAsString());
    
    // Si es una llamada AJAX, devolver error en JSON
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        die(json_encode([
            'success' => false,
            'message' => 'Error de conexión a la base de datos. Por favor, intente más tarde.'
        ]));
    }
    
    // Para llamadas normales, mostrar mensaje de error amigable
    die("Error de conexión a la base de datos. Por favor, intente más tarde.");
}
?> 
