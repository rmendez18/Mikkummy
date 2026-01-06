<?php
session_start();
require_once 'config/database.php';
require_once 'includes/order_confirmation_mail.php';

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    echo "<h2>Error: Usuario no autenticado</h2>";
    echo "<p>Por favor inicia sesión para probar el sistema de correos.</p>";
    echo "<p><a href='login.php'>Ir al login</a></p>";
    exit;
}

echo "<h2>Prueba Mejorada del Sistema de Correos de Confirmación</h2>";
echo "<p><strong>Usuario ID:</strong> " . $_SESSION['user_id'] . "</p>";

try {
    // Verificar conexión a la base de datos
    echo "<h3>1. Verificando conexión a la base de datos...</h3>";
    $stmt = $conn->query("SELECT 1");
    echo "<p style='color: green;'>✅ Conexión a la base de datos exitosa</p>";
    
    // Verificar estructura de la tabla users
    echo "<h3>2. Verificando estructura de la tabla users...</h3>";
    $stmt = $conn->query("DESCRIBE users");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "<p>Columnas disponibles: " . implode(', ', $columns) . "</p>";
    
    // Obtener datos del usuario
    echo "<h3>3. Obteniendo datos del usuario...</h3>";
    $stmt = $conn->prepare("SELECT fullname, email, phone FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user_data = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user_data) {
        echo "<p style='color: red;'>❌ Error: No se encontraron datos del usuario con ID: " . $_SESSION['user_id'] . "</p>";
        
        // Mostrar todos los usuarios disponibles
        echo "<h4>Usuarios disponibles en la base de datos:</h4>";
        $stmt = $conn->query("SELECT id, fullname, email FROM users LIMIT 10");
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($users)) {
            echo "<p style='color: red;'>No hay usuarios en la base de datos.</p>";
        } else {
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr><th>ID</th><th>Nombre</th><th>Email</th></tr>";
            foreach ($users as $user) {
                echo "<tr>";
                echo "<td>" . $user['id'] . "</td>";
                echo "<td>" . htmlspecialchars($user['fullname']) . "</td>";
                echo "<td>" . htmlspecialchars($user['email']) . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
        exit;
    }
    
    echo "<p style='color: green;'>✅ Datos del usuario obtenidos correctamente</p>";
    echo "<p><strong>Usuario:</strong> " . htmlspecialchars($user_data['fullname']) . "</p>";
    echo "<p><strong>Email:</strong> " . htmlspecialchars($user_data['email']) . "</p>";
    echo "<p><strong>Teléfono:</strong> " . htmlspecialchars($user_data['phone'] ?? 'No proporcionado') . "</p>";
    
    // Verificar configuración de PHPMailer
    echo "<h3>4. Verificando configuración de PHPMailer...</h3>";
    if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        echo "<p style='color: green;'>✅ PHPMailer disponible</p>";
    } else {
        echo "<p style='color: red;'>❌ PHPMailer no disponible</p>";
        exit;
    }
    
    // Datos de prueba para la orden
    $order_data = [
        'order_number' => 'TEST_' . uniqid(),
        'total_amount' => 1250.50,
        'shipping_address' => 'Calle de Prueba 123, Ciudad de México, CDMX',
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    // Items de prueba
    $order_items = [
        [
            'product_name' => 'Croquetas Premium para Perros',
            'quantity' => 2,
            'price' => 450.00
        ],
        [
            'product_name' => 'Juguete Interactivo para Gatos',
            'quantity' => 1,
            'price' => 350.50
        ]
    ];
    
    echo "<h3>5. Datos de prueba preparados:</h3>";
    echo "<p><strong>Número de Orden:</strong> " . $order_data['order_number'] . "</p>";
    echo "<p><strong>Total:</strong> $" . number_format($order_data['total_amount'], 2) . "</p>";
    echo "<p><strong>Dirección:</strong> " . $order_data['shipping_address'] . "</p>";
    
    echo "<h3>6. Productos de prueba:</h3>";
    foreach ($order_items as $item) {
        echo "<p>- " . $item['product_name'] . " (x" . $item['quantity'] . ") - $" . number_format($item['price'], 2) . "</p>";
    }
    
    // Probar envío en modo desarrollo
    echo "<h3>7. Probando envío en modo DESARROLLO:</h3>";
    $result_dev = sendOrderConfirmationEmail($order_data, $user_data, $order_items, 'development');
    
    if ($result_dev) {
        echo "<p style='color: green;'>✅ Correo enviado exitosamente en modo desarrollo</p>";
    } else {
        echo "<p style='color: red;'>❌ Error al enviar correo en modo desarrollo</p>";
    }
    
    // Probar envío en modo producción
    echo "<h3>8. Probando envío en modo PRODUCCIÓN:</h3>";
    $result_prod = sendOrderConfirmationEmail($order_data, $user_data, $order_items, 'production');
    
    if ($result_prod) {
        echo "<p style='color: green;'>✅ Correo enviado exitosamente en modo producción</p>";
    } else {
        echo "<p style='color: red;'>❌ Error al enviar correo en modo producción</p>";
    }
    
    echo "<h3>9. Verificación de Configuración SMTP:</h3>";
    echo "<ul>";
    echo "<li><strong>Host:</strong> smtp.hostinger.com</li>";
    echo "<li><strong>Puerto:</strong> 465</li>";
    echo "<li><strong>Usuario:</strong> atencionalcliente@mikummy.com</li>";
    echo "<li><strong>Seguridad:</strong> SSL/TLS</li>";
    echo "</ul>";
    
    echo "<h3>10. Logs de Error:</h3>";
    $log_file = __DIR__ . '/error.log';
    if (file_exists($log_file)) {
        $logs = file_get_contents($log_file);
        if (!empty($logs)) {
            echo "<pre style='background: #f5f5f5; padding: 10px; border-radius: 5px; max-height: 200px; overflow-y: auto;'>";
            echo htmlspecialchars($logs);
            echo "</pre>";
        } else {
            echo "<p>No hay logs de error recientes.</p>";
        }
    } else {
        echo "<p>Archivo de log no encontrado.</p>";
    }
    
    echo "<h3>11. Información del Sistema:</h3>";
    echo "<ul>";
    echo "<li><strong>PHP Version:</strong> " . phpversion() . "</li>";
    echo "<li><strong>Server:</strong> " . $_SERVER['SERVER_SOFTWARE'] . "</li>";
    echo "<li><strong>Host:</strong> " . $_SERVER['HTTP_HOST'] . "</li>";
    echo "<li><strong>Document Root:</strong> " . $_SERVER['DOCUMENT_ROOT'] . "</li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><strong>Stack trace:</strong></p>";
    echo "<pre style='background: #f5f5f5; padding: 10px; border-radius: 5px;'>";
    echo htmlspecialchars($e->getTraceAsString());
    echo "</pre>";
}

echo "<hr>";
echo "<h3>📧 Instrucciones:</h3>";
echo "<ol>";
echo "<li>Revisa tu bandeja de entrada para verificar si recibiste el correo de confirmación.</li>";
echo "<li>En modo desarrollo, el correo puede ir a la carpeta de spam.</li>";
echo "<li>En producción, el correo se envía normalmente.</li>";
echo "<li>Si hay errores, revisa los logs mostrados arriba.</li>";
echo "</ol>";

echo "<h3>🔧 Solución de Problemas:</h3>";
echo "<ul>";
echo "<li><strong>Error de autenticación SMTP:</strong> Verificar credenciales en includes/order_confirmation_mail.php</li>";
echo "<li><strong>Correo no recibido:</strong> Revisar carpeta de spam y configuración del servidor</li>";
echo "<li><strong>Error de PHPMailer:</strong> Verificar instalación y dependencias</li>";
echo "<li><strong>Error de base de datos:</strong> Verificar conexión y estructura de tablas</li>";
echo "</ul>";
?> 