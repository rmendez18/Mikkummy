<?php
/**
 * Archivo de prueba para verificar el funcionamiento del carrito en producción
 * Este archivo simula las operaciones del carrito y verifica la conectividad
 */

require_once 'config/database.php';

echo "<!DOCTYPE html>";
echo "<html lang='es'>";
echo "<head>";
echo "<meta charset='UTF-8'>";
echo "<meta name='viewport' content='width=device-width, initial-scale=1.0'>";
echo "<title>Prueba - Carrito en Producción</title>";
echo "<style>";
echo "body { font-family: Arial, sans-serif; margin: 20px; }";
echo ".test-section { background: #f5f5f5; padding: 20px; margin: 20px 0; border-radius: 8px; }";
echo ".success { color: green; font-weight: bold; }";
echo ".error { color: red; font-weight: bold; }";
echo ".info { color: blue; font-weight: bold; }";
echo ".warning { color: orange; font-weight: bold; }";
echo "</style>";
echo "</head>";
echo "<body>";

echo "<h1>🧪 Prueba - Carrito en Producción</h1>";

// 1. Verificar conexión a la base de datos
echo "<div class='test-section'>";
echo "<h2>1. Verificación de Conexión a Base de Datos</h2>";
try {
    global $conn;
    if ($conn) {
        echo "<p class='success'>✅ Conexión a la base de datos exitosa</p>";
        
        // Verificar que las tablas necesarias existen
        $tables = ['cart', 'products', 'users'];
        foreach ($tables as $table) {
            $stmt = $conn->query("SHOW TABLES LIKE '$table'");
            if ($stmt->rowCount() > 0) {
                echo "<p class='success'>✅ Tabla '$table' existe</p>";
            } else {
                echo "<p class='error'>❌ Tabla '$table' no existe</p>";
            }
        }
    } else {
        echo "<p class='error'>❌ Error: No se pudo conectar a la base de datos</p>";
    }
} catch (Exception $e) {
    echo "<p class='error'>❌ Error de conexión: " . $e->getMessage() . "</p>";
}
echo "</div>";

// 2. Verificar archivos necesarios
echo "<div class='test-section'>";
echo "<h2>2. Verificación de Archivos Necesarios</h2>";
$files = [
    'ajax/cart_operations.php',
    'js/cart.js',
    'includes/cart_sidebar.php',
    'includes/cart_counter.php',
    'images/default-product.jpg'
];

foreach ($files as $file) {
    if (file_exists($file)) {
        echo "<p class='success'>✅ $file existe</p>";
    } else {
        echo "<p class='error'>❌ $file no existe</p>";
    }
}
echo "</div>";

// 3. Verificar estructura de la tabla cart
echo "<div class='test-section'>";
echo "<h2>3. Estructura de la Tabla Cart</h2>";
try {
    $stmt = $conn->query("DESCRIBE cart");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p class='info'>📋 Columnas de la tabla cart:</p>";
    echo "<ul>";
    foreach ($columns as $column) {
        echo "<li><strong>{$column['Field']}</strong> - {$column['Type']} ({$column['Null']})</li>";
    }
    echo "</ul>";
} catch (Exception $e) {
    echo "<p class='error'>❌ Error al verificar estructura: " . $e->getMessage() . "</p>";
}
echo "</div>";

// 4. Verificar productos disponibles
echo "<div class='test-section'>";
echo "<h2>4. Productos Disponibles</h2>";
try {
    $stmt = $conn->query("SELECT COUNT(*) as total FROM products WHERE active = 1");
    $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    echo "<p class='info'>📊 Total de productos activos: <strong>$total</strong></p>";
    
    if ($total > 0) {
        echo "<p class='success'>✅ Hay productos disponibles para agregar al carrito</p>";
        
        // Mostrar algunos productos de ejemplo
        $stmt = $conn->query("SELECT id, name, price, image_url FROM products WHERE active = 1 LIMIT 3");
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h4>Productos de ejemplo:</h4>";
        foreach ($products as $product) {
            echo "<div style='border: 1px solid #ddd; padding: 10px; margin: 10px 0; border-radius: 4px;'>";
            echo "<p><strong>ID:</strong> {$product['id']}</p>";
            echo "<p><strong>Nombre:</strong> {$product['name']}</p>";
            echo "<p><strong>Precio:</strong> $" . number_format($product['price'], 2) . "</p>";
            echo "<p><strong>Imagen:</strong> " . ($product['image_url'] ?: 'Sin imagen') . "</p>";
            echo "</div>";
        }
    } else {
        echo "<p class='warning'>⚠️ No hay productos activos disponibles</p>";
    }
} catch (Exception $e) {
    echo "<p class='error'>❌ Error al verificar productos: " . $e->getMessage() . "</p>";
}
echo "</div>";

