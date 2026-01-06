-- Crear tabla de pacientes (basada en pets pero con información adicional)
CREATE TABLE IF NOT EXISTS patients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pet_id INT NOT NULL,
    user_id INT NOT NULL,
    patient_code VARCHAR(20) UNIQUE NOT NULL,
    registration_date DATE NOT NULL,
    status ENUM('active', 'inactive', 'deceased') DEFAULT 'active',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (pet_id) REFERENCES pets(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Crear tabla de historial médico detallado
CREATE TABLE IF NOT EXISTS historial (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    veterinarian_id INT NOT NULL,
    consultation_date DATETIME NOT NULL,
    consultation_type ENUM('consultation', 'vaccination', 'surgery', 'emergency', 'follow_up', 'checkup') NOT NULL,
    symptoms TEXT,
    diagnosis TEXT,
    treatment TEXT,
    prescription TEXT,
    notes TEXT,
    next_appointment DATE,
    weight DECIMAL(5,2),
    temperature DECIMAL(4,2),
    blood_pressure VARCHAR(20),
    status ENUM('active', 'completed', 'cancelled') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (veterinarian_id) REFERENCES veterinarians(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insertar datos de ejemplo en patients (basado en pets existentes)
INSERT INTO patients (pet_id, user_id, patient_code, registration_date, status, notes) VALUES
(8, 5, 'PAT-001', '2024-01-15', 'active', 'Mascota muy activa, requiere atención especial'),
(9, 6, 'PAT-002', '2024-01-10', 'active', 'Mascota tranquila, buen comportamiento'),
(10, 7, 'PAT-003', '2024-01-12', 'active', 'Mascota con alergias, requiere dieta especial'),
(11, 8, 'PAT-004', '2024-01-08', 'active', 'Mascota senior, requiere monitoreo regular'),
(12, 9, 'PAT-005', '2024-01-05', 'active', 'Mascota joven, muy energética');

-- Insertar historial médico de ejemplo
INSERT INTO historial (patient_id, veterinarian_id, consultation_date, consultation_type, symptoms, diagnosis, treatment, prescription, notes, weight, temperature, blood_pressure) VALUES
(1, 1, '2025-01-15 10:30:00', 'consultation', 'Fiebre, falta de apetito, letargia', 'Resfriado común con infección respiratoria leve', 'Antibióticos, reposo, hidratación', 'Amoxicilina 250mg cada 8 horas por 7 días', 'Mascota responde bien al tratamiento. Mantener hidratada.', 15.5, 39.2, '120/80'),
(1, 2, '2025-01-22 14:00:00', 'follow_up', 'Mejoría notable, apetito restaurado', 'Recuperación exitosa', 'Continuar con dieta normal', 'Ninguna', 'Mascota completamente recuperada. Continuar con vacunación programada.', 15.8, 38.5, '115/75'),
(2, 2, '2025-01-10 09:15:00', 'vaccination', 'Control rutinario', 'Saludable', 'Vacunación anual', 'Vacuna triple felina', 'Mascota en excelente estado. Programar próxima vacuna en 1 año.', 8.2, 38.1, '110/70'),
(2, 1, '2025-01-18 11:00:00', 'consultation', 'Cojea de la pata trasera derecha', 'Esguince leve en rodilla', 'Reposo y antiinflamatorios', 'Ibuprofeno 100mg cada 12 horas por 5 días', 'Evitar ejercicio intenso por una semana. Aplicar hielo si es necesario.', 8.0, 38.3, '105/65'),
(3, 3, '2025-01-12 16:45:00', 'consultation', 'Vómitos ocasionales, pérdida de apetito', 'Gastritis leve por cambio de dieta', 'Dieta blanda y medicamento', 'Omeprazol 10mg cada 24 horas por 3 días', 'Cambiar a comida especial para estómago sensible. Evitar alimentos grasos.', 12.5, 38.8, '125/85'),
(3, 1, '2025-01-19 10:00:00', 'follow_up', 'Mejoría en apetito, menos vómitos', 'Recuperación de gastritis', 'Continuar con dieta especial', 'Ninguna', 'Mantener dieta especial por 2 semanas más. Revisar en 1 mes.', 12.8, 38.2, '120/80'),
(4, 2, '2025-01-08 13:30:00', 'consultation', 'Pérdida de pelo en parches, picazón', 'Dermatitis alérgica', 'Corticoides tópicos y cambio de dieta', 'Hidrocortisona 1% aplicar 2 veces al día', 'Evitar contacto con alérgenos. Cambiar shampoo hipoalergénico.', 20.0, 38.5, '130/85'),
(4, 3, '2025-01-15 15:00:00', 'follow_up', 'Mejoría en la piel, menos picazón', 'Respuesta positiva al tratamiento', 'Continuar tratamiento tópico', 'Hidrocortisona 1% una vez al día', 'La piel está mejorando. Continuar tratamiento por 1 semana más.', 20.2, 38.1, '125/80'),
(5, 1, '2025-01-05 09:00:00', 'checkup', 'Control rutinario', 'Saludable', 'Vacunación y desparasitación', 'Vacuna contra la rabia y desparasitante', 'Mascota en excelente estado. Programar próxima revisión en 6 meses.', 6.5, 38.0, '110/70');

-- Crear índices para mejorar el rendimiento (solo si no existen)
CREATE INDEX IF NOT EXISTS idx_patients_pet_id ON patients(pet_id);
CREATE INDEX IF NOT EXISTS idx_patients_user_id ON patients(user_id);
CREATE INDEX IF NOT EXISTS idx_patients_status ON patients(status);
CREATE INDEX IF NOT EXISTS idx_historial_patient_id ON historial(patient_id);
CREATE INDEX IF NOT EXISTS idx_historial_veterinarian_id ON historial(veterinarian_id);
CREATE INDEX IF NOT EXISTS idx_historial_consultation_date ON historial(consultation_date);
CREATE INDEX IF NOT EXISTS idx_historial_consultation_type ON historial(consultation_type);
