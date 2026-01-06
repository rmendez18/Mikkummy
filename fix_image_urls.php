<?php
session_start();
require_once 'config/database.php';

echo "<h1>Corrección de Rutas de Imágenes en Base de Datos</h1>";

try {
    // Verificar el estado actual
    echo "<h2>Estado Actual:</h2>";
    $stmt = $conn->query("SELECT id, name, image_url FROM products WHERE status = 'active'");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Nombre</th><th>Ruta Actual</th></tr>";
    foreach ($products as $product) {
        echo "<tr>";
        echo "<td>{$product['id']}</td>";
        echo "<td>{$product['name']}</td>";
        echo "<td>{$product['image_url']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Corregir rutas con '../images/products/'
    echo "<h2>Corrigiendo rutas con '../images/products/':</h2>";
    $stmt = $conn->prepare("UPDATE products SET image_url = REPLACE(image_url, '../images/products/', 'images/products/') WHERE image_url LIKE '../images/products/%'");
    $result = $stmt->execute();
    $affected = $stmt->rowCount();
    echo "Filas afectadas: {$affected}<br>";
    
    // Corregir rutas duplicadas 'images/images/products/'
    echo "<h2>Corrigiendo rutas duplicadas 'images/images/products/':</h2>";
    $stmt = $conn->prepare("UPDATE products SET image_url = REPLACE(image_url, 'images/images/products/', 'images/products/') WHERE image_url LIKE 'images/images/products/%'");
    $result = $stmt->execute();
    $affected = $stmt->rowCount();
    echo "Filas afectadas: {$affected}<br>";
    
    // Verificar el estado después de las correcciones
    echo "<h2>Estado Después de las Correcciones:</h2>";
    $stmt = $conn->query("SELECT id, name, image_url FROM products WHERE status = 'active'");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Nombre</th><th>Ruta Corregida</th><th>¿Existe Archivo?</th></tr>";
    foreach ($products as $product) {
        $file_exists = file_exists($product['image_url']) ? 'Sí' : 'No';
        echo "<tr>";
        echo "<td>{$product['id']}</td>";
        echo "<td>{$product['name']}</td>";
        echo "<td>{$product['image_url']}</td>";
        echo "<td>{$file_exists}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Verificar que no queden rutas problemáticas
    echo "<h2>Verificación Final:</h2>";
    $stmt = $conn->query("SELECT COUNT(*) as count FROM products WHERE image_url LIKE '%images/images/products/%' OR image_url LIKE '../images/products/%'");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result['count'] == 0) {
        echo "✅ No se encontraron rutas problemáticas<br>";
    } else {
        echo "❌ Se encontraron {$result['count']} rutas problemáticas<br>";
    }
    
    echo "<h2>Próximos Pasos:</h2>";
    echo "<ol>";
    echo "<li>Recarga la página shop.php en el navegador</li>";
    echo "<li>Verifica que las imágenes se muestren correctamente</li>";
    echo "<li>Confirma que no haya errores 404 en la consola</li>";
    echo "</ol>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?> 