<?php
// Usar la configuración correcta de la base de datos
require_once 'config/database.php';
session_start();

// Configuración de errores según entorno
ini_set('display_errors', 0);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log');

header('Content-Type: application/json');

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Debes iniciar sesión para proceder al pago'
    ]);
    exit;
}

// Configuración de Clip
require_once 'config/clip_config.php';
require_once 'includes/clip_payment.php';

// Usar la URL final de la API (con fallback si es necesario)
$clip_api_url = defined('CLIP_API_URL_FINAL') ? CLIP_API_URL_FINAL : CLIP_API_URL;
// Ajustar visibilidad de errores tras cargar configuración
ini_set('display_errors', CLIP_MODE === 'test' ? 1 : 0);

try {
    $user_id = $_SESSION['user_id'];

    // Obtener los items del carrito
    $stmt = $conn->prepare("
        SELECT c.id, c.quantity, p.id as product_id, p.name, p.price, p.discount, p.image_url
        FROM cart c
        JOIN products p ON c.product_id = p.id
        WHERE c.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Verificar si el carrito tiene productos
    if (empty($cart_items)) {
        echo json_encode([
            'success' => false,
            'message' => 'El carrito está vacío'
        ]);
        exit;
    }

    // Calcular el total
    $total = 0;
    $subtotal = 0;
    foreach ($cart_items as $item) {
        $price = floatval($item['price']);
        $discount = floatval($item['discount']);
        $quantity = intval($item['quantity']);
        $final_price = $price * (1 - $discount / 100);
        $item_total = $final_price * $quantity;
        $subtotal += $price * $quantity;
        $total += $item_total;
    }

    // Generar ID único para la orden
    $order_id = 'ORD_' . uniqid() . '_' . time();

    // Entorno según configuración de Clip
    $is_production = (CLIP_MODE === 'production');
    error_log("Entorno detectado: " . ($is_production ? 'PRODUCCIÓN' : 'DESARROLLO'));

    if ($is_production) {
        // Usar integración encapsulada ClipPayment en producción
        $clip = new ClipPayment();
        $clip_data = [
            'amount' => $total,
            'currency' => 'MXN',
            'description' => "Orden $order_id - Mikummy",
            'order_id' => $order_id,
            'redirect_url' => CLIP_SUCCESS_URL,
            'cancel_url' => CLIP_FAILURE_URL,
            'webhook_url' => CLIP_CALLBACK_URL,
            'metadata' => [
                'order_id' => $order_id,
                'user_id' => $user_id,
                'order_type' => 'cart'
            ]
        ];

        $result = $clip->createPayment($clip_data);
        if (!$result['success']) {
            throw new Exception($result['message'] ?? 'Error al crear el pago con Clip');
        }

        $clip_response = [
            'id' => $result['data']['payment_id'] ?? null,
            'payment_url' => $result['data']['payment_url'] ?? null
        ];

        $payment_url = $clip_response['payment_url'] ?? null;
        if (!$clip_response['id'] || !$payment_url) {
            throw new Exception('Respuesta incompleta del servicio de pago: falta ID o URL de pago');
        }
        
        // En producción, la URL de redirección es la de Clip
        $redirect_url = $payment_url;
        
    } else {
        // MODO DESARROLLO: Simular respuesta de Clip
        error_log("MODO DESARROLLO: Simulando respuesta de Clip para desarrollo local");
        
        // Simular respuesta exitosa de Clip (sin URL de pago para modo desarrollo)
        $clip_response = [
            'id' => 'ch_' . uniqid(),
            'amount' => intval($total * 100),
            'currency' => 'MXN',
            'status' => 'pending'
        ];
        
        // En modo desarrollo, redirigimos a nuestra página de éxito interna
        $payment_url = null;
        $redirect_url = 'payment_success.php?order_id=' . $order_id;
    }

    // Crear tabla orders si no existe
    $stmt = $conn->query("SHOW TABLES LIKE 'orders'");
    if ($stmt->rowCount() === 0) {
        $conn->exec("
            CREATE TABLE orders (
                id INT PRIMARY KEY AUTO_INCREMENT,
                order_number VARCHAR(50) UNIQUE NOT NULL,
                user_id INT NOT NULL,
                total_amount DECIMAL(10,2) NOT NULL,
                status ENUM('pending', 'paid', 'cancelled', 'failed') DEFAULT 'pending',
                payment_id VARCHAR(100),
                payment_url TEXT,
                shipping_address TEXT DEFAULT 'Dirección pendiente de confirmación',
                order_type ENUM('cart', 'direct') DEFAULT 'cart',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    // Dirección de envío por defecto
    $shipping_address = 'Dirección pendiente de confirmación';

    // Crear tabla order_items si no existe
    $stmt = $conn->query("SHOW TABLES LIKE 'order_items'");
    if ($stmt->rowCount() === 0) {
        $conn->exec("
            CREATE TABLE order_items (
                id INT PRIMARY KEY AUTO_INCREMENT,
                order_id INT NOT NULL,
                product_id INT NOT NULL,
                quantity INT NOT NULL,
                price DECIMAL(10,2) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
                FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    // Insertar la orden en la base de datos
    $stmt = $conn->prepare("
        INSERT INTO orders (
            order_number, 
            user_id, 
            total_amount, 
            status, 
            payment_id,
            payment_url,
            shipping_address,
            order_type,
            created_at
        ) VALUES (?, ?, ?, 'pending', ?, ?, ?, 'cart', NOW())
    ");

    if (!$stmt->execute([$order_id, $user_id, $total, $clip_response['id'] ?? null, $payment_url, $shipping_address])) {
        throw new Exception('Error al crear la orden: ' . implode(", ", $stmt->errorInfo()));
    }

    $order_db_id = $conn->lastInsertId();

    // Insertar los items de la orden
    $stmt = $conn->prepare("
        INSERT INTO order_items (
            order_id, 
            product_id, 
            quantity, 
            price
        ) VALUES (?, ?, ?, ?)
    ");

    foreach ($cart_items as $item) {
        $price = floatval($item['price']);
        $discount = floatval($item['discount']);
        $final_price = $price * (1 - $discount / 100);
        
        if (!$stmt->execute([
            $order_db_id,
            $item['product_id'],
            intval($item['quantity']),
            $final_price
        ])) {
            throw new Exception('Error al guardar los items de la orden: ' . implode(", ", $stmt->errorInfo()));
        }
    }

    // ENVIAR CORREO DE CONFIRMACIÓN
    try {
        require_once 'includes/order_confirmation_mail.php';
        
        // Obtener datos del usuario
        $stmt = $conn->prepare("SELECT fullname, email, phone FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user_data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user_data) {
            // Preparar datos de la orden
            $order_data = [
                'order_number' => $order_id,
                'total_amount' => $total,
                'shipping_address' => 'Dirección pendiente de confirmación',
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            // Preparar items de la orden
            $order_items = [];
            foreach ($cart_items as $item) {
                $price = floatval($item['price']);
                $discount = floatval($item['discount']);
                $final_price = $price * (1 - $discount / 100);
                
                $order_items[] = [
                    'product_name' => $item['name'],
                    'quantity' => intval($item['quantity']),
                    'price' => $final_price
                ];
            }
            
            // Determinar el modo
            $mode = $is_production ? 'production' : 'development';
            
            // Enviar correo de confirmación
            $email_sent = sendOrderConfirmationEmail($order_data, $user_data, $order_items, $mode);
            
            if ($email_sent) {
                error_log("Correo de confirmación enviado exitosamente para orden: " . $order_id);
            } else {
                error_log("Error al enviar correo de confirmación para orden: " . $order_id);
            }
        }
    } catch (Exception $email_error) {
        error_log("Error al enviar correo de confirmación: " . $email_error->getMessage());
        // No fallar el proceso si el correo falla
    }

    // Devolver la respuesta exitosa
    $response_data = [
        'success' => true,
        'message' => $is_production ? 'Pago creado exitosamente. Redirigiendo a Clip...' : 'Pago simulado exitosamente (modo desarrollo)',
        'data' => [
            'order_id' => $order_id,
            'environment' => $is_production ? 'production' : 'development',
            'total' => $total,
            'items_count' => count($cart_items)
        ]
    ];
    
    // Solo incluir payment_url si existe (modo producción)
    if ($payment_url) {
        $response_data['payment_url'] = $payment_url;
        $response_data['data']['payment_url'] = $payment_url;
    }
    
    echo json_encode($response_data);

} catch (Exception $e) {
    error_log("Error en process_payment.php: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'data' => null
    ]);
}
?> 
