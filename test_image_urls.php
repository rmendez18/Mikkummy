<?php
session_start();
require_once 'config/database.php';

echo "<h1>Prueba de URLs de Imágenes</h1>";

// Simular la función getImageUrl de PHP
function getImageUrl($image_path) {
    global $base_url;
    
    if (empty($image_path)) {
        return $base_url . '/images/products/default-product.jpg';
    }
    
    // Si la imagen ya tiene una URL completa, devolverla tal cual
    if (strpos($image_path, 'http') === 0) {
        return $image_path;
    }
    
    // Limpiar la ruta de la imagen
    $image_path = ltrim($image_path, '/');
    
    // Si la imagen ya incluye 'images/products/', devolverla tal cual
    if (strpos($image_path, 'images/products/') === 0) {
        return $base_url . '/' . $image_path;
    }
    
    // Por defecto, asumir que es solo el nombre del archivo
    return $base_url . '/images/products/' . $image_path;
}

// Probar diferentes tipos de rutas
echo "<h2>Pruebas de Función PHP getImageUrl:</h2>";
$test_cases = [
    '6803d7eabe646_1745082346.jpg',
    'images/products/6803d7eabe646_1745082346.jpg',
    'http://example.com/image.jpg',
    ''
];

foreach ($test_cases as $test_case) {
    $result = getImageUrl($test_case);
    echo "getImageUrl('{$test_case}') = {$result}<br>";
}

// Probar con datos reales de la base de datos
echo "<h2>Pruebas con Datos Reales:</h2>";
try {
    $stmt = $conn->query("SELECT id, name, image_url FROM products WHERE status = 'active' LIMIT 5");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($products as $product) {
        echo "<h3>Producto ID: {$product['id']} - {$product['name']}</h3>";
        echo "image_url en BD: {$product['image_url']}<br>";
        
        // Simular el procesamiento de get_products.php
        $base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]";
        $base_path = dirname($_SERVER['PHP_SELF']);
        $base_url .= $base_path !== '/' ? $base_path : '';
        
        if (!empty($product['image_url'])) {
            if (strpos($product['image_url'], 'http') !== 0) {
                // Si la imagen ya incluye 'images/products/', no agregar la ruta nuevamente
                if (strpos($product['image_url'], 'images/products/') === 0) {
                    $final_url = $base_url . '/' . $product['image_url'];
                } else {
                    // Si es solo el nombre del archivo, agregar la ruta completa
                    $final_url = $base_url . '/images/products/' . $product['image_url'];
                }
            } else {
                $final_url = $product['image_url'];
            }
        } else {
            $final_url = $base_url . '/images/products/default-product.jpg';
        }
        
        echo "URL final: {$final_url}<br>";
        echo "¿Existe archivo? " . (file_exists(str_replace($base_url, '.', $final_url)) ? 'Sí' : 'No') . "<br><br>";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}

// Probar la API get_products.php
echo "<h2>Prueba de API get_products.php:</h2>";
$api_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]" . $_SERVER['REQUEST_URI'];
$api_url = str_replace('test_image_urls.php', 'get_products.php', $api_url);

echo "URL de la API: {$api_url}<br>";

$context = stream_context_create([
    'http' => [
        'method' => 'GET',
        'header' => 'Content-Type: application/json'
    ]
]);

$response = @file_get_contents($api_url, false, $context);
if ($response !== false) {
    $data = json_decode($response, true);
    if ($data && isset($data['success']) && $data['success']) {
        echo "✅ API responde correctamente<br>";
        if (isset($data['products']) && is_array($data['products'])) {
            echo "Productos recibidos: " . count($data['products']) . "<br>";
            
            // Mostrar las URLs de las primeras 3 imágenes
            $max_products = 3;
            $product_count = count($data['products']);
            $limit = ($max_products < $product_count) ? $max_products : $product_count;
            
            for ($i = 0; $i < $limit; $i++) {
                $product = $data['products'][$i];
                echo "<h4>Producto " . ($i + 1) . ": {$product['name']}</h4>";
                echo "image_url: {$product['image_url']}<br>";
                
                // Verificar si la URL es accesible
                $image_path = str_replace($base_url, '.', $product['image_url']);
                echo "Ruta local: {$image_path}<br>";
                echo "¿Existe? " . (file_exists($image_path) ? 'Sí' : 'No') . "<br><br>";
            }
        }
    } else {
        echo "❌ API no responde correctamente<br>";
        echo "Respuesta: " . htmlspecialchars($response) . "<br>";
    }
} else {
    echo "❌ No se pudo acceder a la API<br>";
}

echo "<h2>Instrucciones para Corregir:</h2>";
echo "<ol>";
echo "<li>Verifica que las URLs no tengan rutas duplicadas (ej: images/images/products/)</li>";
echo "<li>Asegúrate de que get_products.php maneje correctamente las rutas de imágenes</li>";
echo "<li>Verifica que la función JavaScript getImageUrl no procese URLs que ya están completas</li>";
echo "<li>Confirma que las imágenes existan en el directorio images/products/</li>";
echo "</ol>";
?> 