<?php
require_once 'config/database.php';

try {
    // Crear la tabla medical_history si no existe
    $sql = "CREATE TABLE IF NOT EXISTS medical_history (
        id INT AUTO_INCREMENT PRIMARY KEY,
        pet_id INT NOT NULL,
        date DATE NOT NULL,
        veterinarian VARCHAR(100) NOT NULL,
        diagnosis TEXT NOT NULL,
        treatment TEXT NOT NULL,
        status ENUM('completed', 'in_progress') NOT NULL DEFAULT 'in_progress',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (pet_id) REFERENCES pets(id) ON DELETE CASCADE
    )";
    
    $conn->exec($sql);
    echo "Tabla medical_history creada correctamente";
    
    // Insertar algunos datos de ejemplo
    $stmt = $conn->prepare("SELECT id FROM pets LIMIT 1");
    $stmt->execute();
    $pet = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($pet) {
        $pet_id = $pet['id'];
        
        // Insertar registros de ejemplo
        $stmt = $conn->prepare("INSERT INTO medical_history (pet_id, date, veterinarian, diagnosis, treatment, status) VALUES 
            (?, '2023-01-15', 'Dr. Juan Pérez', 'Control de rutina', 'Vacunación anual', 'completed'),
            (?, '2023-03-20', 'Dra. María González', 'Dermatitis alérgica', 'Antihistamínicos y champú especial', 'completed'),
            (?, '2023-06-10', 'Dr. Carlos Rodríguez', 'Control dental', 'Limpieza dental y extracción de diente', 'completed'),
            (?, '2023-09-05', 'Dra. Ana Martínez', 'Control de peso', 'Plan de alimentación', 'in_progress')
        ");
        
        $stmt->execute([$pet_id, $pet_id, $pet_id, $pet_id]);
        echo "<br>Datos de ejemplo insertados correctamente";
    }
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?> 