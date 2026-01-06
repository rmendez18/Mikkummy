<?php
session_start();
require_once 'config/database.php';

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    echo "Error: Usuario no autenticado. Por favor inicia sesión.";
    exit;
}

echo "<h2>Prueba de Funcionalidad Wishlist</h2>";
echo "<p>Usuario ID: " . $_SESSION['user_id'] . "</p>";

// Verificar si la tabla wishlist existe
try {
    $stmt = $conn->query("SHOW TABLES LIKE 'wishlist'");
    if ($stmt->rowCount() > 0) {
        echo "<p style='color: green;'>✓ Tabla wishlist existe</p>";
    } else {
        echo "<p style='color: red;'>✗ Tabla wishlist NO existe</p>";
        
        // Crear la tabla
        $conn->exec("
            CREATE TABLE IF NOT EXISTS `wishlist` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `user_id` int(11) NOT NULL,
              `product_id` int(11) NOT NULL,
              `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY `user_product` (`user_id`,`product_id`),
              KEY `product_id` (`product_id`),
              CONSTRAINT `wishlist_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
              CONSTRAINT `wishlist_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        echo "<p style='color: green;'>✓ Tabla wishlist creada</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>Error al verificar/crear tabla: " . $e->getMessage() . "</p>";
}

// Verificar productos disponibles
try {
    $stmt = $conn->query("SELECT id, name FROM products WHERE status = 'active' LIMIT 5");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($products)) {
        echo "<h3>Productos disponibles para prueba:</h3>";
        echo "<ul>";
        foreach ($products as $product) {
            echo "<li>ID: {$product['id']} - {$product['name']}</li>";
        }
        echo "</ul>";
    } else {
        echo "<p style='color: orange;'>⚠ No hay productos activos disponibles</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>Error al obtener productos: " . $e->getMessage() . "</p>";
}

// Mostrar wishlist actual del usuario
try {
    $stmt = $conn->prepare("
        SELECT w.id as wishlist_id, p.id as product_id, p.name, p.price 
        FROM wishlist w 
        JOIN products p ON w.product_id = p.id 
        WHERE w.user_id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $wishlist_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($wishlist_items)) {
        echo "<h3>Tu lista de deseos actual:</h3>";
        echo "<ul>";
        foreach ($wishlist_items as $item) {
            echo "<li>ID Wishlist: {$item['wishlist_id']} - {$item['name']} - $${item['price']}</li>";
        }
        echo "</ul>";
    } else {
        echo "<p>Tu lista de deseos está vacía</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>Error al obtener wishlist: " . $e->getMessage() . "</p>";
}

// Prueba de agregar a wishlist
if (isset($_GET['test_add']) && isset($_GET['product_id'])) {
    $product_id = intval($_GET['product_id']);
    
    try {
        // Verificar si el producto existe
        $stmt = $conn->prepare("SELECT id, name FROM products WHERE id = ? AND status = 'active'");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($product) {
            // Verificar si ya está en wishlist
            $stmt = $conn->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$_SESSION['user_id'], $product_id]);
            
            if ($stmt->fetch()) {
                echo "<p style='color: orange;'>⚠ El producto '{$product['name']}' ya está en tu lista de deseos</p>";
            } else {
                // Agregar a wishlist
                $stmt = $conn->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)");
                if ($stmt->execute([$_SESSION['user_id'], $product_id])) {
                    echo "<p style='color: green;'>✓ Producto '{$product['name']}' agregado a wishlist exitosamente</p>";
                } else {
                    echo "<p style='color: red;'>✗ Error al agregar producto a wishlist</p>";
                }
            }
        } else {
            echo "<p style='color: red;'>✗ Producto no encontrado o no está activo</p>";
        }
    } catch (Exception $e) {
        echo "<p style='color: red;'>Error en prueba de agregar: " . $e->getMessage() . "</p>";
    }
}

// Prueba de eliminar de wishlist
if (isset($_GET['test_remove']) && isset($_GET['wishlist_id'])) {
    $wishlist_id = intval($_GET['wishlist_id']);
    
    try {
        // Verificar que el item pertenece al usuario
        $stmt = $conn->prepare("SELECT w.id, p.name FROM wishlist w JOIN products p ON w.product_id = p.id WHERE w.id = ? AND w.user_id = ?");
        $stmt->execute([$wishlist_id, $_SESSION['user_id']]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($item) {
            // Eliminar de wishlist
            $stmt = $conn->prepare("DELETE FROM wishlist WHERE id = ?");
            if ($stmt->execute([$wishlist_id])) {
                echo "<p style='color: green;'>✓ Producto '{$item['name']}' eliminado de wishlist exitosamente</p>";
            } else {
                echo "<p style='color: red;'>✗ Error al eliminar producto de wishlist</p>";
            }
        } else {
            echo "<p style='color: red;'>✗ Item no encontrado o no tienes permisos para eliminarlo</p>";
        }
    } catch (Exception $e) {
        echo "<p style='color: red;'>Error en prueba de eliminar: " . $e->getMessage() . "</p>";
    }
}

echo "<hr>";
echo "<h3>Enlaces de prueba:</h3>";
if (!empty($products)) {
    $first_product = $products[0];
    echo "<p><a href='?test_add=1&product_id={$first_product['id']}'>Agregar '{$first_product['name']}' a wishlist</a></p>";
}

// Mostrar enlaces para eliminar items existentes
if (!empty($wishlist_items)) {
    echo "<h4>Eliminar de wishlist:</h4>";
    foreach ($wishlist_items as $item) {
        echo "<p><a href='?test_remove=1&wishlist_id={$item['wishlist_id']}'>Eliminar '{$item['name']}' de wishlist</a></p>";
    }
}

echo "<hr>";
echo "<p><a href='single_product.php?id=13'>Ir a página de producto para probar botón de favoritos</a></p>";
echo "<p><a href='wishlist.php'>Ver página de wishlist</a></p>";
?> 