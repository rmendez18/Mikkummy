-- Agregar columna status a la tabla veterinarios
ALTER TABLE veterinarios ADD COLUMN status TINYINT(1) DEFAULT 1 COMMENT '1 = Activo, 0 = Inactivo';

-- Actualizar los registros existentes para que todos estén activos por defecto
UPDATE veterinarios SET status = 1 WHERE status IS NULL; 