<?php
session_start();
require_once 'config/database.php';
require_once 'config/clip_config.php';

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Detectar el tipo de pago (directo o carrito)
$is_cart_payment = isset($_GET['cart']) && $_GET['cart'] == '1';
$product_id = intval($_GET['product_id'] ?? 0);
$quantity = intval($_GET['quantity'] ?? 1);

if (!$is_cart_payment && $product_id <= 0) {
    header('Location: shop.php');
    exit;
}

// Obtener datos del usuario
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Calcular precio total según el tipo de pago
if ($is_cart_payment) {
    // Pago del carrito - obtener todos los productos del carrito
    $stmt = $conn->prepare("
        SELECT c.id, c.quantity, p.id as product_id, p.name, p.price, p.discount, p.image_url, p.description
        FROM cart c
        JOIN products p ON c.product_id = p.id
        WHERE c.user_id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($cart_items)) {
        header('Location: shop.php');
        exit;
    }
    
    // Calcular total del carrito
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
    
    $payment_type = 'cart';
    $items_count = count($cart_items);
    
} else {
    // Pago directo - obtener detalles del producto
    $stmt = $conn->prepare("
        SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.id = ? AND p.status = 'active'
    ");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        header('Location: shop.php');
        exit;
    }

    // Calcular precio total
    $price = floatval($product['price']);
    $discount = floatval($product['discount']);
    $final_price = $price * (1 - $discount / 100);
    $total = $final_price * $quantity;
    
    $payment_type = 'direct';
    $items_count = 1;
}

