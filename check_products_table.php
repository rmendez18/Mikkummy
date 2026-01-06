<?php
session_start();
require_once 'config/database.php';

echo "<h1>Verificación de Estructura de Tabla Products</h1>";

try {
    // Verificar la estructura de la tabla
    $stmt = $conn->query("DESCRIBE products");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h2>Columnas de la tabla products:</h2>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Campo</th><th>Tipo</th><th>Nulo</th><th>Llave</th><th>Por defecto</th><th>Extra</th></tr>";
    
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>{$column['Field']}</td>";
        echo "<td>{$column['Type']}</td>";
        echo "<td>{$column['Null']}</td>";
        echo "<td>{$column['Key']}</td>";
        echo "<td>{$column['Default']}</td>";
        echo "<td>{$column['Extra']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Verificar algunos productos
    echo "<h2>Productos de ejemplo:</h2>";
    $stmt = $conn->query("SELECT * FROM products WHERE status = 'active' LIMIT 3");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($products as $product) {
        echo "<h3>Producto ID: {$product['id']}</h3>";
        echo "<pre>";
        print_r($product);
        echo "</pre>";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?> 