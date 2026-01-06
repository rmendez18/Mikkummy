-- Agregar campo order_type a la tabla orders en waggy_db
USE waggy_db;

-- Agregar la columna order_type si no existe
ALTER TABLE orders 
ADD COLUMN order_type ENUM('cart', 'direct') DEFAULT 'cart' 
AFTER shipping_address;

-- Actualizar registros existentes para que sean de tipo 'cart'
UPDATE orders SET order_type = 'cart' WHERE order_type IS NULL; 