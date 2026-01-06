CREATE TABLE IF NOT EXISTS whatsapp_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type ENUM('sent', 'received', 'error') NOT NULL,
    phone_number VARCHAR(20),
    message TEXT,
    response TEXT,
    created_at DATETIME NOT NULL,
    INDEX idx_type (type),
    INDEX idx_phone (phone_number),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci; 