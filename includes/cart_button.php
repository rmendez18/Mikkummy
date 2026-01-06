<?php
// Verificar si la sesión ya está iniciada antes de intentar iniciarla
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar si el usuario está logueado
$isLoggedIn = isset($_SESSION['user_id']);
$buttonClass = $buttonClass ?? 'unified-cart-icon';
$showText = $showText ?? false;
?>

<!-- Botón del carrito unificado -->
<?php if ($isLoggedIn): ?>
    <div class="<?php echo $buttonClass; ?>" data-bs-toggle="offcanvas" data-bs-target="#unifiedCartOffcanvas" aria-controls="unifiedCartOffcanvas" title="Tu Carrito">
        <iconify-icon icon="mdi:cart" style="font-size: 24px;"></iconify-icon>
        <?php if ($showText): ?>
            <span>Tu Carrito</span>
        <?php endif; ?>
        <span class="unified-cart-count">0</span>
    </div>
<?php else: ?>
    <a href="login.php" class="<?php echo $buttonClass; ?>" title="Inicia sesión para ver tu carrito">
        <iconify-icon icon="mdi:cart" style="font-size: 24px;"></iconify-icon>
        <?php if ($showText): ?>
            <span>Tu Carrito</span>
        <?php endif; ?>
    </a>
<?php endif; ?>
