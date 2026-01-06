<?php
// Obtener los productos del carrito
try {
    $stmt = $conn->prepare("SELECT c.*, p.name, p.price, p.image_url, p.stock 
                           FROM cart c 
                           JOIN products p ON c.product_id = p.id 
                           WHERE c.user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error de base de datos: " . $e->getMessage());
    $cart_items = [];
}
?>

<style>
    .cart-popup {
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 90%;
        max-width: 500px;
        background: white;
        border-radius: 15px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        z-index: 1000;
        display: none;
    }

    .cart-popup.active {
        display: block;
    }

    .cart-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.5);
        z-index: 999;
        display: none;
    }

    .cart-overlay.active {
        display: block;
    }

    .cart-header {
        padding: 20px;
        border-bottom: 1px solid #eee;
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: #F28D9E;
        color: white;
        border-radius: 15px 15px 0 0;
    }

    .cart-items {
        max-height: 400px;
        overflow-y: auto;
        padding: 20px;
    }

    .cart-item {
        display: flex;
        align-items: center;
        padding: 15px;
        border-bottom: 1px solid #eee;
        transition: all 0.3s ease;
    }

    .cart-item:hover {
        background-color: #f8f9fa;
    }

    .cart-item-image {
        width: 80px;
        height: 80px;
        object-fit: cover;
        border-radius: 8px;
        margin-right: 15px;
    }

    .cart-item-details {
        flex-grow: 1;
    }

    .cart-item-title {
        font-weight: 600;
        margin-bottom: 5px;
    }

    .cart-item-price {
        color: #F28D9E;
        font-weight: 600;
    }

    .cart-item-quantity {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-top: 10px;
    }

    .quantity-btn {
        width: 30px;
        height: 30px;
        border: none;
        background: #f8f9fa;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .quantity-btn:hover {
        background: #F28D9E;
        color: white;
    }

    .cart-summary {
        padding: 20px;
        background: #f8f9fa;
        border-radius: 0 0 15px 15px;
    }

    .cart-total {
        display: flex;
        justify-content: space-between;
        font-weight: 600;
        margin-bottom: 15px;
    }

    .checkout-btn {
        width: 100%;
        padding: 12px;
        background: #F28D9E;
        color: white;
        border: none;
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.3s ease;
    }

    .checkout-btn:hover {
        background: #e67e8f;
        transform: translateY(-2px);
    }

    .close-cart {
        background: none;
        border: none;
        color: white;
        font-size: 24px;
        cursor: pointer;
        transition: transform 0.3s ease;
    }

    .close-cart:hover {
        transform: rotate(90deg);
    }

    .empty-cart {
        text-align: center;
        padding: 40px 20px;
        color: #666;
    }

    .empty-cart iconify-icon {
        font-size: 48px;
        color: #ddd;
        margin-bottom: 15px;
    }

    .cart-counter {
        position: absolute;
        top: -8px;
        right: -8px;
        background: #F28D9E;
        color: white;
        border-radius: 50%;
        width: 20px;
        height: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        font-weight: 600;
    }

    .remove-item {
        background: none;
        border: none;
        padding: 5px;
        cursor: pointer;
        transition: transform 0.2s;
    }

    .remove-item:hover {
        transform: scale(1.1);
    }

    .empty-cart {
        text-align: center;
        padding: 2rem;
        color: #6c757d;
    }

    .empty-cart iconify-icon {
        font-size: 3rem;
        margin-bottom: 1rem;
    }

    .cart-item-quantity {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin-top: 0.5rem;
    }

    .quantity-btn {
        background: #f8f9fa;
        border: 1px solid #dee2e6;
        border-radius: 4px;
        padding: 0.25rem 0.5rem;
        cursor: pointer;
        transition: all 0.2s;
    }

    .quantity-btn:hover {
        background: #e9ecef;
    }

    .quantity {
        min-width: 2rem;
        text-align: center;
    }
</style>

<div class="cart-overlay"></div>

