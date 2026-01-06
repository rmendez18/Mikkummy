<?php
// Activar el registro de errores
ini_set('display_errors', 1);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log');

// Detectar si estamos en producción
$is_production = (strpos($_SERVER['HTTP_HOST'], 'mikummy.com') !== false);

echo "<h1>Prueba de registro</h1>";
echo "<p>Entorno: " . ($is_production ? "Producción" : "Desarrollo") . "</p>";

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
    $dbname = 'waggy_db';
    $username = 'root';
    $password = '';
}

try {
    // Crear conexión usando PDO
    $dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
    ];
    
    $conn = new PDO($dsn, $username, $password, $options);
    echo "<p style='color: green;'>Conexión a la base de datos establecida exitosamente</p>";
    
    // Verificar la estructura de la tabla
    $stmt = $conn->query("DESCRIBE users");
    echo "<h2>Estructura de la tabla 'users':</h2>";
    echo "<table border='1'>";
    echo "<tr><th>Campo</th><th>Tipo</th><th>Nulo</th><th>Llave</th><th>Default</th><th>Extra</th></tr>";
    while ($row = $stmt->fetch()) {
        echo "<tr>";
        echo "<td>" . $row['Field'] . "</td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Key'] . "</td>";
        echo "<td>" . $row['Default'] . "</td>";
        echo "<td>" . $row['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Probar una inserción
    $test_fullname = "Usuario de Prueba";
    $test_email = "test_" . time() . "@example.com";
    $test_password = password_hash("test123", PASSWORD_DEFAULT);
    $test_token = bin2hex(random_bytes(32));
    $test_expiry = date('Y-m-d H:i:s', strtotime('+24 hours'));
    
    $stmt = $conn->prepare("
        INSERT INTO users (fullname, email, password, rol, email_verified, verification_token, token_expiry) 
        VALUES (?, ?, ?, 0, 0, ?, ?)
    ");
    
    $result = $stmt->execute([$test_fullname, $test_email, $test_password, $test_token, $test_expiry]);
    
    if ($result) {
        echo "<p style='color: green;'>Prueba de inserción exitosa</p>";
        
        // Limpiar el usuario de prueba
        $stmt = $conn->prepare("DELETE FROM users WHERE email = ?");
        $stmt->execute([$test_email]);
        echo "<p style='color: green;'>Usuario de prueba eliminado</p>";
    } else {
        echo "<p style='color: red;'>Error en la prueba de inserción</p>";
        echo "<p>Error: " . print_r($stmt->errorInfo(), true) . "</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error de conexión PDO: " . $e->getMessage() . "</p>";
    echo "<p>Código de error: " . $e->getCode() . "</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>Error general: " . $e->getMessage() . "</p>";
}
?> 