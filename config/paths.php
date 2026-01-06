<?php
// Definir la URL base del sitio
$base_url = '';

// Detectar si estamos en desarrollo o producción
$is_localhost = in_array($_SERVER['SERVER_NAME'], ['localhost', '127.0.0.1']);
$protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
$base_url = $protocol . '://' . $_SERVER['HTTP_HOST'];

if ($is_localhost) {
    $base_url .= '/Mikkummy';
}

$app_env = getenv('APP_ENV');
if (!$app_env) {
    $app_env = $is_localhost ? 'development' : 'production';
}

// Función para obtener la ruta completa de una imagen
function get_image_path($image_path) {
    global $base_url;
    
    try {
        // Si la imagen ya es una URL completa, retornarla tal cual
        if (strpos($image_path, 'http') === 0) {
            return $image_path;
        }
        
        // Limpiar la ruta de la imagen
        $image_path = ltrim($image_path, '/');
        
        // Si la imagen está en la carpeta images, usar la ruta base
        if (strpos($image_path, 'images/') === 0) {
            return $base_url . '/' . $image_path;
        }
        
        // Si la imagen está en uploads, usar la ruta base
        if (strpos($image_path, 'uploads/') === 0) {
            return $base_url . '/' . $image_path;
        }
        
        // Por defecto, asumir que está en la carpeta images
        return $base_url . '/images/' . $image_path;
    } catch (Exception $e) {
        error_log("Error en get_image_path: " . $e->getMessage());
        return $base_url . '/images/default-product.jpg';
    }
}

// Función para obtener la URL base
function get_base_url() {
    global $base_url;
    return $base_url;
}

function get_app_env() {
    global $app_env;
    return $app_env;
}
?> 
