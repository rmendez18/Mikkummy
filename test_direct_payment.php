<?php
// Archivo de prueba para verificar la funcionalidad del checkout directo
session_start();

// Simular un usuario logueado para pruebas
$_SESSION['user_id'] = 5; // ID del usuario creado en la base de datos
$_SESSION['email'] = 'test@example.com';

echo "<h1>Prueba de Checkout Directo con Clip</h1>";
echo "<p>Este archivo simula la funcionalidad de 'Comprar Ahora' en single_product.php</p>";

// Verificar que el archivo process_direct_payment.php existe
if (file_exists('process_direct_payment.php')) {
    echo "<p style='color: green;'>✓ process_direct_payment.php existe</p>";
} else {
    echo "<p style='color: red;'>✗ process_direct_payment.php no existe</p>";
}

// Verificar que el archivo de configuración de Clip existe
if (file_exists('config/clip_config.php')) {
    echo "<p style='color: green;'>✓ config/clip_config.php existe</p>";
} else {
    echo "<p style='color: red;'>✗ config/clip_config.php no existe</p>";
}

// Verificar que la base de datos está configurada
if (file_exists('config/database.php')) {
    echo "<p style='color: green;'>✓ config/database.php existe</p>";
} else {
    echo "<p style='color: red;'>✗ config/database.php no existe</p>";
}

echo "<hr>";
echo "<h2>Simulación de pago directo</h2>";
echo "<p>Haz clic en el botón para probar el checkout directo con un producto de prueba:</p>";

echo "<button onclick='testDirectPayment()' style='padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer;'>Probar Checkout Directo</button>";

echo "<div id='result' style='margin-top: 20px; padding: 10px; border: 1px solid #ccc; display: none;'></div>";

?>

<script>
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
                product_id: 1, // ID de producto de prueba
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

button:hover {
    background: #0056b3 !important;
}
</style> 