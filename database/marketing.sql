-- Crear tabla marketing
CREATE TABLE IF NOT EXISTS marketing (
    id INT AUTO_INCREMENT PRIMARY KEY,
    campaign_name VARCHAR(255) NOT NULL,
    campaign_type ENUM('email', 'sms', 'social_media', 'push_notification') NOT NULL,
    subject VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    recipient_type ENUM('all_users', 'active_users', 'inactive_users', 'specific_users') NOT NULL,
    recipient_ids TEXT,
    scheduled_date DATETIME NOT NULL,
    status ENUM('scheduled', 'sent', 'failed') DEFAULT 'scheduled',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Crear tabla para campañas de redes sociales
CREATE TABLE IF NOT EXISTS social_media_campaigns (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    platform ENUM('facebook', 'instagram', 'tiktok') NOT NULL,
    description TEXT NOT NULL,
    tags TEXT,
    media_type ENUM('image', 'text') NOT NULL,
    media_url TEXT,
    background_type ENUM('paw_prints', 'solid', 'gradient') DEFAULT 'paw_prints',
    status ENUM('draft', 'scheduled', 'published', 'failed') DEFAULT 'draft',
    scheduled_date DATETIME,
    published_date DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insertar datos de ejemplo
INSERT INTO marketing (campaign_name, campaign_type, subject, content, recipient_type, scheduled_date) VALUES
('Bienvenida a Waggy', 'email', '¡Bienvenido a Waggy!', 'Gracias por unirte a nuestra comunidad de amantes de mascotas...', 'all_users', NOW()),
('Descuento en Productos', 'email', '¡Ofertas Especiales!', 'Disfruta de descuentos exclusivos en nuestros productos...', 'active_users', NOW()),
('Nuevos Servicios', 'social_media', 'Nuevos Servicios Disponibles', 'Conoce nuestros nuevos servicios para mascotas...', 'all_users', NOW()),
('Recordatorio de Vacunación', 'push_notification', 'Vacunación Pendiente', 'Tu mascota necesita actualizar sus vacunas...', 'specific_users', NOW()); 