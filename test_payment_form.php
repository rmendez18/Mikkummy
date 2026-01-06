<?php
// Prueba del formulario de pago
echo "<h2>Prueba del Formulario de Pago</h2>";

// Verificar configuración
require_once 'config/clip_config.php';

echo "<h3>Configuración Actual:</h3>";
echo "<p><strong>Modo:</strong> " . CLIP_MODE . "</p>";
echo "<p><strong>API URL Final:</strong> " . (defined('CLIP_API_URL_FINAL') ? CLIP_API_URL_FINAL : 'No definida') . "</p>";

// Verificar archivos
echo "<h3>Archivos de Pago:</h3>";
$files = [
    'payment_form.php',
    'process_direct_payment.php',
    'single_product.php'
];

foreach ($files as $file) {
    if (file_exists($file)) {
        echo "<p><strong>$file:</strong> ✅ Existe</p>";
    } else {
        echo "<p><strong>$file:</strong> ❌ No existe</p>";
    }
}

// Verificar base de datos
echo "<h3>Base de Datos:</h3>";
try {
    require_once 'config/database.php';
    
    // Verificar tabla users
    $stmt = $conn->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() > 0) {
        echo "<p><strong>Tabla users:</strong> ✅ Existe</p>";
        
        // Verificar columnas necesarias
        $stmt = $conn->query("DESCRIBE users");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $required_columns = ['id', 'fullname', 'email', 'phone', 'address'];
        
        foreach ($required_columns as $column) {
            if (in_array($column, $columns)) {
                echo "<p><strong>Columna $column:</strong> ✅ Existe</p>";
            } else {
                echo "<p><strong>Columna $column:</strong> ❌ No existe</p>";
            }
        }
    } else {
        echo "<p><strong>Tabla users:</strong> ❌ No existe</p>";
    }
    
    // Verificar tabla orders
    $stmt = $conn->query("SHOW TABLES LIKE 'orders'");
    if ($stmt->rowCount() > 0) {
        echo "<p><strong>Tabla orders:</strong> ✅ Existe</p>";
    } else {
        echo "<p><strong>Tabla orders:</strong> ❌ No existe</p>";
    }
    
    // Verificar tabla order_items
    $stmt = $conn->query("SHOW TABLES LIKE 'order_items'");
    if ($stmt->rowCount() > 0) {
        echo "<p><strong>Tabla order_items:</strong> ✅ Existe</p>";
    } else {
        echo "<p><strong>Tabla order_items:</strong> ❌ No existe</p>";
    }
    
} catch (Exception $e) {
    echo "<p><strong>Error de base de datos:</strong> ❌ " . $e->getMessage() . "</p>";
}

// Verificar productos de prueba
echo "<h3>Productos de Prueba:</h3>";
try {
    $stmt = $conn->prepare("SELECT id, name, price, status FROM products WHERE status = 'active' LIMIT 5");
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($products) > 0) {
        echo "<p><strong>Productos disponibles:</strong> ✅ " . count($products) . " productos</p>";
        foreach ($products as $product) {
            echo "<p>- ID: {$product['id']}, Nombre: {$product['name']}, Precio: \${$product['price']}</p>";
        }
    } else {
        echo "<p><strong>Productos:</strong> ❌ No hay productos activos</p>";
    }
} catch (Exception $e) {
    echo "<p><strong>Error al obtener productos:</strong> ❌ " . $e->getMessage() . "</p>";
}

// Verificar usuarios de prueba
echo "<h3>Usuarios de Prueba:</h3>";
try {
    $stmt = $conn->prepare("SELECT id, fullname, email FROM users LIMIT 5");
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($users) > 0) {
        echo "<p><strong>Usuarios disponibles:</strong> ✅ " . count($users) . " usuarios</p>";
        foreach ($users as $user) {
            echo "<p>- ID: {$user['id']}, Nombre: {$user['fullname']}, Email: {$user['email']}</p>";
        }
    } else {
        echo "<p><strong>Usuarios:</strong> ❌ No hay usuarios</p>";
    }
} catch (Exception $e) {
    echo "<p><strong>Error al obtener usuarios:</strong> ❌ " . $e->getMessage() . "</p>";
}

// Enlaces de prueba
echo "<h3>Enlaces de Prueba:</h3>";
if (count($products) > 0) {
    $product = $products[0];
    echo "<p><strong>Formulario de pago:</strong> <a href='payment_form.php?product_id={$product['id']}&quantity=1' target='_blank'>Probar formulario</a></p>";
    echo "<p><strong>Producto individual:</strong> <a href='single_product.php?id={$product['id']}' target='_blank'>Ver producto</a></p>";
}

echo "<h3>Instrucciones de Prueba:</h3>";
echo "<ol>";
echo "<li>Hacer clic en 'Probar formulario' para abrir el formulario de pago</li>";
echo "<li>Completar todos los campos requeridos</li>";
echo "<li>Hacer clic en 'Realizar Pago'</li>";
echo "<li>Verificar que se procese correctamente</li>";
echo "</ol>";

echo "<h3>Notas:</h3>";
echo "<ul>";
echo "<li>En modo desarrollo, el pago se simula sin redirigir a Clip</li>";
echo "<li>En modo producción, se redirige a Clip para procesar el pago real</li>";
echo "<li>Los datos del usuario se actualizan automáticamente en la base de datos</li>";
echo "<li>Se envía un correo de confirmación al completar la orden</li>";
echo "</ul>";
?> 