<?php
/**
 * Archivo de debugging específico para el carrito en producción
 * Este archivo identifica exactamente qué está fallando
 */

// Iniciar sesión para simular usuario logueado
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Simular usuario logueado para testing
$_SESSION['user_id'] = 1; // Asumiendo que existe un usuario con ID 1

require_once 'config/database.php';

echo "<!DOCTYPE html>";
echo "<html lang='es'>";
echo "<head>";
echo "<meta charset='UTF-8'>";
echo "<meta name='viewport' content='width=device-width, initial-scale=1.0'>";
echo "<title>Debug - Carrito en Producción</title>";
echo "<style>";
echo "body { font-family: Arial, sans-serif; margin: 20px; }";
echo ".debug-section { background: #f5f5f5; padding: 20px; margin: 20px 0; border-radius: 8px; }";
echo ".success { color: green; font-weight: bold; }";
echo ".error { color: red; font-weight: bold; }";
echo ".info { color: blue; font-weight: bold; }";
echo ".warning { color: orange; font-weight: bold; }";
echo ".code { background: #f0f0f0; padding: 10px; border-radius: 4px; font-family: monospace; margin: 10px 0; }";
echo "</style>";
echo "</head>";
echo "<body>";

echo "<h1>🔍 Debug - Carrito en Producción</h1>";

// 1. Verificar estado de la sesión
echo "<div class='debug-section'>";
echo "<h2>1. Estado de la Sesión</h2>";
echo "<p><strong>Session ID:</strong> " . session_id() . "</p>";
echo "<p><strong>User ID:</strong> " . ($_SESSION['user_id'] ?? 'No definido') . "</p>";
echo "<p><strong>Session Status:</strong> " . session_status() . "</p>";
echo "</div>";

// 2. Probar operación de agregar al carrito directamente
echo "<div class='debug-section'>";
echo "<h2>2. Prueba Directa de Agregar al Carrito</h2>";
echo "<button onclick='testAddToCart()' style='padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer;'>Agregar Producto ID=1 al Carrito</button>";
echo "<div id='add-result' style='margin-top: 10px; padding: 10px; border-radius: 4px;'></div>";
echo "</div>";

// 3. Probar obtener carrito directamente
echo "<div class='debug-section'>";
echo "<h2>3. Prueba Directa de Obtener Carrito</h2>";
echo "<button onclick='testGetCart()' style='padding: 10px 20px; background: #28a745; color: white; border: none; border-radius: 4px; cursor: pointer;'>Obtener Carrito Actual</button>";
echo "<div id='get-result' style='margin-top: 10px; padding: 10px; border-radius: 4px;'></div>";
echo "</div>";

// 4. Verificar productos en la base de datos
echo "<div class='debug-section'>";
echo "<h2>4. Productos en Base de Datos</h2>";
try {
    $stmt = $conn->query("SELECT id, name, price, active FROM products WHERE active = 1 LIMIT 5");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($products) > 0) {
        echo "<p class='success'>✅ Productos encontrados:</p>";
        foreach ($products as $product) {
            echo "<div style='border: 1px solid #ddd; padding: 10px; margin: 5px 0; border-radius: 4px;'>";
            echo "<p><strong>ID:</strong> {$product['id']} | <strong>Nombre:</strong> {$product['name']} | <strong>Precio:</strong> $" . number_format($product['price'], 2) . "</p>";
            echo "</div>";
        }
    } else {
        echo "<p class='error'>❌ No hay productos activos en la base de datos</p>";
    }
} catch (Exception $e) {
    echo "<p class='error'>❌ Error al consultar productos: " . $e->getMessage() . "</p>";
}
echo "</div>";

// 5. Verificar carrito actual en la base de datos
echo "<div class='debug-section'>";
echo "<h2>5. Carrito Actual en Base de Datos</h2>";
try {
    $user_id = $_SESSION['user_id'] ?? 1;
    $stmt = $conn->prepare("SELECT c.*, p.name, p.price FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?");
    $stmt->execute([$user_id]);
    $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($cart_items) > 0) {
        echo "<p class='success'>✅ Items en carrito:</p>";
        foreach ($cart_items as $item) {
            echo "<div style='border: 1px solid #ddd; padding: 10px; margin: 5px 0; border-radius: 4px;'>";
            echo "<p><strong>Producto:</strong> {$item['name']} | <strong>Cantidad:</strong> {$item['quantity']} | <strong>Precio:</strong> $" . number_format($item['price'], 2) . "</p>";
            echo "</div>";
        }
    } else {
        echo "<p class='info'>ℹ️ El carrito está vacío</p>";
    }
} catch (Exception $e) {
    echo "<p class='error'>❌ Error al consultar carrito: " . $e->getMessage() . "</p>";
}
echo "</div>";

