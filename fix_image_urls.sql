-- Script para corregir las rutas de imágenes en la tabla products
-- Eliminar '../' del inicio de las rutas de imágenes

UPDATE products 
SET image_url = REPLACE(image_url, '../images/products/', 'images/products/')
WHERE image_url LIKE '../images/products/%';

-- Verificar los cambios
SELECT id, name, image_url FROM products WHERE status = 'active';

-- También corregir cualquier ruta que tenga 'images/images/products/'
UPDATE products 
SET image_url = REPLACE(image_url, 'images/images/products/', 'images/products/')
WHERE image_url LIKE 'images/images/products/%';

-- Verificar que no haya rutas duplicadas
SELECT id, name, image_url FROM products 
WHERE image_url LIKE '%images/images/products/%' OR image_url LIKE '../images/products/%'; 