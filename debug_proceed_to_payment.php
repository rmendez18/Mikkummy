<?php
// Archivo de debug para identificar la función proceedToPayment problemática
session_start();

// Simular un usuario logueado para pruebas
$_SESSION['user_id'] = 5;
$_SESSION['email'] = 'test@example.com';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <title>Debug - Proceder al Pago</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <h1>Debug - Proceder al Pago</h1>
    <p>Este archivo ayuda a identificar dónde está la función proceedToPayment problemática</p>

    <!-- Incluir el contador del carrito -->
    <?php include 'includes/cart_counter.php'; ?>

    <!-- Incluir el carrito lateral -->
    <?php include 'includes/cart_sidebar.php'; ?>

    <!-- Scripts necesarios -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/plugins.js"></script>
    <script src="js/script.js"></script>
    <script src="js/cart.js"></script>

    <button onclick="testProceedToPayment()" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer; margin: 20px;">
        Probar Proceder al Pago
    </button>

    <div id="debug-info" style="margin: 20px; padding: 10px; border: 1px solid #ccc; background: #f8f9fa;">
        <h3>Información de Debug:</h3>
        <div id="debug-content"></div>
    </div>

    <script>
        // Función para mostrar información de debug
        function showDebugInfo() {
            const debugContent = document.getElementById('debug-content');
            let info = '<ul>';
            
            // Verificar si existe la función proceedToPayment
            if (typeof proceedToPayment === 'function') {
                info += '<li style="color: green;">✓ Función proceedToPayment encontrada globalmente</li>';
                info += '<li>Origen: ' + proceedToPayment.toString().substring(0, 100) + '...</li>';
            } else {
                info += '<li style="color: red;">✗ Función proceedToPayment NO encontrada globalmente</li>';
            }
            
            // Verificar si existe window.proceedToPayment
            if (typeof window.proceedToPayment === 'function') {
                info += '<li style="color: green;">✓ Función window.proceedToPayment encontrada</li>';
            } else {
                info += '<li style="color: red;">✗ Función window.proceedToPayment NO encontrada</li>';
            }
            
            // Verificar archivos incluidos
            info += '<li>Archivos JavaScript cargados:</li>';
            const scripts = document.querySelectorAll('script[src]');
            scripts.forEach(script => {
                info += '<li style="margin-left: 20px;">- ' + script.src + '</li>';
            });
            
            info += '</ul>';
            debugContent.innerHTML = info;
        }

        // Función de prueba que simula el error
        async function testProceedToPayment() {
            try {
                console.log('Iniciando prueba de proceedToPayment...');
                
                // Mostrar información de debug
                showDebugInfo();
                
                // Intentar llamar a la función proceedToPayment
                if (typeof proceedToPayment === 'function') {
                    console.log('Llamando a proceedToPayment...');
                    await proceedToPayment();
                } else {
                    console.log('Función proceedToPayment no encontrada');
                    alert('Función proceedToPayment no encontrada');
                }
            } catch (error) {
                console.error('Error en testProceedToPayment:', error);
                alert('Error: ' + error.message);
            }
        }

        // Mostrar información de debug al cargar la página
        document.addEventListener('DOMContentLoaded', function() {
            showDebugInfo();
        });
    </script>
</body>
</html> 