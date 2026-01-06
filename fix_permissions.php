<?php
// Directorio de imágenes
$upload_dir = 'uploads/pet_images/';

// Función para obtener el usuario actual
function get_current_user() {
    if (function_exists('posix_getpwuid')) {
        return posix_getpwuid(posix_geteuid())['name'];
    }
    return 'desconocido';
}

echo "=== Verificación de Permisos ===\n";
echo "Usuario actual: " . exec('whoami');
echo "\nGrupo actual: " . exec('groups');
echo "\n\n";

// Verificar si el directorio existe
if (!file_exists($upload_dir)) {
    echo "Creando directorio $upload_dir...\n";
    if (!mkdir($upload_dir, 0777, true)) {
        die("Error: No se pudo crear el directorio $upload_dir\n");
    }
    echo "Directorio creado exitosamente.\n";
}

// Verificar permisos actuales
$perms = fileperms($upload_dir);
echo "Permisos actuales del directorio: " . substr(sprintf('%o', $perms), -4) . "\n";

// Intentar cambiar permisos
echo "Cambiando permisos a 777...\n";
if (!chmod($upload_dir, 0777)) {
    die("Error: No se pudieron cambiar los permisos del directorio\n");
}
echo "Permisos cambiados exitosamente.\n";

// Verificar si el directorio es escribible
if (!is_writable($upload_dir)) {
    die("Error: El directorio aún no es escribible después de cambiar los permisos\n");
}
echo "El directorio es escribible.\n";

// Crear un archivo de prueba
$test_file = $upload_dir . 'test.txt';
echo "Creando archivo de prueba...\n";
if (file_put_contents($test_file, 'test') === false) {
    die("Error: No se pudo escribir en el directorio\n");
}
echo "Archivo de prueba creado exitosamente.\n";

// Eliminar el archivo de prueba
echo "Eliminando archivo de prueba...\n";
unlink($test_file);
echo "Archivo de prueba eliminado.\n";

echo "\n=== Resumen ===\n";
echo "Directorio: $upload_dir\n";
echo "Permisos finales: " . substr(sprintf('%o', fileperms($upload_dir)), -4) . "\n";
echo "Usuario: " . get_current_user() . "\n";
echo "Estado: OK\n";

echo "\nVerificación completada. El directorio está configurado correctamente.\n";
?>