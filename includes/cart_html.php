<?php
// Este archivo contiene el HTML compartido del carrito que se usará en todas las páginas
?>
<!-- Carrito Offcanvas -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="cartOffcanvas" aria-labelledby="cartOffcanvasLabel">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title" id="cartOffcanvasLabel">Carrito de Compras</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body">
        <div id="cartItems">
            <!-- Los items del carrito se cargarán aquí dinámicamente -->
        </div>
        <div class="text-center mt-3" id="emptyCartMessage" style="display: none;">
            <p>Tu carrito está vacío</p>
        </div>
    </div>
    <div class="offcanvas-footer p-3 border-top">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="mb-0">Total:</h6>
            <h6 class="mb-0" id="cartTotal">$0.00</h6>
        </div>
        <button class="btn btn-primary w-100" id="checkoutButton" disabled>
            Proceder al Pago
        </button>
    </div>
</div>

<!-- Enlace del carrito en la navegación -->
<a class="nav-link position-relative" href="#" data-bs-toggle="offcanvas" data-bs-target="#cartOffcanvas" aria-controls="cartOffcanvas">
    <i class="fas fa-shopping-cart"></i>
    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="cartCount">
        0
    </span>
</a>

<style>
.offcanvas-footer {
    background-color: #fff;
    box-shadow: 0 -2px 10px rgba(0,0,0,0.1);
}

.cart-item {
    display: flex;
    align-items: center;
    padding: 10px;
    border-bottom: 1px solid #eee;
}

.cart-item img {
    width: 60px;
    height: 60px;
    object-fit: cover;
    margin-right: 10px;
}

.cart-item-details {
    flex-grow: 1;
}

.cart-item-title {
    font-size: 0.9rem;
    margin-bottom: 5px;
}

.cart-item-price {
    font-weight: bold;
    color: #f28d9e;
}

.cart-item-quantity {
    display: flex;
    align-items: center;
    gap: 5px;
}

.cart-item-quantity button {
    width: 25px;
    height: 25px;
    padding: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 1px solid #ddd;
    background: #fff;
    border-radius: 4px;
}

.cart-item-quantity input {
    width: 40px;
    text-align: center;
    border: 1px solid #ddd;
    border-radius: 4px;
    padding: 2px;
}

.cart-item-remove {
    color: #dc3545;
    cursor: pointer;
    padding: 5px;
}

.cart-item-remove:hover {
    color: #c82333;
}

#checkoutButton:disabled {
    background-color: #ccc;
    border-color: #ccc;
    cursor: not-allowed;
}
</style> 