<?php
// Verificar si la sesión ya está iniciada antes de intentar iniciarla
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar si el usuario está logueado
$isLoggedIn = isset($_SESSION['user_id']);
?>

<!-- Offcanvas Carrito -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasCart" aria-labelledby="offcanvasCartLabel">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title" id="offcanvasCartLabel">
            <iconify-icon icon="mdi:cart" class="me-2"></iconify-icon>
            Tu Carrito
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body">
        <div class="cart-container">
            <!-- Lista de productos -->
            <div class="cart-items-container flex-grow-1 overflow-auto">
                <ul id="cart-items" class="list-group list-group-flush">
                    <!-- Los items del carrito se cargarán aquí dinámicamente -->
                </ul>
            </div>

            <!-- Footer del carrito -->
            <div class="cart-footer">
                <div class="cart-total-section">
                    <div class="cart-total-row">
                        <span class="cart-total-label">Subtotal:</span>
                        <span id="cart-subtotal" class="cart-total-value">$0.00</span>
                    </div>
                    <div class="cart-total-row">
                        <span class="cart-total-label">Envío:</span>
                        <span id="cart-shipping" class="cart-total-value">$0.00</span>
                    </div>
                    <hr class="my-2">
                    <div class="cart-total-row">
                        <span class="cart-total-label fw-bold">Total:</span>
                        <span id="cart-total" class="cart-total-value fw-bold">$0.00</span>
                    </div>
                </div>
                <div class="d-grid gap-2">
                    <button class="btn btn-proceed-payment" onclick="proceedToPayment()">
                        <iconify-icon icon="mdi:cart-check" class="me-2"></iconify-icon>
                        Proceder al Pago
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
if (typeof window.updateCartContent !== 'function') {
    window.updateCartContent = async function() {
        const cartItems = document.getElementById('cart-items');
        const cartSubtotal = document.getElementById('cart-subtotal');
        const cartShipping = document.getElementById('cart-shipping');
        const cartTotal = document.getElementById('cart-total');

        const render = (items, totals) => {
            if (cartItems) {
                if (items && items.length) {
                    cartItems.innerHTML = items.map(item => {
                        const price = parseFloat(item.price) || 0;
                        const quantity = parseInt(item.quantity) || 0;
                        const img = item.image_url || 'images/products/default-product.jpg';
                        return `
                            <li class="list-group-item d-flex align-items-center gap-3">
                                <img src="${img}" alt="${item.name}" class="cart-item-image">
                                <div class="cart-item-details">
                                    <div class="cart-item-title">${item.name}</div>
                                    <div class="cart-item-price">$${price.toFixed(2)}</div>
                                    <div class="quantity-controls">
                                        <span class="quantity-btn">x${quantity}</span>
                                    </div>
                                </div>
                                <button class="quantity-btn" onclick="removeFromCart(${item.cart_id})">
                                    <iconify-icon icon="mdi:trash-can" style="color:#dc3545"></iconify-icon>
                                </button>
                            </li>
                        `;
                    }).join('');
                } else {
                    cartItems.innerHTML = '<li class="list-group-item text-center">Tu carrito está vacío</li>';
                }
            }
            if (totals) {
                const parseCurrency = (val) => {
                    if (typeof val === 'number') return val;
                    if (typeof val === 'string') return parseFloat(val.replace(/[$,]/g, '')) || 0;
                    return 0;
                };

                const sub = parseCurrency(totals.subtotal);
                const ship = parseCurrency(totals.shipping);
                const final = parseCurrency(totals.final_total);
                
                if (cartSubtotal) cartSubtotal.textContent = `$${sub.toFixed(2)}`;
                if (cartShipping) cartShipping.textContent = totals.has_physical_products && ship > 0 ? `$${ship.toFixed(2)}` : 'GRATIS';
                if (cartTotal) cartTotal.textContent = `$${final.toFixed(2)}`;
            }
        };

        try {
            const r1 = await fetch('ajax/get_cart_contents.php?t=' + new Date().getTime());
            if (r1.ok) {
                const d1 = await r1.json();
                if (d1 && d1.success && Array.isArray(d1.items)) {
                    render(d1.items, {
                        subtotal: d1.subtotal,
                        shipping: d1.shipping,
                        final_total: d1.final_total,
                        has_physical_products: !!d1.has_physical_products
                    });
                    document.dispatchEvent(new CustomEvent('cart-updated', { detail: d1 }));
                    return true;
                }
            } else if (r1.status === 403) {
                // Manejar error 403 silenciosamente como carrito vacío
                console.warn('Acceso denegado al carrito (posiblemente sesión expirada), mostrando carrito vacío.');
                render([], { subtotal: 0, shipping: 0, final_total: 0, has_physical_products: false });
                return true;
            } else {
                // Otros errores HTTP, no lanzar excepción para evitar bloquear JS
                console.warn(`Error obteniendo carrito: HTTP ${r1.status}`);
            }
        } catch (e) {
             console.warn('Error en fetch carrito:', e);
        }

        try {
            const r2 = await fetch('ajax/cart_operations.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'action=getCart'
            });
            if (r2.ok) {
                const d2 = await r2.json();
                if (d2 && d2.success && d2.data) {
                    render(d2.data.items || [], {
                        subtotal: d2.data.total || 0,
                        shipping: 0,
                        final_total: d2.data.total || 0,
                        has_physical_products: false
                    });
                    return true;
                }
            }
        } catch (e2) {}
        return false;
    }
}

