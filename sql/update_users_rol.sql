-- Modificar la tabla users para agregar la columna rol
ALTER TABLE users ADD COLUMN rol INT DEFAULT 2;

-- Actualizar los roles existentes
UPDATE users SET rol = 1 WHERE email = 'rmendez.wits@gmail.com'; -- Admin
UPDATE users SET rol = 2 WHERE rol IS NULL; -- Usuario normal por defecto

-- Agregar comentarios para los roles
-- 1 = admin
-- 2 = usuario_normal
-- 3 = veterinario
-- 4 = proveedor 