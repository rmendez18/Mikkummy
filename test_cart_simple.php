<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    echo "<h2>Debes iniciar sesión para probar el carrito</h2>";
    echo "<a href='login.php'>Ir al login</a>";
    exit;
}

$user_id = $_SESSION['user_id'];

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
    <title>Test Carrito Simple</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <h1>Test Carrito Simple</h1>
        
        <div class="row">
            <div class="col-md-6">
                <h3>Estado del Carrito</h3>
                <p><strong>Contador:</strong> <?php echo $cart_count; ?> items</p>
                <p><strong>Items en carrito:</strong> <?php echo count($cart_items); ?></p>
                
                <?php if ($cart_count != count($cart_items)): ?>
                    <div class="alert alert-warning">
                        ⚠️ El contador no coincide con los items mostrados
                    </div>
                <?php else: ?>
                    <div class="alert alert-success">
                        ✅ El contador coincide con los items
                    </div>
                <?php endif; ?>
                
                <h4>Items del Carrito:</h4>
                <?php if (empty($cart_items)): ?>
                    <p class="text-muted">El carrito está vacío</p>
                <?php else: ?>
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
            
            <div class="col-md-6">
                <h3>Pruebas</h3>
                <button class="btn btn-primary" onclick="testCartCounter()">Probar Contador</button>
                <button class="btn btn-success" onclick="testCartContent()">Probar Contenido</button>
                <button class="btn btn-info" onclick="window.location.href='index.php'">Ir a Index</button>
                
                <div id="test-results" class="mt-3"></div>
            </div>
        </div>
    </div>

    <script>
        async function testCartCounter() {
            try {
                const response = await fetch('get_cart_count.php');
                const data = await response.json();
                
                const results = document.getElementById('test-results');
                if (data.success) {
                    results.innerHTML = `<div class="alert alert-success">✅ Contador: ${data.count} items</div>`;
                } else {
                    results.innerHTML = `<div class="alert alert-danger">❌ Error al obtener contador</div>`;
                }
            } catch (error) {
                document.getElementById('test-results').innerHTML = `<div class="alert alert-danger">❌ Error: ${error.message}</div>`;
            }
        }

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
                    results.innerHTML = `<div class="alert alert-success">✅ Items obtenidos: ${data.data.items.length}</div>`;
                } else {
                    results.innerHTML = `<div class="alert alert-danger">❌ Error al obtener items</div>`;
                }
            } catch (error) {
                document.getElementById('test-results').innerHTML = `<div class="alert alert-danger">❌ Error: ${error.message}</div>`;
            }
        }
    </script>
</body>
</html> 