-- Agregar columna de edad
ALTER TABLE users
ADD COLUMN age INT AFTER gender;

-- Agregar columna de foto de perfil
ALTER TABLE users
ADD COLUMN profile_image VARCHAR(255) AFTER age; 