-- Agregar columnas de dirección a la tabla users
ALTER TABLE users
ADD COLUMN city VARCHAR(100) AFTER gender,
ADD COLUMN state VARCHAR(100) AFTER city,
ADD COLUMN country VARCHAR(100) AFTER state,
ADD COLUMN postal_code VARCHAR(20) AFTER country; 