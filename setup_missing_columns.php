<?php
require_once 'config/database.php';

try {
    // Agregar columna 'active' a la tabla products si no existe
    $stmt = $conn->query("SHOW COLUMNS FROM products LIKE 'active'");
    if ($stmt->rowCount() == 0) {
        $conn->exec("ALTER TABLE products ADD COLUMN active TINYINT(1) DEFAULT 1");
        echo "Columna 'active' agregada a la tabla products\n";
    }

    // Agregar columna 'active' a la tabla categories si no existe
    $stmt = $conn->query("SHOW COLUMNS FROM categories LIKE 'active'");
    if ($stmt->rowCount() == 0) {
        $conn->exec("ALTER TABLE categories ADD COLUMN active TINYINT(1) DEFAULT 1");
        echo "Columna 'active' agregada a la tabla categories\n";
    }

    // Agregar columna 'membership_status' a la tabla users si no existe
    $stmt = $conn->query("SHOW COLUMNS FROM users LIKE 'membership_status'");
    if ($stmt->rowCount() == 0) {
        $conn->exec("ALTER TABLE users ADD COLUMN membership_status ENUM('active', 'inactive', 'expired') DEFAULT 'inactive'");
        echo "Columna 'membership_status' agregada a la tabla users\n";
    }

    echo "Todas las columnas necesarias han sido agregadas correctamente.\n";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?> 