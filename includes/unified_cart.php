<?php
// Verificar si la sesión ya está iniciada antes de intentar iniciarla
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar si el usuario está logueado
$isLoggedIn = isset($_SESSION['user_id']);
?>

<!-- Estilos del carrito unificado -->
<style>
.unified-cart-icon {
    position: relative;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem;
    border-radius: 0.5rem;
    transition: all 0.3s ease;
}

.unified-cart-icon:hover {
    background-color: rgba(0, 0, 0, 0.1);
}

.unified-cart-count {
    position: absolute;
    top: -8px;
    right: -8px;
    background: #dc3545;
    color: white;
    border-radius: 50%;
    width: 20px;
    height: 20px;
    display: none;
    align-items: center;
    justify-content: center;
    font-size: 0.75rem;
    font-weight: bold;
    z-index: 10;
}

.unified-cart-count.show {
    display: flex;
}

/* Estilos para el offcanvas del carrito */
#unifiedCartOffcanvas .offcanvas-header {
    background: linear-gradient(135deg, #f28d9e 0%, #e85a7a 100%);
    color: white;
    border-bottom: none;
}

#unifiedCartOffcanvas .offcanvas-header .btn-close {
    filter: invert(1);
}

#unifiedCartOffcanvas .offcanvas-body {
    padding: 0;
}

.cart-item-unified {
    display: flex;
    align-items: center;
    padding: 1rem;
    border-bottom: 1px solid #f0f0f0;
    transition: background-color 0.2s ease;
}

.cart-item-unified:hover {
    background-color: #f8f9fa;
}

.cart-item-unified:last-child {
    border-bottom: none;
}

.cart-item-image {
    width: 60px;
    height: 60px;
    border-radius: 8px;
    object-fit: cover;
    margin-right: 1rem;
    border: 2px solid #f0f0f0;
}

.cart-item-details {
    flex-grow: 1;
    min-width: 0;
}

.cart-item-name {
    font-size: 0.95rem;
    font-weight: 600;
    color: #333;
    margin-bottom: 0.25rem;
    line-height: 1.3;
}

.cart-item-info {
    font-size: 0.8rem;
    color: #666;
    margin-bottom: 0.25rem;
}

.cart-item-price {
    font-size: 0.9rem;
    font-weight: 700;
    color: #f28d9e;
}

.cart-item-actions {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 0.5rem;
}

.cart-remove-btn {
    border: none;
    background: #ff4757;
    color: white;
    width: 32px;
    height: 32px;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
    font-size: 0.8rem;
}

.cart-remove-btn:hover {
    background: #ff3838;
    transform: scale(1.05);
}

.cart-total-section {
    background: #f8f9fa;
    padding: 1.5rem;
    border-top: 2px solid #f0f0f0;
    margin-top: auto;
}

.cart-total-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
}

.cart-total-label {
    font-size: 1.1rem;
    font-weight: 600;
    color: #333;
}

.cart-total-amount {
    font-size: 1.3rem;
    font-weight: 700;
    color: #f28d9e;
}

