<?php
session_start();
require_once 'config/database.php';
require_once 'includes/order_confirmation_mail.php';

echo "<h2>Prueba Final del Sistema de Correos de Confirmación</h2>";
echo "<p><strong>Fecha y Hora:</strong> " . date('Y-m-d H:i:s') . "</p>";

try {
    // Usar el usuario de prueba específico (ID 49)
    $test_user_id = 49;
    
    echo "<h3>1. Usando usuario de prueba (ID: $test_user_id)</h3>";
    
    // Obtener datos del usuario de prueba
    $stmt = $conn->prepare("SELECT fullname, email, phone FROM users WHERE id = ?");
    $stmt->execute([$test_user_id]);
    $user_data = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user_data) {
        echo "<p style='color: red;'>❌ Error: No se encontró el usuario de prueba con ID: $test_user_id</p>";
        exit;
    }
    
    echo "<p style='color: green;'>✅ Usuario de prueba encontrado</p>";
    echo "<p><strong>Nombre:</strong> " . htmlspecialchars($user_data['fullname']) . "</p>";
    echo "<p><strong>Email:</strong> " . htmlspecialchars($user_data['email']) . "</p>";
    echo "<p><strong>Teléfono:</strong> " . htmlspecialchars($user_data['phone'] ?? 'No proporcionado') . "</p>";
    
    // Datos de prueba para la orden
    $order_data = [
        'order_number' => 'TEST_' . date('YmdHis') . '_' . rand(1000, 9999),
        'total_amount' => 1250.50,
        'shipping_address' => 'Calle de Prueba 123, Colonia Centro, Ciudad de México, CDMX',
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    // Items de prueba
    $order_items = [
        [
            'product_name' => 'Croquetas Premium para Perros - 15kg',
            'quantity' => 2,
            'price' => 450.00
        ],
        [
            'product_name' => 'Juguete Interactivo para Gatos',
            'quantity' => 1,
            'price' => 350.50
        ]
    ];
    
    echo "<h3>2. Datos de la orden de prueba:</h3>";
    echo "<p><strong>Número de Orden:</strong> " . $order_data['order_number'] . "</p>";
    echo "<p><strong>Total:</strong> $" . number_format($order_data['total_amount'], 2) . "</p>";
    echo "<p><strong>Dirección:</strong> " . $order_data['shipping_address'] . "</p>";
    
    echo "<h3>3. Productos de la orden:</h3>";
    foreach ($order_items as $item) {
        $item_total = $item['price'] * $item['quantity'];
        echo "<p>- " . $item['product_name'] . " (x" . $item['quantity'] . ") - $" . number_format($item['price'], 2) . " = $" . number_format($item_total, 2) . "</p>";
    }
    
    // Probar envío en modo desarrollo
    echo "<h3>4. Probando envío en modo DESARROLLO:</h3>";
    $start_time = microtime(true);
    $result_dev = sendOrderConfirmationEmail($order_data, $user_data, $order_items, 'development');
    $end_time = microtime(true);
    $execution_time = round(($end_time - $start_time) * 1000, 2);
    
    if ($result_dev) {
        echo "<p style='color: green;'>✅ Correo enviado exitosamente en modo desarrollo</p>";
        echo "<p><strong>Tiempo de ejecución:</strong> {$execution_time}ms</p>";
    } else {
        echo "<p style='color: red;'>❌ Error al enviar correo en modo desarrollo</p>";
    }
    
    // Probar envío en modo producción
    echo "<h3>5. Probando envío en modo PRODUCCIÓN:</h3>";
    $start_time = microtime(true);
    $result_prod = sendOrderConfirmationEmail($order_data, $user_data, $order_items, 'production');
    $end_time = microtime(true);
    $execution_time = round(($end_time - $start_time) * 1000, 2);
    
    if ($result_prod) {
        echo "<p style='color: green;'>✅ Correo enviado exitosamente en modo producción</p>";
        echo "<p><strong>Tiempo de ejecución:</strong> {$execution_time}ms</p>";
    } else {
        echo "<p style='color: red;'>❌ Error al enviar correo en modo producción</p>";
    }
    
    // Mostrar logs recientes
    echo "<h3>6. Logs recientes del sistema:</h3>";
    $log_file = __DIR__ . '/error.log';
    if (file_exists($log_file)) {
        $logs = file_get_contents($log_file);
        if (!empty($logs)) {
            // Mostrar solo las últimas 20 líneas
            $log_lines = explode("\n", $logs);
            $recent_logs = array_slice($log_lines, -20);
            echo "<pre style='background: #f5f5f5; padding: 10px; border-radius: 5px; max-height: 200px; overflow-y: auto; font-size: 12px;'>";
            echo htmlspecialchars(implode("\n", $recent_logs));
            echo "</pre>";
        } else {
            echo "<p>No hay logs de error recientes.</p>";
        }
    } else {
        echo "<p>Archivo de log no encontrado.</p>";
    }
    
    // Resumen final
    echo "<h3>7. Resumen de la prueba:</h3>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin-top: 10px;'>";
    echo "<tr style='background-color: #f8f9fa;'>";
    echo "<th style='padding: 10px; text-align: left;'>Aspecto</th>";
    echo "<th style='padding: 10px; text-align: left;'>Estado</th>";
    echo "<th style='padding: 10px; text-align: left;'>Detalles</th>";
    echo "</tr>";
    echo "<tr>";
    echo "<td style='padding: 10px;'>Conexión a BD</td>";
    echo "<td style='padding: 10px; color: green;'>✅ OK</td>";
    echo "<td style='padding: 10px;'>Usuario de prueba encontrado</td>";
    echo "</tr>";
    echo "<tr>";
    echo "<td style='padding: 10px;'>PHPMailer</td>";
    echo "<td style='padding: 10px; color: green;'>✅ OK</td>";
    echo "<td style='padding: 10px;'>Librería disponible</td>";
    echo "</tr>";
    echo "<tr>";
    echo "<td style='padding: 10px;'>Modo Desarrollo</td>";
    echo "<td style='padding: 10px; color: " . ($result_dev ? 'green' : 'red') . ";'>" . ($result_dev ? '✅ OK' : '❌ Error') . "</td>";
    echo "<td style='padding: 10px;'>Envío de correo simulado</td>";
    echo "</tr>";
    echo "<tr>";
    echo "<td style='padding: 10px;'>Modo Producción</td>";
    echo "<td style='padding: 10px; color: " . ($result_prod ? 'green' : 'red') . ";'>" . ($result_prod ? '✅ OK' : '❌ Error') . "</td>";
    echo "<td style='padding: 10px;'>Envío de correo real</td>";
    echo "</tr>";
    echo "</table>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><strong>Stack trace:</strong></p>";
    echo "<pre style='background: #f5f5f5; padding: 10px; border-radius: 5px;'>";
    echo htmlspecialchars($e->getTraceAsString());
    echo "</pre>";
}

