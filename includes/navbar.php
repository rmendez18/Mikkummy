<?php
require_once 'check_session.php';
?>
<nav class="navbar navbar-expand-xxl navbar-light bg-light">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <img src="images/logo.png" alt="WAGGY" height="40">
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="index.php">Inicio</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="shop.php">Tienda</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="contact.php">Contacto</a>
                </li>
            </ul>
            <ul class="navbar-nav">
                <?php if (isAuthenticated()): ?>
                    <!-- Notificaciones -->
                    <li class="nav-item">
                        <?php include 'notifications_menu.php'; ?>
                    </li>
                    <!-- Wishlist -->
                    <li class="nav-item">
                        <a class="nav-link" href="wishlist.php">
                            <i class="fas fa-heart"></i>
                        </a>
                    </li>
                    <!-- Carrito -->
                    <li class="nav-item">
                        <a class="nav-link cart-icon" href="#">
                            <iconify-icon icon="mdi:cart"></iconify-icon>
                            <span class="cart-counter"><?php echo isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0; ?></span>
                        </a>
                    </li>
                    <!-- Menú de usuario -->
                    <li class="nav-item">
                        <?php echo getUserMenu(); ?>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="login.php">Iniciar Sesión</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="register.php">Registrarse</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav> 