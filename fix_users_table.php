<?php
// Activar el registro de errores
ini_set('display_errors', 1);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log');

// Configuración de la base de datos para producción
$host = 'localhost';
$dbname = 'u820745554_waggy_db';
$username = 'u820745554_waggy_db';
$password = 'Pumbas90.';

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
    echo "<h1>Corrigiendo estructura de la tabla users</h1>";
    
    // Verificar si la tabla existe
    $stmt = $conn->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() === 0) {
        // Crear la tabla si no existe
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
        // Verificar y agregar columnas faltantes
        $columns = [
            'name' => "ALTER TABLE users ADD COLUMN fullname VARCHAR(100) NOT NULL AFTER id",
            'email' => "ALTER TABLE users ADD COLUMN email VARCHAR(100) NOT NULL UNIQUE AFTER fullname",
            'password' => "ALTER TABLE users ADD COLUMN password VARCHAR(255) NOT NULL AFTER email",
            'role' => "ALTER TABLE users ADD COLUMN role INT DEFAULT 0 AFTER password",
            'email_verified' => "ALTER TABLE users ADD COLUMN email_verified TINYINT(1) DEFAULT 0 AFTER role",
            'verification_token' => "ALTER TABLE users ADD COLUMN verification_token VARCHAR(255) AFTER email_verified",
            'token_expiry' => "ALTER TABLE users ADD COLUMN token_expiry DATETIME AFTER verification_token",
            'created_at' => "ALTER TABLE users ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP AFTER token_expiry"
        ];
        
        // Obtener columnas existentes
        $stmt = $conn->query("DESCRIBE users");
        $existing_columns = [];
        while ($row = $stmt->fetch()) {
            $existing_columns[] = $row['Field'];
        }
        
        // Agregar columnas faltantes
        foreach ($columns as $column => $sql) {
            if (!in_array($column, $existing_columns)) {
                try {
                    $conn->exec($sql);
                    echo "<p style='color: green;'>Columna '$column' agregada exitosamente</p>";
                } catch (PDOException $e) {
                    echo "<p style='color: red;'>Error al agregar columna '$column': " . $e->getMessage() . "</p>";
                }
            } else {
                echo "<p style='color: blue;'>Columna '$column' ya existe</p>";
            }
        }
    }
    
    // Verificar la estructura final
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