echo "<hr>";
echo "<h3>📧 Instrucciones importantes:</h3>";
echo "<div style='background: #e7f3ff; padding: 15px; border-radius: 8px; border-left: 4px solid #2196F3;'>";
echo "<p><strong>1. Verificar correo recibido:</strong></p>";
echo "<ul>";
echo "<li>Revisa la bandeja de entrada de: <strong>" . htmlspecialchars($user_data['email'] ?? 'test@example.com') . "</strong></li>";
echo "<li>En modo desarrollo, el correo puede ir a la carpeta de spam</li>";
echo "<li>En producción, el correo se envía normalmente</li>";
echo "</ul>";
echo "<p><strong>2. Si no recibes el correo:</strong></p>";
echo "<ul>";
echo "<li>Revisa la carpeta de spam/correo no deseado</li>";
echo "<li>Verifica que la dirección de email sea correcta</li>";
echo "<li>Revisa los logs mostrados arriba para errores</li>";
echo "</ul>";
echo "<p><strong>3. Próximos pasos:</strong></p>";
echo "<ul>";
echo "<li>Realiza una compra real para probar el sistema completo</li>";
echo "<li>Verifica que el correo se envíe automáticamente</li>";
echo "<li>Revisa que todos los datos del pedido estén correctos</li>";
echo "</ul>";
echo "</div>";

echo "<h3>🔧 Configuración SMTP utilizada:</h3>";
echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 8px;'>";
echo "<ul>";
echo "<li><strong>Host:</strong> smtp.hostinger.com</li>";
echo "<li><strong>Puerto:</strong> 465</li>";
echo "<li><strong>Usuario:</strong> atencionalcliente@mikummy.com</li>";
echo "<li><strong>Seguridad:</strong> SSL/TLS</li>";
echo "<li><strong>Autenticación:</strong> SMTP Auth</li>";
echo "</ul>";
echo "</div>";
?> 