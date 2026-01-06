<?php
// Directorio de imágenes
$upload_dir = 'uploads/pet_images/';

// Verificar si el directorio existe
if (!file_exists($upload_dir)) {
    // Intentar crear el directorio
    if (!mkdir($upload_dir, 0777, true)) {
        die("Error: No se pudo crear el directorio $upload_dir");
    }
    echo "Directorio creado exitosamente.\n";
}

// Verificar permisos actuales
$perms = fileperms($upload_dir);
echo "Permisos actuales del directorio: " . substr(sprintf('%o', $perms), -4) . "\n";

// Intentar cambiar permisos
if (!chmod($upload_dir, 0777)) {
    die("Error: No se pudieron cambiar los permisos del directorio");
}
echo "Permisos cambiados exitosamente a 777.\n";

// Verificar si el directorio es escribible
if (!is_writable($upload_dir)) {
    die("Error: El directorio aún no es escribible después de cambiar los permisos");
}
echo "El directorio es escribible.\n";

// Crear un archivo de prueba
$test_file = $upload_dir . 'test.txt';
if (file_put_contents($test_file, 'test') === false) {
    die("Error: No se pudo escribir en el directorio");
}
echo "Archivo de prueba creado exitosamente.\n";

// Eliminar el archivo de prueba
unlink($test_file);
echo "Archivo de prueba eliminado.\n";

echo "Verificación completada. El directorio está configurado correctamente.\n";
?> 