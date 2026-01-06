-- Tabla de descuentos
CREATE TABLE IF NOT EXISTS `discounts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `code` varchar(50) NOT NULL,
  `percentage` decimal(5,2) NOT NULL,
  `is_used` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `used_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `discounts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla de ubicaciones veterinarias
CREATE TABLE IF NOT EXISTS `veterinary_locations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `address` text NOT NULL,
  `phone` varchar(20) NOT NULL,
  `latitude` decimal(10,8) NOT NULL,
  `longitude` decimal(11,8) NOT NULL,
  `hours` text,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insertar algunas ubicaciones de ejemplo
INSERT INTO `veterinary_locations` (`name`, `address`, `phone`, `latitude`, `longitude`, `hours`) VALUES
('Veterinaria Central', 'Av. Reforma 123, Ciudad de México', '555-123-4567', 19.4326, -99.1332, 'Lunes a Viernes: 9:00 - 18:00\nSábado: 9:00 - 14:00'),
('Veterinaria Norte', 'Av. Insurgentes Norte 456, Ciudad de México', '555-234-5678', 19.4426, -99.1432, 'Lunes a Viernes: 8:00 - 20:00\nSábado y Domingo: 9:00 - 15:00'),
('Veterinaria Sur', 'Av. Insurgentes Sur 789, Ciudad de México', '555-345-6789', 19.4226, -99.1232, 'Lunes a Domingo: 24 horas'); 