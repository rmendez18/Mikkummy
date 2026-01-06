-- Verificar si la tabla existe
DROP TABLE IF EXISTS messages_chat;

-- Crear la tabla messages_chat con la estructura correcta
CREATE TABLE messages_chat (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    message TEXT NOT NULL,
    status ENUM('pending', 'read', 'replied') DEFAULT 'pending',
    created_at DATETIME NOT NULL,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Crear índices para mejorar el rendimiento
CREATE INDEX idx_messages_chat_user_id ON messages_chat(user_id);
CREATE INDEX idx_messages_chat_created_at ON messages_chat(created_at);
CREATE INDEX idx_messages_chat_status ON messages_chat(status); 