// 5. Verificar configuración de producción
echo "<div class='test-section'>";
echo "<h2>5. Configuración de Producción</h2>";
$is_localhost = in_array($_SERVER['HTTP_HOST'], ['localhost', '127.0.0.1']);
$base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]";

echo "<p><strong>Host:</strong> " . $_SERVER['HTTP_HOST'] . "</p>";
echo "<p><strong>Base URL:</strong> $base_url</p>";
echo "<p><strong>Es localhost:</strong> " . ($is_localhost ? 'Sí' : 'No') . "</p>";

if (!$is_localhost) {
    echo "<p class='success'>✅ Ejecutando en modo producción</p>";
} else {
    echo "<p class='info'>ℹ️ Ejecutando en modo desarrollo</p>";
}
echo "</div>";

// 6. Prueba de AJAX
echo "<div class='test-section'>";
echo "<h2>6. Prueba de Conectividad AJAX</h2>";
echo "<p>Esta prueba verifica que las operaciones AJAX funcionen correctamente:</p>";
echo "<button onclick='testAjax()' style='padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer;'>Probar AJAX</button>";
echo "<div id='ajax-result' style='margin-top: 10px; padding: 10px; border-radius: 4px;'></div>";
echo "</div>";

// 7. Instrucciones para probar
echo "<div class='test-section'>";
echo "<h2>7. Instrucciones para Probar en Producción</h2>";
echo "<ol>";
echo "<li>Abrir <strong>single_product.php?id=1</strong> en el navegador</li>";
echo "<li>Hacer clic en 'Agregar al carrito'</li>";
echo "<li>Verificar que aparece el mensaje de éxito</li>";
echo "<li>Abrir el carrito lateral (icono del carrito)</li>";
echo "<li>Verificar que el producto aparece en el carrito</li>";
echo "<li>Verificar que no hay errores en la consola del navegador</li>";
echo "</ol>";

echo "<h3>Posibles problemas y soluciones:</h3>";
echo "<ul>";
echo "<li><strong>Error 422 en imágenes:</strong> Verificar que images/default-product.jpg existe</li>";
echo "<li><strong>Carrito no se actualiza:</strong> Verificar que js/cart.js se carga correctamente</li>";
echo "<li><strong>Errores de runtime:</strong> Son normales en producción, ignorar si no afectan funcionalidad</li>";
echo "<li><strong>AJAX no funciona:</strong> Verificar que ajax/cart_operations.php es accesible</li>";
echo "</ul>";
echo "</div>";

echo "<script>";
echo "function testAjax() {";
echo "    const resultDiv = document.getElementById('ajax-result');";
echo "    resultDiv.innerHTML = '<p class=\"info\">Probando conectividad AJAX...</p>';";
echo "    ";
echo "    fetch('ajax/cart_operations.php', {";
echo "        method: 'POST',";
echo "        headers: {";
echo "            'Content-Type': 'application/x-www-form-urlencoded',";
echo "        },";
echo "        body: 'action=getCart'";
echo "    })";
echo "    .then(response => {";
echo "        if (response.ok) {";
echo "            return response.json();";
echo "        } else {";
echo "            throw new Error('HTTP ' + response.status);";
echo "        }";
echo "    })";
echo "    .then(data => {";
echo "        resultDiv.innerHTML = '<p class=\"success\">✅ AJAX funciona correctamente. Respuesta: ' + JSON.stringify(data) + '</p>';";
echo "    })";
echo "    .catch(error => {";
echo "        resultDiv.innerHTML = '<p class=\"error\">❌ Error en AJAX: ' + error.message + '</p>';";
echo "    });";
echo "}";
echo "</script>";

echo "</body>";
echo "</html>";
?> 