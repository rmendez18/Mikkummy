<?php
require_once 'config/database.php';

try {
    // Crear tabla video_calls
    $conn->exec("CREATE TABLE IF NOT EXISTS video_calls (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL,
        vet_id INT NOT NULL,
        offer TEXT,
        answer TEXT,
        status ENUM('pending', 'active', 'ended') NOT NULL DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id),
        FOREIGN KEY (vet_id) REFERENCES veterinarians(id)
    )");

    // Crear tabla ice_candidates
    $conn->exec("CREATE TABLE IF NOT EXISTS ice_candidates (
        id INT PRIMARY KEY AUTO_INCREMENT,
        call_id INT NOT NULL,
        candidate TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (call_id) REFERENCES video_calls(id)
    )");

    echo "Tablas de video llamadas creadas correctamente";
} catch (PDOException $e) {
    echo "Error al crear las tablas: " . $e->getMessage();
} 