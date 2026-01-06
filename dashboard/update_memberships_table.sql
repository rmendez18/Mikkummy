ALTER TABLE memberships
ADD COLUMN pet_size ENUM('miniatura', 'pequeña', 'mediana', 'grande', 'gigante') NOT NULL DEFAULT 'mediana';

-- Actualizar las membresías existentes
UPDATE memberships SET pet_size = 'mediana' WHERE pet_size IS NULL; 