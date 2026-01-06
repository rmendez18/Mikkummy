-- Eliminar la columna existente
ALTER TABLE users DROP COLUMN gender;

-- Crear la nueva columna con el tipo ENUM
ALTER TABLE users ADD COLUMN gender ENUM('M', 'F') NOT NULL DEFAULT 'M'; 