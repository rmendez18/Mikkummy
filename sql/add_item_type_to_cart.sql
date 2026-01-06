-- Agregar columna item_type a la tabla cart para distinguir entre productos y membresías
ALTER TABLE cart ADD COLUMN IF NOT EXISTS item_type ENUM('product', 'membership') DEFAULT 'product' AFTER quantity;

-- Actualizar registros existentes para que sean de tipo 'product'
UPDATE cart SET item_type = 'product' WHERE item_type IS NULL OR item_type = '';

-- Agregar índice para mejorar el rendimiento de consultas
CREATE INDEX IF NOT EXISTS idx_cart_user_item_type ON cart(user_id, item_type);
