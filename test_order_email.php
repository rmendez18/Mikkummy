<?php
session_start();
require_once 'config/database.php';
require_once 'includes/order_confirmation_mail.php';

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    echo "Error: Usuario no autenticado. Por favor inicia sesión.";
    exit;
}

echo "<h2>Prueba de Sistema de Correos de Confirmación</h2>";

try {
    // Obtener datos del usuario
    $stmt = $conn->prepare("SELECT fullname, email, phone FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user_data = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user_data) {
        echo "<p style='color: red;'>Error: No se encontraron datos del usuario.</p>";
        exit;
    }
    
    echo "<p><strong>Usuario:</strong> " . htmlspecialchars($user_data['fullname']) . "</p>";
    echo "<p><strong>Email:</strong> " . htmlspecialchars($user_data['email']) . "</p>";
    echo "<p><strong>Teléfono:</strong> " . htmlspecialchars($user_data['phone'] ?? 'No proporcionado') . "</p>";
    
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
    
    echo "<h3>Datos de Prueba:</h3>";
    echo "<p><strong>Número de Orden:</strong> " . $order_data['order_number'] . "</p>";
    echo "<p><strong>Total:</strong> $" . number_format($order_data['total_amount'], 2) . "</p>";
    echo "<p><strong>Dirección:</strong> " . $order_data['shipping_address'] . "</p>";
    
    echo "<h3>Productos:</h3>";
    foreach ($order_items as $item) {
        echo "<p>- " . $item['product_name'] . " (x" . $item['quantity'] . ") - $" . number_format($item['price'], 2) . "</p>";
    }
    
    // Probar envío en modo desarrollo
    echo "<h3>Probando envío en modo DESARROLLO:</h3>";
    $result_dev = sendOrderConfirmationEmail($order_data, $user_data, $order_items, 'development');
    
    if ($result_dev) {
        echo "<p style='color: green;'>✅ Correo enviado exitosamente en modo desarrollo</p>";
    } else {
        echo "<p style='color: red;'>❌ Error al enviar correo en modo desarrollo</p>";
    }
    
    // Probar envío en modo producción
    echo "<h3>Probando envío en modo PRODUCCIÓN:</h3>";
    $result_prod = sendOrderConfirmationEmail($order_data, $user_data, $order_items, 'production');
    
    if ($result_prod) {
        echo "<p style='color: green;'>✅ Correo enviado exitosamente en modo producción</p>";
    } else {
        echo "<p style='color: red;'>❌ Error al enviar correo en modo producción</p>";
    }
    
    echo "<h3>Verificación de Configuración:</h3>";
    
    // Verificar configuración de PHPMailer
    echo "<p><strong>PHPMailer:</strong> ";
    if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        echo "✅ Disponible</p>";
    } else {
        echo "❌ No disponible</p>";
    }
    
    // Verificar configuración SMTP
    echo "<p><strong>Configuración SMTP:</strong></p>";
    echo "<ul>";
    echo "<li>Host: smtp.hostinger.com</li>";
    echo "<li>Puerto: 465</li>";
    echo "<li>Usuario: atencionalcliente@mikummy.com</li>";
    echo "<li>Seguridad: SSL/TLS</li>";
    echo "</ul>";
    
    echo "<h3>Logs de Error:</h3>";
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
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><strong>Stack trace:</strong></p>";
    echo "<pre style='background: #f5f5f5; padding: 10px; border-radius: 5px;'>";
    echo htmlspecialchars($e->getTraceAsString());
    echo "</pre>";
}

echo "<hr>";
echo "<p><strong>Nota:</strong> Revisa tu bandeja de entrada para verificar si recibiste el correo de confirmación.</p>";
echo "<p><strong>Importante:</strong> En modo desarrollo, el correo se envía pero puede ir a spam. En producción, el correo se envía normalmente.</p>";
?> 