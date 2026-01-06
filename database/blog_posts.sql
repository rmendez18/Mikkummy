-- Crear la tabla blog_posts
CREATE TABLE IF NOT EXISTS `blog_posts` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `title` varchar(255) NOT NULL,
    `slug` varchar(255) NOT NULL,
    `content` text NOT NULL,
    `excerpt` text,
    `image_url` varchar(255),
    `author_id` int(11) NOT NULL,
    `category` varchar(50) NOT NULL,
    `tags` varchar(255),
    `status` tinyint(1) NOT NULL DEFAULT '1',
    `views` int(11) NOT NULL DEFAULT '0',
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `slug` (`slug`),
    KEY `author_id` (`author_id`),
    CONSTRAINT `blog_posts_ibfk_1` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insertar algunos posts de ejemplo
INSERT INTO `blog_posts` (`title`, `slug`, `content`, `excerpt`, `image_url`, `author_id`, `category`, `tags`, `status`, `views`) VALUES
('Cuidados básicos para tu mascota', 'cuidados-basicos-para-tu-mascota', 'Contenido completo del post sobre cuidados básicos...', 'Aprende los cuidados básicos que tu mascota necesita para una vida saludable.', 'images/blog1.jpg', 1, 'Cuidados', 'cuidados, mascotas, salud', 1, 0),
('Alimentación saludable para perros', 'alimentacion-saludable-para-perros', 'Contenido completo del post sobre alimentación...', 'Descubre los mejores alimentos y hábitos alimenticios para tu perro.', 'images/blog2.jpg', 1, 'Alimentación', 'alimentación, perros, nutrición', 1, 0),
('Juguetes recomendados para gatos', 'juguetes-recomendados-para-gatos', 'Contenido completo del post sobre juguetes...', 'Encuentra los juguetes más divertidos y seguros para tu gato.', 'images/blog3.jpg', 1, 'Juguetes', 'juguetes, gatos, entretenimiento', 1, 0); 