<div class="cart-popup">
    <div class="cart-header">
        <h4 class="m-0">
            <iconify-icon icon="mdi:cart" class="me-2"></iconify-icon>
            Carrito de Compras
            <span class="cart-counter"><?php echo count($cart_items); ?></span>
        </h4>
        <button class="close-cart">
            <iconify-icon icon="mdi:close"></iconify-icon>
        </button>
    </div>

    <div class="cart-items">
        <?php if (empty($cart_items)): ?>
            <div class="empty-cart">
                <iconify-icon icon="mdi:cart-off"></iconify-icon>
                <h5>Tu carrito está vacío</h5>
                <p>Agrega algunos productos para comenzar a comprar</p>
            </div>
        <?php else: ?>
            <?php foreach ($cart_items as $item): ?>
                <div class="cart-item" data-id="<?php echo $item['id']; ?>">
                    <img src="<?php echo htmlspecialchars($item['image_url']); ?>" 
                         alt="<?php echo htmlspecialchars($item['name']); ?>" 
                         class="cart-item-image">
                    <div class="cart-item-details">
                        <h6 class="cart-item-title"><?php echo htmlspecialchars($item['name']); ?></h6>
                        <div class="cart-item-price">$<?php echo number_format($item['price'], 2); ?></div>
                        <div class="cart-item-quantity">
                            <button class="quantity-btn decrease" onclick="decreaseQuantity(<?php echo $item['id']; ?>)">-</button>
                            <span class="quantity"><?php echo $item['quantity']; ?></span>
                            <button class="quantity-btn increase" onclick="increaseQuantity(<?php echo $item['id']; ?>)">+</button>
                        </div>
                    </div>
                    <button class="remove-item" onclick="removeFromCart(<?php echo $item['id']; ?>)">
                        <iconify-icon icon="mdi:trash-can" style="color: #dc3545;"></iconify-icon>
                    </button>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="cart-summary">
        <div class="cart-total">
            <span>Total:</span>
            <span id="cart-total">$<?php 
                $total = 0;
                foreach ($cart_items as $item) {
                    $total += $item['price'] * $item['quantity'];
                }
                echo number_format($total, 2);
            ?></span>
        </div>
        <button class="checkout-btn" onclick="proceedToCheckout()" <?php echo empty($cart_items) ? 'disabled' : ''; ?>>
            Proceder al Pago
        </button>
    </div>
</div>

