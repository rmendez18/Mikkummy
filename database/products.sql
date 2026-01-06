CREATE TABLE IF NOT EXISTS `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` text,
  `price` decimal(10,2) NOT NULL,
  `image_url` varchar(255) NOT NULL,
  `category` varchar(50) NOT NULL,
  `stock` int(11) NOT NULL DEFAULT '0',
  `rating` decimal(3,2) NOT NULL DEFAULT '0.00',
  `discount` int(11) NOT NULL DEFAULT '0',
  `is_new` tinyint(1) NOT NULL DEFAULT '0',
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insertar algunos productos de ejemplo
INSERT INTO `products` (`name`, `description`, `price`, `image_url`, `category`, `stock`, `rating`, `discount`, `is_new`, `status`) VALUES
('Hoodie Gris', 'Hoodie cómoda y elegante para tu mascota', 18.00, 'images/item1.jpg', 'Ropa', 10, 5.00, 0, 1, 1),
('Comida para Perros', 'Alimento premium para perros adultos', 25.00, 'images/item2.jpg', 'Comida', 15, 4.50, 10, 0, 1),
('Juguete para Gatos', 'Juguete interactivo para gatos', 15.00, 'images/item3.jpg', 'Juguetes', 20, 4.80, 0, 1, 1); 