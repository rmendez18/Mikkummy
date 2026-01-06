<?php
// Definir el entorno
define('ENVIRONMENT', 'production');

// Incluir la configuración de la base de datos
require_once 'config/database.php';

try {
    // Verificar la conexión
    $test = $conn->query("SELECT 1");
    
    // Verificar las tablas necesarias
    $tables = array('users', 'products', 'cart');
    $missing_tables = array();
    
    foreach ($tables as $table) {
        $result = $conn->query("SHOW TABLES LIKE '$table'");
        if ($result->rowCount() == 0) {
            $missing_tables[] = $table;
        }
    }
    
    if (empty($missing_tables)) {
        echo "Conexión exitosa a la base de datos.\n";
        echo "Todas las tablas necesarias están presentes.\n";
    } else {
        echo "Conexión exitosa a la base de datos.\n";
        echo "Tablas faltantes: " . implode(', ', $missing_tables) . "\n";
    }
    
} catch (PDOException $e) {
    echo "Error de conexión: " . $e->getMessage() . "\n";
    echo "Detalles de la configuración:\n";
    echo "Host: " . DB_HOST . "\n";
    echo "Base de datos: " . DB_NAME . "\n";
    echo "Usuario: " . DB_USER . "\n";
} 