.cart-checkout-btn {
    background: linear-gradient(135deg, #f28d9e 0%, #e85a7a 100%);
    border: none;
    color: white;
    padding: 0.75rem 1.5rem;
    border-radius: 8px;
    font-weight: 600;
    font-size: 1rem;
    width: 100%;
    transition: all 0.3s ease;
    box-shadow: 0 4px 12px rgba(242, 141, 158, 0.3);
}

.cart-checkout-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(242, 141, 158, 0.4);
    background: linear-gradient(135deg, #e85a7a 0%, #d63767 100%);
}

.cart-checkout-btn:disabled {
    background: #ccc;
    cursor: not-allowed;
    transform: none;
    box-shadow: none;
}

.cart-empty-state {
    text-align: center;
    padding: 3rem 1.5rem;
    color: #666;
}

.cart-empty-icon {
    font-size: 4rem;
    color: #ddd;
    margin-bottom: 1rem;
}

.cart-empty-title {
    font-size: 1.2rem;
    font-weight: 600;
    margin-bottom: 0.5rem;
    color: #333;
}

.cart-empty-subtitle {
    font-size: 0.9rem;
    margin-bottom: 1.5rem;
}

.cart-shop-btn {
    background: #f28d9e;
    color: white;
    border: none;
    padding: 0.6rem 1.2rem;
    border-radius: 6px;
    font-weight: 500;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    transition: all 0.2s ease;
}

.cart-shop-btn:hover {
    background: #e85a7a;
    color: white;
    text-decoration: none;
    transform: translateY(-1px);
}

.cart-loading {
    text-align: center;
    padding: 2rem;
    color: #666;
}

.cart-loading-spinner {
    width: 2rem;
    height: 2rem;
    border: 0.2rem solid #f3f3f3;
    border-top: 0.2rem solid #f28d9e;
    border-radius: 50%;
    animation: spin 1s linear infinite;
    margin: 0 auto 1rem;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.auth-required {
    text-align: center;
    padding: 3rem 1.5rem;
}

.auth-icon {
    font-size: 3.5rem;
    color: #f28d9e;
    margin-bottom: 1rem;
}

.auth-title {
    font-size: 1.2rem;
    font-weight: 600;
    margin-bottom: 0.5rem;
    color: #333;
}

.auth-subtitle {
    font-size: 0.9rem;
    color: #666;
    margin-bottom: 1.5rem;
}

.auth-login-btn {
    background: #f28d9e;
    color: white;
    border: none;
    padding: 0.7rem 1.5rem;
    border-radius: 6px;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    transition: all 0.2s ease;
}

.auth-login-btn:hover {
    background: #e85a7a;
    color: white;
    text-decoration: none;
    transform: translateY(-1px);
}
</style>

<!-- Offcanvas del carrito unificado -->
<div class="offcanvas offcanvas-end" data-bs-scroll="true" tabindex="-1" id="unifiedCartOffcanvas" aria-labelledby="unifiedCartLabel">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title" id="unifiedCartLabel">
            <iconify-icon icon="mdi:cart" class="me-2"></iconify-icon>
            Tu Carrito
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column">
        <?php if ($isLoggedIn): ?>
            <!-- Contenedor de items del carrito -->
            <div id="unifiedCartItems" class="flex-grow-1">
                <div class="cart-loading">
                    <div class="cart-loading-spinner"></div>
                    <p>Cargando carrito...</p>
                </div>
            </div>
            
            <!-- Sección de total y checkout -->
            <div class="cart-total-section">
                <div class="cart-total-row">
                    <span class="cart-total-label">Total:</span>
                    <span id="unifiedCartTotal" class="cart-total-amount">$0.00</span>
                </div>
                
                <button class="cart-checkout-btn" type="button" onclick="proceedToUnifiedCheckout()" id="unifiedCheckoutButton" disabled>
                    <iconify-icon icon="mdi:cart-arrow-right" class="me-2"></iconify-icon>
                    Proceder al Pago
                </button>
            </div>
        <?php else: ?>
            <!-- Mensaje para usuarios no autenticados -->
            <div class="auth-required">
                <iconify-icon icon="mdi:account-alert" class="auth-icon"></iconify-icon>
                <h6 class="auth-title">Inicia sesión para ver tu carrito</h6>
                <p class="auth-subtitle">Necesitas una cuenta para agregar productos al carrito</p>
                <a href="login.php" class="auth-login-btn">
                    <iconify-icon icon="mdi:login" class="me-2"></iconify-icon>
                    Iniciar Sesión
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- JavaScript del carrito unificado -->
<script>
// Variables globales del carrito unificado
let unifiedCartData = [];

// Inicializar el carrito unificado cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    initializeUnifiedCart();
});

// Función para inicializar el carrito unificado
function initializeUnifiedCart() {
    <?php if ($isLoggedIn): ?>
        // Solo cargar el carrito si el usuario está autenticado
        updateUnifiedCartDisplay();
        
        // Event listener para cuando se abre el offcanvas
        const cartOffcanvas = document.getElementById('unifiedCartOffcanvas');
        if (cartOffcanvas) {
            cartOffcanvas.addEventListener('show.bs.offcanvas', function () {
                updateUnifiedCartDisplay();
            });
        }
    <?php endif; ?>
}

