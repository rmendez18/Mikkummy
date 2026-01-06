-- Crear tabla de categorías
CREATE TABLE IF NOT EXISTS categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Agregar columna category_id a la tabla products
ALTER TABLE products ADD COLUMN category_id INT;
ALTER TABLE products ADD FOREIGN KEY (category_id) REFERENCES categories(id);

-- Insertar algunas categorías de ejemplo
INSERT INTO categories (name, description) VALUES
('Alimentos', 'Productos alimenticios para mascotas'),
('Accesorios', 'Accesorios y juguetes para mascotas'),
('Higiene', 'Productos de higiene y cuidado'),
('Salud', 'Productos para la salud y bienestar'); 