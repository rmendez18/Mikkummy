-- Crear la tabla de productos si no existe
CREATE TABLE IF NOT EXISTS `products` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `name` VARCHAR(255) NOT NULL,
    `description` TEXT,
    `price` DECIMAL(10,2) NOT NULL,
    `discount` DECIMAL(5,2) DEFAULT 0,
    `image_url` VARCHAR(255),
    `category` VARCHAR(50),
    `status` ENUM('active', 'inactive') DEFAULT 'active',
    `rating` DECIMAL(3,2) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Crear la tabla del carrito si no existe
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Agregar la columna image_url si no existe
ALTER TABLE products ADD COLUMN IF NOT EXISTS `image_url` VARCHAR(255) AFTER `discount`;

-- Insertar productos de ejemplo si la tabla está vacía
INSERT INTO products (name, description, price, discount, image_url, category, status, rating)
SELECT 'Producto 1', 'Descripción del producto 1', 99.99, 10, 'product1.jpg', 'Alimentos', 'active', 4.5
WHERE NOT EXISTS (SELECT 1 FROM products LIMIT 1);

INSERT INTO products (name, description, price, discount, image_url, category, status, rating)
SELECT 'Producto 2', 'Descripción del producto 2', 149.99, 0, 'product2.jpg', 'Juguetes', 'active', 4.0
WHERE NOT EXISTS (SELECT 1 FROM products LIMIT 1);

INSERT INTO products (name, description, price, discount, image_url, category, status, rating)
SELECT 'Producto 3', 'Descripción del producto 3', 199.99, 15, 'product3.jpg', 'Accesorios', 'active', 4.8
WHERE NOT EXISTS (SELECT 1 FROM products LIMIT 1);

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    discount_code VARCHAR(20),
    discount_percentage INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci; 