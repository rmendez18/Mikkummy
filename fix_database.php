<?php
// Activar el registro de errores
ini_set('display_errors', 1);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log');

// Detectar si estamos en producción
$is_production = (strpos($_SERVER['HTTP_HOST'], 'mikummy.com') !== false);

echo "<h1>Verificación y corrección de la base de datos</h1>";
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
    
    // Verificar si la tabla users existe
    $stmt = $conn->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() === 0) {
        echo "<p>La tabla 'users' no existe. Creándola...</p>";
        
        // Crear la tabla users
        $sql = "CREATE TABLE users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            fullname VARCHAR(100) NOT NULL,
            email VARCHAR(100) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            rol INT DEFAULT 0,
            email_verified TINYINT(1) DEFAULT 0,
            verification_token VARCHAR(255),
            token_expiry DATETIME,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        
        $conn->exec($sql);
        echo "<p style='color: green;'>Tabla 'users' creada exitosamente</p>";
    } else {
        echo "<p style='color: green;'>La tabla 'users' existe</p>";
        
        // Verificar y corregir la estructura de la tabla
        $alterations = [
            "ALTER TABLE users MODIFY COLUMN fullname VARCHAR(100) NOT NULL",
            "ALTER TABLE users MODIFY COLUMN email VARCHAR(100) NOT NULL UNIQUE",
            "ALTER TABLE users MODIFY COLUMN password VARCHAR(255) NOT NULL",
            "ALTER TABLE users MODIFY COLUMN rol INT DEFAULT 0",
            "ALTER TABLE users MODIFY COLUMN email_verified TINYINT(1) DEFAULT 0",
            "ALTER TABLE users MODIFY COLUMN verification_token VARCHAR(255)",
            "ALTER TABLE users MODIFY COLUMN token_expiry DATETIME",
            "ALTER TABLE users MODIFY COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP"
        ];
        
        foreach ($alterations as $sql) {
            try {
                $conn->exec($sql);
                echo "<p style='color: green;'>Ejecutado: $sql</p>";
            } catch (PDOException $e) {
                echo "<p style='color: orange;'>No se pudo ejecutar: $sql</p>";
                echo "<p style='color: orange;'>Error: " . $e->getMessage() . "</p>";
            }
        }
    }
    
    // Mostrar la estructura final de la tabla
    $stmt = $conn->query("DESCRIBE users");
    echo "<h2>Estructura final de la tabla 'users':</h2>";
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
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error de conexión PDO: " . $e->getMessage() . "</p>";
    echo "<p>Código de error: " . $e->getCode() . "</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>Error general: " . $e->getMessage() . "</p>";
}
?> 