<?php
require_once 'config/database.php';

try {
    // Crear tabla de categorías si no existe
    $sql = "CREATE TABLE IF NOT EXISTS categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        description TEXT,
        active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $conn->exec($sql);

    // Crear tabla de productos si no existe
    $sql = "CREATE TABLE IF NOT EXISTS products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        description TEXT,
        price DECIMAL(10,2) NOT NULL,
        image_url VARCHAR(255),
        category_id INT,
        stock INT DEFAULT 0,
        active TINYINT(1) DEFAULT 1,
        discount DECIMAL(5,2) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (category_id) REFERENCES categories(id)
    )";
    $conn->exec($sql);

    // Verificar si hay categorías
    $stmt = $conn->query("SELECT COUNT(*) FROM categories");
    $categoryCount = $stmt->fetchColumn();

    // Si no hay categorías, insertar algunas de ejemplo
    if ($categoryCount == 0) {
        $categories = [
            ['Perros', 'Productos para perros'],
            ['Gatos', 'Productos para gatos'],
            ['Aves', 'Productos para aves']
        ];

        $stmt = $conn->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
        foreach ($categories as $category) {
            $stmt->execute($category);
        }
    }

    // Verificar si hay productos
    $stmt = $conn->query("SELECT COUNT(*) FROM products");
    $productCount = $stmt->fetchColumn();

    // Si no hay productos, insertar algunos de ejemplo
    if ($productCount == 0) {
        $products = [
            [
                'Alimento Premium para Perros',
                'Alimento balanceado para perros adultos',
                29.99,
                'images/products/dog-food.jpg',
                1,
                100,
                0
            ],
            [
                'Alimento Premium para Gatos',
                'Alimento balanceado para gatos adultos',
                24.99,
                'images/products/cat-food.jpg',
                2,
                100,
                0
            ],
            [
                'Semillas para Aves',
                'Mezcla de semillas para aves',
                15.99,
                'images/products/bird-seeds.jpg',
                3,
                100,
                0
            ]
        ];

        $stmt = $conn->prepare("INSERT INTO products (name, description, price, image_url, category_id, stock, discount) VALUES (?, ?, ?, ?, ?, ?, ?)");
        foreach ($products as $product) {
            $stmt->execute($product);
        }
    }

    echo "Configuración de tablas completada exitosamente.";
} catch(PDOException $e) {
    error_log("Error en setup_tables.php: " . $e->getMessage());
    die("Error al configurar las tablas: " . $e->getMessage());
}
?> 