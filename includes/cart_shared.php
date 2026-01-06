<?php
// Incluir archivos necesarios
require_once __DIR__ . '/../config/database.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Función para obtener el contenido del carrito desde la base de datos
function getCartContents() {
    if (!isset($_SESSION['user_id'])) {
        return [];
    }

    try {
        $user_id = $_SESSION['user_id'];
        
        // Obtener productos del carrito
        $stmt = $GLOBALS['conn']->prepare("
            SELECT c.id as cart_id, c.quantity, c.item_type,
                   p.id as product_id, p.name, p.price, p.discount, p.image_url, p.description,
                   m.id as membership_id, m.name as membership_name, m.price as membership_price, 
                   m.description as membership_description, m.duration_days
            FROM cart c
            LEFT JOIN products p ON c.product_id = p.id AND c.item_type = 'product'
            LEFT JOIN memberships m ON c.product_id = m.id AND c.item_type = 'membership'
            WHERE c.user_id = ?
            ORDER BY c.created_at DESC
        ");
        
        $stmt->execute([$user_id]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $cart_items = [];
        foreach ($items as $item) {
            if ($item['item_type'] === 'product' && $item['product_id']) {
                $cart_items[] = [
                    'id' => $item['product_id'],
                    'name' => $item['name'],
                    'price' => $item['price'],
                    'discount' => $item['discount'],
                    'image_url' => $item['image_url'],
                    'description' => $item['description'],
                    'quantity' => $item['quantity'],
                    'type' => 'product',
                    'cart_id' => $item['cart_id']
                ];
            } elseif ($item['item_type'] === 'membership' && $item['membership_id']) {
                $cart_items[] = [
                    'id' => $item['membership_id'],
                    'name' => $item['membership_name'],
                    'price' => $item['membership_price'],
                    'description' => $item['membership_description'],
                    'duration_days' => $item['duration_days'],
                    'quantity' => $item['quantity'],
                    'type' => 'membership',
                    'cart_id' => $item['cart_id']
                ];
            }
        }
        
        return $cart_items;
    } catch (PDOException $e) {
        error_log("Error al obtener carrito: " . $e->getMessage());
        return [];
    }
}

// Función para agregar producto al carrito
function addProductToCart($productId, $quantity = 1) {
    if (!isset($_SESSION['user_id'])) {
        return ['success' => false, 'message' => 'Usuario no autenticado'];
    }

    try {
        $user_id = $_SESSION['user_id'];

        // Verificar si el producto existe y está activo
        $stmt = $GLOBALS['conn']->prepare("
            SELECT id, name, price, image_url, stock, status 
            FROM products 
            WHERE id = ? AND status = 'active'
        ");
        $stmt->execute([$productId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            return ['success' => false, 'message' => 'Producto no encontrado o no disponible'];
        }

        if ($product['stock'] < $quantity) {
            return ['success' => false, 'message' => 'Stock insuficiente'];
        }

        // Verificar si el producto ya está en el carrito
        $stmt = $GLOBALS['conn']->prepare("
            SELECT id, quantity FROM cart 
            WHERE user_id = ? AND product_id = ? AND item_type = 'product'
        ");
        $stmt->execute([$user_id, $productId]);
        $existing_item = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existing_item) {
            // Actualizar cantidad si ya existe
            $new_quantity = $existing_item['quantity'] + $quantity;
            if ($new_quantity > $product['stock']) {
                return ['success' => false, 'message' => 'Stock insuficiente'];
            }
            
            $stmt = $GLOBALS['conn']->prepare("
                UPDATE cart SET quantity = ? WHERE id = ?
            ");
            $stmt->execute([$new_quantity, $existing_item['id']]);
        } else {
            // Insertar nuevo item
            $stmt = $GLOBALS['conn']->prepare("
                INSERT INTO cart (user_id, product_id, quantity, item_type) 
                VALUES (?, ?, ?, 'product')
            ");
            $stmt->execute([$user_id, $productId, $quantity]);
        }

        return ['success' => true, 'message' => 'Producto agregado al carrito'];
    } catch (PDOException $e) {
        error_log("Error al agregar producto al carrito: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error al agregar producto al carrito'];
    }
}

// Función para agregar membresía al carrito
function addMembershipToCart($membershipId, $quantity = 1) {
    if (!isset($_SESSION['user_id'])) {
        return ['success' => false, 'message' => 'Usuario no autenticado'];
    }

    try {
        $user_id = $_SESSION['user_id'];

        // Verificar si la membresía existe
        $stmt = $GLOBALS['conn']->prepare("
            SELECT id, name, price, description, duration_days 
            FROM memberships 
            WHERE id = ?
        ");
        $stmt->execute([$membershipId]);
        $membership = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$membership) {
            return ['success' => false, 'message' => 'Membresía no encontrada'];
        }

        // Verificar si la membresía ya está en el carrito
        $stmt = $GLOBALS['conn']->prepare("
            SELECT id, quantity FROM cart 
            WHERE user_id = ? AND product_id = ? AND item_type = 'membership'
        ");
        $stmt->execute([$user_id, $membershipId]);
        $existing_item = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existing_item) {
            // Actualizar cantidad si ya existe
            $new_quantity = $existing_item['quantity'] + $quantity;
            $stmt = $GLOBALS['conn']->prepare("
                UPDATE cart SET quantity = ? WHERE id = ?
            ");
            $stmt->execute([$new_quantity, $existing_item['id']]);
        } else {
            // Insertar nuevo item
            $stmt = $GLOBALS['conn']->prepare("
                INSERT INTO cart (user_id, product_id, quantity, item_type) 
                VALUES (?, ?, ?, 'membership')
            ");
            $stmt->execute([$user_id, $membershipId, $quantity]);
        }

        return ['success' => true, 'message' => 'Membresía agregada al carrito'];
    } catch (PDOException $e) {
        error_log("Error al agregar membresía al carrito: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error al agregar membresía al carrito'];
    }
}

// Función para eliminar del carrito
function removeFromCart($cartId) {
    if (!isset($_SESSION['user_id'])) {
        return ['success' => false, 'message' => 'Usuario no autenticado'];
    }

    try {
        $user_id = $_SESSION['user_id'];

        // Verificar que el item pertenece al usuario
        $stmt = $GLOBALS['conn']->prepare("
            SELECT id FROM cart WHERE id = ? AND user_id = ?
        ");
        $stmt->execute([$cartId, $user_id]);
        
        if (!$stmt->fetch()) {
            return ['success' => false, 'message' => 'Item no encontrado en el carrito'];
        }

        // Eliminar el item
        $stmt = $GLOBALS['conn']->prepare("DELETE FROM cart WHERE id = ?");
        $stmt->execute([$cartId]);

        return ['success' => true, 'message' => 'Item eliminado del carrito'];
    } catch (PDOException $e) {
        error_log("Error al eliminar del carrito: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error al eliminar del carrito'];
    }
}

// Función para actualizar cantidad
function updateCartQuantity($cartId, $quantity) {
    if (!isset($_SESSION['user_id'])) {
        return ['success' => false, 'message' => 'Usuario no autenticado'];
    }

    try {
        $user_id = $_SESSION['user_id'];

        if ($quantity < 1) {
            return removeFromCart($cartId);
        }

        // Verificar que el item pertenece al usuario y obtener información
        $stmt = $GLOBALS['conn']->prepare("
            SELECT c.id, c.item_type, c.product_id, p.stock
            FROM cart c
            LEFT JOIN products p ON c.product_id = p.id AND c.item_type = 'product'
            WHERE c.id = ? AND c.user_id = ?
        ");
        $stmt->execute([$cartId, $user_id]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$item) {
            return ['success' => false, 'message' => 'Item no encontrado en el carrito'];
        }

        // Verificar stock si es un producto
        if ($item['item_type'] === 'product' && $item['stock'] < $quantity) {
            return ['success' => false, 'message' => 'Stock insuficiente'];
        }

        // Actualizar cantidad
        $stmt = $GLOBALS['conn']->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
        $stmt->execute([$quantity, $cartId]);

        return ['success' => true, 'message' => 'Cantidad actualizada'];
    } catch (PDOException $e) {
        error_log("Error al actualizar cantidad: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error al actualizar cantidad'];
    }
}

// Función para obtener el total del carrito
function getCartTotal() {
    if (!isset($_SESSION['user_id'])) {
        return 0;
    }

    try {
        $user_id = $_SESSION['user_id'];
        
        $stmt = $GLOBALS['conn']->prepare("
            SELECT 
                c.quantity,
                COALESCE(p.price, m.price) as price,
                COALESCE(p.discount, 0) as discount
            FROM cart c
            LEFT JOIN products p ON c.product_id = p.id AND c.item_type = 'product'
            LEFT JOIN memberships m ON c.product_id = m.id AND c.item_type = 'membership'
            WHERE c.user_id = ?
        ");
        
        $stmt->execute([$user_id]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $total = 0;
        foreach ($items as $item) {
            $price = $item['price'];
            $discount = $item['discount'] / 100;
            $final_price = $price * (1 - $discount);
            $total += $final_price * $item['quantity'];
        }
        
        return $total;
    } catch (PDOException $e) {
        error_log("Error al calcular total del carrito: " . $e->getMessage());
        return 0;
    }
}

// Función para obtener los detalles de cálculo del carrito (subtotal, IVA, envío, total)
function getCartCalculationDetails() {
    if (!isset($_SESSION['user_id'])) {
        return [
            'subtotal' => 0,
            'iva' => 0,
            'shipping' => 0,
            'total' => 0,
            'has_physical_products' => false
        ];
    }

    try {
        $user_id = $_SESSION['user_id'];
        
        $stmt = $GLOBALS['conn']->prepare("
            SELECT 
                c.quantity,
                c.item_type,
                COALESCE(p.price, m.price) as price,
                COALESCE(p.discount, 0) as discount,
                COALESCE(p.is_physical, 0) as is_physical
            FROM cart c
            LEFT JOIN products p ON c.product_id = p.id AND c.item_type = 'product'
            LEFT JOIN memberships m ON c.product_id = m.id AND c.item_type = 'membership'
            WHERE c.user_id = ?
        ");
        
        $stmt->execute([$user_id]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $subtotal_sin_iva = 0;
        $has_physical_products = false;
        
        foreach ($items as $item) {
            $price = $item['price'];
            $discount = $item['discount'] / 100;
            $final_price = $price * (1 - $discount);
            $subtotal_sin_iva += $final_price * $item['quantity'];
            
            // Verificar si hay productos físicos que requieren envío
            if ($item['item_type'] === 'product' && $item['is_physical'] == 1) {
                $has_physical_products = true;
            }
        }
        
        // Configurar valores de IVA y envío
        $iva_rate = 0.16; // 16% IVA (ajustar según el país)
        $shipping_cost = 50.00; // Costo fijo de envío (ajustar según necesidades)
        
        // Calcular IVA
        $iva = $subtotal_sin_iva * $iva_rate;
        
        // Calcular subtotal con IVA
        $subtotal = $subtotal_sin_iva + $iva;
        
        // Calcular envío (solo si hay productos físicos)
        $shipping = $has_physical_products ? $shipping_cost : 0;
        
        // Total final
        $total = $subtotal + $shipping;
        
        return [
            'subtotal_sin_iva' => $subtotal_sin_iva,
            'iva' => $iva,
            'subtotal' => $subtotal,
            'shipping' => $shipping,
            'total' => $total,
            'has_physical_products' => $has_physical_products,
            'iva_rate' => $iva_rate * 100 // Para mostrar el porcentaje
        ];
        
    } catch (PDOException $e) {
        error_log("Error al calcular detalles del carrito: " . $e->getMessage());
        return [
            'subtotal' => 0,
            'iva' => 0,
            'shipping' => 0,
            'total' => 0,
            'has_physical_products' => false
        ];
    }
}

// Función para obtener el número de items en el carrito
function getCartItemCount() {
    if (!isset($_SESSION['user_id'])) {
        return 0;
    }

    try {
        $user_id = $_SESSION['user_id'];
        
        $stmt = $GLOBALS['conn']->prepare("
            SELECT COUNT(*) as count FROM cart WHERE user_id = ?
        ");
        $stmt->execute([$user_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $result['count'];
    } catch (PDOException $e) {
        error_log("Error al contar items del carrito: " . $e->getMessage());
        return 0;
    }
}

// Función para limpiar el carrito
function clearCart() {
    if (!isset($_SESSION['user_id'])) {
        return ['success' => false, 'message' => 'Usuario no autenticado'];
    }

    try {
        $user_id = $_SESSION['user_id'];
        
        $stmt = $GLOBALS['conn']->prepare("DELETE FROM cart WHERE user_id = ?");
        $stmt->execute([$user_id]);
        
        return ['success' => true, 'message' => 'Carrito limpiado'];
    } catch (PDOException $e) {
        error_log("Error al limpiar carrito: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error al limpiar carrito'];
    }
}
?>
<?php if (!defined('CART_SHARED_SILENT')): ?>
    <!-- Estilos del carrito -->
    <style>
        .cart-icon {
            position: relative;
            display: inline-block;
        }

        .cart-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background-color: #F28D9E;
            color: white;
            border-radius: 50%;
            min-width: 18px;
            height: 18px;
            font-size: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0 4px;
            font-weight: bold;
            border: 2px solid white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .cart-icon iconify-icon {
            font-size: 1.5rem;
            color: #333;
        }

        @media (max-width: 768px) {
            .cart-count {
                top: -6px;
                right: -6px;
                min-width: 16px;
                height: 16px;
                font-size: 10px;
            }
        }
    </style>

    <!-- Modal del carrito -->
    <div class="offcanvas offcanvas-end" data-bs-scroll="true" tabindex="-1" id="offcanvasCart" aria-labelledby="My Cart">
        <div class="offcanvas-header justify-content-center">
            <h5 class="offcanvas-title" id="offcanvasCartLabel">Tu Carrito</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body">
            <div class="order-md-last">
                <div id="cart-items" class="list-group mb-3">
                    <!-- Los items del carrito se agregarán aquí dinámicamente -->
                </div>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="fw-bold">Total:</span>
                    <span id="cart-total" class="fw-bold">$0.00</span>
                </div>
                <button class="w-100 btn btn-primary btn-lg" type="button" onclick="proceedToCheckout()">Proceder al pago</button>
            </div>
        </div>
    </div>

    <!-- Icono del carrito -->
    <div class="cart-icon" data-bs-toggle="offcanvas" data-bs-target="#offcanvasCart" aria-controls="offcanvasCart">
        <iconify-icon icon="mdi:cart"></iconify-icon>
        <span class="cart-count">0</span>
    </div>

    <!-- Scripts del carrito -->
    <script>
        // Función para agregar un producto al carrito
        function addProductToCart(productId, productName, productPrice, productDescription) {
            const item = {
                id: productId,
                name: productName,
                price: productPrice,
                description: productDescription,
                type: 'product',
                quantity: 1
            };
            addToCart(item);
        }

        // Función para agregar una membresía al carrito
        function addMembershipToCart(membershipId, membershipName, membershipPrice, membershipDescription, membershipDuration) {
            const item = {
                id: membershipId,
                name: membershipName,
                price: membershipPrice,
                description: membershipDescription,
                type: 'membership',
                duration: membershipDuration
            };
            addToCart(item);
        }

        // Función para agregar al carrito
        async function addToCart(item) {
            try {
                let cart = JSON.parse(localStorage.getItem('cart')) || [];
                
                // Verificar si el item ya está en el carrito
                const existingItem = cart.find(cartItem => cartItem.id === item.id);
                
                if (existingItem) {
                    await Swal.fire({
                        icon: 'warning',
                        title: 'Atención',
                        text: 'Este item ya está en tu carrito'
                    });
                    return;
                }

                // Agregar el item al carrito
                cart.push(item);

                // Guardar el carrito actualizado
                localStorage.setItem('cart', JSON.stringify(cart));

                // Actualizar el contador y la visualización
                updateCartCounter();
                updateCartDisplay();

                // Mostrar mensaje de éxito
                await Swal.fire({
                    icon: 'success',
                    title: '¡Item agregado!',
                    text: 'El item ha sido agregado a tu carrito',
                    timer: 1500,
                    showConfirmButton: false
                });

                return true;
            } catch (error) {
                console.error('Error al agregar al carrito:', error);
                await Swal.fire('Error', 'Error al agregar el item al carrito', 'error');
                return false;
            }
        }

        // Función para actualizar el contador del carrito
        function updateCartCounter() {
            const cart = JSON.parse(localStorage.getItem('cart')) || [];
            const cartCounters = document.querySelectorAll('.cart-count');
            cartCounters.forEach(counter => {
                counter.textContent = cart.length;
                counter.style.display = cart.length > 0 ? 'block' : 'none';
            });
        }

        // Función para actualizar la visualización del carrito
        async function updateCartDisplay() {
            try {
                const cart = JSON.parse(localStorage.getItem('cart')) || [];
                const cartItems = document.getElementById('cart-items');
                const cartTotal = document.getElementById('cart-total');
                
                // Calcular el total correctamente
                const total = cart.reduce((sum, item) => {
                    const price = parseFloat(item.price) || 0;
                    return sum + price;
                }, 0);

                // Actualizar los items del carrito
                if (cartItems) {
                    if (cart.length > 0) {
                        cartItems.innerHTML = cart.map(item => `
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="mb-0">${item.name}</h6>
                                        <small class="text-muted">${item.description || ''}</small>
                                        ${item.type === 'membership' ? 
                                            `<small class="text-muted d-block">Duración: ${item.duration} días</small>` : 
                                            `<small class="text-muted d-block">Cantidad: ${item.quantity}</small>`
                                        }
                                    </div>
                                    <div class="d-flex align-items-center">
                                        <span class="fw-bold me-3">$${parseFloat(item.price).toFixed(2)}</span>
                                        <button class="btn btn-outline-danger btn-sm" onclick="removeFromCart('${item.id}')">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        `).join('');
                    } else {
                        cartItems.innerHTML = '<p class="text-center text-muted">No hay items en el carrito</p>';
                    }
                }

                // Actualizar el total
                if (cartTotal) {
                    cartTotal.textContent = `$${total.toFixed(2)}`;
                }

                return true;
            } catch (error) {
                console.error('Error al actualizar el carrito:', error);
                return false;
            }
        }

        // Función para eliminar items del carrito
        async function removeFromCart(itemId) {
            try {
                let cart = JSON.parse(localStorage.getItem('cart')) || [];
                cart = cart.filter(item => item.id !== itemId);
                localStorage.setItem('cart', JSON.stringify(cart));
                
                // Actualizar la visualización y el contador
                await updateCartDisplay();
                updateCartCounter();

                // Mostrar mensaje de confirmación
                await Swal.fire({
                    icon: 'success',
                    title: '¡Item eliminado!',
                    text: 'El item ha sido removido del carrito',
                    timer: 1500,
                    showConfirmButton: false
                });

                return true;
            } catch (error) {
                console.error('Error al eliminar item:', error);
                return false;
            }
        }

        // Función para proceder al checkout
        window.proceedToCheckout = function() {
            // Hacer una petición AJAX para verificar el carrito
            fetch('check_cart.php')
                .then(response => response.json())
                .then(data => {
                    if (!data.hasItems) {
                        Swal.fire('Atención', 'Tu carrito está vacío', 'warning');
                        return;
                    }

                    // Crear el modal de checkout si no existe
                    if (!document.getElementById('checkoutModal')) {
                        const modalDiv = document.createElement('div');
                        modalDiv.id = 'checkoutModal';
                        modalDiv.className = 'modal fade';
                        modalDiv.setAttribute('tabindex', '-1');
                        modalDiv.setAttribute('aria-labelledby', 'checkoutModalLabel');
                        modalDiv.setAttribute('aria-hidden', 'true');
                        modalDiv.innerHTML = `
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="checkoutModalLabel">Proceder al Pago</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="row">
                                            <div class="col-md-8">
                                                <div class="card mb-4">
                                                    <div class="card-header">
                                                        <h4 class="card-title">Información de Envío</h4>
                                                    </div>
                                                    <div class="card-body">
                                                        <div class="alert alert-info mb-4">
                                                            <iconify-icon icon="mdi:information" class="me-2"></iconify-icon>
                                                            Serás redirigido a nuestra pasarela de pagos segura Clip para completar tu compra.
                                                        </div>
                                                        <form id="paymentForm" onsubmit="return processPayment(event)">
                                                            <div class="mb-3">
                                                                <label for="address" class="form-label">Dirección de Envío</label>
                                                                <input type="text" class="form-control" id="address" required>
                                                            </div>
                                                            <div class="row">
                                                                <div class="col-md-6 mb-3">
                                                                    <label for="city" class="form-label">Ciudad</label>
                                                                    <input type="text" class="form-control" id="city" required>
                                                                </div>
                                                                <div class="col-md-6 mb-3">
                                                                    <label for="postalCode" class="form-label">Código Postal</label>
                                                                    <input type="text" class="form-control" id="postalCode" required>
                                                                </div>
                                                            </div>
                                                            <button type="submit" class="btn btn-primary w-100">
                                                                <iconify-icon icon="mdi:credit-card-check"></iconify-icon>
                                                                Proceder al Pago con Clip
                                                            </button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="card">
                                                    <div class="card-header">
                                                        <h4 class="card-title">Resumen del Pedido</h4>
                                                    </div>
                                                    <div class="card-body">
                                                        <div id="checkoutItems" class="mb-3">
                                                            <!-- Los items se cargarán dinámicamente -->
                                                        </div>
                                                        <div class="d-flex justify-content-between align-items-center mt-3 p-3 bg-light rounded">
                                                            <h5 class="mb-0">Total a Pagar:</h5>
                                                            <h4 class="mb-0 text-primary" id="checkoutTotal">$0.00</h4>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `;
                        document.body.appendChild(modalDiv);

                        // Agregar estilos
                        const style = document.createElement('style');
                        style.textContent = `
                            .payment-methods {
                                display: flex;
                                gap: 1rem;
                                margin-bottom: 2rem;
                            }
                            .payment-method {
                                flex: 1;
                                padding: 1rem;
                                border: 1px solid #dee2e6;
                                border-radius: 0.5rem;
                                text-align: center;
                                cursor: pointer;
                                transition: all 0.3s ease;
                            }
                            .payment-method.active {
                                border-color: #0d6efd;
                                background-color: #f8f9fa;
                            }
                            .payment-method:hover {
                                border-color: #0d6efd;
                            }
                        `;
                        document.head.appendChild(style);

                        // Inicializar el modal
                        const checkoutModal = new bootstrap.Modal(document.getElementById('checkoutModal'));
                        checkoutModal.show();

                        // Cargar los items del carrito
                        fetch('get_cart_items.php')
                            .then(response => response.json())
                            .then(data => {
                                const checkoutItems = document.getElementById('checkoutItems');
                                const checkoutTotal = document.getElementById('checkoutTotal');
                                let total = 0;

                                data.items.forEach(item => {
                                    const itemTotal = item.price * item.quantity;
                                    total += itemTotal;
                                    checkoutItems.innerHTML += `
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <div>
                                                <h6 class="mb-0">${item.name}</h6>
                                                <small class="text-muted">Cantidad: ${item.quantity}</small>
                                            </div>
                                            <span class="fw-bold">$${itemTotal.toFixed(2)}</span>
                                        </div>
                                    `;
                                });

                                checkoutTotal.textContent = `$${total.toFixed(2)}`;
                            });
                    } else {
                        // Si el modal ya existe, solo mostrarlo
                        const checkoutModal = new bootstrap.Modal(document.getElementById('checkoutModal'));
                        checkoutModal.show();
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire('Error', 'Ocurrió un error al procesar tu solicitud', 'error');
                });
        };

        // Función para procesar el pago
        window.processPayment = function(event) {
            event.preventDefault();
            
            const formData = {
                cardName: document.getElementById('cardName').value,
                cardNumber: document.getElementById('cardNumber').value,
                expiryDate: document.getElementById('expiryDate').value,
                cvv: document.getElementById('cvv').value,
                address: document.getElementById('address').value,
                city: document.getElementById('city').value,
                postalCode: document.getElementById('postalCode').value
            };

            // Simular procesamiento de pago
            Swal.fire({
                title: 'Procesando pago...',
                text: 'Por favor espera un momento',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            // Simular una llamada al servidor
            setTimeout(() => {
                Swal.fire({
                    icon: 'success',
                    title: '¡Pago Exitoso!',
                    text: 'Tu pago ha sido procesado correctamente',
                    confirmButtonText: 'Continuar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Limpiar el carrito
                        fetch('clear_cart.php')
                            .then(() => {
                                // Actualizar la vista del carrito
                                updateCartDisplay();
                                // Cerrar el modal
                                const checkoutModal = document.getElementById('checkoutModal');
                                const modal = bootstrap.Modal.getInstance(checkoutModal);
                                modal.hide();
                                // Redirigir a la página de confirmación
                                window.location.href = 'payment_confirmation.php';
                            });
                    }
                });
            }, 2000);

            return false;
        };

        // Alias para mantener compatibilidad
        window.checkout = window.proceedToCheckout;

        // Inicializar el carrito al cargar la página
        document.addEventListener('DOMContentLoaded', function() {
            updateCartCounter();
            updateCartDisplay();
        });

        window.proceedToPayment = async function() {
            try {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Procesando pago',
                        text: 'Por favor, espera un momento...',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        showConfirmButton: false,
                        didOpen: () => Swal.showLoading()
                    });
                }

                const cartResponse = await fetch('ajax/cart_operations.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'action=getCart'
                });

                if (!cartResponse.ok) {
                    throw new Error(`Error al obtener datos del carrito: ${cartResponse.status}`);
                }

                const cartData = await cartResponse.json();
                if (!cartData.success || !cartData.data || !cartData.data.items || cartData.data.items.length === 0) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({ icon: 'warning', title: 'Carrito vacío', text: 'Agrega productos al carrito antes de proceder al pago' });
                    }
                    return;
                }

                if (typeof Swal !== 'undefined') Swal.close();

                const response = await fetch('process_payment.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' }
                });

                if (!response.ok) {
                    throw new Error(`Error HTTP: ${response.status}`);
                }

                const data = await response.json();
                if (!data.success) {
                    throw new Error(data.message || 'Error al procesar el pago');
                }

                const url = data.payment_url || (data.data && data.data.payment_url);
                if (url) {
                    window.location.href = url;
                } else {
                    window.location.href = 'payment_success.php?order_id=' + (data.data && data.data.order_id);
                }
            } catch (error) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ icon: 'error', title: 'Error', text: error.message });
                }
            }
        };
    });
    </script>
<?php endif; ?>