// Función para actualizar la visualización del carrito unificado
async function updateUnifiedCartDisplay() {
    try {
        // Obtener el carrito desde la base de datos
        const response = await fetch('ajax/get_cart_contents.php');
        const data = await response.json();
        
        if (!data.success) {
            console.error('Error al obtener carrito:', data.message);
            return false;
        }
        
        unifiedCartData = data.items || [];
        const total = data.total || 0;
        
        // Actualizar el contenido del carrito
        updateUnifiedCartItems();
        updateUnifiedCartTotal(total);
        updateUnifiedCartCounter();
        
        return true;
    } catch (error) {
        console.error('Error al actualizar el carrito unificado:', error);
        return false;
    }
}

// Función para actualizar los items del carrito
function updateUnifiedCartItems() {
    const cartItemsContainer = document.getElementById('unifiedCartItems');
    if (!cartItemsContainer) return;
    
    if (unifiedCartData.length === 0) {
        cartItemsContainer.innerHTML = `
            <div class="cart-empty-state">
                <iconify-icon icon="mdi:cart-off" class="cart-empty-icon"></iconify-icon>
                <h6 class="cart-empty-title">Tu carrito está vacío</h6>
                <p class="cart-empty-subtitle">¡Descubre nuestros productos y añade algunos a tu carrito!</p>
                <a href="shop.php" class="cart-shop-btn">
                    <iconify-icon icon="mdi:store"></iconify-icon>
                    Ir a la Tienda
                </a>
            </div>
        `;
    } else {
        cartItemsContainer.innerHTML = unifiedCartData.map(item => {
            // Determinar la imagen a mostrar
            let imageUrl = 'images/default-product.jpg';
            if (item.type === 'membership') {
                imageUrl = 'images/default-membership.jpg';
            } else if (item.image_url) {
                imageUrl = item.image_url;
            }
            
            return `
                <div class="cart-item-unified">
                    <img src="${imageUrl}" alt="${item.name || 'Producto'}" class="cart-item-image" 
                         onerror="this.src='images/default-product.jpg'">
                    
                    <div class="cart-item-details">
                        <div class="cart-item-name">${item.name || 'Producto sin nombre'}</div>
                        <div class="cart-item-info">
                            ${item.type === 'membership' ? 
                                `Membresía · ${item.duration_days || 0} días` : 
                                `Producto · Cantidad: ${item.quantity || 1}`
                            }
                        </div>
                        <div class="cart-item-price">$${parseFloat(item.price || 0).toFixed(2)}</div>
                    </div>
                    
                    <div class="cart-item-actions">
                        <button class="cart-remove-btn" onclick="removeFromUnifiedCart(${item.cart_id})" title="Eliminar">
                            <iconify-icon icon="mdi:trash-can"></iconify-icon>
                        </button>
                    </div>
                </div>
            `;
        }).join('');
    }
    
    // Habilitar/deshabilitar botón de checkout
    const checkoutBtn = document.getElementById('unifiedCheckoutButton');
    if (checkoutBtn) {
        checkoutBtn.disabled = unifiedCartData.length === 0;
    }
}

// Función para actualizar el total del carrito
function updateUnifiedCartTotal(total) {
    const totalElement = document.getElementById('unifiedCartTotal');
    if (totalElement) {
        totalElement.textContent = `$${total.toFixed(2)}`;
    }
}

// Función para actualizar el contador del carrito
function updateUnifiedCartCounter() {
    const itemCount = unifiedCartData.length;
    
    // Actualizar todos los contadores unificados
    const unifiedCounters = document.querySelectorAll('.unified-cart-count');
    unifiedCounters.forEach(counter => {
        counter.textContent = itemCount;
        if (itemCount > 0) {
            counter.classList.add('show');
        } else {
            counter.classList.remove('show');
        }
    });
    
    // Actualizar contadores antiguos que puedan existir (retrocompatibilidad)
    const oldCounters = document.querySelectorAll('.cart-count');
    oldCounters.forEach(counter => {
        counter.textContent = itemCount;
        if (itemCount > 0) {
            counter.style.display = 'flex';
            counter.classList.add('show');
        } else {
            counter.style.display = 'none';
            counter.classList.remove('show');
        }
    });
    
    // Actualizar contadores en elementos específicos
    const cartCountElements = document.querySelectorAll('#cartCount, .cart-counter, [id*="cart"][id*="count"], [class*="cart"][class*="count"]');
    cartCountElements.forEach(element => {
        element.textContent = itemCount;
        if (itemCount > 0) {
            element.style.display = 'flex';
            if (element.classList) {
                element.classList.add('show');
            }
        } else {
            element.style.display = 'none';
            if (element.classList) {
                element.classList.remove('show');
            }
        }
    });
    
    // Actualizar título de la página si es necesario
    updatePageTitle(itemCount);
}

