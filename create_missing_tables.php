<?php
require_once 'config/database.php';

echo "<h1>Creación de Tablas Faltantes</h1>";

// Función para verificar si una tabla existe
function tableExists($conn, $tableName) {
    try {
        $stmt = $conn->prepare("SHOW TABLES LIKE ?");
        $stmt->execute([$tableName]);
        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        return false;
    }
}

// Definir las tablas que necesitamos crear
$tables_to_create = [
    'purchase_history' => "
        CREATE TABLE IF NOT EXISTS `purchase_history` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) NOT NULL,
            `product_id` int(11) NOT NULL,
            `quantity` int(11) NOT NULL,
            `price` decimal(10,2) NOT NULL,
            `purchase_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `user_id` (`user_id`),
            KEY `product_id` (`product_id`),
            CONSTRAINT `purchase_history_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
            CONSTRAINT `purchase_history_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    
    'user_memberships' => "
        CREATE TABLE IF NOT EXISTS `user_memberships` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) NOT NULL,
            `membership_type` varchar(50) NOT NULL,
            `start_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `end_date` timestamp NULL DEFAULT NULL,
            `status` enum('active','inactive','expired') DEFAULT 'active',
            PRIMARY KEY (`id`),
            KEY `user_id` (`user_id`),
            CONSTRAINT `user_memberships_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    
    'user_locations' => "
        CREATE TABLE IF NOT EXISTS `user_locations` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) NOT NULL,
            `address` text NOT NULL,
            `city` varchar(100) NOT NULL,
            `state` varchar(100) NOT NULL,
            `postal_code` varchar(20) NOT NULL,
            `country` varchar(100) DEFAULT 'México',
            `is_default` tinyint(1) DEFAULT 0,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `user_id` (`user_id`),
            CONSTRAINT `user_locations_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    
    'messages' => "
        CREATE TABLE IF NOT EXISTS `messages` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) NOT NULL,
            `recipient_id` int(11) NOT NULL,
            `subject` varchar(255) NOT NULL,
            `message` text NOT NULL,
            `is_read` tinyint(1) DEFAULT 0,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `user_id` (`user_id`),
            KEY `recipient_id` (`recipient_id`),
            CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
            CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`recipient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    
    'messages_chat' => "
        CREATE TABLE IF NOT EXISTS `messages_chat` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) NOT NULL,
            `recipient_id` int(11) NOT NULL,
            `message` text NOT NULL,
            `is_read` tinyint(1) DEFAULT 0,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `user_id` (`user_id`),
            KEY `recipient_id` (`recipient_id`),
            CONSTRAINT `messages_chat_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
            CONSTRAINT `messages_chat_ibfk_2` FOREIGN KEY (`recipient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    
    'notifications' => "
        CREATE TABLE IF NOT EXISTS `notifications` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) NOT NULL,
            `title` varchar(255) NOT NULL,
            `message` text NOT NULL,
            `type` enum('info','success','warning','error') DEFAULT 'info',
            `is_read` tinyint(1) DEFAULT 0,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `user_id` (`user_id`),
            CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    
    'video_calls' => "
        CREATE TABLE IF NOT EXISTS `video_calls` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) NOT NULL,
            `recipient_id` int(11) NOT NULL,
            `call_id` varchar(255) NOT NULL,
            `status` enum('pending','active','ended','missed') DEFAULT 'pending',
            `start_time` timestamp NULL DEFAULT NULL,
            `end_time` timestamp NULL DEFAULT NULL,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `user_id` (`user_id`),
            KEY `recipient_id` (`recipient_id`),
            CONSTRAINT `video_calls_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
            CONSTRAINT `video_calls_ibfk_2` FOREIGN KEY (`recipient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    
    'ice_candidates' => "
        CREATE TABLE IF NOT EXISTS `ice_candidates` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) NOT NULL,
            `call_id` varchar(255) NOT NULL,
            `candidate` text NOT NULL,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `user_id` (`user_id`),
            CONSTRAINT `ice_candidates_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    
    'transactions' => "
        CREATE TABLE IF NOT EXISTS `transactions` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) NOT NULL,
            `transaction_id` varchar(255) NOT NULL,
            `amount` decimal(10,2) NOT NULL,
            `status` enum('pending','completed','failed','cancelled') DEFAULT 'pending',
            `payment_method` varchar(50) DEFAULT NULL,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `transaction_id` (`transaction_id`),
            KEY `user_id` (`user_id`),
            CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    
    'transaction_items' => "
        CREATE TABLE IF NOT EXISTS `transaction_items` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `transaction_id` int(11) NOT NULL,
            `product_id` int(11) NOT NULL,
            `quantity` int(11) NOT NULL,
            `price` decimal(10,2) NOT NULL,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `transaction_id` (`transaction_id`),
            KEY `product_id` (`product_id`),
            CONSTRAINT `transaction_items_ibfk_1` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE CASCADE,
            CONSTRAINT `transaction_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    
    'product_ratings' => "
        CREATE TABLE IF NOT EXISTS `product_ratings` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) NOT NULL,
            `product_id` int(11) NOT NULL,
            `rating` int(11) NOT NULL CHECK (rating >= 1 AND rating <= 5),
            `comment` text DEFAULT NULL,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `user_product` (`user_id`,`product_id`),
            KEY `product_id` (`product_id`),
            CONSTRAINT `product_ratings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
            CONSTRAINT `product_ratings_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    "
];

$created_tables = [];
$failed_tables = [];

foreach ($tables_to_create as $table_name => $create_sql) {
    if (!tableExists($conn, $table_name)) {
        try {
            $conn->exec($create_sql);
            echo "<p style='color: green;'>✅ Tabla '$table_name' creada exitosamente</p>";
            $created_tables[] = $table_name;
        } catch (PDOException $e) {
            echo "<p style='color: red;'>❌ Error al crear tabla '$table_name': " . $e->getMessage() . "</p>";
            $failed_tables[] = $table_name;
        }
    } else {
        echo "<p style='color: blue;'>ℹ️ Tabla '$table_name' ya existe</p>";
    }
}

echo "<h2>Resumen</h2>";
echo "<p><strong>Tablas creadas:</strong> " . count($created_tables) . "</p>";
if (!empty($created_tables)) {
    echo "<ul>";
    foreach ($created_tables as $table) {
        echo "<li>$table</li>";
    }
    echo "</ul>";
}

echo "<p><strong>Tablas que fallaron:</strong> " . count($failed_tables) . "</p>";
if (!empty($failed_tables)) {
    echo "<ul>";
    foreach ($failed_tables as $table) {
        echo "<li>$table</li>";
    }
    echo "</ul>";
}

if (empty($failed_tables)) {
    echo "<p style='color: green;'>✅ Todas las tablas necesarias han sido creadas exitosamente</p>";
    echo "<p><a href='test_delete_account.php' style='background: #007cba; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Probar Eliminación de Cuenta</a></p>";
} else {
    echo "<p style='color: orange;'>⚠️ Algunas tablas no pudieron ser creadas. Revisa los errores arriba.</p>";
}

echo "<p><a href='index.php' style='background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Volver al Inicio</a></p>";
?>
