-- Crear tabla de historial médico de mascotas
CREATE TABLE IF NOT EXISTS medical_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pet_id INT NOT NULL,
    veterinarian_id INT NOT NULL,
    consultation_date DATETIME NOT NULL,
    symptoms TEXT,
    diagnosis TEXT,
    treatment TEXT,
    prescription TEXT,
    notes TEXT,
    next_appointment DATE,
    status ENUM('active', 'completed', 'cancelled') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (pet_id) REFERENCES pets(id) ON DELETE CASCADE,
    FOREIGN KEY (veterinarian_id) REFERENCES veterinarians(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insertar algunos registros de ejemplo
INSERT INTO medical_records (pet_id, veterinarian_id, consultation_date, symptoms, diagnosis, treatment, prescription, notes, next_appointment) VALUES
(8, 1, '2025-01-15 10:30:00', 'Fiebre, falta de apetito', 'Resfriado común', 'Antibióticos y reposo', 'Amoxicilina 250mg cada 8 horas por 7 días', 'Mascota responde bien al tratamiento', '2025-01-22'),
(9, 2, '2025-01-10 14:00:00', 'Cojea de la pata trasera derecha', 'Esguince leve', 'Reposo y antiinflamatorios', 'Ibuprofeno 100mg cada 12 horas por 5 días', 'Evitar ejercicio intenso por una semana', '2025-01-17'),
(10, 1, '2025-01-12 09:15:00', 'Vómitos ocasionales', 'Gastritis leve', 'Dieta blanda y medicamento', 'Omeprazol 10mg cada 24 horas por 3 días', 'Cambiar a comida especial para estómago sensible', '2025-01-19'),
(8, 3, '2025-01-08 16:45:00', 'Pérdida de pelo en parches', 'Dermatitis alérgica', 'Corticoides tópicos', 'Hidrocortisona 1% aplicar 2 veces al día', 'Evitar contacto con alérgenos', '2025-01-15'),
(9, 2, '2025-01-05 11:20:00', 'Control rutinario', 'Saludable', 'Vacunación anual', 'Vacuna triple felina', 'Mascota en excelente estado de salud', '2025-01-12');
