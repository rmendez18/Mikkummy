<?php
/**
 * Archivo de prueba final para el carrito en producción
 * Este archivo simula exactamente lo que hace single_product.php
 */

// Iniciar sesión para simular usuario logueado
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/database.php';

// Verificar si existe un usuario válido
try {
    $stmt = $conn->query("SELECT id, fullname FROM users ORDER BY id LIMIT 1");
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        $_SESSION['user_id'] = $user['id'];
        $user_info = "Usuario: {$user['fullname']} (ID: {$user['id']})";
    } else {
        // Si no hay usuarios, crear uno
        $fullname = 'test_user_' . time();
        $email = 'test_' . time() . '@example.com';
        $password = password_hash('test123', PASSWORD_DEFAULT);
        
        $stmt = $conn->prepare("INSERT INTO users (fullname, email, password, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->execute([$fullname, $email, $password]);
        
        $_SESSION['user_id'] = $conn->lastInsertId();
        $user_info = "Usuario creado: {$fullname} (ID: {$_SESSION['user_id']})";
    }
} catch (Exception $e) {
    $user_info = "Error al verificar usuario: " . $e->getMessage();
    $_SESSION['user_id'] = 1; // Fallback
}
?>
<!DOCTYPE html>
<html lang='es'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Prueba Final - Carrito en Producción</title>
    <link rel='stylesheet' href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/css/bootstrap.min.css'>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .test-section { background: #f5f5f5; padding: 20px; margin: 20px 0; border-radius: 8px; }
        .success { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
        .info { color: blue; font-weight: bold; }
        .warning { color: orange; font-weight: bold; }
    </style>
</head>
<body>
    <h1>🧪 Prueba Final - Carrito en Producción</h1>

    <div class='test-section'>
        <h2>Información de Sesión</h2>
        <p><strong>Session ID:</strong> <?php echo session_id(); ?></p>
        <p><strong>User ID:</strong> <?php echo $_SESSION['user_id'] ?? 'No definido'; ?></p>
        <p><strong>Estado:</strong> <span class='info'><?php echo $user_info; ?></span></p>
    </div>

    <?php include 'includes/cart_sidebar.php'; ?>

    <div class='test-section'>
        <h2>Simulador de Producto</h2>
        <p>Esta página simula exactamente lo que hace single_product.php</p>
        <?php
        try {
            $stmt = $conn->query("SELECT id, name, price FROM products WHERE active = 1 LIMIT 1");
            $product = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($product) {
                echo "<div class='card' style='max-width: 400px;'>";
                echo "<div class='card-body'>";
                echo "<h5 class='card-title'>{$product['name']}</h5>";
                echo "<p class='card-text'>Precio: $" . number_format($product['price'], 2) . "</p>";
                echo "<div class='mb-3'>";
                echo "<label for='quantity' class='form-label'>Cantidad:</label>";
                echo "<input type='number' id='quantity' class='form-control' value='1' min='1' max='10'>";
                echo "</div>";
                echo "<button class='btn btn-primary' onclick='addToCart({$product['id']})'>Agregar al Carrito</button>";
                echo "</div>";
                echo "</div>";
            } else {
                echo "<p class='error'>No hay productos disponibles para probar</p>";
            }
        } catch (Exception $e) {
            echo "<p class='error'>Error al obtener producto: " . $e->getMessage() . "</p>";
        }
        ?>
    </div>

    <div class='test-section'>
        <h2>Controles de Prueba</h2>
        <button class='btn btn-success me-2' onclick='testGetCart()'>Obtener Carrito</button>
        <button class='btn btn-info me-2' onclick='forceCartUpdate()'>Forzar Actualización</button>
        <button class='btn btn-warning me-2' onclick='openCart()'>Abrir Carrito</button>
        <button class='btn btn-secondary me-2' onclick='checkUser()'>Verificar Usuario</button>
        <div id='test-results' style='margin-top: 10px; padding: 10px; border-radius: 4px;'></div>
    </div>

    <div class='test-section'>
        <h2>Logs de Debug</h2>
        <div id='debug-logs' style='background: #000; color: #0f0; padding: 10px; border-radius: 4px; height: 200px; overflow-y: auto; font-family: monospace; font-size: 12px;'></div>
    </div>

    <!-- Scripts al final del body -->
    <script src='js/jquery-1.11.0.min.js'></script>
    <script src='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js'></script>
    <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
    <script src='js/cart.js'></script>
    <script>
        // Función para agregar logs de debug
        window.addLog = function(message) {
            const logsDiv = document.getElementById('debug-logs');
            if (!logsDiv) {
                console.error('Debug logs div no encontrado');
                return;
            }
            const timestamp = new Date().toLocaleTimeString();
            logsDiv.innerHTML += `[${timestamp}] ${message}<br>`;
            logsDiv.scrollTop = logsDiv.scrollHeight;
            console.log(message);
        };

        // Función para forzar la actualización del carrito
        window.forceCartUpdate = async function() {
            addLog('Forzando actualización del carrito...');
            try {
                await window.updateCartContent();
                addLog('Actualización del carrito completada');
            } catch (error) {
                addLog('Error al actualizar el carrito: ' + error.message);
            }
        };

        // Función para verificar usuario
        window.checkUser = function() {
            addLog('Verificando usuario...');
            const resultsDiv = document.getElementById('test-results');
            $.ajax({
                url: 'ajax/cart_operations.php',
                method: 'POST',
                data: { action: 'getCart' },
                success: function(response) {
                    addLog('Usuario verificado - getCart exitoso');
                    resultsDiv.innerHTML = '<p class="success">✅ Usuario válido - Carrito accesible</p>';
                },
                error: function(xhr, status, error) {
                    addLog('Error verificando usuario: ' + error);
                    resultsDiv.innerHTML = '<p class="error">❌ Error de usuario: ' + error + '</p>';
                }
            });
        };

        // Función para abrir el carrito
        window.openCart = function() {
            addLog('Abriendo carrito...');
            if (typeof window.updateCartContent === 'function') {
                window.updateCartContent().then(() => {
                    const cartElement = document.getElementById('offcanvasCart');
                    if (!cartElement) {
                        addLog('Error: Elemento del carrito no encontrado');
                        return;
                    }
                    const offcanvasCart = new bootstrap.Offcanvas(cartElement);
                    offcanvasCart.show();
                });
            } else {
                addLog('Error: updateCartContent no está definida');
            }
        };

        // Función para probar obtener carrito
        window.testGetCart = function() {
            addLog('Probando obtener carrito...');
            const resultsDiv = document.getElementById('test-results');
            $.ajax({
                url: 'ajax/cart_operations.php',
                method: 'POST',
                data: { action: 'getCart' },
                success: function(response) {
                    addLog('Respuesta getCart: ' + JSON.stringify(response));
                    resultsDiv.innerHTML = '<p class="success">✅ Carrito obtenido: ' + JSON.stringify(response) + '</p>';
                },
                error: function(xhr, status, error) {
                    addLog('Error getCart: ' + error);
                    resultsDiv.innerHTML = '<p class="error">❌ Error: ' + error + '</p>';
                }
            });
        };

        // Inicialización cuando se carga la página
        document.addEventListener('DOMContentLoaded', function() {
            addLog('Página cargada - Prueba Final iniciada');
            addLog('jQuery disponible: ' + (typeof $ !== 'undefined'));
            addLog('Bootstrap disponible: ' + (typeof bootstrap !== 'undefined'));
            addLog('SweetAlert2 disponible: ' + (typeof Swal !== 'undefined'));
            addLog('addToCart disponible: ' + (typeof window.addToCart === 'function'));
            addLog('updateCartContent disponible: ' + (typeof window.updateCartContent === 'function'));
            addLog('forceCartUpdate disponible: ' + (typeof window.forceCartUpdate === 'function'));
            addLog('User ID en sesión: ' + <?php echo json_encode($_SESSION['user_id'] ?? 'No definido'); ?>);
        });
    </script>
</body>
</html> 