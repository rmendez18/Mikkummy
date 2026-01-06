-- Verificar si la columna status existe
SELECT COUNT(*) FROM information_schema.COLUMNS 
WHERE TABLE_SCHEMA = 'waggy_db' 
AND TABLE_NAME = 'veterinarios' 
AND COLUMN_NAME = 'status';

-- Si no existe, agregar la columna
ALTER TABLE veterinarios ADD COLUMN IF NOT EXISTS status TINYINT(1) DEFAULT 1 COMMENT '1 = Activo, 0 = Inactivo';

-- Mostrar la estructura actual de la tabla
DESCRIBE veterinarios; 