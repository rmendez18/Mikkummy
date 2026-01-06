<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

require_once __DIR__ . '/../vendor/autoload.php';

/**
 * Envía correo de confirmación de pedido
 * @param array $order_data Datos del pedido
 * @param array $user_data Datos del usuario
 * @param array $order_items Items del pedido
 * @param string $mode Modo (development/production)
 * @return bool
 */
function sendOrderConfirmationEmail($order_data, $user_data, $order_items, $mode = 'production') {
    try {
        $mail = new PHPMailer(true);
        
        // Configuración del servidor SMTP
        $mail->isSMTP();
        $mail->Host = 'smtp.hostinger.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'atencionalcliente@mikummy.com';
        $mail->Password = 'Pumbas90.';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port = 465;
        $mail->CharSet = 'UTF-8';
        
        // Configuración adicional para mejorar la entrega
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );

        // Remitente y destinatario
        $mail->setFrom('atencionalcliente@mikummy.com', 'Mikummy - Tienda de Mascotas');
        $mail->addAddress($user_data['email'], $user_data['fullname']);

        // Configuración del correo
        $mail->isHTML(true);
        $mail->Subject = '¡Confirmación de Pedido - Mikummy! #' . $order_data['order_number'];

        // Generar el HTML del correo
        $mail->Body = generateOrderConfirmationHTML($order_data, $user_data, $order_items, $mode);
        $mail->AltBody = generateOrderConfirmationText($order_data, $user_data, $order_items, $mode);

        // Enviar el correo
        $result = $mail->send();
        
        if ($result) {
            error_log("Correo de confirmación enviado exitosamente a: " . $user_data['email']);
            return true;
        } else {
            error_log("Error al enviar correo de confirmación a: " . $user_data['email']);
            return false;
        }
        
    } catch (Exception $e) {
        error_log("Error en PHPMailer: " . $e->getMessage());
        return false;
    }
}

/**
 * Genera el HTML del correo de confirmación
 */
