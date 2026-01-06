-- Crear tabla de citas para veterinarios
CREATE TABLE IF NOT EXISTS appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    veterinarian_id INT NOT NULL,
    pet_id INT NOT NULL,
    appointment_date DATETIME NOT NULL,
    reason TEXT,
    notes TEXT,
    status ENUM('scheduled', 'confirmed', 'in_progress', 'completed', 'cancelled') DEFAULT 'scheduled',
    appointment_type ENUM('consultation', 'vaccination', 'surgery', 'emergency', 'follow_up') DEFAULT 'consultation',
    duration_minutes INT DEFAULT 30,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (veterinarian_id) REFERENCES veterinarians(id) ON DELETE CASCADE,
    FOREIGN KEY (pet_id) REFERENCES pets(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insertar algunas citas de ejemplo
INSERT INTO appointments (veterinarian_id, pet_id, appointment_date, reason, notes, status, appointment_type, duration_minutes) VALUES
(1, 8, '2025-01-20 10:00:00', 'Control rutinario', 'Mascota en buen estado general', 'confirmed', 'consultation', 30),
(1, 9, '2025-01-20 14:30:00', 'Vacunación anual', 'Aplicar vacuna triple felina', 'scheduled', 'vaccination', 45),
(2, 10, '2025-01-21 09:00:00', 'Revisión post-operatoria', 'Verificar evolución de la cirugía', 'scheduled', 'follow_up', 60),
(2, 8, '2025-01-21 11:00:00', 'Consulta por cojera', 'Mascota cojea de la pata trasera', 'scheduled', 'consultation', 45),
(3, 9, '2025-01-22 15:00:00', 'Esterilización', 'Cirugía de esterilización programada', 'scheduled', 'surgery', 120);
