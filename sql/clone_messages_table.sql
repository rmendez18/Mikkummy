-- Crear la nueva tabla messages_chat con la misma estructura que messages
CREATE TABLE messages_chat (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    message TEXT NOT NULL,
    is_from_user BOOLEAN DEFAULT TRUE,
    status ENUM('pending', 'read', 'replied') DEFAULT 'pending',
    created_at DATETIME NOT NULL,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Copiar los datos de messages a messages_chat
INSERT INTO messages_chat (user_id, message, is_from_user, status, created_at, updated_at)
SELECT user_id, message, is_from_user, status, created_at, updated_at
FROM messages;

-- Crear índices para mejorar el rendimiento
CREATE INDEX idx_messages_chat_user_id ON messages_chat(user_id);
CREATE INDEX idx_messages_chat_created_at ON messages_chat(created_at);
CREATE INDEX idx_messages_chat_status ON messages_chat(status); 