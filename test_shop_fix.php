<?php
session_start();
require_once 'config/database.php';

echo "<h1>Prueba de Correcciones - Shop.php</h1>";

// Verificar conexión a la base de datos
echo "<h2>1. Verificación de Base de Datos</h2>";
if ($conn) {
    echo "✅ Conexión a la base de datos exitosa<br>";
    
    // Verificar tabla products
    try {
        $stmt = $conn->query("SELECT COUNT(*) as count FROM products WHERE status = 'active'");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "✅ Productos activos: " . $result['count'] . "<br>";
        
        // Mostrar algunos productos con sus imágenes
        $stmt = $conn->query("SELECT id, name, image_url FROM products WHERE status = 'active' LIMIT 3");
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h3>Productos de ejemplo:</h3>";
        foreach ($products as $product) {
            echo "- ID: {$product['id']}, Nombre: {$product['name']}, Imagen: {$product['image_url']}<br>";
        }
    } catch (Exception $e) {
        echo "❌ Error al consultar productos: " . $e->getMessage() . "<br>";
    }
} else {
    echo "❌ Error de conexión a la base de datos<br>";
}

// Verificar archivos de imágenes
echo "<h2>2. Verificación de Imágenes</h2>";
$images_dir = "images/products/";
if (is_dir($images_dir)) {
    echo "✅ Directorio de imágenes existe<br>";
    
    $files = scandir($images_dir);
    $image_files = array_filter($files, function($file) {
        return in_array(pathinfo($file, PATHINFO_EXTENSION), ['jpg', 'jpeg', 'png', 'gif']);
    });
    
    echo "✅ Imágenes encontradas: " . count($image_files) . "<br>";
    
    // Verificar imagen por defecto
    if (file_exists($images_dir . "default-product.jpg")) {
        $size = filesize($images_dir . "default-product.jpg");
        echo "✅ Imagen por defecto existe (tamaño: {$size} bytes)<br>";
    } else {
        echo "❌ Imagen por defecto no existe<br>";
    }
} else {
    echo "❌ Directorio de imágenes no existe<br>";
}

// Verificar archivos JavaScript
echo "<h2>3. Verificación de Archivos JavaScript</h2>";
$js_files = [
    'js/cart.js',
    'get_products.php',
    'get_cart_count.php',
    'ajax/cart_operations.php'
];

foreach ($js_files as $file) {
    if (file_exists($file)) {
        echo "✅ {$file} existe<br>";
    } else {
        echo "❌ {$file} no existe<br>";
    }
}

// Verificar configuración de rutas
echo "<h2>4. Verificación de Rutas</h2>";
$base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]";
$is_localhost = in_array($_SERVER['HTTP_HOST'], ['localhost', '127.0.0.1']);

echo "Host: " . $_SERVER['HTTP_HOST'] . "<br>";
echo "Es localhost: " . ($is_localhost ? 'Sí' : 'No') . "<br>";
echo "URL base: {$base_url}<br>";

if ($is_localhost) {
    $base_url .= '/Mikkummy';
    echo "URL base con directorio: {$base_url}<br>";
}

// Probar función getImageUrl
echo "<h2>5. Prueba de Función getImageUrl</h2>";
function getImageUrl($image_path) {
    global $base_url;
    
    if (empty($image_path)) {
        return $base_url . '/images/products/default-product.jpg';
    }
    
    if (strpos($image_path, 'http') === 0) {
        return $image_path;
    }
    
    $image_path = ltrim($image_path, '/');
    
    if (strpos($image_path, 'images/products/') === 0) {
        return $base_url . '/' . $image_path;
    }
    
    return $base_url . '/images/products/' . $image_path;
}

// Probar con diferentes tipos de rutas
$test_images = [
    '6803d7eabe646_1745082346.jpg',
    'images/products/6803d7eabe646_1745082346.jpg',
    'http://example.com/image.jpg',
    ''
];

foreach ($test_images as $test_image) {
    $url = getImageUrl($test_image);
    echo "getImageUrl('{$test_image}') = {$url}<br>";
}

echo "<h2>6. Prueba de API get_products.php</h2>";
$test_url = $base_url . '/get_products.php';
echo "URL de prueba: {$test_url}<br>";

// Simular una petición AJAX
$context = stream_context_create([
    'http' => [
        'method' => 'GET',
        'header' => 'Content-Type: application/json'
    ]
]);

$response = @file_get_contents($test_url, false, $context);
if ($response !== false) {
    $data = json_decode($response, true);
    if ($data && isset($data['success'])) {
        echo "✅ API get_products.php responde correctamente<br>";
        if (isset($data['products']) && is_array($data['products'])) {
            echo "✅ Productos recibidos: " . count($data['products']) . "<br>";
            
            // Mostrar el primer producto como ejemplo
            if (!empty($data['products'])) {
                $first_product = $data['products'][0];
                echo "<h4>Primer producto:</h4>";
                echo "ID: {$first_product['id']}<br>";
                echo "Nombre: {$first_product['name']}<br>";
                echo "Imagen: {$first_product['image_url']}<br>";
                echo "Precio: \${$first_product['price']}<br>";
            }
        }
    } else {
        echo "❌ API get_products.php no responde correctamente<br>";
        echo "Respuesta: " . htmlspecialchars($response) . "<br>";
    }
} else {
    echo "❌ No se pudo acceder a get_products.php<br>";
}

echo "<h2>7. Instrucciones para Probar</h2>";
echo "<ol>";
echo "<li>Abre <a href='shop.php' target='_blank'>shop.php</a> en una nueva pestaña</li>";
echo "<li>Verifica que las imágenes se muestren correctamente</li>";
echo "<li>Verifica que no haya errores en la consola del navegador</li>";
echo "<li>Prueba agregar productos al carrito</li>";
echo "<li>Verifica que el contador del carrito se actualice</li>";
echo "</ol>";

echo "<h2>8. Posibles Problemas y Soluciones</h2>";
echo "<ul>";
echo "<li><strong>Imágenes no se muestran:</strong> Verifica que las rutas en getImageUrl() sean correctas</li>";
echo "<li><strong>Error de recursión:</strong> Verifica que no haya múltiples definiciones de updateCartCount</li>";
echo "<li><strong>Error 404 en imágenes:</strong> Verifica que las imágenes existan en images/products/</li>";
echo "<li><strong>Error de CORS:</strong> Verifica que el servidor esté configurado correctamente</li>";
echo "</ul>";
?> 
