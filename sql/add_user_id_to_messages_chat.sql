-- Verificar si la columna user_id ya existe
SET @column_exists = (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_NAME = 'messages_chat'
    AND COLUMN_NAME = 'user_id'
);

-- Si la columna no existe, agregarla
SET @sql = IF(@column_exists = 0,
    'ALTER TABLE messages_chat ADD COLUMN user_id INT AFTER id',
    'SELECT "La columna user_id ya existe"'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Agregar la llave foránea si no existe
SET @foreign_key_exists = (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
    WHERE TABLE_NAME = 'messages_chat'
    AND COLUMN_NAME = 'user_id'
    AND REFERENCED_TABLE_NAME = 'users'
);

-- Si la llave foránea no existe, agregarla
SET @sql = IF(@foreign_key_exists = 0,
    'ALTER TABLE messages_chat ADD CONSTRAINT fk_messages_chat_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL',
    'SELECT "La llave foránea ya existe"'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Crear índice para mejorar el rendimiento
CREATE INDEX IF NOT EXISTS idx_messages_chat_user_id ON messages_chat(user_id); 