<?php
if (isset($_SESSION['user_id'])) {
    // Usuario está logueado
    ?>
    <div class="dropdown">
        <a href="#" class="mx-3 dropdown-toggle" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
            <iconify-icon icon="healthicons:person" class="fs-4"></iconify-icon>
            <span class="ms-1"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Usuario'); ?></span>
        </a>
        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
            <li><a class="dropdown-item" href="profile_user.php">Mi Perfil</a></li>
            <li><a class="dropdown-item" href="orders.php">Mis Pedidos</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="logout.php">Cerrar Sesión</a></li>
        </ul>
    </div>
    <a href="wishlist.php" class="mx-3">
        <iconify-icon icon="mdi:heart" class="fs-4"></iconify-icon>
    </a>
    <a href="cart.php" class="mx-3">
        <iconify-icon icon="mdi:cart" class="fs-4"></iconify-icon>
    </a>
    <?php
} else {
    // Usuario no está logueado
    ?>
    <a href="login.php" class="text-decoration-none">
        <iconify-icon icon="healthicons:person" class="fs-4"></iconify-icon>
        <span class="ms-1">Iniciar Sesión</span>
    </a>
    <a hidden href="wishlist.php" class="mx-3">
        <iconify-icon icon="mdi:heart" class="fs-4"></iconify-icon>
    </a>
    <a hidden href="cart.php" class="mx-3">
        <iconify-icon icon="mdi:cart" class="fs-4"></iconify-icon>
    </a>
    <?php
}
?> 