<?php
// Archivo de prueba para verificar la funcionalidad del carrito y checkout directo
session_start();

// Simular un usuario logueado para pruebas
$_SESSION['user_id'] = 5; // ID del usuario creado en la base de datos
$_SESSION['email'] = 'test@example.com';

echo "<h1>Prueba de Carrito y Checkout Directo</h1>";
echo "<p>Este archivo prueba tanto la funcionalidad del carrito como el checkout directo</p>";

// Verificar datos de la base de datos
echo "<h2>Verificación de Base de Datos</h2>";

// Verificar usuario
echo "<h3>Usuario de prueba:</h3>";
echo "<p>ID: " . $_SESSION['user_id'] . "</p>";
echo "<p>Email: " . $_SESSION['email'] . "</p>";

// Verificar productos disponibles
echo "<h3>Productos disponibles:</h3>";
try {
    require_once 'config/database.php';
    $stmt = $conn->prepare("SELECT id, name, price, status FROM products WHERE status = 'active'");
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($products)) {
        echo "<p style='color: red;'>✗ No hay productos activos en la base de datos</p>";
    } else {
        echo "<p style='color: green;'>✓ Productos encontrados:</p>";
        echo "<ul>";
        foreach ($products as $product) {
            echo "<li>ID: {$product['id']} - {$product['name']} - \${$product['price']} - {$product['status']}</li>";
        }
        echo "</ul>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Error al verificar productos: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h2>Pruebas de Funcionalidad</h2>";

echo "<h3>1. Prueba de Agregar al Carrito</h3>";
echo "<button onclick='testAddToCart()' style='padding: 10px 20px; background: #28a745; color: white; border: none; border-radius: 5px; cursor: pointer; margin: 5px;'>Probar Agregar al Carrito</button>";

echo "<h3>2. Prueba de Checkout Directo</h3>";
echo "<button onclick='testDirectPayment()' style='padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer; margin: 5px;'>Probar Checkout Directo</button>";

echo "<div id='result' style='margin-top: 20px; padding: 10px; border: 1px solid #ccc; display: none;'></div>";

?>

<script>
async function testAddToCart() {
    const resultDiv = document.getElementById('result');
    resultDiv.style.display = 'block';
    resultDiv.innerHTML = '<p>Probando agregar al carrito...</p>';
    
    try {
        const response = await fetch('ajax/cart_operations.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=addToCart&product_id=1&quantity=1'
        });
        
        const data = await response.json();
        
        if (data.success) {
            resultDiv.innerHTML = `
                <div style='color: green;'>
                    <h3>✓ Producto agregado al carrito exitosamente</h3>
                    <p><strong>Mensaje:</strong> ${data.message}</p>
                    <p><strong>Productos en carrito:</strong> ${data.cart_count || 0}</p>
                </div>
            `;
        } else {
            resultDiv.innerHTML = `
                <div style='color: red;'>
                    <h3>✗ Error al agregar al carrito</h3>
                    <p><strong>Mensaje:</strong> ${data.message}</p>
                </div>
            `;
        }
    } catch (error) {
        resultDiv.innerHTML = `
            <div style='color: red;'>
                <h3>✗ Error de conexión</h3>
                <p><strong>Error:</strong> ${error.message}</p>
            </div>
        `;
    }
}

async function testDirectPayment() {
    const resultDiv = document.getElementById('result');
    resultDiv.style.display = 'block';
    resultDiv.innerHTML = '<p>Procesando pago directo...</p>';
    
    try {
        const response = await fetch('process_direct_payment.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                product_id: 1,
                quantity: 1,
                action: 'buy_now'
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            resultDiv.innerHTML = `
                <div style='color: green;'>
                    <h3>✓ Pago procesado exitosamente</h3>
                    <p><strong>Mensaje:</strong> ${data.message}</p>
                    <p><strong>URL de pago:</strong> <a href="${data.payment_url}" target="_blank">${data.payment_url}</a></p>
                    <p><strong>ID de orden:</strong> ${data.data.order_id}</p>
                    <p><strong>Total:</strong> $${data.data.total}</p>
                    <p><strong>Entorno:</strong> ${data.data.environment}</p>
                </div>
            `;
        } else {
            resultDiv.innerHTML = `
                <div style='color: red;'>
                    <h3>✗ Error en el pago</h3>
                    <p><strong>Mensaje:</strong> ${data.message}</p>
                </div>
            `;
        }
    } catch (error) {
        resultDiv.innerHTML = `
            <div style='color: red;'>
                <h3>✗ Error de conexión</h3>
                <p><strong>Error:</strong> ${error.message}</p>
            </div>
        `;
    }
}
</script>

<style>
body {
    font-family: Arial, sans-serif;
    max-width: 800px;
    margin: 0 auto;
    padding: 20px;
}

h1 {
    color: #333;
    border-bottom: 2px solid #007bff;
    padding-bottom: 10px;
}

h2 {
    color: #555;
}

h3 {
    color: #666;
}

button:hover {
    opacity: 0.8;
}

ul {
    background: #f8f9fa;
    padding: 10px;
    border-radius: 5px;
}

li {
    margin: 5px 0;
}
</style> 