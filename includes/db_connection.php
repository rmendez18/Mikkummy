<?php
// Activar el registro de errores
ini_set('display_errors', 0);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../error.log');

// Detectar si estamos en producción
$is_production = (strpos($_SERVER['HTTP_HOST'], 'mikummy.com') !== false);

// Configuración de la base de datos
if ($is_production) {
    // Configuración para producción
    $host = 'localhost';
    $dbname = 'u820745554_waggy_db';
    $username = 'u820745554_waggy_db';
    $password = 'Pumbas90.';
} else {
    // Configuración para desarrollo local
    $host = 'localhost';
    $dbname = 'mikummy';
    $username = 'root';
    $password = '';
}

try {
    // Registrar intento de conexión
    error_log("Intentando conectar a la base de datos: $host, $dbname, $username");
    
    // Crear conexión usando PDO
    $dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4",
        PDO::ATTR_PERSISTENT => true
    ];
    
    $conn = new PDO($dsn, $username, $password, $options);
    error_log("Conexión a la base de datos establecida exitosamente");

    // Verificar que la tabla users existe
    $stmt = $conn->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() === 0) {
        error_log("La tabla 'users' no existe en la base de datos");
        throw new Exception("La tabla 'users' no existe en la base de datos");
    }

    // Verificar la estructura de la tabla users
    $stmt = $conn->query("DESCRIBE users");
    $required_columns = [
        'id' => 'int',
        'fullname' => 'varchar',
        'email' => 'varchar',
        'password' => 'varchar',
        'rol' => 'int',
        'email_verified' => 'tinyint',
        'verification_token' => 'varchar',
        'token_expiry' => 'datetime',
        'created_at' => 'timestamp'
    ];

    $columns = [];
    while ($row = $stmt->fetch()) {
        $columns[$row['Field']] = $row['Type'];
    }

    foreach ($required_columns as $column => $type) {
        if (!isset($columns[$column])) {
            error_log("La columna '$column' no existe en la tabla 'users'");
            throw new Exception("La estructura de la tabla 'users' es incorrecta");
        }
    }

    error_log("Estructura de la tabla 'users' verificada correctamente");

} catch (PDOException $e) {
    error_log("Error en db_connection.php (PDO): " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => false,
        'message' => 'Error de conexión a la base de datos. Por favor, intente más tarde.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
} catch (Exception $e) {
    error_log("Error en db_connection.php: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => false,
        'message' => 'Error de conexión a la base de datos. Por favor, intente más tarde.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
} 