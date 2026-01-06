-- Eliminar la restricción de clave foránea existente
ALTER TABLE cart DROP FOREIGN KEY cart_ibfk_2;

-- Eliminar el índice de product_id
ALTER TABLE cart DROP INDEX product_id;

-- Agregar un índice simple para product_id (sin restricción de clave foránea)
ALTER TABLE cart ADD INDEX idx_product_id (product_id);

-- Comentario: La validación de integridad se hará a nivel de aplicación
-- ya que product_id puede referenciar tanto products como memberships
-- dependiendo del valor de item_type
