DROP TABLE IF EXISTS products;

-- Crear la tabla de productos
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    category VARCHAR(50) NOT NULL,
    brand VARCHAR(100),
    image_url VARCHAR(255),
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insertar algunos productos de ejemplo
INSERT INTO products (name, description, price, stock, category, brand, image_url) VALUES
('Alimento Premium para Perros', 'Alimento balanceado de alta calidad para perros adultos', 29.99, 100, 'Alimentos', 'WaggyPremium', '../images/products/dog-food.jpg'),
('Juguete para Gatos', 'Juguete interactivo con plumas y sonido', 15.99, 50, 'Juguetes', 'CatPlay', '../images/products/cat-toy.jpg'),
('Cama para Mascotas', 'Cama suave y cómoda para perros y gatos', 49.99, 30, 'Accesorios', 'PetComfort', '../images/products/pet-bed.jpg'),
('Shampoo para Mascotas', 'Shampoo natural con ingredientes orgánicos', 19.99, 75, 'Higiene', 'NaturalPet', '../images/products/pet-shampoo.jpg'),
('Collar con LED', 'Collar luminoso para perros con control remoto', 24.99, 45, 'Accesorios', 'PetSafe', '../images/products/led-collar.jpg'); 