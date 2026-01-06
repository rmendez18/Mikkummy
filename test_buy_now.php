<?php
// Archivo de prueba para el botón "Comprar Ahora"
session_start();

// Simular un usuario logueado para pruebas
$_SESSION['user_id'] = 5;
$_SESSION['email'] = 'test@example.com';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <title>Prueba - Comprar Ahora</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <h1>Prueba del Botón "Comprar Ahora"</h1>
    <p>Este archivo prueba específicamente la funcionalidad del botón "Comprar Ahora"</p>

    <div style="margin: 20px; padding: 15px; border: 1px solid #ddd; border-radius: 5px;">
        <h3>Simulación de Producto</h3>
        <p><strong>Producto:</strong> Producto Prueba 1</p>
        <p><strong>Precio:</strong> $99.99</p>
        <p><strong>Cantidad:</strong> <input type="number" id="quantity" value="1" min="1" max="10" style="width: 60px;"></p>
        
        <button onclick="testBuyNow()" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer; margin: 10px;">
            Comprar Ahora
        </button>
    </div>

    <div id="result" style="margin: 20px; padding: 10px; border: 1px solid #ccc; display: none;"></div>

    <script>
        // Función para comprar ahora (checkout directo con Clip)
        async function buyNow(productId) {
            try {
                console.log('buyNow iniciado para producto:', productId);
                
                // Obtener la cantidad seleccionada
                let quantity = 1;
                const quantityInput = document.getElementById('quantity');
                if (quantityInput) {
                    quantity = parseInt(quantityInput.value);
                    if (isNaN(quantity) || quantity < 1) {
                        quantity = 1;
                    }
                }

                // Mostrar indicador de carga
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Procesando compra...',
                        text: 'Preparando el pago con Clip',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                }

                // Crear el payload para el checkout directo
                const checkoutData = {
                    product_id: productId,
                    quantity: quantity,
                    action: 'buy_now'
                };

                console.log('Enviando datos de checkout:', checkoutData);

                // Hacer la petición al servidor para procesar el pago directo
                const response = await fetch('process_direct_payment.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(checkoutData)
                });

                console.log('Respuesta del servidor:', response.status, response.statusText);

                if (!response.ok) {
                    throw new Error(`Error al procesar el pago: ${response.status}`);
                }

                const data = await response.json();
                console.log('Datos de pago recibidos:', data);
                
                if (data.success && data.payment_url) {
                    console.log('Redirigiendo a Clip:', data.payment_url);
                    
                    // Cerrar el modal de carga
                    if (typeof Swal !== 'undefined') {
                        Swal.close();
                    }
                    
                    // Redirigir a la URL de pago de Clip
                    window.location.href = data.payment_url;
                } else if (data.success) {
                    // Modo desarrollo - mostrar mensaje de éxito
                    console.log('Pago procesado exitosamente (modo desarrollo):', data.message);
                    
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Pago procesado exitosamente',
                            text: data.message,
                            confirmButtonText: 'OK'
                        });
                    }
                    
                    return data;
                } else {
                    throw new Error(data.message || 'Error al procesar el pago');
                }
            } catch (error) {
                console.error('Error en buyNow:', error);
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: error.message
                    });
                } else {
                    alert('Error: ' + error.message);
                }
                throw error;
            }
        }

        // Función de prueba
        async function testBuyNow() {
            const resultDiv = document.getElementById('result');
            resultDiv.style.display = 'block';
            resultDiv.innerHTML = '<p>Probando botón "Comprar Ahora"...</p>';
            
            try {
                const data = await buyNow(1); // ID del producto de prueba
                
                resultDiv.innerHTML = `
                    <div style="color: green;">
                        <h3>✓ Compra procesada exitosamente</h3>
                        <p><strong>Mensaje:</strong> ${data.message}</p>
                        <p><strong>ID de orden:</strong> ${data.data.order_id}</p>
                        <p><strong>Total:</strong> $${data.data.total}</p>
                        <p><strong>Entorno:</strong> ${data.data.environment}</p>
                        <p><strong>Producto:</strong> ${data.data.product_name}</p>
                        <p><strong>Cantidad:</strong> ${data.data.quantity}</p>
                    </div>
                `;
            } catch (error) {
                resultDiv.innerHTML = `
                    <div style="color: red;">
                        <h3>✗ Error en la compra</h3>
                        <p><strong>Error:</strong> ${error.message}</p>
                    </div>
                `;
            }
        }
    </script>
</body>
</html> 