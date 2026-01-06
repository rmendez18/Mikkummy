<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<div class="sidebar">
    <div class="sidebar-header">
        <img src="../images/logo.jpeg" alt="Logo" class="logo">
    </div>
    <ul class="nav flex-column">
        <li class="nav-item">
            <a href="index.php" class="nav-link <?php echo $current_page == 'index.php' ? 'active' : ''; ?>">
                <iconify-icon icon="mdi:view-dashboard"></iconify-icon>
                Dashboard
            </a>
        </li>
        <li class="nav-item">
            <a href="products.php" class="nav-link <?php echo $current_page == 'products.php' ? 'active' : ''; ?>">
                <iconify-icon icon="mdi:package-variant"></iconify-icon>
                Productos
            </a>
        </li>
        <li class="nav-item">
            <a href="orders.php" class="nav-link <?php echo $current_page == 'orders.php' ? 'active' : ''; ?>">
                <iconify-icon icon="mdi:cart"></iconify-icon>
                Pedidos
            </a>
        </li>
        <li class="nav-item">
            <a href="users.php" class="nav-link <?php echo $current_page == 'users.php' ? 'active' : ''; ?>">
                <iconify-icon icon="mdi:account-group"></iconify-icon>
                Usuarios
            </a>
        </li>
        <li class="nav-item">
            <a href="blog.php" class="nav-link <?php echo $current_page == 'blog.php' ? 'active' : ''; ?>">
                <iconify-icon icon="mdi:post"></iconify-icon>
                Blog
            </a>
        </li>
        <li class="nav-item">
            <a href="marketing.php" class="nav-link <?php echo $current_page == 'marketing.php' ? 'active' : ''; ?>">
                <iconify-icon icon="mdi:bullhorn"></iconify-icon>
                Marketing
            </a>
        </li>
        <li class="nav-item">
            <a href="chat.php" class="nav-link <?php echo $current_page == 'chat.php' ? 'active' : ''; ?>">
                <iconify-icon icon="mdi:message-text"></iconify-icon>
                Chat
            </a>
        </li>
        <li class="nav-item">
            <a href="settings.php" class="nav-link <?php echo $current_page == 'settings.php' ? 'active' : ''; ?>">
                <iconify-icon icon="mdi:cog"></iconify-icon>
                Configuración
            </a>
        </li>
    </ul>
</div> 