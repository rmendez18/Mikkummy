CREATE TABLE IF NOT EXISTS memberships (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    duration_days INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insertar algunas membresías de ejemplo
INSERT INTO memberships (name, description, price, duration_days) VALUES
('Membresía Básica', 'Acceso básico a todos los servicios', 29.99, 30),
('Membresía Premium', 'Acceso premium con beneficios exclusivos', 49.99, 30),
('Membresía Anual', 'Acceso completo por un año con descuento', 499.99, 365); 