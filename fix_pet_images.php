<?php
require_once 'config/database.php';

try {
    // Obtener todas las mascotas con fotos
    $stmt = $conn->prepare("SELECT id, photo FROM pets WHERE photo IS NOT NULL");
    $stmt->execute();
    $pets = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($pets as $pet) {
        // Extraer solo el nombre del archivo de la ruta completa
        $filename = basename($pet['photo']);
        
        // Actualizar la ruta en la base de datos
        $stmt = $conn->prepare("UPDATE pets SET photo = ? WHERE id = ?");
        $stmt->execute([$filename, $pet['id']]);
        
        // Mover el archivo si existe
        $old_path = $pet['photo'];
        $new_path = 'uploads/pet_images/' . $filename;
        
        if (file_exists($old_path)) {
            // Crear el directorio si no existe
            if (!file_exists('uploads/pet_images/')) {
                mkdir('uploads/pet_images/', 0777, true);
            }
            
            // Mover el archivo
            rename($old_path, $new_path);
        }
    }
    
    echo "Rutas de imágenes corregidas correctamente";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?> 