// 6. Prueba de AJAX con logging detallado
echo "<div class='debug-section'>";
echo "<h2>6. Prueba AJAX con Logging Detallado</h2>";
echo "<button onclick='testAjaxDetailed()' style='padding: 10px 20px; background: #dc3545; color: white; border: none; border-radius: 4px; cursor: pointer;'>Prueba AJAX Detallada</button>";
echo "<div id='ajax-detailed-result' style='margin-top: 10px; padding: 10px; border-radius: 4px;'></div>";
echo "</div>";

// 7. Verificar archivos JavaScript
echo "<div class='debug-section'>";
echo "<h2>7. Verificación de Archivos JavaScript</h2>";
$js_files = [
    'js/cart.js',
    'js/jquery-1.11.0.min.js',
    'js/plugins.js',
    'js/script.js'
];

foreach ($js_files as $file) {
    if (file_exists($file)) {
        $size = filesize($file);
        echo "<p class='success'>✅ $file existe ($size bytes)</p>";
    } else {
        echo "<p class='error'>❌ $file no existe</p>";
    }
}
echo "</div>";

echo "<script src='js/jquery-1.11.0.min.js'></script>";
echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";

echo "<script>";
echo "function testAddToCart() {";
echo "    const resultDiv = document.getElementById('add-result');";
echo "    resultDiv.innerHTML = '<p class=\"info\">Agregando producto al carrito...</p>';";
echo "    ";
echo "    $.ajax({";
echo "        url: 'ajax/cart_operations.php',";
echo "        method: 'POST',";
echo "        data: {";
echo "            action: 'addToCart',";
echo "            productId: 1,";
echo "            quantity: 1";
echo "        },";
echo "        success: function(response) {";
echo "            console.log('Respuesta addToCart:', response);";
echo "            resultDiv.innerHTML = '<p class=\"success\">✅ Respuesta: ' + JSON.stringify(response) + '</p>';";
echo "        },";
echo "        error: function(xhr, status, error) {";
echo "            console.error('Error addToCart:', xhr, status, error);";
echo "            resultDiv.innerHTML = '<p class=\"error\">❌ Error: ' + error + '<br>Status: ' + status + '<br>Response: ' + xhr.responseText + '</p>';";
echo "        }";
echo "    });";
echo "}";

echo "function testGetCart() {";
echo "    const resultDiv = document.getElementById('get-result');";
echo "    resultDiv.innerHTML = '<p class=\"info\">Obteniendo carrito...</p>';";
echo "    ";
echo "    $.ajax({";
echo "        url: 'ajax/cart_operations.php',";
echo "        method: 'POST',";
echo "        data: {";
echo "            action: 'getCart'";
echo "        },";
echo "        success: function(response) {";
echo "            console.log('Respuesta getCart:', response);";
echo "            resultDiv.innerHTML = '<p class=\"success\">✅ Respuesta: ' + JSON.stringify(response) + '</p>';";
echo "        },";
echo "        error: function(xhr, status, error) {";
echo "            console.error('Error getCart:', xhr, status, error);";
echo "            resultDiv.innerHTML = '<p class=\"error\">❌ Error: ' + error + '<br>Status: ' + status + '<br>Response: ' + xhr.responseText + '</p>';";
echo "        }";
echo "    });";
echo "}";

echo "function testAjaxDetailed() {";
echo "    const resultDiv = document.getElementById('ajax-detailed-result');";
echo "    resultDiv.innerHTML = '<p class=\"info\">Iniciando prueba AJAX detallada...</p>';";
echo "    ";
echo "    // Probar fetch primero";
echo "    fetch('ajax/cart_operations.php', {";
echo "        method: 'POST',";
echo "        headers: {";
echo "            'Content-Type': 'application/x-www-form-urlencoded',";
echo "        },";
echo "        body: 'action=getCart'";
echo "    })";
echo "    .then(response => {";
echo "        console.log('Fetch response status:', response.status);";
echo "        console.log('Fetch response headers:', response.headers);";
echo "        return response.text();";
echo "    })";
echo "    .then(text => {";
echo "        console.log('Fetch response text:', text);";
echo "        try {";
echo "            const data = JSON.parse(text);";
echo "            resultDiv.innerHTML = '<p class=\"success\">✅ Fetch exitoso: ' + JSON.stringify(data) + '</p>';";
echo "        } catch (e) {";
echo "            resultDiv.innerHTML = '<p class=\"error\">❌ Error parsing JSON: ' + e.message + '<br>Response: ' + text + '</p>';";
echo "        }";
echo "    })";
echo "    .catch(error => {";
echo "        console.error('Fetch error:', error);";
echo "        resultDiv.innerHTML = '<p class=\"error\">❌ Fetch error: ' + error.message + '</p>';";
echo "    });";
echo "}";

echo "// Log cuando la página se carga";
echo "document.addEventListener('DOMContentLoaded', function() {";
echo "    console.log('Debug page loaded');";
echo "    console.log('jQuery version:', $.fn.jquery);";
echo "    console.log('SweetAlert2 available:', typeof Swal !== 'undefined');";
echo "});";
echo "</script>";

echo "</body>";
echo "</html>";
?> 