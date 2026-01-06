-- Agregar columna email_verified a la tabla users
ALTER TABLE users ADD COLUMN email_verified TINYINT(1) NOT NULL DEFAULT 0;

-- Agregar columna token_expiry a la tabla users
ALTER TABLE users ADD COLUMN token_expiry DATETIME NULL; 