<script>
$(document).ready(function() {
    // Mostrar el popup del carrito
    function showCart() {
        $('.cart-overlay').addClass('active');
        $('.cart-popup').addClass('active');
    }

    // Ocultar el popup del carrito
    function hideCart() {
        $('.cart-overlay').removeClass('active');
        $('.cart-popup').removeClass('active');
    }

    // Función para actualizar la cantidad
    function updateQuantity(itemId, newQuantity) {
        $.ajax({
            url: 'update_cart.php',
            method: 'POST',
            data: {
                cart_id: itemId,
                quantity: newQuantity
            },
            success: function(response) {
                const data = JSON.parse(response);
                if (data.success) {
                    updateCartTotal();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: data.message || 'Error al actualizar la cantidad'
                    });
                }
            },
            error: function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Error al actualizar la cantidad'
                });
            }
        });
    }

    // Función para actualizar el total del carrito
    function updateCartTotal() {
        fetch('ajax/cart_actions.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=getCart'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success && data.data && data.data.items) {
                let total = 0;
                data.data.items.forEach(item => {
                    const price = parseFloat(item.price) || 0;
                    const quantity = parseInt(item.quantity) || 0;
                    total += price * quantity;
                });
                
                const cartTotal = document.getElementById('cart-total');
                if (cartTotal) {
                    cartTotal.textContent = `$${total.toFixed(2)}`;
                }
            }
        })
        .catch(error => {
            console.error('Error al actualizar total:', error);
        });
    }

    // Función para limpiar el carrito después de una compra exitosa
    function clearCartAfterPurchase() {
        fetch('ajax/cart_actions.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=clear'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateCartCount();
                updateCartDisplay();
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
    }

    // Event listeners para los botones de cantidad
    $('.quantity-btn.decrease').click(function() {
        const item = $(this).closest('.cart-item');
        const quantitySpan = item.find('.quantity');
        const currentQuantity = parseInt(quantitySpan.text());
        
        if (currentQuantity > 1) {
            quantitySpan.text(currentQuantity - 1);
            updateQuantity(item.data('id'), currentQuantity - 1);
        }
    });

    $('.quantity-btn.increase').click(function() {
        const item = $(this).closest('.cart-item');
        const quantitySpan = item.find('.quantity');
        const currentQuantity = parseInt(quantitySpan.text());
        
        quantitySpan.text(currentQuantity + 1);
        updateQuantity(item.data('id'), currentQuantity + 1);
    });

    // Event listener para eliminar items
    $('.remove-item').click(function() {
        const item = $(this).closest('.cart-item');
        
        Swal.fire({
            title: '¿Estás seguro?',
            text: "¿Deseas eliminar este producto del carrito?",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'remove_from_cart.php',
                    method: 'POST',
                    data: {
                        cart_id: item.data('id')
                    },
                    success: function(response) {
                        const data = JSON.parse(response);
                        if (data.success) {
                            item.remove();
                            updateCartTotal();
                            
                            if ($('.cart-item').length === 0) {
                                $('.cart-items').html(`
                                    <div class="empty-cart">
                                        <iconify-icon icon="mdi:cart-off"></iconify-icon>
                                        <h5>Tu carrito está vacío</h5>
                                        <p>Agrega algunos productos para comenzar a comprar</p>
                                    </div>
                                `);
                                $('.checkout-btn').prop('disabled', true);
                            }
                        }
                    }
                });
            }
        });
    });

    // Event listener para el botón de checkout
    $('.checkout-btn').click(function() {
        if ($('.cart-item').length > 0) {
            proceedToCheckout();
            hideCart(); // Ocultar el popup del carrito después de iniciar el checkout
        }
    });

    // Event listener para cerrar el carrito
    $('.close-cart, .cart-overlay').click(function() {
        hideCart();
    });

    // Event listener para el icono del carrito en el menú
    $('.cart-icon').click(function(e) {
        e.preventDefault();
        showCart();
    });

    // Función para eliminar un producto del carrito
    function removeFromCart(productId) {
        fetch('ajax/cart_actions.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=remove&productId=${productId}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Actualizar el contador del carrito
                document.querySelector('.cart-counter').textContent = data.count;
                // Actualizar la visualización del carrito
                updateCartDisplay();
                // Mostrar mensaje de éxito
                Swal.fire({
                    icon: 'success',
                    title: 'Producto eliminado',
                    text: 'El producto ha sido eliminado del carrito',
                    timer: 1500,
                    showConfirmButton: false
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: data.message || 'Error al eliminar el producto'
                });
            }
        })
        .catch(error => {
            console.error('Error:', error);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Error al eliminar el producto'
            });
        });
    }

    // Función para proceder al pago
    function proceedToCheckout() {
        // Verificar si hay productos en el carrito
        fetch('ajax/cart_actions.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=getCart'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success && data.data && data.data.items && data.data.items.length > 0) {
                // Hay productos en el carrito, proceder al pago
                proceedToPayment();
            } else {
                // Carrito vacío
                Swal.fire({
                    icon: 'warning',
                    title: 'Carrito Vacío',
                    text: 'Agrega productos al carrito antes de proceder al pago',
                    confirmButtonText: 'OK'
                });
            }
        })
        .catch(error => {
            console.error('Error:', error);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Error al verificar el carrito'
            });
        });
    }

    // Función para proceder al pago con Clip
    function proceedToPayment() {
        // Usar la función global de shop.php
        if (typeof window.proceedToPayment === 'function') {
            window.proceedToPayment();
        } else {
            // Fallback: redirigir a la página de pago
            window.location.href = 'shop.php';
        }
    }

    // Función para actualizar la visualización del carrito
    function updateCartDisplay() {
        fetch('ajax/cart_actions.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=getCart'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const cartItemsContainer = document.querySelector('.cart-items');
                const cartTotal = document.getElementById('cart-total');
                let total = 0;

                if (!data.data || !data.data.items || data.data.items.length === 0) {
                    cartItemsContainer.innerHTML = `
                        <div class="empty-cart">
                            <iconify-icon icon="mdi:cart-off"></iconify-icon>
                            <h5>Tu carrito está vacío</h5>
                            <p>Agrega algunos productos para comenzar a comprar</p>
                        </div>
                    `;
                    cartTotal.textContent = '$0.00';
                    document.querySelector('.checkout-btn').disabled = true;
                    return;
                }

                cartItemsContainer.innerHTML = data.data.items.map(item => {
                    const price = parseFloat(item.price) || 0;
                    const quantity = parseInt(item.quantity) || 0;
                    total += price * quantity;
                    
                    return `
                        <div class="cart-item" data-id="${item.id}">
                            <img src="${item.image_url || 'images/default-product.jpg'}" alt="${item.name}" class="cart-item-image">
                            <div class="cart-item-details">
                                <h6 class="cart-item-title">${item.name}</h6>
                                <div class="cart-item-price">$${price.toFixed(2)}</div>
                                <div class="cart-item-quantity">
                                    <button class="quantity-btn decrease" onclick="updateQuantity(${item.product_id}, -1)">-</button>
                                    <span class="quantity">${quantity}</span>
                                    <button class="quantity-btn increase" onclick="updateQuantity(${item.product_id}, 1)">+</button>
                                </div>
                            </div>
                            <button class="remove-item">
                                <iconify-icon icon="mdi:trash-can" style="color: #dc3545;"></iconify-icon>
                            </button>
                        </div>
                    `;
                }).join('');

                cartTotal.textContent = `$${total.toFixed(2)}`;
                document.querySelector('.checkout-btn').disabled = false;
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
    }

    // Función para actualizar cantidad
    function updateQuantity(productId, change) {
        fetch('ajax/cart_operations.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=updateQuantity&productId=${productId}&change=${change}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateCartDisplay();
                updateCartCount();
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: data.message || 'Error al actualizar la cantidad'
                });
            }
        })
        .catch(error => {
            console.error('Error:', error);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Error al actualizar la cantidad'
            });
        });
    }

    // Función para actualizar el contador del carrito
    function updateCartCount() {
        fetch('ajax/cart_actions.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=getCart'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success && data.data) {
                const cartCounters = document.querySelectorAll('.cart-count, .cart-counter');
                cartCounters.forEach(counter => {
                    counter.textContent = data.data.count || '0';
                });
            }
        })
        .catch(error => {
            console.error('Error al actualizar contador:', error);
        });
    }

    // Actualizar el carrito al cargar la página
    document.addEventListener('DOMContentLoaded', updateCartDisplay);
});
</script> 