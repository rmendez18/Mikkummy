<?php
session_start();
require_once 'config/database.php';

echo "<h1>Corrección del Producto 18</h1>";

try {
    // Verificar el estado actual del producto 18
    $stmt = $conn->prepare("SELECT id, name, image_url FROM products WHERE id = 18");
    $stmt->execute();
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "<h2>Estado Actual del Producto 18:</h2>";
    echo "ID: {$product['id']}<br>";
    echo "Nombre: {$product['name']}<br>";
    echo "Ruta actual: {$product['image_url']}<br>";
    
    // Corregir la ruta
    $stmt = $conn->prepare("UPDATE products SET image_url = 'images/products/68465ad9e9828_1749441241.jpg' WHERE id = 18");
    $result = $stmt->execute();
    
    if ($result) {
        echo "<h2>✅ Corrección Aplicada</h2>";
        
        // Verificar el estado después de la corrección
        $stmt = $conn->prepare("SELECT id, name, image_url FROM products WHERE id = 18");
        $stmt->execute();
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo "Nueva ruta: {$product['image_url']}<br>";
        echo "¿Existe archivo? " . (file_exists($product['image_url']) ? 'Sí' : 'No') . "<br>";
    } else {
        echo "<h2>❌ Error al aplicar la corrección</h2>";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?> 