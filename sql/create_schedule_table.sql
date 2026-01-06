-- Crear tabla de horarios para veterinarios
CREATE TABLE IF NOT EXISTS schedule (
    id INT AUTO_INCREMENT PRIMARY KEY,
    veterinarian_id INT NOT NULL,
    day_of_week ENUM('monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday') NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    is_available BOOLEAN DEFAULT TRUE,
    max_appointments INT DEFAULT 10,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (veterinarian_id) REFERENCES veterinarians(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insertar horarios de ejemplo para los veterinarios
INSERT INTO schedule (veterinarian_id, day_of_week, start_time, end_time, is_available, max_appointments, notes) VALUES
-- Dr. Juan Pérez (ID: 1)
(1, 'monday', '09:00:00', '17:00:00', TRUE, 15, 'Horario regular'),
(1, 'tuesday', '09:00:00', '17:00:00', TRUE, 15, 'Horario regular'),
(1, 'wednesday', '09:00:00', '17:00:00', TRUE, 15, 'Horario regular'),
(1, 'thursday', '09:00:00', '17:00:00', TRUE, 15, 'Horario regular'),
(1, 'friday', '09:00:00', '17:00:00', TRUE, 15, 'Horario regular'),
(1, 'saturday', '09:00:00', '13:00:00', TRUE, 8, 'Medio día'),
(1, 'sunday', '10:00:00', '14:00:00', FALSE, 0, 'Cerrado'),

-- Dra. María García (ID: 2)
(2, 'monday', '08:00:00', '16:00:00', TRUE, 12, 'Horario matutino'),
(2, 'tuesday', '08:00:00', '16:00:00', TRUE, 12, 'Horario matutino'),
(2, 'wednesday', '08:00:00', '16:00:00', TRUE, 12, 'Horario matutino'),
(2, 'thursday', '08:00:00', '16:00:00', TRUE, 12, 'Horario matutino'),
(2, 'friday', '08:00:00', '16:00:00', TRUE, 12, 'Horario matutino'),
(2, 'saturday', '09:00:00', '15:00:00', TRUE, 10, 'Horario extendido'),
(2, 'sunday', '10:00:00', '16:00:00', TRUE, 8, 'Horario dominical'),

-- Dr. Carlos López (ID: 3)
(3, 'monday', '10:00:00', '18:00:00', TRUE, 10, 'Horario vespertino'),
(3, 'tuesday', '10:00:00', '18:00:00', TRUE, 10, 'Horario vespertino'),
(3, 'wednesday', '10:00:00', '18:00:00', TRUE, 10, 'Horario vespertino'),
(3, 'thursday', '10:00:00', '18:00:00', TRUE, 10, 'Horario vespertino'),
(3, 'friday', '10:00:00', '18:00:00', TRUE, 10, 'Horario vespertino'),
(3, 'saturday', '08:00:00', '14:00:00', TRUE, 8, 'Horario sabatino'),
(3, 'sunday', '09:00:00', '13:00:00', FALSE, 0, 'Descanso');
