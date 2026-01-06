<?php
// Archivo de prueba para verificar la funcionalidad del botón "Proceder al Pago"
session_start();

// Simular un usuario logueado para pruebas
$_SESSION['user_id'] = 5; // ID del usuario creado en la base de datos
$_SESSION['email'] = 'test@example.com';

echo "<h1>Prueba del Botón 'Proceder al Pago'</h1>";
echo "<p>Este archivo prueba específicamente la funcionalidad del botón 'Proceder al Pago' del carrito</p>";

// Verificar datos de la base de datos
echo "<h2>Verificación de Base de Datos</h2>";

// Verificar usuario
echo "<h3>Usuario de prueba:</h3>";
echo "<p>ID: " . $_SESSION['user_id'] . "</p>";
echo "<p>Email: " . $_SESSION['email'] . "</p>";

// Verificar productos en el carrito
echo "<h3>Productos en el carrito:</h3>";
try {
    require_once 'config/database.php';
    $stmt = $conn->prepare("SELECT c.*, p.name, p.price FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($cart_items)) {
        echo "<p style='color: orange;'>⚠ No hay productos en el carrito. Primero agrega productos.</p>";
    } else {
        echo "<p style='color: green;'>✓ Productos en el carrito:</p>";
        echo "<ul>";
        foreach ($cart_items as $item) {
            echo "<li>ID: {$item['product_id']} - {$item['name']} - Cantidad: {$item['amount']} - \${$item['price']}</li>";
        }
        echo "</ul>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Error al verificar carrito: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h2>Pruebas de Funcionalidad</h2>";

echo "<h3>1. Agregar Producto al Carrito</h3>";
echo "<button onclick='addToCart()' style='padding: 10px 20px; background: #28a745; color: white; border: none; border-radius: 5px; cursor: pointer; margin: 5px;'>Agregar Producto al Carrito</button>";

echo "<h3>2. Probar 'Proceder al Pago'</h3>";
echo "<button onclick='testProceedToPayment()' style='padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer; margin: 5px;'>Probar Proceder al Pago</button>";

echo "<h3>3. Ver Carrito</h3>";
echo "<button onclick='viewCart()' style='padding: 10px 20px; background: #6c757d; color: white; border: none; border-radius: 5px; cursor: pointer; margin: 5px;'>Ver Contenido del Carrito</button>";

echo "<div id='result' style='margin-top: 20px; padding: 10px; border: 1px solid #ccc; display: none;'></div>";

?>

<script>
async function addToCart() {
    const resultDiv = document.getElementById('result');
    resultDiv.style.display = 'block';
    resultDiv.innerHTML = '<p>Agregando producto al carrito...</p>';
    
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

async function testProceedToPayment() {
    const resultDiv = document.getElementById('result');
    resultDiv.style.display = 'block';
    resultDiv.innerHTML = '<p>Probando proceder al pago...</p>';
    
    try {
        // Primero obtener el carrito
        const cartResponse = await fetch('ajax/cart_operations.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=getCart'
        });

        const cartData = await cartResponse.json();
        
        if (!cartData.success || !cartData.data || !cartData.data.items || cartData.data.items.length === 0) {
            resultDiv.innerHTML = `
                <div style='color: orange;'>
                    <h3>⚠ Carrito vacío</h3>
                    <p>Agrega productos al carrito antes de proceder al pago</p>
                </div>
            `;
            return;
        }

        // Ahora procesar el pago
        const response = await fetch('process_payment.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            }
        });
        
        const data = await response.json();
        
        if (data.success) {
            if (data.payment_url) {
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
                    <div style='color: green;'>
                        <h3>✓ Pago procesado exitosamente (Modo Desarrollo)</h3>
                        <p><strong>Mensaje:</strong> ${data.message}</p>
                        <p><strong>ID de orden:</strong> ${data.data.order_id}</p>
                        <p><strong>Total:</strong> $${data.data.total}</p>
                        <p><strong>Entorno:</strong> ${data.data.environment}</p>
                        <p><em>En modo desarrollo, el pago se simula sin redirección automática.</em></p>
                    </div>
                `;
            }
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

async function viewCart() {
    const resultDiv = document.getElementById('result');
    resultDiv.style.display = 'block';
    resultDiv.innerHTML = '<p>Obteniendo contenido del carrito...</p>';
    
    try {
        const response = await fetch('ajax/cart_operations.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=getCart'
        });
        
        const data = await response.json();
        
        if (data.success) {
            if (data.data && data.data.items && data.data.items.length > 0) {
                let itemsHtml = '<ul>';
                data.data.items.forEach(item => {
                    itemsHtml += `<li>${item.name} - Cantidad: ${item.quantity} - Precio: $${item.price}</li>`;
                });
                itemsHtml += '</ul>';
                
                resultDiv.innerHTML = `
                    <div style='color: green;'>
                        <h3>✓ Contenido del Carrito</h3>
                        <p><strong>Total de productos:</strong> ${data.data.items.length}</p>
                        <p><strong>Total:</strong> $${data.data.total}</p>
                        ${itemsHtml}
                    </div>
                `;
            } else {
                resultDiv.innerHTML = `
                    <div style='color: orange;'>
                        <h3>⚠ Carrito vacío</h3>
                        <p>No hay productos en el carrito</p>
                    </div>
                `;
            }
        } else {
            resultDiv.innerHTML = `
                <div style='color: red;'>
                    <h3>✗ Error al obtener carrito</h3>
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