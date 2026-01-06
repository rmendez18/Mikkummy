<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    echo "<h2>Debes iniciar sesión para probar el carrito</h2>";
    echo "<a href='login.php'>Ir al login</a>";
    exit;
}

$user_id = $_SESSION['user_id'];

// Obtener información del usuario
$stmt = $conn->prepare("SELECT username, email FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Obtener contador del carrito
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM cart WHERE user_id = ?");
$stmt->execute([$user_id]);
$cart_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Obtener items del carrito
$stmt = $conn->prepare("
    SELECT c.id, c.quantity, p.name, p.price, p.image_url 
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.user_id = ?
");
$stmt->execute([$user_id]);
$cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test - Carrito en Todas las Páginas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/iconify-icon@1.0.7/dist/iconify-icon.min.css" rel="stylesheet">
    <style>
        .test-section {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }
        .test-result {
            padding: 10px;
            border-radius: 4px;
            margin: 10px 0;
        }
        .test-success {
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }
        .test-error {
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }
        .test-warning {
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
        }
        .page-link {
            display: inline-block;
            margin: 5px;
            padding: 10px 15px;
            background: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background 0.3s;
        }
        .page-link:hover {
            background: #0056b3;
            color: white;
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <h1>Test - Carrito en Todas las Páginas</h1>
        <p><strong>Usuario:</strong> <?php echo htmlspecialchars($user['username']); ?> (<?php echo htmlspecialchars($user['email']); ?>)</p>
        
        <!-- Estado del Carrito -->
        <div class="test-section">
            <h3>Estado del Carrito</h3>
            <div class="test-result <?php echo $cart_count > 0 ? 'test-success' : 'test-warning'; ?>">
                <strong>Contador:</strong> <?php echo $cart_count; ?> items
            </div>
            <div class="test-result <?php echo count($cart_items) > 0 ? 'test-success' : 'test-warning'; ?>">
                <strong>Items en carrito:</strong> <?php echo count($cart_items); ?>
            </div>
            
            <?php if ($cart_count != count($cart_items)): ?>
                <div class="test-result test-error">
                    ⚠️ El contador no coincide con los items mostrados
                </div>
            <?php else: ?>
                <div class="test-result test-success">
                    ✅ El contador coincide con los items
                </div>
            <?php endif; ?>
            
            <?php if (!empty($cart_items)): ?>
                <h4>Items del Carrito:</h4>
                <ul class="list-group">
                    <?php foreach ($cart_items as $item): ?>
                        <li class="list-group-item">
                            <strong><?php echo htmlspecialchars($item['name']); ?></strong>
                            <br>
                            Cantidad: <?php echo $item['quantity']; ?> | 
                            Precio: $<?php echo number_format($item['price'], 2); ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <!-- Pruebas de Funciones -->
        <div class="test-section">
            <h3>Pruebas de Funciones</h3>
            <button class="btn btn-primary" onclick="testCartCounter()">Probar Contador</button>
            <button class="btn btn-success" onclick="testCartContent()">Probar Contenido</button>
            <button class="btn btn-info" onclick="testCartFunctions()">Probar Funciones</button>
            
            <div id="test-results" class="mt-3"></div>
        </div>

        <!-- Navegación a Páginas -->
        <div class="test-section">
            <h3>Navegación a Páginas</h3>
            <p>Haz clic en cada página para probar el carrito:</p>
            
            <a href="index.php" class="page-link">
                <iconify-icon icon="mdi:home"></iconify-icon>
                Index.php
            </a>
            
            <a href="blog.php" class="page-link">
                <iconify-icon icon="mdi:post"></iconify-icon>
                Blog.php
            </a>
            
            <a href="contact.php" class="page-link">
                <iconify-icon icon="mdi:phone"></iconify-icon>
                Contact.php
            </a>
            
            <a href="shop.php" class="page-link">
                <iconify-icon icon="mdi:store"></iconify-icon>
                Shop.php
            </a>
        </div>

        <!-- Instrucciones de Prueba -->
        <div class="test-section">
            <h3>Instrucciones de Prueba</h3>
            <div class="alert alert-info">
                <h5>Para cada página:</h5>
                <ol>
                    <li>Haz clic en el icono del carrito</li>
                    <li>Verifica que se muestren los productos del carrito</li>
                    <li>Verifica que el contador coincida con los items</li>
                    <li>Prueba cerrar el carrito (no debe quedar ventana adicional)</li>
                    <li>Prueba agregar/remover productos si es posible</li>
                </ol>
            </div>
        </div>

        <!-- Estado de Archivos -->
        <div class="test-section">
            <h3>Estado de Archivos</h3>
            <?php
            $required_files = [
                'index.php',
                'blog.php', 
                'contact.php',
                'includes/cart_counter.php',
                'includes/cart_sidebar.php',
                'js/cart.js',
                'get_cart_count.php',
                'ajax/cart_operations.php'
            ];
            
            foreach ($required_files as $file) {
                if (file_exists($file)) {
                    echo "<div class='test-result test-success'>✓ $file existe</div>";
                } else {
                    echo "<div class='test-result test-error'>✗ $file NO existe</div>";
                }
            }
            ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        // Test 1: Contador del carrito
        async function testCartCounter() {
            try {
                const response = await fetch('get_cart_count.php');
                const data = await response.json();
                
                const results = document.getElementById('test-results');
                if (data.success) {
                    results.innerHTML = `<div class='test-result test-success'>✅ Contador: ${data.count} items</div>`;
                } else {
                    results.innerHTML = `<div class='test-result test-error'>❌ Error al obtener contador</div>`;
                }
            } catch (error) {
                document.getElementById('test-results').innerHTML = `<div class='test-result test-error'>❌ Error: ${error.message}</div>`;
            }
        }

        // Test 2: Contenido del carrito
        async function testCartContent() {
            try {
                const response = await fetch('ajax/cart_operations.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'action=getCart'
                });

                const data = await response.json();
                
                const results = document.getElementById('test-results');
                if (data.success && data.data && data.data.items) {
                    results.innerHTML = `<div class='test-result test-success'>✅ Items obtenidos: ${data.data.items.length}</div>`;
                } else {
                    results.innerHTML = `<div class='test-result test-error'>❌ Error al obtener items</div>`;
                }
            } catch (error) {
                document.getElementById('test-results').innerHTML = `<div class='test-result test-error'>❌ Error: ${error.message}</div>`;
            }
        }

        // Test 3: Funciones del carrito
        function testCartFunctions() {
            const results = document.getElementById('test-results');
            let status = '';
            
            if (typeof updateCartContent === 'function') {
                status += '<div class="test-result test-success">✅ updateCartContent() disponible</div>';
            } else {
                status += '<div class="test-result test-error">❌ updateCartContent() NO disponible</div>';
            }
            
            if (typeof updateCartCounter === 'function') {
                status += '<div class="test-result test-success">✅ updateCartCounter() disponible</div>';
            } else {
                status += '<div class="test-result test-error">❌ updateCartCounter() NO disponible</div>';
            }
            
            if (typeof addToCart === 'function') {
                status += '<div class="test-result test-success">✅ addToCart() disponible</div>';
            } else {
                status += '<div class="test-result test-error">❌ addToCart() NO disponible</div>';
            }
            
            if (typeof removeFromCart === 'function') {
                status += '<div class="test-result test-success">✅ removeFromCart() disponible</div>';
            } else {
                status += '<div class="test-result test-error">❌ removeFromCart() NO disponible</div>';
            }
            
            if (typeof updateQuantity === 'function') {
                status += '<div class="test-result test-success">✅ updateQuantity() disponible</div>';
            } else {
                status += '<div class="test-result test-error">❌ updateQuantity() NO disponible</div>';
            }
            
            results.innerHTML = status;
        }

        // Cargar funciones del carrito
        document.addEventListener('DOMContentLoaded', function() {
            // Verificar si las funciones están disponibles
            setTimeout(() => {
                const results = document.getElementById('test-results');
                let status = '';
                
                if (typeof updateCartContent === 'function') {
                    status += '<div class="test-result test-success">✅ updateCartContent() disponible</div>';
                } else {
                    status += '<div class="test-result test-error">❌ updateCartContent() NO disponible</div>';
                }
                
                if (typeof updateCartCounter === 'function') {
                    status += '<div class="test-result test-success">✅ updateCartCounter() disponible</div>';
                } else {
                    status += '<div class="test-result test-error">❌ updateCartCounter() NO disponible</div>';
                }
                
                if (typeof addToCart === 'function') {
                    status += '<div class="test-result test-success">✅ addToCart() disponible</div>';
                } else {
                    status += '<div class="test-result test-error">❌ addToCart() NO disponible</div>';
                }
                
                results.innerHTML = status;
            }, 1000);
        });
    </script>
</body>
</html> 