// Detectar modo
$is_production = (CLIP_MODE === 'production');
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Formulario de Pago - Mikummy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .payment-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            margin: 20px auto;
            max-width: 800px;
        }
        .payment-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .payment-body {
            padding: 40px;
        }
        .form-group {
            margin-bottom: 25px;
        }
        .form-label {
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }
        .form-control {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 12px 15px;
            font-size: 16px;
            transition: all 0.3s ease;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .btn-pay {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 10px;
            padding: 15px 30px;
            font-size: 18px;
            font-weight: 600;
            color: white;
            width: 100%;
            transition: all 0.3s ease;
        }
        .btn-pay:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }
        .product-summary {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
        }
        .product-image {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 10px;
        }
        .card-number {
            font-family: 'Courier New', monospace;
            letter-spacing: 2px;
        }
        .loading {
            display: none;
        }
        .error-message {
            color: #dc3545;
            font-size: 14px;
            margin-top: 5px;
        }
        .success-message {
            color: #28a745;
            font-size: 14px;
            margin-top: 5px;
        }
        .cart-item {
            display: flex;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #e9ecef;
        }
        .cart-item:last-child {
            border-bottom: none;
        }
        .cart-item-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            margin-right: 15px;
        }
        .cart-item-details {
            flex: 1;
        }
        .cart-item-name {
            font-weight: 600;
            margin-bottom: 5px;
        }
        .cart-item-price {
            color: #667eea;
            font-weight: 600;
        }
        .cart-item-quantity {
            color: #6c757d;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="payment-container">
            <div class="payment-header">
                <h1><i class="fas fa-credit-card"></i> Formulario de Pago</h1>
                <p>Completa tus datos para finalizar la compra</p>
            </div>
            
            <div class="payment-body">
                <!-- Resumen del producto/carrito -->
                <div class="product-summary">
                    <h4 class="mb-3">
                        <i class="fas fa-shopping-cart"></i> 
                        <?php echo $is_cart_payment ? 'Resumen del Carrito' : 'Resumen del Producto'; ?>
                    </h4>
                    
                    <?php if ($is_cart_payment): ?>
                        <!-- Resumen del carrito -->
                        <div class="cart-items">
                            <?php foreach ($cart_items as $item): ?>
                                <div class="cart-item">
                                    <img src="<?php echo $item['image_url'] ? 'images/products/' . $item['image_url'] : 'images/placeholder.jpg'; ?>" 
                                         alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                         class="cart-item-image">
                                    <div class="cart-item-details">
                                        <div class="cart-item-name"><?php echo htmlspecialchars($item['name']); ?></div>
                                        <div class="cart-item-quantity">Cantidad: <?php echo $item['quantity']; ?></div>
                                    </div>
                                    <div class="cart-item-price">
                                        $<?php 
                                        $price = floatval($item['price']);
                                        $discount = floatval($item['discount']);
                                        $final_price = $price * (1 - $discount / 100);
                                        echo number_format($final_price * $item['quantity'], 2); 
                                        ?> MXN
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="text-end mt-3">
                            <h4 class="text-primary mb-0">$<?php echo number_format($total, 2); ?> MXN</h4>
                            <small class="text-muted">Total de <?php echo $items_count; ?> producto<?php echo $items_count > 1 ? 's' : ''; ?></small>
                        </div>
                    <?php else: ?>
                        <!-- Resumen del producto individual -->
                        <div class="row align-items-center">
                            <div class="col-md-2">
                                <img src="<?php echo $product['image'] ? 'images/products/' . $product['image'] : 'images/placeholder.jpg'; ?>" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                     class="product-image">
                            </div>
                            <div class="col-md-6">
                                <h5><?php echo htmlspecialchars($product['name']); ?></h5>
                                <p class="text-muted mb-0">Cantidad: <?php echo $quantity; ?></p>
                            </div>
                            <div class="col-md-4 text-end">
                                <h4 class="text-primary mb-0">$<?php echo number_format($total, 2); ?> MXN</h4>
                                <?php if ($discount > 0): ?>
                                    <small class="text-muted">
                                        <del>$<?php echo number_format($price * $quantity, 2); ?></del>
                                        <span class="text-success">-<?php echo $discount; ?>%</span>
                                    </small>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <form id="paymentForm">
                    <input type="hidden" name="payment_type" value="<?php echo $payment_type; ?>">
                    <?php if ($is_cart_payment): ?>
                        <input type="hidden" name="cart_total" value="<?php echo $total; ?>">
                    <?php else: ?>
                        <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                        <input type="hidden" name="quantity" value="<?php echo $quantity; ?>">
                        <input type="hidden" name="total" value="<?php echo $total; ?>">
                    <?php endif; ?>
                    
                    <!-- Datos del usuario -->
                    <h4 class="mb-4"><i class="fas fa-user"></i> Datos Personales</h4>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Nombre Completo *</label>
                                <input type="text" class="form-control" name="fullname" 
                                       value="<?php echo htmlspecialchars($user['fullname'] ?? ''); ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Correo Electrónico *</label>
                                <input type="email" class="form-control" name="email" 
                                       value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Teléfono *</label>
                                <input type="tel" class="form-control" name="phone" 
                                       value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Dirección de Envío *</label>
                                <textarea class="form-control" name="address" rows="3" required 
                                          placeholder="Calle, número, colonia, ciudad, estado, código postal"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Datos de la tarjeta -->
                    <h4 class="mb-4 mt-5"><i class="fas fa-credit-card"></i> Datos de la Tarjeta</h4>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Nombre en la Tarjeta *</label>
                                <input type="text" class="form-control" name="card_name" required 
                                       placeholder="Como aparece en la tarjeta">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Número de Tarjeta *</label>
                                <input type="text" class="form-control card-number" name="card_number" 
                                       maxlength="19" required placeholder="1234 5678 9012 3456">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="form-label">Mes de Expiración *</label>
                                <select class="form-control" name="expiry_month" required>
                                    <option value="">Mes</option>
                                    <?php for ($i = 1; $i <= 12; $i++): ?>
                                        <option value="<?php echo str_pad($i, 2, '0', STR_PAD_LEFT); ?>">
                                            <?php echo str_pad($i, 2, '0', STR_PAD_LEFT); ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="form-label">Año de Expiración *</label>
                                <select class="form-control" name="expiry_year" required>
                                    <option value="">Año</option>
                                    <?php for ($i = date('Y'); $i <= date('Y') + 15; $i++): ?>
                                        <option value="<?php echo $i; ?>"><?php echo $i; ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="form-label">CVV *</label>
                                <input type="text" class="form-control" name="cvv" maxlength="4" required 
                                       placeholder="123">
                            </div>
                        </div>
                    </div>

                    <!-- Botón de pago -->
                    <div class="mt-5">
                        <button type="submit" class="btn btn-pay" id="payButton">
                            <span class="normal-text">
                                <i class="fas fa-lock"></i> Realizar Pago - $<?php echo number_format($total, 2); ?> MXN
                            </span>
                            <span class="loading">
                                <i class="fas fa-spinner fa-spin"></i> Procesando pago...
                            </span>
                        </button>
                    </div>

                    <div id="messageContainer" class="mt-3"></div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('paymentForm');
            const payButton = document.getElementById('payButton');
            const messageContainer = document.getElementById('messageContainer');
            
            // Formatear número de tarjeta
            const cardNumberInput = document.querySelector('input[name="card_number"]');
            cardNumberInput.addEventListener('input', function(e) {
                let value = e.target.value.replace(/\s/g, '').replace(/\D/g, '');
                let formattedValue = '';
                for (let i = 0; i < value.length; i++) {
                    if (i > 0 && i % 4 === 0) {
                        formattedValue += ' ';
                    }
                    formattedValue += value[i];
                }
                e.target.value = formattedValue;
            });

            // Manejar envío del formulario
            form.addEventListener('submit', async function(e) {
                e.preventDefault();
                
                // Validar formulario
                if (!form.checkValidity()) {
                    form.reportValidity();
                    return;
                }

                // Mostrar loading
                payButton.querySelector('.normal-text').style.display = 'none';
                payButton.querySelector('.loading').style.display = 'inline-block';
                payButton.disabled = true;
                
                // Limpiar mensajes anteriores
                messageContainer.innerHTML = '';

                try {
                    // Recopilar datos del formulario
                    const formData = new FormData(form);
                    const paymentData = {
                        payment_type: formData.get('payment_type'),
                        action: 'buy_now',
                        user_data: {
                            fullname: formData.get('fullname'),
                            email: formData.get('email'),
                            phone: formData.get('phone'),
                            address: formData.get('address')
                        },
                        card_data: {
                            name: formData.get('card_name'),
                            number: formData.get('card_number').replace(/\s/g, ''),
                            expiry_month: formData.get('expiry_month'),
                            expiry_year: formData.get('expiry_year'),
                            cvv: formData.get('cvv')
                        }
                    };

                    // Agregar datos específicos según el tipo de pago
                    if (paymentData.payment_type === 'cart') {
                        paymentData.cart_total = parseFloat(formData.get('cart_total'));
                    } else {
                        paymentData.product_id = parseInt(formData.get('product_id'));
                        paymentData.quantity = parseInt(formData.get('quantity'));
                        paymentData.total = parseFloat(formData.get('total'));
                    }

                    console.log('Enviando datos de pago:', paymentData);

                    // Enviar petición al servidor
                    const response = await fetch('process_direct_payment.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify(paymentData)
                    });

                    const data = await response.json();
                    console.log('Respuesta del servidor:', data);

                    if (data.success) {
                        // Mostrar mensaje de éxito
                        messageContainer.innerHTML = `
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle"></i> ${data.message}
                            </div>
                        `;

                        if (data.redirect_url) {
                            // Redirigir a la URL proporcionada (Clip o éxito local)
                            setTimeout(() => {
                                window.location.href = data.redirect_url;
                            }, 2000);
                        } else if (data.payment_url) {
                            // Fallback para compatibilidad
                            setTimeout(() => {
                                window.location.href = data.payment_url;
                            }, 2000);
                        } else {
                            // Fallback final para modo desarrollo si no llega URL
                            setTimeout(() => {
                                window.location.href = 'payment_success.php?order_id=' + (data.data && data.data.order_id ? data.data.order_id : '');
                            }, 3000);
                        }
                    } else {
                        throw new Error(data.message || 'Error al procesar el pago');
                    }

                } catch (error) {
                    console.error('Error en el pago:', error);
                    
                    messageContainer.innerHTML = `
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle"></i> Error: ${error.message}
                        </div>
                    `;
                } finally {
                    // Restaurar botón
                    payButton.querySelector('.normal-text').style.display = 'inline-block';
                    payButton.querySelector('.loading').style.display = 'none';
                    payButton.disabled = false;
                }
            });
        });
    </script>
</body>
</html> 