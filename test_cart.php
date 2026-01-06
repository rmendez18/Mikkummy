<?php
// Script de prueba para el carrito
session_start();
require_once 'config/database.php';

echo "<h2>Prueba del Carrito</h2>";

// Simular usuario logueado (usar el usuario de prueba)
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute(['test@example.com']);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($user) {
    $_SESSION['user_id'] = $user['id'];
    echo "<p>✅ Usuario logueado: ID " . $user['id'] . "</p>";
} else {
    echo "<p style='color: red;'>❌ Usuario de prueba no encontrado</p>";
    exit;
}

// Obtener productos disponibles
$stmt = $conn->query("SELECT id, name, price FROM products WHERE status = 'active' LIMIT 3");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h3>Productos disponibles:</h3>";
foreach ($products as $product) {
    echo "<p>- ID: {$product['id']}, Nombre: {$product['name']}, Precio: \${$product['price']}</p>";
}

// Agregar productos al carrito
echo "<h3>Agregando productos al carrito...</h3>";

foreach ($products as $product) {
    try {
        // Verificar si ya existe en el carrito
        $stmt = $conn->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$user['id'], $product['id']]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($existing) {
            // Actualizar cantidad
            $new_quantity = $existing['quantity'] + 1;
            $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
            $stmt->execute([$new_quantity, $existing['id']]);
            echo "<p>✅ Producto '{$product['name']}' actualizado (cantidad: {$new_quantity})</p>";
        } else {
            // Insertar nuevo
            $stmt = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
            $stmt->execute([$user['id'], $product['id'], 1]);
            echo "<p>✅ Producto '{$product['name']}' agregado al carrito</p>";
        }
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Error al agregar producto: " . $e->getMessage() . "</p>";
    }
}

// Mostrar contenido del carrito
echo "<h3>Contenido del carrito:</h3>";
try {
    $stmt = $conn->prepare("
        SELECT c.id, c.quantity, p.id as product_id, p.name, p.price, p.discount, p.image_url as image, p.description
        FROM cart c
        JOIN products p ON c.product_id = p.id
        WHERE c.user_id = ?
    ");
    $stmt->execute([$user['id']]);
    $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($cart_items)) {
        echo "<p>El carrito está vacío</p>";
    } else {
        $total = 0;
        foreach ($cart_items as $item) {
            $price = $item['price'];
            if ($item['discount'] > 0) {
                $price = $item['price'] * (1 - $item['discount'] / 100);
            }
            $item_total = $price * $item['quantity'];
            $total += $item_total;
            
            echo "<div style='border: 1px solid #ccc; padding: 10px; margin: 5px 0;'>";
            echo "<strong>{$item['name']}</strong><br>";
            echo "Cantidad: {$item['quantity']}<br>";
            echo "Precio: \${$price}<br>";
            echo "Subtotal: \${$item_total}<br>";
            echo "</div>";
        }
        echo "<p><strong>Total del carrito: \${$total}</strong></p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error al obtener carrito: " . $e->getMessage() . "</p>";
}

echo "<h3>Prueba AJAX:</h3>";
echo "<p><a href='single_product.php?id=1' target='_blank'>Abrir página de producto</a></p>";
echo "<p><a href='#' onclick='testAjax()'>Probar AJAX del carrito</a></p>";

echo "<div id='ajax-result'></div>";

echo "<script>
function testAjax() {
    fetch('ajax/cart_operations.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=getCart'
    })
    .then(response => response.json())
    .then(data => {
        console.log('Respuesta AJAX:', data);
        document.getElementById('ajax-result').innerHTML = '<pre>' + JSON.stringify(data, null, 2) + '</pre>';
    })
    .catch(error => {
        console.error('Error AJAX:', error);
        document.getElementById('ajax-result').innerHTML = '<p style=\"color: red;\">Error: ' + error.message + '</p>';
    });
}
</script>";
?> 