function generateOrderConfirmationHTML($order_data, $user_data, $order_items, $mode) {
    $order_date = date('d/m/Y H:i', strtotime($order_data['created_at']));
    $total_formatted = number_format($order_data['total_amount'], 2);
    
    // Generar número de seguimiento
    $tracking_number = 'MKM-' . strtoupper(substr(md5($order_data['order_number']), 0, 8));
    
    $items_html = '';
    foreach ($order_items as $item) {
        $item_price = number_format($item['price'], 2);
        $item_total = number_format($item['price'] * $item['quantity'], 2);
        
        $items_html .= '
        <tr>
            <td style="padding: 15px; border-bottom: 1px solid #e9ecef; text-align: left;">
                <div style="font-weight: 600; color: #2c3e50; margin-bottom: 5px;">' . htmlspecialchars($item['product_name']) . '</div>
                <div style="color: #6c757d; font-size: 14px;">Cantidad: ' . $item['quantity'] . '</div>
            </td>
            <td style="padding: 15px; border-bottom: 1px solid #e9ecef; text-align: center; color: #2c3e50;">
                $' . $item_price . '
            </td>
            <td style="padding: 15px; border-bottom: 1px solid #e9ecef; text-align: center; color: #2c3e50; font-weight: 600;">
                $' . $item_total . '
            </td>
        </tr>';
    }

    return '
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Confirmación de Pedido - Mikummy</title>
        <style>
            body {
                font-family: "Montserrat", Arial, sans-serif;
                line-height: 1.6;
                margin: 0;
                padding: 0;
                background-color: #f8f9fa;
                color: #2c3e50;
            }
            .container {
                max-width: 600px;
                margin: 0 auto;
                background-color: #ffffff;
                box-shadow: 0 0 20px rgba(0,0,0,0.1);
            }
            .header {
                background: linear-gradient(135deg, #DEAD6F 0%, #e9b775 100%);
                padding: 30px 20px;
                text-align: center;
                position: relative;
                overflow: hidden;
            }
            .header::before {
                content: "";
                position: absolute;
                top: -50%;
                left: -50%;
                width: 200%;
                height: 200%;
                background: url("data:image/svg+xml,<svg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 100 100\'><defs><pattern id=\'grain\' width=\'100\' height=\'100\' patternUnits=\'userSpaceOnUse\'><circle cx=\'25\' cy=\'25\' r=\'1\' fill=\'rgba(255,255,255,0.1)\'/><circle cx=\'75\' cy=\'75\' r=\'1\' fill=\'rgba(255,255,255,0.1)\'/><circle cx=\'50\' cy=\'10\' r=\'0.5\' fill=\'rgba(255,255,255,0.1)\'/><circle cx=\'10\' cy=\'60\' r=\'0.5\' fill=\'rgba(255,255,255,0.1)\'/><circle cx=\'90\' cy=\'40\' r=\'0.5\' fill=\'rgba(255,255,255,0.1)\'/></pattern></defs><rect width=\'100\' height=\'100\' fill=\'url(%23grain)\'/></svg>");
                opacity: 0.3;
            }
            .logo {
                max-width: 120px;
                height: auto;
                border-radius: 15px;
                box-shadow: 0 8px 20px rgba(0,0,0,0.15);
                position: relative;
                z-index: 2;
            }
            .header-title {
                color: white;
                font-size: 28px;
                font-weight: 700;
                margin: 20px 0 10px 0;
                position: relative;
                z-index: 2;
            }
            .header-subtitle {
                color: rgba(255,255,255,0.9);
                font-size: 16px;
                margin: 0;
                position: relative;
                z-index: 2;
            }
            .content {
                padding: 40px 30px;
            }
            .success-message {
                background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
                border-left: 4px solid #28a745;
                padding: 20px;
                border-radius: 8px;
                margin-bottom: 30px;
            }
            .success-message h2 {
                color: #155724;
                margin: 0 0 10px 0;
                font-size: 20px;
            }
            .success-message p {
                color: #155724;
                margin: 0;
                font-size: 16px;
            }
            .order-info {
                background: #f8f9fa;
                border-radius: 10px;
                padding: 25px;
                margin-bottom: 30px;
                border: 1px solid #e9ecef;
            }
            .order-info h3 {
                color: #2c3e50;
                margin: 0 0 20px 0;
                font-size: 18px;
                border-bottom: 2px solid #DEAD6F;
                padding-bottom: 10px;
            }
            .info-grid {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 20px;
                margin-bottom: 20px;
            }
            .info-item {
                display: flex;
                flex-direction: column;
            }
            .info-label {
                font-weight: 600;
                color: #6c757d;
                font-size: 14px;
                margin-bottom: 5px;
            }
            .info-value {
                color: #2c3e50;
                font-size: 16px;
                font-weight: 500;
            }
            .tracking-number {
                background: linear-gradient(135deg, #DEAD6F 0%, #e9b775 100%);
                color: white;
                padding: 15px;
                border-radius: 8px;
                text-align: center;
                font-size: 18px;
                font-weight: 700;
                margin-top: 15px;
            }
            .products-table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 30px;
                background: white;
                border-radius: 10px;
                overflow: hidden;
                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            }
            .products-table th {
                background: #2c3e50;
                color: white;
                padding: 15px;
                text-align: left;
                font-weight: 600;
            }
            .products-table td {
                padding: 15px;
                border-bottom: 1px solid #e9ecef;
            }
            .total-section {
                background: #f8f9fa;
                border-radius: 10px;
                padding: 20px;
                text-align: right;
                border: 1px solid #e9ecef;
            }
            .total-amount {
                font-size: 24px;
                font-weight: 700;
                color: #DEAD6F;
            }
            .footer {
                background: #2c3e50;
                color: white;
                text-align: center;
                padding: 30px 20px;
            }
            .footer-logo {
                max-width: 80px;
                margin-bottom: 15px;
            }
            .footer p {
                margin: 5px 0;
                opacity: 0.8;
            }
            .social-links {
                margin-top: 20px;
            }
            .social-links a {
                color: white;
                text-decoration: none;
                margin: 0 10px;
                font-size: 20px;
            }
            .development-notice {
                background: #fff3cd;
                border: 1px solid #ffeaa7;
                color: #856404;
                padding: 15px;
                border-radius: 8px;
                margin-bottom: 20px;
                text-align: center;
                font-weight: 600;
            }
            @media (max-width: 600px) {
                .info-grid {
                    grid-template-columns: 1fr;
                }
                .content {
                    padding: 20px 15px;
                }
                .header {
                    padding: 20px 15px;
                }
                .header-title {
                    font-size: 24px;
                }
            }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <img src="https://mikummy.com/images/logo.jpeg" alt="Mikummy Logo" class="logo">
                <h1 class="header-title">¡Pedido Confirmado!</h1>
                <p class="header-subtitle">Tu compra ha sido procesada exitosamente</p>
            </div>
            
            <div class="content">
                ' . ($mode === 'development' ? '<div class="development-notice">🚧 MODO DESARROLLO - Este es un pedido simulado</div>' : '') . '
                
                <div class="success-message">
                    <h2>¡Gracias por tu compra!</h2>
                    <p>Hola ' . htmlspecialchars($user_data['fullname']) . ', tu pedido ha sido confirmado y está siendo procesado.</p>
                </div>
                
                <div class="order-info">
                    <h3>📋 Información del Pedido</h3>
                    <div class="info-grid">
                        <div class="info-item">
                            <span class="info-label">Número de Pedido:</span>
                            <span class="info-value">' . htmlspecialchars($order_data['order_number']) . '</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Fecha de Pedido:</span>
                            <span class="info-value">' . $order_date . '</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Estado:</span>
                            <span class="info-value">✅ Confirmado</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Método de Pago:</span>
                            <span class="info-value">💳 Pago en Línea</span>
                        </div>
                    </div>
                    
                    <div class="tracking-number">
                        🚚 Número de Seguimiento: ' . $tracking_number . '
                    </div>
                </div>
                
                <div class="order-info">
                    <h3>👤 Información de Contacto</h3>
                    <div class="info-grid">
                        <div class="info-item">
                            <span class="info-label">Nombre:</span>
                            <span class="info-value">' . htmlspecialchars($user_data['fullname']) . '</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Email:</span>
                            <span class="info-value">' . htmlspecialchars($user_data['email']) . '</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Teléfono:</span>
                            <span class="info-value">' . htmlspecialchars($user_data['phone'] ?? 'No proporcionado') . '</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Dirección:</span>
                            <span class="info-value">' . htmlspecialchars($order_data['shipping_address']) . '</span>
                        </div>
                    </div>
                </div>
                
                <div class="order-info">
                    <h3>🛍️ Productos Ordenados</h3>
                    <table class="products-table">
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th style="text-align: center;">Precio Unitario</th>
                                <th style="text-align: center;">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            ' . $items_html . '
                        </tbody>
                    </table>
                    
                    <div class="total-section">
                        <div style="font-size: 18px; color: #6c757d; margin-bottom: 10px;">Total del Pedido:</div>
                        <div class="total-amount">$' . $total_formatted . '</div>
                    </div>
                </div>
                
                <div class="order-info">
                    <h3>📦 Información de Envío</h3>
                    <p style="margin: 0; color: #6c757d; line-height: 1.6;">
                        Tu pedido será procesado y enviado en las próximas 24-48 horas. 
                        Recibirás una notificación por email cuando tu pedido sea enviado, 
                        junto con el número de seguimiento para rastrear tu envío.
                    </p>
                </div>
                
                <div class="order-info">
                    <h3>❓ ¿Necesitas Ayuda?</h3>
                    <p style="margin: 0; color: #6c757d; line-height: 1.6;">
                        Si tienes alguna pregunta sobre tu pedido, no dudes en contactarnos:<br>
                        📧 Email: atencionalcliente@mikummy.com<br>
                        📞 Teléfono: +52 1 55 1234 5678<br>
                        💬 WhatsApp: +52 1 55 1234 5678
                    </p>
                </div>
            </div>
            
            <div class="footer">
                <img src="https://mikummy.com/images/logo.jpeg" alt="Mikummy Logo" class="footer-logo">
                <p><strong>Mikummy</strong> - Tu tienda de mascotas de confianza</p>
                <p>© ' . date('Y') . ' Mikummy. Todos los derechos reservados.</p>
                <div class="social-links">
                    <a href="https://facebook.com/mikummy">📘</a>
                    <a href="https://instagram.com/mikummy">📷</a>
                    <a href="https://twitter.com/mikummy">🐦</a>
                    <a href="https://youtube.com/mikummy">📺</a>
                </div>
            </div>
        </div>
    </body>
    </html>';
}

/**
 * Genera la versión de texto plano del correo
 */
function generateOrderConfirmationText($order_data, $user_data, $order_items, $mode) {
    $order_date = date('d/m/Y H:i', strtotime($order_data['created_at']));
    $total_formatted = number_format($order_data['total_amount'], 2);
    $tracking_number = 'MKM-' . strtoupper(substr(md5($order_data['order_number']), 0, 8));
    
    $text = "¡CONFIRMACIÓN DE PEDIDO - MIKUMMY!\n\n";
    
    if ($mode === 'development') {
        $text .= "🚧 MODO DESARROLLO - Este es un pedido simulado\n\n";
    }
    
    $text .= "¡Gracias por tu compra, " . $user_data['fullname'] . "!\n";
    $text .= "Tu pedido ha sido confirmado y está siendo procesado.\n\n";
    
    $text .= "INFORMACIÓN DEL PEDIDO:\n";
    $text .= "Número de Pedido: " . $order_data['order_number'] . "\n";
    $text .= "Fecha: " . $order_date . "\n";
    $text .= "Estado: Confirmado\n";
    $text .= "Número de Seguimiento: " . $tracking_number . "\n\n";
    
    $text .= "INFORMACIÓN DE CONTACTO:\n";
    $text .= "Nombre: " . $user_data['fullname'] . "\n";
    $text .= "Email: " . $user_data['email'] . "\n";
    $text .= "Teléfono: " . ($user_data['phone'] ?? 'No proporcionado') . "\n";
    $text .= "Dirección: " . $order_data['shipping_address'] . "\n\n";
    
    $text .= "PRODUCTOS ORDENADOS:\n";
    $text .= str_repeat("-", 50) . "\n";
    
    foreach ($order_items as $item) {
        $item_total = number_format($item['price'] * $item['quantity'], 2);
        $text .= $item['product_name'] . "\n";
        $text .= "  Cantidad: " . $item['quantity'] . " x $" . number_format($item['price'], 2) . " = $" . $item_total . "\n\n";
    }
    
    $text .= str_repeat("-", 50) . "\n";
    $text .= "TOTAL DEL PEDIDO: $" . $total_formatted . "\n\n";
    
    $text .= "INFORMACIÓN DE ENVÍO:\n";
    $text .= "Tu pedido será procesado y enviado en las próximas 24-48 horas.\n";
    $text .= "Recibirás una notificación cuando tu pedido sea enviado.\n\n";
    
    $text .= "¿NECESITAS AYUDA?\n";
    $text .= "Email: atencionalcliente@mikummy.com\n";
    $text .= "Teléfono: +52 1 55 1234 5678\n";
    $text .= "WhatsApp: +52 1 55 1234 5678\n\n";
    
    $text .= "Mikummy - Tu tienda de mascotas de confianza\n";
    $text .= "© " . date('Y') . " Mikummy. Todos los derechos reservados.";
    
    return $text;
}
?> 