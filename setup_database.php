<?php
// Script para configurar la base de datos
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Configuración de Base de Datos</h2>";

// Configuración de la base de datos
define('DB_HOST', 'localhost');
define('DB_NAME', 'waggy_db');
define('DB_USER', 'root');
define('DB_PASS', '');

try {
    // Conectar a MySQL usando socket para XAMPP en macOS
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";unix_socket=/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock",
        DB_USER,
        DB_PASS,
        array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION)
    );
    
    echo "<p>✅ Conexión a MySQL exitosa</p>";
    
    // Crear la base de datos si no existe
    $pdo->exec("CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "<p>✅ Base de datos '" . DB_NAME . "' creada/verificada</p>";
    
    // Conectar a la base de datos específica
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";unix_socket=/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock",
        DB_USER,
        DB_PASS,
        array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION)
    );
    
    echo "<p>✅ Conexión a la base de datos '" . DB_NAME . "' exitosa</p>";
    
    // Crear tabla de usuarios si no existe
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(100) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            discount_code VARCHAR(20),
            discount_percentage INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "<p>✅ Tabla 'users' creada/verificada</p>";
    
    // Crear tabla de productos si no existe
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS products (
            id INT PRIMARY KEY AUTO_INCREMENT,
            name VARCHAR(255) NOT NULL,
            description TEXT,
            price DECIMAL(10,2) NOT NULL,
            discount DECIMAL(5,2) DEFAULT 0,
            discount_price DECIMAL(10,2),
            image VARCHAR(255),
            category VARCHAR(50),
            status ENUM('active', 'inactive') DEFAULT 'active',
            rating DECIMAL(3,2) DEFAULT 0,
            stock INT DEFAULT 0,
            is_new BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "<p>✅ Tabla 'products' creada/verificada</p>";
    
    // Crear tabla del carrito si no existe
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS cart (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL,
            product_id INT NOT NULL,
            quantity INT NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
            UNIQUE KEY unique_cart_item (user_id, product_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    echo "<p>✅ Tabla 'cart' creada/verificada</p>";
    
    // Insertar productos de ejemplo si la tabla está vacía
    $stmt = $pdo->query("SELECT COUNT(*) FROM products");
    $productCount = $stmt->fetchColumn();
    
    if ($productCount == 0) {
        $pdo->exec("
            INSERT INTO products (name, description, price, discount, discount_price, image, category, status, rating, stock, is_new) VALUES
            ('Comida Premium para Perros', 'Comida de alta calidad para perros adultos', 29.99, 10, 26.99, 'product1.jpg', 'Alimentos', 'active', 4.5, 50, TRUE),
            ('Juguete Interactivo', 'Juguete para estimular la mente de tu mascota', 19.99, 0, 19.99, 'product2.jpg', 'Juguetes', 'active', 4.0, 30, FALSE),
            ('Collar Ajustable', 'Collar cómodo y ajustable para perros', 15.99, 15, 13.59, 'product3.jpg', 'Accesorios', 'active', 4.8, 25, FALSE),
            ('Shampoo para Mascotas', 'Shampoo suave y nutritivo', 12.99, 5, 12.34, 'product4.jpg', 'Cuidado', 'active', 4.2, 40, FALSE)
        ");
        echo "<p>✅ Productos de ejemplo insertados</p>";
    } else {
        echo "<p>ℹ️ La tabla de productos ya tiene " . $productCount . " productos</p>";
    }
    
    // Insertar usuario de prueba si no existe
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
    $stmt->execute(['test@example.com']);
    $userExists = $stmt->fetchColumn();
    
    if (!$userExists) {
        $hashedPassword = password_hash('123456', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
        $stmt->execute(['Usuario Test', 'test@example.com', $hashedPassword]);
        echo "<p>✅ Usuario de prueba creado (email: test@example.com, password: 123456)</p>";
    } else {
        echo "<p>ℹ️ Usuario de prueba ya existe</p>";
    }
    
    echo "<h3>🎉 Configuración completada exitosamente</h3>";
    echo "<p><a href='single_product.php?id=1'>Probar página de producto</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
    echo "<p>Asegúrate de que:</p>";
    echo "<ul>";
    echo "<li>XAMPP esté corriendo</li>";
    echo "<li>MySQL esté activo en XAMPP</li>";
    echo "<li>Las credenciales de la base de datos sean correctas</li>";
    echo "</ul>";
}
?> 