if (typeof window.removeFromCart !== 'function') {
    window.removeFromCart = async function(cartId) {
        try {
            const response = await fetch('ajax/cart_operations.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=remove&cart_id=${cartId}`
            });
            const data = await response.json();
            if (data.success) {
                if (typeof updateCartContent === 'function') updateCartContent();
                // Si existe una función para actualizar contador del carrito, la llamamos
                if (typeof updateCartCounter === 'function') updateCartCounter();
                
                if (typeof Swal !== 'undefined') {
                    const Toast = Swal.mixin({
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 1500,
                        timerProgressBar: true
                    });
                    Toast.fire({
                        icon: 'success',
                        title: 'Producto eliminado'
                    });
                }
                return true;
            } else {
                throw new Error(data.message || 'No se pudo eliminar el item');
            }
        } catch (e) {
            console.error('Error al eliminar del carrito:', e);
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'error', title: 'Error', text: e.message || 'Error al eliminar' });
            }
            return false;
        }
    }
}

// Inicializar el offcanvas cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    const offcanvasCart = document.getElementById('offcanvasCart');
    if (offcanvasCart) {
        // Evento cuando se muestra el offcanvas
        offcanvasCart.addEventListener('show.bs.offcanvas', function () {
            console.log('Offcanvas mostrándose...');
        });

        // Evento cuando el offcanvas está completamente mostrado
        offcanvasCart.addEventListener('shown.bs.offcanvas', function () {
            console.log('Offcanvas mostrado, actualizando contenido...');
            if (typeof updateCartContent === 'function') {
                updateCartContent();
            }
        });

        // Remover posibles backdrops duplicados al ocultar
        offcanvasCart.addEventListener('hidden.bs.offcanvas', function () {
            const backdrops = document.querySelectorAll('.offcanvas-backdrop');
            backdrops.forEach(b => b.remove());
        });

        // Evitar advertencia de aria-hidden manteniendo el foco fuera del offcanvas al cerrar
        offcanvasCart.addEventListener('hide.bs.offcanvas', function () {
            const active = document.activeElement;
            if (active && active.classList && active.classList.contains('btn-close')) {
                active.blur();
            }
        });
    }
});
</script>

<style>
/* Estilos específicos del offcanvas */
.offcanvas-end {
    width: 100%;
    max-width: 400px;
}

.cart-container {
    display: flex;
    flex-direction: column;
    height: 100%;
}

.cart-items-container {
    flex: 1;
    overflow-y: auto;
}

.cart-footer {
    padding: 1rem;
    background-color: var(--bs-light);
    border-top: 1px solid var(--bs-border-color);
}

/* Estilos de los items */
.cart-item-image {
    width: 60px;
    height: 60px;
    object-fit: cover;
    border-radius: 8px;
}

.cart-item-details {
    flex: 1;
    min-width: 0;
}

.cart-item-title {
    font-size: 0.9rem;
    margin-bottom: 0.25rem;
    font-weight: 500;
}

.cart-item-price {
    font-weight: 600;
    color: var(--bs-primary);
}

.quantity-controls {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-top: 0.5rem;
}

.quantity-btn {
    padding: 0.25rem 0.5rem;
    font-size: 0.875rem;
}

.empty-cart {
    text-align: center;
    padding: 2rem;
}

.empty-cart iconify-icon {
    font-size: 3rem;
    color: var(--bs-gray-400);
    margin-bottom: 1rem;
    display: block;
}
</style>

<script>
async function proceedToPayment() {
    try {
        if (typeof window.proceedToPayment === 'function' && window.proceedToPayment !== arguments.callee) {
            return window.proceedToPayment();
        }

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Procesando pago',
                text: 'Por favor, espera un momento...',
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
        }

        const cartResponse = await fetch('ajax/cart_actions.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'action=getCart'
        });

        if (!cartResponse.ok) {
            throw new Error(`Error al obtener datos del carrito: ${cartResponse.status}`);
        }

        const cartData = await cartResponse.json();
        if (!cartData.success) {
            const msg = (cartData.message || '').toLowerCase();
            if (msg.includes('iniciar sesión')) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'info',
                        title: 'Inicia sesión',
                        text: 'Debes iniciar sesión para proceder al pago'
                    }).then(() => window.location.href = 'login.php');
                } else {
                    window.location.href = 'login.php';
                }
                return;
            }
        }
        if (typeof cartData.count === 'number' && cartData.count === 0) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Carrito vacío',
                    text: 'Agrega productos al carrito antes de proceder al pago'
                });
            }
            return;
        }

        if (typeof Swal !== 'undefined') {
            Swal.close();
        }

        const offcanvasEl = document.getElementById('offcanvasCart');
        if (offcanvasEl) {
            const instance = bootstrap.Offcanvas.getInstance(offcanvasEl);
            if (instance) instance.hide();
        }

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

        const paymentUrl = data.payment_url || (data.data && data.data.payment_url);
        if (paymentUrl) {
            window.location.href = paymentUrl;
            return;
        }

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'success',
                title: 'Pago simulado',
                text: 'Modo desarrollo. Redirigiendo a confirmación...'
            }).then(() => {
                window.location.href = 'payment_success.php?order_id=' + (data.data && data.data.order_id);
            });
        } else {
            window.location.href = 'payment_success.php?order_id=' + (data.data && data.data.order_id);
        }
    } catch (error) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({ icon: 'error', title: 'Error', text: error.message });
        } else {
            alert('Error: ' + error.message);
        }
    }
}
</script>
