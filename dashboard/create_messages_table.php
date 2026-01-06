<?php
require_once __DIR__ . '/../config/database.php';

try {
    // Crear la tabla messages_chat si no existe
    $conn = new PDO('mysql:host=127.0.0.1;dbname=waggy_db;unix_socket=/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock', 'root', '');
    $conn->exec("
        CREATE TABLE IF NOT EXISTS messages_chat (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            message TEXT NOT NULL,
            is_from_user TINYINT(1) DEFAULT 0,
            is_from_admin TINYINT(1) DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    echo "Tabla messages_chat creada o verificada correctamente";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
} 