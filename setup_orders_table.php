<?php
require_once 'config/database.php';

try {
    // Verificar si la tabla orders existe
    $stmt = $conn->query("SHOW TABLES LIKE 'orders'");
    if ($stmt->rowCount() == 0) {
        // Crear la tabla orders si no existe
        $conn->exec("
            CREATE TABLE orders (
                id INT AUTO_INCREMENT PRIMARY KEY,
                order_number VARCHAR(50) UNIQUE NOT NULL,
                user_id INT NOT NULL,
                total_amount DECIMAL(10,2) NOT NULL,
                status ENUM('pending', 'processing', 'completed', 'failed') DEFAULT 'pending',
                payment_id VARCHAR(100),
                payment_url TEXT,
                payment_status ENUM('pending', 'paid', 'failed') DEFAULT 'pending',
                error_message TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
        echo "Tabla 'orders' creada exitosamente\n";
    } else {
        // Verificar si necesitamos renombrar la columna order_id a order_number
        $stmt = $conn->query("SHOW COLUMNS FROM orders LIKE 'order_id'");
        if ($stmt->rowCount() > 0) {
            $conn->exec("ALTER TABLE orders CHANGE COLUMN order_id order_number VARCHAR(50) UNIQUE NOT NULL");
            echo "Columna 'order_id' renombrada a 'order_number'\n";
        }
    }

    // Verificar si la tabla order_items existe
    $stmt = $conn->query("SHOW TABLES LIKE 'order_items'");
    if ($stmt->rowCount() == 0) {
        // Crear la tabla order_items si no existe
        $conn->exec("
            CREATE TABLE order_items (
                id INT AUTO_INCREMENT PRIMARY KEY,
                order_id INT NOT NULL,
                product_id INT NOT NULL,
                quantity INT NOT NULL,
                price DECIMAL(10,2) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (order_id) REFERENCES orders(id),
                FOREIGN KEY (product_id) REFERENCES products(id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
        echo "Tabla 'order_items' creada exitosamente\n";
    }

    // Verificar y agregar columnas faltantes en orders
    $columns = [
        'payment_status' => "ALTER TABLE orders ADD COLUMN payment_status ENUM('pending', 'paid', 'failed') DEFAULT 'pending'",
        'error_message' => "ALTER TABLE orders ADD COLUMN error_message TEXT",
        'updated_at' => "ALTER TABLE orders ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP"
    ];

    foreach ($columns as $column => $sql) {
        $stmt = $conn->query("SHOW COLUMNS FROM orders LIKE '$column'");
        if ($stmt->rowCount() == 0) {
            $conn->exec($sql);
            echo "Columna '$column' agregada a la tabla orders\n";
        }
    }

    echo "Todas las tablas y columnas necesarias han sido verificadas y creadas correctamente.\n";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?> 