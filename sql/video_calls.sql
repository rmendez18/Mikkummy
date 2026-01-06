-- Tabla para las video llamadas
CREATE TABLE IF NOT EXISTS video_calls (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    vet_id INT NOT NULL,
    offer TEXT,
    answer TEXT,
    status ENUM('pending', 'active', 'ended') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (vet_id) REFERENCES veterinarians(id)
);

-- Tabla para los candidatos ICE
CREATE TABLE IF NOT EXISTS ice_candidates (
    id INT PRIMARY KEY AUTO_INCREMENT,
    call_id INT NOT NULL,
    candidate TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (call_id) REFERENCES video_calls(id)
); 