<?php
session_start();
require_once 'config/database.php';

// Verificar si el usuario está logueado
if (!isset($_SESSION['user_id'])) {
    echo "<h2>Error: Usuario no logueado</h2>";
    echo "<p>Debes iniciar sesión para probar el carrito.</p>";
    echo "<a href='login.php'>Ir al login</a>";
    exit;
}

$user_id = $_SESSION['user_id'];

// Obtener información del usuario
$stmt = $conn->prepare("SELECT username, email FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Obtener productos disponibles
$stmt = $conn->prepare("SELECT id, name, price, image_url FROM products WHERE status = 'active' LIMIT 5");
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener items del carrito
$stmt = $conn->prepare("
    SELECT c.id, c.quantity, p.name, p.price, p.image_url, p.description 
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.user_id = ?
");
$stmt->execute([$user_id]);
$cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calcular total del carrito
$total = 0;
foreach ($cart_items as $item) {
    $total += $item['price'] * $item['quantity'];
}

// Obtener contador del carrito
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM cart WHERE user_id = ?");
$stmt->execute([$user_id]);
$cart_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test - Carrito de Compras</title>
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
        .product-card {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px;
            margin: 10px 0;
        }
        .cart-item {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px;
            margin: 10px 0;
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <h1>Test - Carrito de Compras</h1>
        <p><strong>Usuario:</strong> <?php echo htmlspecialchars($user['username']); ?> (<?php echo htmlspecialchars($user['email']); ?>)</p>
        
        <!-- Test 1: Verificar contador del carrito -->
        <div class="test-section">
            <h3>Test 1: Contador del Carrito</h3>
            <div class="test-result <?php echo $cart_count > 0 ? 'test-success' : 'test-warning'; ?>">
                <strong>Contador actual:</strong> <?php echo $cart_count; ?> items
            </div>
            <button class="btn btn-primary" onclick="testCartCounter()">Probar actualización del contador</button>
            <div id="counter-result"></div>
        </div>

        <!-- Test 2: Verificar items del carrito -->
        <div class="test-section">
            <h3>Test 2: Items del Carrito</h3>
            <?php if (empty($cart_items)): ?>
                <div class="test-result test-warning">
                    <strong>Estado:</strong> El carrito está vacío
                </div>
            <?php else: ?>
                <div class="test-result test-success">
                    <strong>Items encontrados:</strong> <?php echo count($cart_items); ?>
                </div>
                <div class="cart-items">
                    <?php foreach ($cart_items as $item): ?>
                        <div class="cart-item">
                            <div class="row">
                                <div class="col-md-2">
                                    <img src="<?php echo htmlspecialchars($item['image_url']); ?>" 
                                         alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                         style="width: 60px; height: 60px; object-fit: cover; border-radius: 4px;"
                                         onerror="this.src='images/default-product.jpg'">
                                </div>
                                <div class="col-md-6">
                                    <h6><?php echo htmlspecialchars($item['name']); ?></h6>
                                    <small class="text-muted"><?php echo htmlspecialchars($item['description']); ?></small>
                                </div>
                                <div class="col-md-2">
                                    <strong>$<?php echo number_format($item['price'], 2); ?></strong>
                                </div>
                                <div class="col-md-2">
                                    <span class="badge bg-primary">Cantidad: <?php echo $item['quantity']; ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="mt-3">
                    <strong>Total del carrito:</strong> $<?php echo number_format($total, 2); ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Test 3: Agregar productos al carrito -->
        <div class="test-section">
            <h3>Test 3: Agregar Productos al Carrito</h3>
            <?php if (empty($products)): ?>
                <div class="test-result test-error">
                    <strong>Error:</strong> No hay productos disponibles para agregar al carrito
                </div>
            <?php else: ?>
                <div class="test-result test-success">
                    <strong>Productos disponibles:</strong> <?php echo count($products); ?>
                </div>
                <div class="products-list">
                    <?php foreach ($products as $product): ?>
                        <div class="product-card">
                            <div class="row">
                                <div class="col-md-2">
                                    <img src="<?php echo htmlspecialchars($product['image_url']); ?>" 
                                         alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                         style="width: 60px; height: 60px; object-fit: cover; border-radius: 4px;"
                                         onerror="this.src='images/default-product.jpg'">
                                </div>
                                <div class="col-md-6">
                                    <h6><?php echo htmlspecialchars($product['name']); ?></h6>
                                </div>
                                <div class="col-md-2">
                                    <strong>$<?php echo number_format($product['price'], 2); ?></strong>
                                </div>
                                <div class="col-md-2">
                                    <button class="btn btn-success btn-sm" onclick="testAddToCart(<?php echo $product['id']; ?>)">
                                        Agregar
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Test 4: Probar funciones JavaScript -->
        <div class="test-section">
            <h3>Test 4: Funciones JavaScript</h3>
            <div class="row">
                <div class="col-md-4">
                    <button class="btn btn-primary" onclick="testUpdateCartContent()">Probar updateCartContent()</button>
                </div>
                <div class="col-md-4">
                    <button class="btn btn-info" onclick="testUpdateCartCounter()">Probar updateCartCounter()</button>
                </div>
                <div class="col-md-4">
                    <button class="btn btn-warning" onclick="testOffcanvasCart()">Probar apertura del carrito</button>
                </div>
            </div>
            <div id="js-test-result" class="mt-3"></div>
        </div>

        <!-- Test 5: Verificar archivos necesarios -->
        <div class="test-section">
            <h3>Test 5: Archivos Necesarios</h3>
            <?php
            $required_files = [
                'get_cart_count.php',
                'ajax/cart_operations.php',
                'js/cart.js',
                'includes/cart_counter.php',
                'includes/cart_sidebar.php'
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

        <!-- Navegación -->
        <div class="test-section">
            <h3>Navegación</h3>
            <a href="index.php" class="btn btn-primary">Ir a Index</a>
            <a href="shop.php" class="btn btn-secondary">Ir a Shop</a>
            <a href="profile_user.php" class="btn btn-info">Ir a Perfil</a>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        // Test 1: Contador del carrito
        async function testCartCounter() {
            try {
                const response = await fetch('get_cart_count.php');
                const data = await response.json();
                
                const resultDiv = document.getElementById('counter-result');
                if (data.success) {
                    resultDiv.innerHTML = `<div class='test-result test-success'>✓ Contador actualizado: ${data.count} items</div>`;
                } else {
                    resultDiv.innerHTML = `<div class='test-result test-error'>✗ Error al obtener contador</div>`;
                }
            } catch (error) {
                document.getElementById('counter-result').innerHTML = `<div class='test-result test-error'>✗ Error: ${error.message}</div>`;
            }
        }

        // Test 2: Agregar al carrito
        async function testAddToCart(productId) {
            try {
                const response = await fetch('ajax/cart_operations.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=addToCart&productId=${productId}&quantity=1`
                });

                const data = await response.json();
                
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: '¡Producto agregado!',
                        text: 'El producto ha sido agregado al carrito correctamente',
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: data.message || 'Error al agregar el producto'
                    });
                }
            } catch (error) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Error de conexión: ' + error.message
                });
            }
        }

        // Test 3: Funciones JavaScript
        async function testUpdateCartContent() {
            const resultDiv = document.getElementById('js-test-result');
            if (typeof updateCartContent === 'function') {
                resultDiv.innerHTML = `<div class='test-result test-success'>✓ updateCartContent() está disponible</div>`;
            } else {
                resultDiv.innerHTML = `<div class='test-result test-error'>✗ updateCartContent() NO está disponible</div>`;
            }
        }

        async function testUpdateCartCounter() {
            const resultDiv = document.getElementById('js-test-result');
            if (typeof updateCartCounter === 'function') {
                resultDiv.innerHTML = `<div class='test-result test-success'>✓ updateCartCounter() está disponible</div>`;
            } else {
                resultDiv.innerHTML = `<div class='test-result test-error'>✗ updateCartCounter() NO está disponible</div>`;
            }
        }

        function testOffcanvasCart() {
            const resultDiv = document.getElementById('js-test-result');
            const offcanvasCart = document.getElementById('offcanvasCart');
            if (offcanvasCart) {
                resultDiv.innerHTML = `<div class='test-result test-success'>✓ Elemento offcanvasCart encontrado</div>`;
                // Intentar abrir el offcanvas
                const bsOffcanvas = new bootstrap.Offcanvas(offcanvasCart);
                bsOffcanvas.show();
            } else {
                resultDiv.innerHTML = `<div class='test-result test-error'>✗ Elemento offcanvasCart NO encontrado</div>`;
            }
        }

        // Cargar funciones del carrito
        document.addEventListener('DOMContentLoaded', function() {
            // Verificar si las funciones están disponibles
            setTimeout(() => {
                const resultDiv = document.getElementById('js-test-result');
                let status = '';
                
                if (typeof updateCartContent === 'function') {
                    status += '<div class="test-result test-success">✓ updateCartContent() disponible</div>';
                } else {
                    status += '<div class="test-result test-error">✗ updateCartContent() NO disponible</div>';
                }
                
                if (typeof updateCartCounter === 'function') {
                    status += '<div class="test-result test-success">✓ updateCartCounter() disponible</div>';
                } else {
                    status += '<div class="test-result test-error">✗ updateCartCounter() NO disponible</div>';
                }
                
                resultDiv.innerHTML = status;
            }, 1000);
        });
    </script>
</body>
</html> 