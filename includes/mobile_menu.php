<div class="mobile-menu">
    <ul>
        <li>
            <a href="index.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'index.php') ? 'active' : ''; ?>">
                <iconify-icon icon="mdi:home"></iconify-icon>
                <span>Inicio</span>
            </a>
        </li>
        <li>
            <a href="shop.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'shop.php') ? 'active' : ''; ?>">
                <iconify-icon icon="mdi:store"></iconify-icon>
                <span>Tienda</span>
            </a>
        </li>
        <li>
            <a href="blog.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'blog.php') ? 'active' : ''; ?>">
                <iconify-icon icon="mdi:post"></iconify-icon>
                <span>Blog</span>
            </a>
        </li>
        <li>
            <a href="contact.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'contact.php') ? 'active' : ''; ?>">
                <iconify-icon icon="mdi:email-outline"></iconify-icon>
                <span>Contacto</span>
            </a>
        </li>
        
        <!-- Elemento de Carrito (siempre visible) -->
        <li>
            <a href="#" data-bs-toggle="offcanvas" data-bs-target="#offcanvasCart" aria-controls="offcanvasCart">
                <div style="position: relative;">
                    <iconify-icon icon="mdi:cart"></iconify-icon>
                    <span class="cart-count" id="mobileCartCount" style="position: absolute; top: -5px; right: -10px; background: #ff4444; color: white; border-radius: 50%; padding: 2px 5px; font-size: 10px; display: none;">0</span>
                </div>
                <span>Carrito</span>
            </a>
        </li>

        <?php if (isset($_SESSION['user_id'])): ?>
        <li>
            <a href="profile_user.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'profile_user.php') ? 'active' : ''; ?>">
                <iconify-icon icon="mdi:account"></iconify-icon>
                <span>Perfil</span>
            </a>
        </li>
        <?php else: ?>
        <li>
            <a href="login.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'login.php') ? 'active' : ''; ?>">
                <iconify-icon icon="mdi:login"></iconify-icon>
                <span>Login</span>
            </a>
        </li>
        <?php endif; ?>
    </ul>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Sincronizar contador del carrito móvil con el de escritorio
    function updateMobileCartCount() {
        // Intentar obtener el contador del escritorio (puede haber varios selectores según la página)
        const desktopCount = document.querySelector('.cart-count:not(#mobileCartCount)') || 
                           document.getElementById('cartCount') ||
                           document.querySelector('.badge.bg-danger');
                           
        const mobileCount = document.getElementById('mobileCartCount');
        
        if (desktopCount && mobileCount) {
            mobileCount.textContent = desktopCount.textContent;
            // Mostrar solo si hay items
            if (desktopCount.textContent === '0' || desktopCount.textContent === '') {
                mobileCount.style.display = 'none';
            } else {
                mobileCount.style.display = 'block';
            }
        }
    }

    // Observar cambios en el contador de escritorio para actualizar el móvil
    const desktopCount = document.querySelector('.cart-count:not(#mobileCartCount)') || 
                        document.getElementById('cartCount');
                        
    if (desktopCount) {
        const observer = new MutationObserver(updateMobileCartCount);
        observer.observe(desktopCount, { 
            childList: true, 
            characterData: true, 
            subtree: true,
            attributes: true 
        });
        
        // Ejecución inicial
        updateMobileCartCount();
    }
    
    // Ejecutar periódicamente por si acaso
    setInterval(updateMobileCartCount, 1000);
});
</script>