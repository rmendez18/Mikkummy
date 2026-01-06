-- Agregar columna is_from_user si no existe
ALTER TABLE messages_chat
ADD COLUMN IF NOT EXISTS is_from_user BOOLEAN DEFAULT TRUE;

-- Crear índice para mejorar el rendimiento
CREATE INDEX IF NOT EXISTS idx_messages_chat_is_from_user ON messages_chat(is_from_user); 