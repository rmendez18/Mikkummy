-- Verificar si la columna existe
SET @column_exists = (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_NAME = 'messages_chat'
    AND COLUMN_NAME = 'is_from_admin'
);

-- Si la columna no existe, agregarla
SET @sql = IF(@column_exists = 0,
    'ALTER TABLE messages_chat ADD COLUMN is_from_admin BOOLEAN DEFAULT FALSE',
    'SELECT "La columna is_from_admin ya existe"'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Crear índice para mejorar el rendimiento
CREATE INDEX IF NOT EXISTS idx_messages_chat_is_from_admin ON messages_chat(is_from_admin); 