// Función para actualizar el título de la página con el contador
function updatePageTitle(itemCount) {
    const originalTitle = document.title.replace(/ \(\d+\)$/, ''); // Remover contador anterior
    if (itemCount > 0) {
        document.title = `${originalTitle} (${itemCount})`;
    } else {
        document.title = originalTitle;
    }
}

// Función para eliminar items del carrito unificado
async function removeFromUnifiedCart(cartId) {
    try {
        const formData = new FormData();
        formData.append('action', 'remove');
        formData.append('cart_id', cartId);

        const response = await fetch('ajax/cart_operations.php', {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        if (data.success) {
            await updateUnifiedCartDisplay();
            
            // Mostrar mensaje de confirmación
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'success',
                    title: '¡Item eliminado!',
                    text: 'El item ha sido removido del carrito',
                    timer: 1500,
                    showConfirmButton: false,
                    toast: true,
                    position: 'top-end'
                });
            }
        } else {
            throw new Error(data.message || 'Error al eliminar item');
        }
    } catch (error) {
        console.error('Error al eliminar item:', error);
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'No se pudo eliminar el item del carrito',
                toast: true,
                position: 'top-end'
            });
        }
    }
}

// Función para proceder al checkout unificado
async function proceedToUnifiedCheckout() {
    try {
        if (unifiedCartData.length === 0) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Carrito Vacío',
                    text: 'Agrega items a tu carrito antes de proceder al pago'
                });
            } else {
                alert('Tu carrito está vacío');
            }
            return;
        }
        
        // Redirigir a la página de checkout
        window.location.href = 'checkout.php';
    } catch (error) {
        console.error('Error al proceder al checkout:', error);
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Error al proceder al checkout. Intenta nuevamente.'
            });
        }
    }
}

// Función global para agregar items al carrito (para ser llamada desde otras páginas)
async function addToUnifiedCart(productId, quantity = 1, itemType = 'product') {
    try {
        // Validar que el usuario esté logueado
        <?php if (!$isLoggedIn): ?>
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Inicia sesión',
                    text: 'Necesitas iniciar sesión para agregar productos al carrito',
                    showCancelButton: true,
                    confirmButtonText: 'Iniciar Sesión',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = 'login.php';
                    }
                });
            } else {
                alert('Necesitas iniciar sesión para agregar productos al carrito');
                window.location.href = 'login.php';
            }
            return false;
        <?php endif; ?>
        
        const formData = new FormData();
        let response;
        
        if (itemType === 'membership') {
            formData.append('membership_id', productId);
            response = await fetch('add_membership_to_cart.php', {
                method: 'POST',
                body: formData
            });
        } else {
            formData.append('product_id', productId);
            formData.append('quantity', quantity);
            response = await fetch('add_to_cart.php', {
                method: 'POST',
                body: formData
            });
        }
        
        const data = await response.json();
        
        if (data.success) {
            // Actualizar la visualización del carrito
            await updateUnifiedCartDisplay();
            
            // Mostrar notificación de éxito
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'success',
                    title: '¡Agregado al carrito!',
                    text: `${itemType === 'membership' ? 'La membresía' : 'El producto'} ha sido agregado a tu carrito`,
                    timer: 2000,
                    showConfirmButton: false,
                    toast: true,
                    position: 'top-end',
                    timerProgressBar: true
                });
            }
            
            // Trigger evento personalizado para otras funciones que puedan estar escuchando
            const cartEvent = new CustomEvent('cartUpdated', {
                detail: {
                    action: 'add',
                    itemType: itemType,
                    productId: productId,
                    quantity: quantity,
                    totalItems: unifiedCartData.length
                }
            });
            document.dispatchEvent(cartEvent);
            
            return true;
        } else {
            throw new Error(data.message || 'Error al agregar al carrito');
        }
    } catch (error) {
        console.error('Error al agregar al carrito:', error);
        
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: error.message || 'No se pudo agregar el item al carrito',
                toast: true,
                position: 'top-end'
            });
        } else {
            alert('Error al agregar al carrito: ' + (error.message || 'Error desconocido'));
        }
        
        return false;
    }
}
</script>
