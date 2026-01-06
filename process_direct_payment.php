<?php
// Usar la configuración correcta de la base de datos
require_once 'config/database.php';
require_once 'config/clip_config.php';
session_start();

// Activar el registro de errores
ini_set('display_errors', 1);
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

try {
    // Obtener los datos del POST
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Datos de entrada inválidos');
    }

    $payment_type = $input['payment_type'] ?? '';
    $action = $input['action'] ?? '';
    $user_data = $input['user_data'] ?? [];
    $card_data = $input['card_data'] ?? [];

    if ($action !== 'buy_now') {
        throw new Exception('Acción inválida');
    }

    // Validar datos del usuario
    if (empty($user_data['fullname']) || empty($user_data['email']) || 
        empty($user_data['phone']) || empty($user_data['address'])) {
        throw new Exception('Todos los datos personales son requeridos');
    }

    // Validar datos de la tarjeta
    if (empty($card_data['name']) || empty($card_data['number']) || 
        empty($card_data['expiry_month']) || empty($card_data['expiry_year']) || 
        empty($card_data['cvv'])) {
        throw new Exception('Todos los datos de la tarjeta son requeridos');
    }

    $user_id = $_SESSION['user_id'];

    // Procesar según el tipo de pago
    if ($payment_type === 'cart') {
        // Pago del carrito
        $cart_total = floatval($input['cart_total'] ?? 0);
        
        if ($cart_total <= 0) {
            throw new Exception('Total del carrito inválido');
        }

        // Obtener los items del carrito
        $stmt = $conn->prepare("
            SELECT c.id, c.quantity, p.id as product_id, p.name, p.price, p.discount, p.image_url
            FROM cart c
            JOIN products p ON c.product_id = p.id
            WHERE c.user_id = ?
        ");
        $stmt->execute([$user_id]);
        $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($cart_items)) {
            throw new Exception('El carrito está vacío');
        }

        // Calcular el total real del carrito
        $total = 0;
        foreach ($cart_items as $item) {
            $price = floatval($item['price']);
            $discount = floatval($item['discount']);
            $quantity = intval($item['quantity']);
            $final_price = $price * (1 - $discount / 100);
            $total += $final_price * $quantity;
        }

        // Verificar que el total coincida
        if (abs($total - $cart_total) > 0.01) {
            throw new Exception('El total del carrito no coincide');
        }

        $order_id = 'CART_' . uniqid() . '_' . time();
        $order_type = 'cart';
        $items_count = count($cart_items);

    } else {
        // Pago directo
        $product_id = intval($input['product_id'] ?? 0);
        $quantity = intval($input['quantity'] ?? 1);
        $total = floatval($input['total'] ?? 0);

        if ($product_id <= 0) {
            throw new Exception('ID de producto inválido');
        }

        if ($quantity <= 0) {
            throw new Exception('Cantidad inválida');
        }

        if ($total <= 0) {
            throw new Exception('Total inválido');
        }

        // Obtener los detalles del producto
        $stmt = $conn->prepare("
            SELECT p.*, c.name as category_name 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE p.id = ? AND p.status = 'active'
        ");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            throw new Exception('Producto no encontrado o no disponible');
        }

        // Calcular el precio total
        $price = floatval($product['price']);
        $discount = floatval($product['discount']);
        $final_price = $price * (1 - $discount / 100);
        $calculated_total = $final_price * $quantity;

        // Verificar que el total coincida
        if (abs($calculated_total - $total) > 0.01) {
            throw new Exception('El total no coincide con el producto');
        }

        $order_id = 'DIRECT_' . uniqid() . '_' . time();
        $order_type = 'direct';
        $items_count = 1;
    }

    // Detectar el entorno (desarrollo vs producción)
    $is_production = (CLIP_MODE === 'production');

    error_log("=== PROCESAMIENTO DE PAGO ===");
    error_log("Tipo de pago: " . $payment_type);
    error_log("Entorno detectado: " . ($is_production ? 'PRODUCCIÓN' : 'DESARROLLO'));
    error_log("CLIP_MODE: " . CLIP_MODE);
    error_log("Total: $" . $total . " MXN");

    if ($is_production) {
        // Usar la URL final de la API (con fallback si es necesario)
        $clip_api_url = defined('CLIP_API_URL_FINAL') ? CLIP_API_URL_FINAL : CLIP_API_URL;
        
        error_log("Usando URL de Clip: " . $clip_api_url);
        
        // Crear la orden en Clip con datos del formulario
        $clip_data = [
            'amount' => intval($total * 100), // Clip requiere centavos
            'currency' => 'MXN',
            'description' => $payment_type === 'cart' ? "Compra del carrito - Mikummy" : "Compra directa: {$product['name']} - Mikummy",
            'success_url' => CLIP_SUCCESS_URL,
            'cancel_url' => CLIP_FAILURE_URL,
            'callback_url' => CLIP_CALLBACK_URL,
            'customer' => [
                'name' => $user_data['fullname'],
                'email' => $user_data['email'],
                'phone' => $user_data['phone']
            ],
            'shipping_address' => [
                'line1' => $user_data['address'],
                'city' => 'Ciudad',
                'state' => 'Estado',
                'postal_code' => '00000',
                'country' => 'MX'
            ],
            'payment_method' => [
                'type' => 'card',
                'card' => [
                    'number' => $card_data['number'],
                    'exp_month' => intval($card_data['expiry_month']),
                    'exp_year' => intval($card_data['expiry_year']),
                    'cvc' => $card_data['cvv']
                ]
            ],
            'metadata' => [
                'order_id' => $order_id,
                'user_id' => $user_id,
                'order_type' => $order_type
            ]
        ];

        error_log("Enviando datos a Clip: " . print_r($clip_data, true));

        // Inicializar cURL para producción
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $clip_api_url . '/v1/charges',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($clip_data),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . CLIP_API_KEY,
                'Accept: application/json'
            ],
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3
        ]);

        // Ejecutar la petición a Clip
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        $curl_errno = curl_errno($ch);
        
        error_log("=== RESPUESTA DE CLIP ===");
        error_log("cURL Error Number: " . $curl_errno);
        error_log("cURL Error: " . $curl_error);
        error_log("HTTP Code: " . $http_code);
        error_log("Response: " . $response);
        
        curl_close($ch);

        // Verificar errores de cURL
        if ($curl_errno !== 0) {
            error_log("Error de cURL #$curl_errno: $curl_error");
            throw new Exception("Error de conexión: $curl_error");
        }

        // Verificar si se recibió respuesta
        if ($response === false) {
            throw new Exception('No se recibió respuesta del servicio de pago');
        }

        // Procesar la respuesta de Clip
        $clip_response = json_decode($response, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log("Error al decodificar JSON: " . json_last_error_msg());
            error_log("Respuesta cruda: " . $response);
            throw new Exception('Respuesta inválida del servicio de pago');
        }
        
        error_log("Respuesta decodificada de Clip: " . print_r($clip_response, true));
        
        // Verificar si la respuesta es exitosa
        if ($http_code !== 200 && $http_code !== 201) {
            $error_message = 'Error del servicio de pago';
            if (isset($clip_response['error']['message'])) {
                $error_message = $clip_response['error']['message'];
            } elseif (isset($clip_response['message'])) {
                $error_message = $clip_response['message'];
            }
            throw new Exception($error_message);
        }

        // Verificar que la respuesta contenga los datos necesarios
            if (!isset($clip_response['id'])) {
                error_log("Respuesta de Clip sin ID: " . print_r($clip_response, true));
                throw new Exception('Respuesta incompleta del servicio de pago');
            }

            // Obtener la URL de pago si existe (para 3DS o redirección)
            $payment_url = null;
            if (isset($clip_response['checkout_url'])) {
                $payment_url = $clip_response['checkout_url'];
            } elseif (isset($clip_response['url'])) {
                $payment_url = $clip_response['url'];
            } elseif (isset($clip_response['payment_url'])) {
                $payment_url = $clip_response['payment_url'];
            } else if (isset($clip_response['next_action']) && isset($clip_response['next_action']['redirect_to_url'])) {
                 $payment_url = $clip_response['next_action']['redirect_to_url'];
            }

            // Si no hay URL pero el estado es exitoso, es una venta directa exitosa
            if (!$payment_url) {
                $status = $clip_response['status'] ?? '';
                if ($status === 'succeeded' || $status === 'paid' || $status === 'completed') {
                    // Pago exitoso sin redirección, enviamos a nuestra página de éxito
                    $redirect_url = 'payment_success.php?order_id=' . $order_id . '&payment_id=' . $clip_response['id'];
                    error_log("Pago directo exitoso sin URL de redirección. Enviando a éxito local.");
                } else {
                    error_log("No se encontró URL de pago en la respuesta y el estado no es exitoso: " . print_r($clip_response, true));
                    throw new Exception('No se recibió la URL de pago del servicio y el pago no se completó');
                }
            } else {
                $redirect_url = $payment_url;
            }

    } else {
        // MODO DESARROLLO: Simular respuesta de Clip
        error_log("MODO DESARROLLO: Simulando respuesta de Clip para desarrollo local");
        
        // Simular respuesta exitosa de Clip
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

    // Actualizar datos del usuario si es necesario
    $stmt = $conn->prepare("
        UPDATE users SET 
        fullname = ?, 
        email = ?, 
        phone = ?, 
        address = ? 
        WHERE id = ?
    ");
    $stmt->execute([
        $user_data['fullname'],
        $user_data['email'],
        $user_data['phone'],
        $user_data['address'],
        $user_id
    ]);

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
        ) VALUES (?, ?, ?, 'pending', ?, ?, ?, ?, NOW())
    ");

    if (!$stmt->execute([$order_id, $user_id, $total, $clip_response['id'], $payment_url, $user_data['address'], $order_type])) {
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

    if ($payment_type === 'cart') {
        // Insertar items del carrito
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

        // Limpiar el carrito después de crear la orden
        $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
        $stmt->execute([$user_id]);

    } else {
        // Insertar item del producto directo
        if (!$stmt->execute([
            $order_db_id,
            $product_id,
            $quantity,
            $final_price
        ])) {
            throw new Exception('Error al guardar el item de la orden: ' . implode(", ", $stmt->errorInfo()));
        }
    }

    // ENVIAR CORREO DE CONFIRMACIÓN
    try {
        require_once 'includes/order_confirmation_mail.php';
        
        // Preparar datos de la orden
        $order_data = [
            'order_number' => $order_id,
            'total_amount' => $total,
            'shipping_address' => $user_data['address'],
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        // Preparar items de la orden
        $order_items = [];
        if ($payment_type === 'cart') {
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
        } else {
            $order_items[] = [
                'product_name' => $product['name'],
                'quantity' => $quantity,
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
    } catch (Exception $email_error) {
        error_log("Error al enviar correo de confirmación: " . $email_error->getMessage());
        // No fallar el proceso si el correo falla
    }

    // Devolver la respuesta exitosa
    $response_data = [
        'success' => true,
        'message' => $is_production ? 'Pago procesado exitosamente. Redirigiendo a Clip...' : 'Pago simulado exitosamente (modo desarrollo)',
        'data' => [
            'order_id' => $order_id,
            'environment' => $is_production ? 'production' : 'development',
            'total' => $total,
            'payment_type' => $payment_type,
            'items_count' => $items_count
        ]
    ];
    
    // Solo incluir payment_url si existe (modo producción)
    if ($payment_url) {
        $response_data['payment_url'] = $payment_url;
        $response_data['data']['payment_url'] = $payment_url;
    }
    
    error_log("=== PAGO PROCESADO EXITOSAMENTE ===");
    error_log("Orden ID: " . $order_id);
    error_log("Tipo: " . $payment_type);
    error_log("Respuesta: " . json_encode($response_data));
    
    echo json_encode($response_data);

} catch (Exception $e) {
    error_log("=== ERROR EN PROCESAMIENTO DE PAGO ===");
    error_log("Error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'data' => null
    ]);
}
?> 