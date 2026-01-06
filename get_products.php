<?php
session_start();
require_once 'config/database.php';
header('Content-Type: application/json');

try {
    // Verificar la conexión a la base de datos
    if (!$conn) {
        throw new Exception('Error de conexión a la base de datos');
    }

    // Obtener y limpiar la categoría
    $category = isset($_GET['category']) ? trim($_GET['category']) : '';

    // Construir la consulta base
    $sql = "SELECT 
                p.*,
                COALESCE(p.discount, 0) as discount,
                CASE 
                    WHEN p.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 
                    ELSE 0 
                END as is_new
            FROM products p
            WHERE p.status = 'active'";

    // Agregar filtro de categoría si se especificó
    if (!empty($category)) {
        $sql .= " AND p.category = :category";
    }

    // Preparar y ejecutar la consulta
    $stmt = $conn->prepare($sql);
    if (!empty($category)) {
        $stmt->bindParam(':category', $category);
    }
    
    if (!$stmt->execute()) {
        throw new Exception('Error al ejecutar la consulta');
    }

    // Obtener los productos
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!$products) {
        throw new Exception('No se encontraron productos');
    }

    // Construir la URL base para las imágenes
    $base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]";
    $base_path = dirname($_SERVER['PHP_SELF']);
    $base_url .= $base_path !== '/' ? $base_path : '';

    // Procesar los productos
    foreach ($products as &$product) {
        // Asegurar que la URL de la imagen sea absoluta
        if (!empty($product['image_url'])) {
            if (strpos($product['image_url'], 'http') !== 0) {
                // Si la imagen ya incluye 'images/products/', no agregar la ruta nuevamente
                if (strpos($product['image_url'], 'images/products/') === 0) {
                    $product['image_url'] = $base_url . '/' . $product['image_url'];
                } else {
                    // Si es solo el nombre del archivo, agregar la ruta completa
                    $product['image_url'] = $base_url . '/images/products/' . $product['image_url'];
                }
            } else {
                $product['image_url'] = $product['image_url'];
            }
        } else {
            $product['image_url'] = $base_url . '/images/products/default-product.jpg';
        }

        // Calcular el precio final con descuento
        $product['final_price'] = $product['price'];
        if ($product['discount'] > 0) {
            $product['final_price'] = $product['price'] * (1 - $product['discount'] / 100);
        }

        // Asegurar que todos los campos necesarios existan
        $product['name'] = $product['name'] ?? 'Producto sin nombre';
        $product['description'] = $product['description'] ?? '';
        $product['price'] = floatval($product['price'] ?? 0);
        $product['discount'] = floatval($product['discount'] ?? 0);
        $product['final_price'] = floatval($product['final_price'] ?? 0);
        $product['rating'] = floatval($product['rating'] ?? 0);
        $product['is_new'] = boolval($product['is_new'] ?? false);
    }

    echo json_encode([
        'success' => true,
        'products' => $products
    ]);

} catch (Exception $e) {
    error_log("Error en get_products.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error al obtener los productos: ' . $e->getMessage()
    ]);
} 