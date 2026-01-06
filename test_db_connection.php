<?php
// Activar el registro de errores
ini_set('display_errors', 1);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log');

// Configuración de la base de datos para desarrollo
$host = 'localhost';
$dbname = 'waggy_db';
$username = 'root';
$password = '';

// Configuración de la base de datos para producción
//$host = 'localhost';
//$dbname = 'u820745554_waggy_db';
//$username = 'u820745554_waggy_db';
//$password = 'Pumbas90.';

try {
    echo "Intentando conectar a la base de datos...<br>";
    echo "Host: $host<br>";
    echo "Database: $dbname<br>";
    echo "Username: $username<br>";
    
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
    echo "¡Conexión exitosa!<br>";
    
    // Verificar que la tabla users existe
    $stmt = $conn->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() === 0) {
        echo "Error: La tabla 'users' no existe en la base de datos<br>";
    } else {
        echo "La tabla 'users' existe<br>";
        
        // Verificar la estructura de la tabla
        $stmt = $conn->query("DESCRIBE users");
        echo "<br>Estructura de la tabla 'users':<br>";
        while ($row = $stmt->fetch()) {
            echo "Campo: {$row['Field']}, Tipo: {$row['Type']}<br>";
        }
    }
    
} catch (PDOException $e) {
    echo "Error de conexión PDO: " . $e->getMessage() . "<br>";
    echo "Código de error: " . $e->getCode() . "<br>";
} catch (Exception $e) {
    echo "Error general: " . $e->getMessage() . "<br>";
}
?> 