-- Crear la tabla veterinarians si no existe
CREATE TABLE IF NOT EXISTS veterinarians (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    specialty VARCHAR(100) NOT NULL,
    avatar VARCHAR(255),
    status ENUM('available', 'busy', 'offline') NOT NULL DEFAULT 'offline',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insertar algunos veterinarios de ejemplo
INSERT INTO veterinarians (name, specialty, status) VALUES
('Dr. Juan Pérez', 'Medicina General', 'available'),
('Dra. María García', 'Cirugía', 'available'),
('Dr. Carlos López', 'Dermatología', 'available'); 